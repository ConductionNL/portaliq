<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalFieldProjector;
use OCA\Portaliq\Service\PortalObjectReader;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A collection scoped on the row's own id reads that row: OpenRegister
 * ignores an `id` filter, so the read selects the row by id, and the row is
 * still verified against the scope value.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-collection-scoped-on-the-rows-own-id-reads-that-row
 */
class PortalObjectReaderOwnIdScopeTest extends TestCase {
	private const OS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * A direct read on `id` asks OpenRegister for that id, keeps the declared
	 * filter, and drops a row that is not the subject's.
	 *
	 * @return void
	 */
	public function testADirectReadOnIdSelectsTheRowById(): void {
		$service = $this->service(rows: [['id' => 'profile-1', 'schoolId' => 'school-z'], ['id' => 'profile-2', 'schoolId' => 'school-x']]);

		$rows = $this->reader(service: $service)->readCollection(
			register: 'learniq',
			schema: 'learner-profile',
			scopeField: 'id',
			subjectRef: 'profile-1',
			limit: 5,
			filter: ['active' => true]
		);

		$this->assertSame(expected: ['profile-1'], actual: $service->received['ids']);
		$this->assertSame(expected: ['active' => true], actual: $service->received['filters']);
		$this->assertSame(expected: ['profile-1'], actual: array_column($rows, 'id'));
	}//end testADirectReadOnIdSelectsTheRowById()

	/**
	 * A page scoped on `uuid` selects by id too; any other field stays a filter.
	 *
	 * @return void
	 */
	public function testAPageOnUuidSelectsByIdAndOtherFieldsStayFilters(): void {
		$service = $this->service(rows: [['id' => 'org-1', 'uuid' => 'org-1']]);
		$reader  = $this->reader(service: $service);

		$page = $reader->readScopedPage(
			target: [
				'register'     => 'r',
				'schema'       => 's',
				'scopeField'   => 'uuid',
				'scopeValue'   => 'org-1',
				'organisation' => '',
			],
			page: ['filter' => [], 'limit' => 10, 'offset' => 0]
		);
		$this->assertSame(expected: ['org-1'], actual: $service->received['ids']);
		$this->assertSame(expected: [], actual: $service->received['filters']);
		$this->assertCount(expectedCount: 1, haystack: $page['rows']);

		$reader->readScopedPage(
			target: [
				'register'     => 'r',
				'schema'       => 's',
				'scopeField'   => 'learnerRef',
				'scopeValue'   => 'l-1',
				'organisation' => '',
			],
			page: ['filter' => [], 'limit' => 10, 'offset' => 20]
		);
		$this->assertArrayNotHasKey(key: 'ids', array: $service->received);
		$this->assertSame(expected: ['learnerRef' => 'l-1'], actual: $service->received['filters']);
		$this->assertSame(expected: 20, actual: $service->received['offset']);
	}//end testAPageOnUuidSelectsByIdAndOtherFieldsStayFilters()

	/**
	 * The reader over a stub OpenRegister.
	 *
	 * @param object $service The stub object service.
	 *
	 * @return PortalObjectReader
	 */
	private function reader(object $service): PortalObjectReader {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($service) {
				if ($id === self::OS) {
					return $service;
				}

				throw new RuntimeException(message: 'no service: ' . $id);
			}
		);

		$logger = $this->createMock(LoggerInterface::class);
		return new PortalObjectReader(container: $container, logger: $logger, projector: new PortalFieldProjector(logger: $logger));
	}//end reader()

	/**
	 * A stub object service that answers every read with the given rows.
	 *
	 * @param array<int, array<string, mixed>> $rows The rows OpenRegister hands back.
	 *
	 * @return object
	 */
	private function service(array $rows): object {
		return new class($rows) {
			/**
			 * The last findAll config.
			 *
			 * @var array<string, mixed>
			 */
			public array $received = [];

			/**
			 * @param array<int, array<string, mixed>> $rows The rows.
			 */
			public function __construct(private array $rows) {
			}

			/**
			 * @param string $register The register.
			 *
			 * @return self
			 */
			public function setRegister(string $register): self {
				return $this;
			}

			/**
			 * @param string $schema The schema.
			 *
			 * @return self
			 */
			public function setSchema(string $schema): self {
				return $this;
			}

			/**
			 * @param array<string, mixed> $config        The query.
			 * @param bool                 $_rbac         Ignored.
			 * @param bool                 $_multitenancy Ignored.
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function findAll(array $config, bool $_rbac=true, bool $_multitenancy=true): array {
				$this->received = $config;
				return $this->rows;
			}
		};
	}//end service()
}//end class
