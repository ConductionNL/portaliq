<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCA\Portaliq\Service\DeclaredAudienceRows;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \OCA\Portaliq\Service\DeclaredAudienceRows
 */
class DeclaredAudienceRowsTest extends TestCase {
	public function testACollectionWithoutAnIdReadsNoRows(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->never())->method($this->anything());
		$rows = new DeclaredAudienceRows(
			registry: $this->createMock(PortalContributionRegistryInterface::class),
			reader: $reader,
			logger: $this->createMock(LoggerInterface::class)
		);

		$this->assertSame([], $rows->rows(contribution: ['appId' => 'schooliq'], collectionId: '', subject: ['subjectRef' => 'p1', 'audience' => 'pupil']));
	}
}
