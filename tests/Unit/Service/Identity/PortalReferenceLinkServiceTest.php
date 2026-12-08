<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use DateTimeImmutable;
use OCA\Portaliq\Service\Identity\PortalReferenceLinkService;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;

/**
 * portal-identity-and-the-organisations-cases REQ-PIOC-001: a melding is
 * reachable on a case number and a verified address through a one-time link,
 * a vergunning that declares `account` only never offers the route, and a
 * link that has been followed admits nobody a second time.
 *
 * @spec openspec/changes/portal-identity-and-the-organisations-cases/specs/portal-identity-and-the-organisations-cases/spec.md
 */
class PortalReferenceLinkServiceTest extends TestCase {
	use PortalIdentityStoreTrait;

	protected function setUp(): void {
		$this->rows = [];

	}//end setUp()

	public function testACaseTypeDeclaringReferenceAdmitsTheRoute(): void {
		$service = $this->service();

		$this->assertTrue($service->admitsReference(caseType: ['portalIdentityKind' => ['account', 'reference']]));
		$this->assertFalse($service->admitsReference(caseType: ['portalIdentityKind' => ['account']]));
		$this->assertFalse($service->admitsReference(caseType: []));
		$this->assertFalse($service->admitsReference(caseType: ['portalIdentityKind' => 'reference']));

	}//end testACaseTypeDeclaringReferenceAdmitsTheRoute()

	public function testAVergunningRefusesTheReferenceRouteAndIssuesNoLink(): void {
		$service = $this->service();

		$issued = $service->issue(
			caseType: ['portalIdentityKind' => ['account']],
			caseReference: 'ZAAK-1',
			email: 'ans@example.org',
			organisation: 'gemeente-x'
		);

		$this->assertNull($issued);
		$this->assertSame([], $this->storedRows('portalReferenceLink'));

	}//end testAVergunningRefusesTheReferenceRouteAndIssuesNoLink()

	/**
	 * portaliq#796: the link row records the case collection it opens, and
	 * following it hands the session minter that collection and the link id.
	 *
	 * @return void
	 */
	public function testAFollowedLinkNamesTheCaseCollectionAndItsOwnId(): void {
		$service = $this->service();
		$issued = $service->issue(caseType: $this->melding(), caseReference: 'Z-2026-0042', email: 'anna@example.nl', organisation: 'gemeente-x', caseRegister: 'dossiq', caseSchema: 'case');

		$redeemed = $service->redeem(token: $issued['token']);

		$this->assertSame('dossiq', $redeemed['register']);
		$this->assertSame('case', $redeemed['schema']);
		$this->assertSame($this->storedRows('portalReferenceLink')[0]['uuid'], $redeemed['linkId']);

	}//end testAFollowedLinkNamesTheCaseCollectionAndItsOwnId()

	public function testAMeldingIsReachedOnTheLinkWithNoAccount(): void {
		$service = $this->service();
		$issued = $service->issue(caseType: $this->melding(), caseReference: 'ZAAK-1', email: 'ans@example.org', organisation: 'gemeente-x');

		$redeemed = $service->redeem(token: $issued['token']);

		$this->assertSame('ZAAK-1', $redeemed['caseReference']);
		$this->assertSame([], $this->storedRows('portalAccount'));

	}//end testAMeldingIsReachedOnTheLinkWithNoAccount()

	public function testALinkWorksOnce(): void {
		$service = $this->service();
		$issued = $service->issue(caseType: $this->melding(), caseReference: 'ZAAK-1', email: 'ans@example.org', organisation: 'gemeente-x');
		$service->redeem(token: $issued['token']);

		$this->assertNull($service->redeem(token: $issued['token']));
		$this->assertSame('used', $this->storedRows('portalReferenceLink')[0]['state']);

	}//end testALinkWorksOnce()

	public function testAnExpiredLinkAdmitsNobody(): void {
		$service = $this->service();
		$issued = $service->issue(caseType: $this->melding(), caseReference: 'ZAAK-1', email: 'ans@example.org', organisation: 'gemeente-x');

		$this->assertNull($service->redeem(token: $issued['token'], now: new DateTimeImmutable('+2 days')));

	}//end testAnExpiredLinkAdmitsNobody()

	public function testAnUnknownSecretIsRefusedLikeAUsedOne(): void {
		$service = $this->service();
		$service->issue(caseType: $this->melding(), caseReference: 'ZAAK-1', email: 'ans@example.org', organisation: 'gemeente-x');

		$this->assertNull($service->redeem(token: 'not-the-secret'));
		$this->assertNull($service->redeem(token: ''));

	}//end testAnUnknownSecretIsRefusedLikeAUsedOne()

	/**
	 * A random source that answers nothing issues no link and stores nothing.
	 *
	 * @return void
	 */
	public function testAnEmptySecretIssuesNoLink(): void {
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('');
		$service = new PortalReferenceLinkService($this->fakeReader(), $this->fakeWriter(), $random);

		$this->assertNull($service->issue(caseType: $this->melding(), caseReference: 'ZAAK-1', email: 'ans@example.org', organisation: 'gemeente-x'));
		$this->assertSame([], $this->storedRows('portalReferenceLink'));

	}//end testAnEmptySecretIssuesNoLink()

	/**
	 * A link whose row could not be stored is never handed out.
	 *
	 * @return void
	 */
	public function testALinkThatWasNotStoredIsNotIssued(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('createObject')->willReturn(null);
		$service = new PortalReferenceLinkService($this->fakeReader(), $writer, $this->fakeRandom());

		$this->assertNull($service->issue(caseType: $this->melding(), caseReference: 'ZAAK-1', email: 'ans@example.org', organisation: 'gemeente-x'));

	}//end testALinkThatWasNotStoredIsNotIssued()

	/**
	 * A live row without any identifier, and a row whose `used` write does
	 * not land, both admit nobody: otherwise the same link would work twice.
	 *
	 * @return void
	 */
	public function testALinkThatCannotBeSpentAdmitsNobody(): void {
		$future = (new DateTimeImmutable('+1 hour'))->format(DATE_ATOM);
		$this->rows['no-id'] = ['_schema' => 'portalReferenceLink', 'tokenHash' => hash('sha256', 'no-id-secret'), 'state' => 'sent', 'expiresAt' => $future, 'caseReference' => 'ZAAK-1'];
		$this->rows['ghost'] = ['_schema' => 'portalReferenceLink', 'uuid' => 'gone', 'tokenHash' => hash('sha256', 'ghost-secret'), 'state' => 'sent', 'expiresAt' => $future, 'caseReference' => 'ZAAK-2'];
		$service = $this->service();

		$this->assertNull($service->redeem(token: 'no-id-secret'));
		$this->assertNull($service->redeem(token: 'ghost-secret'));
		$this->assertSame('sent', $this->rows['ghost']['state']);

	}//end testALinkThatCannotBeSpentAdmitsNobody()

	/**
	 * The nominal expiry is the link lifetime from now.
	 *
	 * @return void
	 */
	public function testTheNominalExpiryMatchesAnIssuedLink(): void {
		$service = $this->service();
		$issued  = $service->issue(caseType: $this->melding(), caseReference: 'ZAAK-1', email: 'ans@example.org', organisation: 'gemeente-x');

		$nominal = new DateTimeImmutable($service->nominalExpiry());

		$this->assertGreaterThan(new DateTimeImmutable(), $nominal);
		$this->assertLessThanOrEqual(2, abs($nominal->getTimestamp() - (new DateTimeImmutable($issued['expiresAt']))->getTimestamp()));

	}//end testTheNominalExpiryMatchesAnIssuedLink()

	/**
	 * A case type admitting the reference route.
	 *
	 * @return array<string, mixed>
	 */
	private function melding(): array {
		return ['portalIdentityKind' => ['account', 'reference']];
	}//end melding()

	/**
	 * The service over the fake store.
	 *
	 * @return PortalReferenceLinkService
	 */
	private function service(): PortalReferenceLinkService {
		return new PortalReferenceLinkService($this->fakeReader(), $this->fakeWriter(), $this->fakeRandom());
	}//end service()

}//end class
