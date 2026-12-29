<?php

/**
 * Portaliq PortalSubjectUnlinkedEvent
 *
 * A portal account was unlinked from its contact. The case apps that keep a
 * contact record (pipelinq) listen and write or clear the subject reference on
 * that contact, so the signed-in person finds their own records.
 *
 * @category Event
 * @package  OCA\Portaliq\Event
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

namespace OCA\Portaliq\Event;

use OCP\EventDispatcher\Event;

/**
 * A portal account was unlinked from its contact.
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
class PortalSubjectUnlinkedEvent extends Event {
	/**
	 * The canonical name of this fact.
	 */
	public const NAME = 'portal.subject.unlinked';

	/**
	 * Constructor.
	 *
	 * @param string $contactId  The contact the account was linked to.
	 * @param string $subjectRef The subject reference of the portal account.
	 */
	public function __construct(
		private readonly string $contactId,
		private readonly string $subjectRef,
	) {
		parent::__construct();
	}//end __construct()

	/**
	 * The contact.
	 *
	 * @return string
	 */
	public function getContactId(): string {
		return $this->contactId;
	}//end getContactId()

	/**
	 * The subject reference of the portal account.
	 *
	 * @return string
	 */
	public function getSubjectRef(): string {
		return $this->subjectRef;
	}//end getSubjectRef()
}//end class
