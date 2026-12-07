<?php

/**
 * DateRangeKeys: a named-days field that names its last day, and when the
 * range keys are dropped.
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
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\DateRangeKeys;
use OCA\Portaliq\Contribution\FieldWidgetNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * The date range keys.
 */
class DateRangeKeysTest extends TestCase {
	/**
	 * The absence form's "Wanneer?" as an app declares it.
	 */
	private const WHEN = [
		'widget'      => 'dateChoices',
		'dateChoices' => 2,
		'rangeEnd'    => 'dateTo',
		'openEndWhen' => ['field' => 'reasonKind', 'values' => ['illness', 'illness', '', 7]],
	];

	/**
	 * An action whose start and end fields are both dates.
	 *
	 * @param array<string, mixed> $start The start field's config.
	 * @param array<string, mixed> $end   The end field's config.
	 * @param array<int, string>   $fields The action's fields.
	 *
	 * @return array<string, mixed>
	 */
	private function action(array $start, array $end=['input' => 'date'], array $fields=['dateFrom', 'dateTo', 'reasonKind']): array {
		return [
			'fields'       => $fields,
			'fieldConfigs' => ['dateFrom' => $start, 'dateTo' => $end],
		];
	}//end action()

	/**
	 * The start field after the normaliser applied and fitted it.
	 *
	 * @param array<string, mixed> $declared The declared start field.
	 * @param array<string, mixed> $end      The end field's config.
	 * @param array<int, string>   $fields   The action's fields.
	 *
	 * @return array<string, mixed>
	 */
	private function fitted(array $declared, array $end=['input' => 'date'], array $fields=['dateFrom', 'dateTo', 'reasonKind']): array {
		$entry  = (new FieldWidgetNormaliser())->apply(entry: ['input' => 'date'], source: $declared);
		$action = (new FieldWidgetNormaliser())->reconcile(action: $this->action(start: $entry, end: $end, fields: $fields));

		return $action['fieldConfigs']['dateFrom'];
	}//end fitted()

	/**
	 * A well-formed range keeps its end and its open-end rule, the values cleaned.
	 *
	 * @return void
	 */
	public function testAWellFormedRangeKeepsItsEndAndOpenEnd(): void {
		$this->assertSame(
			expected: [
				'input'       => 'date',
				'widget'      => 'dateChoices',
				'dateChoices' => 2,
				'rangeEnd'    => 'dateTo',
				'openEndWhen' => ['field' => 'reasonKind', 'values' => ['illness']],
			],
			actual: $this->fitted(declared: self::WHEN)
		);
	}//end testAWellFormedRangeKeepsItsEndAndOpenEnd()

	/**
	 * A range end that is no field name is not copied.
	 *
	 * @return void
	 */
	public function testARangeEndThatIsNoFieldNameIsNotCopied(): void {
		foreach ([null, '', 'date to', '1dateTo', ['dateTo'], 5] as $end) {
			$source = ['rangeEnd' => $end, 'openEndWhen' => self::WHEN['openEndWhen']];
			$entry  = (new DateRangeKeys())->apply(entry: ['widget' => 'dateChoices'], source: $source);
			$this->assertSame(expected: ['widget' => 'dateChoices'], actual: $entry);
		}
	}//end testARangeEndThatIsNoFieldNameIsNotCopied()

	/**
	 * An open-end rule without a field or without values is not copied.
	 *
	 * @return void
	 */
	public function testAnOpenEndWithoutFieldOrValuesIsNotCopied(): void {
		foreach ([['values' => ['illness']], ['field' => 'reasonKind'], ['field' => 'reasonKind', 'values' => ['']], 'illness'] as $open) {
			$entry = (new DateRangeKeys())->apply(entry: [], source: ['rangeEnd' => 'dateTo', 'openEndWhen' => $open]);
			$this->assertSame(expected: ['rangeEnd' => 'dateTo'], actual: $entry);
		}
	}//end testAnOpenEndWithoutFieldOrValuesIsNotCopied()

	/**
	 * Only a named-days field carries a range: on choice cards it is not copied.
	 *
	 * @return void
	 */
	public function testOnlyANamedDaysFieldCarriesARange(): void {
		$entry = (new FieldWidgetNormaliser())->apply(entry: [], source: ['widget' => 'choices', 'rangeEnd' => 'dateTo']);
		$this->assertArrayNotHasKey(key: 'rangeEnd', array: $entry);
	}//end testOnlyANamedDaysFieldCarriesARange()

	/**
	 * The range is dropped when its end is the field itself, outside the
	 * action's fields, or no date.
	 *
	 * @return void
	 */
	public function testARangeWhoseEndDoesNotFitIsDropped(): void {
		$cases = [
			'itself'      => [['rangeEnd' => 'dateFrom'] + self::WHEN, ['input' => 'date'], ['dateFrom', 'dateTo']],
			'not a field' => [self::WHEN, ['input' => 'date'], ['dateFrom', 'reasonKind']],
			'no date'     => [self::WHEN, [], ['dateFrom', 'dateTo', 'reasonKind']],
		];
		foreach ($cases as $name => [$declared, $end, $fields]) {
			$config = $this->fitted(declared: $declared, end: $end, fields: $fields);
			$this->assertArrayNotHasKey(key: 'rangeEnd', array: $config, message: $name);
			$this->assertArrayNotHasKey(key: 'openEndWhen', array: $config, message: $name);
			$this->assertSame(expected: 'dateChoices', actual: $config['widget'], message: $name);
		}
	}//end testARangeWhoseEndDoesNotFitIsDropped()

	/**
	 * A start field that is no date loses its named days and its range.
	 *
	 * @return void
	 */
	public function testAStartThatIsNoDateLosesItsRange(): void {
		$entry  = (new FieldWidgetNormaliser())->apply(entry: [], source: self::WHEN);
		$action = (new FieldWidgetNormaliser())->reconcile(action: $this->action(start: $entry));
		$this->assertSame(expected: [], actual: $action['fieldConfigs']['dateFrom']);
	}//end testAStartThatIsNoDateLosesItsRange()

	/**
	 * An open-end rule on a field the action does not ask is dropped; the range stays.
	 *
	 * @return void
	 */
	public function testAnOpenEndOnAnUnaskedFieldIsDropped(): void {
		$config = $this->fitted(declared: self::WHEN, fields: ['dateFrom', 'dateTo']);
		$this->assertSame(expected: 'dateTo', actual: $config['rangeEnd']);
		$this->assertArrayNotHasKey(key: 'openEndWhen', array: $config);
	}//end testAnOpenEndOnAnUnaskedFieldIsDropped()

	/**
	 * An action without field configs passes through.
	 *
	 * @return void
	 */
	public function testAnActionWithoutConfigsPassesThrough(): void {
		$this->assertSame(expected: ['fields' => ['a']], actual: (new DateRangeKeys())->fit(action: ['fields' => ['a']]));
	}//end testAnActionWithoutConfigsPassesThrough()
}//end class
