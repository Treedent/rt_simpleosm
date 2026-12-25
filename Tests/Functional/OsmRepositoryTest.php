<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use SYRADEV\RtSimpleosm\Domain\Model\Osm;
use SYRADEV\RtSimpleosm\Domain\Repository\OsmRepository;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Context\WorkspaceAspect;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class OsmRepositoryTest extends FunctionalTestCase
{
    private const MAP = 'tx_rtsimpleosm_domain_model_osm';
    private const ADDRESS = 'tt_address';

    protected array $testExtensionsToLoad = ['friendsoftypo3/tt-address', 'syradev/rt_simpleosm'];

    protected function setUp(): void
    {
        parent::setUp();
        $GLOBALS['TYPO3_REQUEST'] = (new ServerRequest('https://example.org/'))
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_FE);
        foreach ([self::MAP => 'title', self::ADDRESS => 'name'] as $table => $title) {
            $this->insert($table, ['uid' => 1, $title => 'One']);
            $this->insert($table, ['uid' => 2, $title => 'Two']);
            $this->insert($table, ['uid' => 3, $title => 'Deux', 'sys_language_uid' => 1, 'l10n_parent' => 2]);
            $this->insert($table, ['uid' => 4, $title => 'Hidden', 'hidden' => 1]);
        }
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['TYPO3_REQUEST']);
        parent::tearDown();
    }

    public static function languages(): array
    {
        $default = new LanguageAspect(0, 0, LanguageAspect::OVERLAYS_MIXED);
        $fallback = new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_MIXED, [0]);
        $strict = new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_ON_WITH_FLOATING);
        $free = new LanguageAspect(1, 1, LanguageAspect::OVERLAYS_OFF);
        $cases = [];
        foreach ([self::MAP, self::ADDRESS] as $table) {
            $cases += [
                "$table, default language" => [$table, $default, [2, 4, 1], ['Two', 'One']],
                "$table, fallback" => [$table, $fallback, [2, 4, 1], ['Deux', 'One']],
                "$table, strict" => [$table, $strict, [2, 4, 1], ['Deux', 'One']],
                "$table, free" => [$table, $free, [2, 4, 1], ['Deux', 'One']],
                "$table, translated record selected" => [$table, $fallback, [3], ['Deux']],
                "$table, translated record selected, strict" => [$table, $strict, [3], ['Deux']],
                "$table, translated record selected, free" => [$table, $free, [3], ['Deux']],
                "$table, translated record selected, default language" => [$table, $default, [3], ['Deux']],
                "$table, record and translation selected" => [$table, $default, [3, 2], ['Deux', 'Two']],
            ];
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('languages')]
    public function selectedRecordsAreFoundInEveryLanguageMode(string $table, LanguageAspect $language, array $uids, array $expected): void
    {
        $this->get(Context::class)->setAspect('language', $language);

        self::assertSame($expected, $this->titles(implode(',', array_map(static fn(int $uid): string => $table . '_' . $uid, $uids))));
    }

    /**
     * tt_address 9 does not fill the field "name" any more
     */
    public static function addressNames(): array
    {
        return [
            'person' => [['name' => null, 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'company' => 'Engines'], 'Ada Lovelace'],
            'person with middle name' => [['name' => '', 'first_name' => 'Ada', 'middle_name' => 'King', 'last_name' => 'Lovelace'], 'Ada King Lovelace'],
            'last name only' => [['name' => null, 'last_name' => 'Lovelace'], 'Lovelace'],
            'company' => [['name' => null, 'first_name' => '', 'last_name' => '', 'company' => 'Engines'], 'Engines'],
            'name of older versions' => [['name' => 'Countess', 'first_name' => 'Ada', 'last_name' => 'Lovelace'], 'Countess'],
            'nothing' => [['name' => null], ''],
        ];
    }

    #[Test]
    #[DataProvider('addressNames')]
    public function titleOfAnAddressIsItsNameOrCompany(array $fields, string $expected): void
    {
        $this->insert(self::ADDRESS, $fields + ['uid' => 9]);

        self::assertSame([$expected], $this->titles('tt_address_9'));
    }

    #[Test]
    public function orderOfTheSelectionIsKeptAcrossTables(): void
    {
        $this->insert(self::ADDRESS, ['uid' => 9, 'name' => 'Address']);

        self::assertSame(['Two', 'Address', 'One'], $this->titles('tx_rtsimpleosm_domain_model_osm_2,tt_address_9,tx_rtsimpleosm_domain_model_osm_1'));
    }

    #[Test]
    public function restrictedAddressIsOnlyFoundByItsUserGroup(): void
    {
        $this->insert(self::ADDRESS, ['uid' => 9, 'name' => 'Members', 'fe_group' => '5']);

        self::assertSame([], $this->titles('tt_address_9'));

        $user = new class () extends UserAspect {
            public function getGroupIds(): array
            {
                return [0, -2, 5];
            }
        };
        $this->get(Context::class)->setAspect('frontend.user', $user);
        self::assertSame(['Members'], $this->titles('tt_address_9'));
    }

    #[Test]
    public function workspaceVersionOfAnAddressIsOnlyFoundInItsWorkspace(): void
    {
        $this->insert(self::ADDRESS, ['uid' => 9, 'name' => 'Draft', 't3ver_oid' => 1, 't3ver_wsid' => 7]);

        self::assertSame(['One'], $this->titles('tt_address_1'));

        $this->get(Context::class)->setAspect('workspace', new WorkspaceAspect(7));
        self::assertSame(['Draft'], $this->titles('tt_address_1'));
    }

    #[Test]
    public function nextVisibilityChangeConsidersSelectedRecordsAndTheirTranslations(): void
    {
        $now = 1800000000;
        $repository = $this->get(OsmRepository::class);
        foreach ([self::MAP => 'title', self::ADDRESS => 'name'] as $table => $title) {
            $this->insert($table, ['uid' => 10, $title => 'Past', 'starttime' => $now - 60]);
            $this->insert($table, ['uid' => 11, $title => 'Later', 'starttime' => $now + 900, 'endtime' => $now + 2000]);
            $this->insert($table, ['uid' => 12, $title => 'Ends', 'endtime' => $now + 600]);
            $this->insert($table, ['uid' => 13, $title => 'Translation', 'starttime' => $now + 300, 'sys_language_uid' => 1, 'l10n_parent' => 1]);

            self::assertNull($repository->findNextVisibilityChange("{$table}_10,{$table}_2", $now));
            self::assertSame($now + 900, $repository->findNextVisibilityChange("{$table}_10,{$table}_11", $now));
            self::assertSame($now + 600, $repository->findNextVisibilityChange("{$table}_11,{$table}_12", $now));
            self::assertSame($now + 300, $repository->findNextVisibilityChange("{$table}_1,{$table}_12", $now));
        }
    }

    private function insert(string $table, array $row): void
    {
        $row += ['pid' => 1, 'latitude' => '46.2', 'longitude' => '6.1', 'address' => ''];
        $this->getConnectionPool()->getConnectionForTable($table)->insert($table, $row);
    }

    private function titles(string $selection): array
    {
        return array_map(static fn(Osm $marker): string => $marker->getTitle(), $this->get(OsmRepository::class)->findBySelection($selection));
    }
}
