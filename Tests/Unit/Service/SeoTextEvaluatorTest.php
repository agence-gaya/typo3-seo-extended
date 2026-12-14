<?php

declare(strict_types=1);

namespace GAYA\Seo\Tests\Unit\Service;

use GAYA\Seo\Service\SeoTextEvaluator;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

final class SeoTextEvaluatorTest extends TestCase
{
    public function testBlankValuesAreMissing(): void
    {
        $evaluator = new SeoTextEvaluator();

        self::assertSame(SeoTextEvaluator::MISSING, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, ''));
        self::assertSame(SeoTextEvaluator::MISSING, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, " \t "));
    }

    public function testTitleLengthBoundaries(): void
    {
        $evaluator = new SeoTextEvaluator();

        self::assertSame(SeoTextEvaluator::TOO_SHORT, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('a', 29)));
        self::assertSame(SeoTextEvaluator::OPTIMAL, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('a', 30)));
        self::assertSame(SeoTextEvaluator::OPTIMAL, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('a', 60)));
        self::assertSame(SeoTextEvaluator::TOO_LONG, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('a', 61)));
    }

    public function testDescriptionLengthBoundaries(): void
    {
        $evaluator = new SeoTextEvaluator();

        self::assertSame(SeoTextEvaluator::TOO_SHORT, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, str_repeat('a', 119)));
        self::assertSame(SeoTextEvaluator::OPTIMAL, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, str_repeat('a', 120)));
        self::assertSame(SeoTextEvaluator::OPTIMAL, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, str_repeat('a', 160)));
        self::assertSame(SeoTextEvaluator::TOO_LONG, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, str_repeat('a', 161)));
    }

    public function testUnicodeIsCountedByCharacters(): void
    {
        $evaluator = new SeoTextEvaluator();

        self::assertSame(SeoTextEvaluator::TOO_SHORT, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('é', 29)));
        self::assertSame(SeoTextEvaluator::OPTIMAL, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('é', 30)));
    }

    public function testDefaultLimitsMatchTheExtensionConfigurationDefaults(): void
    {
        $evaluator = new SeoTextEvaluator();
        $template = file_get_contents(__DIR__ . '/../../../ext_conf_template.txt');

        self::assertSame([30, 60], $evaluator->getLimits(SeoTextEvaluator::SEO_TITLE));
        self::assertSame([120, 160], $evaluator->getLimits(SeoTextEvaluator::DESCRIPTION));
        self::assertIsString($template);
        self::assertStringContainsString('seoTitleMinLength = 30', $template);
        self::assertStringContainsString('seoTitleMaxLength = 60', $template);
        self::assertStringContainsString('descriptionMinLength = 120', $template);
        self::assertStringContainsString('descriptionMaxLength = 160', $template);
    }

    public function testConfiguredLimitsAreUsedForBothSeoFields(): void
    {
        $evaluator = $this->createEvaluator([
            'seoTitleMinLength' => '5',
            'seoTitleMaxLength' => '10',
            'descriptionMinLength' => '7',
            'descriptionMaxLength' => '12',
        ]);

        self::assertSame([5, 10], $evaluator->getLimits(SeoTextEvaluator::SEO_TITLE));
        self::assertSame([7, 12], $evaluator->getLimits(SeoTextEvaluator::DESCRIPTION));
        self::assertSame(SeoTextEvaluator::TOO_SHORT, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('a', 4)));
        self::assertSame(SeoTextEvaluator::OPTIMAL, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('a', 5)));
        self::assertSame(SeoTextEvaluator::TOO_LONG, $evaluator->evaluate(SeoTextEvaluator::SEO_TITLE, str_repeat('a', 11)));
        self::assertSame(SeoTextEvaluator::TOO_SHORT, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, str_repeat('a', 6)));
        self::assertSame(SeoTextEvaluator::OPTIMAL, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, str_repeat('a', 7)));
        self::assertSame(SeoTextEvaluator::TOO_LONG, $evaluator->evaluate(SeoTextEvaluator::DESCRIPTION, str_repeat('a', 13)));
    }

    public function testInvalidConfiguredLimitsFallBackToDefaultsForTheirField(): void
    {
        $evaluator = $this->createEvaluator([
            'seoTitleMinLength' => 'not-an-integer',
            'seoTitleMaxLength' => '60',
            'descriptionMinLength' => '170',
            'descriptionMaxLength' => '160',
        ]);

        self::assertSame([30, 60], $evaluator->getLimits(SeoTextEvaluator::SEO_TITLE));
        self::assertSame([120, 160], $evaluator->getLimits(SeoTextEvaluator::DESCRIPTION));
    }

    public function testNonPositiveConfiguredLimitsFallBackToDefaults(): void
    {
        $evaluator = $this->createEvaluator([
            'seoTitleMinLength' => '0',
            'seoTitleMaxLength' => '60',
            'descriptionMinLength' => '120',
            'descriptionMaxLength' => '-1',
        ]);

        self::assertSame([30, 60], $evaluator->getLimits(SeoTextEvaluator::SEO_TITLE));
        self::assertSame([120, 160], $evaluator->getLimits(SeoTextEvaluator::DESCRIPTION));
    }

    /**
     * @param array<string, int|string> $configuration
     */
    private function createEvaluator(array $configuration): SeoTextEvaluator
    {
        $extensionConfiguration = self::createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturnCallback(
            static fn(string $extension, string $path = '') => $configuration[$path] ?? null
        );

        return new SeoTextEvaluator($extensionConfiguration);
    }
}
