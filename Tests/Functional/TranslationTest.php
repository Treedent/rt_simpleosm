<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class TranslationTest extends FunctionalTestCase
{
    private const MAP = 'tx_rtsimpleosm_domain_model_osm';

    protected array $testExtensionsToLoad = ['syradev/rt_simpleosm'];

    #[Test]
    public function translationFollowsThePositionButKeepsItsTexts(): void
    {
        $this->getConnectionPool()->getConnectionForTable('be_users')->insert('be_users', ['uid' => 1, 'pid' => 0, 'username' => 'editor', 'admin' => 1]);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($this->setUpBackendUser(1));
        $markers = $this->getConnectionPool()->getConnectionForTable(self::MAP);
        $row = ['pid' => 0, 'address' => '', 'latitude' => '46.2', 'longitude' => '6.1'];
        $markers->insert(self::MAP, $row + ['uid' => 1, 'title' => 'Two']);
        $markers->insert(self::MAP, $row + ['uid' => 2, 'title' => 'Deux', 'sys_language_uid' => 1, 'l10n_parent' => 1]);

        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([self::MAP => [1 => ['title' => 'New', 'latitude' => '47,5', 'longitude' => '7.5', 'markericon' => 3]]], []);
        $dataHandler->process_datamap();

        self::assertSame([], $dataHandler->errorLog);
        self::assertEquals(
            ['title' => 'Deux', 'latitude' => '47.5', 'longitude' => '7.5', 'markericon' => 3],
            $markers->select(['title', 'latitude', 'longitude', 'markericon'], self::MAP, ['uid' => 2])->fetchAssociative()
        );
    }
}
