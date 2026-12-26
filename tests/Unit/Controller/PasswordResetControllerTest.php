<?php

/**
 * Tests for the portal's own password reset request.
 *
 * @category Tests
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
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\BackgroundJob\PasswordResetRequestJob;
use OCA\Portaliq\Controller\PasswordResetController;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
use OCP\AppFramework\Http;
use OCP\BackgroundJob\IJobList;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The reset answers the same for every well-formed address and queues one job.
 *
 * @spec openspec/changes/client-password-reset-in-the-portal/specs/portal-ways-in/spec.md#requirement-a-client-resets-the-password-from-the-portals-own-sign-in-page
 */
class PasswordResetControllerTest extends TestCase {

	/**
	 * The jobs queued, as [class, argument].
	 *
	 * @var array<int, array{0: string, 1: mixed}>
	 */
	private array $queued = [];

	/**
	 * The controller over a resolved portal.
	 *
	 * @param array<string, mixed>|null $portal The portal the request resolves to.
	 *
	 * @return PasswordResetController
	 */
	private function controller(?array $portal): PasswordResetController {
		$this->queued = [];
		$portals      = $this->createMock(PortalResolverInterface::class);
		$portals->method('resolve')->willReturn($portal);
		$requested = $this->createMock(RequestedPortalInterface::class);
		$requested->method('slug')->willReturn('mijn-conduction');
		$jobs = $this->createMock(IJobList::class);
		$jobs->method('add')->willReturnCallback(function ($job, $argument): void {
			$this->queued[] = [$job, $argument];
		});

		return new PasswordResetController(request: $this->createMock(IRequest::class), portals: $portals, requestedPortal: $requested, jobs: $jobs);
	}//end controller()

	/**
	 * A well-formed address is queued, normalised, with the portal's slug.
	 *
	 * @return void
	 */
	public function testAnAddressIsQueuedAndAnsweredTheSame(): void {
		$answer = $this->controller(portal: ['slug' => 'mijn-conduction', 'authentication' => ['modes' => ['public', 'nextcloud']]])->request(email: ' Fenna@Example.org ');

		$this->assertSame(Http::STATUS_OK, $answer->getStatus());
		$this->assertSame(['sent' => true], $answer->getData());
		$this->assertSame([[PasswordResetRequestJob::class, ['portal' => 'mijn-conduction', 'address' => 'fenna@example.org']]], $this->queued);
	}//end testAnAddressIsQueuedAndAnsweredTheSame()

	/**
	 * A malformed address is refused and nothing is queued.
	 *
	 * @return void
	 */
	public function testAMalformedAddressIsRefused(): void {
		$answer = $this->controller(portal: ['slug' => 'mijn-conduction', 'authentication' => ['modes' => ['nextcloud']]])->request(email: 'not-an-address');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $answer->getStatus());
		$this->assertSame([], $this->queued);
	}//end testAMalformedAddressIsRefused()

	/**
	 * A portal without the account way in, or no portal, answers 404.
	 *
	 * @return void
	 */
	public function testAPortalWithoutAccountsAnswersNotFound(): void {
		$answer = $this->controller(portal: ['slug' => 'open', 'authentication' => ['modes' => ['public']]])->request(email: 'fenna@example.org');
		$this->assertSame(Http::STATUS_NOT_FOUND, $answer->getStatus());
		$this->assertSame(['error' => 'mode_not_offered'], $answer->getData());
		$this->assertSame([], $this->queued);

		$answer = $this->controller(portal: null)->request(email: 'fenna@example.org');
		$this->assertSame(Http::STATUS_NOT_FOUND, $answer->getStatus());
		$this->assertSame([], $this->queued);
	}//end testAPortalWithoutAccountsAnswersNotFound()
}//end class
