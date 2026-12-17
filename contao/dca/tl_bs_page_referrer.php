<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Ein Datensatz = eine externe Herkunfts-Domain an einem Tag, mit
 * Trefferzahl. Wird ausschliesslich von PageHitCounter geschrieben (siehe
 * src/Analytics) - reine Anzeige hier, daher kein "new"/"edit", nur "show"
 * und "delete" zum Aufraeumen.
 */
$GLOBALS['TL_DCA']['tl_bs_page_referrer'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'day,host' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['day DESC', 'hits DESC'],
            'flag' => DataContainer::SORT_DAY_DESC,
            'panelLayout' => 'filter;search,limit',
            'defaultSearchField' => 'host',
        ],
        'label' => [
            'fields' => ['day', 'host', 'hits'],
            'showColumns' => true,
        ],
        'global_operations' => [
            'showPages' => [
                'href' => 'table=tl_bs_page_hit',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showDevice' => [
                'href' => 'table=tl_bs_page_device',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showTotal' => [
                'href' => 'table=tl_bs_page_referrer_total',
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
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_referrer']['day'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'host' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_referrer']['host'],
            'search' => true,
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'hits' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_referrer']['hits'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
    ],
];
