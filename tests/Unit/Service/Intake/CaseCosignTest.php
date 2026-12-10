<?php

/**
 * Portaliq Case Cosign Test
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

use DateTimeImmutable;
use OCA\Portaliq\Service\Intake\CaseCosign;
use OCA\Portaliq\Service\Intake\DestinationMapping;
use OCA\Portaliq\Service\Intake\FormCosignMailer;
use OCA\Portaliq\Service\Intake\PortalCosignFlow;
use OCA\Portaliq\Service\PortalDeepLinkBuilder;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCP\IL10N;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * cosign-waits-on-the-case: at submit the co-signer goes onto the case as an
 * intake obligation with the digest of the mailed code; the invitation names
 * the case and the kind; a destination without `intakeObligations` keeps the
 * portal hold.
 *
 * @covers \OCA\Portaliq\Service\Intake\CaseCosign
 * @uses   \OCA\Portaliq\Service\Intake\PortalCosignFlow
 * @uses   \OCA\Portaliq\Service\Intake\DestinationRules
 *
 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
 * @uses \OCA\Portaliq\Service\Intake\DestinationMapping
 * @uses \OCA\Portaliq\Service\Intake\VisibleWhenComparison
 * @uses \OCA\Portaliq\Service\Intake\VisibleWhenLocal
 */
class CaseCosignTest extends TestCase {

	private const BINDING = [
		'route' => 'woo',
		'destination' => ['register' => 'dossiq', 'schema' => 'case'],
		'cosign' => ['required' => true, 'deadlineDays' => 14],
	];

	private const RENDER = [
		'formName' => 'Woo-verzoek',
		'fields' => [
			['name' => 'email', 'type' => 'email'],
			['name' => 'partner', 'type' => 'email', 'cosigner' => true],
			['name' => 'partnerName', 'type' => 'string', 'cosignerName' => true],
		],
	];

	private const ANSWERS = ['email' => 'sanne@example.nl', 'partner' => 'henk@example.nl', 'partnerName' => 'Henk de Vries'];

	/**
	 * The schema the reader answers.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $schema = ['properties' => ['title' => ['type' => 'string'], 'intakeObligations' => ['type' => 'array']]];

	/**
	 * The mailer.
	 *
	 * @var FormCosignMailer&MockObject
	 */
	private FormCosignMailer $mailer;

	public function testTheCoSignerGoesOntoTheCaseWithTheDigestOfTheMailedCode(): void {
		$prepared = $this->service()->prepare(binding: self::BINDING, render: self::RENDER, answers: self::ANSWERS, now: new DateTimeImmutable('2026-10-08T10:00:00+02:00'));

		$this->assertSame('7RQ-K3M', $prepared['code']);
		$this->assertSame(
			[
				'kind' => 'cosign',
				'holderName' => 'Henk de Vries',
				'holderEmail' => 'henk@example.nl',
				'dueAt' => '2026-10-22',
				'state' => 'awaiting',
				'claimDigest' => hash('sha256', '7RQK3M'),
			],
			$prepared['entry']
		);
		$this->assertSame(['intakeObligations' => [$prepared['entry']]], $prepared['server']);
		$this->assertSame(hash('sha256', '7RQK3M'), $prepared['entry']['claimDigest'], 'the same digest the case app computes');
	}//end testTheCoSignerGoesOntoTheCaseWithTheDigestOfTheMailedCode()

	public function testTheBindingNamesTheKindAndWhatIsAwaited(): void {
		$binding = self::BINDING;
		$binding['cosign'] += ['kind' => 'tweede-handtekening', 'title' => 'De handtekening van uw partner'];

		$entry = $this->service()->prepare(binding: $binding, render: self::RENDER, answers: self::ANSWERS, now: new DateTimeImmutable('2026-10-08'))['entry'];

		$this->assertSame(['tweede-handtekening', 'De handtekening van uw partner'], [$entry['kind'], $entry['title']]);
	}//end testTheBindingNamesTheKindAndWhatIsAwaited()

	public function testNothingWaitsOnTheCaseWithoutACoSignerOrWithoutTheField(): void {
		$service = $this->service();
		$binding = self::BINDING;
		unset($binding['cosign']);
		$this->assertNull($service->prepare(binding: $binding, render: self::RENDER, answers: self::ANSWERS, now: new DateTimeImmutable()));

		$this->schema = ['properties' => ['title' => ['type' => 'string']]];
		$this->assertNull($this->service()->prepare(binding: self::BINDING, render: self::RENDER, answers: self::ANSWERS, now: new DateTimeImmutable()));
	}//end testNothingWaitsOnTheCaseWithoutACoSignerOrWithoutTheField()

	public function testABindingWithoutADestinationAcceptsNoCoSigner(): void {
		$binding = self::BINDING;
		unset($binding['destination']);

		$this->assertFalse($this->service()->accepts(binding: $binding, answers: self::ANSWERS));
		$this->assertNull($this->service()->prepare(binding: $binding, render: self::RENDER, answers: self::ANSWERS, now: new DateTimeImmutable()));
	}//end testABindingWithoutADestinationAcceptsNoCoSigner()

	public function testWithoutADeadlineTheDefaultDaysApply(): void {
		$binding = self::BINDING;
		unset($binding['cosign']['deadlineDays']);

		$entry = $this->service()->prepare(binding: $binding, render: self::RENDER, answers: self::ANSWERS, now: new DateTimeImmutable('2026-10-08T10:00:00+02:00'))['entry'];

		$this->assertSame((new DateTimeImmutable('2026-10-08'))->modify('+' . CaseCosign::DEFAULT_DEADLINE_DAYS . ' days')->format('Y-m-d'), $entry['dueAt']);
	}//end testWithoutADeadlineTheDefaultDaysApply()

	public function testAFormWithoutTheCoSignersAddressNamesTheField(): void {
		$answers = ['partner' => 'not-an-address'] + self::ANSWERS;

		$prepared = $this->service()->prepare(binding: self::BINDING, render: self::RENDER, answers: $answers, now: new DateTimeImmutable());

		$this->assertSame(['errors' => ['partner' => 'Fill in the e-mail address of the person who co-signs.']], $prepared);
	}//end testAFormWithoutTheCoSignersAddressNamesTheField()

	public function testTheInvitationLinksToTheCaseAndTheSubmitterSeesTheWaitingLine(): void {
		$service  = $this->service();
		$prepared = $service->prepare(binding: self::BINDING, render: self::RENDER, answers: self::ANSWERS, now: new DateTimeImmutable('2026-10-08'));
		$this->mailer->expects($this->once())->method('invite')->with(
			['email' => 'henk@example.nl', 'name' => 'Henk de Vries'],
			[
				'code' => '7RQ-K3M',
				'deadline' => '2026-10-22',
				'formName' => 'Woo-verzoek',
				'link' => 'https://portal.example/site?route=%2Fmede-ondertekenen#cosign=7RQ-K3M&case=case-1&kind=cosign',
			],
			['slug' => 'gemeente-x']
		)->willReturn(true);

		[$answers, $waiting] = $service->invited(
			site: ['slug' => 'gemeente-x'],
			render: self::RENDER,
			prepared: $prepared,
			submitted: ['ok' => true, 'answer' => ['id' => 'case-1', 'reference' => 'ZAAK-1']],
			answers: self::ANSWERS
		);

		$this->assertSame(['email' => 'sanne@example.nl', 'partnerName' => 'Henk de Vries'], $answers, 'the confirmation leaves out the co-signer\'s address');
		$this->assertSame(['state' => 'awaiting-cosign', 'cosign' => ['state' => 'awaiting', 'name' => 'Henk de Vries', 'deadline' => '2026-10-22']], $waiting);
		$this->assertSame([self::ANSWERS, []], $service->invited(site: [], render: [], prepared: null, submitted: [], answers: self::ANSWERS));
	}//end testTheInvitationLinksToTheCaseAndTheSubmitterSeesTheWaitingLine()

	/**
	 * The service over the schema this test sets.
	 *
	 * @return CaseCosign
	 */
	private function service(): CaseCosign {
		$schemas = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturnCallback(fn (string $slug): ?array => ($slug === 'case' ? $this->schema : null));
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('7RQK3M');
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);
		$deepLinks = $this->createMock(PortalDeepLinkBuilder::class);
		$deepLinks->method('forSite')->willReturn('https://portal.example/site');
		$this->mailer = $this->createMock(FormCosignMailer::class);
		$flow         = new PortalCosignFlow(deepLinks: $deepLinks);

		return new CaseCosign(
			mapping: new DestinationMapping(),
			schemas: $schemas,
			flow: $flow,
			mailer: $this->mailer,
			random: $random,
			l10n: $l10n
		);
	}//end service()
}//end class
