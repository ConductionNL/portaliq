<?php

/**
 * Portaliq Form Run Drafts Test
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
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use DateTimeImmutable;
use OCA\Portaliq\Service\Intake\DraftLifetime;
use OCA\Portaliq\Service\Intake\FormRunDrafts;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\JourneyRunFake;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * Saving keeps the visible answers as the binding's journey run, and only
 * its owner, or the holder of its code, reads them back.
 *
 * @covers \OCA\Portaliq\Service\Intake\FormRunDrafts
 * @covers \OCA\Portaliq\Service\Intake\DraftLifetime
 * @covers \OCA\Portaliq\Service\Intake\VisibleAnswers
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenLocal
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenComparison
 * @uses   \OCA\Portaliq\Service\Intake\JsValue
 */
class FormRunDraftsTest extends TestCase {

	/**
	 * A binding with a journey, onto a case schema.
	 *
	 * @var array<string, mixed>
	 */
	private const BINDING = ['route' => 'melding', 'journeyRef' => 'journey-1', 'destination' => ['register' => 'dossiq', 'schema' => 'case']];

	/**
	 * A form with a question shown only for one answer, and a field the server fills.
	 *
	 * @var array<string, mixed>
	 */
	private const RENDER = [
		'fields' => [
			['name' => 'kind', 'type' => 'text'],
			['name' => 'pet', 'type' => 'text', 'visibleWhen' => ['field' => 'kind', 'op' => 'eq', 'value' => 'dog']],
			['name' => 'total', 'type' => 'number', 'calculate' => ['sum' => ['a', 'b']]],
		],
	];

	/**
	 * The drafts over a run service and a destination schema.
	 *
	 * @param ContainerInterface        $container The container with the run service.
	 * @param array<string, mixed>|null $schema    The destination schema as read.
	 *
	 * @return FormRunDrafts
	 */
	private function drafts(ContainerInterface $container, ?array $schema = []): FormRunDrafts {
		return new FormRunDrafts(container: $container, logger: new NullLogger(), lifetime: $this->lifetime(schema: $schema));
	}//end drafts()

	/**
	 * The draft lifetime over a destination schema, at 29 November 2026 10:00 UTC.
	 *
	 * @param array<string, mixed>|null $schema The destination schema as read.
	 *
	 * @return DraftLifetime
	 */
	private function lifetime(?array $schema = []): DraftLifetime {
		$schemas = $this->createMock(originalClassName: PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(value: $schema);
		$time = $this->createMock(originalClassName: ITimeFactory::class);
		$time->method('now')->willReturn(value: new DateTimeImmutable(datetime: '2026-11-29T10:00:00+00:00'));

		return new DraftLifetime(schemas: $schemas, time: $time);
	}//end lifetime()

	/**
	 * Only the answers to shown, browser-filled fields are saved.
	 *
	 * @return void
	 */
	public function testOnlyVisibleAnswersAreSaved(): void {
		$runs = new JourneyRunFake();
		$this->drafts(container: $runs->container())->save(
			binding: self::BINDING,
			render: self::RENDER,
			answers: ['kind' => 'cat', 'pet' => 'Rex', 'total' => 99, 'stray' => 'x'],
			subjectRef: 'bsn:999993653'
		);

		$this->assertSame(expected: ['kind' => 'cat'], actual: $runs->saves[0]['answers']);
		$this->assertSame(expected: [], actual: $runs->committed);
	}//end testOnlyVisibleAnswersAreSaved()

	/**
	 * A signed-in save is the subject's run, gets no code, and a second save updates it.
	 *
	 * @return void
	 */
	public function testASignedInSaveIsTheSubjectsRunWithoutACode(): void {
		$runs   = new JourneyRunFake();
		$drafts = $this->drafts(container: $runs->container());

		$first  = $drafts->save(binding: self::BINDING, render: self::RENDER, answers: ['kind' => 'dog'], subjectRef: 'bsn:999993653');
		$second = $drafts->save(
			binding: self::BINDING,
			render: self::RENDER,
			answers: ['kind' => 'dog', 'pet' => 'Rex'],
			subjectRef: 'bsn:999993653',
			code: 'ignored'
		);

		$this->assertTrue(condition: $first['ok']);
		$this->assertArrayNotHasKey(key: 'code', array: $first);
		$this->assertArrayNotHasKey(key: 'code', array: $second);
		$this->assertCount(expectedCount: 1, haystack: $runs->runs);
		$this->assertSame(expected: 'portal:bsn:999993653', actual: $runs->saves[1]['owner']);
		$this->assertSame(expected: 'run-1', actual: $runs->saves[1]['draftId']);
		$this->assertNull(actual: $runs->saves[1]['token']);
		$own = $drafts->own(binding: self::BINDING, render: self::RENDER, subjectRef: 'bsn:999993653');
		$this->assertSame(expected: ['kind' => 'dog', 'pet' => 'Rex'], actual: $own['answers']);
	}//end testASignedInSaveIsTheSubjectsRunWithoutACode()

	/**
	 * An anonymous save gets a code once; saving again with it updates the same run.
	 *
	 * @return void
	 */
	public function testAnAnonymousSaveGetsItsCodeOnce(): void {
		$runs   = new JourneyRunFake();
		$drafts = $this->drafts(container: $runs->container());

		$first  = $drafts->save(binding: self::BINDING, render: self::RENDER, answers: ['kind' => 'cat'], subjectRef: '');
		$second = $drafts->save(binding: self::BINDING, render: self::RENDER, answers: ['kind' => 'dog'], subjectRef: '', code: $first['code']);

		$this->assertSame(expected: 'code-1', actual: $first['code']);
		$this->assertArrayNotHasKey(key: 'code', array: $second);
		$this->assertCount(expectedCount: 1, haystack: $runs->runs);
		$this->assertSame(expected: ['kind' => 'dog'], actual: $drafts->resume(binding: self::BINDING, render: self::RENDER, code: 'code-1')['answers']);
	}//end testAnAnonymousSaveGetsItsCodeOnce()

	/**
	 * A code that opens no run never becomes the new run's credential.
	 *
	 * @return void
	 */
	public function testAnUnknownCodeIsNotTakenAsANewRunsCode(): void {
		$runs  = new JourneyRunFake();
		$drafts = $this->drafts(container: $runs->container());
		$saved  = $drafts->save(binding: self::BINDING, render: self::RENDER, answers: ['kind' => 'cat'], subjectRef: '', code: 'guessed');

		$this->assertSame(expected: 'code-1', actual: $saved['code']);
		$this->assertSame(expected: JourneyRunFake::tokenOwner(token: 'code-1'), actual: $runs->saves[0]['owner']);
		$this->assertNull(actual: $runs->saves[0]['draftId']);
	}//end testAnUnknownCodeIsNotTakenAsANewRunsCode()

	/**
	 * A wrong code, an empty code and another form's code all read as nothing.
	 *
	 * @return void
	 */
	public function testEveryMissOnResumeIsNull(): void {
		$runs   = new JourneyRunFake();
		$drafts = $this->drafts(container: $runs->container());
		$code   = $drafts->save(binding: self::BINDING, render: self::RENDER, answers: ['kind' => 'cat'], subjectRef: '')['code'];
		$other  = ['journeyRef' => 'journey-2'] + self::BINDING;

		$this->assertNull(actual: $drafts->resume(binding: self::BINDING, render: self::RENDER, code: 'nope'));
		$this->assertNull(actual: $drafts->resume(binding: self::BINDING, render: self::RENDER, code: '  '));
		$this->assertNull(actual: $drafts->resume(binding: $other, render: self::RENDER, code: $code));
		$this->assertNull(actual: $drafts->own(binding: self::BINDING, render: self::RENDER, subjectRef: ''));
	}//end testEveryMissOnResumeIsNull()

	/**
	 * The kept-until date follows the destination's draft lifetime, 30 days when it says nothing.
	 *
	 * @return void
	 */
	public function testTheKeptUntilDateFollowsTheDestinationsDraftLifetime(): void {
		$runs  = new JourneyRunFake();
		$saved = new DateTimeImmutable(datetime: '2026-11-29T10:00:00+00:00');

		$this->assertSame(expected: '2026-12-29', actual: $this->lifetime()->keptUntil(binding: self::BINDING, savedAt: $saved));
		$week = $this->lifetime(schema: ['configuration' => ['draftLifetimeDays' => 7]]);
		$kept = $this->lifetime(schema: ['configuration' => ['draftLifetimeDays' => false]]);
		$this->assertSame(expected: '2026-12-06', actual: $week->keptUntil(binding: self::BINDING, savedAt: $saved));
		$this->assertNull(actual: $kept->keptUntil(binding: self::BINDING, savedAt: $saved));
		$this->assertSame(
			expected: ['savedAt' => '2026-11-28T08:00:00+00:00', 'keptUntil' => '2026-12-28'],
			actual: $this->lifetime()->datesOf(binding: self::BINDING, savedAt: '2026-11-28T08:00:00+00:00')
		);
		$now = $this->lifetime()->datesOf(binding: self::BINDING, savedAt: 'not a date');
		$this->assertSame(expected: '2026-11-29T10:00:00+00:00', actual: $now['savedAt']);
		$first = $this->drafts(container: $runs->container())->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '');
		$this->assertSame(expected: '2026-12-29', actual: $first['keptUntil']);
	}//end testTheKeptUntilDateFollowsTheDestinationsDraftLifetime()

	/**
	 * A binding without a journey keeps no drafts; without OpenRegister nothing is saved.
	 *
	 * @return void
	 */
	public function testWithoutAJourneyOrOpenRegisterNothingIsSaved(): void {
		$runs    = new JourneyRunFake();
		$noRuns  = $this->createMock(originalClassName: ContainerInterface::class);
		$noRuns->method('get')->willThrowException(exception: new RuntimeException(message: 'absent'));
		$unbound = ['journeyRef' => ''] + self::BINDING;

		$this->assertFalse(condition: $this->drafts(container: $runs->container())->offered(binding: $unbound));
		$withRuns    = $this->drafts(container: $runs->container());
		$withoutRuns = $this->drafts(container: $noRuns);

		$this->assertSame(expected: 409, actual: $withRuns->save(binding: $unbound, render: self::RENDER, answers: [], subjectRef: '')['status']);
		$this->assertSame(expected: 503, actual: $withoutRuns->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '')['status']);
		$this->assertNull(actual: $this->drafts(container: $noRuns)->resume(binding: self::BINDING, render: self::RENDER, code: 'code-1'));
	}//end testWithoutAJourneyOrOpenRegisterNothingIsSaved()

	/**
	 * OpenRegister's refusal keeps its status; anything else is 503.
	 *
	 * @return void
	 */
	public function testARefusalKeepsItsStatus(): void {
		$signIn = new JourneyRunFake(refuseWith: 401);

		$this->assertSame(
			expected: ['ok' => false, 'status' => 401, 'error' => 'draft_refused'],
			actual: $this->drafts(container: $signIn->container())->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '')
		);
	}//end testARefusalKeepsItsStatus()

	/**
	 * A container that hands out the given run service.
	 *
	 * @param mixed $service The run service.
	 *
	 * @return ContainerInterface
	 */
	private function containerOf(mixed $service): ContainerInterface {
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn(value: $service);

		return $container;
	}//end containerOf()

	/**
	 * A failure that is no OpenRegister refusal is 503 and logged; a status outside 4xx/5xx is no refusal either.
	 *
	 * @return void
	 */
	public function testAFailureWithoutARefusalStatusIs503(): void {
		foreach ([new RuntimeException(message: 'database gone'), JourneyRunFake::refusal(status: 302)] as $failure) {
			$service = new class($failure) {
				public function __construct(private readonly \Throwable $failure) {
				}

				public function start(string $journeyId, $submitter): array {
					throw $this->failure;
				}
			};
			$logger  = $this->createMock(originalClassName: LoggerInterface::class);
			$logger->expects($this->once())->method('error');
			$drafts = new FormRunDrafts(container: $this->containerOf(service: $service), logger: $logger, lifetime: $this->lifetime());

			$this->assertSame(
				expected: ['ok' => false, 'status' => 503, 'error' => 'drafts_unavailable'],
				actual: $drafts->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '')
			);
		}
	}//end testAFailureWithoutARefusalStatusIs503()

	/**
	 * A resume that fails for another reason than 404 is logged and reads as nothing.
	 *
	 * @return void
	 */
	public function testAResumeThatFailsIsLoggedAndReadsAsNothing(): void {
		$runs   = new JourneyRunFake(refuseWith: 500);
		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$logger->expects($this->once())->method('warning');
		$drafts = new FormRunDrafts(container: $runs->container(), logger: $logger, lifetime: $this->lifetime());

		$this->assertNull(actual: $drafts->resume(binding: self::BINDING, render: self::RENDER, code: 'code-1'));
	}//end testAResumeThatFailsIsLoggedAndReadsAsNothing()

	/**
	 * A run service answering no run reads as nothing.
	 *
	 * @return void
	 */
	public function testAResumeAnsweringNoRunReadsAsNothing(): void {
		$service = new class {
			public function resume(string $journeyId, ?string $runId, ?string $token, $submitter): ?array {
				return null;
			}
		};

		$this->assertNull(actual: $this->drafts(container: $this->containerOf(service: $service))->own(binding: self::BINDING, render: self::RENDER, subjectRef: 'bsn:999993653'));
	}//end testAResumeAnsweringNoRunReadsAsNothing()

	/**
	 * A subject reference an owner cannot carry, or a container answering no service, saves nothing.
	 *
	 * @return void
	 */
	public function testAnUnownableSubjectOrNoServiceIsUnavailable(): void {
		$runs = new JourneyRunFake();

		$this->assertSame(expected: 503, actual: $this->drafts(container: $runs->container())->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: "bsn:\x01")['status']);
		$this->assertSame(expected: [], actual: $runs->saves);
		$this->assertSame(expected: 503, actual: $this->drafts(container: $this->containerOf(service: 'not-a-service'))->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '')['status']);
	}//end testAnUnownableSubjectOrNoServiceIsUnavailable()
}//end class
