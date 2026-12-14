<?php

declare(strict_types=1);

use GAYA\Seo\Service\SeoTextEvaluator;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Utility\GeneralUtility;

defined('TYPO3') || die();

$seoTextEvaluator = new SeoTextEvaluator(GeneralUtility::makeInstance(ExtensionConfiguration::class));

foreach ([SeoTextEvaluator::SEO_TITLE, SeoTextEvaluator::DESCRIPTION] as $field) {
    [$minimum, $maximum] = $seoTextEvaluator->getLimits($field);
    $GLOBALS['TCA']['pages']['columns'][$field]['config']['fieldInformation']['gayaSeoLengthIndicator'] = [
        'renderType' => 'gayaSeoLengthIndicator',
        'options' => ['min' => $minimum, 'max' => $maximum],
    ];
}
