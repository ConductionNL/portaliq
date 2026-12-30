<?php

/**
 * Tests for ClientDerivedClaims, the derivedClaims of a client link, and their
 * write through ClientContactLink.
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
 *
 * @spec openspec/changes/client-link-derived-claims/specs/client-organisation-users/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\Identity\ClientContactLink;
use OCA\Portaliq\Service\Identity\ClientDerivedClaims;
use OCA\Portaliq\Service\Identity\ClientLinkConfig;
use OCA\Portaliq\Service\Identity\LinkedRecord;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Identity\ClientDerivedClaims
 * @uses   \OCA\Portaliq\Service\Identity\ClientContactLink
 * @uses   \OCA\Portaliq\Service\Identity\ClientContactChoice
 * @uses   \OCA\Portaliq\Service\Identity\ClientLinkConfig
 * @uses   \OCA\Portaliq\Service\Identity\ClientLinkConfigReader
 */
class ClientDerivedClaimsTest extends TestCase {

	private const DEBTOR = [
		'app'      => 'shillinq',
		'claim'    => 'customerMasterId',
		'register' => 'shillinq',
		'schema'   => 'CustomerMaster',
		'field'    => 'externalReference',
	];

	private const PORTAL = [
		'slug'       => 'mijn-commonground',
		'clientLink' => [
			'app'           => 'pipelinq',
			'register'      => 'pipelinq',
			'contactSchema' => 'contact',
			'emailField'    => 'email',
			'clientField'   => 'client',
			'derivedClaims' => [self::DEBTOR],
		],
	];

	private const ACCOUNT = [
		'id'            => 'acc-1',
		'subjectRef'    => 'fatima',
		'organisation'  => 'conduction',
		'email'         => 'f.elidrissi@zuiddrecht.nl',
		'verifiedEmail' => true,
	];

	private const CLEARED = [['app' => 'shillinq', 'values' => ['customerMasterId' => null]]];

	public function testTheReaderKeepsOnlyWellFormedDerivedClaims(): void {
		$link = self::PORTAL['clientLink'];
		$link['derivedClaims'] = [
			self::DEBTOR,
			['app' => 'shillinq', 'claim' => 'customerMasterId', 'register' => 'shillinq', 'schema' => 'Customer Master', 'field' => 'externalReference'],
			['app' => 'shillinq', 'claim' => 'customerMasterId', 'register' => 'shillinq', 'schema' => 'CustomerMaster'],
			'shillinq',
		];

		$config = ClientLinkConfig::fromPortal(portal: ['clientLink' => $link]);

		$this->assertNotNull(actual: $config);
		$this->assertSame(expected: [self::DEBTOR], actual: $config->derivedClaims);

		$none = self::PORTAL['clientLink'];
		unset($none['derivedClaims']);
		$this->assertSame(expected: [], actual: ClientLinkConfig::fromPortal(portal: ['clientLink' => $none])->derivedClaims);
	}//end testTheReaderKeepsOnlyWellFormedDerivedClaims()

	public function testTheDerivedClaimIsTheIdOfTheOneRecordCarryingTheClient(): void {
		$derived = new ClientDerivedClaims(reader: $this->debtorReader(rows: [['id' => 'debtor-zd', 'externalReference' => 'client-zuiddrecht']]), logger: new NullLogger());

		$values = $derived->valuesFor(config: $this->config(), account: self::linked(client: 'client-zuiddrecht'));

		$this->assertSame(expected: [['app' => 'shillinq', 'values' => ['customerMasterId' => 'debtor-zd']]], actual: $values);
	}//end testTheDerivedClaimIsTheIdOfTheOneRecordCarryingTheClient()

	public function testNoClientNoRecordTwoRecordsOrAFailedReadClearTheClaim(): void {
		$config = $this->config();

		$noRead = $this->createMock(ScopedCollectionReaderInterface::class);
		$noRead->expects($this->never())->method('readCollection');
		$this->assertSame(
			expected: self::CLEARED,
			actual: (new ClientDerivedClaims(reader: $noRead, logger: new NullLogger()))->valuesFor(config: $config, account: self::ACCOUNT)
		);

		foreach ([[], [['id' => 'd-1'], ['id' => 'd-2']]] as $rows) {
			$derived = new ClientDerivedClaims(reader: $this->debtorReader(rows: $rows), logger: new NullLogger());
			$this->assertSame(expected: self::CLEARED, actual: $derived->valuesFor(config: $config, account: self::linked(client: 'client-zuiddrecht')));
		}

		$failing = $this->createMock(ScopedCollectionReaderInterface::class);
		$failing->method('readCollection')->willThrowException(new RuntimeException('down'));
		$this->assertSame(
			expected: self::CLEARED,
			actual: (new ClientDerivedClaims(reader: $failing, logger: new NullLogger()))->valuesFor(config: $config, account: self::linked(client: 'client-zuiddrecht'))
		);
	}//end testNoClientNoRecordTwoRecordsOrAFailedReadClearTheClaim()

	public function testADerivedEntryNeverOverwritesTheLinksOwnClaims(): void {
		$link = self::PORTAL['clientLink'];
		$link['derivedClaims'] = [['app' => 'pipelinq', 'claim' => 'clientId', 'register' => 'shillinq', 'schema' => 'CustomerMaster', 'field' => 'externalReference']];
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->never())->method('readCollection');

		$values = (new ClientDerivedClaims(reader: $reader, logger: new NullLogger()))->valuesFor(
			config: ClientLinkConfig::fromPortal(portal: ['clientLink' => $link]),
			account: self::linked(client: 'client-zuiddrecht')
		);

		$this->assertSame(expected: [], actual: $values);
	}//end testADerivedEntryNeverOverwritesTheLinksOwnClaims()

	public function testRefreshWritesTheDerivedClaimInItsOwnNamespace(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			static function (string $register, string $schema, string $scopeField, string $subjectRef): array {
				if ($register === 'pipelinq') {
					return [['id' => 'contact-7', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'client-zuiddrecht']];
				}

				return [['id' => 'debtor-zd', 'externalReference' => $subjectRef]];
			}
		);
		$writes   = [];
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('setClaims')->willReturnCallback(
			static function (array $account, string $appId, array $values) use (&$writes): bool {
				$writes[] = ['app' => $appId, 'values' => $values];
				return true;
			}
		);
		$link = new ClientContactLink(reader: $reader, accounts: $accounts, records: $this->createMock(LinkedRecord::class), logger: new NullLogger());

		$account = $link->refresh(portal: self::PORTAL, account: self::ACCOUNT);

		$this->assertSame(expected: ['pipelinq', 'shillinq'], actual: array_column($writes, 'app'));
		$this->assertSame(expected: ['customerMasterId' => 'debtor-zd'], actual: $writes[1]['values']);
		$this->assertSame(expected: ['customerMasterId' => 'debtor-zd'], actual: $account['claims']['shillinq']);
		$this->assertSame(expected: 'client-zuiddrecht', actual: $account['claims']['pipelinq']['clientId']);
	}//end testRefreshWritesTheDerivedClaimInItsOwnNamespace()

	public function testRefreshClearsTheDerivedClaimWhenTheContactIsGone(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturn([]);
		$writes   = [];
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('setClaims')->willReturnCallback(
			static function (array $account, string $appId, array $values) use (&$writes): bool {
				$writes[] = ['app' => $appId, 'values' => $values];
				return true;
			}
		);
		$link    = new ClientContactLink(reader: $reader, accounts: $accounts, records: $this->createMock(LinkedRecord::class), logger: new NullLogger());
		$account = self::ACCOUNT + ['claims' => ['shillinq' => ['customerMasterId' => 'debtor-old', 'other' => 'kept']]];

		$account = $link->refresh(portal: self::PORTAL, account: $account);

		$this->assertSame(expected: ['customerMasterId' => null], actual: $writes[1]['values']);
		$this->assertSame(expected: ['other' => 'kept'], actual: $account['claims']['shillinq']);
	}//end testRefreshClearsTheDerivedClaimWhenTheContactIsGone()

	/**
	 * The account with its link claims written for a client.
	 *
	 * @param string $client The client's id.
	 *
	 * @return array<string, mixed>
	 */
	private static function linked(string $client): array {
		return self::ACCOUNT + ['claims' => ['pipelinq' => ['clientId' => $client]]];
	}//end linked()

	private function config(): ClientLinkConfig {
		$config = ClientLinkConfig::fromPortal(portal: self::PORTAL);
		$this->assertNotNull(actual: $config);

		return $config;
	}//end config()

	/**
	 * @param array<int, array<string, mixed>> $rows The debtor rows.
	 */
	private function debtorReader(array $rows): ScopedCollectionReaderInterface {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation) use ($rows): array {
				$this->assertSame(expected: ['shillinq', 'CustomerMaster', 'externalReference', 'client-zuiddrecht', 'conduction'], actual: [$register, $schema, $scopeField, $subjectRef, $organisation]);
				return $rows;
			}
		);

		return $reader;
	}//end debtorReader()
}//end class
