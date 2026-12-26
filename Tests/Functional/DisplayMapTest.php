<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend;
use TYPO3\CMS\Core\Cache\CacheManager;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class DisplayMapTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['fluid_styled_content'];
    protected array $testExtensionsToLoad = ['syradev/rt_simpleosm'];
    protected array $configurationToUseInTestInstance = [
        'SYS' => ['caching' => ['cacheConfigurations' => ['pages' => ['backend' => Typo3DatabaseBackend::class, 'options' => ['compression' => false]]]]],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->insert('pages', ['uid' => 1, 'pid' => 0, 'title' => 'Home', 'slug' => '/', 'is_siteroot' => 1, 'doktype' => 1]);
        $path = $this->instancePath . '/typo3conf/sites/main';
        mkdir($path, 0777, true);
        file_put_contents(
            $path . '/config.yaml',
            "rootPageId: 1\nbase: 'https://example.org/'\nlanguages:\n  - {title: English, enabled: true, languageId: 0, base: /, locale: en_US.UTF-8}\n"
        );
        $this->setUpFrontendRootPage(1, [
            'constants' => ['EXT:fluid_styled_content/Configuration/TypoScript/constants.typoscript', 'EXT:rt_simpleosm/Configuration/TypoScript/constants.typoscript'],
            'setup' => ['EXT:fluid_styled_content/Configuration/TypoScript/setup.typoscript', 'EXT:rt_simpleosm/Configuration/TypoScript/setup.typoscript'],
        ]);
        $this->getConnectionPool()->getConnectionForTable('sys_template')->update(
            'sys_template',
            ['config' => $this->getConnectionPool()->getConnectionForTable('sys_template')->select(['config'], 'sys_template', ['pid' => 1])->fetchOne()
                . "\npage = PAGE\npage.10 = CONTENT\npage.10.table = tt_content\npage.10.select.orderBy = sorting\n"],
            ['pid' => 1]
        );
    }

    #[Test]
    public function mapInsertedTwiceHasTwoIds(): void
    {
        $this->insertMarker(['uid' => 1]);
        $this->insertPlugin(5, ['DisplayCaptionMenu' => '1', 'PopupOptions' => '3']);
        $this->insert('tt_content', ['uid' => 6, 'pid' => 1, 'sorting' => 9, 'CType' => 'shortcut', 'records' => 'tt_content_5']);

        $html = $this->render();

        foreach (['5', '5_2'] as $id) {
            self::assertSame(1, substr_count($html, '<div id="map_' . $id . '"'));
            self::assertSame(1, substr_count($html, "window['map_" . $id . "'] = new L.map("));
            self::assertSame(1, substr_count($html, 'id="mapMarker-' . $id . '-0"'));
        }
    }

    #[Test]
    public function mapsKeepTheirOwnIdsWhenRegistersAreRestored(): void
    {
        $this->insertMarker(['uid' => 1]);
        $this->insertPlugin(5, []);
        $templates = $this->getConnectionPool()->getConnectionForTable('sys_template');
        $templates->update(
            'sys_template',
            ['config' => $templates->select(['config'], 'sys_template', ['pid' => 1])->fetchOne()
                . "\npage.5 = LOAD_REGISTER\npage.5.column = 1\npage.15 = RESTORE_REGISTER\npage.20 < page.10\n"],
            ['pid' => 1]
        );

        $html = $this->render();

        foreach (['5', '5_2'] as $id) {
            self::assertSame(1, substr_count($html, '<div id="map_' . $id . '"'));
        }
    }

    public static function popups(): array
    {
        return [
            'title and address' => ['3', 'T', "A\nB", 'T\u003Cbr \/\u003EA\u003Cbr \/\u003EB', 'T'],
            'title only' => ['3', 'T', '', 'T', 'T'],
            'address only' => ['3', '', "A\nB", 'A\u003Cbr \/\u003EB', 'A, B'],
            'nothing' => ['3', '', '', '', null],
            'popup with title, without title' => ['2', '', 'A', '', 'A'],
        ];
    }

    #[Test]
    #[DataProvider('popups')]
    public function popupAndCaptionMenuOnlyHaveExistingParts(string $option, string $title, string $address, string $popup, ?string $caption): void
    {
        $this->insertMarker(['uid' => 1, 'title' => $title, 'address' => $address]);
        $this->insertPlugin(5, ['PopupOptions' => $option, 'DisplayCaptionMenu' => '1']);

        $html = $this->render();

        self::assertStringContainsString('"popup":"' . $popup . '",', $html);
        self::assertSame($caption === null ? 0 : 1, substr_count($html, 'id="mapMarker-5-0"'));
        if ($caption !== null) {
            self::assertStringContainsString('id="mapMarker-5-0">' . $caption . '</button>', $html);
        }
    }

    #[Test]
    public function editorsCannotAddHtmlToPopups(): void
    {
        $this->insertMarker(['uid' => 1, 'title' => '<img src=x onerror=alert(1)>', 'address' => "A\n<b>B</b>"]);
        $this->insertPlugin(5, ['PopupOptions' => '3']);

        self::assertStringContainsString(
            '"popup":"\u0026lt;img src=x onerror=alert(1)\u0026gt;\u003Cbr \/\u003EA\u003Cbr \/\u003E\u0026lt;b\u0026gt;B\u0026lt;\/b\u0026gt;"',
            $this->render()
        );
    }

    #[Test]
    public function markerWithoutValidCoordinatesIsLeftOut(): void
    {
        $this->insertMarker(['uid' => 1, 'latitude' => '46,2']);
        $this->insertMarker(['uid' => 2, 'latitude' => '']);
        $this->insertPlugin(5, ['MapRecord' => 'tx_rtsimpleosm_domain_model_osm_1,tx_rtsimpleosm_domain_model_osm_2']);

        $html = $this->render();

        self::assertSame(1, substr_count($html, '"latlng"'));
        self::assertStringContainsString('"latlng":[46.2,6.1]', $html);
    }

    #[Test]
    public function sizeWithoutUnitIsInPixels(): void
    {
        $this->insertMarker(['uid' => 1]);
        $this->insertPlugin(5, ['MapWidth' => '80%', 'MapHeight' => '350']);

        self::assertMatchesRegularExpression('/#map_5\s*\{\s*width:\s*80%;\s*height:\s*350px;/', $this->render());
    }

    public static function malformedSizes(): array
    {
        return ['open bracket' => ['calc(100% - 20px'], 'wrong order' => [')100%('], 'open comment' => ['100% /*']];
    }

    #[Test]
    #[DataProvider('malformedSizes')]
    public function malformedSizeIsReplacedByTheDefault(string $size): void
    {
        $this->insertMarker(['uid' => 1]);
        $this->insertPlugin(5, ['MapWidth' => $size, 'MapHeight' => 'calc(50vh - (2 * 10px))']);

        self::assertMatchesRegularExpression('/#map_5\s*\{\s*width:\s*100%;\s*height:\s*calc\(50vh - \(2 \* 10px\)\);/', $this->render());
    }

    #[Test]
    public function missingMarkersAreOnlyReportedToBackendUsers(): void
    {
        $this->insert('be_users', ['uid' => 1, 'pid' => 0, 'username' => 'editor', 'admin' => 1]);
        $this->insertMarker(['uid' => 1, 'hidden' => 1]);
        $this->insertPlugin(5, []);

        // Visitor and editor share the cached page, whoever comes first
        foreach ([null, 1, null] as $backendUser) {
            self::assertSame($backendUser === null ? 0 : 1, substr_count($this->render($backendUser), '<div class="osmalert">'));
        }
        $this->get(CacheManager::class)->flushCachesInGroup('pages');
        self::assertSame(1, substr_count($this->render(1), '<div class="osmalert">'));
        self::assertSame(0, substr_count($this->render(), '<div class="osmalert">'));
    }

    #[Test]
    public function pageCacheEndsWhenAMarkerAppears(): void
    {
        $start = (int)ceil((time() + 600) / 60) * 60;
        $this->insertMarker(['uid' => 1]);
        $this->insertMarker(['uid' => 2, 'starttime' => $start]);
        $this->insertPlugin(5, ['MapRecord' => 'tx_rtsimpleosm_domain_model_osm_1,tx_rtsimpleosm_domain_model_osm_2']);

        self::assertSame(1, substr_count($this->render(), '"latlng"'));
        self::assertEqualsWithDelta($start, $this->getPageCacheExpiration(), 2);
    }

    #[Test]
    public function pageCacheIsNotShortenedWithoutScheduledMarker(): void
    {
        $this->insertMarker(['uid' => 1]);
        $this->insertMarker(['uid' => 2, 'starttime' => time() + 600]);
        $this->insertPlugin(5, []);
        $this->render();

        self::assertEqualsWithDelta(time() + 86400, $this->getPageCacheExpiration(), 60);
    }

    private function render(?int $backendUser = null): string
    {
        $context = $backendUser === null ? null : (new InternalRequestContext())->withBackendUserId($backendUser)->withWorkspaceId(0);

        return (string)$this->executeFrontendSubRequest(new InternalRequest('https://example.org/'), $context)->getBody();
    }

    private function getPageCacheExpiration(): int
    {
        return (int)$this->getConnectionPool()->getConnectionForTable('cache_pages')->select(['expires'], 'cache_pages')->fetchOne();
    }

    private function insertMarker(array $row): void
    {
        $this->insert('tx_rtsimpleosm_domain_model_osm', $row + ['pid' => 1, 'title' => 'Marker', 'address' => 'x', 'latitude' => '46.2', 'longitude' => '6.1']);
    }

    private function insertPlugin(int $uid, array $settings): void
    {
        $fields = '';
        foreach ($settings + ['MapRecord' => 'tx_rtsimpleosm_domain_model_osm_1'] as $name => $value) {
            $fields .= '<field index="settings.' . $name . '"><value index="vDEF">' . $value . '</value></field>';
        }
        $this->insert('tt_content', [
            'uid' => $uid, 'pid' => 1, 'sorting' => 1, 'CType' => 'list', 'list_type' => 'rtsimpleosm_sosm',
            'pi_flexform' => '<?xml version="1.0" encoding="utf-8"?><T3FlexForms><data><sheet index="s"><language index="lDEF">' . $fields . '</language></sheet></data></T3FlexForms>',
        ]);
    }

    private function insert(string $table, array $row): void
    {
        $this->getConnectionPool()->getConnectionForTable($table)->insert($table, $row);
    }
}
