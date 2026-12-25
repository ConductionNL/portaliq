<?php

/**
 * Tests for OptionsFromDeclaration.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\OptionsFromDeclaration;
use PHPUnit\Framework\TestCase;

/**
 * A field's `optionsFrom` survives only when it is well formed.
 */
class OptionsFromDeclarationTest extends TestCase {

	/**
	 * The environments of the subject, with Anders and N.v.t. after them.
	 *
	 * @var array<string, mixed>
	 */
	private const ENVIRONMENTS = [
		'app'        => 'stackiq',
		'collection' => 'clientEnvironments',
		'value'      => 'id',
		'label'      => 'host',
		'extra'      => [
			['value' => 'anders', 'label' => 'Anders', 'labels' => ['en' => 'Other']],
			['value' => 'nvt', 'label' => 'N.v.t.', 'labels' => ['en' => 'Not applicable']],
		],
	];

	/**
	 * Apply to a field config that declares `optionsFrom`.
	 *
	 * @param mixed $declared The declared `optionsFrom`.
	 *
	 * @return array<string, mixed> The entry.
	 */
	private function applied(mixed $declared): array {
		return (new OptionsFromDeclaration())->apply(entry: ['label' => 'Omgeving'], config: ['optionsFrom' => $declared]);
	}//end applied()

	/**
	 * A collection, its value and label fields and the extras are kept.
	 *
	 * @return void
	 */
	public function testAWellFormedDeclarationIsKept(): void {
		$this->assertSame(['label' => 'Omgeving', 'optionsFrom' => self::ENVIRONMENTS], $this->applied(declared: self::ENVIRONMENTS));
	}//end testAWellFormedDeclarationIsKept()

	/**
	 * A list on the chosen row is kept with the field it depends on.
	 *
	 * @return void
	 */
	public function testAListOnTheChosenRowIsKept(): void {
		$declared = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'value' => 'name', 'label' => 'name', 'list' => 'apps', 'dependsOn' => 'environment'];

		$this->assertSame($declared, $this->applied(declared: $declared)['optionsFrom']);
	}//end testAListOnTheChosenRowIsKept()

	/**
	 * Values are trimmed, unknown keys and non-text labels are left out.
	 *
	 * @return void
	 */
	public function testTextIsTrimmedAndUnknownKeysAreLeftOut(): void {
		$declared = [
			'app'        => ' stackiq ',
			'collection' => 'clientEnvironments',
			'value'      => 'id',
			'label'      => 'host',
			'register'   => 'other',
			'extra'      => [['value' => 'anders', 'label' => 'Anders', 'labels' => ['en' => 'Other', 'de' => 3, 'fr' => ' ']]],
		];

		$this->assertSame(
			[
				'app'        => 'stackiq',
				'collection' => 'clientEnvironments',
				'value'      => 'id',
				'label'      => 'host',
				'extra'      => [['value' => 'anders', 'label' => 'Anders', 'labels' => ['en' => 'Other']]],
			],
			$this->applied(declared: $declared)['optionsFrom']
		);
	}//end testTextIsTrimmedAndUnknownKeysAreLeftOut()

	/**
	 * A malformed declaration is dropped and the entry stays as it was.
	 *
	 * @return void
	 */
	public function testAMalformedDeclarationIsDropped(): void {
		$malformed = [
			'not an array'      => 'clientEnvironments',
			'no label'          => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'value' => 'id'],
			'empty collection'  => ['app' => 'stackiq', 'collection' => ' ', 'value' => 'id', 'label' => 'host'],
			'list alone'        => self::ENVIRONMENTS + ['list' => 'apps'],
			'dependsOn alone'   => self::ENVIRONMENTS + ['dependsOn' => 'environment'],
			'extra not a list'  => ['extra' => ['anders' => 'Anders']] + self::ENVIRONMENTS,
			'extra no label'    => ['extra' => [['value' => 'anders']]] + self::ENVIRONMENTS,
			'extra not a map'   => ['extra' => ['Anders']] + self::ENVIRONMENTS,
		];
		foreach ($malformed as $case => $declared) {
			$this->assertSame(['label' => 'Omgeving'], $this->applied(declared: $declared), $case);
		}
	}//end testAMalformedDeclarationIsDropped()

	/**
	 * Extra labels that are not a map are left out, the option stays.
	 *
	 * @return void
	 */
	public function testExtraLabelsThatAreNotAMapAreLeftOut(): void {
		$declared = ['extra' => [['value' => 'anders', 'label' => 'Anders', 'labels' => 'Other']]] + self::ENVIRONMENTS;

		$this->assertSame([['value' => 'anders', 'label' => 'Anders']], $this->applied(declared: $declared)['optionsFrom']['extra']);
	}//end testExtraLabelsThatAreNotAMapAreLeftOut()

	/**
	 * A field without `optionsFrom` is untouched.
	 *
	 * @return void
	 */
	public function testAFieldWithoutOptionsFromIsUntouched(): void {
		$this->assertSame(['label' => 'Omgeving'], (new OptionsFromDeclaration())->apply(entry: ['label' => 'Omgeving'], config: ['label' => 'x']));
	}//end testAFieldWithoutOptionsFromIsUntouched()
}//end class
