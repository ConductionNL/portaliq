<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Support\VerifiedSessionClaims;
use OCA\Portaliq\Service\PortalFieldProjector;
use OCA\Portaliq\Service\PortalObjectReader;
use OCP\EventDispatcher\IEventDispatcher;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * `scopeClaim: "session.kvk"` scopes by the admitted session's company and
 * never by a stored account claim; anything else fails closed.
 *
 * @spec openspec/changes/scope-by-the-session-company/tasks.md#2
 */
class PortalObjectReaderSessionClaimTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * An employer session for 12345678 reads only that company's invoices.
	 *
	 * @return void
	 */
	public function testAnEmployerReadsTheInvoicesOfItsSessionCompany(): void {
		$store = $this->store();
		$claims = new VerifiedSessionClaims();
		$claims->remember(subject: ['subjectRef' => 's1', 'kvk' => '12345678']);

		$rows = $this->read(reader: $this->reader(store: $store, claims: $claims), subjectRef: 's1');

		$this->assertSame(['Factuur A'], array_column($rows, 'title'));
		$this->assertSame(['salesInvoice'], array_column($store->calls, 'schema'));
		$this->assertSame('12345678', $store->calls[0]['config']['filters']['kvk']);
	}//end testAnEmployerReadsTheInvoicesOfItsSessionCompany()

	/**
	 * A session without a company, and a subject no session admitted, read nothing and query nothing.
	 *
	 * @return void
	 */
	public function testNoSessionCompanyReadsNothingAndQueriesNothing(): void {
		$store = $this->store();
		$claims = new VerifiedSessionClaims();
		$claims->remember(subject: ['subjectRef' => 'digid-1', 'kvk' => '']);

		$reader = $this->reader(store: $store, claims: $claims);

		$this->assertSame([], $this->read(reader: $reader, subjectRef: 'digid-1'));
		$this->assertSame([], $this->read(reader: $reader, subjectRef: 'never-admitted'));
		$this->assertSame([], $store->calls);
	}//end testNoSessionCompanyReadsNothingAndQueriesNothing()

	/**
	 * A stored account claim named `session.kvk` is never read.
	 *
	 * @return void
	 */
	public function testAStoredClaimNamedLikeTheSessionClaimIsNotRead(): void {
		$store = $this->store();
		$claims = new VerifiedSessionClaims();
		$claims->remember(subject: ['subjectRef' => 's1']);

		$this->assertSame([], $this->read(reader: $this->reader(store: $store, claims: $claims), subjectRef: 's1'));
		$this->assertNotContains('portalAccount', array_column($store->calls, 'schema'));
	}//end testAStoredClaimNamedLikeTheSessionClaimIsNotRead()

	/**
	 * Any other session claim name resolves to nothing.
	 *
	 * @return void
	 */
	public function testAnUndefinedSessionClaimReadsNothing(): void {
		$store = $this->store();
		$claims = new VerifiedSessionClaims();
		$claims->remember(subject: ['subjectRef' => 's1', 'kvk' => '12345678']);

		$this->assertSame([], $this->read(reader: $this->reader(store: $store, claims: $claims), subjectRef: 's1', scopeClaim: 'session.branch'));
		$this->assertSame([], $store->calls);
	}//end testAnUndefinedSessionClaimReadsNothing()

	/**
	 * An action resolves `session.kvk` from the verified subject it is given, not from the account.
	 *
	 * @return void
	 */
	public function testAnActionResolvesTheCompanyFromTheVerifiedSubject(): void {
		$store = $this->store();
		$reader = $this->reader(store: $store, claims: new VerifiedSessionClaims());

		$this->assertSame(
			'12345678',
			$reader->resolveScopeValue(scopeClaim: 'session.kvk', contributingApp: 'shillinq', subject: ['subjectRef' => 's1', 'kvk' => '12345678'])
		);
		$this->assertNull($reader->resolveScopeValue(scopeClaim: 'session.kvk', contributingApp: 'shillinq', subject: ['subjectRef' => 's1']));
		$this->assertNull($reader->resolveScopeValue(scopeClaim: 'session.kvk', contributingApp: 'shillinq', subject: ['subjectRef' => 's1', 'kvk' => '1234']));
		$this->assertSame([], $store->calls);
	}//end testAnActionResolvesTheCompanyFromTheVerifiedSubject()

	/**
	 * Read the employer invoices.
	 *
	 * @param PortalObjectReader $reader     The reader.
	 * @param string             $subjectRef The subject.
	 * @param string             $scopeClaim The declared scope claim.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function read(PortalObjectReader $reader, string $subjectRef, string $scopeClaim = 'session.kvk'): array {
		return $reader->readCollection(
			register: 'shillinq',
			schema: 'salesInvoice',
			scopeField: 'kvk',
			subjectRef: $subjectRef,
			organisation: 'org-1',
			limit: 200,
			scopeClaim: $scopeClaim,
			contributingApp: 'shillinq',
			via: null,
			audience: 'employer'
		);
	}//end read()

	/**
	 * The reader over the given store and session claims.
	 *
	 * @param object                $store  The fake object service.
	 * @param VerifiedSessionClaims $claims The admitted sessions' claims.
	 *
	 * @return PortalObjectReader
	 */
	private function reader(object $store, VerifiedSessionClaims $claims): PortalObjectReader {
		$logger = $this->createMock(LoggerInterface::class);
		$dispatcher = $this->createMock(IEventDispatcher::class);
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($store, $dispatcher) {
				if ($id === self::OS) {
					return $store;
				}

				if ($id === IEventDispatcher::class) {
					return $dispatcher;
				}

				throw new RuntimeException('no service: ' . $id);
			}
		);

		return new PortalObjectReader(
			container: $container,
			logger: $logger,
			projector: new PortalFieldProjector($logger),
			sessionClaims: $claims
		);
	}//end reader()

	/**
	 * A store filtering on the scope field, with an account that stores a `session.kvk` claim.
	 *
	 * @return object
	 */
	private function store(): object {
		return new class {
			/**
			 * The reads made.
			 *
			 * @var array<int, array<string, mixed>>
			 */
			public array $calls = [];

			private string $schema = '';

			/**
			 * Rows per schema.
			 *
			 * @var array<string, array<int, array<string, mixed>>>
			 */
			private array $rows = [
				'portalAccount' => [['subjectRef' => 's1', 'organisation' => 'org-1', 'claims' => ['session' => ['kvk' => '87654321']]]],
				'salesInvoice' => [
					['id' => 'i1', 'kvk' => '12345678', 'organisation' => 'org-1', 'title' => 'Factuur A'],
					['id' => 'i2', 'kvk' => '87654321', 'organisation' => 'org-1', 'title' => 'Factuur B'],
				],
			];

			/**
			 * Selects the register.
			 *
			 * @param string $register The register.
			 *
			 * @return self
			 */
			public function setRegister(string $register): self {
				return $this;
			}//end setRegister()

			/**
			 * Selects the schema.
			 *
			 * @param string $schema The schema.
			 *
			 * @return self
			 */
			public function setSchema(string $schema): self {
				$this->schema = $schema;
				return $this;
			}//end setSchema()

			/**
			 * The rows matching every scalar filter.
			 *
			 * @param array $config        The read configuration.
			 * @param bool  $_rbac         Whether RBAC applies.
			 * @param bool  $_multitenancy Whether multitenancy applies.
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function findAll(array $config, bool $_rbac = true, bool $_multitenancy = true): array {
				$this->calls[] = ['schema' => $this->schema, 'config' => $config];
				$filters = (array)($config['filters'] ?? []);
				return array_values(
					array_filter(
						($this->rows[$this->schema] ?? []),
						static function (array $row) use ($filters): bool {
							foreach ($filters as $field => $value) {
								if (is_scalar($value) === true && ($row[$field] ?? null) !== $value) {
									return false;
								}
							}

							return true;
						}
					)
				);
			}//end findAll()
		};
	}//end store()
}//end class
