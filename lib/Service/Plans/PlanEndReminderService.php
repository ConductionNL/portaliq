<?php

/**
 * Portaliq Plan End Reminder Service
 *
 * Tells everyone in a plan, once per end date, that the plan is nearly over
 * and still has open actions.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Plans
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t05
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Plans;

use DateTimeImmutable;
use DateTimeZone;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindTarget;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\PlanEndReminderServiceInterface;
use OCA\Portaliq\Service\PagedObjectReads;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\RowAsArray;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Runs from the daily job. Every running plan 14 days or less from its end date
 * with open actions and no reminder for that date sends one portal message to
 * each participant, then records it on the plan; changing the end date clears
 * the record, so a new date earns a new reminder.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md#requirement-a-plan-near-its-end-date-asks-for-action-req-spl-004
 */
class PlanEndReminderService implements PlanEndReminderServiceInterface {
	use RowAsArray;
	use PagedObjectReads;

	public const RULE_KEY = 'plan-ending';

	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	private const REGISTER = 'portaliq';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister's ObjectService.
	 * @param LoggerInterface $logger The logger.
	 * @param PlanRules $rules The rules that say when a plan is near its end.
	 * @param PlanEndingMailer|null $mail Mails each participant beside the portal message.
	 * @param PortalAccountService|null $accounts Tells a withdrawn participant apart.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly PlanRules $rules = new PlanRules(),
		private readonly ?PlanEndingMailer $mail = null,
		private readonly ?PortalAccountService $accounts = null,
	) {
	}//end __construct()

	/**
	 * Send every plan reminder due today.
	 *
	 * @param string|null $today Today, `Y-m-d`; defaults to the clock in Amsterdam.
	 *
	 * @return int How many plans were reminded.
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t05
	 */
	public function remindDue(?string $today = null): int {
		$today ??= (new DateTimeImmutable('now', new DateTimeZone('Europe/Amsterdam')))->format('Y-m-d');
		try {
			$objectService = $this->container->get(self::OBJECT_SERVICE);
			$plans = $this->readEveryPage(
				objectService: $objectService,
				register: self::REGISTER,
				schema: 'portalPlan',
				filters: ['status' => 'running']
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: plan reminders not read', ['reason' => $e->getMessage()]);
			return 0;
		}

		return $this->remindPlans(objectService: $objectService, plans: $plans, today: $today);
	}//end remindDue()

	/**
	 * Remind every running plan that is due.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param mixed  $plans         The running plans as read.
	 * @param string $today         Today, `Y-m-d`.
	 *
	 * @return int How many plans were reminded.
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t05
	 */
	private function remindPlans(object $objectService, mixed $plans, string $today): int {
		$sent = 0;
		if (is_array($plans) === false) {
			return 0;
		}

		foreach ($plans as $row) {
			if ($this->remindPlan(objectService: $objectService, row: $row, today: $today) === true) {
				$sent++;
			}
		}

		return $sent;
	}//end remindPlans()

	/**
	 * Remind one plan when it needs action and its reminder is due.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param mixed  $row           The plan row.
	 * @param string $today         Today, `Y-m-d`.
	 *
	 * @return bool True when the plan was reminded.
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t05
	 */
	private function remindPlan(object $objectService, mixed $row, string $today): bool {
		$plan = $this->asArray(row: $row);
		$id   = $this->idOf(row: $plan);
		if ($id === '' || $this->rules->needsAction(plan: $plan, openActions: 1, today: $today) === false) {
			return false;
		}

		$open = $this->openActions(objectService: $objectService, planId: $id);
		if ($open === 0 || $this->rules->reminderDue(plan: $plan, openActions: $open, today: $today) === false) {
			return false;
		}

		return $this->remind(objectService: $objectService, plan: $plan, id: $id, open: $open, today: $today);
	}//end remindPlan()

	/**
	 * How many of a plan's actions are not done.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param string $planId The plan.
	 *
	 * @return int
	 */
	private function openActions(object $objectService, string $planId): int {
		try {
			$rows = $this->readEveryPage(
				objectService: $objectService,
				register: self::REGISTER,
				schema: 'portalAction',
				filters: ['plan' => $planId]
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: plan actions not read', ['reason' => $e->getMessage()]);
			return 0;
		}

		$open = 0;
		if (is_array($rows) === false) {
			return 0;
		}

		foreach ($rows as $row) {
			if ($this->isOpenAction(action: $this->asArray(row: $row), planId: $planId) === true) {
				$open++;
			}
		}

		return $open;
	}//end openActions()

	/**
	 * Whether an action belongs to the plan and is not done.
	 *
	 * @param array<string, mixed> $action The action row.
	 * @param string               $planId The plan.
	 *
	 * @return bool
	 */
	private function isOpenAction(array $action, string $planId): bool {
		return ($action['plan'] ?? '') === $planId && ($action['status'] ?? '') !== 'done';
	}//end isOpenAction()

	/**
	 * A row's identifier.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string
	 */
	private function idOf(array $row): string {
		return (string)($row['uuid'] ?? $row['id'] ?? ($row['@self']['uuid'] ?? ($row['@self']['id'] ?? '')));
	}//end idOf()

	/**
	 * The people a reminder may reach: every non-empty reference whose
	 * account was not withdrawn (void). A skip is logged with the account id only.
	 *
	 * @param array<int, string> $people The plan's owner and participants.
	 *
	 * @return array<int, string>
	 */
	private function reachable(array $people): array {
		$reachable = [];
		foreach (array_filter($people) as $ref) {
			$account = $this->accounts?->findBySubjectRef(subjectRef: $ref);
			if (($account['status'] ?? '') === PortalAccountService::STATUS_VOID) {
				$this->logger->info('Portaliq: no plan end reminder to a withdrawn account', ['account' => (string)($account['id'] ?? '')]);
				continue;
			}

			$reachable[] = $ref;
		}

		return $reachable;
	}//end reachable()

	/**
	 * Write one message per person, then record the reminder on the plan. The
	 * record comes last and only after every message exists, so a failure
	 * sends the reminder again rather than losing it.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param array<string, mixed> $plan The plan row.
	 * @param string $id The plan's id.
	 * @param int $open How many actions are open.
	 * @param string $today Today, `Y-m-d`.
	 *
	 * @return bool
	 */
	private function remind(object $objectService, array $plan, string $id, int $open, string $today): bool {
		$end     = substr((string)$plan['endDate'], 0, 10);
		$left    = $this->rules->daysLeft(endDate: $end, today: $today);
		$members = array_filter((array)($plan['participants'] ?? []), 'is_string');
		$people  = array_values(array_unique(array_merge([(string)($plan['owner'] ?? '')], $members)));
		try {
			foreach ($this->reachable(people: $people) as $ref) {
				$this->notify(objectService: $objectService, message: ['subjectRef' => $ref] + $this->message(plan: $plan, due: compact('end', 'left', 'open')));
			}

			$objectService->saveObject(
				object: ['endReminderSentAt' => gmdate('c')],
				options: new ObjectSaveOptions(
					target: new ObjectFindTarget(register: self::REGISTER, schema: 'portalPlan'),
					uuid: $id
				),
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: plan reminder failed', ['reason' => $e->getMessage()]);
			return false;
		}

		return true;
	}//end remind()

	/**
	 * The reminder text of a plan, the same for every person it goes to.
	 *
	 * @param array<string, mixed>                       $plan The plan row.
	 * @param array{end: string, left: int, open: int} $due  The end date (`Y-m-d`), the days left and the open actions.
	 *
	 * @return array<string, int|string> The organisation, subject, body, plan title, endDate and open count.
	 */
	private function message(array $plan, array $due): array {
		$title = (string)($plan['title'] ?? '');
		return [
			'organisation' => (string)($plan['organisation'] ?? ''),
			'subject' => 'Het plan ' . $title . ' loopt over ' . (string)$due['left'] . ' dagen af',
			'body' => 'Het plan "' . $title . '" eindigt op ' . $due['end'] . '. Er staan nog ' . $due['open'] . ' acties open.',
			'plan' => $title,
			'endDate' => $due['end'],
			'open' => $due['open'],
		];
	}//end message()

	/**
	 * Write one person's reminder message and send the mail.
	 *
	 * @param object                    $objectService OpenRegister's ObjectService.
	 * @param array<string, int|string> $message       The person's subjectRef plus the plan's reminder text (see message()).
	 *
	 * @return void
	 */
	private function notify(object $objectService, array $message): void {
		$objectService->saveObject(
			object: array_intersect_key($message, array_flip(['subjectRef', 'organisation', 'subject', 'body']))
				+ ['read' => false, 'receivedAt' => gmdate('c'), 'ruleKey' => self::RULE_KEY],
			options: new ObjectSaveOptions(target: new ObjectFindTarget(register: self::REGISTER, schema: 'portalMessage')),
			_rbac: false,
			_multitenancy: false
		);
		[$ref, $org, $plan, $end, $open] = [$message['subjectRef'], $message['organisation'], $message['plan'], $message['endDate'], $message['open']];
		$this->mail?->send(subjectRef: (string)$ref, organisation: (string)$org, plan: (string)$plan, endDate: (string)$end, open: (int)$open);
	}//end notify()
}//end class
