<?php

declare(strict_types=1);

namespace GAYA\Seo\Tests\Unit\Template;

use PHPUnit\Framework\TestCase;
use TYPO3Fluid\Fluid\Core\Rendering\RenderingContext;

final class SeoIndexTemplateTest extends TestCase
{
    public function testRendersSeoValuesAndEmptyFallbacksInTheTable(): void
    {
        $template = file_get_contents(__DIR__ . '/../../../Resources/Private/Templates/Seo/Index.html');

        self::assertIsString($template);
        self::assertStringContainsString('title="id={page.uid}"', $template);
        self::assertStringContainsString('arguments="{0: seoTitleMinimum, 1: seoTitleMaximum, 2: descriptionMinimum, 3: descriptionMaximum}"', $template);
        self::assertStringContainsString('data-seo-bulk-edit', $template);
        self::assertStringContainsString('data-seo-state-key="{paginationStateKey}"', $template);
        self::assertStringContainsString('data-seo-page-selection', $template);
        self::assertStringContainsString('t3js-multi-record-selection-check-actions-toggle', $template);
        self::assertStringContainsString('data-seo-select-all', $template);
        self::assertStringContainsString('data-seo-deselect-all', $template);
        self::assertStringContainsString('data-seo-invert-selection', $template);
        self::assertStringContainsString('identifier="actions-selection-elements-all"', $template);
        self::assertStringContainsString('identifier="actions-selection-elements-none"', $template);
        self::assertStringContainsString('identifier="actions-selection-elements-invert"', $template);
        self::assertStringContainsString('data-seo-edit-selected hidden', $template);
        self::assertStringContainsString('data-seo-status-filter', $template);
        self::assertSame(2, substr_count($template, '<f:render section="toolbar" />'));
        self::assertStringContainsString('filter.errorOnly', $template);
        self::assertStringContainsString('data-seo-record-start', $template);
        self::assertStringContainsString('data-seo-record-end', $template);
        self::assertStringContainsString('data-seo-page-size', $template);
        self::assertStringContainsString('data-seo-first-page', $template);
        self::assertStringContainsString('data-seo-previous-page', $template);
        self::assertStringContainsString('data-seo-last-page', $template);
        self::assertStringContainsString('data-seo-next-page', $template);
        self::assertStringContainsString('data-seo-refresh-page', $template);
        self::assertStringContainsString('data-seo-page-input', $template);
        self::assertStringContainsString('data-seo-current-page', $template);
        self::assertStringContainsString('data-seo-total-pages', $template);
        self::assertStringContainsString('data-seo-selected-count', $template);
        self::assertStringContainsString('identifier="actions-view-paging-first"', $template);
        self::assertStringContainsString('identifier="actions-view-paging-previous"', $template);
        self::assertStringContainsString('identifier="actions-view-paging-next"', $template);
        self::assertStringContainsString('identifier="actions-view-paging-last"', $template);
        self::assertStringContainsString('identifier="actions-refresh"', $template);
        self::assertSame(1, preg_match('/<f:section name="toolbar">(.*?)<\/f:section>/s', $template, $toolbar));
        self::assertLessThan(strpos($toolbar[1], 'data-seo-status-filter'), strpos($toolbar[1], '<nav'));
        self::assertLessThan(strpos($toolbar[1], 'data-seo-edit-selected'), strpos($toolbar[1], 'data-seo-status-filter'));
        self::assertStringContainsString('<option value="10">10</option>', $template);
        self::assertStringContainsString('<option value="25" selected>25</option>', $template);
        self::assertStringContainsString('<option value="50">50</option>', $template);
        self::assertStringContainsString('<option value="100">100</option>', $template);
        self::assertStringContainsString('data-seo-no-filter-results hidden', $template);
        self::assertStringContainsString('<tr data-seo-status="{page.status}">', $template);

        preg_match_all('/<f:if condition="\{page\.(?:seoTitleIsSet|descriptionIsSet)\}">.*?<\/f:if>/s', $template, $matches);
        self::assertCount(2, $matches[0]);

        $filledCells = $this->renderCells($matches[0], [
            'seoTitle' => '0',
            'seoTitleIsSet' => true,
            'description' => '<b>SEO</b>',
            'descriptionIsSet' => true,
        ]);
        self::assertStringContainsString('0', $filledCells);
        self::assertStringContainsString('&lt;b&gt;SEO&lt;/b&gt;', $filledCells);

        $emptyCells = $this->renderCells($matches[0], [
            'seoTitle' => '',
            'seoTitleIsSet' => false,
            'description' => '',
            'descriptionIsSet' => false,
        ]);
        self::assertStringNotContainsString('—', $emptyCells);
    }

    public function testRendersConfiguredLanguageFlagsAndIndentsSecondaryLanguages(): void
    {
        $template = file_get_contents(__DIR__ . '/../../../Resources/Private/Templates/Seo/Index.html');

        self::assertIsString($template);
        self::assertSame(1, preg_match('/<f:if condition="\{showLanguageColumn\}">\s*<td>(.*?)<\/td>\s*<\/f:if>/s', $template, $matches));
        self::assertStringContainsString('identifier="{page.languageFlagIdentifier}"', $matches[0]);
        self::assertStringContainsString('title="{page.languageTitle}"', $matches[0]);
        self::assertStringContainsString("condition: page.isTranslation, then: 'ps-2'", $matches[0]);

        $defaultLanguage = $this->renderLanguageColumn($matches[0], true, [
            'languageFlagIdentifier' => 'flags-us',
            'languageTitle' => 'English',
            'isTranslation' => false,
        ]);
        self::assertStringContainsString('title="English"', $defaultLanguage);
        self::assertStringContainsString('icon-flags-us', $defaultLanguage);
        self::assertStringContainsString('class=""', $defaultLanguage);

        $secondaryLanguage = $this->renderLanguageColumn($matches[0], true, [
            'languageFlagIdentifier' => 'flags-gb',
            'languageTitle' => 'English',
            'isTranslation' => true,
        ]);
        self::assertStringContainsString('title="English"', $secondaryLanguage);
        self::assertStringContainsString('icon-flags-gb', $secondaryLanguage);
        self::assertStringContainsString('class="ps-2"', $secondaryLanguage);
    }

    public function testDoesNotRenderLanguageColumnForMonolingualSites(): void
    {
        $template = file_get_contents(__DIR__ . '/../../../Resources/Private/Templates/Seo/Index.html');

        self::assertIsString($template);
        self::assertSame(1, preg_match('/<f:if condition="\{showLanguageColumn\}">\s*<td>(.*?)<\/td>\s*<\/f:if>/s', $template, $matches));

        $output = $this->renderLanguageColumn($matches[0], false, []);

        self::assertStringNotContainsString('<td>', $output);
    }

    /**
     * @param array<string, bool|string> $page
     */
    private function renderLanguageColumn(string $column, bool $showLanguageColumn, array $page): string
    {
        $column = str_replace(
            '<core:icon identifier="{page.languageFlagIdentifier}" size="small" title="{page.languageTitle}" />',
            '<span title="{page.languageTitle}" class="icon-{page.languageFlagIdentifier}"></span>',
            $column
        );
        $context = new RenderingContext();
        $context->getViewHelperResolver()->addNamespace('f', 'TYPO3Fluid\\Fluid\\ViewHelpers');
        $context->getVariableProvider()->add('page', $page);
        $context->getVariableProvider()->add('showLanguageColumn', $showLanguageColumn);

        return $context->getTemplateParser()
            ->parse('<div xmlns:f="http://typo3.org/ns/Fluid/ViewHelpers">' . $column . '</div>')
            ->render($context);
    }

    /**
     * @param list<string>               $cells
     * @param array<string, bool|string> $page
     */
    private function renderCells(array $cells, array $page): string
    {
        $context = new RenderingContext();
        $context->getViewHelperResolver()->addNamespace('f', 'TYPO3Fluid\Fluid\ViewHelpers');
        $context->getVariableProvider()->add('page', $page);
        $parser = $context->getTemplateParser();

        return $parser->parse('<div xmlns:f="http://typo3.org/ns/Fluid/ViewHelpers">' . implode('', $cells) . '</div>')
            ->render($context);
    }
}
