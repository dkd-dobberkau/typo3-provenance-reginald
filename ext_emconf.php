<?php

$EM_CONF[$_EXTKEY] = [
    'title' => 'Content Provenance: REGINALD',
    'description' => 'Publish pages with a Content Provenance record as a REGINALD publisher manifest at /.well-known/mx-cogs.json and register the site with the registry.',
    'category' => 'fe',
    'state' => 'experimental',
    'version' => '0.0.0',
    'constraints' => [
        'depends' => [
            'typo3' => '14.0.0-14.99.99',
            'php' => '8.2.0-8.4.99',
            'provenance' => '0.1.0-0.99.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];
