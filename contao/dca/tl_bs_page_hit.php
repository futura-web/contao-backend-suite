<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Ein Datensatz = ein Pfad an einem Tag, aufgeschluesselt nach
 * Herkunfts-Domain und Gerätetyp, mit Trefferzahl (dieselbe Seite am
 * selben Tag kann also mehrere Zeilen haben - eine pro Kombination aus
 * Herkunft und Gerätetyp). Haengt als Kindtabelle an tl_bs_page_day (ein
 * Tag = ein Elterndatensatz) - "pid" ist der Tages-Zeitstempel. Wird
 * ausschliesslich von PageHitCounter geschrieben (siehe src/Analytics) -
 * reine Anzeige hier, daher kein "new"/"edit"/"show" (alles Relevante steht
 * schon in der Zeile), nur "delete" zum Aufraeumen.
 */
$GLOBALS['TL_DCA']['tl_bs_page_hit'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_bs_page_day',
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid,path,referrer,device' => 'unique',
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
            'fields' => ['path', 'referrer', 'device', 'hits'],
            'showColumns' => true,
        ],
        'global_operations' => [
            'showReferrer' => [
                'href' => 'table=tl_bs_page_referrer',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showDevice' => [
                'href' => 'table=tl_bs_page_device',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'showTotal' => [
                'href' => 'table=tl_bs_page_hit_total',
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
        'path' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit']['path'],
            'search' => true,
            // 255 statt z. B. 1024: der Unique-Index auf (pid, path,
            // referrer, device) muss unter MySQLs Key-Laengenlimit
            // (3072 Byte) bleiben - bei utf8mb4 (4 Byte/Zeichen) waere
            // 1024 Zeichen allein schon zu lang. Laengere Pfade werden
            // beim Schreiben (PageHitCounter) entsprechend gekuerzt.
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'referrer' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit']['referrer'],
            'search' => true,
            'filter' => true,
            // "" (kein/interner Referrer) wird in der Liste als "Direkt"
            // angezeigt, siehe AnalyticsListLabelInjector.
            'sql' => "varchar(255) NOT NULL default ''",
        ],
        'device' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit']['device'],
            'filter' => true,
            'reference' => &$GLOBALS['TL_LANG']['tl_bs_page_hit']['devices'],
            'sql' => "varchar(16) NOT NULL default ''",
        ],
        'hits' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_hit']['hits'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
    ],
];
