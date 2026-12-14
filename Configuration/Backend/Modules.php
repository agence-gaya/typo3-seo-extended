<?php

declare(strict_types=1);

use GAYA\Seo\Controller\SeoModuleController;

return [
    'web_gaya_seo' => [
        'parent' => 'web',
        'access' => 'user',
        'path' => '/module/web/gaya-seo',
        'iconIdentifier' => 'tx_gaya_seo_module',
        'navigationComponent' => '@typo3/backend/tree/page-tree-element',
        'labels' => [
            'title' => 'LLL:EXT:gaya_seo/Resources/Private/Language/locallang_module.xlf:module.title',
            'shortDescription' => 'LLL:EXT:gaya_seo/Resources/Private/Language/locallang_module.xlf:module.shortDescription',
            'description' => 'LLL:EXT:gaya_seo/Resources/Private/Language/locallang_module.xlf:module.description',
        ],
        'routes' => [
            '_default' => [
                'target' => SeoModuleController::class . '::indexAction',
            ],
        ],
    ],
];
