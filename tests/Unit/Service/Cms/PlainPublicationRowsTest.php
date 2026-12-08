<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainPublicationRows;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Cms\PlainPublicationRows
 */
class PlainPublicationRowsTest extends TestCase {
	public function testAFileWithoutANameIsCalledDocument(): void {
		$document = (new PlainPublicationRows())->document(file: ['extension' => 'pdf', 'size' => -5]);

		$this->assertSame('Document', $document['name']);
		$this->assertSame('PDF', $document['type']);
		$this->assertSame(0, $document['size']);
		$this->assertSame('', $document['href']);
	}
}
