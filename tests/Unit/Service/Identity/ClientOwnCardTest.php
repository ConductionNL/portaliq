<?php

/**
 * Tests for ClientOwnCard (client-organisation-users REQ-COU-005).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\ClientOwnCard;
use PHPUnit\Framework\TestCase;

/**
 * The own card is read-only and says where each field comes from.
 */
class ClientOwnCardTest extends TestCase {

	/**
	 * Name and e-mail come from the organisation's account, job and outage phone from the contact.
	 *
	 * @return void
	 */
	public function testEveryFieldIsReadOnlyWithItsSource(): void {
		$account = ['displayName' => 'Fatima El-Amrani', 'email' => 'fatima@example.org'];
		$contact = ['role' => 'Functioneel beheerder', 'phone' => '+31 6 1234 5678 '];

		$card = (new ClientOwnCard())->view(account: $account, source: ['contact' => $contact, 'fields' => (new ClientOwnCard())->contactFields(portal: [])]);

		self::assertSame(
			[
				['key' => 'name', 'value' => 'Fatima El-Amrani', 'source' => 'organisation', 'readOnly' => true],
				['key' => 'email', 'value' => 'fatima@example.org', 'source' => 'organisation', 'readOnly' => true],
				['key' => 'job', 'value' => 'Functioneel beheerder', 'source' => 'contact', 'readOnly' => true],
				['key' => 'outagePhone', 'value' => '+31 6 1234 5678', 'source' => 'contact', 'readOnly' => true],
			],
			$card['fields']
		);
	}//end testEveryFieldIsReadOnlyWithItsSource()

	/**
	 * Without a contact person job and phone stay empty; a non-string value reads as empty.
	 *
	 * @return void
	 */
	public function testNoContactLeavesJobAndPhoneEmpty(): void {
		$fields = (new ClientOwnCard())->contactFields(portal: []);

		$none = (new ClientOwnCard())->view(account: ['displayName' => 'Sem', 'email' => ['x']], source: ['contact' => null, 'fields' => $fields]);

		self::assertSame(['Sem', '', '', ''], array_column($none['fields'], 'value'));
	}//end testNoContactLeavesJobAndPhoneEmpty()

	/**
	 * The portal names the contact fields; an unsafe name falls back to the default.
	 *
	 * @return void
	 */
	public function testThePortalNamesTheContactFields(): void {
		self::assertSame(['job' => 'role', 'outagePhone' => 'phone'], (new ClientOwnCard())->contactFields(portal: ['clientLink' => 'x']));
		self::assertSame(
			['job' => 'function', 'outagePhone' => 'phone'],
			(new ClientOwnCard())->contactFields(portal: ['clientLink' => ['jobField' => 'function', 'phoneField' => 'bad field!']])
		);
		self::assertSame(
			['job' => 'role', 'outagePhone' => 'mobile'],
			(new ClientOwnCard())->contactFields(portal: ['clientLink' => ['jobField' => 7, 'phoneField' => 'mobile']])
		);
	}//end testThePortalNamesTheContactFields()

	/**
	 * The contact id comes from the client link's claim namespace only.
	 *
	 * @return void
	 */
	public function testContactIdComesFromTheClientClaims(): void {
		$account = ['claims' => ['pipelinq' => ['contactId' => ' c-1 '], 'other' => ['contactId' => 'c-2']]];

		self::assertSame('c-1', (new ClientOwnCard())->contactIdOf(account: $account, app: 'pipelinq'));
		self::assertSame('', (new ClientOwnCard())->contactIdOf(account: $account, app: 'stackiq'));
		self::assertSame('', (new ClientOwnCard())->contactIdOf(account: ['claims' => ['pipelinq' => ['contactId' => 5]]], app: 'pipelinq'));
	}//end testContactIdComesFromTheClientClaims()
}//end class
