<?php

declare(strict_types=1);

namespace Futuraweb\ContaoBackendSuite\Analytics;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Zaehlt Frontend-Seitenaufrufe rein aggregiert - je einen Datensatz pro
 * Tag+Pfad+Herkunfts-Domain+Gerätetyp (tl_bs_page_hit), Tag+Herkunfts-Domain
 * site-weit (tl_bs_page_referrer) und Tag+Gerätetyp site-weit
 * (tl_bs_page_device) mit Trefferzahl. Alle drei haengen als Kindtabelle an
 * tl_bs_page_day (ein Datensatz pro Tag mit Gesamttrefferzahl) - im Backend
 * zeigt man erst die Tagesliste, Klick auf einen Tag filtert auf dessen
 * Zeilen. Zusaetzlich dieselben drei Dimensionen nochmal OHNE Tag als
 * laufende Gesamtsumme (tl_bs_page_hit_total/_referrer_total/_device_total
 * - "alle Tage zusammengefasst"). Keine IP, kein Cookie, keine Sitzung wird
 * gespeichert; der volle User-Agent-String und die volle Referrer-URL
 * werden sofort auf eine grobe Kategorie reduziert und nicht selbst
 * persistiert. Dadurch entstehen keine personenbezogenen Daten - eine
 * Einwilligung ist dafuer nicht noetig.
 *
 * Laeuft bewusst synchron auf kernel.response (vor dem Senden der Antwort),
 * nicht auf kernel.terminate: auf scrypticon.app (shared Hosting, SAPI
 * "cgi-fcgi" ohne fastcgi_finish_request) wird der PHP-Prozess nachweislich
 * sofort nach dem Senden der Antwort hart beendet - nicht mal
 * register_shutdown_function lief dort noch. "Nach der Antwort weiterlaufen"
 * ist auf solchen Hosts also grundsaetzlich nicht verlaesslich moeglich,
 * ignore_user_abort(true) hat daran nichts geaendert. Ein simples Upsert vor
 * dem Senden ist dafuer auf jedem Hosting gleich zuverlaessig - die winzige
 * zusaetzliche Latenz ist fuer einen rudimentaeren Zaehler vertretbar.
 *
 * Wichtig fuer Contaos geteilten HTTP-Cache (siehe ContaoCache/Psr6Store):
 * Bei einem Cache-HIT wird der innere Kernel gar nicht erst aufgerufen,
 * kernel.response feuert dann nicht - ein gecachter Seitenaufruf zaehlt hier
 * also nicht mit. Fuer einen rudimentaeren Zaehler ("wie oft wurde die Seite
 * tatsaechlich neu ausgeliefert") ist das eine bewusst akzeptierte Grenze,
 * keine zu behebende Macke.
 */
#[AsEventListener(event: KernelEvents::RESPONSE)]
class PageHitCounter
{
    /**
     * Grob gehaltene, fallunabhaengige Teilstrings bekannter Bots/Crawler
     * und typischer Nicht-Browser-Clients. Bewusst keine Vollstaendigkeit
     * angestrebt - es geht nur darum, die Zahlen nicht offensichtlich durch
     * Suchmaschinen- und Monitoring-Bots zu verfaelschen, nicht um eine
     * harte Bot-Erkennung.
     *
     * Hinweis fuer eigene Tests: "curl/" steht absichtlich auf der Liste -
     * ein Verifikations-curl mit Standard-User-Agent zaehlt dadurch nicht
     * mit, das ist kein Bug (mit `-H "User-Agent: Mozilla/5.0 ..."` testen).
     */
    private const BOT_MARKERS = [
        'bot', 'spider', 'crawl', 'slurp', 'facebookexternalhit', 'bingpreview',
        'archiver', 'uptimerobot', 'pingdom', 'python-requests', 'curl/', 'wget/',
        'go-http-client', 'okhttp', 'headlesschrome', 'phantomjs', 'scrapy',
    ];

    public function __construct(
        private readonly ScopeMatcher $scopeMatcher,
        private readonly Connection $connection,
    ) {
    }

    public function __invoke(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();

        if ($this->scopeMatcher->isBackendRequest($request)) {
            return;
        }

        if (!$request->isMethod('GET') || 200 !== $response->getStatusCode()) {
            return;
        }

        if (!str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return;
        }

        $userAgent = strtolower($request->headers->get('User-Agent', ''));

        foreach (self::BOT_MARKERS as $marker) {
            if (str_contains($userAgent, $marker)) {
                return;
            }
        }

        $today = strtotime('today');
        $now = time();
        $device = $this->classifyDevice($userAgent);
        $referrerHost = $this->extractExternalReferrerHost($request);

        $this->ensureDay($today, $now);
        $this->countPath($request, $device, $referrerHost, $today, $now);
        $this->countReferrer($referrerHost, $today, $now);
        $this->countDevice($device, $today, $now);
    }

    /**
     * tl_bs_page_day ist die gemeinsame Elterntabelle der drei
     * Tages-Auswertungen (ctable in deren DCA) - "id" ist bewusst nicht
     * auto_increment, sondern der Tages-Zeitstempel selbst, damit kein
     * zusaetzlicher Lookup noetig ist, um die "pid" fuer die Kindzeilen zu
     * kennen.
     */
    private function ensureDay(int $today, int $now): void
    {
        $this->connection->executeStatement(
            'INSERT INTO tl_bs_page_day (id, tstamp, hits) VALUES (:today, :nowInsert, 1)
             ON DUPLICATE KEY UPDATE tstamp = :nowUpdate, hits = hits + 1',
            ['today' => $today, 'nowInsert' => $now, 'nowUpdate' => $now],
        );
    }

    private function countPath(Request $request, string $device, string $referrerHost, int $today, int $now): void
    {
        // Nur der Pfad, ohne Query-String: dort koennten personenbezogene
        // Werte stehen (z. B. E-Mail in einem Formular-Redirect).
        $path = rawurldecode($request->getPathInfo());

        if ('' === $path) {
            $path = '/';
        }

        // Muss zur Spaltenlaenge von tl_bs_page_hit.path passen (siehe DCA).
        $path = mb_substr($path, 0, 255);

        $this->upsert('tl_bs_page_hit', ['pid' => $today, 'path' => $path, 'referrer' => $referrerHost, 'device' => $device], $now);
        $this->upsertTotal('tl_bs_page_hit_total', ['path' => $path, 'referrer' => $referrerHost, 'device' => $device], $now);
    }

    /**
     * Liefert die externe Herkunfts-Domain in Kleinschreibung, oder "" bei
     * fehlendem/interner Navigation (gilt dann als "direkt" - siehe
     * $GLOBALS['TL_LANG']['tl_bs_page_hit']['direct'] in der Listenanzeige).
     */
    private function extractExternalReferrerHost(Request $request): string
    {
        $referer = $request->headers->get('Referer');

        if (null === $referer || '' === $referer) {
            return '';
        }

        $host = parse_url($referer, \PHP_URL_HOST);

        if (!\is_string($host) || '' === $host) {
            return '';
        }

        $host = strtolower($host);

        // Navigation innerhalb der eigenen Seite ist fuer "Woher kommen
        // Besucher" nicht interessant - nur externe Herkunft zaehlen.
        if ($host === strtolower((string) $request->getHost())) {
            return '';
        }

        return mb_substr($host, 0, 255);
    }

    private function countReferrer(string $referrerHost, int $today, int $now): void
    {
        if ('' === $referrerHost) {
            return;
        }

        $this->upsert('tl_bs_page_referrer', ['pid' => $today, 'host' => $referrerHost], $now);
        $this->upsertTotal('tl_bs_page_referrer_total', ['host' => $referrerHost], $now);
    }

    private function classifyDevice(string $userAgentLower): string
    {
        if (str_contains($userAgentLower, 'ipad') || str_contains($userAgentLower, 'tablet')
            || (str_contains($userAgentLower, 'android') && !str_contains($userAgentLower, 'mobile'))
        ) {
            return 'tablet';
        }

        if (str_contains($userAgentLower, 'mobi') || str_contains($userAgentLower, 'iphone') || str_contains($userAgentLower, 'android')) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function countDevice(string $device, int $today, int $now): void
    {
        $this->upsert('tl_bs_page_device', ['pid' => $today, 'device' => $device], $now);
        $this->upsertTotal('tl_bs_page_device_total', ['device' => $device], $now);
    }

    /**
     * $dims sind die dimensionsbildenden Spalten (z. B. ['pid'=>..., 'path'=>...,
     * 'device'=>...]) - zusammen bilden sie den Unique-Key der Zieltabelle
     * (siehe jeweiliges DCA). Die Spaltennamen sind niemals Nutzereingabe
     * (immer feste Strings aus dieser Klasse), nur die Werte werden als
     * gebundene Parameter uebergeben.
     *
     * :now wird zweimal gebraucht (Insert + Update) - als zwei eigene
     * Platzhalter uebergeben, da ein wiederverwendeter benannter Platzhalter
     * je nach PDO-Emulation-Einstellung nicht zuverlaessig funktioniert.
     *
     * @param array<string, int|string> $dims
     */
    private function upsert(string $table, array $dims, int $now): void
    {
        $columns = implode(', ', array_keys($dims));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ":{$c}", array_keys($dims)));

        $params = $dims;
        $params['nowInsert'] = $now;
        $params['nowUpdate'] = $now;

        $this->connection->executeStatement(
            "INSERT INTO {$table} (tstamp, {$columns}, hits) VALUES (:nowInsert, {$placeholders}, 1)
             ON DUPLICATE KEY UPDATE tstamp = :nowUpdate, hits = hits + 1",
            $params,
        );
    }

    /**
     * Gegenstueck zu upsert(), aber ohne Tag-Dimension: eine Zeile pro
     * Werte-Kombination ueber die gesamte Laufzeit, fuer die "Gesamt"-Ansicht
     * (alle Tage zusammengefasst). "firstSeen" wird nur beim allerersten
     * Treffer gesetzt (steht nicht im ON DUPLICATE KEY UPDATE), "tstamp" ist
     * der jeweils letzte Treffer.
     *
     * @param array<string, string> $dims
     */
    private function upsertTotal(string $table, array $dims, int $now): void
    {
        $columns = implode(', ', array_keys($dims));
        $placeholders = implode(', ', array_map(static fn (string $c): string => ":{$c}", array_keys($dims)));

        $params = $dims;
        $params['nowInsert'] = $now;
        $params['nowFirstSeen'] = $now;
        $params['nowUpdate'] = $now;

        $this->connection->executeStatement(
            "INSERT INTO {$table} (tstamp, firstSeen, {$columns}, hits) VALUES (:nowInsert, :nowFirstSeen, {$placeholders}, 1)
             ON DUPLICATE KEY UPDATE tstamp = :nowUpdate, hits = hits + 1",
            $params,
        );
    }
}
