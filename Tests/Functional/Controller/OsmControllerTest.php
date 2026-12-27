<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional\Controller;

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
use SYRADEV\RtSimpleosm\Tests\Functional\AbstractMapTestCase;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequest;
use TYPO3\TestingFramework\Core\Functional\Framework\Frontend\InternalRequestContext;

final class OsmControllerTest extends AbstractMapTestCase
{
    #[Test]
    public function markersAreDisplayedInTheOrderOfTheSelection(): void
    {
        $this->createSite('strict');
        $uid = $this->insertMap('tt_address_1,' . self::MAP . '_2,' . self::MAP . '_1', header: 'Our <offices>');

        $html = $this->getHtml('/');

        self::assertSame(['Jane Doe', 'Rhone', 'Lake'], $this->getMarkerTitles($html));
        self::assertStringContainsString('id="map_' . $uid . '"', $html);
        self::assertStringContainsString('aria-label="Map - Our &lt;offices&gt;"', $html);
        self::assertStringContainsString('/simpleosm.js', $html);
    }

    public static function fallbackTypes(): array
    {
        return ['strict' => ['strict'], 'fallback' => ['fallback'], 'free' => ['free']];
    }

    /**
     * Since TYPO3 14.3, Extbase leaves out records without translation if the fallback type is "strict"
     */
    #[Test]
    #[DataProvider('fallbackTypes')]
    public function recordsWithoutTranslationAreDisplayedInTheDefaultLanguage(string $fallbackType): void
    {
        $this->createSite($fallbackType);
        $this->insertMap(self::MAP . '_1,' . self::MAP . '_2,tt_address_1', 1);

        $html = $this->getHtml('/fr/');

        self::assertSame(['Lac', 'Rhone', 'Jane Doe'], $this->getMarkerTitles($html));
        self::assertStringContainsString('aria-label="Carte"', $html);
    }

    #[Test]
    public function onlyEditorsSeeTheMessageOfAMapWithoutValidRecord(): void
    {
        $this->createSite('strict');
        $this->insertMap(self::MAP . '_4');

        self::assertStringNotContainsString('osmalert', $this->getHtml('/'));
        // The page now comes from the cache
        self::assertStringContainsString('class="osmalert"', $this->getHtml('/', 1));
        self::assertStringNotContainsString('osmalert', $this->getHtml('/'));
    }

    private function createSite(string $fallbackType): void
    {
        $folder = Environment::getConfigPath() . '/sites/main';
        GeneralUtility::mkdir_deep($folder);
        file_put_contents($folder . '/config.yaml', <<<YAML
            rootPageId: 1
            base: 'http://localhost/'
            dependencies: [typo3/fluid-styled-content, syradev/rt-simpleosm]
            languages:
              - { languageId: 0, title: English, locale: en_US.UTF-8, base: / }
              - { languageId: 1, title: French, locale: fr_FR.UTF-8, base: /fr/, fallbackType: $fallbackType }
            YAML);
        file_put_contents($folder . '/setup.typoscript', "page = PAGE\npage.10 < styles.content.get\n");
    }

    private function getHtml(string $path, int $backendUser = 0): string
    {
        $context = new InternalRequestContext();
        if ($backendUser > 0) {
            $context = $context->withBackendUserId($backendUser);
        }
        $response = $this->executeFrontendSubRequest(new InternalRequest('http://localhost' . $path), $context);
        self::assertSame(200, $response->getStatusCode());

        return (string)$response->getBody();
    }

    /**
     * @return list<string>
     */
    private function getMarkerTitles(string $html): array
    {
        self::assertSame(1, preg_match('/data-rt-simpleosm="([^"]*)"/', $html, $match));
        $configuration = json_decode(html_entity_decode($match[1], ENT_QUOTES), true, 512, JSON_THROW_ON_ERROR);

        return array_column($configuration['markers'], 'title');
    }
}
