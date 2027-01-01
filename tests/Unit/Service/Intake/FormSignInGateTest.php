<?php

/**
 * FormSignInGateTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Intake\FormSignInGate;
use OCP\AppFramework\Http;
use PHPUnit\Framework\TestCase;

/**
 * Whether a form asks its visitor to sign in first, and at what level.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class FormSignInGateTest extends TestCase {

	/**
	 * A form that needs no sign-in is never refused, signed in or not.
	 *
	 * @return void
	 */
	public function testAFormWithoutARequiredTrustIsOpen(): void {
		$gate = $this->gate(required: null);

		$this->assertNull($gate->refusal([], [], [], null));
		$this->assertNull($gate->refusal([], [], [], ['trust' => 'low']));
	}//end testAFormWithoutARequiredTrustIsOpen()


	/**
	 * A signed-out visitor gets 401 with what the sign-in page shows: the
	 * level, the fee, the Yivi attributes and whether staff may fill it in.
	 *
	 * @return void
	 */
	public function testASignedOutVisitorIsAskedToSignInWithWhatThePageShows(): void {
		$gate = $this->gate(required: 'substantial', yivi: ['pbdf.gemeente.personalData.surname']);

		$refusal = $gate->refusal(['slug' => 'zuiddrecht'], ['staffMayFill' => true], ['fee' => '€ 25,00'], null);

		$this->assertNotNull($refusal);
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $refusal->getStatus());
		$this->assertSame(
			[
				'error' => 'sign_in_required',
				'minTrust' => 'substantial',
				'fee' => '€ 25,00',
				'yiviAttributes' => ['pbdf.gemeente.personalData.surname'],
				'staffMayFill' => true,
			],
			$refusal->getData()
		);
	}//end testASignedOutVisitorIsAskedToSignInWithWhatThePageShows()


	/**
	 * Only a literal `true` lets staff fill a form in, and a missing fee is null.
	 *
	 * @return void
	 */
	public function testStaffMayFillOnlyWhenTheBindingSaysTrue(): void {
		$data = $this->gate(required: 'low')->refusal([], ['staffMayFill' => 'yes'], [], null)?->getData();

		$this->assertFalse($data['staffMayFill']);
		$this->assertNull($data['fee']);
	}//end testStaffMayFillOnlyWhenTheBindingSaysTrue()


	/**
	 * A session below the level gets 403; one at or above it passes.
	 *
	 * @return void
	 */
	public function testASessionBelowTheLevelIsForbiddenAndOneAtItPasses(): void {
		$gate = $this->gate(required: 'substantial');

		$low = $gate->refusal([], [], [], ['trust' => 'low']);
		$this->assertNotNull($low);
		$this->assertSame(Http::STATUS_FORBIDDEN, $low->getStatus());
		$this->assertSame('substantial', $low->getData()['minTrust']);

		$this->assertNull($gate->refusal([], [], [], ['trust' => 'substantial']));
		$this->assertNull($gate->refusal([], [], [], ['trust' => 'high']));
	}//end testASessionBelowTheLevelIsForbiddenAndOneAtItPasses()


	/**
	 * A level nobody can meet refuses every session.
	 *
	 * @return void
	 */
	public function testAnUnknownLevelRefusesEverySession(): void {
		$refusal = $this->gate(required: 'eidas-ultra')->refusal([], [], [], ['trust' => 'high']);

		$this->assertNotNull($refusal);
		$this->assertSame(Http::STATUS_FORBIDDEN, $refusal->getStatus());
	}//end testAnUnknownLevelRefusesEverySession()


	/**
	 * The gate's arguments reach the binding resolver unchanged.
	 *
	 * @return void
	 */
	public function testTheResolverDecidesFromTheSiteTheBindingAndTheRender(): void {
		$bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$bindings->expects($this->once())->method('requiredTrust')
			->with(['slug' => 's'], ['form' => 'f'], ['fee' => '1'])
			->willReturn(null);

		$gate = new FormSignInGate($bindings, $this->createMock(PortalApplicantPrefillInterface::class));

		$this->assertNull($gate->refusal(['slug' => 's'], ['form' => 'f'], ['fee' => '1'], null));
	}//end testTheResolverDecidesFromTheSiteTheBindingAndTheRender()


	/**
	 * A gate whose binding resolver asks for one level.
	 *
	 * @param string|null        $required The level the form asks for, or null.
	 * @param array<int, string> $yivi     The Yivi attributes the form asks for.
	 *
	 * @return FormSignInGate
	 */
	private function gate(?string $required, array $yivi = []): FormSignInGate {
		$bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$bindings->method('requiredTrust')->willReturn($required);
		$prefill = $this->createMock(PortalApplicantPrefillInterface::class);
		$prefill->method('yiviRequest')->willReturn($yivi);

		return new FormSignInGate($bindings, $prefill);
	}//end gate()
}//end class
