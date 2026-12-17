<?php

declare(strict_types=1);

namespace Futuraweb\ContaoBackendSuite\Analytics;

use Contao\CoreBundle\Routing\ScopeMatcher;
use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Zaehlt Frontend-Seitenaufrufe rein aggregiert mit: ein Datensatz pro
 * Tag+Pfad mit Trefferzahl, keine IP, kein Cookie, keine Sitzung, kein
 * User-Agent-String wird gespeichert. Dadurch entstehen keine
 * personenbezogenen Daten - eine Einwilligung ist dafuer nicht noetig.
 *
 * Laeuft bewusst auf kernel.terminate (nach Auslieferung der Antwort an den
 * Browser), damit das Mitzaehlen die eigentliche Seite nicht verlangsamt.
 *
 * ignore_user_abort(true) (siehe prepareForPostResponseWrite()) ist dabei
 * keine Kosmetik: ohne das kann PHP-FPM das Script zwischen Antwortversand
 * und kernel.terminate abbrechen, sobald der Client die Verbindung schon
 * geschlossen hat (siehe Symfony-Doku zu "Running Code after the Response
 * has been sent") - in der Praxis (getestet auf scrypticon.app) kam
 * kernel.terminate dadurch nie an, obwohl der Listener korrekt registriert
 * war und kernel.response ganz normal feuerte.
 */
#[AsEventListener(event: KernelEvents::RESPONSE, method: 'prepareForPostResponseWrite')]
#[AsEventListener(event: KernelEvents::TERMINATE)]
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

    public function prepareForPostResponseWrite(ResponseEvent $event): void
    {
        if ($event->isMainRequest()) {
            ignore_user_abort(true);
        }
    }

    public function __invoke(TerminateEvent $event): void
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
