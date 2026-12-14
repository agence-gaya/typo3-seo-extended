<?php

declare(strict_types=1);

namespace GAYA\Seo\Tests\Unit\Service;

use GAYA\Seo\Service\SeoAccessPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

final class SeoAccessPolicyTest extends TestCase
{
    #[DataProvider('permissions')]
    public function testRequiresTableAndExcludedFields(array $granted, array $columns, bool $expected): void
    {
        $user = self::createStub(BackendUserAuthentication::class);
        $user->method('check')->willReturnCallback(
            static fn(string $type, string $value): bool => in_array($type . ':' . $value, $granted, true)
        );

        self::assertSame($expected, (new SeoAccessPolicy())->canView($user, $columns));
    }

    public static function permissions(): iterable
    {
        $columns = ['seo_title' => ['exclude' => true], 'description' => ['exclude' => true]];
        yield 'all permissions' => [['tables_select:pages', 'non_exclude_fields:pages:seo_title', 'non_exclude_fields:pages:description'], $columns, true];
        yield 'table denied' => [['non_exclude_fields:pages:seo_title', 'non_exclude_fields:pages:description'], $columns, false];
        yield 'title denied' => [['tables_select:pages', 'non_exclude_fields:pages:description'], $columns, false];
        yield 'description denied' => [['tables_select:pages', 'non_exclude_fields:pages:seo_title'], $columns, false];
        yield 'non-excluded fields' => [['tables_select:pages'], ['seo_title' => [], 'description' => []], true];
        yield 'missing field' => [['tables_select:pages'], ['description' => []], false];
    }
}
