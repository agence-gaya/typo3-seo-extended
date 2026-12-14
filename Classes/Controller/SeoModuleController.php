<?php

declare(strict_types=1);

namespace GAYA\Seo\Controller;

use Doctrine\DBAL\Exception;
use GAYA\Seo\Service\SeoAccessPolicy;
use GAYA\Seo\Service\SeoPageScope;
use GAYA\Seo\Service\SeoTextEvaluator;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\Exception\RouteNotFoundException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Tree\Repository\PageTreeRepository;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\PagePermissionRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\WorkspaceRestriction;
use TYPO3\CMS\Core\DataHandling\PlainDataResolver;
use TYPO3\CMS\Core\Exception\SiteNotFoundException;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Versioning\VersionState;

#[AsController]
final readonly class SeoModuleController
{
    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private PageRenderer $pageRenderer,
        private ConnectionPool $connectionPool,
        private Context $context,
        private UriBuilder $uriBuilder,
        private SeoTextEvaluator $seoTextEvaluator,
        private SeoAccessPolicy $seoAccessPolicy,
        private SiteFinder $siteFinder,
        private SeoPageScope $seoPageScope,
    ) {}

    /**
     * @throws AspectNotFoundException
     * @throws Exception
     * @throws RouteNotFoundException
     */
    public function indexAction(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->moduleTemplateFactory->create($request);
        $this->pageRenderer->loadJavaScriptModule('@gaya/seo_extended/seo-bulk-edit.js');
        $module = $request->getAttribute('module');
        $view->setTitle($this->getLanguageService()->sL($module->getTitle()));

        $queryParams = $request->getQueryParams();
        $parsedBody = $request->getParsedBody();
        $requestedPageId = is_array($parsedBody)
            ? ($parsedBody['id'] ?? $queryParams['id'] ?? 0)
            : ($queryParams['id'] ?? 0);
        $selectedPageId = is_scalar($requestedPageId) ? filter_var($requestedPageId, FILTER_VALIDATE_INT) : false;
        $selectedPageId = $selectedPageId === false ? 0 : $selectedPageId;

        $selectedSite = $this->getSelectedSite($selectedPageId);
        $siteLanguages = $selectedSite?->getLanguages() ?? [];
        $returnUrl = (string) $this->uriBuilder->buildUriFromRoute(
            'web_gaya_seo',
            $selectedSite instanceof Site ? ['id' => $selectedPageId] : []
        );
        $accessAllowed = $this->seoAccessPolicy->canView($GLOBALS['BE_USER'], $GLOBALS['TCA']['pages']['columns']);
        $pages = $accessAllowed && $selectedSite instanceof Site
            ? $this->getPages($returnUrl, $selectedPageId, $siteLanguages)
            : [];
        $bulkEditUrl = $this->uriBuilder->buildUriFromRoute('record_edit', [
            'columnsOnly' => ['pages' => [SeoTextEvaluator::SEO_TITLE, SeoTextEvaluator::DESCRIPTION]],
        ]);
        [$seoTitleMinimum, $seoTitleMaximum] = $this->seoTextEvaluator->getLimits(SeoTextEvaluator::SEO_TITLE);
        [$descriptionMinimum, $descriptionMaximum] = $this->seoTextEvaluator->getLimits(SeoTextEvaluator::DESCRIPTION);

        $view->assignMultiple([
            'pages' => $pages,
            'bulkEditUrl' => (string) $bulkEditUrl,
            'returnUrl' => $returnUrl,
            'paginationStateKey' => $selectedPageId,
            'seoTitleMinimum' => $seoTitleMinimum,
            'seoTitleMaximum' => $seoTitleMaximum,
            'descriptionMinimum' => $descriptionMinimum,
            'descriptionMaximum' => $descriptionMaximum,
            'accessAllowed' => $accessAllowed,
            'siteSelected' => $selectedSite instanceof Site,
            'showLanguageColumn' => count($siteLanguages) > 1,
        ]);

        return $view->renderResponse('Seo/Index');
    }

    /**
     * @param array<int, SiteLanguage> $siteLanguages
     *
     * @throws Exception
     * @throws AspectNotFoundException
     * @throws RouteNotFoundException
     */
    private function getPages(string $returnUrl, int $selectedPageId, array $siteLanguages): array
    {
        $backendUser = $GLOBALS['BE_USER'];
        $readPermissions = $backendUser->getPagePermsClause(Permission::PAGE_SHOW);
        $siteRoots = array_map(
            static fn(Site $configuredSite): int => $configuredSite->getRootPageId(),
            $this->siteFinder->getAllSites()
        );
        $siteTree = GeneralUtility::makeInstance(PageTreeRepository::class, $backendUser->workspace)
            ->getTree($selectedPageId);
        $sitePageIdsInTreeOrder = $this->seoPageScope->getPageIds($siteTree, $selectedPageId, $siteRoots);
        $sitePageIds = array_fill_keys($sitePageIdsInTreeOrder, true);
        $siteLanguageIds = array_fill_keys(array_map(intval(...), array_keys($siteLanguages)), true);
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()
            ->removeAll()
            ->add(new DeletedRestriction())
            ->add(new WorkspaceRestriction($backendUser->workspace))
            ->add(new PagePermissionRestriction($this->context->getAspect('backend.user'), Permission::PAGE_SHOW));

        $records = $queryBuilder
            ->select('uid', 'pid', 'title', 'seo_title', 'description', 'doktype', 't3ver_oid', 't3ver_state', 'sys_language_uid', 'l10n_parent', 'perms_userid', 'perms_user', 'perms_groupid', 'perms_group', 'perms_everybody')
            ->from('pages')
            ->executeQuery()
            ->fetchAllAssociative();

        if ($backendUser->workspace !== 0 && $records !== []) {
            $liveRecords = [];
            $movedPages = [];
            foreach ($records as $record) {
                if ((int) $record['t3ver_state'] === VersionState::MOVE_POINTER->value) {
                    $movedPages[(int) $record['t3ver_oid']] = $record;
                } elseif ((int) $record['t3ver_oid'] === 0) {
                    $liveRecords[(int) $record['uid']] = $record;
                }
            }

            if ($liveRecords === []) {
                return [];
            }

            $resolver = GeneralUtility::makeInstance(PlainDataResolver::class, 'pages', array_keys($liveRecords));
            $resolver->setWorkspaceId($backendUser->workspace);
            $resolver->setKeepDeletePlaceholder(false);
            $resolver->setKeepMovePlaceholder(false);
            $resolver->setKeepLiveIds(false);
            $resolvedIds = $resolver->get();
            if ($resolvedIds === []) {
                return [];
            }

            $queryBuilder->getRestrictions()->removeAll()
                ->add(new DeletedRestriction())
                ->add(new PagePermissionRestriction($this->context->getAspect('backend.user'), Permission::PAGE_SHOW));
            $records = $queryBuilder
                ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($resolvedIds, Connection::PARAM_INT_ARRAY)))
                ->executeQuery()
                ->fetchAllAssociative();
            foreach ($records as $key => &$record) {
                $liveId = (int) $record['t3ver_oid'];
                if ($liveId > 0) {
                    $original = $movedPages[$liveId] ?? $liveRecords[$liveId] ?? null;
                    if ($original === null) {
                        unset($records[$key]);
                        continue;
                    }

                    $record['uid'] = $liveId;
                    $record['pid'] = $original['pid'];
                }
            }

            unset($record);
        }

        $records = $this->seoPageScope->sortRecordsByTree($records, $sitePageIdsInTreeOrder);
        $pages = [];
        foreach ($records as $record) {
            if (!$this->seoPageScope->isSeoPage($record)
                || $backendUser->isInWebMount($record, $readPermissions) === null
                || !$backendUser->doesUserHaveAccess($record, Permission::PAGE_SHOW)
                || !$backendUser->checkLanguageAccess((int) $record['sys_language_uid'])
                || !$this->seoPageScope->containsRecord($record, $sitePageIds, $siteLanguageIds)
            ) {
                continue;
            }

            $titleStatus = $this->seoTextEvaluator->evaluate(SeoTextEvaluator::SEO_TITLE, (string) $record['seo_title']);
            $descriptionStatus = $this->seoTextEvaluator->evaluate(SeoTextEvaluator::DESCRIPTION, (string) $record['description']);
            $languageId = (int) $record['sys_language_uid'];
            $siteLanguage = $siteLanguages[$languageId];
            $status = $titleStatus === SeoTextEvaluator::OPTIMAL && $descriptionStatus === SeoTextEvaluator::OPTIMAL
                ? 'optimal'
                : 'error';
            $pages[] = [
                'uid' => (int) $record['uid'],
                'title' => (string) $record['title'],
                'languageFlagIdentifier' => $siteLanguage->getFlagIdentifier(),
                'languageTitle' => $siteLanguage->getTitle(),
                'isTranslation' => $languageId > 0,
                'seoTitle' => (string) $record['seo_title'],
                'seoTitleIsSet' => trim((string) $record['seo_title']) !== '',
                'description' => (string) $record['description'],
                'descriptionIsSet' => trim((string) $record['description']) !== '',
                'seoTitleStatusClass' => $this->getStatusClass($titleStatus),
                'seoTitleStatusLabel' => $this->getFieldStatusLabel($titleStatus),
                'descriptionStatusClass' => $this->getStatusClass($descriptionStatus),
                'descriptionStatusLabel' => $this->getFieldStatusLabel($descriptionStatus),
                'status' => $status,
                'statusClass' => $status === 'optimal' ? 'badge-success' : 'badge-danger',
                'statusLabel' => $this->getLanguageService()->sL(
                    'LLL:EXT:gaya_seo/Resources/Private/Language/locallang_module.xlf:status.' . $status
                ),
                'editUrl' => (string) $this->uriBuilder->buildUriFromRoute('record_edit', [
                    'edit' => ['pages' => [(int) $record['uid'] => 'edit']],
                    'columnsOnly' => ['pages' => [SeoTextEvaluator::SEO_TITLE, SeoTextEvaluator::DESCRIPTION]],
                    'returnUrl' => $returnUrl,
                ]),
            ];
        }

        return $pages;
    }

    private function getSelectedSite(int $selectedPageId): ?Site
    {
        if ($selectedPageId <= 0) {
            return null;
        }

        $backendUser = $GLOBALS['BE_USER'];
        $page = BackendUtility::readPageAccess(
            $selectedPageId,
            $backendUser->getPagePermsClause(Permission::PAGE_SHOW)
        );
        if (!is_array($page)) {
            return null;
        }

        try {
            $site = $this->siteFinder->getSiteByPageId($selectedPageId);
        } catch (SiteNotFoundException) {
            return null;
        }

        $languageId = (int) ($page['sys_language_uid'] ?? 0);
        if (!isset($site->getLanguages()[$languageId]) || !$backendUser->checkLanguageAccess($languageId)) {
            return null;
        }

        return $site;
    }

    private function getStatusClass(string $status): string
    {
        return match ($status) {
            SeoTextEvaluator::TOO_SHORT => 'badge-warning text-dark',
            SeoTextEvaluator::OPTIMAL => 'badge-success',
            default => 'badge-danger',
        };
    }

    private function getFieldStatusLabel(string $status): string
    {
        return $this->getLanguageService()->sL(
            'LLL:EXT:gaya_seo/Resources/Private/Language/locallang_module.xlf:fieldStatus.' . $status
        );
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
