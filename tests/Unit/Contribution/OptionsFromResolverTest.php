<?php

/**
 * Tests for OptionsFromResolver.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\OptionSource;
use OCA\Portaliq\Contribution\OptionsFromResolver;
use PHPUnit\Framework\TestCase;

/**
 * A field offers the subject's own rows, then the extras, and nothing else.
 */
class OptionsFromResolverTest extends TestCase {

	/**
	 * The extras after every list.
	 *
	 * @var list<array<string, mixed>>
	 */
	private const EXTRA = [
		['value' => 'anders', 'label' => 'Anders', 'labels' => ['en' => 'Other']],
		['value' => 'nvt', 'label' => 'N.v.t.', 'labels' => ['en' => 'Not applicable']],
	];

	/**
	 * The environments of org-1 as the subject reads them.
	 *
	 * @var list<array<string, mixed>>
	 */
	private const ROWS = [
		[
			'id'   => 'env-1',
			'host' => 'werkplek.noorderwaard.nl',
			'apps' => [
				['appId' => 'dossiq', 'name' => 'Dossiq'],
				['appId' => 'openregister', 'name' => 'OpenRegister'],
			],
		],
		['id' => 'env-2', 'host' => 'test.noorderwaard.nl', 'apps' => ['files']],
		['id' => 'env-3'],
	];

	/**
	 * The environment field's declaration.
	 *
	 * @return array<string, mixed> The declaration.
	 */
	private function environment(): array {
		return [
			'app'        => 'stackiq',
			'collection' => 'clientEnvironments',
			'value'      => 'id',
			'label'      => 'host',
			'extra'      => self::EXTRA,
		];
	}//end environment()

	/**
	 * The apps field's declaration, following the environment.
	 *
	 * @return array<string, mixed> The declaration.
	 */
	private function apps(): array {
		return [
			'app'        => 'stackiq',
			'collection' => 'clientEnvironments',
			'value'      => 'appId',
			'label'      => 'name',
			'list'       => 'apps',
			'dependsOn'  => 'environment',
			'extra'      => self::EXTRA,
		];
	}//end apps()

	/**
	 * Scenario: a client picks one of their own environments.
	 *
	 * @return void
	 */
	public function testOffersTheRowsThenTheExtras(): void {
		$options = (new OptionsFromResolver())->options(source: new OptionSource(optionsFrom: $this->environment(), rows: self::ROWS), language: 'nl');
		self::assertSame(
			expected: [
				['value' => 'env-1', 'label' => 'werkplek.noorderwaard.nl'],
				['value' => 'env-2', 'label' => 'test.noorderwaard.nl'],
				['value' => 'anders', 'label' => 'Anders'],
				['value' => 'nvt', 'label' => 'N.v.t.'],
			],
			actual: $options
		);
	}//end testOffersTheRowsThenTheExtras()

	/**
	 * The extras read in the page language.
	 *
	 * @return void
	 */
	public function testWordsTheExtrasInThePageLanguage(): void {
		$options = (new OptionsFromResolver())->options(source: new OptionSource(optionsFrom: $this->environment(), rows: []), language: 'en');
		self::assertSame(expected: ['Other', 'Not applicable'], actual: array_column(array: $options, column_key: 'label'));
	}//end testWordsTheExtrasInThePageLanguage()

	/**
	 * Scenario: the apps follow the chosen environment.
	 *
	 * @return void
	 */
	public function testOffersTheListOfEachRow(): void {
		$byRow = (new OptionsFromResolver())->optionsByRow(source: new OptionSource(optionsFrom: $this->apps(), rows: self::ROWS), language: 'nl');
		self::assertSame(expected: ['env-1', 'env-2', 'env-3'], actual: array_keys(array: $byRow));
		self::assertSame(expected: ['dossiq', 'openregister', 'anders', 'nvt'], actual: array_column(array: $byRow['env-1'], column_key: 'value'));
		self::assertSame(expected: [['value' => 'files', 'label' => 'files']], actual: array_slice(array: $byRow['env-2'], offset: 0, length: 1));
		self::assertSame(expected: ['anders', 'nvt'], actual: array_column(array: $byRow['env-3'], column_key: 'value'));
	}//end testOffersTheListOfEachRow()

	/**
	 * Scenario: a value the subject was not offered is refused.
	 *
	 * @return void
	 */
	public function testOffersOnlyWhatItLists(): void {
		$resolver = new OptionsFromResolver();
		self::assertTrue(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->environment(), rows: self::ROWS), value: 'env-2'));
		self::assertTrue(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->environment(), rows: self::ROWS), value: 'nvt'));
		self::assertFalse(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->environment(), rows: self::ROWS), value: 'env-of-org-2'));
		self::assertFalse(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->environment(), rows: self::ROWS), value: ''));
		self::assertFalse(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->environment(), rows: self::ROWS), value: ['env-1']));
		self::assertTrue(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->apps(), rows: self::ROWS, chosen: 'env-1'), value: 'dossiq'));
		self::assertFalse(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->apps(), rows: self::ROWS, chosen: 'env-2'), value: 'dossiq'));
		self::assertFalse(condition: $resolver->offers(source: new OptionSource(optionsFrom: $this->apps(), rows: self::ROWS, chosen: null), value: 'dossiq'));
	}//end testOffersOnlyWhatItLists()

	/**
	 * Malformed rows, entries and extras are left out; without a list there are no options per row.
	 *
	 * @return void
	 */
	public function testSkipsWhatIsNotARowAnEntryOrAnExtra(): void {
		$resolver = new OptionsFromResolver();
		$rows     = [
			'not a row',
			['host' => 'no-id.example'],
			['id' => 'env-4', 'apps' => 'not a list'],
			['id' => 'env-5', 'apps' => ['  ', 42, ['appId' => 'dossiq'], ['appId' => 'filinq', 'name' => 'Filinq']]],
		];
		$apps          = $this->apps();
		$apps['extra'] = ['not an extra', ['value' => 'nvt', 'label' => 'N.v.t.']];

		$byRow = $resolver->optionsByRow(source: new OptionSource(optionsFrom: $apps, rows: $rows), language: 'nl');

		self::assertSame(expected: ['env-4', 'env-5'], actual: array_keys(array: $byRow));
		self::assertSame(expected: [['value' => 'nvt', 'label' => 'N.v.t.']], actual: $byRow['env-4']);
		self::assertSame(expected: [['value' => 'filinq', 'label' => 'Filinq'], ['value' => 'nvt', 'label' => 'N.v.t.']], actual: $byRow['env-5']);
		self::assertSame(expected: [], actual: $resolver->optionsByRow(source: new OptionSource(optionsFrom: $this->environment(), rows: self::ROWS), language: 'nl'));
	}//end testSkipsWhatIsNotARowAnEntryOrAnExtra()
}//end class
