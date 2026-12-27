<?php

/** @noinspection PhpUnused */

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\EventListener;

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

use Doctrine\DBAL\Exception;
use Psr\Http\Message\ServerRequestInterface;
use SYRADEV\RtSimpleosm\Domain\Repository\OsmRepository;
use SYRADEV\RtSimpleosm\Utility\MarkerIcons;
use SYRADEV\RtSimpleosm\Utility\PublicResource;
use TYPO3\CMS\Backend\View\Event\PageContentPreviewRenderingEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Context\Exception\AspectNotFoundException;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Extbase\Persistence\Exception\InvalidQueryException;

/**
 * Renders the preview of the plugin in the page module
 */
#[AsEventListener('rt-simpleosm/plugin-preview')]
final class PluginPreviewRenderer
{
    private const TEMPLATE_ROOT_PATH = 'EXT:rt_simpleosm/Resources/Private/Templates/';
    private const TEMPLATE = 'Backend/Rtsimpleosm-Plugin-BackendTemplate';
    private const LABELS = 'LLL:EXT:rt_simpleosm/Resources/Private/Language/locallang_db.xlf:tx_rt_simpleosm_sosm.';

    public function __construct(
        private readonly OsmRepository $osmRepository,
        private readonly FlexFormTools $flexFormTools,
        private readonly ExtensionConfiguration $extensionConfiguration,
        private readonly ViewFactoryInterface $viewFactory
    ) {}

    /**
     * @param PageContentPreviewRenderingEvent $event
     * @throws AspectNotFoundException
     * @throws Exception
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws InvalidQueryException
     */
    public function __invoke(PageContentPreviewRenderingEvent $event): void
    {
        if ($event->getTable() !== 'tt_content' || $event->getRecordType() !== 'rtsimpleosm_sosm') {
            return;
        }

        $flexForm = (string)($event->getRecord()->getRawRecord()?->toArray()['pi_flexform'] ?? '');
        $settings = $flexForm === '' ? [] : ($this->flexFormTools->convertFlexFormContentToArray($flexForm)['settings'] ?? []);
        $selection = (string)($settings['MapRecord'] ?? '');

        $request = $event->getPageLayoutContext()->getCurrentRequest();
        // Editors only see the content of the tables they have access to
        $selectedTables = $this->osmRepository->getSelectedTables($selection);
        $readableTables = array_values(array_filter(
            $selectedTables,
            fn(string $table): bool => $this->getBackendUser()->check('tables_select', $table)
        ));
        $markers = [];
        foreach ($this->osmRepository->findBySelection($selection, $request, $readableTables) as $marker) {
            $markers[] = [
                'record' => $marker,
                'icon' => MarkerIcons::getIconUrl($marker->getMarkericon(), $request),
            ];
        }

        $view = $this->viewFactory->create(new ViewFactoryData(
            templateRootPaths: [self::TEMPLATE_ROOT_PATH],
            request: $request
        ));
        $view->assignMultiple([
            'backgroundStyle' => $this->getBackgroundStyle($request),
            'hasSelection' => $selection !== '',
            'markers' => $markers,
            'hasUnreadableRecords' => $readableTables !== $selectedTables,
            'mapStyle' => (int)($settings['MapStyle'] ?? 0),
            'styling' => $this->getRows($settings, ['MapWidth', 'MapHeight', 'BorderRadiusMap']),
            'options' => $this->getOptions($settings),
        ]);

        $event->setPreviewContent($view->render(self::TEMPLATE));
    }

    /**
     * @throws ExtensionConfigurationPathDoesNotExistException
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     */
    private function getBackgroundStyle(ServerRequestInterface $request): string
    {
        $configuration = $this->extensionConfiguration->get('rt_simpleosm');
        if (!empty($configuration['backendPluginInterfaceBackground'])) {
            return 'background-color: ' . ($configuration['backendPluginInterfaceBackgroundColor'] ?? '');
        }

        $image = (string)($configuration['backendPluginInterfaceBackgroundImage'] ?? '');
        // Default value stored by versions before 5.0, not reachable any more in Composer mode
        $image = (string)preg_replace('#^/?typo3conf/ext/rt_simpleosm/#', 'EXT:rt_simpleosm/', $image);
        $image = PublicResource::getUrl($image, $request);

        return $image === '' ? '' : 'background: url(\'' . $image . '\')';
    }

    /**
     * @param list<string> $names
     * @return array<string, string> label => value
     */
    private function getRows(array $settings, array $names): array
    {
        $rows = [];
        foreach ($names as $name) {
            if (!empty($settings[$name])) {
                $rows[$this->getLanguageService()->sL(self::LABELS . lcfirst($name))] = (string)$settings[$name];
            }
        }

        return $rows;
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }

    /**
     * @return array<string, string> label => value
     */
    private function getOptions(array $settings): array
    {
        $languageService = $this->getLanguageService();
        $options = $this->getRows($settings, ['Zoom']);
        $options[$languageService->sL(self::LABELS . 'popupOptions')]
            = $languageService->sL(self::LABELS . 'popupOptions.' . (int)($settings['PopupOptions'] ?? 0));

        foreach (['ScrollWheelZoom', 'DisplayZoomButtons', 'DisplayFullScreenButton', 'DisplaySatelliteButton', 'DisplayMiniMap', 'DisplayCaptionMenu', 'ClusterMarkers', 'GestureHandling'] as $name) {
            if (!empty($settings[$name])) {
                $options[$languageService->sL(self::LABELS . lcfirst($name))]
                    = $languageService->sL('LLL:EXT:core/Resources/Private/Language/locallang_common.xlf:yes');
            }
        }

        return $options;
    }
}
