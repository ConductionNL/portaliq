<?php

/**
 * BearerSubjectAccess: the signed-in subject and the 401 answer.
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
 * @spec exclude Test of a shared sign-in helper; the @spec of each route covers what it answers.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\BearerSubjectAccess;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * A subject with a reference is returned, none gives null, and a refusal is 401.
 */
class BearerSubjectAccessTest extends TestCase {
	/**
	 * A controller-like object that exposes the trait.
	 *
	 * @param array<string, mixed>|null $resolved What the session resolves.
	 *
	 * @return object
	 */
	private function holder(?array $resolved): object {
		$session = $this->createMock(type: BearerSessionResolverInterface::class);
		$session->method('resolveFromBearer')->willReturn($resolved);
		$request = $this->createMock(type: IRequest::class);

		return new class ($session, $request) {
			use BearerSubjectAccess;

			/**
			 * Constructor.
			 *
			 * @param BearerSessionResolverInterface $session The session resolver.
			 * @param IRequest                       $request The request.
			 */
			public function __construct(private readonly BearerSessionResolverInterface $session, private readonly IRequest $request) {
			}//end __construct()

			/**
			 * The trait's subject, made callable.
			 *
			 * @return array<string, mixed>|null
			 */
			public function who(): ?array {
				return $this->subject();
			}//end who()

			/**
			 * The trait's 401, made callable.
			 *
			 * @return JSONResponse
			 */
			public function refuse(): JSONResponse {
				return $this->unauthenticated();
			}//end refuse()
		};
	}//end holder()

	/**
	 * A session that knows the subject gives it back.
	 *
	 * @return void
	 */
	public function testASignedInSubjectIsReturned(): void {
		$this->assertSame(expected: ['subjectRef' => 's-1'], actual: $this->holder(resolved: ['subjectRef' => 's-1'])->who());
	}//end testASignedInSubjectIsReturned()

	/**
	 * No session, or a subject without a reference, gives null.
	 *
	 * @return void
	 */
	public function testNoSubjectAndNoReferenceGiveNull(): void {
		$this->assertNull(actual: $this->holder(resolved: null)->who());
		$this->assertNull(actual: $this->holder(resolved: ['subjectRef' => ''])->who());
	}//end testNoSubjectAndNoReferenceGiveNull()

	/**
	 * The refusal is 401 with the unauthenticated body.
	 *
	 * @return void
	 */
	public function testTheRefusalIs401(): void {
		$response = $this->holder(resolved: null)->refuse();

		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $response->getStatus());
		$this->assertSame(expected: ['authenticated' => false], actual: $response->getData());
	}//end testTheRefusalIs401()
}//end class
