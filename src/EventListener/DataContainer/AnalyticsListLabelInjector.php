<?php

declare(strict_types=1);

namespace Futuraweb\ContaoBackendSuite\EventListener\DataContainer;

use Contao\Config;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\Date;
use Contao\StringUtil;

/**
 * Formatiert die Listenansichten der drei Analyse-Tabellen (tl_bs_page_hit,
 * tl_bs_page_referrer, tl_bs_page_device) lesbar: Datum nach Contaos
 * Backend-Datumsformat statt rohem Unix-Zeitstempel, Trefferzahl mit
 * Tausendertrennzeichen, Gerätetyp als Klartext statt Rohwert (siehe
 * $GLOBALS['TL_LANG']['tl_bs_page_device']['devices']).
 */
#[AsHook('loadDataContainer')]
class AnalyticsListLabelInjector
{
    public function __invoke(string $table): void
    {
        match ($table) {
            'tl_bs_page_hit' => $this->injectPageHit(),
            'tl_bs_page_referrer' => $this->injectReferrer(),
            'tl_bs_page_device' => $this->injectDevice(),
            'tl_bs_page_hit_total' => $this->injectPageHitTotal(),
            'tl_bs_page_referrer_total' => $this->injectReferrerTotal(),
            'tl_bs_page_device_total' => $this->injectDeviceTotal(),
            default => null,
        };
    }

    private function injectPageHit(): void
    {
        $GLOBALS['TL_DCA']['tl_bs_page_hit']['list']['label']['label_callback'] = function (array $row): array {
            return [
                $this->formatDay((int) $row['day']),
                StringUtil::specialchars((string) $row['path']),
                $this->referrerLabel('tl_bs_page_hit', (string) $row['referrer']),
                $this->deviceLabel('tl_bs_page_hit', (string) $row['device']),
                $this->formatHits((int) $row['hits']),
            ];
        };
    }

    private function injectReferrer(): void
    {
        $GLOBALS['TL_DCA']['tl_bs_page_referrer']['list']['label']['label_callback'] = function (array $row): array {
            return [
                $this->formatDay((int) $row['day']),
                StringUtil::specialchars((string) $row['host']),
                $this->formatHits((int) $row['hits']),
            ];
        };
    }

    private function injectDevice(): void
    {
        $GLOBALS['TL_DCA']['tl_bs_page_device']['list']['label']['label_callback'] = function (array $row): array {
            return [
                $this->formatDay((int) $row['day']),
                $this->deviceLabel('tl_bs_page_device', (string) $row['device']),
                $this->formatHits((int) $row['hits']),
            ];
        };
    }

    private function injectPageHitTotal(): void
    {
        $GLOBALS['TL_DCA']['tl_bs_page_hit_total']['list']['label']['label_callback'] = function (array $row): array {
            return [
                StringUtil::specialchars((string) $row['path']),
                $this->referrerLabel('tl_bs_page_hit_total', (string) $row['referrer']),
                $this->deviceLabel('tl_bs_page_hit_total', (string) $row['device']),
                $this->formatHits((int) $row['hits']),
                $this->formatDay((int) $row['firstSeen']),
            ];
        };
    }

    private function injectReferrerTotal(): void
    {
        $GLOBALS['TL_DCA']['tl_bs_page_referrer_total']['list']['label']['label_callback'] = function (array $row): array {
            return [
                StringUtil::specialchars((string) $row['host']),
                $this->formatHits((int) $row['hits']),
                $this->formatDay((int) $row['firstSeen']),
            ];
        };
    }

    private function injectDeviceTotal(): void
    {
        $GLOBALS['TL_DCA']['tl_bs_page_device_total']['list']['label']['label_callback'] = function (array $row): array {
            return [
                $this->deviceLabel('tl_bs_page_device_total', (string) $row['device']),
                $this->formatHits((int) $row['hits']),
                $this->formatDay((int) $row['firstSeen']),
            ];
        };
    }

    private function formatDay(int $day): string
    {
        return Date::parse(Config::get('dateFormat'), $day);
    }

    private function formatHits(int $hits): string
    {
        return number_format($hits, 0, ',', '.');
    }

    /**
     * Liest die "devices"-Klartextzuordnung aus der Sprachdatei DER
     * GLEICHEN Tabelle (nicht z. B. immer tl_bs_page_device) - sonst waere
     * das Ergebnis leer, falls die Sprachdatei der anderen Tabelle in
     * diesem Request nie geladen wurde.
     */
    private function deviceLabel(string $table, string $device): string
    {
        $labels = $GLOBALS['TL_LANG'][$table]['devices'] ?? [];

        return $labels[$device] ?? $device;
    }

    /**
     * "" (kein externer Referrer - direkter Aufruf oder interne Navigation)
     * wird als "Direkt" angezeigt statt als leere Zelle.
     */
    private function referrerLabel(string $table, string $referrer): string
    {
        if ('' === $referrer) {
            return (string) ($GLOBALS['TL_LANG'][$table]['direct'] ?? 'Direkt');
        }

        return StringUtil::specialchars($referrer);
    }
}
