<?php

/**
 * Unit tests for BlockNoteChip: a note chip names an app, a collection and a field, all well-formed.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Pure projection of a declared portal block, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNoteChip;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The chip on a block note.
 */
class BlockNoteChipTest extends TestCase {

	/**
	 * A well-formed chip is projected as it is.
	 *
	 * @return void
	 */
	public function testWellFormedChipIsProjected(): void {
		$chip = ['app' => 'pipelinq', 'collection' => 'lead-items', 'field' => 'status_1'];

		$this->assertSame(['chip' => $chip], (new BlockNoteChip())->project(['chip' => $chip + ['extra' => 'x']]));
	}

	/**
	 * Notes whose chip is missing or malformed.
	 *
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function malformed(): array {
		$ok = ['app' => 'pipelinq', 'collection' => 'leads', 'field' => 'status'];

		return [
			'no chip' => [[]],
			'chip not an array' => [['chip' => 'x']],
			'app with capital' => [['chip' => ['app' => 'Pipelinq'] + $ok]],
			'app starts with a digit' => [['chip' => ['app' => '1app'] + $ok]],
			'collection with a space' => [['chip' => ['collection' => 'a b'] + $ok]],
			'field with a dash' => [['chip' => ['field' => 'a-b'] + $ok]],
			'field missing' => [['chip' => ['app' => 'pipelinq', 'collection' => 'leads']]],
			'app not text' => [['chip' => ['app' => 5] + $ok]],
		];
	}

	/**
	 * A malformed chip projects to nothing.
	 *
	 * @param array<string, mixed> $note The note.
	 *
	 * @return void
	 */
	#[DataProvider('malformed')]
	public function testMalformedChipProjectsToNothing(array $note): void {
		$this->assertSame([], (new BlockNoteChip())->project($note));
	}
}//end class
