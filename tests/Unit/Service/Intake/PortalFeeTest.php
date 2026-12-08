<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\CaseTypeReader;
use OCA\Portaliq\Service\Intake\PortalFee;
use OCA\Portaliq\Service\Intake\PortalFormTrustLevel;
use PHPUnit\Framework\TestCase;

/**
 * intake-pay-on-submit T03 and T04: the fee is the case type's declaration in
 * a safe shape, it makes the form need a session, and a checkout is followed
 * only on a declared https host.
 *
 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t03
 */
class PortalFeeTest extends TestCase {

	private function fee(?array $caseType = null): PortalFee {
		$reader = $this->createMock(CaseTypeReader::class);
		$reader->method('readCaseType')->willReturn($caseType);

		return new PortalFee($reader);
	}//end fee()

	public function testTheDeclaredFeeIsReadFromTheCaseType(): void {
		$declared = ['amount' => '38.5', 'currency' => 'eur', 'description' => ' Parkeren ', 'payAction' => 'create-payment'];
		$fee      = $this->fee(caseType: ['portalFee' => $declared]);

		$this->assertSame(
			['amount' => '38.50', 'currency' => 'EUR', 'description' => 'Parkeren', 'payAction' => 'create-payment', 'statusAction' => ''],
			$fee->forBinding(['typeRegister' => 'dossiq', 'typeSchema' => 'zaaktype', 'typeId' => 't1'])
		);
	}//end testTheDeclaredFeeIsReadFromTheCaseType()

	public function testAnythingThatIsNotAUsableFeeIsNoFee(): void {
		$binding = ['typeRegister' => 'dossiq', 'typeSchema' => 'zaaktype', 'typeId' => 't1'];
		$bad = [
			null,
			'38.50',
			['amount' => '0', 'currency' => 'EUR', 'payAction' => 'x'],
			['amount' => '-5', 'currency' => 'EUR', 'payAction' => 'x'],
			['amount' => '12,50', 'currency' => 'EUR', 'payAction' => 'x'],
			['amount' => '12.505', 'currency' => 'EUR', 'payAction' => 'x'],
			['amount' => '12.50', 'currency' => 'EURO', 'payAction' => 'x'],
			['amount' => '12.50', 'currency' => 'EUR', 'payAction' => ''],
		];
		foreach ($bad as $declared) {
			$this->assertNull($this->fee(['portalFee' => $declared])->forBinding($binding), json_encode($declared));
		}

		$this->assertNull($this->fee(null)->forBinding($binding), 'no case type, no fee');
	}//end testAnythingThatIsNotAUsableFeeIsNoFee()

	/**
	 * T09: the form's own fee sets the amount, currency and description; the
	 * case type keeps the pay action. A callable is read only when the case
	 * type declares a fee.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t09
	 *
	 * @return void
	 */
	public function testTheFormsFeeReplacesTheAmountAndKeepsThePayAction(): void {
		$binding  = ['typeRegister' => 'dossiq', 'typeSchema' => 'zaaktype', 'typeId' => 't1'];
		$caseType = ['portalFee' => ['amount' => '38.50', 'currency' => 'EUR', 'description' => 'Parkeren', 'payAction' => 'create-payment']];
		$form     = ['name' => 'Standplaats', 'fee' => ['amount' => 25, 'currency' => 'EUR', 'description' => 'Leges standplaats']];
		$expected = ['amount' => '25.00', 'currency' => 'EUR', 'description' => 'Leges standplaats', 'payAction' => 'create-payment', 'statusAction' => ''];

		$this->assertSame(expected: $expected, actual: $this->fee(caseType: $caseType)->forBinding(binding: $binding, form: $form));
		$fromCallable = $this->fee(caseType: $caseType)->forBinding(binding: $binding, form: static fn (): array => $form);
		$this->assertSame(expected: $expected, actual: $fromCallable, message: 'a callable form reads the same');

		$named = $this->fee(caseType: $caseType)->forBinding(binding: $binding, form: ['fee' => ['amount' => 12.5, 'currency' => 'usd']]);
		$this->assertSame(
			expected: ['amount' => '12.50', 'currency' => 'USD', 'description' => '', 'payAction' => 'create-payment', 'statusAction' => ''],
			actual: $named,
			message: 'a currency the form names is used, a missing description stays empty'
		);

		$noFormFee = $this->fee(caseType: $caseType)->forBinding(binding: $binding, form: ['fee' => null]);
		$this->assertSame(expected: '38.50', actual: $noFormFee['amount'], message: 'a form without a fee keeps the case type\'s');
		$this->assertSame(expected: '38.50', actual: $this->fee(caseType: $caseType)->forBinding(binding: $binding)['amount']);
		$negative = $this->fee(caseType: $caseType)->forBinding(binding: $binding, form: ['fee' => ['amount' => -1]]);
		$this->assertNull(actual: $negative, message: 'a form fee that is no amount is no fee');

		$read   = false;
		$reader = static function () use (&$read): array {
			$read = true;
			return [];
		};
		$this->assertNull(actual: $this->fee(caseType: ['name' => 'free'])->forBinding(binding: $binding, form: $reader));
		$this->assertFalse(condition: $read, message: 'a case type without a fee does not read the form');
	}//end testTheFormsFeeReplacesTheAmountAndKeepsThePayAction()

	/**
	 * T09: the pay action comes from the case type, so a form fee on a case
	 * type that names none cannot be paid and is no fee.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t09
	 *
	 * @return void
	 */
	public function testAFormFeeWithoutAPayActionIsNoFee(): void {
		$binding = ['typeRegister' => 'dossiq', 'typeSchema' => 'zaaktype', 'typeId' => 't1'];
		$form    = ['fee' => ['amount' => 25, 'currency' => 'EUR', 'description' => 'Leges']];

		$this->assertNull(actual: $this->fee(caseType: ['portalFee' => ['amount' => '10.00']])->forBinding(binding: $binding, form: $form));
		$onlyAction = $this->fee(caseType: ['portalFee' => ['payAction' => 'create-payment']])->forBinding(binding: $binding, form: $form);
		$this->assertSame(expected: '25.00', actual: $onlyAction['amount'], message: 'a case type that only names the pay action takes the form\'s amount');
	}//end testAFormFeeWithoutAPayActionIsNoFee()

	public function testAFormAmountAsTextIsReadAndAnyOtherShapeIsNoFee(): void {
		$binding  = ['typeRegister' => 'dossiq', 'typeSchema' => 'zaaktype', 'typeId' => 't1'];
		$caseType = ['portalFee' => ['amount' => '38.50', 'payAction' => 'create-payment']];

		$text = $this->fee(caseType: $caseType)->forBinding(binding: $binding, form: ['fee' => ['amount' => '19.95']]);
		$this->assertSame(expected: '19.95', actual: $text['amount']);
		$this->assertNull(actual: $this->fee(caseType: $caseType)->forBinding(binding: $binding, form: ['fee' => ['amount' => ['19.95']]]));
		$this->assertNull(actual: $this->fee()->normalise(declared: 'create-payment'));
		$this->assertNull(actual: $this->fee()->forBinding(binding: $binding), message: 'an unknown case type is no fee');
	}//end testAFormAmountAsTextIsReadAndAnyOtherShapeIsNoFee()

	public function testAFeeMakesTheFormNeedASessionAtSubstantial(): void {
		$level = new PortalFormTrustLevel();

		$this->assertSame(expected: 'substantial', actual: $level->required([], [], ['fee' => ['amount' => '38.50']]));
		$this->assertNull($level->required([], [], ['fee' => null]));
		$this->assertSame(expected: 'high', actual: $level->required([], ['minTrust' => 'high'], ['fee' => ['amount' => '38.50']]));
	}//end testAFeeMakesTheFormNeedASessionAtSubstantial()

	public function testACheckoutIsFollowedOnlyOnADeclaredHttpsHost(): void {
		$fee   = $this->fee();
		$hosts = ['www.mollie.com', 'PAY.example.nl'];

		$this->assertTrue($fee->checkoutAllowed('https://www.mollie.com/checkout/abc?x=1', $hosts));
		$this->assertTrue($fee->checkoutAllowed('https://pay.example.nl/x', $hosts), 'host names compare without case');
		foreach (['http://www.mollie.com/x', 'https://evil.example/x', 'https://www.mollie.com.evil.example/x', 'https://user:pw@www.mollie.com/x', '//www.mollie.com/x', 'javascript:alert(1)', 'https://www.mollie.com/x y', "https://www.mollie.com/\n", 'https://www.mollie.com\\@evil.example/', '', null, ['https://www.mollie.com']] as $url) {
			$this->assertFalse($fee->checkoutAllowed($url, $hosts), json_encode($url));
		}

		$this->assertFalse($fee->checkoutAllowed('https://www.mollie.com/x', []), 'no declared host, nothing is followed');
	}//end testACheckoutIsFollowedOnlyOnADeclaredHttpsHost()

	/**
	 * T04: the case type may name the action that answers the payment state
	 * live; it is carried as declared, trimmed, and is never required.
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 *
	 * @return void
	 */
	public function testTheCaseTypeMayNameTheActionThatAnswersThePaymentState(): void {
		$binding  = ['typeRegister' => 'dossiq', 'typeSchema' => 'zaaktype', 'typeId' => 't1'];
		$declared = ['amount' => '25.00', 'currency' => 'EUR', 'payAction' => 'payFee', 'statusAction' => ' feeStatus '];

		$this->assertSame(expected: 'feeStatus', actual: $this->fee(caseType: ['portalFee' => $declared])->forBinding(binding: $binding)['statusAction']);
		$withForm = $this->fee(caseType: ['portalFee' => $declared])->forBinding(binding: $binding, form: ['fee' => ['amount' => 10]]);
		$this->assertSame(expected: 'feeStatus', actual: $withForm['statusAction'], message: 'a form fee keeps the case type\'s status action');
		unset($declared['statusAction']);
		$this->assertSame(expected: '', actual: $this->fee(caseType: ['portalFee' => $declared])->forBinding(binding: $binding)['statusAction']);
	}//end testTheCaseTypeMayNameTheActionThatAnswersThePaymentState()

	/**
	 * T04: a case app's `outstanding` reads as unpaid; its `stale` (the
	 * ledger could not be read) is unknown, never paid.
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 *
	 * @return void
	 */
	public function testACaseAppsPaymentStateBecomesWhatTheResidentReads(): void {
		$fee = $this->fee();

		$states = array_map($fee->stateOf(...), ['paid', 'outstanding', 'stale', 'waived']);
		$this->assertSame(expected: ['paid', 'unpaid', 'unknown', 'unknown'], actual: $states);
	}//end testACaseAppsPaymentStateBecomesWhatTheResidentReads()

	public function testTheProvidersStatusBecomesWhatTheResidentReads(): void {
		$fee = $this->fee();

		$this->assertSame(
			['paid', 'paid', 'unpaid', 'unpaid', 'failed', 'failed', 'failed', 'unknown', 'unknown'],
			array_map($fee->stateOf(...), ['paid', 'authorized', 'open', 'pending', 'failed', 'canceled', 'expired', 'refunded', 'whatever'])
		);
	}//end testTheProvidersStatusBecomesWhatTheResidentReads()
}
