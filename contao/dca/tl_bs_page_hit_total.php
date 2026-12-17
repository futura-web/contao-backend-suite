<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Gegenstueck zu tl_bs_page_hit, aber ohne Tag-Dimension: ein Datensatz pro
 * Pfad+Gerätetyp ueber die gesamte Laufzeit ("alle Tage zusammengefasst").
 * Wird ausschliesslich von PageHitCounter geschrieben (siehe src/Analytics)
 * - reine Anzeige hier, daher kein "new"/"edit", nur "show" und "delete".
 */
$GLOBALS['TL_DCA']['tl_bs_page_hit_total'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'path,device' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['hits DESC'],
            'panelLayout' => 'filter;search,limit',
            'defaultSearchField' => 'path',
        ],
        'label' => [
            'fields' => ['path', 'device', 'hits', 'firstSeen'],
            'showColumns' => true,
        ],
        'global_operations' => [
            'showReferrerTotal' => [
                'href' => 'table=tl_bs_page_referrer_total',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showDeviceTotal' => [
                'href' => 'table=tl_bs_page_device_total',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showDaily' => [
                'href' => 'table=tl_bs_page_hit',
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
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit_total']['firstSeen'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'path' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit_total']['path'],
            'search' => true,
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'device' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit_total']['device'],
            'filter' => true,
            'reference' => &$GLOBALS['TL_LANG']['tl_bs_page_hit_total']['devices'],
            'sql' => "varchar(16) NOT NULL default ''",
        ],
        'hits' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit_total']['hits'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
    ],
];
