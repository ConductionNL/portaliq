<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;
use OCA\Portaliq\Service\Intake\CaseAppPaymentState;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Reading the payment state from the case app's status action, only for the
 * signed-in owner of the object.
 *
 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
 */
#[CoversClass(CaseAppPaymentState::class)]
class CaseAppPaymentStateTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 'abc'];

	private const ACTION = ['id' => 'status', 'endpoint' => '/status'];

	private const FOUND = [
		'binding' => ['destination' => ['subjectField' => 'owner']],
		'object'  => ['owner' => 'abc'],
	];

	/**
	 * Build the reader with a forwarder answering $status and $body.
	 *
	 * @param int                  $status The HTTP status of the answer.
	 * @param array<string, mixed> $body   The decoded body.
	 * @param string               $mapped What stateOf() maps the asked state to.
	 * @param string|null          $asked  The state stateOf() must be asked, or null for any.
	 *
	 * @return CaseAppPaymentState
	 */
	private function reader(int $status, array $body, string $mapped, ?string $asked = null): CaseAppPaymentState {
		$fees = $this->createMock(PortalFeeInterface::class);
		$fees->method('forBinding')->willReturn(['statusAction' => ' status ']);
		$stateOf = $fees->expects($this->once())->method('stateOf');
		if ($asked !== null) {
			$stateOf->with($asked);
		}

		$stateOf->willReturn($mapped);

		$registry = $this->createMock(PortalContributionRegistryInterface::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [['actions' => ['junk', self::ACTION]]]]);

		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);

		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->method('isForwardable')->willReturn(true);
		$forwarder->expects($this->once())->method('forward')
			->with(self::ACTION, self::SUBJECT, ['reference' => 'REF-1'])
			->willReturn($response);
		$forwarder->method('decodeBody')->willReturn($body);

		return new CaseAppPaymentState(fees: $fees, registry: $registry, forwarder: $forwarder);
	}//end reader()

	/**
	 * A settled answer from the owner's status action is the state.
	 *
	 * @return void
	 */
	public function testReadReturnsTheMappedStateTheCaseAppAnswers(): void {
		$reader = $this->reader(status: 200, body: ['paymentState' => ' paid '], mapped: 'paid', asked: 'paid');

		$this->assertSame(['state' => 'paid'], $reader->read(found: self::FOUND, subject: self::SUBJECT, reference: 'REF-1'));
	}//end testReadReturnsTheMappedStateTheCaseAppAnswers()

	/**
	 * An answer mapping to `unknown` is no answer.
	 *
	 * @return void
	 */
	public function testReadReturnsNullWhenTheStateIsUnknown(): void {
		$reader = $this->reader(status: 200, body: ['paymentState' => 'weird'], mapped: 'unknown', asked: 'weird');

		$this->assertNull($reader->read(found: self::FOUND, subject: self::SUBJECT, reference: 'REF-1'));
	}//end testReadReturnsNullWhenTheStateIsUnknown()

	/**
	 * A failed call asks stateOf with an empty state.
	 *
	 * @return void
	 */
	public function testAFailedCallAsksForTheEmptyState(): void {
		$reader = $this->reader(status: 500, body: ['paymentState' => 'paid'], mapped: 'unknown', asked: '');

		$this->assertNull($reader->read(found: self::FOUND, subject: self::SUBJECT, reference: 'REF-1'));
	}//end testAFailedCallAsksForTheEmptyState()

	/**
	 * A redirect is not a success either.
	 *
	 * @return void
	 */
	public function testARedirectAsksForTheEmptyState(): void {
		$reader = $this->reader(status: 302, body: ['paymentState' => 'paid'], mapped: 'unknown', asked: '');

		$this->assertNull($reader->read(found: self::FOUND, subject: self::SUBJECT, reference: 'REF-1'));
	}//end testARedirectAsksForTheEmptyState()

	/**
	 * A non-string paymentState asks stateOf with an empty state.
	 *
	 * @return void
	 */
	public function testANonStringStateAsksForTheEmptyState(): void {
		$reader = $this->reader(status: 299, body: ['paymentState' => 5], mapped: 'open', asked: '');

		$this->assertSame(['state' => 'open'], $reader->read(found: self::FOUND, subject: self::SUBJECT, reference: 'REF-1'));
	}//end testANonStringStateAsksForTheEmptyState()

	/**
	 * Someone else's object is never asked about.
	 *
	 * @return void
	 */
	public function testReadAsksNothingForAnotherSubjectsObject(): void {
		$fees      = $this->createMock(PortalFeeInterface::class);
		$fees->expects($this->never())->method('forBinding');
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->expects($this->never())->method('forward');
		$reader = new CaseAppPaymentState(fees: $fees, registry: $this->createMock(PortalContributionRegistryInterface::class), forwarder: $forwarder);

		$this->assertNull($reader->read(found: self::FOUND, subject: ['subjectRef' => 'other'], reference: 'REF-1'));
		$this->assertNull($reader->read(found: self::FOUND, subject: null, reference: 'REF-1'));
	}//end testReadAsksNothingForAnotherSubjectsObject()

	/**
	 * Without a status action on the case type nothing is forwarded.
	 *
	 * @return void
	 */
	public function testReadReturnsNullWithoutAStatusAction(): void {
		$fees = $this->createMock(PortalFeeInterface::class);
		$fees->method('forBinding')->willReturn(null);
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->expects($this->never())->method('forward');
		$reader = new CaseAppPaymentState(fees: $fees, registry: $this->createMock(PortalContributionRegistryInterface::class), forwarder: $forwarder);

		$this->assertNull($reader->read(found: self::FOUND, subject: self::SUBJECT, reference: 'REF-1'));
	}//end testReadReturnsNullWithoutAStatusAction()
}//end class
