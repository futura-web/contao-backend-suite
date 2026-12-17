<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Gegenstueck zu tl_bs_page_device, aber ohne Tag-Dimension: ein Datensatz
 * pro Gerätetyp ueber die gesamte Laufzeit ("alle Tage zusammengefasst").
 * Wird ausschliesslich von PageHitCounter geschrieben (siehe src/Analytics)
 * - reine Anzeige hier, daher kein "new"/"edit", nur "show" und "delete".
 */
$GLOBALS['TL_DCA']['tl_bs_page_device_total'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'device' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['hits DESC'],
            'panelLayout' => 'limit',
        ],
        'label' => [
            'fields' => ['device', 'hits', 'firstSeen'],
            'showColumns' => true,
        ],
        'global_operations' => [
            'showPagesTotal' => [
                'href' => 'table=tl_bs_page_hit_total',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showReferrerTotal' => [
                'href' => 'table=tl_bs_page_referrer_total',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showDaily' => [
                'href' => 'table=tl_bs_page_device',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'all',
        ],
        'operations' => [
            'show',
            'delete',
        ],
    ],
    'fields' => [
        'id' => [
            'sql' => 'int(10) unsigned NOT NULL auto_increment',
        ],
        'tstamp' => [
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'firstSeen' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_device_total']['firstSeen'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'device' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_device_total']['device'],
            'reference' => &$GLOBALS['TL_LANG']['tl_bs_page_device_total']['devices'],
            'sql' => "varchar(16) NOT NULL default ''",
        ],
        'hits' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_device_total']['hits'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
    ],
];
