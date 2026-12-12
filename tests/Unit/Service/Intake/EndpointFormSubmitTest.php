<?php

/**
 * Portaliq Endpoint Form Submit Test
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
use OCA\Portaliq\Kernel\Contracts\PortalRateLimitInterface;
use OCA\Portaliq\Service\Intake\EndpointFormSubmit;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * An anonymous landing-page form forwards its answers to an instance-local
 * endpoint; the endpoint's answer becomes the visitor's answer.
 *
 * @covers \OCA\Portaliq\Service\Intake\EndpointFormSubmit
 * @uses   \OCA\Portaliq\Kernel\LocalEndpoint
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md
 */
class EndpointFormSubmitTest extends TestCase {

	private const ENDPOINT = '/index.php/apps/stackiq/api/intake/register';

	public function testAnInstanceLocalEndpointIsAnEndpointDestination(): void {
		$submit = new EndpointFormSubmit(forwarder: $this->createMock(PortalActionForwarderInterface::class));

		$this->assertTrue($submit->isEndpointDestination(['destination' => ['endpoint' => self::ENDPOINT]]));
		$this->assertFalse($submit->isEndpointDestination(['destination' => ['endpoint' => 'https://evil.example/x']]));
		$this->assertFalse($submit->isEndpointDestination([]));
	}//end testAnInstanceLocalEndpointIsAnEndpointDestination()

	public function testTheBodyPutsFixedValuesOverTheAnswersAndWrapsUnderTheBodyKey(): void {
		$submit = new EndpointFormSubmit(forwarder: $this->createMock(PortalActionForwarderInterface::class));

		$this->assertSame(
			['name' => 'Sanne', 'kind' => 'trial'],
			$submit->body(destination: ['fixed' => ['kind' => 'trial']], answers: ['name' => 'Sanne', 'kind' => 'hack'])
		);
		$this->assertSame(
			['registration' => ['name' => 'Sanne']],
			$submit->body(destination: ['bodyKey' => 'registration'], answers: ['name' => 'Sanne'])
		);
		$this->assertSame(['name' => 'Sanne'], $submit->body(destination: ['bodyKey' => ''], answers: ['name' => 'Sanne']));
	}//end testTheBodyPutsFixedValuesOverTheAnswersAndWrapsUnderTheBodyKey()

	public function testASuccessfulEndpointAnswerIsTheVisitorsObject(): void {
		$forwarder = $this->forwarder(status: 201, body: ['id' => 'reg-1']);
		$forwarder->expects($this->once())->method('forward')->with(
			['endpoint' => self::ENDPOINT, 'method' => 'POST'],
			['subjectRef' => '', 'audience' => 'anonymous', 'organisation' => '', 'trust' => 'low'],
			['reg' => ['name' => 'Sanne', 'kind' => 'trial']]
		);
		$submit = new EndpointFormSubmit(forwarder: $forwarder);

		$response = $submit->submit(
			action: ['destination' => ['endpoint' => self::ENDPOINT, 'bodyKey' => 'reg', 'fixed' => ['kind' => 'trial']]],
			answers: ['name' => 'Sanne']
		);

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['object' => ['id' => 'reg-1']], $response->getData());
	}//end testASuccessfulEndpointAnswerIsTheVisitorsObject()

	public function testARefusalWithFieldErrorsKeepsTheValidOnes(): void {
		$submit = new EndpointFormSubmit(forwarder: $this->forwarder(status: 422, body: ['errors' => ['email' => 'Taken', 0 => 'x', 'name' => '', 'age' => 5]]));

		$response = $submit->submit(action: ['destination' => ['endpoint' => self::ENDPOINT]], answers: []);

		$this->assertSame(422, $response->getStatus());
		$this->assertSame(['error' => 'refused_by_destination', 'errors' => ['email' => 'Taken']], $response->getData());
	}//end testARefusalWithFieldErrorsKeepsTheValidOnes()

	public function testARefusalWithOnlyAMessageShowsItAboveTheForm(): void {
		$submit = new EndpointFormSubmit(forwarder: $this->forwarder(status: 409, body: ['message' => 'Already registered']));

		$response = $submit->submit(action: ['destination' => ['endpoint' => self::ENDPOINT]], answers: []);

		$this->assertSame(422, $response->getStatus());
		$this->assertSame(['error' => 'refused_by_destination', 'errors' => ['_form' => 'Already registered']], $response->getData());
	}//end testARefusalWithOnlyAMessageShowsItAboveTheForm()

	public function testARefusalWithoutMessagesAndAServerErrorSayTryAgainLater(): void {
		foreach ([[400, ['message' => '']], [500, ['message' => 'boom']]] as [$status, $body]) {
			$submit = new EndpointFormSubmit(forwarder: $this->forwarder(status: $status, body: $body));

			$response = $submit->submit(action: ['destination' => ['endpoint' => self::ENDPOINT]], answers: []);

			$this->assertSame(503, $response->getStatus(), 'status ' . $status);
			$this->assertSame(['error' => 'try_again_later'], $response->getData());
		}
	}//end testARefusalWithoutMessagesAndAServerErrorSayTryAgainLater()

	public function testAForwardThatDoesNotArriveSaysTryAgainLater(): void {
		$throwing = $this->createMock(PortalActionForwarderInterface::class);
		$throwing->method('forward')->willThrowException(new RuntimeException('no signing key'));
		$silent = $this->createMock(PortalActionForwarderInterface::class);
		$silent->method('forward')->willReturn(null);

		foreach ([$throwing, $silent] as $forwarder) {
			$response = (new EndpointFormSubmit(forwarder: $forwarder))->submit(action: ['destination' => ['endpoint' => self::ENDPOINT]], answers: []);

			$this->assertSame(503, $response->getStatus());
			$this->assertSame(['error' => 'try_again_later'], $response->getData());
		}
	}//end testAForwardThatDoesNotArriveSaysTryAgainLater()

	public function testPastTheLimitNothingIsForwarded(): void {
		$limited   = new JSONResponse(['error' => 'rate_limited'], 429);
		$rateLimit = $this->createMock(PortalRateLimitInterface::class);
		$rateLimit->expects($this->once())->method('refusal')->with('form-endpoint', null)->willReturn($limited);
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->expects($this->never())->method('forward');

		$response = (new EndpointFormSubmit(forwarder: $forwarder, rateLimit: $rateLimit))->submit(action: ['destination' => ['endpoint' => self::ENDPOINT]], answers: []);

		$this->assertSame($limited, $response);
	}//end testPastTheLimitNothingIsForwarded()

	public function testWithinTheLimitTheForwardGoesOut(): void {
		$rateLimit = $this->createMock(PortalRateLimitInterface::class);
		$rateLimit->method('refusal')->willReturn(null);

		$response = (new EndpointFormSubmit(forwarder: $this->forwarder(status: 200, body: []), rateLimit: $rateLimit))
			->submit(action: ['destination' => ['endpoint' => self::ENDPOINT]], answers: []);

		$this->assertSame(['object' => []], $response->getData());
	}//end testWithinTheLimitTheForwardGoesOut()

	/**
	 * A forwarder answering the given status and decoded body.
	 *
	 * @param int                  $status The endpoint's status.
	 * @param array<string, mixed> $body   The decoded body.
	 *
	 * @return PortalActionForwarderInterface&\PHPUnit\Framework\MockObject\MockObject
	 */
	private function forwarder(int $status, array $body): PortalActionForwarderInterface {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->method('forward')->willReturn($response);
		$forwarder->method('decodeBody')->willReturn($body);

		return $forwarder;
	}//end forwarder()
}//end class
