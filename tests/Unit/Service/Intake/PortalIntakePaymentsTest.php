<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\CaseTypeReader;
use OCA\Portaliq\Service\Intake\DestinationLookup;
use OCA\Portaliq\Service\Intake\PortalFee;
use OCA\Portaliq\Service\Intake\PortalIntakePayments;
use OCA\Portaliq\Service\Intake\ProductVariants;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCA\Portaliq\Service\Intake\PublishedFormFee;
use OCA\Portaliq\Service\PortalActionForwarder;
use OCA\Portaliq\Service\PortalDeepLinkBuilder;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Paying for a request whose case already exists (decision 181), and reading
 * the payment state from that case (submit-creates-the-case-directly 3.3).
 *
 * @spec openspec/changes/submit-creates-the-case-directly/tasks.md#3.3
 */
#[CoversClass(PortalIntakePayments::class)]
#[UsesClass(PortalFee::class)]
#[UsesClass(\OCA\Portaliq\Service\Intake\CaseAppPaymentState::class)]
#[UsesClass(\OCA\Portaliq\Service\Intake\PublishedFormFee::class)]
#[UsesClass(ProductVariants::class)]
class PortalIntakePaymentsTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 'abc'];

	private const SITE = ['slug' => 'zuid', 'paymentHosts' => ['pay.example']];

	private const VARIANT_FORM = ['fields' => [['name' => 'kenteken', 'type' => 'productVariant', 'product' => 'parkeervergunning']]];

	private const FEE = ['amount' => 10, 'currency' => 'EUR', 'description' => 'Fee', 'payAction' => 'pay'];

	private DestinationLookup $lookup;

	private PortalFee $fees;

	private PortalContributionRegistry $registry;

	private PortalActionForwarder $forwarder;

	/**
	 * Build the doubles with a happy path as the default.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->lookup    = $this->createMock(DestinationLookup::class);
		$this->fees      = $this->createMock(PortalFee::class);
		$this->registry  = $this->createMock(PortalContributionRegistry::class);
		$this->forwarder = $this->createMock(PortalActionForwarder::class);

		$this->fees->method('forBinding')->willReturn(self::FEE);
		$this->registry->method('aggregateFor')->willReturn(['contributions' => [['actions' => ['junk', ['id' => 'other'], ['id' => 'pay']]]]]);
		$this->forwarder->method('isForwardable')->willReturn(true);
	}//end setUp()

	/**
	 * The service over the doubles.
	 *
	 * @param PortalFeeInterface|null $fees The fee reader, the default double when null.
	 *
	 * @return PortalIntakePayments
	 */
	private function payments(?PortalFeeInterface $fees = null): PortalIntakePayments {
		$deepLinks = $this->createMock(PortalDeepLinkBuilder::class);
		$deepLinks->method('forSite')->willReturn('https://portal.example/?portal=zuid');

		return new PortalIntakePayments(
			lookup: $this->lookup,
			fees: ($fees ?? $this->fees),
			registry: $this->registry,
			forwarder: $this->forwarder,
			deepLinks: $deepLinks
		);
	}//end payments()

	/**
	 * The case a request created, as the lookup finds it.
	 *
	 * @param string      $subjectRef   Whose it is.
	 * @param string|null $paymentState Its payment state, or null for none yet.
	 *
	 * @return array<string, mixed>
	 */
	private function found(string $subjectRef = 'abc', ?string $paymentState = null): array {
		$object = ['identifier' => '2026-0042', 'portalSubject' => $subjectRef];
		if ($paymentState !== null) {
			$object['paymentState'] = $paymentState;
		}

		return [
			'object' => $object,
			'binding' => ['route' => 'leges', 'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject', 'paymentField' => 'paymentState']],
			'schema' => [],
		];
	}//end found()

	public function testUnavailable(): void {
		$response = (new PortalIntakePayments())->start(self::SUBJECT, self::SITE, '2026-0042');
		$this->assertSame(502, $response->getStatus());

		$this->assertSame(502, $this->payments()->start(self::SUBJECT, null, '2026-0042')->getStatus());
	}//end testUnavailable()

	public function testTheCaseMustBeTheSubjectsOwn(): void {
		$this->lookup->method('find')->willReturnOnConsecutiveCalls($this->found(subjectRef: 'someone-else'), null);
		$this->forwarder->expects($this->never())->method('forward');

		$this->assertSame(404, $this->payments()->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
		$this->assertSame(404, $this->payments()->start(self::SUBJECT, self::SITE, '2026-0099')->getStatus());
	}//end testTheCaseMustBeTheSubjectsOwn()

	public function testABindingThatStampsNoSubjectHasNoOwnerToPay(): void {
		$found = $this->found();
		unset($found['binding']['destination']['subjectField']);
		$this->lookup->method('find')->willReturn($found);

		$this->assertSame(404, $this->payments()->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
	}//end testABindingThatStampsNoSubjectHasNoOwnerToPay()

	public function testNothingToPay(): void {
		$this->lookup->method('find')->willReturn($this->found());
		$fees = $this->createMock(PortalFee::class);
		$fees->method('forBinding')->willReturn(null);

		$this->assertSame(409, $this->payments(fees: $fees)->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
	}//end testNothingToPay()

	public function testAPaidCaseHasNothingToPay(): void {
		$this->lookup->method('find')->willReturn($this->found(paymentState: 'paid'));
		$this->fees->method('stateOf')->willReturn('paid');
		$this->forwarder->expects($this->never())->method('forward');

		$this->assertSame(409, $this->payments()->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
	}//end testAPaidCaseHasNothingToPay()

	public function testForbiddenWithoutPayAction(): void {
		$this->lookup->method('find')->willReturn($this->found());
		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => []]);
		$this->registry = $registry;

		$this->assertSame(403, $this->payments()->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
	}//end testForbiddenWithoutPayAction()

	public function testStartForwardsAgainstTheCaseAndStoresNothing(): void {
		$this->lookup->method('find')->willReturn($this->found());
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(201);
		$this->forwarder->expects($this->once())->method('forward')->with(
			['id' => 'pay'],
			self::SUBJECT,
			$this->callback(
				callback: static fn (array $body): bool => $body['reference'] === '2026-0042' && $body['amount'] === 10
					&& str_contains($body['returnUrl'], 'route=%2Fleges') && ($body['intakeChannel'] ?? '') === 'portal'
			)
		)->willReturn($response);
		$this->forwarder->method('decodeBody')->willReturn(['checkoutUrl' => 'https://pay.example/c', 'paymentIntentId' => 'pi-1']);
		$this->fees->method('checkoutAllowed')->willReturn(true);

		$answer = $this->payments()->start(self::SUBJECT, self::SITE, '2026-0042');

		$this->assertSame(200, $answer->getStatus());
		$this->assertSame(['checkoutUrl' => 'https://pay.example/c'], $answer->getData());
	}//end testStartForwardsAgainstTheCaseAndStoresNothing()

	/**
	 * The payment returns to the site page the resident paid from, when the
	 * browser names a plain site path; otherwise to the form's own route.
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t01
	 *
	 * @return void
	 */
	public function testThePaymentReturnsToThePageThePayerCameFrom(): void {
		$this->lookup->method('find')->willReturn($this->found());
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(201);
		$seen = [];
		$this->forwarder->method('forward')->willReturnCallback(
			function (array $action, array $subject, array $body) use (&$seen, $response): IResponse {
				$seen[] = $body['returnUrl'];
				return $response;
			}
		);
		$this->forwarder->method('decodeBody')->willReturn(['checkoutUrl' => 'https://pay.example/c', 'paymentIntentId' => 'pi-1']);
		$this->fees->method('checkoutAllowed')->willReturn(true);

		$this->payments()->start(self::SUBJECT, self::SITE, '2026-0042', '/e2e/evenement-betalen');
		$this->payments()->start(self::SUBJECT, self::SITE, '2026-0042', 'https://evil.example/');
		$this->payments()->start(self::SUBJECT, self::SITE, '2026-0042', '/a/../b');
		$this->payments()->start(self::SUBJECT, self::SITE, '2026-0042');

		$this->assertStringContainsString('route=%2Fe2e%2Fevenement-betalen&reference=2026-0042', $seen[0]);
		foreach ([1, 2, 3] as $i) {
			$this->assertStringContainsString('route=%2Fleges&reference=2026-0042', $seen[$i]);
		}
	}//end testThePaymentReturnsToThePageThePayerCameFrom()

	/**
	 * Only a plain site path is taken as the return route.
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t01
	 *
	 * @return void
	 */
	public function testOnlyAPlainSitePathIsAReturnRoute(): void {
		$this->assertSame('/e2e/evenement', PortalIntakePayments::returnRouteOr('/e2e/evenement', 'leges'));
		$this->assertSame('aanvragen/x-1', PortalIntakePayments::returnRouteOr(' aanvragen/x-1 ', 'leges'));
		foreach (['', '//evil.example', 'https://evil.example', '/a/../b', '/a?b=c', "/a\nb", '/a b', '/' . str_repeat('a', 600)] as $bad) {
			$this->assertSame('leges', PortalIntakePayments::returnRouteOr($bad, 'leges'), $bad);
		}
	}//end testOnlyAPlainSitePathIsAReturnRoute()

	/**
	 * T09: the pay route charges the published form's own fee, with the case
	 * type's pay action, so it forwards what the form page showed.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t09
	 *
	 * @return void
	 */
	public function testThePayRouteChargesTheFormsFee(): void {
		$this->lookup->method('find')->willReturn($this->found());
		$reader = $this->createMock(originalClassName: CaseTypeReader::class);
		$reader->method('readCaseType')->willReturn(['portalFee' => ['amount' => '38.50', 'currency' => 'EUR', 'payAction' => 'pay']]);
		$forms    = $this->createMock(originalClassName: PortalFormBindingResolverInterface::class);
		$formFee  = ['fee' => ['amount' => 25, 'currency' => 'EUR', 'description' => 'Leges']];
		$forms->expects($this->once())->method('publishedForm')->with($this->found()['binding'])->willReturn($formFee);
		// A form's own fee is charged as the form sets it: no intake channel, so no schedule reprices it.
		$charged  = static fn (array $body): bool => (string) $body['amount'] === '25.00' && $body['currency'] === 'EUR'
			&& isset($body['intakeChannel']) === false;
		$this->forwarder->expects($this->once())->method('forward')
			->with(['id' => 'pay'], self::SUBJECT, $this->callback(callback: $charged))
			->willReturn($this->okResponse());
		$this->forwarder->method('decodeBody')->willReturn(['checkoutUrl' => 'https://pay.example/c']);

		$fees     = new PublishedFormFee(fees: new PortalFee(caseTypes: $reader), forms: $forms);
		$response = $this->payments(fees: $fees)->start(subject: self::SUBJECT, site: self::SITE, reference: '2026-0042');

		$this->assertSame(expected: 200, actual: $response->getStatus());
	}//end testThePayRouteChargesTheFormsFee()

	public function testProviderFailures(): void {
		$this->lookup->method('find')->willReturn($this->found());
		$failed = $this->createMock(IResponse::class);
		$failed->method('getStatusCode')->willReturn(500);
		$this->forwarder->method('forward')->willReturnOnConsecutiveCalls(null, $failed, $this->okResponse());
		$this->forwarder->method('decodeBody')->willReturn(['checkoutUrl' => 'https://evil.example/c']);
		$this->fees->method('checkoutAllowed')->willReturn(false);

		$payments = $this->payments();
		$this->assertSame(502, $payments->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
		$this->assertSame(502, $payments->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
		$this->assertSame(502, $payments->start(self::SUBJECT, self::SITE, '2026-0042')->getStatus());
	}//end testProviderFailures()

	public function testThePaymentStateIsTheCasesOwn(): void {
		$fees     = new PortalFee($this->createMock(CaseTypeReader::class));
		$payments = $this->payments(fees: $fees);

		$this->assertSame(['state' => 'paid'], $payments->paymentOf(found: $this->found(paymentState: 'paid')));
		$this->assertSame(['state' => 'unpaid'], $payments->paymentOf(found: $this->found(paymentState: 'open')));
		$this->assertNull($payments->paymentOf(found: $this->found()));

		$noField = $this->found(paymentState: 'paid');
		unset($noField['binding']['destination']['paymentField']);
		$this->assertNull($payments->paymentOf(found: $noField));
	}//end testThePaymentStateIsTheCasesOwn()

	/**
	 * The payments over a real fee reader whose case type names `feeStatus`.
	 *
	 * @param bool $withStatusAction Whether the case type names the status action.
	 *
	 * @return PortalIntakePayments
	 */
	private function liveReading(bool $withStatusAction = true): PortalIntakePayments {
		$declared = ['amount' => '25.00', 'currency' => 'EUR', 'payAction' => 'pay'];
		if ($withStatusAction === true) {
			$declared['statusAction'] = 'feeStatus';
		}

		$reader = $this->createMock(originalClassName: CaseTypeReader::class);
		$reader->method('readCaseType')->willReturn(['portalFee' => $declared]);
		$registry = $this->createMock(originalClassName: PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [['actions' => [['id' => 'pay'], ['id' => 'feeStatus']]]]]);
		$this->registry = $registry;
		$this->lookup->method('statusOf')->willReturn(['reference' => '2026-0042', 'status' => 'received']);

		return $this->payments(fees: new PortalFee(caseTypes: $reader));
	}//end liveReading()

	/**
	 * T04: for the signed-in owner, the return page asks the case app's
	 * `statusAction` with only the reference, and shows what it answers over
	 * the stored projection.
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 *
	 * @return void
	 */
	public function testTheReturnPageReadsThePaymentStateLiveFromTheCaseApp(): void {
		$this->lookup->method('find')->willReturn($this->found(paymentState: 'outstanding'));
		$this->forwarder->expects($this->once())->method('forward')
			->with(['id' => 'feeStatus'], self::SUBJECT, ['reference' => '2026-0042'])
			->willReturn($this->okResponse());
		$this->forwarder->method('decodeBody')->willReturn(['reference' => '2026-0042', 'paymentState' => 'paid']);

		$status = $this->liveReading()->statusWithPayment(reference: '2026-0042', portal: 'zuid', subjectRef: 'abc', subject: self::SUBJECT);

		$this->assertSame(expected: ['state' => 'paid'], actual: $status['payment']);
		$this->assertSame(expected: 'received', actual: $status['status']);
	}//end testTheReturnPageReadsThePaymentStateLiveFromTheCaseApp()

	/**
	 * T04: nobody signed in, someone else's case, or no status action: the
	 * case app is not asked and the stored state stands.
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 *
	 * @return void
	 */
	public function testTheCaseAppIsAskedOnlyForTheSignedInOwner(): void {
		$this->lookup->method('find')->willReturnOnConsecutiveCalls(
			$this->found(paymentState: 'outstanding'),
			$this->found(subjectRef: 'someone-else', paymentState: 'outstanding'),
			$this->found(paymentState: 'outstanding')
		);
		$this->forwarder->expects($this->never())->method('forward');

		$payments = $this->liveReading();
		$unpaid   = ['state' => 'unpaid'];
		$this->assertSame(expected: $unpaid, actual: $payments->statusWithPayment(reference: '2026-0042', portal: 'zuid')['payment']);
		$notOwn = $payments->statusWithPayment(reference: '2026-0042', portal: 'zuid', subjectRef: 'abc', subject: self::SUBJECT);
		$this->assertSame(expected: $unpaid, actual: $notOwn['payment']);

		$withoutAction = $this->liveReading(withStatusAction: false);
		$noAction      = $withoutAction->statusWithPayment(reference: '2026-0042', portal: 'zuid', subjectRef: 'abc', subject: self::SUBJECT);
		$this->assertSame(expected: $unpaid, actual: $noAction['payment']);
	}//end testTheCaseAppIsAskedOnlyForTheSignedInOwner()

	/**
	 * T04: a failed call, an unreadable answer or `stale` is no news: the
	 * stored state stands, and a stale ledger never reads as paid.
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 *
	 * @return void
	 */
	public function testAnAnswerThatIsNoNewsLeavesTheStoredState(): void {
		$this->lookup->method('find')->willReturn($this->found(paymentState: 'outstanding'));
		$failed = $this->createMock(originalClassName: IResponse::class);
		$failed->method('getStatusCode')->willReturn(503);
		$this->forwarder->method('forward')->willReturnOnConsecutiveCalls(null, $failed, $this->okResponse(), $this->okResponse());
		$this->forwarder->method('decodeBody')->willReturnOnConsecutiveCalls(['paymentState' => 42], ['paymentState' => 'stale']);

		$payments = $this->liveReading();
		foreach (range(1, 4) as $call) {
			$status = $payments->statusWithPayment(reference: '2026-0042', portal: 'zuid', subjectRef: 'abc', subject: self::SUBJECT);
			$this->assertSame(expected: ['state' => 'unpaid'], actual: $status['payment'], message: 'call ' . $call);
		}
	}//end testAnAnswerThatIsNoNewsLeavesTheStoredState()

	/**
	 * A 200 response.
	 *
	 * @return IResponse
	 */
	private function okResponse(): IResponse {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(200);

		return $response;
	}//end okResponse()
	/**
	 * A form with a productVariant field pays the chosen variant's catalogue
	 * price, read on the server; the case type's pay action stays; an amount
	 * the browser stored beside the answer is ignored (REQ-DIF-006).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function testAProductVariantPaysItsCataloguePriceNotTheBrowsersAmount(): void {
		$found = $this->variantFound(chosen: 'first-car');
		$found['object']['amount'] = '0.01';
		$this->lookup->expects(matcher: $this->any())->method(constraint: 'find')->willReturn(value: $found);
		$this->checkoutAnswers();

		$charged = static function (array $body): bool {
			return $body['amount'] === '62.40' && $body['currency'] === 'EUR' && $body['description'] === 'Eerste auto'
				&& isset($body['intakeChannel']) === false;
		};
		$this->forwarder->expects(matcher: $this->once())->method(constraint: 'forward')
			->with(['id' => 'pay'], self::SUBJECT, $this->callback(callback: $charged))
			->willReturn(value: $this->okResponse());

		$response = $this->variantPayments(form: self::VARIANT_FORM)->start(subject: self::SUBJECT, site: self::SITE, reference: '2026-0042');
		$this->assertSame(expected: 200, actual: $response->getStatus());
	}//end testAProductVariantPaysItsCataloguePriceNotTheBrowsersAmount()

	/**
	 * A chosen variant the catalogue does not price charges nothing; a form
	 * without a productVariant field pays the case type's fee as before.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function testAnUnpricedVariantChargesNothingAndAFormWithoutOnePaysTheFee(): void {
		$this->lookup->expects(matcher: $this->any())->method(constraint: 'find')->willReturn(value: $this->variantFound(chosen: 'gone'));
		$this->checkoutAnswers();
		$charged = static fn (array $body): bool => (string)$body['amount'] === '10';
		$this->forwarder->expects(matcher: $this->once())->method(constraint: 'forward')
			->with(['id' => 'pay'], self::SUBJECT, $this->callback(callback: $charged))
			->willReturn(value: $this->okResponse());

		$unpriced = $this->variantPayments(form: self::VARIANT_FORM)->start(subject: self::SUBJECT, site: self::SITE, reference: '2026-0042');
		$plainForm = ['fields' => [['name' => 'kenteken']]];
		$plain     = $this->variantPayments(form: $plainForm)->start(subject: self::SUBJECT, site: self::SITE, reference: '2026-0042');
		$this->assertSame(expected: 502, actual: $unpriced->getStatus());
		$this->assertSame(expected: 200, actual: $plain->getStatus());
	}//end testAnUnpricedVariantChargesNothingAndAFormWithoutOnePaysTheFee()

	/**
	 * The case of a request whose form chose a product variant.
	 *
	 * @param string $chosen The variant id stored on the case.
	 *
	 * @return array<string, mixed>
	 */
	private function variantFound(string $chosen): array {
		$found = $this->found();
		$found['binding']['portal']  = 'zuid';
		$found['object']['kenteken'] = $chosen;

		return $found;
	}//end variantFound()

	/**
	 * The provider answers with a checkout on an allowed host.
	 *
	 * @return void
	 */
	private function checkoutAnswers(): void {
		$this->forwarder->expects(matcher: $this->any())->method(constraint: 'decodeBody')->willReturn(value: ['checkoutUrl' => 'https://pay.example/c']);
		$this->fees->expects(matcher: $this->any())->method(constraint: 'checkoutAllowed')->willReturn(value: true);
	}//end checkoutAnswers()

	/**
	 * The service over the doubles, with a catalogue that prices the parking permit.
	 *
	 * @param array<string, mixed> $form The binding's published form.
	 *
	 * @return PortalIntakePayments
	 */
	private function variantPayments(array $form): PortalIntakePayments {
		$reader = $this->createMock(originalClassName: ScopedCollectionReaderInterface::class);
		$reader->expects(matcher: $this->any())->method(constraint: 'readCollection')->willReturn(
			value: [
				[
					'route' => 'parkeervergunning',
					'portal' => 'zuid',
					'status' => 'published',
					'variants' => [['id' => 'first-car', 'name' => 'Eerste auto', 'price' => '62.4', 'per' => 'per jaar']],
				],
			]
		);
		$variants = new ProductVariants(reader: $reader);
		$forms    = $this->createMock(originalClassName: PortalFormBindingResolverInterface::class);
		$forms->expects(matcher: $this->any())->method(constraint: 'getVariantFee')->willReturnCallback(
			callback: static fn (array $binding, array $object): array => $variants->feeFor(form: $form, binding: $binding, object: $object)
		);
		$deepLinks = $this->createMock(originalClassName: PortalDeepLinkBuilder::class);
		$deepLinks->expects(matcher: $this->any())->method(constraint: 'forSite')->willReturn(value: 'https://portal.example/?portal=zuid');

		return new PortalIntakePayments(
			lookup: $this->lookup,
			fees: new PublishedFormFee(fees: $this->fees, forms: $forms),
			registry: $this->registry,
			forwarder: $this->forwarder,
			deepLinks: $deepLinks
		);
	}//end variantPayments()
}//end class
