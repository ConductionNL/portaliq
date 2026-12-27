<?php

/**
 * Unit tests for the chip a side-column note may show.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-chip-from-the-visitors-own-row
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNoteChip;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A chip is kept only when its app, collection and field are plain names.
 */
class BlockNoteChipTest extends TestCase {

	/**
	 * A well formed chip is kept as written, with names only.
	 *
	 * @return void
	 */
	public function testAWellFormedChipIsKept(): void {
		$chip = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'supportTier', 'value' => 'never kept'];

		$kept = (new BlockNoteChip())->project(note: ['chip' => $chip]);

		$this->assertSame(
			expected: ['chip' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'supportTier']],
			actual: $kept
		);
	}//end testAWellFormedChipIsKept()

	/**
	 * Chips that are not made of plain names, or are missing a part.
	 *
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function badChips(): array {
		$good = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'supportTier'];

		return [
			'no chip'                  => [[]],
			'a chip that is no map'    => [['chip' => 'stackiq']],
			'an app with a capital'    => [['chip' => [...$good, 'app' => 'Stackiq']]],
			'an app with a dash'       => [['chip' => [...$good, 'app' => 'stack-iq']]],
			'an app starting with a 1' => [['chip' => [...$good, 'app' => '1stackiq']]],
			'an app that is no string' => [['chip' => [...$good, 'app' => 7]]],
			'no collection'            => [['chip' => ['app' => 'stackiq', 'field' => 'supportTier']]],
			'a collection with a path' => [['chip' => [...$good, 'collection' => '../secret']]],
			'a collection with space'  => [['chip' => [...$good, 'collection' => 'client environments']]],
			'a collection no string'   => [['chip' => [...$good, 'collection' => ['clientEnvironments']]]],
			'a field with a dash'      => [['chip' => [...$good, 'field' => 'support-tier']]],
			'a field starting with 1'  => [['chip' => [...$good, 'field' => '1tier']]],
			'no field'                 => [['chip' => ['app' => 'stackiq', 'collection' => 'clientEnvironments']]],
		];
	}//end badChips()

	/**
	 * A chip with a malformed part is dropped whole.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return void
	 */
	#[DataProvider('badChips')]
	public function testAMalformedChipIsDropped(array $note): void {
		$this->assertSame(expected: [], actual: (new BlockNoteChip())->project(note: $note));
	}//end testAMalformedChipIsDropped()

	/**
	 * A collection may carry dashes and capitals, an app and a field may not carry dashes.
	 *
	 * @return void
	 */
	public function testACollectionMayCarryADash(): void {
		$kept = (new BlockNoteChip())->project(note: ['chip' => ['app' => 'keepiq', 'collection' => 'credential-Handovers', 'field' => 'status']]);

		$this->assertSame(expected: 'credential-Handovers', actual: $kept['chip']['collection']);
	}//end testACollectionMayCarryADash()
}//end class
