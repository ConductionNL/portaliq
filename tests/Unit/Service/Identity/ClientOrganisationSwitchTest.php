<?php

/**
 * Tests for ClientOrganisationSwitch.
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

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\Identity\ClientAccountAtPortal;
use OCA\Portaliq\Service\Identity\ClientContactLink;
use OCA\Portaliq\Service\Identity\ClientOrganisationSwitch;
use OCA\Portaliq\Service\Identity\LinkedRecord;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Listing and choosing the organisation a person at several clients reads.
 *
 * @covers \OCA\Portaliq\Service\Identity\ClientOrganisationSwitch
 * @uses   \OCA\Portaliq\Service\Identity\ClientAccountAtPortal
 * @uses   \OCA\Portaliq\Service\Identity\ClientContactLink
 * @uses   \OCA\Portaliq\Service\Identity\ClientDerivedClaims
 * @uses   \OCA\Portaliq\Service\Identity\ClientContactChoice
 * @uses   \OCA\Portaliq\Service\Identity\ClientLinkConfig
 * @uses   \OCA\Portaliq\Service\Identity\ClientLinkConfigReader
 */
class ClientOrganisationSwitchTest extends TestCase {

	private const PORTAL = [
		'slug'       => 'mijn-conduction',
		'clientLink' => [
			'app'           => 'pipelinq',
			'register'      => 'pipelinq',
			'contactSchema' => 'contact',
			'emailField'    => 'email',
			'clientField'   => 'client',
			'clientSchema'  => 'client',
			'nameField'     => 'name',
		],
	];

	private const ACCOUNT = [
		'id'            => 'acc-1',
		'organisation'  => 'conduction',
		'email'         => 'f.elidrissi@zuiddrecht.nl',
		'verifiedEmail' => true,
		'claims'        => ['pipelinq' => ['clientId' => 'client-a']],
	];

	public function testOrganisationsListsEveryClientOfThePersonWithItsName(): void {
		$switch = new ClientOrganisationSwitch(link: $this->link(accounts: $this->createMock(PortalAccountServiceInterface::class)), accounts: $this->createMock(PortalAccountServiceInterface::class));

		$this->assertSame(
			expected: [
				['clientId' => 'client-a', 'organisationName' => 'Alpha BV', 'active' => true],
				['clientId' => 'client-b', 'organisationName' => 'client-b', 'active' => false],
			],
			actual: $switch->organisations(who: new ClientAccountAtPortal(portal: self::PORTAL, account: self::ACCOUNT))
		);
	}//end testOrganisationsListsEveryClientOfThePersonWithItsName()

	public function testAPortalWithoutAClientLinkListsNothingAndRefusesAChoice(): void {
		$switch = new ClientOrganisationSwitch(link: $this->link(accounts: $this->createMock(PortalAccountServiceInterface::class)), accounts: $this->createMock(PortalAccountServiceInterface::class));

		$this->assertSame(expected: [], actual: $switch->organisations(who: new ClientAccountAtPortal(portal: ['slug' => 'x'], account: self::ACCOUNT)));
		$this->assertNull(actual: $switch->choose(who: new ClientAccountAtPortal(portal: ['slug' => 'x'], account: self::ACCOUNT), clientId: 'client-b'));
	}//end testAPortalWithoutAClientLinkListsNothingAndRefusesAChoice()

	public function testChoosingAClientStoresTheChoiceAndRestampsTheClaims(): void {
		$writes   = [];
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('setClaims')->willReturnCallback(
			static function (array $account, string $appId, array $values) use (&$writes): bool {
				$writes[] = $values;
				return true;
			}
		);
		$switch = new ClientOrganisationSwitch(link: $this->link(accounts: $accounts), accounts: $accounts);

		$account = $switch->choose(who: new ClientAccountAtPortal(portal: self::PORTAL, account: self::ACCOUNT), clientId: 'client-b');

		$this->assertSame(expected: [ClientContactLink::CHOSEN_CLAIM => 'client-b'], actual: $writes[0]);
		$this->assertSame(expected: 'client-b', actual: $writes[1]['clientId']);
		$this->assertSame(expected: 'c-b', actual: $account['claims']['pipelinq']['contactId']);
		$this->assertSame(expected: 'client-b', actual: $account['claims']['pipelinq'][ClientContactLink::CHOSEN_CLAIM]);
	}//end testChoosingAClientStoresTheChoiceAndRestampsTheClaims()

	public function testAClientThePersonIsNoContactOfIsRefusedAndNothingIsWritten(): void {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->expects($this->never())->method('setClaims');
		$switch = new ClientOrganisationSwitch(link: $this->link(accounts: $accounts), accounts: $accounts);

		$this->assertNull(actual: $switch->choose(who: new ClientAccountAtPortal(portal: self::PORTAL, account: self::ACCOUNT), clientId: 'client-x'));
		$this->assertNull(actual: $switch->choose(who: new ClientAccountAtPortal(portal: self::PORTAL, account: self::ACCOUNT), clientId: ''));
		$this->assertNull(actual: $switch->choose(who: new ClientAccountAtPortal(portal: self::PORTAL, account: array_replace(self::ACCOUNT, ['verifiedEmail' => false])), clientId: 'client-b'));
	}//end testAClientThePersonIsNoContactOfIsRefusedAndNothingIsWritten()

	public function testAChoiceThatCannotBeStoredThrows(): void {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('setClaims')->willReturn(false);
		$switch = new ClientOrganisationSwitch(link: $this->link(accounts: $accounts), accounts: $accounts);

		$this->expectException(\RuntimeException::class);
		$this->assertNull(actual: $switch->choose(who: new ClientAccountAtPortal(portal: self::PORTAL, account: self::ACCOUNT), clientId: 'client-b'));
	}//end testAChoiceThatCannotBeStoredThrows()

	/**
	 * The link over two contacts of the same address, at client-a and client-b.
	 *
	 * @param PortalAccountServiceInterface $accounts Stores the claims.
	 *
	 * @return ClientContactLink
	 */
	private function link(PortalAccountServiceInterface $accounts): ClientContactLink {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturn([
			['id' => 'c-b', 'email' => 'F.Elidrissi@zuiddrecht.nl', 'client' => 'client-b'],
			['id' => 'c-a', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'client-a'],
			['id' => 'c-other', 'email' => 'someone@zuiddrecht.nl', 'client' => 'client-c'],
		]);
		$records = $this->createMock(LinkedRecord::class);
		$records->method('read')->willReturnCallback(
			static fn (array $link): ?array => ($link['id'] === 'client-a' ? ['name' => 'Alpha BV'] : null)
		);

		return new ClientContactLink(reader: $reader, accounts: $accounts, records: $records, logger: new NullLogger());
	}//end link()
}//end class
