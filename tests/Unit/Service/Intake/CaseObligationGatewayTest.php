<?php

/**
 * Portaliq Case Obligation Gateway Test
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

use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Service\Intake\CaseObligationGateway;
use OCP\Http\Client\IResponse;
use OCP\IAppConfig;
use OCP\IL10N;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * cosign-waits-on-the-case: the co-sign page reads and answers the case's
 * obligation in the case app with the co-signer's assertion and the code; the
 * case app's refusals read as the portal's own reasons, and a wrong code
 * learns nothing more than an unknown case.
 *
 * @covers \OCA\Portaliq\Service\Intake\CaseObligationGateway
 *
 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
 */
class CaseObligationGatewayTest extends TestCase {

	private const HENK = ['subjectRef' => 'subject-henk', 'trust' => 'substantial', 'audience' => 'client'];

	private const CLAIM = ['case' => 'case-1', 'kind' => 'cosign', 'code' => '7RQ-K3M', 'extra' => 'dropped'];

	/**
	 * The forwarder.
	 *
	 * @var PortalActionForwarderInterface&MockObject
	 */
	private PortalActionForwarderInterface $forwarder;

	/**
	 * Each call the forwarder got.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $calls = [];

	public function testTheReviewShowsTheCasesRequestAndTheDueDay(): void {
		$gateway = $this->gateway(
			answers: [[200, [
				'case' => 'case-1',
				'title' => 'the second signature',
				'dueAt' => '2026-10-22',
				'request' => ['reference' => 'ZAAK-2026-0042', 'title' => 'Woo-verzoek', 'description' => '', 'receivedAt' => '2026-10-08'],
			],
			],
			]
		);

		$read = $gateway->review(subject: self::HENK, claim: self::CLAIM);

		$this->assertSame(
			[
				'ok' => true,
				'reason' => '',
				'submission' => [
					'reference' => 'ZAAK-2026-0042',
					'route' => '',
					'answers' => ['Request' => 'Woo-verzoek', 'What is asked of you' => 'the second signature'],
					'submittedAt' => '2026-10-08',
					'deadline' => '2026-10-22',
				],
			],
			$read
		);
		$this->assertSame('/index.php/apps/dossiq/api/portal/obligations/open', $this->calls[0]['action']['endpoint']);
		$this->assertSame('POST', $this->calls[0]['action']['method']);
		$this->assertSame(self::HENK, $this->calls[0]['subject']);
		$this->assertSame(['case' => 'case-1', 'kind' => 'cosign', 'code' => '7RQ-K3M'], $this->calls[0]['body']);
	}//end testTheReviewShowsTheCasesRequestAndTheDueDay()

	public function testSigningSendsTheAnswerToTheConfiguredAddress(): void {
		$gateway = $this->gateway(answers: [[200, ['state' => 'signed']]], endpoint: '/index.php/apps/zaken/api/portal/obligations/');

		$this->assertSame(['ok' => true, 'reason' => '', 'reference' => ''], $gateway->answer(subject: self::HENK, claim: self::CLAIM, answer: 'sign'));
		$this->assertSame('/index.php/apps/zaken/api/portal/obligations/settle', $this->calls[0]['action']['endpoint']);
		$this->assertSame(['case' => 'case-1', 'kind' => 'cosign', 'code' => '7RQ-K3M', 'answer' => 'sign'], $this->calls[0]['body']);
	}//end testSigningSendsTheAnswerToTheConfiguredAddress()

	/**
	 * The case app's answers and the portal's reasons for them.
	 *
	 * @return array<string, array{0: int|null, 1: array<string, mixed>, 2: string}>
	 */
	public static function refusals(): array {
		return [
			'the applicant' => [403, ['error' => 'same_subject'], 'same-subject'],
			'a wrong code or another holder' => [403, ['error' => 'not_holder'], 'unknown'],
			'no such case' => [404, ['error' => 'not_found'], 'unknown'],
			'the due date passed' => [409, ['error' => 'not_awaiting', 'state' => 'expired'], 'expired'],
			'already answered' => [409, ['error' => 'not_awaiting', 'state' => 'signed'], 'unknown'],
			'no valid assertion' => [401, ['error' => 'unauthorized'], 'unavailable'],
			'the case app is down' => [503, ['error' => 'try_again_later'], 'unavailable'],
			'no answer at all' => [null, [], 'unavailable'],
		];
	}//end refusals()

	/**
	 * @param int|null             $status   The case app's status, null for no answer.
	 * @param array<string, mixed> $body     Its body.
	 * @param string               $expected The portal's reason.
	 */
	#[DataProvider('refusals')]
	public function testEachRefusalReadsAsThePortalsReason(?int $status, array $body, string $expected): void {
		$answer = null;
		if ($status !== null) {
			$answer = [$status, $body];
		}

		$gateway = $this->gateway(answers: [$answer, $answer]);

		$this->assertSame(['ok' => false, 'reason' => $expected, 'submission' => []], $gateway->review(subject: self::HENK, claim: self::CLAIM));
		$this->assertSame(['ok' => false, 'reason' => $expected, 'reference' => ''], $gateway->answer(subject: self::HENK, claim: self::CLAIM, answer: 'refuse'));
	}//end testEachRefusalReadsAsThePortalsReason()

	/**
	 * The gateway over a forwarder that answers in turn.
	 *
	 * @param array<int, array{0: int, 1: array<string, mixed>}|null> $answers  The answers, null for a transport failure.
	 * @param string                                                  $endpoint The configured address, '' for none.
	 *
	 * @return CaseObligationGateway
	 */
	private function gateway(array $answers, string $endpoint = ''): CaseObligationGateway {
		$this->forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$this->forwarder->method('forward')->willReturnCallback(
			function (array $action, array $subject, ?array $whitelisted = null) use (&$answers): ?IResponse {
				$this->calls[] = ['action' => $action, 'subject' => $subject, 'body' => $whitelisted];
				$next          = array_shift($answers);
				if ($next === null) {
					return null;
				}

				$response = $this->createMock(IResponse::class);
				$response->method('getStatusCode')->willReturn($next[0]);
				$response->method('getBody')->willReturn((string)json_encode($next[1]));
				return $response;
			}
		);
		$this->forwarder->method('decodeBody')->willReturnCallback(
			static fn (IResponse $response): array => (array)json_decode((string)$response->getBody(), true)
		);
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturn($endpoint);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);

		return new CaseObligationGateway(forwarder: $this->forwarder, appConfig: $config, l10n: $l10n);
	}//end gateway()
}//end class
