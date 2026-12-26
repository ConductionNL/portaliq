<?php

/**
 * Portaliq Plan Views (shared-plans-with-a-caseworker)
 *
 * A plan as the screen shows it.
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Plans;

use OCA\Portaliq\Service\Identity\PortalAccountLookup;

/**
 * The card of a plan, its note, its actions and the names of the people in it.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
 */
class PlanViews {
	/**
	 * Seconds a row's own update time may trail the stamp of the write that
	 * saved it and still count as that write.
	 */
	private const STAMP_SLACK = 5;

	/**
	 * Constructor.
	 *
	 * @param PortalAccountLookup $accounts Reads an account's name.
	 * @param PlanRules           $rules    The plan rules.
	 */
	public function __construct(
		private readonly PortalAccountLookup $accounts,
		private readonly PlanRules $rules = new PlanRules(),
	) {
	}//end __construct()

	/**
	 * The card of a plan: the numbers and the words of the list and the page.
	 *
	 * @param array<string, mixed> $plan The plan row.
	 * @param array<int, string> $participants The participants' subject references.
	 * @param array<int, array<string, mixed>> $actions Its actions.
	 * @param array<string, mixed> $subject The session subject.
	 * @param string $today Today, `Y-m-d`.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
	 */
	public function card(array $plan, array $participants, array $actions, array $subject, string $today): array {
		$done  = count(array_filter($actions, static fn (array $action): bool => ($action['status'] ?? '') === 'done'));
		$open  = (count($actions) - $done);
		$owner = (string)($plan['owner'] ?? '');
		$role  = $this->roleOf(owner: $owner, subject: $subject);
		$end   = substr((string)($plan['endDate'] ?? ''), 0, 10);

		return [
			'id'            => $this->rules->idOf(row: $plan),
			'title'         => (string)($plan['title'] ?? ''),
			'goal'          => (string)($plan['goal'] ?? ''),
			'endDate'       => $end,
			'daysLeft'      => $this->rules->daysLeft(endDate: $end, today: $today),
			'state'         => $this->rules->stateOf(plan: $plan, openActions: $open, today: $today),
			'role'          => $role,
			'sharedBy'      => $this->sharedBy(role: $role, owner: $owner),
			'openActions'   => $open,
			'mineThisWeek'  => $this->mineThisWeek(actions: $actions, viewer: (string)($subject['subjectRef'] ?? ''), today: $today),
			'doneActions'   => $done,
			'totalActions'  => count($actions),
			'participants'  => $this->participantNames(owner: $owner, participants: $participants),
		];
	}//end card()

	/**
	 * `owner` when the viewer owns the plan, else `participant`.
	 *
	 * @param string               $owner   The owner's subject reference.
	 * @param array<string, mixed> $subject The session subject.
	 *
	 * @return string
	 */
	private function roleOf(string $owner, array $subject): string {
		if ($owner === (string)($subject['subjectRef'] ?? '')) {
			return 'owner';
		}

		return 'participant';
	}//end roleOf()

	/**
	 * The owner's name for a viewer who does not own the plan, else ''.
	 *
	 * @param string $role  The viewer's role.
	 * @param string $owner The owner's subject reference.
	 *
	 * @return string
	 */
	private function sharedBy(string $role, string $owner): string {
		if ($role !== 'owner') {
			return $this->nameOf(ref: $owner);
		}

		return '';
	}//end sharedBy()

	/**
	 * The owner and the participants with their names.
	 *
	 * @param string             $owner        The owner's subject reference.
	 * @param array<int, string> $participants The participants' subject references.
	 *
	 * @return array<int, array{ref: string, displayName: string, isOwner: bool}>
	 */
	private function participantNames(string $owner, array $participants): array {
		$names = [];
		foreach (array_merge([$owner], $participants) as $ref) {
			$names[] = ['ref' => $ref, 'displayName' => $this->nameOf(ref: $ref), 'isOwner' => ($ref === $owner)];
		}

		return $names;
	}//end participantNames()

	/**
	 * The note of a plan with its last editor's name.
	 *
	 * @param array<string, mixed> $plan The plan row.
	 *
	 * @return array{text: string, editedBy: string, editedAt: string}
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
	 */
	public function note(array $plan): array {
		$note = $plan['note'] ?? [];
		if (is_array($note) === false) {
			$note = [];
		}

		$editor = (string)($note['editedBy'] ?? '');
		if ($editor !== '') {
			$editor = $this->nameOf(ref: $editor);
		}


		return [
			'text'     => (string)($note['text'] ?? ''),
			'editedBy' => $editor,
			'editedAt' => (string)($note['editedAt'] ?? ''),
		];
	}//end note()

	/**
	 * The open actions of the plan that are the viewer's and due within a
	 * week from today, overdue ones included (board Plannen: "Open acties 3,
	 * waarvan 1 voor u deze week").
	 *
	 * @param array<int, array<string, mixed>> $actions The plan's action rows.
	 * @param string                           $viewer  The viewer's subject reference.
	 * @param string                           $today   Today, `Y-m-d`.
	 *
	 * @return int
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
	 */
	public function mineThisWeek(array $actions, string $viewer, string $today): int {
		$limit = strtotime($today.' +7 days');
		if ($viewer === '' || $limit === false) {
			return 0;
		}

		$count = 0;
		foreach ($actions as $action) {
			$due = strtotime(substr((string)($action['endDate'] ?? ''), 0, 10));
			if (($action['status'] ?? '') !== 'done' && (string)($action['assignee'] ?? '') === $viewer && $due !== false && $due <= $limit) {
				$count++;
			}
		}

		return $count;
	}//end mineThisWeek()

	/**
	 * When the plan was made and its last change, for the line under its
	 * title (board Plan: "Gemaakt door u op 1 september 2026 · Laatst
	 * gewijzigd 6 oktober door Mark Jansen"). The last change is the newest
	 * of the plan row itself and every stamped write on the plan: the note and
	 * each action carry `editedBy` and `editedAt`. A change of the row alone
	 * names nobody, since the row keeps no editor.
	 *
	 * @param array<string, mixed>             $plan    The plan row.
	 * @param array<int, array<string, mixed>> $actions The plan's action rows.
	 *
	 * @return array{createdAt: string, changedAt: string, changedBy: string}
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
	 */
	public function history(array $plan, array $actions): array {
		$self    = (array)($plan['@self'] ?? []);
		$created = (string)($self['created'] ?? '');

		[$last, $lastTime] = $this->newestStamp(plan: $plan, actions: $actions);

		// The row's own time wins only when it is clearly later: a stamped
		// write saves the row a moment after its stamp.
		$rowAt   = (string)($self['updated'] ?? '');
		$rowTime = strtotime($rowAt);
		if ($rowTime !== false && ($lastTime === null || $rowTime > ($lastTime + self::STAMP_SLACK))) {
			$last = ['at' => $rowAt, 'by' => ''];
		}

		return [
			'createdAt' => $created,
			'changedAt' => $last['at'],
			'changedBy' => $this->nameOf(ref: $last['by']),
		];
	}//end history()

	/**
	 * The newest stamped write of a plan: its note or one of its actions.
	 *
	 * @param array<string, mixed>             $plan    The plan row.
	 * @param array<int, array<string, mixed>> $actions The plan's action rows.
	 *
	 * @return array{0: array{at: string, by: string}, 1: int|null} The stamp and its time, null when none carries a time.
	 */
	private function newestStamp(array $plan, array $actions): array {
		$last     = ['at' => '', 'by' => ''];
		$lastTime = null;
		foreach ($this->stamps(plan: $plan, actions: $actions) as $change) {
			$time = strtotime($change['at']);
			if ($time !== false && ($lastTime === null || $time > $lastTime)) {
				$last     = $change;
				$lastTime = $time;
			}
		}

		return [$last, $lastTime];
	}//end newestStamp()

	/**
	 * Every stamped write of a plan: its note first, then each action.
	 *
	 * @param array<string, mixed>             $plan    The plan row.
	 * @param array<int, array<string, mixed>> $actions The plan's action rows.
	 *
	 * @return array<int, array{at: string, by: string}>
	 */
	private function stamps(array $plan, array $actions): array {
		$note    = $plan['note'] ?? [];
		$writes  = [];
		if (is_array($note) === true) {
			$writes[] = $note;
		}

		$stamped = [];
		foreach (array_merge($writes, $actions) as $write) {
			$stamped[] = ['at' => (string)($write['editedAt'] ?? ''), 'by' => (string)($write['editedBy'] ?? '')];
		}

		return $stamped;
	}//end stamps()

	/**
	 * Each participant with how the viewer knows them (board Plan: "Mark
	 * Jansen, Begeleider, Gemeente Zuiddrecht"): the `role` and `line` of the
	 * viewer's own approved contact for that person, and its row id as
	 * `contactId` for "Stuur Mark een bericht"; '' for someone the viewer has
	 * no contact row for.
	 *
	 * @param array<int, array<string, mixed>> $participants The plan's people (card()).
	 * @param array<int, array<string, mixed>> $contacts     The viewer's approved contacts.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
	 */
	public function withContactLines(array $participants, array $contacts): array {
		$byRef = [];
		foreach ($contacts as $contact) {
			$byRef[(string)($contact['ref'] ?? '')] = $contact;
		}

		return array_map(
			static function (array $person) use ($byRef): array {
				$contact = ($byRef[(string)($person['ref'] ?? '')] ?? []);
				return $person + [
					'role'      => (string)($contact['role'] ?? ''),
					'line'      => (string)($contact['line'] ?? ''),
					'contactId' => (string)($contact['id'] ?? ''),
				];
			},
			$participants
		);
	}//end withContactLines()

	/**
	 * An action as the page shows it.
	 *
	 * @param array<string, mixed> $action The action row.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
	 */
	public function action(array $action): array {
		return [
			'id'          => $this->rules->idOf(row: $action),
			'title'       => (string)($action['title'] ?? ''),
			'description' => (string)($action['description'] ?? ''),
			'kind'        => (string)($action['kind'] ?? 'once'),
			'status'      => (string)($action['status'] ?? 'todo'),
			'endDate'     => substr((string)($action['endDate'] ?? ''), 0, 10),
			'assignee'    => (string)($action['assignee'] ?? ''),
			'assigneeName' => $this->nameOf(ref: (string)($action['assignee'] ?? '')),
			'owner'        => (string)($action['owner'] ?? ''),
			'fileName'     => (string)($action['fileName'] ?? ''),
		];
	}//end action()

	/**
	 * The files of a plan as the page shows them: one entry per file, its
	 * newest version first and the earlier versions under it, newest first.
	 *
	 * @param array<int, array<string, mixed>> $files The plan's files (PlanRules::filesOf).
	 *
	 * @return array<int, array<string, mixed>> `{series, current, earlier}` each.
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md#requirement-participants-share-the-goal-actions-note-and-file-versions-req-spl-003
	 */
	public function files(array $files): array {
		$series = [];
		foreach ($files as $file) {
			$version = [
				'id'          => (string)$file['id'],
				'name'        => (string)$file['name'],
				'version'     => (int)$file['version'],
				'addedBy'     => $this->nameOf(ref: (string)$file['addedBy']),
				'addedAt'     => (string)$file['addedAt'],
				'size'        => (int)($file['size'] ?? 0),
			];
			$series[(string)$file['series']][] = $version;
		}

		$out = [];
		foreach ($series as $key => $versions) {
			usort($versions, static fn (array $left, array $right): int => ($right['version'] <=> $left['version']));
			$out[] = ['series' => (string)$key, 'current' => array_shift($versions), 'earlier' => $versions];
		}

		return $out;
	}//end files()

	/**
	 * A person's name, or '' when the account is unknown.
	 *
	 * @param string $ref The subject reference.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
	 */
	public function nameOf(string $ref): string {
		if ($ref === '') {
			return '';
		}

		$account = $this->accounts->bySubjectRef(subjectRef: $ref);
		if (($account['status'] ?? '') === PortalAccountLookup::STATUS_VOID) {
			$account = null;
		}

		return (string)($account['displayName'] ?? '');
	}//end nameOf()
}//end class
