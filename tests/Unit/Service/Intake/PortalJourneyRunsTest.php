<?php

/**
 * Portaliq Portal Journey Runs Test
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

use OCA\Portaliq\Service\Intake\JourneyWriteStamps;
use OCA\Portaliq\Service\Intake\PortalJourneyRuns;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The edges of a journey run: how OpenRegister's refusals reach the visitor,
 * a subject or draft that cannot own a run, and a run service that is not one.
 *
 * @covers \OCA\Portaliq\Service\Intake\PortalJourneyRuns
 */
class PortalJourneyRunsTest extends TestCase {

	/**
	 * An exception without a status is logged and reads as unavailable.
	 *
	 * @return void
	 */
	public function testAnExceptionWithoutAStatusIsUnavailable(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with('Portaliq: a journey run could not be reached', ['reason' => 'socket closed']);
		$service = $this->service(resolve: static fn () => throw new RuntimeException('socket closed'));

		$outcome = $this->runs(service: $service, logger: $logger)->journey(journeyId: 'j-1', subjectRef: 'bsn:1');

		$this->assertSame(['status' => 503, 'body' => ['error' => 'journeys_unavailable']], $outcome);
	}//end testAnExceptionWithoutAStatusIsUnavailable()

	/**
	 * A refusal that words its own body keeps it; a status outside 4xx/5xx is unavailable.
	 *
	 * @return void
	 */
	public function testARefusalKeepsTheBodyItTells(): void {
		$told    = new class ('Not yours') extends RuntimeException {
			public function getStatus(): int {
				return 409;
			}

			public function toBody(): array {
				return ['message' => 'Not yours', 'findings' => [['field' => 'name']]];
			}
		};
		$service = $this->service(resolve: static fn () => throw $told);

		$this->assertSame(
			['status' => 409, 'body' => ['message' => 'Not yours', 'findings' => [['field' => 'name']]]],
			$this->runs(service: $service)->journey(journeyId: 'j-1', subjectRef: 'bsn:1')
		);

		$odd = new class ('redirect') extends RuntimeException {
			public function getStatus(): int {
				return 302;
			}

			public function toBody(): string {
				return 'not a body';
			}
		};
		$this->assertSame(
			['status' => 503, 'body' => ['error' => 'journeys_unavailable']],
			$this->runs(service: $this->service(resolve: static fn () => throw $odd))->journey(journeyId: 'j-1', subjectRef: 'bsn:1')
		);

		$plain = new class ('Gone') extends RuntimeException {
			public function getStatus(): int {
				return 410;
			}

			public function toBody(): string {
				return 'not a body';
			}
		};
		$this->assertSame(
			['status' => 410, 'body' => ['message' => 'Gone', 'findings' => []]],
			$this->runs(service: $this->service(resolve: static fn () => throw $plain))->journey(journeyId: 'j-1', subjectRef: 'bsn:1')
		);
	}//end testARefusalKeepsTheBodyItTells()

	/**
	 * A subject reference that cannot own a draft, or a container answer that
	 * is not a service, reads as unavailable; an empty draft id is no draft.
	 *
	 * @return void
	 */
	public function testASubjectThatCannotOwnARunOrNoServiceIsUnavailable(): void {
		$service = $this->service();
		$this->assertSame(
			['status' => 503, 'body' => ['error' => 'journeys_unavailable']],
			$this->runs(service: $service)->journey(journeyId: 'j-1', subjectRef: "bsn:1\x07")
		);
		$this->assertSame(
			['status' => 503, 'body' => ['error' => 'journeys_unavailable']],
			$this->runs(service: 'not-a-service')->journey(journeyId: 'j-1', subjectRef: 'bsn:1')
		);

		$outcome = $this->runs(service: $service)->save(journeyId: 'j-1', subjectRef: 'bsn:1', stepId: 'form', answers: [], draftId: '  ');
		$this->assertSame(200, $outcome['status']);
		$this->assertNull($service->calls[0]['draftId'], 'a blank draft id is no draft');
		$this->assertSame('portal:bsn:1', $service->calls[0]['owner']);
	}//end testASubjectThatCannotOwnARunOrNoServiceIsUnavailable()

	/**
	 * A writing step whose draft save mints no id is answered without a draft.
	 *
	 * @return void
	 */
	public function testADraftSaveWithoutAnIdLeavesTheAnswerDraftless(): void {
		$service = $this->service(writes: [['schema' => 's']], saved: ['id' => '  ']);

		$outcome = $this->runs(service: $service)->answer(journeyId: 'j-1', subjectRef: 'bsn:1', stepId: 'form', answers: ['a' => 1], draftId: null, idempotencyKey: null);

		$this->assertSame(['status' => 200, 'body' => ['answered' => true]], $outcome);
		$this->assertSame(['save', 'answer'], array_column($service->calls, 'method'));
		$this->assertNull($service->calls[1]['draftId']);
	}//end testADraftSaveWithoutAnIdLeavesTheAnswerDraftless()

	/**
	 * A run service that records its calls.
	 *
	 * @param callable|null                    $resolve What resolve() does.
	 * @param array<int, array<string, mixed>> $writes  What the definition writes per step.
	 * @param array<string, mixed>             $saved   What save() answers.
	 *
	 * @return object
	 */
	private function service(?callable $resolve = null, array $writes = [], array $saved = ['id' => 'draft-1']): object {
		return new class ($resolve, $writes, $saved) {
			/**
			 * The calls made.
			 *
			 * @var array<int, array<string, mixed>>
			 */
			public array $calls = [];

			public function __construct(private $resolver, private array $writes, private array $saved) {
			}

			public function resolve(string $journeyId, object $submitter): object {
				if ($this->resolver !== null) {
					($this->resolver)();
				}

				$writes = $this->writes;
				return new class ($writes) {
					public array $body = ['title' => 'Aanvraag'];

					public function __construct(private array $writes) {
					}

					public function writesOf(string $stepId): array {
						return $this->writes;
					}
				};
			}

			public function save(string $journeyId, string $stepId, array $answers, object $submitter, ?string $token): array {
				$this->calls[] = ['method' => 'save', 'draftId' => $submitter->draftId, 'owner' => $submitter->owner?->value()];
				return $this->saved;
			}

			public function answer(string $journeyId, string $stepId, array $answers, object $submitter, ?string $idempotencyKey): array {
				$this->calls[] = ['method' => 'answer', 'draftId' => $submitter->draftId, 'owner' => $submitter->owner?->value()];
				return ['answered' => true];
			}
		};
	}//end service()

	/**
	 * The runs over a container answering this service, for a journey a binding names.
	 *
	 * @param mixed                $service The run service the container answers.
	 * @param LoggerInterface|null $logger  The logger.
	 *
	 * @return PortalJourneyRuns
	 */
	private function runs(mixed $service, ?LoggerInterface $logger = null): PortalJourneyRuns {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($service);
		$stamps = $this->createMock(JourneyWriteStamps::class);
		$stamps->method('bindingFor')->willReturn(['journeyRef' => 'j-1']);

		return new PortalJourneyRuns(container: $container, logger: ($logger ?? $this->createMock(LoggerInterface::class)), stamps: $stamps);
	}//end runs()
}//end class
