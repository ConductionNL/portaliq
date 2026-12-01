<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Plans;

use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Plans\PlanRules;
use OCA\Portaliq\Service\Plans\PlanViews;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The shapes a plan, its note and its actions take for the portal.
 */
#[CoversClass(PlanViews::class)]
#[UsesClass(PlanRules::class)]
class PlanViewsTest extends TestCase {
	/**
	 * Build the views over an account lookup that knows two people.
	 *
	 * @return PlanViews
	 */
	private function views(): PlanViews {
		$accounts = $this->createMock(PortalAccountLookup::class);
		$accounts->method('bySubjectRef')->willReturnCallback(
			static fn (string $ref): ?array => (['owner' => ['displayName' => 'Olga'], 'p1' => ['displayName' => 'Piet']][$ref] ?? null)
		);

		return new PlanViews($accounts);
	}//end views()

	/**
	 * A withdrawn (void) account names nobody; a live one still does.
	 *
	 * @return void
	 */
	public function testAWithdrawnAccountNamesNobody(): void {
		$accounts = $this->createMock(PortalAccountLookup::class);
		$accounts->method('bySubjectRef')->willReturnCallback(
			static fn (string $ref): ?array => (['owner' => ['displayName' => 'Olga', 'status' => 'active'], 'p1' => ['displayName' => 'Piet', 'status' => 'void']][$ref] ?? null)
		);
		$views = new PlanViews($accounts);

		$this->assertSame('', $views->nameOf('p1'));
		$this->assertSame('Olga', $views->nameOf('owner'));
		$card = $views->card(['id' => 'pl1', 'owner' => 'owner'], ['p1'], [], ['subjectRef' => 'owner'], '2026-05-10');
		$this->assertSame(['Olga', ''], array_column($card['participants'], 'displayName'));
	}//end testAWithdrawnAccountNamesNobody()

	/**
	 * A card counts actions, names people and marks the viewer's role.
	 *
	 * @return void
	 */
	public function testCardAsParticipant(): void {
		$plan    = ['id' => 'pl1', 'title' => 'T', 'goal' => 'G', 'owner' => 'owner', 'endDate' => '2026-05-20T00:00:00+00:00'];
		$actions = [['status' => 'done'], ['status' => 'todo'], ['status' => 'todo']];

		$card = $this->views()->card($plan, ['p1'], $actions, ['subjectRef' => 'p1'], '2026-05-10');

		$this->assertSame('pl1', $card['id']);
		$this->assertSame('2026-05-20', $card['endDate']);
		$this->assertSame(10, $card['daysLeft']);
		$this->assertSame('participant', $card['role']);
		$this->assertSame('Olga', $card['sharedBy']);
		$this->assertSame([1, 2, 3], [$card['doneActions'], $card['openActions'], $card['totalActions']]);
		$this->assertSame([['ref' => 'owner', 'displayName' => 'Olga', 'isOwner' => true], ['ref' => 'p1', 'displayName' => 'Piet', 'isOwner' => false]], $card['participants']);
	}//end testCardAsParticipant()

	/**
	 * The owner sees no sharedBy.
	 *
	 * @return void
	 */
	public function testCardAsOwner(): void {
		$card = $this->views()->card(['id' => 'pl1', 'owner' => 'owner', 'status' => 'done'], [], [], ['subjectRef' => 'owner'], '2026-05-10');

		$this->assertSame('owner', $card['role']);
		$this->assertSame('', $card['sharedBy']);
		$this->assertSame('done', $card['state']);
		$this->assertNull($card['daysLeft']);
	}//end testCardAsOwner()

	/**
	 * Notes name their editor; actions default sensibly.
	 *
	 * @return void
	 */
	public function testNoteAndAction(): void {
		$v = $this->views();

		$this->assertSame(['text' => 'hi', 'editedBy' => 'Piet', 'editedAt' => 'now'], $v->note(['note' => ['text' => 'hi', 'editedBy' => 'p1', 'editedAt' => 'now']]));
		$this->assertSame(['text' => '', 'editedBy' => '', 'editedAt' => ''], $v->note(['note' => 'bad']));

		$action = $v->action(['id' => 'a1', 'title' => 'T', 'assignee' => 'p1', 'endDate' => '2026-06-01T10:00']);
		$this->assertSame('once', $action['kind']);
		$this->assertSame('todo', $action['status']);
		$this->assertSame('2026-06-01', $action['endDate']);
		$this->assertSame('Piet', $action['assigneeName']);
		$this->assertSame('', $v->nameOf(''));
		$this->assertSame('', $v->nameOf('stranger'));
	}//end testNoteAndAction()
	/**
	 * Each file shows its newest version, with the earlier ones under it.
	 *
	 * @return void
	 */
	public function testFilesGroupVersions(): void {
		$files = [
			['id' => 'f1', 'name' => 'Budget.pdf', 'series' => 'f1', 'version' => 1, 'addedBy' => 'owner', 'addedAt' => 'a'],
			['id' => 'f2', 'name' => 'Brief.pdf', 'series' => 'f2', 'version' => 1, 'addedBy' => 'p1', 'addedAt' => 'b'],
			['id' => 'f3', 'name' => 'Budget.pdf', 'series' => 'f1', 'version' => 2, 'addedBy' => 'p1', 'addedAt' => 'c', 'size' => 188416],
		];

		$view = $this->views()->files($files);

		$this->assertSame(['f1', 'f2'], array_column($view, 'series'));
		$this->assertSame(
			expected: ['id' => 'f3', 'name' => 'Budget.pdf', 'version' => 2, 'addedBy' => 'Piet', 'addedAt' => 'c', 'size' => 188416],
			actual: $view[0]['current']
		);
		$this->assertSame(expected: 0, actual: $view[0]['earlier'][0]['size'], message: 'a file stored before sizes were kept has none');
		$this->assertSame(['f1'], array_column($view[0]['earlier'], 'id'));
		$this->assertSame([], $view[1]['earlier']);
		$this->assertSame([], $this->views()->files([]));
	}//end testFilesGroupVersions()

	/**
	 * The line under the title: when the plan was made, and its newest
	 * stamped change with the editor's name.
	 *
	 * @return void
	 */
	public function testHistoryNamesTheNewestStampedChange(): void {
		$plan    = [
			'@self' => ['created' => '2026-09-01T09:00:00+00:00', 'updated' => '2026-10-06T10:00:02+00:00'],
			'note' => ['text' => 'n', 'editedBy' => 'owner', 'editedAt' => '2026-09-20T08:00:00+00:00'],
		];
		$actions = [
			['editedBy' => 'p1', 'editedAt' => '2026-10-06T10:00:00+00:00'],
			['title' => 'never edited'],
		];

		$this->assertSame(
			expected: ['createdAt' => '2026-09-01T09:00:00+00:00', 'changedAt' => '2026-10-06T10:00:00+00:00', 'changedBy' => 'Piet'],
			actual: $this->views()->history(plan: $plan, actions: $actions)
		);
	}//end testHistoryNamesTheNewestStampedChange()

	/**
	 * A later change of the row alone (the goal, the end date) names nobody;
	 * a plan without any time gives empty fields.
	 *
	 * @return void
	 */
	public function testHistoryOfTheRowAloneNamesNobody(): void {
		$plan = [
			'@self' => ['created' => '2026-09-01T09:00:00+00:00', 'updated' => '2026-10-08T12:00:00+00:00'],
			'note' => ['editedBy' => 'owner', 'editedAt' => '2026-09-20T08:00:00+00:00'],
		];

		$this->assertSame(
			expected: ['createdAt' => '2026-09-01T09:00:00+00:00', 'changedAt' => '2026-10-08T12:00:00+00:00', 'changedBy' => ''],
			actual: $this->views()->history(plan: $plan, actions: [])
		);
		$this->assertSame(
			expected: ['createdAt' => '', 'changedAt' => '', 'changedBy' => ''],
			actual: $this->views()->history(plan: ['note' => 'not a note'], actions: [['editedAt' => 'never']])
		);
	}//end testHistoryOfTheRowAloneNamesNobody()

	/**
	 * A participant shows how the viewer knows them; a stranger shows nothing.
	 *
	 * @return void
	 */
	public function testParticipantsCarryTheViewersContactLine(): void {
		$people = [
			['ref' => 'owner', 'displayName' => 'Olga', 'isOwner' => true],
			['ref' => 'p1', 'displayName' => 'Piet', 'isOwner' => false],
		];
		$known  = [['id' => 'c1', 'ref' => 'p1', 'displayName' => 'Piet', 'role' => 'begeleider', 'line' => 'Gemeente Zuiddrecht']];

		$this->assertSame(
			expected: [
				['ref' => 'owner', 'displayName' => 'Olga', 'isOwner' => true, 'role' => '', 'line' => '', 'contactId' => ''],
				[
					'ref'         => 'p1',
					'displayName' => 'Piet',
					'isOwner'     => false,
					'role'        => 'begeleider',
					'line'        => 'Gemeente Zuiddrecht',
					'contactId'   => 'c1',
				],
			],
			actual: $this->views()->withContactLines(participants: $people, contacts: $known)
		);
	}//end testParticipantsCarryTheViewersContactLine()

	/**
	 * The viewer's open actions due within a week, overdue ones included.
	 *
	 * @return void
	 */
	public function testMineThisWeekCountsTheViewersOpenActionsDueWithinAWeek(): void {
		$actions = [
			['assignee' => 'p1', 'status' => 'todo', 'endDate' => '2026-10-08T00:00:00+00:00'],
			['assignee' => 'p1', 'status' => 'busy', 'endDate' => '2026-10-01'],
			['assignee' => 'p1', 'status' => 'todo', 'endDate' => '2026-10-15'],
			['assignee' => 'p1', 'status' => 'done', 'endDate' => '2026-10-06'],
			['assignee' => 'owner', 'status' => 'todo', 'endDate' => '2026-10-06'],
			['assignee' => 'p1', 'status' => 'todo', 'endDate' => ''],
		];

		$this->assertSame(expected: 2, actual: $this->views()->mineThisWeek(actions: $actions, viewer: 'p1', today: '2026-10-05'));
		$this->assertSame(expected: 0, actual: $this->views()->mineThisWeek(actions: $actions, viewer: '', today: '2026-10-05'));
		$card = $this->views()->card(['id' => 'pl1', 'owner' => 'owner'], ['p1'], $actions, ['subjectRef' => 'p1'], '2026-10-05');
		$this->assertSame(expected: 2, actual: $card['mineThisWeek']);
	}//end testMineThisWeekCountsTheViewersOpenActionsDueWithinAWeek()
}//end class
