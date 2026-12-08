<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\AccountStampedValues;
use PHPUnit\Framework\TestCase;

/**
 * A binding stamps values from the signed-in account as fixed values.
 *
 * @covers \OCA\Portaliq\Service\Intake\AccountStampedValues
 */
class AccountStampedValuesTest extends TestCase {

	/**
	 * A business account, as account-for-a-register-object writes it.
	 *
	 * @return array<string, mixed>
	 */
	private function account(): array {
		return [
			'subjectRef' => 'fenna@example.nl',
			'audience' => 'business',
			'claims' => ['portaliq' => ['kvkNumber' => '90001234', 'organisationName' => 'Bakkerij De Gouden Korst']],
		];
	}//end account()

	/**
	 * The dotted paths are read and land beside the binding's own fixed values.
	 *
	 * @return void
	 */
	public function testValuesLandBesideTheFixedOnes(): void {
		$binding = ['destination' => [
			'fixed' => ['title' => 'Verhuizing doorgeven'],
			'fromAccount' => ['kvkNummer' => 'claims.portaliq.kvkNumber', 'handelsnaam' => 'claims.portaliq.organisationName'],
		]];

		$stamped = (new AccountStampedValues())->stamped($binding, $this->account());

		$this->assertSame(
			['title' => 'Verhuizing doorgeven', 'kvkNummer' => '90001234', 'handelsnaam' => 'Bakkerij De Gouden Korst'],
			$stamped['destination']['fixed']
		);
	}//end testValuesLandBesideTheFixedOnes()

	/**
	 * Claims stored as JSON text are read the same way.
	 *
	 * @return void
	 */
	public function testJsonEncodedClaimsAreRead(): void {
		$account = $this->account();
		$account['claims'] = json_encode($account['claims']);

		$this->assertSame(['kvkNummer' => '90001234'], (new AccountStampedValues())->values(['kvkNummer' => 'claims.portaliq.kvkNumber'], $account));
	}//end testJsonEncodedClaimsAreRead()

	/**
	 * No account, or a path the account does not hold, stamps nothing.
	 *
	 * @return void
	 */
	public function testNothingIsStampedWithoutAValue(): void {
		$binding = ['destination' => ['fromAccount' => ['kvkNummer' => 'claims.portaliq.missing']]];
		$this->assertSame($binding, (new AccountStampedValues())->stamped($binding, null));
		$this->assertSame($binding, (new AccountStampedValues())->stamped($binding, $this->account()));
		$this->assertSame([], (new AccountStampedValues())->values(['x' => 'claims'], $this->account()));
	}//end testNothingIsStampedWithoutAValue()
	/**
	 * Blank paths, non-string paths and empty property names are skipped.
	 *
	 * @return void
	 */
	public function testUnusableMappingsAreSkipped(): void {
		$values = (new AccountStampedValues())->values(
			['' => 'audience', 'a' => '  ', 'b' => 7, 'c' => ' audience '],
			$this->account()
		);
		$this->assertSame(['c' => 'business'], $values);
	}//end testUnusableMappingsAreSkipped()

	/**
	 * A fixed that is not a list of values is replaced by the stamped values.
	 *
	 * @return void
	 */
	public function testANonArrayFixedIsReplaced(): void {
		$binding = ['destination' => ['fixed' => 'oops', 'fromAccount' => ['who' => 'subjectRef']]];
		$stamped = (new AccountStampedValues())->stamped($binding, $this->account());
		$this->assertSame(['who' => 'fenna@example.nl'], $stamped['destination']['fixed']);
	}//end testANonArrayFixedIsReplaced()
}//end class
