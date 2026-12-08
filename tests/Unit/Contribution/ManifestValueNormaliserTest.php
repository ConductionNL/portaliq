<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ManifestValueNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Contribution\ManifestValueNormaliser
 */
class ManifestValueNormaliserTest extends TestCase {
	public function testIsStringKeyedScalarMap(): void {
		$normaliser = new ManifestValueNormaliser();

		$this->assertFalse($normaliser->isStringKeyedScalarMap('nope'));
		$this->assertFalse($normaliser->isStringKeyedScalarMap([]));
		$this->assertFalse($normaliser->isStringKeyedScalarMap(['a', 'b']));
		$this->assertFalse($normaliser->isStringKeyedScalarMap(['a' => ['nested']]));
		$this->assertTrue($normaliser->isStringKeyedScalarMap(['a' => 'x', 'b' => 1, 'c' => null]));
	}
}
