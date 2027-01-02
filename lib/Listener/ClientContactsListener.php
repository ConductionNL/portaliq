<?php

/**
 * Portaliq ClientContactsListener
 *
 * Answers keepiq's `ClientContactsRequestedEvent`: which portal accounts act
 * for a client, and which of them hold the client administrator role
 * (keepiq client-organisation-scope REQ-COS-003, REQ-COS-004; portaliq
 * client-organisation-users REQ-COU-001). keepiq is not a dependency: the
 * listener is registered by the event's class name and reads the event
 * through the methods keepiq declares, so portaliq works without keepiq.
 *
 * The accounts are those whose `claims.pipelinq.clientOrganisation` is the
 * client, as ClientContactLink stamps it from the contact person. The role
 * is the account's `clientRole`; anything but `administrator` is a member.
 *
 * Protocol: the event offers `getClientOrganisationId(): string`, optionally
 * `getSubjectRefs(): array` to narrow to those accounts, and takes the answer
 * through `answer(array $rows)`, each row `{subjectRef, name, role,
 * isAdministrator, lastActive}`.
 *
 * @category Listener
 * @package  OCA\Portaliq\Listener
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Listener;

use OCA\Portaliq\Service\Identity\PortalAccountsByClaim;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Tells keepiq who acts for a client and who administers it.
 *
 * @template-implements IEventListener<Event>
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */
class ClientContactsListener implements IEventListener {

	/**
	 * The event keepiq dispatches.
	 */
	public const EVENT = 'OCA\\Keepiq\\Event\\Handover\\ClientContactsRequestedEvent';

	/**
	 * The role that may receive and reveal.
	 */
	public const ADMINISTRATOR = 'administrator';

	/**
	 * Constructor.
	 *
	 * @param PortalAccountsByClaim $accounts Finds the accounts of a client.
	 * @param LoggerInterface       $logger   Records a failed answer.
	 */
	public function __construct(
		private readonly PortalAccountsByClaim $accounts,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Answer the event with the client's accounts and their role.
	 *
	 * @param Event $event The dispatched event.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function handle(Event $event): void {
		if ($this->isAnswerable(event: $event) === false) {
			return;
		}

		$clientId = call_user_func([$event, 'getClientOrganisationId']);
		if (is_string($clientId) === false || $clientId === '') {
			return;
		}

		try {
			call_user_func([$event, 'answer'], $this->contacts(clientId: $clientId, only: $this->subjectRefsOf(event: $event)));
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq could not answer the client contacts', ['exception' => $failure]);
		}
	}//end handle()

	/**
	 * Whether the event is the client-contacts question and offers the getter and the answer method.
	 *
	 * @param Event $event The event.
	 *
	 * @return bool
	 */
	private function isAnswerable(Event $event): bool {
		return is_a($event, self::EVENT) === true
			&& method_exists($event, 'getClientOrganisationId') === true
			&& method_exists($event, 'answer') === true;
	}//end isAnswerable()

	/**
	 * The non-empty subject refs the event asks about; empty when it names none.
	 *
	 * @param Event $event The event.
	 *
	 * @return array<int, string> The refs.
	 */
	private function subjectRefsOf(Event $event): array {
		if (method_exists($event, 'getSubjectRefs') === false) {
			return [];
		}

		return array_values(
			array_filter(
				(array)call_user_func([$event, 'getSubjectRefs']),
				static fn (mixed $ref): bool => is_string($ref) === true && $ref !== ''
			)
		);
	}//end subjectRefsOf()

	/**
	 * The client's accounts as keepiq reads them.
	 *
	 * @param string             $clientId The pipelinq client id.
	 * @param array<int, string> $only     Subject refs to narrow to, or none.
	 *
	 * @return array<int, array{subjectRef: string, name: string, role: string, isAdministrator: bool, lastActive: string|null}>
	 */
	public function contacts(string $clientId, array $only = []): array {
		$rows = [];
		foreach ($this->accounts->find(appId: 'pipelinq', claim: 'clientOrganisation', value: $clientId) as $account) {
			$subjectRef = (string)($account['subjectRef'] ?? '');
			if ($subjectRef === '' || ($only !== [] && in_array($subjectRef, $only, true) === false)) {
				continue;
			}

			$lastActive = null;
			if (is_string($account['lastLoginAt'] ?? null) === true) {
				$lastActive = $account['lastLoginAt'];
			}

			$role   = self::roleOf(account: $account);
			$rows[] = [
				'subjectRef'      => $subjectRef,
				'name'            => trim((string)($account['displayName'] ?? '')),
				'role'            => $role,
				'isAdministrator' => $role === self::ADMINISTRATOR,
				'lastActive'      => $lastActive,
			];
		}

		return $rows;
	}//end contacts()

	/**
	 * The account's client role: `administrator`, else `member`.
	 *
	 * @param array<string, mixed> $account The account.
	 *
	 * @return string
	 */
	public static function roleOf(array $account): string {
		if (($account['clientRole'] ?? null) === self::ADMINISTRATOR) {
			return self::ADMINISTRATOR;
		}

		return 'member';
	}//end roleOf()
}//end class
