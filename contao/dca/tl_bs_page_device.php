<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Ein Datensatz = ein Gerätetyp (desktop/mobile/tablet) an einem Tag, mit
 * Trefferzahl. Wird ausschliesslich von PageHitCounter geschrieben (siehe
 * src/Analytics) - reine Anzeige hier, daher kein "new"/"edit", nur "show"
 * und "delete" zum Aufraeumen.
 */
$GLOBALS['TL_DCA']['tl_bs_page_device'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'day,device' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['day DESC', 'hits DESC'],
            'flag' => DataContainer::SORT_DAY_DESC,
            'panelLayout' => 'filter;search,limit',
        ],
        'label' => [
            'fields' => ['day', 'device', 'hits'],
            'showColumns' => true,
        ],
        'global_operations' => [
            'showPages' => [
                'href' => 'table=tl_bs_page_hit',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showReferrer' => [
                'href' => 'table=tl_bs_page_referrer',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showTotal' => [
                'href' => 'table=tl_bs_page_device_total',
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
        'day' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_device']['day'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'device' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_device']['device'],
            'filter' => true,
            'reference' => &$GLOBALS['TL_LANG']['tl_bs_page_device']['devices'],
            'sql' => "varchar(16) NOT NULL default ''",
        ],
        'hits' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_device']['hits'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
    ],
];
