<?php

declare(strict_types=1);

namespace GAYA\Seo\Service;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

final class SeoAccessPolicy
{
    public function canView(BackendUserAuthentication $user, array $columns): bool
    {
        if (!$user->check('tables_select', 'pages')) {
            return false;
        }

        foreach ([SeoTextEvaluator::SEO_TITLE, SeoTextEvaluator::DESCRIPTION] as $field) {
            if (!isset($columns[$field]) || (!empty($columns[$field]['exclude']) && !$user->check('non_exclude_fields', 'pages:' . $field))) {
                return false;
            }
        }

        return true;
    }
}
