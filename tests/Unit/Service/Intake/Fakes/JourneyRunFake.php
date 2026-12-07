<?php

/**
 * Portaliq Journey Run Fake
 *
 * An in-memory stand-in for OpenRegister's JourneyRunService with its owner
 * rules: an anonymous save mints a token once and is owned by the token's
 * hash, an asserted owner keeps its own runs, and every miss on resume is the
 * same 404. It never commits a write, as save() and resume() never do.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake\Fakes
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake\Fakes;

use OCA\OpenRegister\Service\Form\FormSubmitter;
use Psr\Container\ContainerInterface;
use RuntimeException;

/**
 * The run service, in memory.
 */
final class JourneyRunFake {

	/**
	 * The runs by id: `{journey, owner, answers, updatedAt}`.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public array $runs = [];

	/**
	 * Writes committed: stays empty, a save never commits one.
	 *
	 * @var array<int, mixed>
	 */
	public array $committed = [];

	/**
	 * The saves, as `{journey, step, answers, owner, draftId, token}`.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $saves = [];

	/**
	 * How many tokens were minted.
	 *
	 * @var integer
	 */
	private int $minted = 0;

	/**
	 * The fake.
	 *
	 * @param integer|null $refuseWith A status every call refuses with, or null.
	 */
	public function __construct(private readonly ?int $refuseWith = null) {
	}//end __construct()

	/**
	 * The first step.
	 *
	 * @param string        $journeyId The journey.
	 * @param FormSubmitter $submitter Who runs it.
	 *
	 * @return array{journey: string, step: string, fields: list<string>}
	 */
	public function start(string $journeyId, FormSubmitter $submitter): array {
		$this->refuseIfAsked();

		return ['journey' => $journeyId, 'step' => 'form', 'fields' => []];
	}//end start()

	/**
	 * The answers, as `{journey, step, answers, owner, draftId, key}`.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	public array $answers = [];

	/**
	 * The published journey: its body, with storage metadata.
	 *
	 * @param string        $journeyId The journey.
	 * @param FormSubmitter $submitter Who runs it.
	 *
	 * @return object A definition with a public `body`.
	 */
	public function resolve(string $journeyId, FormSubmitter $submitter): object {
		$this->refuseIfAsked();

		$body = [
			'@self' => ['register' => 'forms', 'owner' => 'admin'],
			'title' => 'Aanvraag',
			'steps' => [['id' => 'form', 'writes' => [['as' => 'application']]], ['id' => 'pay', 'type' => 'payment', 'provider' => 'shillinq']],
		];

		return new class($journeyId, $body) {
			/**
			 * A definition with a public id and body.
			 *
			 * @param string               $id   The journey.
			 * @param array<string, mixed> $body The body.
			 */
			public function __construct(public string $id, public array $body) {
			}

			/**
			 * The writes of a step.
			 *
			 * @param string $stepId The step.
			 *
			 * @return list<array<string, mixed>>
			 */
			public function writesOf(string $stepId): array {
				foreach ($this->body['steps'] as $step) {
					if ($step['id'] === $stepId) {
						return ($step['writes'] ?? []);
					}
				}

				return [];
			}
		};
	}//end resolve()

	/**
	 * Answer a step: recorded, and committed as one written object.
	 *
	 * @param string               $journeyId      The journey.
	 * @param string               $stepId         The step.
	 * @param array<string, mixed> $answers        The answers.
	 * @param FormSubmitter        $submitter      Who runs it.
	 * @param string|null          $idempotencyKey The key.
	 *
	 * @return array<string, mixed>
	 */
	public function answer(string $journeyId, string $stepId, array $answers, FormSubmitter $submitter, ?string $idempotencyKey = null): array {
		$this->refuseIfAsked();
		$this->answers[] = [
			'journey' => $journeyId,
			'step' => $stepId,
			'answers' => $answers,
			'owner' => $submitter->owner?->value(),
			'draftId' => $submitter->draftId,
			'key' => $idempotencyKey,
		];

		return [
			'journey' => $journeyId,
			'step' => $stepId,
			'next' => 'pay',
			'fields' => [],
			'committed' => ['objects' => [['as' => 'application', 'id' => 'app-1', 'register' => 'r', 'schema' => 's']]],
		];
	}//end answer()

	/**
	 * Save a run: an asserted owner's, or a token's (minted on the first save).
	 *
	 * @param string               $journeyId The journey.
	 * @param string               $stepId    The step.
	 * @param array<string, mixed> $answers   The answers.
	 * @param FormSubmitter        $submitter Who runs it.
	 * @param string|null          $token     The presented token.
	 *
	 * @return array{id: string, status: string, token?: string}
	 */
	public function save(string $journeyId, string $stepId, array $answers, FormSubmitter $submitter, ?string $token = null): array {
		$this->refuseIfAsked();
		$minted = null;
		$owner  = $submitter->owner?->value();
		if ($owner === null) {
			if ($token === null) {
				$this->minted++;
				$token  = 'code-' . $this->minted;
				$minted = $token;
			}

			$owner = self::tokenOwner(token: $token);
		}

		$id = (string)($submitter->draftId ?? ('run-' . (count(value: $this->runs) + 1)));
		$this->saves[] = [
			'journey' => $journeyId,
			'step' => $stepId,
			'answers' => $answers,
			'owner' => $owner,
			'draftId' => $submitter->draftId,
			'token' => $token,
		];
		$this->runs[$id] = ['journey' => $journeyId, 'owner' => $owner, 'answers' => $answers, 'updatedAt' => '2026-11-29T10:00:00+00:00'];

		$draft = ['id' => $id, 'status' => 'draft'];
		if ($minted !== null) {
			$draft['token'] = $minted;
		}

		return $draft;
	}//end save()

	/**
	 * Resume the newest run of the token's or the asserted owner; any miss is the one 404.
	 *
	 * @param string        $journeyId The journey.
	 * @param string|null   $runId     The run, or null for the newest.
	 * @param string|null   $token     The presented token.
	 * @param FormSubmitter $submitter Who resumes it.
	 *
	 * @return array<string, mixed>
	 */
	public function resume(string $journeyId, ?string $runId, ?string $token, FormSubmitter $submitter): array {
		$this->refuseIfAsked();
		$owner = $submitter->owner?->value();
		if ($token !== null) {
			$owner = self::tokenOwner(token: $token);
		}

		foreach (array_reverse(array: $this->runs, preserve_keys: true) as $id => $run) {
			if ($owner !== null && $run['journey'] === $journeyId && $run['owner'] === $owner) {
				return ['journey' => $journeyId, 'run' => $id, 'step' => 'form', 'fields' => [], 'answers' => $run['answers'], 'updatedAt' => $run['updatedAt']];
			}
		}

		throw self::refusal(status: 404);
	}//end resume()

	/**
	 * A container that hands this fake out as OpenRegister's run service.
	 *
	 * @return ContainerInterface
	 */
	public function container(): ContainerInterface {
		return new class($this) implements ContainerInterface {
			/**
			 * @param object $fake The fake.
			 */
			public function __construct(private readonly object $fake) {
			}

			/**
			 * @param string $id The service name.
			 *
			 * @return mixed
			 */
			public function get(string $id): mixed {
				if ($id !== 'OCA\\OpenRegister\\Service\\Form\\JourneyRunService') {
					throw new RuntimeException(message: 'No ' . $id);
				}

				return $this->fake;
			}

			/**
			 * @param string $id The service name.
			 *
			 * @return bool
			 */
			public function has(string $id): bool {
				return $id === 'OCA\\OpenRegister\\Service\\Form\\JourneyRunService';
			}
		};
	}//end container()

	/**
	 * The owner a token stands for.
	 *
	 * @param string $token The token.
	 *
	 * @return string
	 */
	public static function tokenOwner(string $token): string {
		return 'journey-run:' . hash(algo: 'sha256', data: $token);
	}//end tokenOwner()

	/**
	 * Refuse every call when asked to.
	 *
	 * @return void
	 */
	private function refuseIfAsked(): void {
		if ($this->refuseWith !== null) {
			throw self::refusal(status: $this->refuseWith);
		}
	}//end refuseIfAsked()

	/**
	 * A refusal carrying its status, as OpenRegister's FormSubmitRefusedException does.
	 *
	 * @param integer $status The status.
	 *
	 * @return RuntimeException
	 */
	public static function refusal(int $status): RuntimeException {
		return new class('refused', $status) extends RuntimeException {
			/**
			 * @param string  $message The message.
			 * @param integer $status  The status.
			 */
			public function __construct(string $message, private readonly int $status) {
				parent::__construct(message: $message);
			}

			/**
			 * @return integer
			 */
			public function getStatus(): int {
				return $this->status;
			}
		};
	}//end refusal()
}//end class
