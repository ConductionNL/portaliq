<?php

/**
 * EventGuardianControllerTest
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
 *
 * @spec openspec/changes/events-and-signups/design.md#api-design
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\EventGuardianController;
use OCA\Portaliq\Service\EventFeedReader;
use OCA\Portaliq\Service\EventRsvpService;
use OCA\Portaliq\Service\RsvpAnswer;
use OCA\Portaliq\Service\EventSignupService;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/events-and-signups/design.md#api-design
 */
class EventGuardianControllerTest extends TestCase {

	private function controller(
		?array $subject,
		?EventFeedReader $feedReader = null,
		?EventRsvpService $rsvpService = null,
		?EventSignupService $signupService = null,
	): EventGuardianController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');

		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn($subject);

		return new EventGuardianController(
			$request,
			$session,
			$feedReader ?? $this->createMock(EventFeedReader::class),
			$rsvpService ?? $this->createMock(EventRsvpService::class),
			$signupService ?? $this->createMock(EventSignupService::class)
		);
	}//end controller()

	public function testFeedFailsClosedWithoutAResolvedSubject(): void {
		$response = $this->controller(null)->feed();
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
	}//end testFeedFailsClosedWithoutAResolvedSubject()

	public function testRsvpReturns404WhenTheServiceRefuses(): void {
		$rsvpService = $this->createMock(EventRsvpService::class);
		$rsvpService->method('attempt')->willReturn(EventRsvpService::REASON_NOT_FOUND);

		$response = $this->controller(['subjectRef' => 's1'], rsvpService: $rsvpService)->rsvp('e1', 'child-1', 'yes');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testRsvpReturns404WhenTheServiceRefuses()

	public function testRsvpReturns204OnSuccess(): void {
		$rsvpService = $this->createMock(EventRsvpService::class);
		$rsvpService->method('attempt')->willReturn(null);

		$response = $this->controller(['subjectRef' => 's1'], rsvpService: $rsvpService)->rsvp('e1', 'child-1', 'yes');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
	}//end testRsvpReturns204OnSuccess()

	/**
	 * A full, closed or out-of-range answer is a 422 the page says in words.
	 *
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/tasks.md#task-2
	 */
	public function testRsvpMapsFullClosedAndSeatsTo422(): void {
		foreach ([EventRsvpService::REASON_FULL, EventRsvpService::REASON_CLOSED, EventRsvpService::REASON_SEATS] as $reason) {
			$rsvpService = $this->createMock(EventRsvpService::class);
			$rsvpService->expects($this->once())->method('attempt')->with($this->callback(static fn (RsvpAnswer $a): bool => [$a->subjectRef, $a->eventId, $a->childRef, $a->response, $a->seats] === ['s1', 'e1', 'child-1', 'yes', 2]))->willReturn($reason);

			$response = $this->controller(['subjectRef' => 's1'], rsvpService: $rsvpService)->rsvp('e1', 'child-1', 'yes', 2);

			$this->assertSame(Http::STATUS_UNPROCESSABLE_ENTITY, $response->getStatus());
			$this->assertSame(['error' => $reason], $response->getData());
		}
	}//end testRsvpMapsFullClosedAndSeatsTo422()

	public function testSignupMapsRoleFullTo422(): void {
		$signupService = $this->createMock(EventSignupService::class);
		$signupService->method('attemptSignup')->willReturn(EventSignupService::REASON_ROLE_FULL);

		$response = $this->controller(['subjectRef' => 's1'], signupService: $signupService)->signup('e1', 'begeleiding');

		$this->assertSame(Http::STATUS_UNPROCESSABLE_ENTITY, $response->getStatus());
	}//end testSignupMapsRoleFullTo422()

	public function testSignupMapsNotFoundTo404(): void {
		$signupService = $this->createMock(EventSignupService::class);
		$signupService->method('attemptSignup')->willReturn(EventSignupService::REASON_ROLE_NOT_FOUND);

		$response = $this->controller(['subjectRef' => 's1'], signupService: $signupService)->signup('e1', 'unknown');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testSignupMapsNotFoundTo404()

	public function testSignupReturns204OnSuccess(): void {
		$signupService = $this->createMock(EventSignupService::class);
		$signupService->method('attemptSignup')->willReturn(null);

		$response = $this->controller(['subjectRef' => 's1'], signupService: $signupService)->signup('e1', 'begeleiding');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
	}//end testSignupReturns204OnSuccess()
	public function testFeedReturnsTheGuardiansOwnFeed(): void {
		$feedReader = $this->createMock(EventFeedReader::class);
		$feedReader->expects($this->once())->method('feedFor')->with('guardian-1')->willReturn(['events' => [['id' => 'e1']]]);

		$response = $this->controller(['subjectRef' => 'guardian-1'], feedReader: $feedReader)->feed();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['events' => [['id' => 'e1']]], $response->getData());
	}//end testFeedReturnsTheGuardiansOwnFeed()

	public function testRsvpAndSignupFailClosedWithoutAResolvedSubject(): void {
		$rsvpService = $this->createMock(EventRsvpService::class);
		$rsvpService->expects($this->never())->method('attempt');
		$signupService = $this->createMock(EventSignupService::class);
		$signupService->expects($this->never())->method('attemptSignup');
		$controller = $this->controller(null, rsvpService: $rsvpService, signupService: $signupService);

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->rsvp('e1', 'c1', 'yes')->getStatus());
		$this->assertSame(['error' => 'unauthorized'], $controller->signup('e1', 'r1')->getData());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->signup('e1', 'r1')->getStatus());
	}//end testRsvpAndSignupFailClosedWithoutAResolvedSubject()
}//end class
