<?php

/**
 * Tests for the refusals an intake submission may meet.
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
use OCA\Portaliq\Kernel\Contracts\PortalFormAvailabilityInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Intake\IntakeRefusals;
use OCP\AppFramework\Http;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * IntakeRefusals: an unavailable form, a form that is not submittable here,
 * the sign-in level, staff mode and a missing co-signer.
 */
class IntakeRefusalsTest extends TestCase {

	/**
	 * The binding resolver.
	 *
	 * @var PortalFormBindingResolverInterface&MockObject
	 */
	private PortalFormBindingResolverInterface $bindings;

	/**
	 * The refusals, with no availability check.
	 *
	 * @var IntakeRefusals
	 */
	private IntakeRefusals $refusals;

	/**
	 * Builds the refusals over mocks; no form asks for a sign-in level.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$this->refusals = new IntakeRefusals(
			bindings: $this->bindings,
			prefill: $this->createMock(PortalApplicantPrefillInterface::class)
		);
	}//end setUp()

	/**
	 * The render of an unavailable form resolves to no form and says why.
	 *
	 * @return void
	 */
	public function testUnavailableFormRendersNoForm(): void {
		$response = $this->refusals->unavailableForm(unavailable: ['until' => '2027-01-01']);
		$this->assertSame(
			expected: ['kind' => 'hosted', 'resolvesToNoForm' => true, 'reason' => 'unavailable', 'unavailable' => ['until' => '2027-01-01'], 'fields' => []],
			actual: $response->getData()
		);
		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());
	}//end testUnavailableFormRendersNoForm()

	/**
	 * Without an availability check nothing is refused; with one, an unavailable binding is a 409.
	 *
	 * @return void
	 */
	public function testUnavailableIsAConflictOnlyWhenTheCheckSaysSo(): void {
		$this->assertNull($this->refusals->unavailable(binding: ['id' => 'f']));

		$availability = $this->createMock(PortalFormAvailabilityInterface::class);
		$availability->method('unavailable')->willReturnCallback(
			static fn (array $binding): ?array => $binding['id'] === 'closed' ? ['until' => 'later'] : null
		);
		$refusals = new IntakeRefusals(
			bindings: $this->bindings,
			prefill: $this->createMock(PortalApplicantPrefillInterface::class),
			availability: $availability
		);

		$this->assertNull($refusals->unavailable(binding: ['id' => 'open']));
		$refused = $refusals->unavailable(binding: ['id' => 'closed']);
		$this->assertSame(expected: Http::STATUS_CONFLICT, actual: $refused->getStatus());
		$this->assertSame(expected: ['error' => 'form_unavailable', 'unavailable' => ['until' => 'later']], actual: $refused->getData());
	}//end testUnavailableIsAConflictOnlyWhenTheCheckSaysSo()

	/**
	 * A form that resolves to nothing, or lives at an external host, is not submittable here.
	 *
	 * @return void
	 */
	public function testNotSubmittableRefusesNoFormAndExternalForms(): void {
		foreach ([['resolvesToNoForm' => true], ['kind' => 'external']] as $render) {
			$refused = $this->refusals->notSubmittable(render: $render);
			$this->assertSame(expected: Http::STATUS_FORBIDDEN, actual: $refused->getStatus());
			$this->assertSame(expected: ['error' => 'form_not_submittable'], actual: $refused->getData());
		}

		$this->assertNull($this->refusals->notSubmittable(render: ['kind' => 'hosted', 'resolvesToNoForm' => false]));
		$this->assertNull($this->refusals->notSubmittable(render: []));
	}//end testNotSubmittableRefusesNoFormAndExternalForms()

	/**
	 * A resident's submission: refused when not submittable; a desk submission skips the sign-in level; else the level decides.
	 *
	 * @return void
	 */
	public function testResidentRefusalsFollowTheForm(): void {
		$this->bindings->expects($this->once())->method('requiredTrust')->willReturn(null);

		$external = $this->refusals->resident(form: ['render' => ['kind' => 'external'], 'desk' => []], subject: null);
		$this->assertSame(expected: Http::STATUS_FORBIDDEN, actual: $external->getStatus());

		$this->assertNull($this->refusals->resident(form: ['render' => [], 'desk' => ['employee' => 'e1']], subject: null));
		$this->assertNull(
			$this->refusals->resident(form: ['render' => [], 'desk' => [], 'site' => [], 'binding' => []], subject: ['sub' => 's'])
		);
	}//end testResidentRefusalsFollowTheForm()

	/**
	 * Staff mode is refused; a missing co-signer is a 400 with its errors, else a 503.
	 *
	 * @return void
	 */
	public function testStaffAndCosignerRefusals(): void {
		$staff = $this->refusals->staff();
		$this->assertSame(expected: [Http::STATUS_FORBIDDEN, ['error' => 'staff_mode_refused']], actual: [$staff->getStatus(), $staff->getData()]);

		$errors = $this->refusals->cosignerMissing(waiting: ['errors' => ['email' => 'missing']]);
		$this->assertSame(expected: [Http::STATUS_BAD_REQUEST, ['errors' => ['email' => 'missing']]], actual: [$errors->getStatus(), $errors->getData()]);

		foreach ([null, []] as $waiting) {
			$down = $this->refusals->cosignerMissing(waiting: $waiting);
			$this->assertSame(expected: [Http::STATUS_SERVICE_UNAVAILABLE, ['error' => 'cosign_unavailable']], actual: [$down->getStatus(), $down->getData()]);
		}
	}//end testStaffAndCosignerRefusals()
}//end class
