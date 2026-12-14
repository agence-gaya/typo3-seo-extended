<?php

declare(strict_types=1);

namespace GAYA\Seo\Service;

use InvalidArgumentException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

final class SeoTextEvaluator
{
    public const string SEO_TITLE = 'seo_title';

    public const string DESCRIPTION = 'description';

    public const string MISSING = 'missing';

    public const string TOO_SHORT = 'tooShort';

    public const string OPTIMAL = 'optimal';

    public const string TOO_LONG = 'tooLong';

    public const int DEFAULT_SEO_TITLE_MIN_LENGTH = 30;

    public const int DEFAULT_SEO_TITLE_MAX_LENGTH = 60;

    public const int DEFAULT_DESCRIPTION_MIN_LENGTH = 120;

    public const int DEFAULT_DESCRIPTION_MAX_LENGTH = 160;

    /**
     * @var array<string, array{int, int}>
     */
    private array $limitsByField = [];

    public function __construct(private readonly ?ExtensionConfiguration $extensionConfiguration = null) {}

    /**
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     */
    public function evaluate(string $field, string $value): string
    {
        if (trim($value) === '') {
            return self::MISSING;
        }

        [$minimum, $maximum] = $this->getLimits($field);

        $length = $this->countCharacters($value);
        if ($length < $minimum) {
            return self::TOO_SHORT;
        }

        if ($length > $maximum) {
            return self::TOO_LONG;
        }

        return self::OPTIMAL;
    }

    /**
     * @param string $field
     * @return array{int, int}
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     */
    public function getLimits(string $field): array
    {
        if (isset($this->limitsByField[$field])) {
            return $this->limitsByField[$field];
        }

        [$defaults, $configurationKeys] = match ($field) {
            self::SEO_TITLE => [
                [self::DEFAULT_SEO_TITLE_MIN_LENGTH, self::DEFAULT_SEO_TITLE_MAX_LENGTH],
                ['seoTitleMinLength', 'seoTitleMaxLength'],
            ],
            self::DESCRIPTION => [
                [self::DEFAULT_DESCRIPTION_MIN_LENGTH, self::DEFAULT_DESCRIPTION_MAX_LENGTH],
                ['descriptionMinLength', 'descriptionMaxLength'],
            ],
            default => throw new InvalidArgumentException('Unsupported SEO field: ' . $field, 7171541792),
        };

        if (!$this->extensionConfiguration instanceof ExtensionConfiguration) {
            return $this->limitsByField[$field] = $defaults;
        }

        $minimum = $this->parsePositiveInteger($this->extensionConfiguration->get('gaya_seo', $configurationKeys[0]));
        $maximum = $this->parsePositiveInteger($this->extensionConfiguration->get('gaya_seo', $configurationKeys[1]));
        if ($minimum === null || $maximum === null || $minimum > $maximum) {
            return $this->limitsByField[$field] = $defaults;
        }

        return $this->limitsByField[$field] = [$minimum, $maximum];
    }

    private function parsePositiveInteger(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        return is_int($integer) && $integer > 0 ? $integer : null;
    }

    public function countCharacters(string $value): int
    {
        return mb_strlen(trim($value), 'UTF-8');
    }
}
