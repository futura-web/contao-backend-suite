<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Ein Datensatz = ein Gerätetyp (desktop/mobile/tablet) an einem Tag, mit
 * Trefferzahl. Haengt als Kindtabelle an tl_bs_page_day - "pid" ist der
 * Tages-Zeitstempel. Wird ausschliesslich von PageHitCounter geschrieben
 * (siehe src/Analytics) - reine Anzeige hier, daher kein "new"/"edit"/"show",
 * nur "delete" zum Aufraeumen.
 */
$GLOBALS['TL_DCA']['tl_bs_page_device'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_bs_page_day',
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,device' => 'unique',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['hits DESC'],
            'panelLayout' => 'filter;limit',
        ],
        'label' => [
            'fields' => ['device', 'hits'],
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
        'pid' => [
            'foreignKey' => 'tl_bs_page_day.id',
            'sql' => 'int(10) unsigned NOT NULL default 0',
            'relation' => ['type' => 'belongsTo', 'load' => 'lazy'],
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
