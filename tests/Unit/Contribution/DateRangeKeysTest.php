<?php

/**
 * DateRangeKeys: one named-days question for a first and a last day.
 *
 * @category Tests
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
 *
 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\DateRangeKeys;
use OCA\Portaliq\Contribution\FieldWidgetNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * The range keys of a named-days field.
 *
 * @covers \OCA\Portaliq\Contribution\DateRangeKeys
 * @covers \OCA\Portaliq\Contribution\FieldWidgetNormaliser
 */
class DateRangeKeysTest extends TestCase {
	/**
	 * The absence form as learniq declares it, after the input hints.
	 *
	 * @param array<string, mixed> $from The start field's config.
	 * @param array<string, mixed> $to   The end field's config.
	 *
	 * @return array<string, mixed>
	 */
	private function action(array $from, array $to = ['input' => 'date']): array {
		return [
			'id' => 'createExcuseRequest',
			'fields' => ['dateFrom', 'dateTo', 'reasonKind'],
			'fieldConfigs' => [
				'dateFrom' => $from,
				'dateTo' => $to,
				'reasonKind' => ['label' => 'Waarom?'],
			],
		];
	}//end action()

	/**
	 * A named-days field keeps the end field and the open-end card it declares.
	 *
	 * @return void
	 */
	public function testANamedDaysFieldKeepsItsEndAndItsOpenEndCard(): void {
		$entry = (new FieldWidgetNormaliser())->apply(
			entry: ['label' => 'Wanneer?'],
			source: ['widget' => 'dateChoices', 'rangeEnd' => ' dateTo ', 'openEndLabel' => 'Tot hij weer beter is']
		);

		$this->assertSame(
			expected: [
				'label'        => 'Wanneer?',
				'widget'       => 'dateChoices',
				'dateChoices'  => 2,
				'rangeEnd'     => 'dateTo',
				'openEndLabel' => 'Tot hij weer beter is',
			],
			actual: $entry
		);
	}//end testANamedDaysFieldKeepsItsEndAndItsOpenEndCard()

	/**
	 * Without a well formed end there is no open-end card, and no key on any other widget.
	 *
	 * @return void
	 */
	public function testAnOpenEndCardNeedsAnEnd(): void {
		$keys = new DateRangeKeys();
		foreach ([[], ['rangeEnd' => ''], ['rangeEnd' => 7], ['rangeEnd' => str_repeat('x', 101)]] as $source) {
			$this->assertSame(
				expected: ['widget' => 'dateChoices'],
				actual: $keys->apply(entry: ['widget' => 'dateChoices'], source: $source + ['openEndLabel' => 'Tot later'])
			);
		}

		$this->assertSame(
			expected: ['key' => 'k', 'widget' => 'choices'],
			actual: (new FieldWidgetNormaliser())->apply(entry: ['key' => 'k'], source: ['widget' => 'choices', 'rangeEnd' => 'dateTo'])
		);
		$this->assertSame(
			expected: ['widget' => 'dateChoices', 'rangeEnd' => 'dateTo'],
			actual: $keys->apply(entry: ['widget' => 'dateChoices'], source: ['rangeEnd' => 'dateTo', 'openEndLabel' => str_repeat('x', 201)])
		);
	}//end testAnOpenEndCardNeedsAnEnd()

	/**
	 * The keys survive reconcile when the end is another declared date field.
	 *
	 * @return void
	 */
	public function testTheEndStaysWhenItIsAnotherDateFieldOfTheAction(): void {
		$from = ['input' => 'date', 'widget' => 'dateChoices', 'dateChoices' => 2, 'rangeEnd' => 'dateTo', 'openEndLabel' => 'Tot hij weer beter is'];

		$action = (new FieldWidgetNormaliser())->reconcile(action: $this->action(from: $from));

		$this->assertSame(expected: $from, actual: $action['fieldConfigs']['dateFrom']);
	}//end testTheEndStaysWhenItIsAnotherDateFieldOfTheAction()

	/**
	 * An end that is the field itself, undeclared, no date, or on a field that lost its named days goes, with its card.
	 *
	 * @return void
	 */
	public function testAnEndThatDoesNotFitIsDropped(): void {
		$named = ['input' => 'date', 'widget' => 'dateChoices', 'dateChoices' => 2, 'openEndLabel' => 'Tot later'];
		$cases = [
			'itself' => [$named + ['rangeEnd' => 'dateFrom'], ['input' => 'date']],
			'undeclared' => [$named + ['rangeEnd' => 'dateUntil'], ['input' => 'date']],
			'not a date' => [$named + ['rangeEnd' => 'dateTo'], ['input' => 'number']],
			'no config' => [$named + ['rangeEnd' => 'reasonKindless'], ['input' => 'date']],
		];
		foreach ($cases as $name => [$from, $to]) {
			$action = (new FieldWidgetNormaliser())->reconcile(action: $this->action(from: $from, to: $to));
			$this->assertSame(
				expected: ['input' => 'date', 'widget' => 'dateChoices', 'dateChoices' => 2],
				actual: $action['fieldConfigs']['dateFrom'],
				message: $name
			);
		}

		// A start field that is no date loses its named days, and so its end.
		$action = (new FieldWidgetNormaliser())->reconcile(
			action: $this->action(from: ['input' => 'number', 'widget' => 'dateChoices', 'dateChoices' => 2, 'rangeEnd' => 'dateTo'])
		);
		$this->assertSame(expected: ['input' => 'number'], actual: $action['fieldConfigs']['dateFrom']);
	}//end testAnEndThatDoesNotFitIsDropped()
}//end class
