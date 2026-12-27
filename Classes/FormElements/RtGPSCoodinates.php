<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\FormElements;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 *  (c) 2026 Regis TEDONE <regis.tedone@gmail.com>, SYRADEV
 *
 ***/

use SYRADEV\RtSimpleosm\Controller\GeocodingController;
use SYRADEV\RtSimpleosm\Service\GeocodingService;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Button that fills the latitude and longitude fields from the address
 *
 * Used as a field of the map records and as a wizard of the latitude field of tt_address.
 */
class RtGPSCoodinates extends AbstractFormElement
{
    private const LABELS = 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_be.xlf:simpleosm.geocoding.';

    public function __construct(
        private readonly GeocodingService $geocodingService,
        private readonly IconFactory $iconFactory
    ) {}

    public function render(): array
    {
        $result = $this->initializeResultArray();

        // Translations have the position of the original record
        if (!empty($this->data['defaultLanguageRow'])) {
            return $result;
        }

        if (!$this->geocodingService->isConfigured()) {
            $result['html'] = $this->addLegend('<div class="alert alert-info">' . $this->label('notConfigured') . '</div>');

            return $result;
        }

        $attributes = [
            'data-rt-simpleosm-geocoder' => '',
            'data-record' => 'data[' . $this->data['tableName'] . '][' . $this->data['databaseRow']['uid'] . ']',
            'data-address-fields' => json_encode($this->data['renderData']['fieldWizardOptions']['addressFields'] ?? [['address']], JSON_THROW_ON_ERROR),
        ];
        foreach (['searching', 'found', 'severalFound', 'notFound', 'emptyAddress', 'error'] as $message) {
            $attributes['data-message-' . strtolower($message)] = $this->getLanguageService()->sL(self::LABELS . $message);
        }

        $hosts = $this->geocodingService->getServiceHosts();
        $service = $this->getBackendUser()->getModuleData(GeocodingController::MODULE_DATA_KEY);
        if (!is_string($service) || !isset($hosts[$service])) {
            $service = array_key_first($hosts);
        }

        $result['html'] = $this->addLegend('<div ' . GeneralUtility::implodeAttributes($attributes, true, true) . '>'
            . (count($hosts) > 1 ? $this->renderServiceSelector($hosts, $service) : '')
            . '<button type="button" class="btn btn-default">'
            . $this->iconFactory->getIcon('actions-search', IconSize::SMALL)->render()
            . ' ' . $this->label('button') . '</button>'
            . '<div class="form-text">' . sprintf($this->label('service'), '<span data-service-host>' . htmlspecialchars($hosts[$service]) . '</span>') . '</div>'
            . '<div class="mt-2" role="status" aria-live="polite"></div>'
            . '</div>');
        $result['javaScriptModules'][] = JavaScriptModuleInstruction::create('@syradev/rt-simpleosm/geocoder.js');

        return $result;
    }

    /**
     * A field prints its own label. A wizard is below the label of its field.
     */
    private function addLegend(string $html): string
    {
        return isset($this->data['renderData']['fieldWizardOptions']) ? $html : $this->wrapWithFieldsetAndLegend($html);
    }

    /**
     * @param array<string, string> $hosts name => host
     */
    private function renderServiceSelector(array $hosts, string $selected): string
    {
        $options = '';
        foreach ($hosts as $service => $host) {
            $attributes = ['value' => $service, 'data-host' => $host] + ($service === $selected ? ['selected' => 'selected'] : []);
            $options .= '<option ' . GeneralUtility::implodeAttributes($attributes, true) . '>' . $this->label('service.' . $service) . '</option>';
        }

        // Without name: it is not a field of the record
        return '<select class="form-select mb-2" aria-label="' . $this->label('serviceSelector') . '">' . $options . '</select>';
    }

    private function label(string $key): string
    {
        return htmlspecialchars($this->getLanguageService()->sL(self::LABELS . $key));
    }
}
