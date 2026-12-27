<?php

/**
 * Unit tests for ServiceLevelsProviderMethod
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
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CollectionConfigNormaliser;
use OCA\Portaliq\Contribution\ManifestValueNormaliser;
use OCA\Portaliq\Contribution\ServiceLevelsProviderMethod;
use PHPUnit\Framework\TestCase;

/**
 * A collection's `serviceLevels` declaration and the rows its provider answers.
 *
 * @covers \OCA\Portaliq\Contribution\ServiceLevelsProviderMethod
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md
 */
class ServiceLevelsProviderMethodTest extends TestCase {

	/**
	 * A sound declaration is kept as label and provider, and nothing else.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-declaration-is-kept
	 */
	public function testASoundDeclarationIsKeptAsLabelAndProvider(): void {
		$out = (new ServiceLevelsProviderMethod())->normalise(
			collection: ['id' => 'clientOrganisation', 'serviceLevels' => ['label' => 'De maand tegen de afspraken', 'provider' => 'clientServiceLevels', 'extra' => 1]]
		);

		$this->assertSame(['label' => 'De maand tegen de afspraken', 'provider' => 'clientServiceLevels'], $out['serviceLevels']);
	}//end testASoundDeclarationIsKeptAsLabelAndProvider()

	/**
	 * A provider name portaliq would not call drops the declaration; a
	 * collection without one is unchanged.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-declaration-is-dropped
	 */
	public function testAMalformedDeclarationIsDropped(): void {
		$method = new ServiceLevelsProviderMethod();

		$this->assertArrayNotHasKey('serviceLevels', $method->normalise(collection: ['id' => 'c', 'serviceLevels' => ['provider' => 'Bad name!']]));
		$this->assertArrayNotHasKey('serviceLevels', $method->normalise(collection: ['id' => 'c', 'serviceLevels' => 'clientServiceLevels']));
		$this->assertSame(['id' => 'c'], $method->normalise(collection: ['id' => 'c']));
		$this->assertSame('', $method->normalise(collection: ['serviceLevels' => ['label' => 3, 'provider' => 'clientServiceLevels']])['serviceLevels']['label']);
	}//end testAMalformedDeclarationIsDropped()

	/**
	 * The contribution normaliser keeps the declaration on a collection.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-declaration-is-kept
	 */
	public function testTheCollectionNormaliserKeepsTheDeclaration(): void {
		$collections = (new CollectionConfigNormaliser(values: new ManifestValueNormaliser()))->normaliseCollections(
			collections: [
				['id' => 'clientOrganisation', 'register' => 'pipelinq', 'schema' => 'client', 'serviceLevels' => ['label' => 'De maand', 'provider' => 'clientServiceLevels']],
				['id' => 'other', 'register' => 'pipelinq', 'schema' => 'client', 'serviceLevels' => ['provider' => '__construct']],
			]
		);

		$this->assertSame(['label' => 'De maand', 'provider' => 'clientServiceLevels'], $collections[0]['serviceLevels']);
		$this->assertArrayNotHasKey('serviceLevels', $collections[1]);
	}//end testTheCollectionNormaliserKeepsTheDeclaration()

	/**
	 * The month against the targets comes back as the provider answered it,
	 * held to the row's own keys; a margin over the target keeps its minus
	 * and a duration above a day stays in hours.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-month-against-the-targets-is-served
	 */
	public function testTheRowsComeBackHeldToTheirKeys(): void {
		$rows = (new ServiceLevelsProviderMethod())->rows(
			entries: [
				['kind' => 'firstResponse', 'label' => 'Eerste reactie', 'month' => '2026-12', 'target' => 'PT4H', 'average' => 'PT1H40M', 'measured' => 12, 'margin' => 'PT2H20M', 'secret' => 'x'],
				['kind' => 'resolution', 'label' => "Oplossing\n  P2", 'month' => '2026-12', 'target' => 'PT72H', 'average' => 'PT74H', 'measured' => 3, 'margin' => '-PT2H'],
			]
		);

		$this->assertSame(
			[
				['kind' => 'firstResponse', 'label' => 'Eerste reactie', 'month' => '2026-12', 'target' => 'PT4H', 'average' => 'PT1H40M', 'measured' => 12, 'margin' => 'PT2H20M'],
				['kind' => 'resolution', 'label' => 'Oplossing P2', 'month' => '2026-12', 'target' => 'PT72H', 'average' => 'PT74H', 'measured' => 3, 'margin' => '-PT2H'],
			],
			$rows
		);
	}//end testTheRowsComeBackHeldToTheirKeys()

	/**
	 * A month with nothing measured has no average and no margin.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-month-with-nothing-measured
	 */
	public function testAMonthWithNothingMeasuredHasNoAverageAndNoMargin(): void {
		$rows = (new ServiceLevelsProviderMethod())->rows(
			entries: [['kind' => 'firstResponse', 'month' => '2026-12', 'target' => 'PT4H', 'average' => null, 'measured' => 0, 'margin' => null]]
		);

		$this->assertSame([['kind' => 'firstResponse', 'label' => '', 'month' => '2026-12', 'target' => 'PT4H', 'average' => null, 'measured' => 0, 'margin' => null]], $rows);
	}//end testAMonthWithNothingMeasuredHasNoAverageAndNoMargin()

	/**
	 * A row without a kind, a month or a sound target is dropped, a value
	 * that is not a duration is null, only a margin may be negative, and at
	 * most ten rows come through.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-row-is-dropped
	 */
	public function testAMalformedRowIsDroppedOrLosesTheBadValue(): void {
		$method = new ServiceLevelsProviderMethod();
		$base   = ['kind' => 'firstResponse', 'month' => '2026-12', 'target' => 'PT4H'];

		$this->assertSame([], $method->rows(entries: ['not a row', ['month' => '2026-12', 'target' => 'PT4H'], ['kind' => 'x y'] + $base]));
		$this->assertSame([], $method->rows(entries: [['month' => '2026-13'] + $base, ['target' => '-PT4H'] + $base, ['target' => 'P'] + $base, ['target' => 'PT'] + $base]));

		$row = $method->rows(entries: [['average' => '-PT1H', 'margin' => '4 hours', 'measured' => -2] + $base])[0];
		$this->assertSame([null, null, 0], [$row['average'], $row['margin'], $row['measured']]);

		$this->assertSame('P2DT3H', $method->rows(entries: [['target' => 'P2DT3H'] + $base])[0]['target']);
		$this->assertCount(10, $method->rows(entries: array_fill(0, 12, $base)));
	}//end testAMalformedRowIsDroppedOrLosesTheBadValue()
}//end class
