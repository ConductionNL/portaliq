<?php

/**
 * ActionFieldOptions test
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Contribution
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use Closure;
use OCA\Portaliq\Contribution\ActionFieldOptions;
use PHPUnit\Framework\TestCase;

/**
 * The served form carries the options from the subject's rows; a submit outside them is refused.
 *
 * @covers \OCA\Portaliq\Contribution\ActionFieldOptions
 * @uses \OCA\Portaliq\Contribution\OptionsFromResolver
 * @uses \OCA\Portaliq\Contribution\OptionSource
 */
class ActionFieldOptionsTest extends TestCase {

	/**
	 * The subject's environments, each with its apps.
	 */
	private const ROWS = [
		['id' => 'env-1', 'name' => 'Productie', 'apps' => ['opencatalogi', 'dossiq']],
		['id' => 'env-2', 'name' => 'Test', 'apps' => ['pipelinq']],
	];

	/**
	 * How often the reader was asked.
	 *
	 * @var int
	 */
	private int $reads = 0;

	/**
	 * A plain field gets its options, a dependent one its options per row; rows are read once.
	 *
	 * @return void
	 */
	public function testFillsOptionsAndOptionsByRow(): void {
		$aggregate = (new ActionFieldOptions(rowsOf: $this->reader(rows: self::ROWS)))->fill(aggregate: $this->aggregate());
		$fields    = $aggregate['contributions'][0]['actions'][0]['fieldConfigs'];

		$this->assertSame(
			expected: [['value' => 'env-1', 'label' => 'Productie'], ['value' => 'env-2', 'label' => 'Test'], ['value' => 'anders', 'label' => 'Anders']],
			actual: $fields['environment']['options']
		);
		$this->assertSame(expected: ['env-1', 'env-2'], actual: array_keys($fields['affectedApp']['optionsByRow']));
		$this->assertSame(expected: 'dossiq', actual: $fields['affectedApp']['optionsByRow']['env-1'][1]['value']);
		$this->assertArrayNotHasKey(key: 'options', array: $fields['topic']);
		$this->assertSame(expected: 1, actual: $this->reads);
	}//end testFillsOptionsAndOptionsByRow()

	/**
	 * A collection the subject is not offered leaves the field free text.
	 *
	 * @return void
	 */
	public function testUnofferedCollectionLeavesText(): void {
		$aggregate = (new ActionFieldOptions(rowsOf: $this->reader(rows: null)))->fill(aggregate: $this->aggregate());
		$field     = $aggregate['contributions'][0]['actions'][0]['fieldConfigs']['environment'];

		$this->assertArrayNotHasKey(key: 'optionsFrom', array: $field);
		$this->assertArrayNotHasKey(key: 'options', array: $field);
	}//end testUnofferedCollectionLeavesText()

	/**
	 * An offered value, an extra and an app of the chosen environment pass; others are refused.
	 *
	 * @return void
	 */
	public function testRefusesAValueOutsideTheOptions(): void {
		$action  = $this->aggregate()['contributions'][0]['actions'][0];
		$options = new ActionFieldOptions(rowsOf: $this->reader(rows: self::ROWS));

		$this->assertNull(actual: $options->refusedField(action: $action, body: ['environment' => 'env-1', 'affectedApp' => 'dossiq']));
		$this->assertNull(actual: $options->refusedField(action: $action, body: ['environment' => 'anders']));
		$this->assertNull(actual: $options->refusedField(action: $action, body: ['topic' => 'anything']));
		$this->assertSame(expected: 'environment', actual: $options->refusedField(action: $action, body: ['environment' => 'env-9']));
		$this->assertSame(
			expected: 'affectedApp',
			actual: $options->refusedField(action: $action, body: ['environment' => 'env-2', 'affectedApp' => 'dossiq'])
		);
	}//end testRefusesAValueOutsideTheOptions()

	/**
	 * Without the collection the field is free text, so nothing is refused.
	 *
	 * @return void
	 */
	public function testUnofferedCollectionRefusesNothing(): void {
		$action = $this->aggregate()['contributions'][0]['actions'][0];

		$refused = (new ActionFieldOptions(rowsOf: $this->reader(rows: null)))->refusedField(action: $action, body: ['environment' => 'env-9']);
		$this->assertNull(actual: $refused);
	}//end testUnofferedCollectionRefusesNothing()

	/**
	 * A contribution or action that is not an object passes through untouched.
	 *
	 * @return void
	 */
	public function testSkipsWhatIsNotAContributionOrAnAction(): void {
		$aggregate = $this->aggregate();
		$aggregate['contributions'][0]['actions'][] = 'not an action';
		$aggregate['contributions'][] = 'not a contribution';

		$filled = (new ActionFieldOptions(rowsOf: $this->reader(rows: self::ROWS)))->fill(aggregate: $aggregate);

		self::assertSame(expected: 'not an action', actual: $filled['contributions'][0]['actions'][1]);
		self::assertSame(expected: 'not a contribution', actual: $filled['contributions'][1]);
		self::assertArrayHasKey(key: 'options', array: $filled['contributions'][0]['actions'][0]['fieldConfigs']['environment']);
	}//end testSkipsWhatIsNotAContributionOrAnAction()

	/**
	 * A reader that counts its calls and answers the given rows for stackiq/myEnvironments.
	 *
	 * @param array<int, array<string, mixed>>|null $rows The rows, or null when not offered.
	 *
	 * @return Closure(string, string): (array<int|string, mixed>|null)
	 */
	private function reader(?array $rows): Closure {
		return function (string $app, string $collection) use ($rows): ?array {
			$this->reads++;
			if ($app !== 'stackiq' || $collection !== 'myEnvironments') {
				return null;
			}

			return $rows;
		};
	}//end reader()

	/**
	 * An aggregate with one action of three fields: environment, affectedApp (dependent) and topic.
	 *
	 * @return array<string, mixed>
	 */
	private function aggregate(): array {
		$source = ['app' => 'stackiq', 'collection' => 'myEnvironments', 'value' => 'id', 'label' => 'name'];

		return [
			'contributions' => [
				[
					'app'     => 'pipelinq',
					'actions' => [
						[
							'id'           => 'createRequest',
							'fieldConfigs' => [
								'environment' => ['label' => 'Omgeving', 'optionsFrom' => $source + ['extra' => [['value' => 'anders', 'label' => 'Anders']]]],
								'affectedApp' => ['label' => 'App', 'optionsFrom' => $source + ['list' => 'apps', 'dependsOn' => 'environment']],
								'topic'       => ['label' => 'Onderwerp'],
							],
						],
					],
				],
			],
		];
	}//end aggregate()
}//end class
