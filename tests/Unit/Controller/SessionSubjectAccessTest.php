<?php

/**
 * SessionSubjectAccess: the subject behind the bearer and the 401 answer.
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

use OCA\Portaliq\Controller\SessionSubjectAccess;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The bearer header goes to the session, and a missing subject answers 401.
 */
class SessionSubjectAccessTest extends TestCase {
	/**
	 * A controller-like object that exposes the trait.
	 *
	 * @param BearerSessionResolverInterface $session The session resolver.
	 * @param IRequest                       $request The request.
	 *
	 * @return object
	 */
	private static function guardian(BearerSessionResolverInterface $session, IRequest $request): object {
		return new class ($session, $request) {
			use SessionSubjectAccess;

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
				return $this->unauthorized();
			}//end refuse()

			/**
			 * The trait's signed-out answer, made callable.
			 *
			 * @return JSONResponse
			 */
			public function signedOut(): JSONResponse {
				return $this->notAuthenticated();
			}//end signedOut()
		};
	}//end guardian()

	/**
	 * The Authorization header is what the session resolves, and its answer is the subject.
	 *
	 * @return void
	 */
	public function testTheBearerHeaderResolvesTheSubject(): void {
		$request = $this->createMock(type: IRequest::class);
		$request->expects($this->once())->method('getHeader')->with('Authorization')->willReturn('Bearer abc');
		$session = $this->createMock(type: BearerSessionResolverInterface::class);
		$session->expects($this->once())->method('resolveFromBearer')->with('Bearer abc')->willReturn(['subjectRef' => 's-1']);

		$this->assertSame(expected: ['subjectRef' => 's-1'], actual: self::guardian(session: $session, request: $request)->who());
	}//end testTheBearerHeaderResolvesTheSubject()

	/**
	 * Without a signed-in subject the answer is 401 with the unauthorized error.
	 *
	 * @return void
	 */
	public function testNoSubjectAnswers401(): void {
		$session  = $this->createMock(type: BearerSessionResolverInterface::class);
		$request  = $this->createMock(type: IRequest::class);
		$response = self::guardian(session: $session, request: $request)->refuse();

		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'unauthorized'], actual: $response->getData());
	}//end testNoSubjectAnswers401()

	/**
	 * A session route that reports sign-in state answers 401 with authenticated false.
	 *
	 * @return void
	 */
	public function testSessionRoutesReportNotAuthenticated(): void {
		$session  = $this->createMock(type: BearerSessionResolverInterface::class);
		$request  = $this->createMock(type: IRequest::class);
		$response = self::guardian(session: $session, request: $request)->signedOut();

		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $response->getStatus());
		$this->assertSame(expected: ['authenticated' => false], actual: $response->getData());
	}//end testSessionRoutesReportNotAuthenticated()
}//end class
