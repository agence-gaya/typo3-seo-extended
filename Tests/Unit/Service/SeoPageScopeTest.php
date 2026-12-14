<?php

declare(strict_types=1);

namespace GAYA\Seo\Tests\Unit\Service;

use GAYA\Seo\Service\SeoPageScope;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

final class SeoPageScopeTest extends TestCase
{
    public function testExcludesNestedSitesFromSelectedSiteTree(): void
    {
        $tree = [
            'uid' => 10,
            '_children' => [
                ['uid' => 11, '_children' => []],
                ['uid' => 20, '_children' => [
                    ['uid' => 21, '_children' => []],
                ]],
                ['uid' => 12, '_children' => []],
            ],
        ];

        self::assertSame([10, 11, 12], (new SeoPageScope())->getPageIds($tree, 10, [10, 20]));
        self::assertSame([], (new SeoPageScope())->getPageIds($tree, 99, [10, 20]));
    }

    public function testIncludesOnlySelectedPageSubtreeAndItsTranslations(): void
    {
        $tree = [
            'uid' => 11,
            '_children' => [
                ['uid' => 12, '_children' => []],
                ['uid' => 20, '_children' => [
                    ['uid' => 21, '_children' => []],
                ]],
            ],
        ];
        $scope = new SeoPageScope();
        $selectedSubtreeIds = $scope->getPageIds($tree, 11, [10, 20]);

        self::assertSame([11, 12], $selectedSubtreeIds);
        self::assertTrue($scope->containsRecord(
            ['uid' => 30, 'l10n_parent' => 11, 'sys_language_uid' => 2],
            array_fill_keys($selectedSubtreeIds, true),
            [0 => true, 2 => true],
        ));
        self::assertFalse($scope->containsRecord(
            ['uid' => 13, 'sys_language_uid' => 0],
            array_fill_keys($selectedSubtreeIds, true),
            [0 => true, 2 => true],
        ));
        self::assertFalse($scope->containsRecord(
            ['uid' => 31, 'l10n_parent' => 21, 'sys_language_uid' => 2],
            array_fill_keys($selectedSubtreeIds, true),
            [0 => true, 2 => true],
        ));
    }

    public function testIncludesOnlySitePagesAndLanguages(): void
    {
        $scope = new SeoPageScope();
        $sitePageIds = [10 => true, 11 => true];
        $siteLanguageIds = [0 => true, 2 => true];

        self::assertTrue($scope->containsRecord(['uid' => 11, 'sys_language_uid' => 2], $sitePageIds, $siteLanguageIds));
        self::assertTrue($scope->containsRecord(['uid' => 40, 'l10n_parent' => 10, 'sys_language_uid' => 2], $sitePageIds, $siteLanguageIds));
        self::assertFalse($scope->containsRecord(['uid' => 12, 'sys_language_uid' => 2], $sitePageIds, $siteLanguageIds));
        self::assertFalse($scope->containsRecord(['uid' => 10, 'sys_language_uid' => 3], $sitePageIds, $siteLanguageIds));
    }

    public function testSortsPagesInTreeOrderAndKeepsTranslationsWithTheirParent(): void
    {
        $records = [
            ['uid' => 12, 'sys_language_uid' => 0],
            ['uid' => 41, 'l10n_parent' => 11, 'sys_language_uid' => 2],
            ['uid' => 11, 'sys_language_uid' => 0],
            ['uid' => 40, 'l10n_parent' => 10, 'sys_language_uid' => 2],
            ['uid' => 10, 'sys_language_uid' => 0],
        ];

        $sortedRecords = (new SeoPageScope())->sortRecordsByTree($records, [10, 11, 12]);

        self::assertSame([10, 40, 11, 41, 12], array_column($sortedRecords, 'uid'));
    }

    public function testIncludesOnlyStandardPagesByDefault(): void
    {
        $scope = new SeoPageScope();

        self::assertFalse($scope->isSeoPage(['doktype' => PageRepository::DOKTYPE_SYSFOLDER]));
        self::assertTrue($scope->isSeoPage(['doktype' => PageRepository::DOKTYPE_DEFAULT]));
        self::assertTrue($scope->isSeoPage([]));
        self::assertFalse($scope->isSeoPage(['doktype' => 3]));
    }

    public function testIncludesConfiguredAdditionalDoktypes(): void
    {
        $scope = $this->createScope([
            'additionalSeoDoktypes' => ' 1, 3,  7, ' . PageRepository::DOKTYPE_SYSFOLDER,
        ]);

        self::assertTrue($scope->isSeoPage(['doktype' => 1]));
        self::assertTrue($scope->isSeoPage(['doktype' => 3]));
        self::assertTrue($scope->isSeoPage(['doktype' => 7]));
        self::assertFalse($scope->isSeoPage(['doktype' => 4]));
        self::assertFalse($scope->isSeoPage(['doktype' => PageRepository::DOKTYPE_SYSFOLDER]));
        self::assertTrue($scope->isSeoPage(['doktype' => PageRepository::DOKTYPE_DEFAULT]));
    }

    public function testIgnoresInvalidConfiguredDoktypes(): void
    {
        $scope = $this->createScope(['additionalSeoDoktypes' => 'invalid, -1, 0, 999999999999999999999999']);

        self::assertFalse($scope->isSeoPage(['doktype' => 3]));
        self::assertFalse($scope->isSeoPage(['doktype' => 0]));
        self::assertFalse($scope->isSeoPage(['doktype' => PageRepository::DOKTYPE_SYSFOLDER]));
    }

    /**
     * @param array<string, string> $configuration
     */
    private function createScope(array $configuration): SeoPageScope
    {
        $extensionConfiguration = self::createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturnCallback(
            static fn(string $extension, string $path = '') => $configuration,
        );

        return new SeoPageScope($extensionConfiguration);
    }
}
