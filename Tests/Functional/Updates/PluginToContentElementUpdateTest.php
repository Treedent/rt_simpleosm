<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional\Updates;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

use PHPUnit\Framework\Attributes\Test;
use SYRADEV\RtSimpleosm\Tests\Functional\AbstractMapTestCase;
use SYRADEV\RtSimpleosm\Updates\PluginToContentElementUpdate;
use TYPO3\CMS\Backend\Utility\BackendUtility;

final class PluginToContentElementUpdateTest extends AbstractMapTestCase
{
    protected array $testExtensionsToLoad = [
        'friendsoftypo3/tt-address',
        'syradev/rt_simpleosm',
        __DIR__ . '/../Fixtures/Extensions/legacy_list_type',
    ];

    #[Test]
    public function pluginsAndPermissionsAreConverted(): void
    {
        $flexForm = $this->getFlexForm(self::MAP . '_1');
        $map = $this->insert('tt_content', ['pid' => 1, 'CType' => 'list', 'list_type' => 'rtsimpleosm_sosm', 'pi_flexform' => $flexForm]);
        $other = $this->insert('tt_content', ['pid' => 1, 'CType' => 'list', 'list_type' => 'other_plugin']);
        $group = $this->insert('be_groups', ['title' => 'Editors', 'explicit_allowdeny' => 'tt_content:CType:text,tt_content:list_type:rtsimpleosm_sosm']);

        $subject = new PluginToContentElementUpdate($this->getConnectionPool());

        self::assertTrue($subject->updateNecessary());
        self::assertTrue($subject->executeUpdate());
        self::assertFalse($subject->updateNecessary());

        $row = BackendUtility::getRecord('tt_content', $map);
        self::assertSame('rtsimpleosm_sosm', $row['CType']);
        self::assertSame('', $row['list_type']);
        self::assertSame($flexForm, $row['pi_flexform']);
        self::assertSame('other_plugin', BackendUtility::getRecord('tt_content', $other)['list_type']);
        self::assertSame('tt_content:CType:text,tt_content:CType:rtsimpleosm_sosm', BackendUtility::getRecord('be_groups', $group)['explicit_allowdeny']);
    }
}
