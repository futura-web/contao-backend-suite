<?php

declare(strict_types=1);

namespace Futuraweb\ContaoBackendSuite\Analytics;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Zaehlt Frontend-Seitenaufrufe rein aggregiert mit: ein Datensatz pro
 * Tag+Pfad mit Trefferzahl, keine IP, kein Cookie, keine Sitzung, kein
 * User-Agent-String wird gespeichert. Dadurch entstehen keine
 * personenbezogenen Daten - eine Einwilligung ist dafuer nicht noetig.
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

        // Nur der Pfad, ohne Query-String: dort koennten personenbezogene
        // Werte stehen (z. B. E-Mail in einem Formular-Redirect).
        $path = rawurldecode($request->getPathInfo());

        if ('' === $path) {
            $path = '/';
        }

        // Muss zur Spaltenlaenge von tl_bs_page_hit.path passen (siehe DCA).
        $path = mb_substr($path, 0, 255);

        $today = strtotime('today');
        $now = time();

        // :now wird zweimal gebraucht (Insert + Update) - als zwei eigene
        // Platzhalter uebergeben, da ein wiederverwendeter benannter
        // Platzhalter je nach PDO-Emulation-Einstellung nicht zuverlaessig
        // funktioniert.
        $this->connection->executeStatement(
            'INSERT INTO tl_bs_page_hit (tstamp, day, path, hits) VALUES (:nowInsert, :day, :path, 1)
             ON DUPLICATE KEY UPDATE tstamp = :nowUpdate, hits = hits + 1',
            ['nowInsert' => $now, 'nowUpdate' => $now, 'day' => $today, 'path' => $path],
        );
    }
}
