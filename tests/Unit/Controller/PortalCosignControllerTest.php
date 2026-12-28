<?php

/**
 * Portaliq Portal Cosign Controller Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalCosignController;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Intake\PortalCosignFlow;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * cosign-waits-on-the-case: the co-signer needs their own DigiD session at
 * level substantial, co-signs only after confirming, every answer goes to the
 * case the link names, and every refusal of the case app has its own status.
 * A link without a case (the removed portal hold, T05) is unknown.
 *
 * @covers \OCA\Portaliq\Controller\PortalCosignController
 * @uses   \OCA\Portaliq\Kernel\Support\SessionTrust
 *
 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
 */
class PortalCosignControllerTest extends TestCase {

	private const SITE = ['slug' => 'gemeente-x', 'title' => 'Gemeente X'];

	private const HENK = ['subjectRef' => 'bsn-henk', 'trust' => 'substantial'];

	/**
	 * The co-sign flow.
	 *
	 * @var PortalCosignFlow&MockObject
	 */
	private PortalCosignFlow $flow;

	protected function setUp(): void {
		$this->flow = $this->createMock(PortalCosignFlow::class);
	}//end setUp()

	public function testAnUnknownPortalIsNotFound(): void {
		$this->flow->expects($this->never())->method('onCase');

		$response = $this->controller(site: null, subject: self::HENK)->open(code: '7RQ-K2M', case: 'case-1', kind: 'cosign');

		$this->assertSame([Http::STATUS_NOT_FOUND, ['error' => 'portal_not_found']], [$response->getStatus(), $response->getData()]);
	}//end testAnUnknownPortalIsNotFound()

	public function testWithoutADigidSessionAtSubstantialTheCoSignerMustSignIn(): void {
		$this->flow->expects($this->never())->method('onCase');
		$expected = [Http::STATUS_UNAUTHORIZED, ['error' => 'sign_in_required', 'minTrust' => 'substantial']];

		$none = $this->controller(site: self::SITE, subject: null)->open(code: '7RQ-K2M', case: 'case-1', kind: 'cosign');
		$low  = $this->controller(site: self::SITE, subject: ['subjectRef' => 'bsn-henk', 'trust' => 'low'])->open(code: '7RQ-K2M', case: 'case-1', kind: 'cosign');

		$this->assertSame($expected, [$none->getStatus(), $none->getData()]);
		$this->assertSame($expected, [$low->getStatus(), $low->getData()]);
	}//end testWithoutADigidSessionAtSubstantialTheCoSignerMustSignIn()

	/**
	 * T05: the portal holds no request any more, so a link that names no case
	 * opens, signs and refuses nothing.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/tasks.md#t05
	 */
	public function testALinkWithoutACaseIsUnknown(): void {
		$this->flow->expects($this->never())->method('onCase');
		$controller = $this->controller(site: self::SITE, subject: self::HENK, confirmed: true);

		$answers = [
			$controller->open(code: '7RQ-K2M'),
			$controller->sign(code: '7RQ-K2M'),
			$controller->refuse(code: '7RQ-K2M'),
		];

		foreach ($answers as $response) {
			$this->assertSame([Http::STATUS_NOT_FOUND, ['error' => 'unknown']], [$response->getStatus(), $response->getData()]);
		}
	}//end testALinkWithoutACaseIsUnknown()

	/**
	 * The case app's reasons and the status each gets.
	 *
	 * @return array<string, array{0: string, 1: int, 2: string}>
	 */
	public static function refusals(): array {
		return [
			'own request' => ['same-subject', Http::STATUS_FORBIDDEN, 'same_subject'],
			'past the deadline' => ['expired', Http::STATUS_GONE, 'expired'],
			'wrong code' => ['unknown', Http::STATUS_NOT_FOUND, 'unknown'],
			'no subject' => ['no-subject', Http::STATUS_UNAUTHORIZED, 'no_subject'],
			'case app down' => ['unavailable', Http::STATUS_SERVICE_UNAVAILABLE, 'unavailable'],
		];
	}//end refusals()

	/**
	 * Each refusal keeps its reason and gets its own status.
	 *
	 * @param string $reason The case app's reason.
	 * @param int    $status The status.
	 * @param string $error  The error answered.
	 *
	 * @return void
	 */
	#[DataProvider('refusals')]
	public function testEachRefusalHasItsStatus(string $reason, int $status, string $error): void {
		$this->flow->method('onCase')->willReturn(['ok' => false, 'reason' => $reason, 'submission' => [], 'reference' => '']);

		$response = $this->controller(site: self::SITE, subject: self::HENK)->open(code: '7RQ-K2M', case: 'case-1', kind: 'cosign');

		$this->assertSame([$status, ['error' => $error]], [$response->getStatus(), $response->getData()]);
	}//end testEachRefusalHasItsStatus()

	public function testCoSigningNeedsTheConfirmation(): void {
		$this->flow->expects($this->never())->method('onCase');

		$response = $this->controller(site: self::SITE, subject: self::HENK)->sign(code: '7RQ-K2M', case: 'case-1', kind: 'cosign');

		$this->assertSame([Http::STATUS_BAD_REQUEST, ['error' => 'not_confirmed']], [$response->getStatus(), $response->getData()]);
	}//end testCoSigningNeedsTheConfirmation()

	/**
	 * The controller over the given portal and session.
	 *
	 * @param array<string, mixed>|null $site    The portal the resolver finds.
	 * @param array<string, mixed>|null $subject The session's subject.
	 *
	 * @return PortalCosignController
	 */
	private function controller(?array $site, ?array $subject, bool $confirmed = false): PortalCosignController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$request->method('getParam')->willReturn($confirmed);
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->method('resolve')->willReturn($site);
		$session = $this->createMock(PortalSessionServiceInterface::class);
		$session->method('resolveFromBearer')->with('Bearer token')->willReturn($subject);

		return new PortalCosignController(request: $request, portals: $portals, session: $session, flow: $this->flow);
	}//end controller()

	/**
	 * cosign-waits-on-the-case: a link that names a case opens, signs and
	 * refuses there, with the signed-in subject and the code.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function testALinkThatNamesACaseIsAnsweredOnTheCase(): void {
		$claim = ['case' => 'case-1', 'kind' => 'cosign', 'code' => '7RQ-K3M'];
		$this->flow->expects($this->exactly(3))->method('onCase')->willReturnCallback(
			static function (array $subject, array $claim, string $answer): array {
				if ($subject['subjectRef'] !== 'bsn-henk' || $claim !== ['case' => 'case-1', 'kind' => 'cosign', 'code' => '7RQ-K3M']) {
					return ['ok' => false, 'reason' => 'unknown', 'reference' => '', 'submission' => []];
				}

				if ($answer === '') {
					return ['ok' => true, 'reason' => '', 'submission' => ['reference' => 'ZAAK-1', 'answers' => ['Request' => 'Woo-verzoek']]];
				}

				return ['ok' => true, 'reason' => '', 'reference' => ''];
			}
		);
		$controller = $this->controller(site: self::SITE, subject: self::HENK, confirmed: true);

		$opened  = $controller->open(code: $claim['code'], case: 'case-1', kind: 'cosign');
		$signed  = $controller->sign(code: $claim['code'], case: 'case-1', kind: 'cosign');
		$refused = $controller->refuse(code: $claim['code'], case: 'case-1', kind: 'cosign');

		$this->assertSame(['submission' => ['reference' => 'ZAAK-1', 'answers' => ['Request' => 'Woo-verzoek']]], $opened->getData());
		$this->assertSame(['state' => 'signed', 'reference' => ''], $signed->getData());
		$this->assertSame(['state' => 'refused', 'reference' => ''], $refused->getData());
	}//end testALinkThatNamesACaseIsAnsweredOnTheCase()

	/**
	 * On a case too: the DigiD session comes first, confirming comes first, and the case app's reasons keep their status.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function testOnTheCaseTheSameChecksAndReasonsHold(): void {
		$this->flow->method('onCase')->willReturn(['ok' => false, 'reason' => 'same-subject', 'reference' => '', 'submission' => []]);

		$signIn  = $this->controller(site: self::SITE, subject: null)->open(code: '7RQ-K3M', case: 'case-1', kind: 'cosign');
		$confirm = $this->controller(site: self::SITE, subject: self::HENK)->sign(code: '7RQ-K3M', case: 'case-1', kind: 'cosign');
		$own     = $this->controller(site: self::SITE, subject: self::HENK, confirmed: true)->sign(code: '7RQ-K3M', case: 'case-1', kind: 'cosign');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $signIn->getStatus());
		$this->assertSame(Http::STATUS_BAD_REQUEST, $confirm->getStatus());
		$this->assertSame([Http::STATUS_FORBIDDEN, ['error' => 'same_subject']], [$own->getStatus(), $own->getData()]);
	}//end testOnTheCaseTheSameChecksAndReasonsHold()


	/**
	 * A named portal is the one resolved.
	 */
	public function testANamedPortalIsResolved(): void {
		$request = $this->createMock(IRequest::class);
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->expects($this->once())->method('resolve')->with($request, 'venray')->willReturn(null);
		$session = $this->createMock(PortalSessionServiceInterface::class);
		$controller = new PortalCosignController(request: $request, portals: $portals, session: $session, flow: $this->flow);

		$response = $controller->open(code: '7RQ-K2M', portal: 'venray', case: 'case-1', kind: 'cosign');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testANamedPortalIsResolved()
}//end class
