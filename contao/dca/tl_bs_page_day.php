<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;

/**
 * Ein Datensatz = ein Tag mit Gesamt-Klickzahl. Gemeinsame Elterntabelle der
 * drei Tages-Auswertungen (Seiten/Herkunft/Geräte) - "id" ist bewusst NICHT
 * auto_increment, sondern der Tages-Zeitstempel selbst (siehe
 * PageHitCounter::ensureDay()), damit kein zusaetzlicher Lookup noetig ist,
 * um die "pid" fuer die Kindzeilen zu kennen. Wird ausschliesslich von
 * PageHitCounter geschrieben - reine Anzeige hier, daher kein
 * "new"/"edit"/"show", nur "delete" zum Aufraeumen.
 */
$GLOBALS['TL_DCA']['tl_bs_page_day'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ctable' => ['tl_bs_page_hit', 'tl_bs_page_referrer', 'tl_bs_page_device'],
        'notEditable' => true,
        'notCreatable' => true,
        'enableVersioning' => false,
        'sql' => [
            'keys' => [
                'id' => 'primary',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['id DESC'],
            'panelLayout' => 'limit',
        ],
        'label' => [
            'fields' => ['id', 'hits', 'referrerCount'],
            'showColumns' => true,
        ],
        'operations' => [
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
            'showDevice' => [
                'href' => 'table=tl_bs_page_device',
                'class' => 'header_new',
                'icon' => 'show.svg',
            ],
            'delete',
        ],
    ],
    'fields' => [
        'id' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_day']['day'],
            'sql' => 'int(10) unsigned NOT NULL',
        ],
        'tstamp' => [
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        'hits' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_day']['hits'],
            'sql' => 'int(10) unsigned NOT NULL default 0',
        ],
        // Rein virtuell - nur fuer die Spaltenueberschrift. Der Wert kommt
        // per label_callback aus COUNT(DISTINCT host) auf tl_bs_page_referrer
        // (siehe AnalyticsListLabelInjector), keine echte Spalte in dieser
        // Tabelle.
        'referrerCount' => [
            'label' => &$GLOBALS['TL_LANG']['tl_bs_page_day']['referrerCount'],
        ],
    ],
];
