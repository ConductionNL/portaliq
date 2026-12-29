<?php

/**
 * Unit tests for LabelledProviderKey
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

use OCA\Portaliq\Contribution\LabelledProviderKey;
use PHPUnit\Framework\TestCase;

/**
 * A `{label, provider}` declaration is kept only when its provider is a name portaliq may call.
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md
 */
class LabelledProviderKeyTest extends TestCase {

	/**
	 * Every named key is held to label and provider; other keys stay as they are.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-declaration-is-kept
	 */
	public function testEveryNamedKeyIsHeldToLabelAndProvider(): void {
		$out = (new LabelledProviderKey())->normalise(
			collection: [
				'id' => 'c',
				'appointments' => ['label' => 'Afspraken', 'provider' => 'caseAppointments', 'extra' => true],
				'serviceLevels' => ['provider' => 'clientServiceLevels', 'label' => 4],
				'timeline' => ['provider' => 'Not Touched'],
			],
			keys: ['appointments', 'serviceLevels']
		);

		$this->assertSame(
			[
				'id' => 'c',
				'timeline' => ['provider' => 'Not Touched'],
				'appointments' => ['label' => 'Afspraken', 'provider' => 'caseAppointments'],
				'serviceLevels' => ['label' => '', 'provider' => 'clientServiceLevels'],
			],
			$out
		);
	}//end testEveryNamedKeyIsHeldToLabelAndProvider()

	/**
	 * A declaration that is not an object, or names a provider portaliq would
	 * not call, is dropped; an absent key stays absent.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-a-malformed-declaration-is-dropped
	 */
	public function testAMalformedDeclarationIsDropped(): void {
		$keys  = new LabelledProviderKey();
		$names = ['serviceLevels'];

		$this->assertSame(['id' => 'c'], $keys->normalise(collection: ['id' => 'c'], keys: $names));
		$this->assertSame([], $keys->normalise(collection: ['serviceLevels' => 'clientServiceLevels'], keys: $names));
		$this->assertSame([], $keys->normalise(collection: ['serviceLevels' => ['provider' => '__construct']], keys: $names));
		$this->assertSame([], $keys->normalise(collection: ['serviceLevels' => ['provider' => 'Bad name!']], keys: $names));
		$this->assertSame([], $keys->normalise(collection: ['serviceLevels' => ['label' => 'x']], keys: $names));
	}//end testAMalformedDeclarationIsDropped()
}//end class
