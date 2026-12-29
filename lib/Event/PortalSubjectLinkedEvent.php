<?php

/**
 * Portaliq PortalSubjectLinkedEvent
 *
 * A portal account was linked to a contact. The case apps that keep a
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

/**
 * A portal account was linked to a contact.
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
class PortalSubjectLinkedEvent extends PortalSubjectLinkEvent {
	/**
	 * The canonical name of this fact.
	 */
	public const NAME = 'portal.subject.linked';
}//end class
