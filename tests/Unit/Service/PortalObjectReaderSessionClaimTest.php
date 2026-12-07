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
 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#2
 */
class PortalObjectReaderSessionClaimTest extends TestCase {

	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * Every test starts from a request that admitted no session.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		(new VerifiedSessionClaims())->forget();
	}//end setUp()

	/**
	 * Leave no admitted session behind for the next test class.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		(new VerifiedSessionClaims())->forget();
	}//end tearDown()

	/**
	 * An employer session for 12345678 reads only that company's invoices.
	 *
	 * @return void
	 */
	public function testAnEmployerReadsTheInvoicesOfItsSessionCompany(): void {
		$store = $this->store();
		(new VerifiedSessionClaims())->remember(subject: ['subjectRef' => 's1', 'kvk' => '12345678']);

		$rows = $this->read(reader: $this->reader(store: $store), subjectRef: 's1');

		$this->assertSame(expected: ['Factuur A'], actual: array_column(array: $rows, column_key: 'title'));
		$this->assertSame(expected: ['salesInvoice'], actual: array_column(array: $store->calls, column_key: 'schema'));
		$this->assertSame(expected: '12345678', actual: $store->calls[0]['config']['filters']['kvk']);
	}//end testAnEmployerReadsTheInvoicesOfItsSessionCompany()

	/**
	 * A session without a company, and a subject no session admitted, read nothing and query nothing.
	 *
	 * @return void
	 */
	public function testNoSessionCompanyReadsNothingAndQueriesNothing(): void {
		$store = $this->store();
		(new VerifiedSessionClaims())->remember(subject: ['subjectRef' => 'digid-1', 'kvk' => '']);

		$reader = $this->reader(store: $store);

		$this->assertSame(expected: [], actual: $this->read(reader: $reader, subjectRef: 'digid-1'));
		$this->assertSame(expected: [], actual: $this->read(reader: $reader, subjectRef: 'never-admitted'));
		$this->assertSame(expected: [], actual: $store->calls);
	}//end testNoSessionCompanyReadsNothingAndQueriesNothing()

	/**
	 * A stored account claim named `session.kvk` is never read.
	 *
	 * @return void
	 */
	public function testAStoredClaimNamedLikeTheSessionClaimIsNotRead(): void {
		$store = $this->store();
		(new VerifiedSessionClaims())->remember(subject: ['subjectRef' => 's1']);

		$this->assertSame(expected: [], actual: $this->read(reader: $this->reader(store: $store), subjectRef: 's1'));
		$this->assertNotContains(needle: 'portalAccount', haystack: array_column(array: $store->calls, column_key: 'schema'));
	}//end testAStoredClaimNamedLikeTheSessionClaimIsNotRead()

	/**
	 * Any other session claim name resolves to nothing.
	 *
	 * @return void
	 */
	public function testAnUndefinedSessionClaimReadsNothing(): void {
		$store = $this->store();
		(new VerifiedSessionClaims())->remember(subject: ['subjectRef' => 's1', 'kvk' => '12345678']);

		$this->assertSame(expected: [], actual: $this->read(reader: $this->reader(store: $store), subjectRef: 's1', scopeClaim: 'session.branch'));
		$this->assertSame(expected: [], actual: $store->calls);
	}//end testAnUndefinedSessionClaimReadsNothing()

	/**
	 * An action resolves `session.kvk` from the verified subject it is given, not from the account.
	 *
	 * @return void
	 */
	public function testAnActionResolvesTheCompanyFromTheVerifiedSubject(): void {
		$store = $this->store();
		$reader = $this->reader(store: $store);

		$this->assertSame(
			expected: '12345678',
			actual: $reader->resolveScopeValue(scopeClaim: 'session.kvk', contributingApp: 'shillinq', subject: ['subjectRef' => 's1', 'kvk' => '12345678'])
		);
		$this->assertNull(actual: $reader->resolveScopeValue(scopeClaim: 'session.kvk', contributingApp: 'shillinq', subject: ['subjectRef' => 's1']));
		$this->assertNull(
			actual: $reader->resolveScopeValue(scopeClaim: 'session.kvk', contributingApp: 'shillinq', subject: ['subjectRef' => 's1', 'kvk' => '1234'])
		);
		$this->assertSame(expected: [], actual: $store->calls);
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
	 * The reader over the given store.
	 *
	 * @param object $store The fake object service.
	 *
	 * @return PortalObjectReader
	 */
	private function reader(object $store): PortalObjectReader {
		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$dispatcher = $this->createMock(originalClassName: IEventDispatcher::class);
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->expects(matcher: $this->any())->method(constraint: 'get')->willReturnCallback(
			callback: static function (string $id) use ($store, $dispatcher) {
				if ($id === self::OS) {
					return $store;
				}

				if ($id === IEventDispatcher::class) {
					return $dispatcher;
				}

				throw new RuntimeException(message: 'no service: ' . $id);
			}
		);

		return new PortalObjectReader(
			container: $container,
			logger: $logger,
			projector: new PortalFieldProjector(logger: $logger)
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

			/**
			 * The selected schema.
			 *
			 * @var string
			 */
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
					array: array_filter(
						array: ($this->rows[$this->schema] ?? []),
						callback: static function (array $row) use ($filters): bool {
							foreach ($filters as $field => $value) {
								if (is_scalar(value: $value) === true && ($row[$field] ?? null) !== $value) {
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
