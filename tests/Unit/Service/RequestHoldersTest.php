<?php

/**
 * Tests for the request and run holders of the case list, event feed, provisioning and proposal services.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CaseListRun;
use OCA\Portaliq\Service\EventFeedRun;
use OCA\Portaliq\Service\Proposals\ChangeProposalRequest;
use OCA\Portaliq\Service\Tenancy\PortalProvisionRequest;
use PHPUnit\Framework\TestCase;

/**
 * CaseListRun, EventFeedRun, PortalProvisionRequest and ChangeProposalRequest keep what they are built with.
 */
class RequestHoldersTest extends TestCase {

	/**
	 * A case list run keeps the subject and the hidden case types, and starts with no mandates.
	 *
	 * @return void
	 */
	public function testACaseListRunStartsWithoutMandates(): void {
		$run = new CaseListRun(subject: ['sub' => 'sanne'], hidden: ['type-a', 'type-b']);

		$this->assertSame(expected: ['sub' => 'sanne'], actual: $run->subject);
		$this->assertSame(expected: ['type-a', 'type-b'], actual: $run->hidden);
		$this->assertSame(expected: [], actual: $run->mandates);
	}

	/**
	 * The mandates of a mandated listing can be written to the run afterwards.
	 *
	 * @return void
	 */
	public function testACaseListRunTakesItsMandatesLater(): void {
		$run          = new CaseListRun(subject: [], hidden: []);
		$run->mandates = [['id' => 'm1']];

		$this->assertSame(expected: [['id' => 'm1']], actual: $run->mandates);
	}

	/**
	 * An event feed run keeps the guardian's reference and RSVPs, and has not read every RSVP yet.
	 *
	 * @return void
	 */
	public function testAnEventFeedRunHasNotReadEveryRsvpYet(): void {
		$run = new EventFeedRun(subjectRef: 'guardian-1', rsvps: [['event' => 'e1']]);

		$this->assertSame(expected: 'guardian-1', actual: $run->subjectRef);
		$this->assertSame(expected: [['event' => 'e1']], actual: $run->rsvps);
		$this->assertNull(actual: $run->everyRsvp);
	}

	/**
	 * A provision request keeps the organisation, slug, title and host it is built with.
	 *
	 * @return void
	 */
	public function testAProvisionRequestKeepsItsFourFields(): void {
		$request = new PortalProvisionRequest(
			organisation: 'org-1',
			slug: 'zuiddrecht',
			title: 'Gemeente Zuiddrecht',
			host: 'portal.zuiddrecht.example',
		);

		$this->assertSame(expected: 'org-1', actual: $request->organisation);
		$this->assertSame(expected: 'zuiddrecht', actual: $request->slug);
		$this->assertSame(expected: 'Gemeente Zuiddrecht', actual: $request->title);
		$this->assertSame(expected: 'portal.zuiddrecht.example', actual: $request->host);
	}

	/**
	 * A change proposal comes from the portal with an empty note unless the caller says otherwise.
	 *
	 * @return void
	 */
	public function testAChangeProposalDefaultsToThePortalChannelAndNoNote(): void {
		$request = new ChangeProposalRequest(
			subject: ['register' => 'r', 'schema' => 's', 'id' => '1'],
			changes: [['property' => 'phone', 'proposedValue' => '0612345678']],
			proposable: ['phone'],
			subjectRow: ['phone' => '0600000000'],
			proposedBy: 'sanne',
		);

		$this->assertSame(expected: 'portal', actual: $request->channel);
		$this->assertSame(expected: '', actual: $request->note);
		$this->assertSame(expected: ['phone'], actual: $request->proposable);
		$this->assertSame(expected: 'sanne', actual: $request->proposedBy);
		$this->assertSame(expected: ['phone' => '0600000000'], actual: $request->subjectRow);
	}

	/**
	 * A staff proposal keeps its channel and note.
	 *
	 * @return void
	 */
	public function testAStaffProposalKeepsItsChannelAndNote(): void {
		$request = new ChangeProposalRequest(
			subject: [],
			changes: [],
			proposable: [],
			subjectRow: [],
			proposedBy: 'medewerker',
			channel: 'staff',
			note: 'Phoned in',
		);

		$this->assertSame(expected: 'staff', actual: $request->channel);
		$this->assertSame(expected: 'Phoned in', actual: $request->note);
	}
}
