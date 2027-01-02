<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationMappingInterface;
use OCA\Portaliq\Kernel\Contracts\PortalApplicantPrefillInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakeConfirmationInterface;
use OCA\Portaliq\Service\Intake\CaseCosign;
use OCA\Portaliq\Service\Intake\IntakeDelivery;
use OCA\Portaliq\Service\Intake\IntakeRefusals;
use PHPUnit\Framework\TestCase;

/**
 * A prepared submission goes to the destination intake; the resident gets
 * the reference and the confirmation moments, or the destination's refusal.
 *
 * @covers \OCA\Portaliq\Service\Intake\IntakeDelivery
 * @uses   \OCA\Portaliq\Kernel\DestinationRefusal
 * @uses   \OCA\Portaliq\Service\Intake\IntakeRefusals
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class IntakeDeliveryTest extends TestCase {

	/** @var array<string, mixed> What the intake received. */
	private array $received = [];

	/**
	 * Build the delivery around a fake intake answering $answer.
	 *
	 * @param array<string, mixed>|null $answer What the intake answers, null for no intake.
	 * @param CaseCosign|null           $cosign The co-sign step, if any.
	 *
	 * @return IntakeDelivery
	 */
	private function delivery(?array $answer, ?CaseCosign $cosign=null): IntakeDelivery {
		$mapping = $this->createMock(DestinationMappingInterface::class);
		$mapping->method('fieldMeta')->willReturn(['f' => 'meta']);
		$confirmation = $this->createMock(PortalIntakeConfirmationInterface::class);
		$confirmation->method('send')->willReturn('anna@example.test');
		$refusals = new IntakeRefusals(
			$this->createMock(PortalFormBindingResolverInterface::class),
			$this->createMock(PortalApplicantPrefillInterface::class)
		);
		$intake = null;
		if ($answer !== null) {
			$intake = $this->createMock(DestinationIntakeInterface::class);
			$intake->method('submit')->willReturnCallback(
				function (array $binding, array $render, array $answers, string $subjectRef, array $server, string $key) use ($answer): array {
					$this->received = ['subjectRef' => $subjectRef, 'server' => $server, 'key' => $key];
					return $answer;
				}
			);
		}

		return new IntakeDelivery($refusals, $mapping, $confirmation, null, $cosign, $intake);
	}//end delivery()

	/** @return array<string, mixed> */
	private function prepared(): array {
		return ['answers' => ['a' => 1], 'statements' => ['s'], 'decisions' => ['d'], 'verified' => ['v'], 'computed' => []];
	}//end prepared()

	public function testTheResidentGetsTheReferenceAndTheMailAddress(): void {
		$answer   = ['ok' => true, 'status' => 201, 'answer' => ['reference' => 'Z-1', 'id' => 'abc', 'receivedAt' => '2026-12-23', 'confirmation' => ['moments' => ['x']]]];
		$response = $this->delivery($answer)->deliver(
			form: ['binding' => [], 'render' => ['settings' => ['confirmationText' => 'Thanks']], 'site' => ['slug' => 'zuid']],
			sent: [
				'prepared' => $this->prepared(),
				'subject' => ['subjectRef' => 'sub-1'],
				'desk' => ['filledBy' => 'clerk'],
				'request' => ['origin' => 'https://o.test', 'idempotencyKey' => 'k1'],
			]
		);
		$data = $response->getData();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame('Z-1', $data['reference']);
		$this->assertSame('registered', $data['state']);
		$this->assertSame('Thanks', $data['confirmationText']);
		$this->assertSame('anna@example.test', $data['mailedTo']);
		$this->assertSame(['x'], $data['moments']);
		$this->assertNull($data['caseLink']);
	}//end testTheResidentGetsTheReferenceAndTheMailAddress()

	public function testTheDestinationHearsWhatTheServerKnows(): void {
		$answer = ['ok' => true, 'status' => 201, 'answer' => ['reference' => 'Z-1']];
		$this->delivery($answer)->deliver(['binding' => [], 'render' => [], 'site' => ['slug' => 'zuid']], ['prepared' => $this->prepared(), 'subject' => ['subjectRef' => 'sub-1'], 'desk' => ['filledBy' => 'clerk'], 'request' => ['origin' => 'https://o.test', 'idempotencyKey' => 'k1']]);

		$this->assertSame('sub-1', $this->received['subjectRef']);
		$this->assertSame('k1', $this->received['key']);
		$this->assertSame('zuid', $this->received['server']['portal']);
		$this->assertSame('https://o.test', $this->received['server']['origin']);
		$this->assertSame('clerk', $this->received['server']['filledBy']);
		$this->assertSame(['f' => 'meta'], $this->received['server']['fieldMeta']);
	}//end testTheDestinationHearsWhatTheServerKnows()

	public function testTheDestinationsRefusalIsPassedOn(): void {
		$answer   = ['ok' => false, 'status' => 422, 'errors' => ['name' => 'required']];
		$response = $this->delivery($answer)->deliver(['binding' => [], 'render' => [], 'site' => []], ['prepared' => $this->prepared(), 'subject' => null]);

		$this->assertSame(422, $response->getStatus());
		$this->assertSame('refused_by_destination', $response->getData()['error']);
		$this->assertSame(['name' => 'required'], $response->getData()['errors']);
	}//end testTheDestinationsRefusalIsPassedOn()

	public function testWithoutAnIntakeTheResidentIsToldToTryAgain(): void {
		$response = $this->delivery(null)->deliver(['binding' => [], 'render' => [], 'site' => []], ['prepared' => $this->prepared(), 'subject' => null]);

		$this->assertSame(503, $response->getStatus());
		$this->assertSame('try_again_later', $response->getData()['error']);
	}//end testWithoutAnIntakeTheResidentIsToldToTryAgain()

	public function testARequiredCosignerWithoutACosignStepRefusesTheSubmission(): void {
		$response = $this->delivery(['ok' => true, 'status' => 201, 'answer' => []])->deliver(['binding' => ['cosign' => ['required' => true]], 'render' => [], 'site' => []], ['prepared' => $this->prepared(), 'subject' => null]);

		$this->assertSame(503, $response->getStatus());
		$this->assertSame('cosign_unavailable', $response->getData()['error']);
	}//end testARequiredCosignerWithoutACosignStepRefusesTheSubmission()

	public function testACosignerWithErrorsRefusesTheSubmissionWithThoseErrors(): void {
		$cosign = $this->createMock(CaseCosign::class);
		$cosign->method('prepare')->willReturn(['errors' => ['cosigner' => 'missing']]);

		$response = $this->delivery(['ok' => true, 'status' => 201, 'answer' => []], $cosign)->deliver(['binding' => ['cosign' => ['required' => true]], 'render' => [], 'site' => []], ['prepared' => $this->prepared(), 'subject' => null]);

		$this->assertSame(400, $response->getStatus());
		$this->assertSame(['cosigner' => 'missing'], $response->getData()['errors']);
		$this->assertSame([], $this->received);
	}//end testACosignerWithErrorsRefusesTheSubmissionWithThoseErrors()

	public function testAPreparedCosignerReachesTheDestinationAndTheAcknowledgement(): void {
		$cosign = $this->createMock(CaseCosign::class);
		$cosign->method('prepare')->willReturn(['server' => ['cosigner' => 'ben@example.test']]);
		$cosign->method('invited')->willReturn([['a' => 1], ['cosignInvited' => true]]);

		$response = $this->delivery(['ok' => true, 'status' => 201, 'answer' => ['reference' => 'R-9']], $cosign)->deliver(['binding' => ['cosign' => ['required' => true]], 'render' => [], 'site' => []], ['prepared' => $this->prepared(), 'subject' => null]);

		$this->assertSame('ben@example.test', $this->received['server']['cosigner']);
		$this->assertSame('R-9', $response->getData()['reference']);
		$this->assertTrue($response->getData()['cosignInvited']);
	}//end testAPreparedCosignerReachesTheDestinationAndTheAcknowledgement()
}//end class
