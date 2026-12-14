<?php

declare(strict_types=1);

namespace GAYA\Seo\Service;

use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

final readonly class SeoPageScope
{
    public function __construct(private ?ExtensionConfiguration $extensionConfiguration = null) {}

    /**
     * @param array<string, mixed> $tree
     * @param list<int>            $siteRootPageIds
     *
     * @return list<int>
     */
    public function getPageIds(array $tree, int $selectedRootPageId, array $siteRootPageIds): array
    {
        if ((int) ($tree['uid'] ?? 0) !== $selectedRootPageId) {
            return [];
        }

        $siteRootPageIds = array_fill_keys($siteRootPageIds, true);
        $pageIds = [];
        $collect = function (array $page) use (&$collect, &$pageIds, $selectedRootPageId, $siteRootPageIds): void {
            $pageId = (int) ($page['uid'] ?? 0);
            if ($pageId <= 0 || ($pageId !== $selectedRootPageId && isset($siteRootPageIds[$pageId]))) {
                return;
            }

            $pageIds[] = $pageId;
            foreach ($page['_children'] ?? [] as $childPage) {
                if (is_array($childPage)) {
                    $collect($childPage);
                }
            }
        };
        $collect($tree);

        return $pageIds;
    }

    /**
     * @param list<array<string, mixed>> $records
     * @param list<int>                  $pageIds
     *
     * @return list<array<string, mixed>>
     */
    public function sortRecordsByTree(array $records, array $pageIds): array
    {
        $pageOrder = array_flip($pageIds);
        usort($records, static function (array $left, array $right) use ($pageOrder): int {
            $leftPageId = (int) ($left['l10n_parent'] ?? 0) ?: (int) ($left['uid'] ?? 0);
            $rightPageId = (int) ($right['l10n_parent'] ?? 0) ?: (int) ($right['uid'] ?? 0);

            return ($pageOrder[$leftPageId] ?? PHP_INT_MAX) <=> ($pageOrder[$rightPageId] ?? PHP_INT_MAX)
                ?: (int) ($left['sys_language_uid'] ?? 0) <=> (int) ($right['sys_language_uid'] ?? 0)
                ?: (int) ($left['uid'] ?? 0) <=> (int) ($right['uid'] ?? 0);
        });

        return $records;
    }

    /**
     * @param array<string, mixed> $record
     * @return bool
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     */
    public function isSeoPage(array $record): bool
    {
        $doktype = (int) ($record['doktype'] ?? PageRepository::DOKTYPE_DEFAULT);
        if ($doktype === PageRepository::DOKTYPE_DEFAULT) {
            return true;
        }
        if ($doktype === PageRepository::DOKTYPE_SYSFOLDER) {
            return false;
        }

        $configuration = $this->extensionConfiguration?->get('gaya_seo') ?? [];
        $configuredDoktypes = is_array($configuration) ? ($configuration['additionalSeoDoktypes'] ?? '') : '';
        if (!is_string($configuredDoktypes)) {
            return false;
        }

        foreach (explode(',', $configuredDoktypes) as $configuredDoktype) {
            $configuredDoktype = trim($configuredDoktype);
            if ($configuredDoktype === '' || !ctype_digit($configuredDoktype)) {
                continue;
            }

            $configuredDoktype = filter_var($configuredDoktype, FILTER_VALIDATE_INT);
            if (is_int($configuredDoktype) && $configuredDoktype > 0 && $configuredDoktype === $doktype) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed> $record
     * @param array<int, true>     $sitePageIds
     * @param array<int, true>     $siteLanguageIds
     */
    public function containsRecord(array $record, array $sitePageIds, array $siteLanguageIds): bool
    {
        $pageId = (int) ($record['uid'] ?? 0);
        $translationParentId = (int) ($record['l10n_parent'] ?? 0);
        $languageId = (int) ($record['sys_language_uid'] ?? -1);

        return isset($siteLanguageIds[$languageId])
            && (isset($sitePageIds[$pageId]) || isset($sitePageIds[$translationParentId]));
    }
}
