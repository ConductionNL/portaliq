<?php

/**
 * Portaliq HandoverNoticeListener
 *
 * Answers keepiq's `PortalHandoverNoticeEvent`: something waits for a client
 * on the portal (keepiq portal-handover REQ-PHO-010). Each named recipient
 * gets the portal's own notice under their notification preferences, through
 * the same dispatch as every other portal notice, with the rule key
 * `handover.<kind>` that keepiq's contribution declares. The notice names no
 * item, no field and no value: the event carries none, and the record
 * handed on is empty.
 *
 * A recipient is mailed only when their account acts for the client the
 * event names, so a wrong subject ref in the event never reaches someone of
 * another client. keepiq is not a dependency: the listener is registered by
 * the event's class name.
 *
 * Protocol: the event offers `getKind(): string` (`waiting`, `reminder`,
 * `confirmed`, `rotation_progress`), `getClientOrganisationId(): string` and
 * `getRecipientRefs(): array`.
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

use OCA\Portaliq\Kernel\Contracts\NotificationDispatchServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

/**
 * Sends the content-free handover notice to each recipient.
 *
 * @template-implements IEventListener<Event>
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */
class HandoverNoticeListener implements IEventListener {

	/**
	 * The event keepiq dispatches.
	 */
	public const EVENT = 'OCA\\Keepiq\\Event\\Handover\\PortalHandoverNoticeEvent';

	/**
	 * The kinds of notice.
	 */
	public const KINDS = ['waiting', 'reminder', 'confirmed', 'rotation_progress'];

	/**
	 * Constructor.
	 *
	 * @param PortalAccountServiceInterface        $accounts Finds each recipient's account.
	 * @param NotificationDispatchServiceInterface $notices  Sends the notice under the recipient's preferences.
	 */
	public function __construct(
		private readonly PortalAccountServiceInterface $accounts,
		private readonly NotificationDispatchServiceInterface $notices,
	) {
	}//end __construct()

	/**
	 * Notify each recipient of the client the event names.
	 *
	 * @param Event $event The dispatched event.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function handle(Event $event): void {
		if ($this->canBeRead(event: $event) === false) {
			return;
		}

		$kind   = call_user_func([$event, 'getKind']);
		$client = call_user_func([$event, 'getClientOrganisationId']);
		if (in_array($kind, self::KINDS, true) === false || is_string($client) === false || $client === '') {
			return;
		}

		foreach (array_unique(array_filter((array)call_user_func([$event, 'getRecipientRefs']), 'is_string')) as $subjectRef) {
			$this->notify(subjectRef: $subjectRef, client: $client, kind: $kind);
		}
	}//end handle()

	/**
	 * Whether the event is the handover event and offers every getter the listener reads.
	 *
	 * @param Event $event The event.
	 *
	 * @return bool
	 */
	private function canBeRead(Event $event): bool {
		if (is_a($event, self::EVENT) === false) {
			return false;
		}

		foreach (['getKind', 'getClientOrganisationId', 'getRecipientRefs'] as $method) {
			if (method_exists($event, $method) === false) {
				return false;
			}
		}

		return true;
	}//end canBeRead()

	/**
	 * Send one recipient the notice, when their account acts for the client.
	 *
	 * @param string $subjectRef The recipient.
	 * @param string $client     The client the notice is about.
	 * @param string $kind       The kind of notice.
	 *
	 * @return void
	 */
	private function notify(string $subjectRef, string $client, string $kind): void {
		$account = $this->accounts->findBySubjectRef(subjectRef: $subjectRef);
		if ($account === null || ($account['status'] ?? 'active') !== 'active'
			|| (((array)($account['claims']['pipelinq'] ?? []))['clientOrganisation'] ?? null) !== $client
		) {
			return;
		}

		$this->notices->dispatch(
			ruleKey: 'handover.' . $kind,
			appId: 'keepiq',
			subject: [
				'subjectRef'   => $subjectRef,
				'organisation' => (string)($account['organisation'] ?? ''),
				'audience'     => (string)($account['audience'] ?? 'client'),
			]
		);
	}//end notify()
}//end class
