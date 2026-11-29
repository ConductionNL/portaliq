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
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use DateTime;
use DateTimeImmutable;
use OCA\Portaliq\Service\Intake\FormRunDrafts;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\JourneyRunFake;
use OCP\AppFramework\Utility\ITimeFactory;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * Saving keeps the visible answers as the binding's journey run, and only
 * its owner, or the holder of its code, reads them back.
 *
 * @covers \OCA\Portaliq\Service\Intake\FormRunDrafts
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
		$schemas = $this->createMock(originalClassName: PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn($schema);
		$time = $this->createMock(originalClassName: ITimeFactory::class);
		$time->method('getDateTime')->willReturn(new DateTime('2026-11-29T10:00:00+00:00'));

		return new FormRunDrafts(container: $container, logger: new NullLogger(), schemas: $schemas, time: $time);
	}//end drafts()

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

		$this->assertSame(['kind' => 'cat'], $runs->saves[0]['answers']);
		$this->assertSame([], $runs->committed);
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
		$second = $drafts->save(binding: self::BINDING, render: self::RENDER, answers: ['kind' => 'dog', 'pet' => 'Rex'], subjectRef: 'bsn:999993653', code: 'ignored');

		$this->assertTrue($first['ok']);
		$this->assertArrayNotHasKey('code', $first);
		$this->assertArrayNotHasKey('code', $second);
		$this->assertCount(1, $runs->runs);
		$this->assertSame('portal:bsn:999993653', $runs->saves[1]['owner']);
		$this->assertSame('run-1', $runs->saves[1]['draftId']);
		$this->assertNull($runs->saves[1]['token']);
		$this->assertSame(['kind' => 'dog', 'pet' => 'Rex'], $drafts->own(binding: self::BINDING, render: self::RENDER, subjectRef: 'bsn:999993653')['answers']);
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

		$this->assertSame('code-1', $first['code']);
		$this->assertArrayNotHasKey('code', $second);
		$this->assertCount(1, $runs->runs);
		$this->assertSame(['kind' => 'dog'], $drafts->resume(binding: self::BINDING, render: self::RENDER, code: 'code-1')['answers']);
	}//end testAnAnonymousSaveGetsItsCodeOnce()

	/**
	 * A code that opens no run never becomes the new run's credential.
	 *
	 * @return void
	 */
	public function testAnUnknownCodeIsNotTakenAsANewRunsCode(): void {
		$runs  = new JourneyRunFake();
		$saved = $this->drafts(container: $runs->container())->save(binding: self::BINDING, render: self::RENDER, answers: ['kind' => 'cat'], subjectRef: '', code: 'guessed');

		$this->assertSame('code-1', $saved['code']);
		$this->assertSame(JourneyRunFake::tokenOwner(token: 'code-1'), $runs->saves[0]['owner']);
		$this->assertNull($runs->saves[0]['draftId']);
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

		$this->assertNull($drafts->resume(binding: self::BINDING, render: self::RENDER, code: 'nope'));
		$this->assertNull($drafts->resume(binding: self::BINDING, render: self::RENDER, code: '  '));
		$this->assertNull($drafts->resume(binding: $other, render: self::RENDER, code: $code));
		$this->assertNull($drafts->own(binding: self::BINDING, render: self::RENDER, subjectRef: ''));
	}//end testEveryMissOnResumeIsNull()

	/**
	 * The kept-until date follows the destination's draft lifetime, 30 days when it says nothing.
	 *
	 * @return void
	 */
	public function testTheKeptUntilDateFollowsTheDestinationsDraftLifetime(): void {
		$runs  = new JourneyRunFake();
		$saved = new DateTimeImmutable('2026-11-29T10:00:00+00:00');

		$this->assertSame('2026-12-29', $this->drafts(container: $runs->container())->keptUntil(binding: self::BINDING, savedAt: $saved));
		$this->assertSame('2026-12-06', $this->drafts(container: $runs->container(), schema: ['configuration' => ['draftLifetimeDays' => 7]])->keptUntil(binding: self::BINDING, savedAt: $saved));
		$this->assertNull($this->drafts(container: $runs->container(), schema: ['configuration' => ['draftLifetimeDays' => false]])->keptUntil(binding: self::BINDING, savedAt: $saved));
		$this->assertSame('2026-12-29', $this->drafts(container: $runs->container())->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '')['keptUntil']);
	}//end testTheKeptUntilDateFollowsTheDestinationsDraftLifetime()

	/**
	 * A binding without a journey keeps no drafts; without OpenRegister nothing is saved.
	 *
	 * @return void
	 */
	public function testWithoutAJourneyOrOpenRegisterNothingIsSaved(): void {
		$runs    = new JourneyRunFake();
		$noRuns  = $this->createMock(originalClassName: ContainerInterface::class);
		$noRuns->method('get')->willThrowException(new RuntimeException('absent'));
		$unbound = ['journeyRef' => ''] + self::BINDING;

		$this->assertFalse($this->drafts(container: $runs->container())->offered(binding: $unbound));
		$this->assertSame(409, $this->drafts(container: $runs->container())->save(binding: $unbound, render: self::RENDER, answers: [], subjectRef: '')['status']);
		$this->assertSame(503, $this->drafts(container: $noRuns)->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '')['status']);
		$this->assertNull($this->drafts(container: $noRuns)->resume(binding: self::BINDING, render: self::RENDER, code: 'code-1'));
	}//end testWithoutAJourneyOrOpenRegisterNothingIsSaved()

	/**
	 * OpenRegister's refusal keeps its status; anything else is 503.
	 *
	 * @return void
	 */
	public function testARefusalKeepsItsStatus(): void {
		$signIn = new JourneyRunFake(refuseWith: 401);

		$this->assertSame(
			['ok' => false, 'status' => 401, 'error' => 'draft_refused'],
			$this->drafts(container: $signIn->container())->save(binding: self::BINDING, render: self::RENDER, answers: [], subjectRef: '')
		);
	}//end testARefusalKeepsItsStatus()
}//end class
