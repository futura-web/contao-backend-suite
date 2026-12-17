<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Gegenstueck zu tl_bs_page_referrer, aber ohne Tag-Dimension: ein Datensatz
 * pro Herkunfts-Domain ueber die gesamte Laufzeit ("alle Tage
 * zusammengefasst"). Wird ausschliesslich von PageHitCounter geschrieben
 * (siehe src/Analytics) - reine Anzeige hier, daher kein "new"/"edit", nur
 * "show" und "delete".
 */
$GLOBALS['TL_DCA']['tl_bs_page_referrer_total'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'host' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['hits DESC'],
            'panelLayout' => 'search,limit',
            'defaultSearchField' => 'host',
        ],
        'label' => [
            'fields' => ['host', 'hits', 'firstSeen'],
            'showColumns' => true,
        ],
        'global_operations' => [
            'showPagesTotal' => [
                'href' => 'table=tl_bs_page_hit_total',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showDeviceTotal' => [
                'href' => 'table=tl_bs_page_device_total',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showDaily' => [
                'href' => 'table=tl_bs_page_referrer',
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
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_referrer_total']['firstSeen'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'host' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_referrer_total']['host'],
            'search' => true,
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'hits' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_referrer_total']['hits'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
    ],
];
