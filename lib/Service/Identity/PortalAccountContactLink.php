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
use OCA\Portaliq\Service\PortalObjectWriter;
use OCP\EventDispatcher\IEventDispatcher;

/**
 * The link between a portal account and one contact.
 */
class PortalAccountContactLink {
	/**
	 * Constructor.
	 *
	 * @param PortalAccountLookup $accounts   Finds the account by subjectRef.
	 * @param PortalObjectWriter  $writer     Writes the account row.
	 * @param IEventDispatcher    $dispatcher Announces a link or an unlink.
	 */
	public function __construct(
		private readonly PortalAccountLookup $accounts,
		private readonly PortalObjectWriter $writer,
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
	 */
	public function link(string $subjectRef, string $contactId): string {
		$rows    = new OwnAccountRows(accounts: $this->accounts, writer: $this->writer);
		$account = $rows->find(subjectRef: $subjectRef);
		if ($account === null) {
			return 'no_account';
		}

		if ($contactId === '') {
			return 'invalid';
		}

		$held = (string)($account['linkedContactId'] ?? '');
		if ($held === $contactId) {
			return '';
		}

		if ($held !== '') {
			return 'already_linked';
		}

		if ($rows->update(id: $this->idOf(account: $account), data: ['linkedContactId' => $contactId]) === false) {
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
	 */
	public function unlink(string $subjectRef): string {
		$rows    = new OwnAccountRows(accounts: $this->accounts, writer: $this->writer);
		$account = $rows->find(subjectRef: $subjectRef);
		if ($account === null) {
			return 'no_account';
		}

		$held = (string)($account['linkedContactId'] ?? '');
		if ($held === '') {
			return '';
		}

		if ($rows->update(id: $this->idOf(account: $account), data: ['linkedContactId' => '']) === false) {
			return 'not_written';
		}

		$this->dispatcher->dispatchTyped(new PortalSubjectUnlinkedEvent(contactId: $held, subjectRef: $subjectRef));
		return '';
	}//end unlink()

	/**
	 * The id of an account row.
	 *
	 * @param array<string, mixed> $account The account row.
	 *
	 * @return string
	 */
	private function idOf(array $account): string {
		$self = (array)($account['@self'] ?? []);
		return (string)($account['uuid'] ?? $account['id'] ?? $self['uuid'] ?? $self['id'] ?? '');
	}//end idOf()
}//end class
