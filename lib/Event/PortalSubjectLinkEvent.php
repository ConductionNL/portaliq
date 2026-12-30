<?php

/**
 * Portaliq PortalSubjectLinkEvent
 *
 * What a link and an unlink of a portal account to a contact have in common:
 * the contact and the subject reference of the account. The case apps that keep
 * a contact record (pipelinq) listen to the two events and write or clear the
 * subject reference on that contact.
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
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Event;

use OCP\EventDispatcher\Event;

/**
 * A portal account and the contact it is linked to.
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
abstract class PortalSubjectLinkEvent extends Event {
	/**
	 * Constructor.
	 *
	 * @param string $contactId  The contact.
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
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	public function getContactId(): string {
		return $this->contactId;
	}//end getContactId()

	/**
	 * The subject reference of the portal account.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	public function getSubjectRef(): string {
		return $this->subjectRef;
	}//end getSubjectRef()
}//end class
