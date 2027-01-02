<?php

/**
 * Portaliq Portal Journey Run Controller Test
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
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalJourneyRunController;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Intake\JourneyWriteStamps;
use OCA\Portaliq\Service\Intake\PortalJourneyRuns;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\JourneyRunFake;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * The journey routes over the real PortalJourneyRuns and an in-memory run service.
 *
 * @covers \OCA\Portaliq\Controller\PortalJourneyRunController
 * @covers \OCA\Portaliq\Service\Intake\PortalJourneyRuns
 * @covers \OCA\Portaliq\Service\Intake\JourneyWriteStamps
 */
class PortalJourneyRunControllerTest extends TestCase {

	/**
	 * The run service every controller of a test shares.
	 *
	 * @var JourneyRunFake
	 */
	private JourneyRunFake $runs;

	/**
	 * The objects OpenRegister's ObjectService holds, by uuid, and its saves.
	 *
	 * @var object
	 */
	private object $objects;

	/**
	 * The published bindings the resolver answers.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $bindings = [];

	/**
	 * A fresh run service.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->runs     = new JourneyRunFake();
		$this->bindings = [
			[
				'portal' => 'mijn',
				'route' => '/aanvraag',
				'journeyRef' => 'j-1',
				'destination' => ['register' => 'r', 'schema' => 's', 'subjectField' => 'portalSubject'],
			],
		];
		$this->objects  = new class {
			/** @var array<string, array<string, mixed>> */
			public array $rows = ['app-1' => ['id' => 'app-1', 'name' => 'An', 'portalSubject' => 'bsn:999', '@self' => ['id' => 'app-1']]];

			/** @var array<int, array<string, mixed>> */
			public array $saves = [];

			public function find(string $id, mixed $options, bool $_rbac = true, bool $_multitenancy = true): ?array {
				return ($this->rows[$id] ?? null);
			}

			public function saveObject(array $object, mixed $options, bool $_rbac = true, bool $_multitenancy = true): array {
				$this->saves[] = ['object' => $object, 'uuid' => $options->uuid, 'rbac' => $_rbac];
				return $object;
			}
		};
	}//end setUp()

	/**
	 * The stamps over the bindings of this test and the in-memory ObjectService.
	 *
	 * @return JourneyWriteStamps
	 */
	private function stamps(): JourneyWriteStamps {
		$resolver = $this->createMock(PortalFormBindingResolverInterface::class);
		$resolver->method('allPublishedBindings')->willReturnCallback(callback: fn (): array => $this->bindings);

		$objects   = $this->objects;
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			callback: static function (string $id) use ($objects): object {
				if ($id !== 'OCA\\OpenRegister\\Service\\ObjectService') {
					throw new RuntimeException(message: 'No ' . $id);
				}

				return $objects;
			}
		);

		return new JourneyWriteStamps(container: $container, logger: new NullLogger(), bindings: $resolver);
	}//end stamps()

	/**
	 * The controller for a visitor with this session and these request values.
	 *
	 * @param array<string, mixed>|null $subject   The session's subject, or null for none.
	 * @param array<string, mixed>      $params    The request parameters.
	 * @param array<string, string>     $headers   Request headers beyond Authorization.
	 * @param ContainerInterface|null   $container The container; the fake's by default.
	 *
	 * @return PortalJourneyRunController
	 */
	private function controller(?array $subject, array $params = [], array $headers = [], ?ContainerInterface $container = null): PortalJourneyRunController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturnCallback(
			callback: static fn (string $name): string => ($name === 'Authorization' ? 'Bearer x' : ($headers[$name] ?? ''))
		);
		$request->method('getParam')->willReturnCallback(
			callback: static fn (string $name, mixed $default = null): mixed => ($params[$name] ?? $default)
		);

		$session = $this->createMock(PortalSessionServiceInterface::class);
		$session->method('resolveFromBearer')->willReturn(value: $subject);

		return new PortalJourneyRunController(
			request: $request,
			session: $session,
			runs: new PortalJourneyRuns(container: ($container ?? $this->runs->container()), logger: new NullLogger(), stamps: $this->stamps())
		);
	}//end controller()

	/**
	 * Without a portal session every route is 401 and the run service is not reached.
	 *
	 * @return void
	 */
	public function testEveryRouteRefusesWithoutASession(): void {
		$controller = $this->controller(subject: null, params: ['step' => 'form', 'answers' => ['name' => 'An']]);

		self::assertSame(401, $controller->journey(journeyId: 'j-1')->getStatus());
		self::assertSame(401, $controller->answer(journeyId: 'j-1')->getStatus());
		self::assertSame(401, $controller->save(journeyId: 'j-1')->getStatus());
		self::assertSame(401, $controller->resume(journeyId: 'j-1')->getStatus());
		self::assertSame([], $this->runs->answers);
		self::assertSame([], $this->runs->saves);
	}//end testEveryRouteRefusesWithoutASession()

	/**
	 * The journey is answered with its id and without OpenRegister's storage metadata.
	 *
	 * @return void
	 */
	public function testTheJourneyIsAnsweredWithoutStorageMetadata(): void {
		$response = $this->controller(subject: ['subjectRef' => 'bsn:1'])->journey(journeyId: 'j-1');
		$journey  = $response->getData()['journey'];

		self::assertSame(200, $response->getStatus());
		self::assertSame('j-1', $journey['id']);
		self::assertSame('Aanvraag', $journey['title']);
		self::assertCount(2, $journey['steps']);
		self::assertArrayNotHasKey('@self', $journey);
	}//end testTheJourneyIsAnsweredWithoutStorageMetadata()

	/**
	 * An answer runs as the bearer's subject, with the draft and key the request names, never an owner from the body.
	 *
	 * @return void
	 */
	public function testAnAnswerRunsAsTheBearersSubject(): void {
		$params   = ['step' => 'form', 'answers' => ['name' => 'An'], '_draft' => 'run-7', 'owner' => 'portal:someone-else'];
		$response = $this->controller(subject: ['subjectRef' => 'bsn:1'], params: $params, headers: ['Idempotency-Key' => 'k-1'])->answer(journeyId: 'j-1');

		self::assertSame(200, $response->getStatus());
		self::assertSame('app-1', $response->getData()['committed']['objects'][0]['id']);
		self::assertSame(
			[['journey' => 'j-1', 'step' => 'form', 'answers' => ['name' => 'An'], 'owner' => 'portal:bsn:1', 'draftId' => 'run-7', 'key' => 'k-1']],
			$this->runs->answers
		);
	}//end testAnAnswerRunsAsTheBearersSubject()

	/**
	 * A step or answers that are not of their shape are sent on as empty.
	 *
	 * @return void
	 */
	public function testMalformedStepAndAnswersAreSentAsEmpty(): void {
		$params = ['step' => ['form'], 'answers' => 'name=An'];
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: $params)->answer(journeyId: 'j-1');

		self::assertSame('', $this->runs->answers[0]['step']);
		self::assertSame([], $this->runs->answers[0]['answers']);
	}//end testMalformedStepAndAnswersAreSentAsEmpty()

	/**
	 * A blank idempotency key is sent on as none, and a padded one is trimmed.
	 *
	 * @return void
	 */
	public function testABlankIdempotencyKeyIsNoKeyAndAPaddedOneIsTrimmed(): void {
		$params = ['step' => 'form', 'answers' => ['name' => 'An']];
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: $params, headers: ['Idempotency-Key' => '   '])->answer(journeyId: 'j-1');
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: $params, headers: ['Idempotency-Key' => ' k-2 '])->answer(journeyId: 'j-1');

		self::assertNull($this->runs->answers[0]['key']);
		self::assertSame('k-2', $this->runs->answers[1]['key']);
	}//end testABlankIdempotencyKeyIsNoKeyAndAPaddedOneIsTrimmed()

	/**
	 * A save is the subject's draft: no resume token is minted or answered.
	 *
	 * @return void
	 */
	public function testASaveIsTheSubjectsDraftWithoutAToken(): void {
		$response = $this->controller(subject: ['subjectRef' => 'bsn:1'], params: ['step' => 'form', 'answers' => ['name' => 'An']])->save(journeyId: 'j-1');

		self::assertSame(200, $response->getStatus());
		self::assertArrayNotHasKey('token', $response->getData());
		self::assertSame('portal:bsn:1', $this->runs->saves[0]['owner']);
		self::assertNull($this->runs->saves[0]['token']);
	}//end testASaveIsTheSubjectsDraftWithoutAToken()

	/**
	 * Only the subject who saved a run reads it back; another subject gets the one 404.
	 *
	 * @return void
	 */
	public function testOnlyTheSavingSubjectResumesTheRun(): void {
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: ['step' => 'form', 'answers' => ['name' => 'An']])->save(journeyId: 'j-1');

		$own   = $this->controller(subject: ['subjectRef' => 'bsn:1'])->resume(journeyId: 'j-1');
		$other = $this->controller(subject: ['subjectRef' => 'bsn:2'])->resume(journeyId: 'j-1');

		self::assertSame(200, $own->getStatus());
		self::assertSame(['name' => 'An'], $own->getData()['answers']);
		self::assertSame(404, $other->getStatus());
	}//end testOnlyTheSavingSubjectResumesTheRun()

	/**
	 * OpenRegister's refusal keeps its status; without OpenRegister the route is 503.
	 *
	 * @return void
	 */
	public function testARefusalKeepsItsStatusAndNoOpenRegisterIs503(): void {
		$this->runs = new JourneyRunFake(refuseWith: 403);
		$refused    = $this->controller(subject: ['subjectRef' => 'bsn:1'])->journey(journeyId: 'j-1');

		$none = $this->createMock(ContainerInterface::class);
		$none->method('get')->willThrowException(exception: new RuntimeException(message: 'no OpenRegister'));
		$missing = $this->controller(subject: ['subjectRef' => 'bsn:1'], container: $none)->journey(journeyId: 'j-1');

		self::assertSame(403, $refused->getStatus());
		self::assertSame(503, $missing->getStatus());
		self::assertSame(['error' => 'journeys_unavailable'], $missing->getData());
	}//end testARefusalKeepsItsStatusAndNoOpenRegisterIs503()
	/**
	 * A journey no published binding names is the one 404 on every route, and OpenRegister is not reached.
	 *
	 * @return void
	 */
	public function testAJourneyNoBindingNamesIsNotRun(): void {
		$controller = $this->controller(subject: ['subjectRef' => 'bsn:1'], params: ['step' => 'form', 'answers' => ['name' => 'An']]);

		self::assertSame(404, $controller->journey(journeyId: 'j-other')->getStatus());
		self::assertSame(404, $controller->answer(journeyId: 'j-other')->getStatus());
		self::assertSame(404, $controller->save(journeyId: 'j-other')->getStatus());
		self::assertSame(404, $controller->resume(journeyId: 'j-other')->getStatus());
		self::assertSame([], $this->runs->answers);
		self::assertSame([], $this->runs->saves);
	}//end testAJourneyNoBindingNamesIsNotRun()

	/**
	 * A committed write to the binding's destination carries the session's subject, over what the answers wrote.
	 *
	 * @return void
	 */
	public function testACommittedWriteIsStampedWithTheSessionsSubject(): void {
		$params = ['step' => 'form', 'answers' => ['name' => 'An', 'portalSubject' => 'bsn:999']];
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: $params)->answer(journeyId: 'j-1');

		self::assertCount(1, $this->objects->saves);
		self::assertSame('app-1', $this->objects->saves[0]['uuid']);
		self::assertSame('bsn:1', $this->objects->saves[0]['object']['portalSubject']);
		self::assertSame('An', $this->objects->saves[0]['object']['name']);
		self::assertArrayNotHasKey('@self', $this->objects->saves[0]['object']);
		self::assertFalse($this->objects->saves[0]['rbac']);
	}//end testACommittedWriteIsStampedWithTheSessionsSubject()

	/**
	 * A write to another register or schema than the binding's destination keeps what the journey wrote.
	 *
	 * @return void
	 */
	public function testAWriteElsewhereIsNotStamped(): void {
		$this->bindings[0]['destination']['schema'] = 'other';
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: ['step' => 'form', 'answers' => []])->answer(journeyId: 'j-1');

		self::assertSame([], $this->objects->saves);
	}//end testAWriteElsewhereIsNotStamped()

	/**
	 * A writing step answered without a draft is saved as the subject's draft first and answered with it.
	 *
	 * @return void
	 */
	public function testAFirstWritingAnswerLeavesADraftOfTheSubjects(): void {
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: ['step' => 'form', 'answers' => ['name' => 'An']])->answer(journeyId: 'j-1');

		self::assertCount(1, $this->runs->saves);
		self::assertSame('portal:bsn:1', $this->runs->saves[0]['owner']);
		self::assertSame('run-1', $this->runs->answers[0]['draftId']);
		self::assertSame('portal:bsn:1', $this->runs->answers[0]['owner']);
	}//end testAFirstWritingAnswerLeavesADraftOfTheSubjects()

	/**
	 * A step that writes nothing is answered as asked, without a draft.
	 *
	 * @return void
	 */
	public function testAStepWithoutWritesIsNotSavedFirst(): void {
		$this->controller(subject: ['subjectRef' => 'bsn:1'], params: ['step' => 'pay', 'answers' => []])->answer(journeyId: 'j-1');

		self::assertSame([], $this->runs->saves);
		self::assertNull($this->runs->answers[0]['draftId']);
	}//end testAStepWithoutWritesIsNotSavedFirst()
}//end class
