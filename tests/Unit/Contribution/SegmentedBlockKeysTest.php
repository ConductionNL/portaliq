<?php

/**
 * Portaliq Segmented Block Keys Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\SegmentedBlockKeys;
use PHPUnit\Framework\TestCase;

/**
 * A segmented block: only declared as `segmented`, with named segments, a
 * known tone, a positive target and a bounded unit.
 *
 * @covers \OCA\Portaliq\Contribution\SegmentedBlockKeys
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-overview-blocks-may-take-the-school-displays
 */
class SegmentedBlockKeysTest extends TestCase {

	public function testOnlyASegmentedDisplayYieldsKeys(): void {
		$segments = [['field' => 'a', 'label' => 'A']];
		$keys     = new SegmentedBlockKeys();

		$this->assertSame([], $keys->keys(['segments' => $segments]));
		$this->assertSame([], $keys->keys(['display' => 'rows', 'segments' => $segments]));
		$this->assertSame([], $keys->keys(['display' => 'segmented']));
		$this->assertSame([], $keys->keys(['display' => 'segmented', 'segments' => [['field' => '', 'label' => 'A'], ['field' => 'a'], 'x']]));
	}//end testOnlyASegmentedDisplayYieldsKeys()

	public function testSegmentsKeepFieldLabelAndAKnownToneDefaultingToPositive(): void {
		$block = ['display' => 'segmented', 'segments' => [
			['field' => 'done', 'label' => ' Done '],
			['field' => 'busy', 'label' => 'Busy', 'tone' => 'waiting'],
			['field' => 'late', 'label' => 'Late', 'tone' => 'warning'],
			['field' => 'odd', 'label' => 'Odd', 'tone' => 'purple'],
		]];

		$this->assertSame([
			['field' => 'done', 'label' => 'Done', 'tone' => 'positive'],
			['field' => 'busy', 'label' => 'Busy', 'tone' => 'waiting'],
			['field' => 'late', 'label' => 'Late', 'tone' => 'warning'],
			['field' => 'odd', 'label' => 'Odd', 'tone' => 'positive'],
		], (new SegmentedBlockKeys())->keys($block)['segments']);
	}//end testSegmentsKeepFieldLabelAndAKnownToneDefaultingToPositive()

	public function testAtMostFiveSegmentsSurvive(): void {
		$segments = [];
		foreach (range(1, 8) as $n) {
			$segments[] = ['field' => 'f' . $n, 'label' => 'L' . $n];
		}

		$out = (new SegmentedBlockKeys())->keys(['display' => 'segmented', 'segments' => $segments]);

		$this->assertCount(5, $out['segments']);
		$this->assertSame('f5', $out['segments'][4]['field']);
	}//end testAtMostFiveSegmentsSurvive()

	public function testTotalFieldTargetAndUnitAreOptionalAndChecked(): void {
		$base = ['display' => 'segmented', 'segments' => [['field' => 'a', 'label' => 'A']]];
		$keys = new SegmentedBlockKeys();

		$full = $keys->keys($base + ['totalField' => 'all', 'target' => 12.5, 'unit' => ' uur ']);
		$this->assertSame('all', $full['totalField']);
		$this->assertSame(12.5, $full['target']);
		$this->assertSame('uur', $full['unit']);
		$this->assertSame(8, $keys->keys($base + ['target' => 8])['target']);

		$none = $keys->keys($base + ['totalField' => ' ', 'target' => 0, 'unit' => '  ']);
		$this->assertSame(['display', 'segments'], array_keys($none));
		$this->assertArrayNotHasKey('target', $keys->keys($base + ['target' => -3]));
		$this->assertArrayNotHasKey('target', $keys->keys($base + ['target' => '9']));
		$this->assertArrayNotHasKey('unit', $keys->keys($base + ['unit' => str_repeat('u', 61)]));
		$this->assertArrayHasKey('unit', $keys->keys($base + ['unit' => str_repeat('u', 60)]));
	}//end testTotalFieldTargetAndUnitAreOptionalAndChecked()
}//end class
