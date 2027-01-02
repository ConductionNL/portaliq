<?php

/**
 * Portaliq Documents Block Extras Test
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

use OCA\Portaliq\Contribution\DocumentsBlockExtras;
use PHPUnit\Framework\TestCase;

/**
 * A documents block keeps an extra group only with a heading and a register
 * and schema slug, at most five of them, and a bundle label only when short.
 *
 * @covers \OCA\Portaliq\Contribution\DocumentsBlockExtras
 *
 * @spec openspec/changes/archive/2026-11-29-documents-grouped-per-record/tasks.md#task-1
 */
class DocumentsBlockExtrasTest extends TestCase {

	private const GROUP = ['label' => ' Permits ', 'register' => 'permits', 'schema' => 'permit_doc-2'];

	public function testAWellFormedGroupIsKeptWithItsLabelTrimmed(): void {
		$out = (new DocumentsBlockExtras())->extraGroups([self::GROUP]);

		$this->assertSame([['label' => 'Permits', 'register' => 'permits', 'schema' => 'permit_doc-2']], $out);
	}//end testAWellFormedGroupIsKeptWithItsLabelTrimmed()

	public function testAGroupWithoutAHeadingOrWithABadSlugIsDropped(): void {
		$groups = [
			['label' => '   '] + self::GROUP,
			['register' => 'Permits'] + self::GROUP,
			['register' => 7] + self::GROUP,
			['schema' => '-leading-dash'] + self::GROUP,
			['schema' => str_repeat('a', 65)] + self::GROUP,
			['schema' => null] + self::GROUP,
			['register' => "permits\n"] + self::GROUP,
			'not a group',
			self::GROUP,
		];

		$out = (new DocumentsBlockExtras())->extraGroups($groups);

		$this->assertCount(1, $out);
		$this->assertSame('permits', $out[0]['register']);
	}//end testAGroupWithoutAHeadingOrWithABadSlugIsDropped()

	public function testASixtyFourCharacterSlugIsTheLongestKept(): void {
		$slug = str_repeat('a', 64);

		$out = (new DocumentsBlockExtras())->extraGroups([['schema' => $slug] + self::GROUP]);

		$this->assertSame($slug, $out[0]['schema']);
	}//end testASixtyFourCharacterSlugIsTheLongestKept()

	public function testAtMostFiveGroupsAreKept(): void {
		$out = (new DocumentsBlockExtras())->extraGroups(array_fill(0, 7, self::GROUP));

		$this->assertCount(5, $out);
	}//end testAtMostFiveGroupsAreKept()

	public function testOnlyAListOfGroupsIsRead(): void {
		$extras = new DocumentsBlockExtras();

		$this->assertSame([], $extras->extraGroups('permits'));
		$this->assertSame([], $extras->extraGroups(['first' => self::GROUP]));
	}//end testOnlyAListOfGroupsIsRead()

	public function testTheBundleLabelIsAShortStringOrTheLabelKey(): void {
		$extras = new DocumentsBlockExtras();

		$this->assertSame('Download all', $extras->bundleLabel(' Download all '));
		$this->assertSame('Download all', $extras->bundleLabel(['label' => 'Download all']));
		$this->assertSame('', $extras->bundleLabel(str_repeat('x', 121)));
		$this->assertSame(str_repeat('x', 120), $extras->bundleLabel(str_repeat('x', 120)));
		$this->assertSame('', $extras->bundleLabel(12));
	}//end testTheBundleLabelIsAShortStringOrTheLabelKey()
}//end class
