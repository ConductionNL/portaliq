<?php

/**
 * Portaliq PortalAccountContactLink
 *
 * Links a portal account to a contact and unlinks it again. Portaliq owns the
 * link; the apps that keep the contact hear about it through an event and write
 * or clear the subject reference themselves (ADR-041).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Event\PortalSubjectLinkedEvent;
use OCA\Portaliq\Event\PortalSubjectUnlinkedEvent;
use OCP\EventDispatcher\IEventDispatcher;

/**
 * The link between a portal account and one contact.
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
class PortalAccountContactLink {
	/**
	 * Constructor.
	 *
	 * @param OwnAccountRows   $rows       Finds and writes the account row.
	 * @param IEventDispatcher $dispatcher Announces a link or an unlink.
	 */
	public function __construct(
		private readonly OwnAccountRows $rows,
		private readonly IEventDispatcher $dispatcher,
	) {
	}//end __construct()

	/**
	 * Link an account to a contact and announce it.
	 *
	 * @param string $subjectRef The account.
	 * @param string $contactId  The contact.
	 *
	 * @return string '' on success, else `no_account`, `invalid`,
	 *                `already_linked` (the account holds another contact) or
	 *                `not_written`.
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	public function link(string $subjectRef, string $contactId): string {
		$account = $this->rows->find(subjectRef: $subjectRef);
		$refusal = $this->linkRefusal(account: $account, contactId: $contactId);
		if ($refusal !== null) {
			return $refusal;
		}

		if ($this->setContact(account: $account, contactId: $contactId) === false) {
			return 'not_written';
		}

		$this->dispatcher->dispatchTyped(new PortalSubjectLinkedEvent(contactId: $contactId, subjectRef: $subjectRef));
		return '';
	}//end link()

	/**
	 * Unlink an account from its contact and announce it.
	 *
	 * @param string $subjectRef The account.
	 *
	 * @return string '' on success (also when nothing was linked), else
	 *                `no_account` or `not_written`.
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	public function unlink(string $subjectRef): string {
		$account = $this->rows->find(subjectRef: $subjectRef);
		if ($account === null) {
			return 'no_account';
		}

		$held = (string)($account['linkedContactId'] ?? '');
		if ($held === '') {
			return '';
		}

		if ($this->setContact(account: $account, contactId: '') === false) {
			return 'not_written';
		}

		$this->dispatcher->dispatchTyped(new PortalSubjectUnlinkedEvent(contactId: $held, subjectRef: $subjectRef));
		return '';
	}//end unlink()

	/**
	 * Why a link is not made, or null when it is to be written.
	 *
	 * An empty string means there is nothing to do: the same contact is held.
	 *
	 * @param array<string, mixed>|null $account   The account row.
	 * @param string                    $contactId The contact to link.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	private function linkRefusal(?array $account, string $contactId): ?string {
		$held = (string)($account['linkedContactId'] ?? '');
		$by   = ['no_account' => ($account === null), 'invalid' => ($contactId === '')];
		$why  = array_search(true, $by, true);
		if ($why !== false) {
			return $why;
		}

		if ($held === '') {
			return null;
		}

		return $this->sameOrTaken(held: $held, contactId: $contactId);
	}//end linkRefusal()

	/**
	 * '' when the contact is already the held one, else `already_linked`.
	 *
	 * @param string $held      The contact the account holds.
	 * @param string $contactId The contact to link.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	private function sameOrTaken(string $held, string $contactId): string {
		if ($held === $contactId) {
			return '';
		}

		return 'already_linked';
	}//end sameOrTaken()

	/**
	 * Store the contact on the account row; '' clears it.
	 *
	 * @param array<string, mixed> $account   The account row.
	 * @param string               $contactId The contact, or ''.
	 *
	 * @return bool
	 */
	private function setContact(array $account, string $contactId): bool {
		$self = (array)($account['@self'] ?? []);
		$id   = (string)($account['uuid'] ?? $account['id'] ?? $self['uuid'] ?? $self['id'] ?? '');
		return $this->rows->update(id: $id, data: ['linkedContactId' => $contactId]);
	}//end setContact()
}//end class
