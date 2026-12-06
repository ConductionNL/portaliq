<?php

/**
 * SignedInPublicationController: a portal bearer, then the trusted read.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\SignedInPublicationController;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Publication\SignedInPublicationRead;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The route a signed-in resident's publication block calls.
 */
class SignedInPublicationControllerTest extends TestCase {

	/**
	 * A controller whose session resolves to `$subject` and whose read answers `$read`.
	 *
	 * @param array<string, mixed>|null $subject The resolved subject, null for no session.
	 * @param array<string, mixed>      $read    The read's answer.
	 *
	 * @return SignedInPublicationController
	 */
	private function controller(?array $subject, array $read): SignedInPublicationController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturnMap([['Authorization', 'Bearer resident-token']]);
		$session = $this->createMock(PortalSessionServiceInterface::class);
		$session->method('resolveFromBearer')->with('Bearer resident-token')->willReturn($subject);
		$reads = $this->createMock(SignedInPublicationRead::class);
		if ($subject === null) {
			$reads->expects($this->never())->method('read');
		}

		$reads->method('read')->willReturn($read);

		return new SignedInPublicationController(request: $request, session: $session, reads: $reads);
	}//end controller()

	public function testWithoutASessionTheAnswerIs401(): void {
		$response = $this->controller(subject: null, read: [])->show(id: 'pub-1');

		$this->assertSame(expected: 401, actual: $response->getStatus());
	}//end testWithoutASessionTheAnswerIs401()

	public function testAReadableSignInPublicationIsServedPrivately(): void {
		$response = $this->controller(
			subject: ['trust' => 'substantial'],
			read: ['status' => 200, 'body' => ['id' => 'pub-1', 'title' => 'Verslag']]
		)->show(id: 'pub-1');

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: ['id' => 'pub-1', 'title' => 'Verslag'], actual: $response->getData());
		$this->assertSame(expected: 'private, no-store', actual: $response->getHeaders()['Cache-Control']);
	}//end testAReadableSignInPublicationIsServedPrivately()

	public function testAnythingElseIs404(): void {
		$response = $this->controller(subject: ['trust' => 'low'], read: ['status' => 404, 'body' => null])->show(id: 'pub-1');

		$this->assertSame(expected: 404, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'not_found'], actual: $response->getData());
	}//end testAnythingElseIs404()
}//end class
