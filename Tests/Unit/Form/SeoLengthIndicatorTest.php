<?php

declare(strict_types=1);

namespace GAYA\Seo\Tests\Unit\Form;

use GAYA\Seo\Form\SeoLengthIndicator;
use GAYA\Seo\Service\SeoTextEvaluator;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Localization\LanguageService;

final class SeoLengthIndicatorTest extends TestCase
{
    public function testRendersCurrentValueAndRegistersJavaScript(): void
    {
        $previousLanguageService = $GLOBALS['LANG'] ?? null;
        $languageService = self::createStub(LanguageService::class);
        $languageService->method('sL')->willReturn('label');
        $GLOBALS['LANG'] = $languageService;

        try {
            $indicator = new SeoLengthIndicator(new SeoTextEvaluator());
            $indicator->setData([
                'fieldName' => 'seo_title',
                'parameterArray' => ['itemFormElValue' => str_repeat('é', 30)],
                'renderData' => ['fieldInformationOptions' => ['min' => 30, 'max' => 60]],
            ]);
            $result = $indicator->render();

            self::assertStringContainsString('badge-success', $result['html']);
            self::assertStringContainsString('30 / 60', $result['html']);
            self::assertStringContainsString('data-seo-min="30"', $result['html']);
            self::assertSame('@gaya/seo_extended/seo-length-indicator.js', $result['javaScriptModules'][0]->getName());
        } finally {
            if ($previousLanguageService === null) {
                unset($GLOBALS['LANG']);
            } else {
                $GLOBALS['LANG'] = $previousLanguageService;
            }
        }
    }

    public function testRendersConfiguredLimitsFromTheSharedEvaluator(): void
    {
        $previousLanguageService = $GLOBALS['LANG'] ?? null;
        $languageService = self::createStub(LanguageService::class);
        $languageService->method('sL')->willReturn('label');
        $GLOBALS['LANG'] = $languageService;

        try {
            $extensionConfiguration = self::createStub(ExtensionConfiguration::class);
            $extensionConfiguration->method('get')->willReturnMap([
                ['gaya_seo', 'seoTitleMinLength', '5'],
                ['gaya_seo', 'seoTitleMaxLength', '10'],
            ]);
            $indicator = new SeoLengthIndicator(new SeoTextEvaluator($extensionConfiguration));
            $indicator->setData([
                'fieldName' => 'seo_title',
                'parameterArray' => ['itemFormElValue' => str_repeat('x', 5)],
            ]);
            $result = $indicator->render();

            self::assertStringContainsString('badge-success', $result['html']);
            self::assertStringContainsString('5 / 10', $result['html']);
            self::assertStringContainsString('data-seo-min="5"', $result['html']);
            self::assertStringContainsString('data-seo-max="10"', $result['html']);
        } finally {
            if ($previousLanguageService === null) {
                unset($GLOBALS['LANG']);
            } else {
                $GLOBALS['LANG'] = $previousLanguageService;
            }
        }
    }
}
