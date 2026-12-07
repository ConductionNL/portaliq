<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Middleware;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Auth\PortalReadOnlySessionException;
use OCA\Portaliq\Auth\PortalUnauthorizedException;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Controller\PortalAccountSelfController;
use OCA\Portaliq\Controller\PortalIdentityController;
use OCA\Portaliq\Controller\PortalIntakeController;
use OCA\Portaliq\Middleware\PortalAuthMiddleware;
use OCA\Portaliq\Service\PortalRateLimit;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IL10N;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Proves the portal guard fails closed: protected routes require a valid bearer,
 * unprotected routes are untouched, and auth failures become 401.
 * portal-page-provisioning adds the anonymous-allowed branch: a no-bearer
 * request to a NON-anonymous-declared route still throws exactly as before
 * (regression), while a no-bearer request matching an anonymous-declared
 * entry passes through.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 * @spec openspec/changes/portal-page-provisioning/tasks.md#5.1
 */
class PortalAuthMiddlewareTest extends TestCase {

	public function testUnprotectedControllerIsIgnored(): void {
		$mw = $this->middleware($this->session(null), $this->registry([]));

		// A non-protected controller passes even with no session, no exception.
		$mw->beforeController(new \stdClass(), 'index');
		$this->assertTrue(true);

	}//end testUnprotectedControllerIsIgnored()

	public function testProtectedControllerWithoutSessionFailsClosed(): void {
		// No anonymous entries anywhere — the unconditional bearer-required
		// default for every non-opted-in route.
		$mw = $this->middleware($this->session(null), $this->registry([]));

		$this->expectException(PortalUnauthorizedException::class);
		$mw->beforeController($this->protectedController(), 'index');

	}//end testProtectedControllerWithoutSessionFailsClosed()

	public function testProtectedControllerWithSessionPasses(): void {
		$mw = $this->middleware($this->session(['subjectRef' => 's1', 'audience' => 'supplier']), $this->registry([]));

		// No exception thrown when a valid session resolves.
		$mw->beforeController($this->protectedController(), 'index');
		$this->assertTrue(true);

	}//end testProtectedControllerWithSessionPasses()

	/**
	 * portaliq#795. The way in is anonymous by design: a visitor with no
	 * session asks for a reference link, follows it, registers or accepts an
	 * invitation. PortalIdentityController carried the bearer marker, so this
	 * gate answered 401 before any of it ran, and no reference link could be
	 * asked for, let alone mailed.
	 *
	 * @return void
	 */
	public function testTheAnonymousWayInIsNotBehindTheBearerGate(): void {
		$mw = $this->middleware($this->session(null), $this->registry([]));
		$controller = (new \ReflectionClass(PortalIdentityController::class))->newInstanceWithoutConstructor();

		foreach (['challenge', 'requestReferenceLink', 'redeemReferenceLink', 'register', 'acceptInvitation'] as $method) {
			$mw->beforeController($controller, $method);
		}

		$this->assertNotInstanceOf(PortalProtected::class, $controller);

	}//end testTheAnonymousWayInIsNotBehindTheBearerGate()

	/**
	 * The other half of the split: what a bearer does to their OWN account
	 * stays behind the gate.
	 *
	 * @return void
	 */
	public function testTheBearersOwnAccountStaysBehindTheBearerGate(): void {
		$mw = $this->middleware($this->session(null), $this->registry([]));
		$controller = (new \ReflectionClass(PortalAccountSelfController::class))->newInstanceWithoutConstructor();

		$this->expectException(PortalUnauthorizedException::class);
		$mw->beforeController($controller, 'updateDetails');

	}//end testTheBearersOwnAccountStaysBehindTheBearerGate()

	/**
	 * portaliq#796, identity-ways-in-screens D2: a reference session reads
	 * its one case and nothing else. Every protected route, an amend among
	 * them, refuses it with a 403 before the controller runs.
	 *
	 * @return void
	 */
	public function testAReferenceSessionIsRefusedOnEveryProtectedRoute(): void {
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(null);
		$session->method('resolveReferenceFromBearer')->willReturn(['caseReference' => 'Z-2026-0042']);
		$mw = $this->middleware($session, $this->registry([]));

		try {
			$mw->beforeController($this->protectedController(), 'update');
			$this->fail('a reference session reached a protected route');
		} catch (PortalReadOnlySessionException $refused) {
			$response = $mw->afterException($this->protectedController(), 'update', $refused);
			$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		}

	}//end testAReferenceSessionIsRefusedOnEveryProtectedRoute()

	public function testAfterExceptionConvertsAuthFailureTo401(): void {
		$mw = $this->middleware($this->session(null), $this->registry([]));
		$response = $mw->afterException($this->protectedController(), 'index', new PortalUnauthorizedException());

		$this->assertInstanceOf(JSONResponse::class, $response);
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());

	}//end testAfterExceptionConvertsAuthFailureTo401()

	/**
	 * A staff controller that refuses an action (ActionAuthService::requireAction()
	 * throws OCSForbiddenException) answers 403, not the 500 a plain Controller
	 * would otherwise produce; the controller needs no PortalProtected marker.
	 */
	/**
	 * A collection read without a session counts per IP and answers 429 over
	 * the limit; any other method keeps its plain 401 (portal-subject-rate-limit).
	 *
	 * @spec openspec/changes/portal-subject-rate-limit/specs/portal-contribution-contract/spec.md#requirement-a-signed-in-portal-session-must-be-rate-limited-per-subject
	 */
	public function testAnUnauthenticatedCollectionReadOverTheLimitAnswers429(): void {
		$limit = $this->createMock(PortalRateLimit::class);
		$limit->expects($this->once())->method('refusal')->with('collection', null)
			->willReturn(new JSONResponse(['error' => 'rate_limited'], Http::STATUS_TOO_MANY_REQUESTS));
		$request = $this->createMock(IRequest::class);
		$l10n    = $this->createMock(IL10N::class);
		$mw      = new PortalAuthMiddleware($request, $this->session(null), $this->registry([]), $l10n, $limit);

		$collection = $mw->afterException($this->protectedController(), 'collection', new PortalUnauthorizedException());
		$index      = $mw->afterException($this->protectedController(), 'index', new PortalUnauthorizedException());

		$this->assertSame(429, $collection->getStatus());
		$this->assertSame(401, $index->getStatus());
	}//end testAnUnauthenticatedCollectionReadOverTheLimitAnswers429()

	public function testAfterExceptionConvertsARefusedActionTo403(): void {
		$mw = $this->middleware($this->session(null), $this->registry([]));
		$staffController = new class {
		};
		$response = $mw->afterException($staffController, 'audiences', new OCSForbiddenException('not allowed'));

		$this->assertInstanceOf(JSONResponse::class, $response);
		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(
			[
				'message' => 'You are not allowed to do this. Ask an administrator for access.',
				'error' => 'forbidden',
			],
			$response->getData()
		);

	}//end testAfterExceptionConvertsARefusedActionTo403()

	public function testAfterExceptionRethrowsOtherErrors(): void {
		$mw = $this->middleware($this->session(null), $this->registry([]));

		$this->expectException(RuntimeException::class);
		$mw->afterException($this->protectedController(), 'index', new RuntimeException('boom'));

	}//end testAfterExceptionRethrowsOtherErrors()

	/**
	 * A no-bearer request to a NON-anonymous-declared (register, schema)
	 * still throws — the anonymous-allowed branch does not widen access to
	 * anything that never opted in (regression, portal-page-provisioning).
	 */
	public function testNoBearerCreateToNonAnonymousRouteStillThrows(): void {
		$registry = $this->registry(
			[
				'contributions' => [
					[
						'actions' => [
							['id' => 'openIntake', 'type' => 'create', 'register' => 'openbuild', 'schema' => 'melding', 'anonymous' => true],
						],
					],
				],
			]
		);

		// Same aggregate exists, but the request targets a DIFFERENT
		// (register, schema) than the one anonymous entry declares.
		$mw = $this->middleware($this->session(null), $registry, ['register' => 'openbuild', 'schema' => 'someOtherSchema']);

		$this->expectException(PortalUnauthorizedException::class);
		$mw->beforeController($this->protectedController(), 'create');

	}//end testNoBearerCreateToNonAnonymousRouteStillThrows()

	/**
	 * A no-bearer request to a route matching an `anonymous: true`,
	 * `type: create` action for the EXACT (register, schema) passes through
	 * with no exception — the controller receives `subject() === null` and
	 * branches into its own anonymous path.
	 */
	public function testNoBearerCreateToAnonymousDeclaredRoutePassesThrough(): void {
		$registry = $this->registry(
			[
				'contributions' => [
					[
						'actions' => [
							['id' => 'openIntake', 'type' => 'create', 'register' => 'openbuild', 'schema' => 'melding', 'anonymous' => true],
						],
					],
				],
			]
		);

		$mw = $this->middleware($this->session(null), $registry, ['register' => 'openbuild', 'schema' => 'melding']);

		// No exception — the request is let through.
		$mw->beforeController($this->protectedController(), 'create');
		$this->assertTrue(true);

	}//end testNoBearerCreateToAnonymousDeclaredRoutePassesThrough()

	/**
	 * Only a `type: create` action with `anonymous` exactly true and the
	 * request's exact register and schema lets a no-bearer create through,
	 * wherever in the aggregate it is; a missing route parameter never does.
	 */
	public function testEveryAnonymousCreateMatchIsAsRecorded(): void {
		$open  = ['id' => 'openIntake', 'type' => 'create', 'register' => 'openbuild', 'schema' => 'melding', 'anonymous' => true];
		$cases = [
			'a match after junk'   => [[['actions' => 'none'], ['actions' => [['type' => 'create'], $open]]], ['register' => 'openbuild', 'schema' => 'melding'], true],
			'anonymous not true'   => [[['actions' => [['anonymous' => 'yes'] + $open]]], ['register' => 'openbuild', 'schema' => 'melding'], false],
			'another register'     => [[['actions' => [$open]]], ['register' => 'other', 'schema' => 'melding'], false],
			'no schema parameter'  => [[['actions' => [['schema' => ''] + $open]]], ['register' => 'openbuild'], false],
			'no register parameter' => [[['actions' => [['register' => ''] + $open]]], ['schema' => 'melding'], false],
		];

		$passed = [];
		foreach ($cases as $name => [$contributions, $params, $expected]) {
			$mw = $this->middleware($this->session(null), $this->registry(['contributions' => $contributions]), $params);
			try {
				$mw->beforeController($this->protectedController(), 'create');
				$passed[$name] = true;
			} catch (PortalUnauthorizedException $e) {
				$passed[$name] = false;
			}

			$this->assertSame($expected, $passed[$name], $name);
		}
	}//end testEveryAnonymousCreateMatchIsAsRecorded()

	/**
	 * A `type: update` action flagged `anonymous: true` is NOT part of the
	 * anonymous surface for `create()` — only an exact `type: create` match
	 * counts (design.md Non-Goals).
	 */
	public function testNoBearerCreateIgnoresAnAnonymousUpdateAction(): void {
		$registry = $this->registry(
			[
				'contributions' => [
					[
						'actions' => [
							['id' => 'weird', 'type' => 'update', 'register' => 'openbuild', 'schema' => 'melding', 'anonymous' => true],
						],
					],
				],
			]
		);

		$mw = $this->middleware($this->session(null), $registry, ['register' => 'openbuild', 'schema' => 'melding']);

		$this->expectException(PortalUnauthorizedException::class);
		$mw->beforeController($this->protectedController(), 'create');

	}//end testNoBearerCreateIgnoresAnAnonymousUpdateAction()

	/**
	 * index(): ANY anonymous entry existing anywhere is enough to let a
	 * no-bearer request through — the anonymous visitor's SPA needs the page
	 * layout before it can submit anything.
	 */
	public function testNoBearerIndexWithAnonymousEntryPassesThrough(): void {
		$registry = $this->registry(
			[
				'contributions' => [
					['actions' => [['id' => 'x', 'type' => 'create', 'register' => 'r', 'schema' => 's', 'anonymous' => true]]],
				],
			]
		);

		$mw = $this->middleware($this->session(null), $registry);

		$mw->beforeController($this->protectedController(), 'index');
		$this->assertTrue(true);

	}//end testNoBearerIndexWithAnonymousEntryPassesThrough()

	/**
	 * index(): with NO anonymous entries anywhere, a no-bearer request still
	 * throws — byte-identical to pre-change behaviour.
	 */
	public function testNoBearerIndexWithNoAnonymousEntriesStillThrows(): void {
		$mw = $this->middleware($this->session(null), $this->registry(['contributions' => []]));

		$this->expectException(PortalUnauthorizedException::class);
		$mw->beforeController($this->protectedController(), 'index');

	}//end testNoBearerIndexWithNoAnonymousEntriesStillThrows()

	/**
	 * A no-bearer request to a method OUTSIDE the anonymous-eligible set
	 * (`update`, the endpoint `action` forward, …) always throws — this
	 * change defines no anonymous surface for it (design.md Non-Goals),
	 * regardless of what the anonymous aggregate contains.
	 */
	public function testNoBearerNonEligibleMethodAlwaysThrows(): void {
		$registry = $this->registry(
			[
				'contributions' => [
					['actions' => [['id' => 'x', 'type' => 'create', 'register' => 'r', 'schema' => 's', 'anonymous' => true]]],
				],
			]
		);

		$mw = $this->middleware($this->session(null), $registry, ['register' => 'r', 'schema' => 's']);

		$this->expectException(PortalUnauthorizedException::class);
		$mw->beforeController($this->protectedController(), 'update');

	}//end testNoBearerNonEligibleMethodAlwaysThrows()

	/**
	 * A signed-out visitor reads the intake catalogue and looks up an address
	 * (decision 25 Nov 2026 21:50 CET); both are rate limited by their own
	 * AnonRateLimit.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-28-intake-catalogue-and-address-without-sign-in/specs/portal-intake-form/spec.md
	 */
	public function testTheIntakeCatalogueAndAddressLookupAnswerWithoutASession(): void {
		$mw = $this->middleware(session: $this->session(subject: null), registry: $this->registry(aggregate: []));

		foreach (['catalogue', 'address'] as $method) {
			$mw->beforeController($this->intakeController(), $method);
		}

		$this->addToAssertionCount(count: 2);

	}//end testTheIntakeCatalogueAndAddressLookupAnswerWithoutASession()

	/**
	 * A signed-out visitor reads a form's render (decision 28 Nov 2026,
	 * REQ-IPS-002): the controller answers the sign-in message and the fee
	 * for a form that asks a session; the gate no longer answers a bare 401.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/specs/portal-intake-payment/spec.md
	 */
	public function testTheIntakeFormRenderAnswersWithoutASession(): void {
		$mw = $this->middleware(session: $this->session(subject: null), registry: $this->registry(aggregate: []));

		$mw->beforeController($this->intakeController(), 'form');

		$this->addToAssertionCount(count: 1);

	}//end testTheIntakeFormRenderAnswersWithoutASession()

	/**
	 * Another guarded controller's `form` keeps the gate.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/specs/portal-intake-payment/spec.md
	 */
	public function testAnotherControllersFormStillNeedsASession(): void {
		$mw = $this->middleware(session: $this->session(subject: null), registry: $this->registry(aggregate: []));

		$this->expectException(exception: PortalUnauthorizedException::class);
		$mw->beforeController($this->protectedController(), 'form');

	}//end testAnotherControllersFormStillNeedsASession()

	/**
	 * Every other intake method keeps the bearer gate.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-28-intake-catalogue-and-address-without-sign-in/specs/portal-intake-form/spec.md
	 */
	public function testTheOtherIntakeMethodsStillNeedASession(): void {
		$mw = $this->middleware(session: $this->session(subject: null), registry: $this->registry(aggregate: []));

		foreach (['family', 'pay', 'status', 'onBehalf'] as $method) {
			try {
				$mw->beforeController($this->intakeController(), $method);
				$this->fail(message: $method . ' answered without a session');
			} catch (PortalUnauthorizedException) {
				$this->addToAssertionCount(count: 1);
			}
		}

	}//end testTheOtherIntakeMethodsStillNeedASession()

	/**
	 * The submit answers without a session: the controller's per-binding
	 * sign-in gate decides, as it does for the form render.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-public-form-takes-a-submit-without-a-session-req-pfs-001
	 */
	public function testTheSubmitPassesTheGateWithoutASession(): void {
		$mw = $this->middleware(session: $this->session(subject: null), registry: $this->registry(aggregate: []));

		$mw->beforeController($this->intakeController(), 'submit');
		$this->addToAssertionCount(count: 1);

	}//end testTheSubmitPassesTheGateWithoutASession()

	/**
	 * The public reads belong to the intake controller only: another guarded
	 * controller's `catalogue` or `address` keeps the gate.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-28-intake-catalogue-and-address-without-sign-in/specs/portal-intake-form/spec.md
	 */
	public function testAnotherControllersMethodOfTheSameNameStillNeedsASession(): void {
		$mw = $this->middleware(session: $this->session(subject: null), registry: $this->registry(aggregate: []));

		$this->expectException(exception: PortalUnauthorizedException::class);
		$mw->beforeController($this->protectedController(), 'catalogue');

	}//end testAnotherControllersMethodOfTheSameNameStillNeedsASession()

	private function middleware(BearerSessionResolver $session, PortalContributionRegistry $registry, array $params = []): PortalAuthMiddleware {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('');
		$request->method('getParam')->willReturnCallback(
			static fn (string $key, $default = null) => ($params[$key] ?? $default)
		);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);
		return new PortalAuthMiddleware($request, $session, $registry, $l10n);
	}//end middleware()

	private function session(?array $subject): BearerSessionResolver {
		$mock = $this->createMock(BearerSessionResolver::class);
		$mock->method('resolveFromBearer')->willReturn($subject);
		return $mock;
	}//end session()

	private function registry(array $aggregate): PortalContributionRegistry {
		$mock = $this->createMock(PortalContributionRegistry::class);
		$mock->method('aggregateAnonymous')->willReturn($aggregate);
		return $mock;
	}//end registry()

	/**
	 * The intake controller, without its dependencies.
	 *
	 * @return PortalIntakeController
	 */
	private function intakeController(): PortalIntakeController {
		return $this->getMockBuilder(className: PortalIntakeController::class)->disableOriginalConstructor()->getMock();

	}//end intakeController()

	private function protectedController(): object {
		return new class implements PortalProtected {
		};

	}//end protectedController()

}//end class
