<?php

declare(strict_types=1);

namespace SYRADEV\RtSimpleosm\Tests\Functional\Domain\Repository;

/***
 *
 * This file is part of the "Simple OpenStreetMap" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 ***/

use PHPUnit\Framework\Attributes\Test;
use SYRADEV\RtSimpleosm\Domain\Repository\OsmRepository;
use SYRADEV\RtSimpleosm\Tests\Functional\AbstractMapTestCase;

final class OsmRepositoryTest extends AbstractMapTestCase
{
    #[Test]
    public function nextVisibilityChangeIsTheEarliestStartOrEndTimeOfTheSelection(): void
    {
        $now = 1800000000;
        $this->insert(self::MAP, ['uid' => 10, 'pid' => 1, 'title' => 'Starts later', 'starttime' => $now + 7200]);
        $this->insert(self::MAP, ['uid' => 11, 'pid' => 1, 'title' => 'Ends before', 'endtime' => $now + 3600]);
        $this->insert(self::MAP, ['uid' => 12, 'pid' => 1, 'title' => 'Not selected', 'endtime' => $now + 60]);

        $subject = $this->get(OsmRepository::class);

        self::assertSame($now + 3600, $subject->findNextVisibilityChange(self::MAP . '_1,' . self::MAP . '_10,' . self::MAP . '_11', $now));
        self::assertSame($now + 7200, $subject->findNextVisibilityChange(self::MAP . '_1,' . self::MAP . '_10', $now));
        self::assertNull($subject->findNextVisibilityChange(self::MAP . '_1,tt_address_1', $now));
    }
}
