<?php

declare(strict_types=1);

namespace GAYA\Seo\Form;

use GAYA\Seo\Service\SeoTextEvaluator;
use TYPO3\CMS\Backend\Form\AbstractNode;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;

final class SeoLengthIndicator extends AbstractNode
{
    public function __construct(private readonly SeoTextEvaluator $seoTextEvaluator) {}

    public function render(): array
    {
        $result = $this->initializeResultArray();
        $field = (string) $this->data['fieldName'];
        [$minimum, $maximum] = $this->seoTextEvaluator->getLimits($field);
        $value = (string) ($this->data['parameterArray']['itemFormElValue'] ?? '');
        $length = $this->seoTextEvaluator->countCharacters($value);
        $status = $this->seoTextEvaluator->evaluate($field, $value);
        $statusClass = match ($status) {
            SeoTextEvaluator::MISSING, SeoTextEvaluator::TOO_LONG => 'badge-danger',
            SeoTextEvaluator::TOO_SHORT => 'badge-warning text-dark',
            default => 'badge-success',
        };

        $languageService = $GLOBALS['LANG'];
        $statusLabels = [];
        foreach ([SeoTextEvaluator::MISSING, SeoTextEvaluator::TOO_SHORT, SeoTextEvaluator::OPTIMAL, SeoTextEvaluator::TOO_LONG] as $statusKey) {
            $statusLabels[$statusKey] = htmlspecialchars(
                $languageService->sL('LLL:EXT:gaya_seo/Resources/Private/Language/locallang_module.xlf:fieldStatus.' . $statusKey),
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );
        }

        $unitLabel = htmlspecialchars(
            $languageService->sL('LLL:EXT:gaya_seo/Resources/Private/Language/locallang_module.xlf:fieldStatus.characters'),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $result['html'] = sprintf(
            '<span class="badge %s" data-seo-length-indicator data-seo-field="%s" data-seo-min="%d" data-seo-max="%d" data-seo-unit="%s" data-seo-label-missing="%s" data-seo-label-too-short="%s" data-seo-label-optimal="%s" data-seo-label-too-long="%s" role="status" aria-live="polite">%d / %d %s — %s</span>',
            $statusClass,
            htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            $minimum,
            $maximum,
            $unitLabel,
            $statusLabels[SeoTextEvaluator::MISSING],
            $statusLabels[SeoTextEvaluator::TOO_SHORT],
            $statusLabels[SeoTextEvaluator::OPTIMAL],
            $statusLabels[SeoTextEvaluator::TOO_LONG],
            $length,
            $maximum,
            $unitLabel,
            $statusLabels[$status]
        );
        $result['javaScriptModules'][] = JavaScriptModuleInstruction::create('@gaya/seo_extended/seo-length-indicator.js');

        return $result;
    }
}
