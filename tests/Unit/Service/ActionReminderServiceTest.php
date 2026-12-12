<?php

/**
 * The reminder three days before an action's end date, sent once
 * (personal-action-list).
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-11-25-personal-action-list/specs/resident-actions/spec.md#requirement-the-assignee-gets-a-reminder-before-the-end-date-req-ral-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\BackgroundJob\ActionReminderJob;
use OCA\Portaliq\Service\ActionDueMailer;
use OCA\Portaliq\Service\ActionReminderService;
use OCA\Portaliq\Service\PortalAccountService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;

class ActionReminderServiceTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * A service over a store holding the given actions, and the store.
	 *
	 * @param array<int, array<string, mixed>> $actions The stored actions.
	 *
	 * @return array{0: ActionReminderService, 1: object}
	 */
	private function service(array $actions, ?PortalAccountService $accounts = null, ?ActionDueMailer $mail = null): array {
		$store = new class ($actions) {
			/**
			 * @var array<int, array{schema: string, uuid: ?string, object: array<string, mixed>}>
			 */
			public array $saved = [];

			private string $schema = '';

			public function __construct(public array $actions) {
			}

			public function setRegister(string $register): self {
				return $this;
			}

			public function setSchema(string $schema): self {
				$this->schema = $schema;
				return $this;
			}

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				return $this->actions;
			}

			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				$register = $options->target->register;
				$schema = $options->target->schema;
				$uuid = $options->uuid;
				$this->saved[] = ['schema' => (string)$schema, 'uuid' => $uuid, 'object' => $object];
				if ($schema === 'portalAction') {
					foreach ($this->actions as $i => $action) {
						if ($action['id'] === $uuid) {
							$this->actions[$i] = $object + $action;
						}
					}
				}

				return $object;
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(static fn (string $id) => ($id === self::OS) ? $store : throw new RuntimeException('no service'));

		$service = new ActionReminderService(
			container: $container,
			logger: $this->createMock(originalClassName: LoggerInterface::class),
			accounts: $accounts,
			mail: $mail
		);

		return [$service, $store];
	}

	private static function action(array $extra = []): array {
		return $extra + ['id' => 'a1', 'owner' => 'sanne', 'assignee' => 'sanne', 'organisation' => 'gemeente-x', 'title' => 'Bankafschriften uploaden', 'status' => 'todo', 'endDate' => '2026-10-14'];
	}

	public function testOnlyAnOpenActionThreeDaysAheadIsDue(): void {
		$this->assertTrue(ActionReminderService::isDue(self::action(), '2026-10-11'));
		$this->assertTrue(ActionReminderService::isDue(self::action(['status' => 'doing', 'endDate' => '2026-10-14T00:00:00+02:00']), '2026-10-11'));
		$this->assertFalse(ActionReminderService::isDue(self::action(), '2026-10-12'), 'two days ahead is not three');
		$this->assertFalse(ActionReminderService::isDue(self::action(), '2026-10-10'));
		$this->assertFalse(ActionReminderService::isDue(self::action(['status' => 'done']), '2026-10-11'));
		$this->assertFalse(ActionReminderService::isDue(self::action(['endDate' => '']), '2026-10-11'));
		$this->assertFalse(ActionReminderService::isDue(self::action(['assignee' => '']), '2026-10-11'));
		$this->assertFalse(ActionReminderService::isDue(self::action(), 'not a day'));
	}

	public function testExactlyOneReminderForTheSameEndDate(): void {
		[$service, $store] = $this->service([self::action()]);

		$this->assertSame(0, $service->remindDue('2026-10-10'));
		$this->assertSame(1, $service->remindDue('2026-10-11'));
		$this->assertSame(0, $service->remindDue('2026-10-11'), 'a second run the same day sends nothing');
		$this->assertSame(0, $service->remindDue('2026-10-12'));

		$messages = array_values(array_filter($store->saved, static fn (array $s): bool => $s['schema'] === 'portalMessage'));
		$this->assertCount(1, $messages);
		$this->assertSame('sanne', $messages[0]['object']['subjectRef']);
		$this->assertSame('Uw actie Bankafschriften uploaden loopt bijna af', $messages[0]['object']['subject']);
		$this->assertSame('action-due', $messages[0]['object']['ruleKey']);
		$this->assertSame('2026-10-14', $store->actions[0]['reminderForEndDate']);
	}

	/**
	 * Beside the portal message, the assignee gets one mail with the action
	 * and its end date, and no second one for the same end date.
	 *
	 * @return void
	 */
	public function testTheAssigneeIsMailedOnceBesideTheMessage(): void {
		$mail = $this->createMock(originalClassName: ActionDueMailer::class);
		$mail->expects($this->once())->method('send')->with('mark', 'gemeente-x', 'Bankafschriften uploaden', '2026-10-14')->willReturn(true);
		[$service] = $this->service(actions: [self::action(extra: ['assignee' => 'mark', 'endDate' => '2026-10-14T00:00:00+02:00'])], mail: $mail);

		$this->assertSame(expected: 1, actual: $service->remindDue(today: '2026-10-11'));
		$this->assertSame(expected: 0, actual: $service->remindDue(today: '2026-10-11'));
	}//end testTheAssigneeIsMailedOnceBesideTheMessage()

	/**
	 * A mail that does not leave still records the reminder: the portal
	 * message is the reminder, the mail is its copy.
	 *
	 * @return void
	 */
	public function testAFailedMailStillRecordsTheReminder(): void {
		$mail = $this->createMock(originalClassName: ActionDueMailer::class);
		$mail->method('send')->willReturn(false);
		[$service, $store] = $this->service(actions: [self::action()], mail: $mail);

		$this->assertSame(expected: 1, actual: $service->remindDue(today: '2026-10-11'));
		$this->assertSame(expected: '2026-10-14', actual: $store->actions[0]['reminderForEndDate']);
	}//end testAFailedMailStillRecordsTheReminder()

	/**
	 * A withdrawn assignee is not mailed either.
	 *
	 * @return void
	 */
	public function testAWithdrawnAssigneeIsNotMailed(): void {
		$accounts = $this->createMock(originalClassName: PortalAccountService::class);
		$accounts->method('findBySubjectRef')->willReturn(['id' => 'account-sanne', 'status' => 'void']);
		$mail = $this->createMock(originalClassName: ActionDueMailer::class);
		$mail->expects($this->never())->method('send');
		[$service] = $this->service(actions: [self::action()], accounts: $accounts, mail: $mail);

		$this->assertSame(expected: 0, actual: $service->remindDue(today: '2026-10-11'));
	}//end testAWithdrawnAssigneeIsNotMailed()

	public function testAChangedEndDateEarnsANewReminder(): void {
		[$service, $store] = $this->service([self::action(['reminderForEndDate' => '2026-10-14', 'reminderSentAt' => '2026-10-11T07:00:00+00:00'])]);

		$this->assertSame(0, $service->remindDue('2026-10-11'));

		$store->actions[0]['endDate'] = '2026-10-20';
		$this->assertSame(1, $service->remindDue('2026-10-17'));
	}

	public function testTheReminderGoesToTheAssigneeNotTheOwner(): void {
		[$service, $store] = $this->service([self::action(['assignee' => 'mark'])]);

		$service->remindDue('2026-10-11');

		$this->assertSame('mark', $store->saved[0]['object']['subjectRef']);
	}

	/**
	 * A withdrawn (void) assignee gets no inbox reminder, and the action is
	 * not marked reminded.
	 *
	 * @return void
	 */
	public function testAWithdrawnAssigneeGetsNoReminder(): void {
		$accounts = $this->createMock(originalClassName: PortalAccountService::class);
		$accounts->method('findBySubjectRef')->willReturnCallback(
			static fn (string $subjectRef): array => match ($subjectRef) {
				'mark' => ['id' => 'account-mark', 'subjectRef' => 'mark', 'status' => 'void'],
				default => ['id' => 'account-'.$subjectRef, 'subjectRef' => $subjectRef, 'status' => 'active'],
			}
		);
		$actions = [self::action(extra: ['assignee' => 'mark']), self::action(extra: ['id' => 'a2'])];
		[$service, $store] = $this->service(actions: $actions, accounts: $accounts);

		$this->assertSame(expected: 1, actual: $service->remindDue(today: '2026-10-11'));
		$messages = array_values(array_filter($store->saved, static fn (array $s): bool => $s['schema'] === 'portalMessage'));
		$this->assertSame(expected: ['sanne'], actual: array_column(array_column($messages, 'object'), 'subjectRef'));
		$this->assertArrayNotHasKey(key: 'reminderForEndDate', array: $store->actions[0]);
	}//end testAWithdrawnAssigneeGetsNoReminder()

	public function testTheJobRunsTheService(): void {
		$this->assertTrue(is_subclass_of(ActionReminderJob::class, \OCP\BackgroundJob\TimedJob::class));
		$info = (string)file_get_contents(__DIR__ . '/../../../appinfo/info.xml');
		$this->assertStringContainsString('OCA\Portaliq\BackgroundJob\ActionReminderJob', $info, 'the job is registered');
	}

	/**
	 * An unreadable action list, an action without an id and a failed save
	 * each send nothing and say why in the log.
	 *
	 * @return void
	 */
	public function testUnreadableOrUnsavableActionsSendNothing(): void {
		$none = $this->createMock(ContainerInterface::class);
		$none->method('get')->willThrowException(new RuntimeException('no OpenRegister'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq: action reminders not read', ['reason' => 'no OpenRegister']);
		$this->assertSame(0, (new ActionReminderService(container: $none, logger: $logger))->remindDue('2026-10-11'));

		$this->assertSame(0, $this->failingService(rows: null)->remindDue('2026-10-11'), 'a read that answers no rows');

		$withoutId = self::action();
		unset($withoutId['id']);
		$this->assertSame(0, $this->failingService(rows: [$withoutId])->remindDue('2026-10-11'));

		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq: action reminder failed', ['reason' => 'locked']);
		$this->assertSame(0, $this->failingService(rows: [self::action()], logger: $logger)->remindDue('2026-10-11'));
	}//end testUnreadableOrUnsavableActionsSendNothing()

	/**
	 * A service over a store that answers these rows and refuses every save.
	 *
	 * @param array<int, array<string, mixed>>|null $rows   What findAll answers.
	 * @param LoggerInterface|null                  $logger The logger.
	 *
	 * @return ActionReminderService
	 */
	private function failingService(?array $rows, ?LoggerInterface $logger = null): ActionReminderService {
		$store = new class ($rows) {
			public function __construct(private ?array $rows) {
			}

			public function setRegister(string $register): self {
				return $this;
			}

			public function setSchema(string $schema): self {
				return $this;
			}

			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): ?array {
				return $this->rows;
			}

			public function saveObject(array $object, ObjectSaveOptions $options = new ObjectSaveOptions(), bool $_rbac = true, bool $_multitenancy = true): array {
				throw new RuntimeException('locked');
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($store);

		return new ActionReminderService(container: $container, logger: ($logger ?? $this->createMock(LoggerInterface::class)));
	}//end failingService()
}
