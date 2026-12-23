<?php

/**
 * Portaliq Row Status Keys Test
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

use OCA\Portaliq\Contribution\RowStatusKeys;
use PHPUnit\Framework\TestCase;

/**
 * The status tones, labels and notes a rows or cards block may declare: only
 * known tones, bounded text, and notes whose fields the collection projects.
 *
 * @covers \OCA\Portaliq\Contribution\RowStatusKeys
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-name-the-words-of-its-status
 */
class RowStatusKeysTest extends TestCase {

	private function keys(): RowStatusKeys {
		return new RowStatusKeys(static fn (?array $collection, mixed $field): bool => is_string($field) === true && in_array($field, ['closedAt', 'reason'], true));
	}//end keys()

	public function testOnlyKnownTonesAreKeptAndOnlyOnRowsAndCards(): void {
		$block = ['statusTones' => ['open' => 'success', 'late' => 'angry', '' => 'error', 'wait' => 'warning']];

		$this->assertSame(['statusTones' => ['open' => 'success', 'wait' => 'warning']], $this->keys()->keys('rows', $block, null));
		$this->assertSame(['statusTones' => ['open' => 'success', 'wait' => 'warning']], $this->keys()->keys('cards', $block, null));
		$this->assertSame([], $this->keys()->keys('table', $block, null));
		$this->assertSame([], $this->keys()->keys('rows', ['statusTones' => ['late' => 'angry']], null));
		$this->assertSame([], $this->keys()->keys('rows', ['statusTones' => 'x'], null));
	}//end testOnlyKnownTonesAreKeptAndOnlyOnRowsAndCards()

	public function testTonesAreCappedAtTwenty(): void {
		$tones = [];
		foreach (range(1, 30) as $number) {
			$tones['s' . $number] = 'neutral';
		}

		$this->assertCount(20, $this->keys()->keys('rows', ['statusTones' => $tones], null)['statusTones']);
	}//end testTonesAreCappedAtTwenty()

	public function testLabelsAreTrimmedAndBounded(): void {
		$block = ['statusLabels' => ['open' => ' Open ', 'blank' => '  ', 'long' => str_repeat('x', 81), 'n' => 5, '' => 'x']];

		$this->assertSame(['statusLabels' => ['open' => 'Open']], $this->keys()->keys('cards', $block, null));
		$this->assertSame([], $this->keys()->keys('table', $block, null));
		$this->assertSame([], $this->keys()->keys('rows', ['statusLabels' => 'x'], null));
	}//end testLabelsAreTrimmedAndBounded()

	public function testNotesNeedAProjectedFieldAndOnlyShowOnRows(): void {
		$block = ['statusNotes' => [
			'closed' => ['field' => 'closedAt', 'atField' => 'reason', 'template' => ' Closed on {date} '],
			'nofield' => ['field' => 'secret', 'template' => 'x'],
			'plain' => ['field' => 'reason', 'atField' => 'secret', 'template' => '   '],
			'bad' => 'x',
			'' => ['field' => 'reason'],
		]];

		$this->assertSame(['statusNotes' => [
			'closed' => ['field' => 'closedAt', 'atField' => 'reason', 'template' => 'Closed on {date}'],
			'plain' => ['field' => 'reason'],
		]], $this->keys()->keys('rows', $block, ['id' => 'c']));
		$this->assertSame([], $this->keys()->keys('cards', $block, ['id' => 'c']));
		$this->assertSame([], $this->keys()->keys('rows', ['statusNotes' => 'x'], null));
	}//end testNotesNeedAProjectedFieldAndOnlyShowOnRows()

	public function testATemplateOverEightyCharactersIsDropped(): void {
		$block = ['statusNotes' => ['a' => ['field' => 'reason', 'template' => str_repeat('t', 81)]]];

		$this->assertSame(['statusNotes' => ['a' => ['field' => 'reason']]], $this->keys()->keys('rows', $block, null));
	}//end testATemplateOverEightyCharactersIsDropped()
}//end class
