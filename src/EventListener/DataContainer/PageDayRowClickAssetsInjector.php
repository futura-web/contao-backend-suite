<?php

declare(strict_types=1);

namespace Futuraweb\ContaoBackendSuite\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Macht in der Tagesliste (tl_bs_page_day) die ganze Zeile klickbar, statt
 * nur ein kleines Icon - springt in die Seiten-Auswertung dieses Tages
 * (siehe day-row-click.js). Das zugehoerige Icon selbst ist unsichtbar
 * (Klasse "invisible" im DCA), liefert aber weiterhin die Ziel-URL, die das
 * Script ausliest.
 */
#[AsHook('loadDataContainer')]
class PageDayRowClickAssetsInjector
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ScopeMatcher $scopeMatcher,
    ) {
    }

    public function __invoke(string $table): void
    {
        if ('tl_bs_page_day' !== $table) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();

        // Siehe PageSeoLengthAssetsInjector fuer die Begruendung dieses
        // Guards - loadDataContainer feuert auch ausserhalb des Backends.
        if (null === $request || !$this->scopeMatcher->isBackendRequest($request)) {
            return;
        }

        $GLOBALS['TL_CSS'][] = 'bundles/contaobackendsuite/day-row-click.css';
        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/contaobackendsuite/day-row-click.js';
    }
}
