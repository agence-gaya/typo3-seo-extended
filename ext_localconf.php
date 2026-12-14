<?php

declare(strict_types=1);

use GAYA\Seo\Form\SeoLengthIndicator;

defined('TYPO3') || die();

$GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][] = [
    'nodeName' => 'gayaSeoLengthIndicator',
    'priority' => 50,
    'class' => SeoLengthIndicator::class,
];
