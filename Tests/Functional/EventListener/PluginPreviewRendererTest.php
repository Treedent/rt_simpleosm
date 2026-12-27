<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional\EventListener;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Psr\EventDispatcher\EventDispatcherInterface;
use SYRADEV\RtSimpleosm\Tests\Functional\AbstractMapTestCase;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Backend\View\Event\PageContentPreviewRenderingEvent;
use TYPO3\CMS\Backend\View\PageLayoutContext;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Domain\RecordFactory;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;

final class PluginPreviewRendererTest extends AbstractMapTestCase
{
    public static function permissions(): array
    {
        return [
            'both tables' => [self::MAP . ',tt_address', true, true],
            'map records only' => [self::MAP, true, false],
            'addresses only' => ['tt_address', false, true],
            'none' => ['', false, false],
        ];
    }

    #[Test]
    #[DataProvider('permissions')]
    public function previewOnlyShowsRecordsOfTablesTheEditorCanRead(string $tables, bool $showsMap, bool $showsAddress): void
    {
        $this->getConnectionPool()->getConnectionForTable('be_groups')->update('be_groups', ['tables_select' => $tables], ['uid' => 1]);
        $backendUser = $this->setUpBackendUser(2);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);

        $preview = $this->renderPreview($this->insertMap(self::MAP . '_1,tt_address_1'));

        self::assertSame($showsMap, str_contains($preview, 'Lake'));
        self::assertSame($showsAddress, str_contains($preview, 'Jane Doe'));
        self::assertSame(!$showsMap || !$showsAddress, str_contains($preview, 'You do not have access to some of the selected records.'));
    }

    private function renderPreview(int $uid): string
    {
        $request = (new ServerRequest('http://localhost/typo3/'))->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE);
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;
        $context = $this->createStub(PageLayoutContext::class);
        $context->method('getCurrentRequest')->willReturn($request);
        $row = BackendUtility::getRecord('tt_content', $uid);
        $record = $this->get(RecordFactory::class)->createResolvedRecordFromDatabaseRow('tt_content', $row);
        $event = new PageContentPreviewRenderingEvent('tt_content', $row['CType'], $record, $context);

        return (string)$this->get(EventDispatcherInterface::class)->dispatch($event)->getPreviewContent();
    }
}
