<?php

/**
 * Portaliq Portal Cosign Flow Test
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

use OCA\Portaliq\Service\Intake\PortalCosignFlow;
use OCA\Portaliq\Service\PortalDeepLinkBuilder;
use PHPUnit\Framework\TestCase;

/**
 * cosign-waits-on-the-case: the invitation's link, the co-signer the form
 * names, and the read and answer forwarded to the case app. The portal hold
 * was removed (T05).
 *
 * @covers \OCA\Portaliq\Service\Intake\PortalCosignFlow
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
class PortalCosignFlowTest extends TestCase {

	private const FIELDS = [
		['name' => 'email', 'type' => 'email'],
		['name' => 'partner', 'type' => 'email', 'cosigner' => true],
		['name' => 'partnerName', 'type' => 'string', 'cosignerName' => true],
	];

	private const ANSWERS = ['email' => 'sanne@example.nl', 'partner' => ' henk@example.nl ', 'partnerName' => ' Henk de Vries '];

	private PortalCosignFlow $flow;

	protected function setUp(): void {
		$this->flow = new PortalCosignFlow(deepLinks: $this->deepLinks());
	}//end setUp()

	/**
	 * A link builder that answers the portal's site address, or the given base.
	 *
	 * @param string|null $siteBase The site address to answer, null for one per portal.
	 *
	 * @return PortalDeepLinkBuilder
	 */
	private function deepLinks(?string $siteBase=null): PortalDeepLinkBuilder {
		$deepLinks = $this->createMock(originalClassName: PortalDeepLinkBuilder::class);
		$deepLinks->method('forSite')->willReturnCallback(
			static function (string $portalSlug, string $organisation='') use ($siteBase): string {
				if ($siteBase !== null) {
					return $siteBase;
				}

				$base = 'https://portal.example/apps/portaliq/site?portal=' . $portalSlug;
				if ($organisation !== '') {
					$base .= '&org=' . $organisation;
				}

				return $base;
			}
		);

		return $deepLinks;
	}//end deepLinks()

	/**
	 * The invitation's link opens the co-sign page with the code only in the fragment.
	 *
	 * @return void
	 */
	public function testTheCodeRidesOnlyInTheFragmentSoNoServerOrLogSeesIt(): void {
		$link = $this->flow->cosignLink(site: ['slug' => 'gemeente'], code: '7RQ-K2M');

		$this->assertSame(
			expected: 'https://portal.example/apps/portaliq/site?portal=gemeente&route=%2Fmede-ondertekenen#cosign=7RQ-K2M',
			actual: $link
		);
		$this->assertStringNotContainsString(needle: '7RQ', haystack: (string)strstr($link, '#', true));

		$bare = new PortalCosignFlow(deepLinks: $this->deepLinks(siteBase: 'https://gemeente.example'));
		$this->assertSame(
			expected: 'https://gemeente.example?route=%2Fmede-ondertekenen#cosign=7RQ-K2M',
			actual: $bare->cosignLink(site: ['slug' => 'gemeente'], code: '7RQ-K2M')
		);
	}//end testTheCodeRidesOnlyInTheFragmentSoNoServerOrLogSeesIt()

	public function testRequiredReadsTheBinding(): void {
		$this->assertTrue($this->flow->required(binding: ['cosign' => ['required' => true]]));
		$this->assertFalse($this->flow->required(binding: ['cosign' => ['required' => 'yes']]));
		$this->assertFalse($this->flow->required(binding: []));
	}//end testRequiredReadsTheBinding()

	public function testTheInviteeIsTheCoSignersOwnField(): void {
		$this->assertSame(
			['email' => 'henk@example.nl', 'field' => 'partner', 'name' => 'Henk de Vries'],
			PortalCosignFlow::invitee(fields: self::FIELDS, answers: self::ANSWERS)
		);

		$reversed = [self::FIELDS[1], 'not a field', self::FIELDS[0]];
		$this->assertSame('henk@example.nl', PortalCosignFlow::invitee(fields: $reversed, answers: self::ANSWERS)['email']);
		$this->assertSame(['email' => '', 'field' => 'cosigner', 'name' => ''], PortalCosignFlow::invitee(fields: [], answers: self::ANSWERS));
	}//end testTheInviteeIsTheCoSignersOwnField()

	/**
	 * An answer that is not text reads as no answer: no address, no name.
	 *
	 * @return void
	 */
	public function testAnAnswerThatIsNotTextIsNoAnswer(): void {
		$fields = [
			['name' => 'partner', 'type' => 'email', 'cosigner' => true],
			['name' => 'partnerName', 'cosignerName' => true],
		];

		$this->assertSame(
			['email' => '', 'field' => 'partner', 'name' => ''],
			PortalCosignFlow::invitee(fields: $fields, answers: ['partner' => ['henk@example.nl'], 'partnerName' => 42])
		);
	}//end testAnAnswerThatIsNotTextIsNoAnswer()

	/**
	 * cosign-waits-on-the-case: the link names the case and kind beside the
	 * code; without the case app's gateway a request on a case is unavailable.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function testARequestOnACaseIsLinkedAndAnsweredThroughTheGateway(): void {
		$link = $this->flow->cosignLink(site: ['slug' => 'gemeente-x'], code: '7RQ-K3M', caseId: 'case-1', kind: 'cosign');
		$this->assertStringEndsWith('#cosign=7RQ-K3M&case=case-1&kind=cosign', $link);

		$claim = ['case' => 'case-1', 'kind' => 'cosign', 'code' => '7RQ-K3M'];
		$this->assertSame(['ok' => false, 'reason' => 'unavailable', 'submission' => [], 'reference' => ''], $this->flow->onCase(subject: [], claim: $claim, answer: ''));

		$gateway = $this->createMock(\OCA\Portaliq\Service\Intake\CaseObligationGateway::class);
		$gateway->expects($this->once())->method('review')->with(['subjectRef' => 'h'], $claim)->willReturn(['ok' => true, 'reason' => '', 'submission' => []]);
		$gateway->expects($this->once())->method('answer')->with(['subjectRef' => 'h'], $claim, 'refuse')->willReturn(['ok' => true, 'reason' => '', 'reference' => '']);
		$flow = new PortalCosignFlow(deepLinks: $this->deepLinks(), cases: $gateway);

		$this->assertTrue($flow->onCase(subject: ['subjectRef' => 'h'], claim: $claim, answer: '')['ok']);
		$this->assertTrue($flow->onCase(subject: ['subjectRef' => 'h'], claim: $claim, answer: 'refuse')['ok']);
	}//end testARequestOnACaseIsLinkedAndAnsweredThroughTheGateway()
}//end class
