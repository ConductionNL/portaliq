<?php

/**
 * Tests for ClientContactLink, ClientLinkConfig and setClaims
 * (client-organisation-users; keepiq REQ-COS-007).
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
use OCA\Portaliq\Service\Identity\ClientContactLink;
use OCA\Portaliq\Service\Identity\ClientLinkConfig;
use OCA\Portaliq\Service\Identity\LinkedRecord;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;
use PHPUnit\Framework\Attributes\DataProvider;

class ClientContactLinkTest extends TestCase {

	private const PORTAL = [
		'slug'       => 'mijn-conduction',
		'clientLink' => [
			'app'           => 'pipelinq',
			'register'      => 'pipelinq',
			'contactSchema' => 'contact',
			'emailField'    => 'email',
			'clientField'   => 'client',
		],
	];

	private const ACCOUNT = [
		'id'            => 'acc-1',
		'subjectRef'    => 'fatima',
		'organisation'  => 'conduction',
		'email'         => 'f.elidrissi@zuiddrecht.nl',
		'verifiedEmail' => true,
	];

	public function testAConfigNeedsEveryRequiredNameAndKeepsTheOptionalOnes(): void {
		$this->assertNull(actual: ClientLinkConfig::fromPortal(portal: []));
		$this->assertNull(actual: ClientLinkConfig::fromPortal(portal: ['clientLink' => 'pipelinq']));

		$partial = self::PORTAL['clientLink'];
		unset($partial['clientField']);
		$this->assertNull(actual: ClientLinkConfig::fromPortal(portal: ['clientLink' => $partial]));

		$bad = self::PORTAL['clientLink'];
		$bad['register'] = 'pipe linq';
		$this->assertNull(actual: ClientLinkConfig::fromPortal(portal: ['clientLink' => $bad]));

		$config = ClientLinkConfig::fromPortal(portal: self::PORTAL);
		$this->assertNotNull(actual: $config);
		$this->assertSame(expected: '', actual: $config->clientSchema);
		$this->assertSame(expected: 'name', actual: $config->nameField);
		$this->assertSame(expected: '', actual: $config->sinceField);
	}//end testAConfigNeedsEveryRequiredNameAndKeepsTheOptionalOnes()

	public function testOneContactWithAClientStampsTheClientClaims(): void {
		$reader = $this->readerAnswering(rows: [
			['id' => 'contact-7', 'email' => 'F.Elidrissi@zuiddrecht.nl', 'client' => 'client-zuiddrecht'],
		]);
		$writes  = [];
		$link    = new ClientContactLink(reader: $reader, accounts: $this->accountsRecording(writes: $writes), records: $this->noRecords(), logger: new NullLogger());

		$account = $link->refresh(portal: self::PORTAL, account: self::ACCOUNT);

		$this->assertSame(expected: 'pipelinq', actual: $writes[0]['app']);
		$this->assertSame(
			expected: ['contactId' => 'contact-7', 'clientId' => 'client-zuiddrecht', 'clientOrganisation' => 'client-zuiddrecht', 'organisationName' => null, 'clientSince' => null],
			actual: $writes[0]['values']
		);
		$this->assertSame(
			expected: ['contactId' => 'contact-7', 'clientId' => 'client-zuiddrecht', 'clientOrganisation' => 'client-zuiddrecht'],
			actual: $account['claims']['pipelinq']
		);
	}//end testOneContactWithAClientStampsTheClientClaims()

	/**
	 * A person who is the contact of two clients links through the first by
	 * client id until they choose, then through the one they chose; a choice
	 * of a client they are no contact of is ignored.
	 *
	 * @param string $chosen   The chosen client claim, or ''.
	 * @param string $current  The client the account reads now, or ''.
	 * @param string $expected The client the claims name.
	 */
	#[DataProvider('chosenClients')]
	public function testAPersonAtTwoClientsLinksThroughTheChosenOne(string $chosen, string $current, string $expected): void {
		$reader = $this->readerAnswering(rows: [
			['id' => 'c-b', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'client-b'],
			['id' => 'c-a', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'client-a'],
		]);
		$link    = new ClientContactLink(reader: $reader, accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->noRecords(), logger: new NullLogger());
		$account = array_replace(self::ACCOUNT, ['claims' => ['pipelinq' => [ClientContactLink::CHOSEN_CLAIM => $chosen, 'clientId' => $current]]]);

		$claims = $link->claimsFor(config: ClientLinkConfig::fromPortal(portal: self::PORTAL), account: $account);

		$this->assertSame(expected: $expected, actual: $claims['clientId']);
		$this->assertSame(expected: 'c-' . substr($expected, -1), actual: $claims['contactId']);
	}//end testAPersonAtTwoClientsLinksThroughTheChosenOne()

	/**
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public static function chosenClients(): array {
		return [
			'no choice, no link yet'                     => ['', '', 'client-a'],
			'chose b'                                    => ['client-b', '', 'client-b'],
			'chose a stranger'                           => ['client-x', '', 'client-a'],
			'no choice: the existing link to b is kept'  => ['', 'client-b', 'client-b'],
			'the choice wins over the existing link'     => ['client-a', 'client-b', 'client-a'],
			'an existing link no longer a contact'       => ['', 'client-x', 'client-a'],
		];
	}//end chosenClients()

	public function testTheClientNameIsReadWhenTheClientSchemaIsNamed(): void {
		$portal = self::PORTAL;
		$portal['clientLink']['clientSchema'] = 'client';
		$reader = $this->readerAnswering(rows: [
			['@self' => ['uuid' => 'contact-7'], 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => ['id' => 'client-zuiddrecht']],
		]);
		$entity = new class {
			public function getObject(): array {
				return ['name' => 'Gemeente Zuiddrecht'];
			}
		};
		$link = new ClientContactLink(reader: $reader, accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->recordsAnswering(entity: $entity), logger: new NullLogger());

		$claims = $link->claimsFor(config: ClientLinkConfig::fromPortal(portal: $portal), account: self::ACCOUNT);

		$this->assertSame(expected: 'contact-7', actual: $claims['contactId']);
		$this->assertSame(expected: 'client-zuiddrecht', actual: $claims['clientId']);
		$this->assertSame(expected: 'Gemeente Zuiddrecht', actual: $claims['organisationName']);
	}//end testTheClientNameIsReadWhenTheClientSchemaIsNamed()

	#[DataProvider('sinceValues')]
	public function testTheClientSinceYearIsReadFromTheNamedField(mixed $value, ?string $expected): void {
		$portal = self::PORTAL;
		$portal['clientLink']['clientSchema'] = 'client';
		$portal['clientLink']['sinceField']   = 'customerSince';
		$reader = $this->readerAnswering(rows: [
			['id' => 'contact-7', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'client-zuiddrecht'],
		]);
		$entity = new class($value) {
			public function __construct(private readonly mixed $value) {
			}

			public function getObject(): array {
				return ['name' => 'Gemeente Zuiddrecht', 'customerSince' => $this->value];
			}
		};
		$link = new ClientContactLink(reader: $reader, accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->recordsAnswering(entity: $entity), logger: new NullLogger());

		$claims = $link->claimsFor(config: ClientLinkConfig::fromPortal(portal: $portal), account: self::ACCOUNT);

		$this->assertSame(expected: 'Gemeente Zuiddrecht', actual: $claims['organisationName']);
		$this->assertSame(expected: $expected, actual: $claims['clientSince']);
	}//end testTheClientSinceYearIsReadFromTheNamedField()

	public static function sinceValues(): array {
		return [
			'a year'          => ['2024', '2024'],
			'a year number'   => [2024, '2024'],
			'a date'          => ['2024-03-01', '2024'],
			'a date and time' => ['2024-03-01T09:00:00+01:00', '2024'],
			'no year'         => ['sinds kort', null],
			'a longer number' => ['202401', null],
			'empty'           => ['', null],
			'absent'          => [null, null],
		];
	}//end sinceValues()

	public function testNoSinceFieldLeavesTheClientSinceOut(): void {
		$portal = self::PORTAL;
		$portal['clientLink']['clientSchema'] = 'client';
		$reader = $this->readerAnswering(rows: [
			['id' => 'contact-7', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'client-zuiddrecht'],
		]);
		$entity = new class {
			public function getObject(): array {
				return ['name' => 'Gemeente Zuiddrecht', 'customerSince' => '2024'];
			}
		};
		$link = new ClientContactLink(reader: $reader, accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->recordsAnswering(entity: $entity), logger: new NullLogger());

		$claims = $link->claimsFor(config: ClientLinkConfig::fromPortal(portal: $portal), account: self::ACCOUNT);

		$this->assertNull(actual: $claims['clientSince']);
	}//end testNoSinceFieldLeavesTheClientSinceOut()

	public function testAnUnverifiedAddressLinksNothingAndIsNotEvenLookedUp(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->never())->method('readCollection');
		$link = new ClientContactLink(reader: $reader, accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->noRecords(), logger: new NullLogger());

		$account                  = self::ACCOUNT;
		$account['verifiedEmail'] = false;

		$this->assertSame(
			expected: array_fill_keys(ClientContactLink::CLAIMS, null),
			actual: $link->claimsFor(config: ClientLinkConfig::fromPortal(portal: self::PORTAL), account: $account)
		);
	}//end testAnUnverifiedAddressLinksNothingAndIsNotEvenLookedUp()

	/**
	 * @param array<int, array<string, mixed>> $rows The contacts the read answers.
	 */
	#[DataProvider('noSingleClient')]
	public function testNoSingleContactWithAClientRemovesTheClaims(array $rows): void {
		$link = new ClientContactLink(reader: $this->readerAnswering(rows: $rows), accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->noRecords(), logger: new NullLogger());

		$this->assertSame(
			expected: array_fill_keys(ClientContactLink::CLAIMS, null),
			actual: $link->claimsFor(config: ClientLinkConfig::fromPortal(portal: self::PORTAL), account: self::ACCOUNT)
		);
	}//end testNoSingleContactWithAClientRemovesTheClaims()

	/**
	 * @return array<string, array{0: array<int, array<string, mixed>>}>
	 */
	public static function noSingleClient(): array {
		return [
			'no contact'            => [[]],
			'a contact of no client' => [[['id' => 'c1', 'email' => 'f.elidrissi@zuiddrecht.nl']]],
			'another address'        => [[['id' => 'c1', 'email' => 'someone@zuiddrecht.nl', 'client' => 'a']]],
		];
	}//end noSingleClient()

	/**
	 * Each way the link fails closed names its step, so an empty client
	 * overview on a demo can be traced to it (env-portal-data-r5).
	 *
	 * @param array<int, array<string, mixed>> $rows    The contacts the read answers.
	 * @param array<string, mixed>             $account The account.
	 * @param string                           $reason  The step the log names.
	 */
	#[DataProvider('noLinkReasons')]
	public function testALinkThatFailsNamesItsStep(array $rows, array $account, string $reason): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('info')->with($this->stringEndsWith($reason), $this->arrayHasKey('register'));
		$link = new ClientContactLink(reader: $this->readerAnswering(rows: $rows), accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->noRecords(), logger: $logger);

		$link->claimsFor(config: ClientLinkConfig::fromPortal(portal: self::PORTAL), account: $account);
	}//end testALinkThatFailsNamesItsStep()

	/**
	 * @return array<string, array{0: array<int, array<string, mixed>>, 1: array<string, mixed>, 2: string}>
	 */
	public static function noLinkReasons(): array {
		$one = [['id' => 'c1', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'a']];
		return [
			'unverified'    => [$one, array_replace(self::ACCOUNT, ['verifiedEmail' => false]), 'the account address is not verified'],
			'no address'    => [$one, array_replace(self::ACCOUNT, ['email' => '']), 'the account has no address'],
			'no contact'    => [[], self::ACCOUNT, 'no contact carries the address'],
			'no client'     => [[['id' => 'c1', 'email' => 'f.elidrissi@zuiddrecht.nl']], self::ACCOUNT, 'the contact names no client'],
		];
	}//end noLinkReasons()

	public function testAReadThatFailsLinksNothing(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willThrowException(new RuntimeException('down'));
		$link = new ClientContactLink(reader: $reader, accounts: $this->createMock(PortalAccountServiceInterface::class), records: $this->noRecords(), logger: new NullLogger());

		$this->assertNull(actual: $link->claimsFor(config: ClientLinkConfig::fromPortal(portal: self::PORTAL), account: self::ACCOUNT)['clientId']);
	}//end testAReadThatFailsLinksNothing()

	public function testClaimsThatCannotBeWrittenLeaveTheAccountAsItWasAndAreLogged(): void {
		$rows = [['id' => 'contact-7', 'email' => 'f.elidrissi@zuiddrecht.nl', 'client' => 'client-zuiddrecht']];

		$throwing = $this->createMock(PortalAccountServiceInterface::class);
		$throwing->method('setClaims')->willThrowException(new RuntimeException('write failed'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq could not write the client claims');
		$link = new ClientContactLink(reader: $this->readerAnswering(rows: $rows), accounts: $throwing, records: $this->noRecords(), logger: $logger);
		$this->assertSame(expected: self::ACCOUNT, actual: $link->refresh(portal: self::PORTAL, account: self::ACCOUNT));

		$refusing = $this->createMock(PortalAccountServiceInterface::class);
		$refusing->method('setClaims')->willReturn(false);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with(
			'Portaliq could not store the client claims on the account',
			['portal' => 'mijn-conduction']
		);
		$link = new ClientContactLink(reader: $this->readerAnswering(rows: $rows), accounts: $refusing, records: $this->noRecords(), logger: $logger);
		$this->assertSame(expected: self::ACCOUNT, actual: $link->refresh(portal: self::PORTAL, account: self::ACCOUNT));
	}//end testClaimsThatCannotBeWrittenLeaveTheAccountAsItWasAndAreLogged()

	public function testAPortalWithoutALinkLeavesTheAccountAlone(): void {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->expects($this->never())->method('setClaims');
		$link = new ClientContactLink(reader: $this->createMock(ScopedCollectionReaderInterface::class), accounts: $accounts, records: $this->noRecords(), logger: new NullLogger());

		$this->assertSame(expected: self::ACCOUNT, actual: $link->refresh(portal: ['slug' => 'x'], account: self::ACCOUNT));
	}//end testAPortalWithoutALinkLeavesTheAccountAlone()

	public function testSetClaimsWritesOnceRemovesNullsAndSkipsAnUnchangedAccount(): void {
		$writes = [];
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('updateObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, array|\Closure $data) use (&$writes) {
				$writes[] = $data;
				return $data;
			}
		);
		$service = new PortalAccountService($this->createMock(PortalObjectReader::class), $writer, $this->createMock(ISecureRandom::class));
		$account = ['id' => 'acc-1', 'claims' => ['pipelinq' => ['clientId' => 'old', 'contactId' => 'c1'], 'learniq' => ['guardianRef' => 'g']]];

		$this->assertTrue(condition: $service->setClaims(account: $account, appId: 'pipelinq', values: ['clientId' => 'new', 'contactId' => null]));
		$this->assertTrue(condition: $service->setClaims(account: ['id' => 'acc-1', 'claims' => ['pipelinq' => ['clientId' => 'new']]], appId: 'pipelinq', values: ['clientId' => 'new', 'contactId' => null]));
		$this->assertTrue(condition: $service->setClaims(account: ['id' => 'acc-2', 'claims' => ['pipelinq' => ['clientId' => 'x']]], appId: 'pipelinq', values: ['clientId' => null]));

		$this->assertCount(expectedCount: 2, haystack: $writes);
		$this->assertSame(expected: ['pipelinq' => ['clientId' => 'new'], 'learniq' => ['guardianRef' => 'g']], actual: $writes[0]['claims']);
		$this->assertSame(expected: [], actual: $writes[1]['claims']);
		$this->assertFalse(condition: $service->setClaims(account: $account, appId: '', values: ['clientId' => 'x']));
	}//end testSetClaimsWritesOnceRemovesNullsAndSkipsAnUnchangedAccount()

	/**
	 * @param array<int, array<string, mixed>> $rows The rows to answer.
	 *
	 * @return ScopedCollectionReaderInterface
	 */
	private function readerAnswering(array $rows): ScopedCollectionReaderInterface {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation) use ($rows): array {
				$this->assertSame(expected: ['pipelinq', 'contact', 'email', 'f.elidrissi@zuiddrecht.nl', 'conduction'], actual: [$register, $schema, $scopeField, $subjectRef, $organisation]);
				return $rows;
			}
		);

		return $reader;
	}//end readerAnswering()

	/**
	 * @param array<int, array<string, mixed>> $writes Collects each write.
	 *
	 * @return PortalAccountServiceInterface
	 */
	private function accountsRecording(array &$writes): PortalAccountServiceInterface {
		$accounts = $this->createMock(PortalAccountServiceInterface::class);
		$accounts->method('setClaims')->willReturnCallback(
			static function (array $account, string $appId, array $values) use (&$writes): bool {
				$writes[] = ['app' => $appId, 'values' => $values];
				return true;
			}
		);

		return $accounts;
	}//end accountsRecording()

	private function noRecords(): LinkedRecord {
		return $this->createMock(LinkedRecord::class);
	}//end noRecords()

	private function recordsAnswering(object $entity): LinkedRecord {
		$records = $this->createMock(LinkedRecord::class);
		$records->method('read')->willReturnCallback(
			function (array $link) use ($entity): ?array {
				$this->assertSame(expected: ['register' => 'pipelinq', 'schema' => 'client', 'id' => 'client-zuiddrecht'], actual: $link);
				return LinkedRecord::dataOf(entity: $entity);
			}
		);

		return $records;
	}//end recordsAnswering()
}//end class
