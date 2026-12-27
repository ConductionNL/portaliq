<?php

/**
 * A submit onto a destination closed to the public that grants portaliq its
 * create runs for the portal's organisation with portaliq acting, and its
 * binding is checked as portal-system; when that cannot run, nothing is
 * written and the answer is 403.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\ClosedDestinationWrite;
use OCA\Portaliq\Service\Intake\DestinationIntake;
use OCA\Portaliq\Service\Intake\DestinationMapping;
use OCA\Portaliq\Service\Intake\DestinationSubmit;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Service\Tenancy\CannotActAsApp;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\FormSubmitFake;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @covers \OCA\Portaliq\Service\Intake\DestinationSubmit
 * @covers \OCA\Portaliq\Service\Intake\DestinationIntake
 * @uses   \OCA\Portaliq\Service\Intake\ClosedDestinationWrite
 * @uses   \OCA\Portaliq\Service\Intake\DestinationMapping
 * @uses   \OCA\Portaliq\Service\Intake\DestinationRules
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenComparison
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenLocal
 * @uses \OCA\Portaliq\Service\Intake\DestinationAnswerFit
 */
class DestinationSubmitClosedTest extends TestCase {

	private const DESTINATION = ['register' => 'dossiq', 'schema' => 'case'];

	public function testAClosedDestinationIsWrittenAsPortaliqForThePortalsOrganisation(): void {
		$fake   = new FormSubmitFake(outcome: ['reference' => 'Z-1']);
		$closed = $this->closed(available: true);
		$closed->expects($this->once())->method('run')
			->with('zuid', $this->callback(static fn (mixed $value): bool => is_callable($value)))
			->willReturnCallback(static fn (string $portal, callable $operation): mixed => $operation());

		$result = $this->submitter(fake: $fake, grant: ['create' => ['app:portaliq']], closed: $closed)
			->submit(destination: self::DESTINATION, mapping: [], payload: ['title' => 'X'], scope: 'zuid/melding');

		$this->assertTrue($result['ok']);
		$this->assertSame('Z-1', $result['answer']['reference']);
		$this->assertCount(1, $fake->calls);
		$this->assertNull($fake->calls[0]['subject'], 'still anonymous: no Nextcloud user is made up');
	}//end testAClosedDestinationIsWrittenAsPortaliqForThePortalsOrganisation()

	public function testWithoutTheAppPrincipalAClosedDestinationWritesNothingAnd403s(): void {
		$fake   = new FormSubmitFake(outcome: ['reference' => 'Z-1']);
		$closed = $this->closed(available: false);
		$closed->expects($this->never())->method('run');
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning');

		$result = $this->submitter(fake: $fake, grant: ['create' => ['app:portaliq']], closed: $closed, logger: $logger)
			->submit(destination: self::DESTINATION, mapping: [], payload: [], scope: 'zuid/melding');

		$this->assertSame(403, $result['status']);
		$this->assertSame([], $fake->calls);
	}//end testWithoutTheAppPrincipalAClosedDestinationWritesNothingAnd403s()

	public function testAPortalWhoseOrganisationDoesNotResolveWritesNothingAnd403s(): void {
		$fake   = new FormSubmitFake(outcome: ['reference' => 'Z-1']);
		$closed = $this->closed(available: true);
		$closed->method('run')->willThrowException(new CannotActAsApp('The portal names no organisation.'));

		$result = $this->submitter(fake: $fake, grant: ['create' => ['app:portaliq']], closed: $closed)
			->submit(destination: self::DESTINATION, mapping: [], payload: [], scope: '');

		$this->assertSame(403, $result['status']);
		$this->assertSame([], $fake->calls);
	}//end testAPortalWhoseOrganisationDoesNotResolveWritesNothingAnd403s()

	public function testADestinationThatDoesNotGrantPortaliqStaysTheAnonymousWrite(): void {
		$fake   = new FormSubmitFake(outcome: ['reference' => 'P-1']);
		$closed = $this->closed(available: true);
		$closed->expects($this->never())->method('run');

		$result = $this->submitter(fake: $fake, grant: ['create' => ['public']], closed: $closed)
			->submit(destination: self::DESTINATION, mapping: [], payload: [], scope: 'zuid/melding');

		$this->assertTrue($result['ok']);
		$this->assertCount(1, $fake->calls);
	}//end testADestinationThatDoesNotGrantPortaliqStaysTheAnonymousWrite()

	/**
	 * @return array<string, array{0: array<string, mixed>, 1: bool, 2: bool, 3: string}>
	 */
	public static function audiences(): array {
		return [
			'grant, OpenRegister can' => [['create' => ['app:portaliq']], true, true, 'portal-system'],
			'grant, OpenRegister cannot' => [['create' => ['app:portaliq']], false, true, 'public'],
			'no grant' => [['create' => ['staff']], true, true, 'public'],
			'no writer wired' => [['create' => ['app:portaliq']], true, false, 'public'],
		];
	}//end audiences()

	/**
	 * @param array<string, mixed> $grant    The schema's authorization block.
	 * @param bool                 $can      Whether OpenRegister can act as an app.
	 * @param bool                 $wired    Whether the closed-destination writer is wired.
	 * @param string               $audience The expected audience.
	 */
	#[DataProvider('audiences')]
	public function testTheBindingIsCheckedAsPortalSystemOnlyWhenItCanBeSent(array $grant, bool $can, bool $wired, string $audience): void {
		$closed = null;
		if ($wired === true) {
			$closed = $this->closed(available: $can);
		}

		$this->assertSame($audience, $this->submitter(fake: new FormSubmitFake(), grant: $grant, closed: $closed)->audienceFor(destination: self::DESTINATION));
	}//end testTheBindingIsCheckedAsPortalSystemOnlyWhenItCanBeSent()

	public function testTheIntakeChecksAndSubmitsWithTheAudienceAndPortalOfTheBinding(): void {
		$validator = new class {
			public array $audiences = [];

			public function validate(array $mapping, object $destination): array {
				$this->audiences[] = $destination->audience;
				return [];
			}
		};
		$fake   = new FormSubmitFake(outcome: ['reference' => 'Z-2']);
		$closed = $this->closed(available: true);
		$closed->expects($this->once())->method('run')->with('zuid', $this->callback(static fn (mixed $value): bool => is_callable($value)))
			->willReturnCallback(static fn (string $portal, callable $operation): mixed => $operation());
		$schemas = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(['properties' => ['title' => ['type' => 'string']]]);

		$intake = new DestinationIntake(
			submitter: $this->submitter(fake: $fake, grant: ['create' => ['app:portaliq']], closed: $closed, more: ['OCA\\OpenRegister\\Service\\Form\\FormDestinationValidator' => $validator]),
			mapping: new DestinationMapping(),
			schemas: $schemas
		);
		$binding = ['portal' => 'zuid', 'route' => 'melding', 'destination' => self::DESTINATION];
		$render  = ['fields' => [['name' => 'title', 'type' => 'text']]];

		$this->assertSame([], $intake->check(binding: $binding, render: $render));
		$this->assertSame(['portal-system'], $validator->audiences);
		$this->assertTrue($intake->submit(binding: $binding, render: $render, answers: ['title' => 'X'])['ok']);
	}//end testTheIntakeChecksAndSubmitsWithTheAudienceAndPortalOfTheBinding()

	/**
	 * The closed-destination writer, available or not.
	 *
	 * @param bool $available Whether OpenRegister can act as an app.
	 *
	 * @return ClosedDestinationWrite&\PHPUnit\Framework\MockObject\MockObject
	 */
	private function closed(bool $available): ClosedDestinationWrite {
		$closed = $this->getMockBuilder(ClosedDestinationWrite::class)->disableOriginalConstructor()->onlyMethods(['available', 'run'])->getMock();
		$closed->method('available')->willReturn($available);
		return $closed;
	}//end closed()

	/**
	 * The submitter over the fake submit service and a case schema with this block.
	 *
	 * @param FormSubmitFake              $fake   The submit service.
	 * @param array<string, mixed>        $grant  The schema's authorization block.
	 * @param ClosedDestinationWrite|null $closed The closed-destination writer.
	 * @param LoggerInterface|null        $logger The logger.
	 * @param array<string, object>       $more   More services.
	 *
	 * @return DestinationSubmit
	 */
	private function submitter(FormSubmitFake $fake, array $grant, ?ClosedDestinationWrite $closed, ?LoggerInterface $logger = null, array $more = []): DestinationSubmit {
		$schema = self::schemaEntity(grant: $grant);
		$mapper = new class($schema) {
			public function __construct(private object $schema) {
			}

			public function findBySlug(string $slug, int $limit, int $offset, bool $_rbac, bool $_multitenancy): array {
				return $slug === 'case' ? [$this->schema] : [];
			}
		};

		return new DestinationSubmit(
			$fake->container(['OCA\\OpenRegister\\Db\\SchemaMapper' => $mapper] + $more),
			$logger ?? $this->createMock(LoggerInterface::class),
			$closed
		);
	}//end submitter()

	/**
	 * The case schema with this authorization block, as the schema mapper
	 * hands it over.
	 *
	 * Where OpenRegister is installed (CI), its FormDestination takes only its
	 * own Schema entity, so a stand-in object made the check throw and read
	 * as an unreachable destination; there the real entity is used.
	 *
	 * @param array<string, mixed> $grant The schema's authorization block.
	 *
	 * @return object
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-binding-onto-a-closed-destination-is-checked-as-portal-system-req-pcd-003
	 */
	private static function schemaEntity(array $grant): object {
		$entityClass = 'OCA\\OpenRegister\\Db\\Schema';
		if (class_exists($entityClass) === false) {
			return ClosedDestinationWriteTest::schema($grant);
		}

		$entity = new $entityClass();
		$entity->setAuthorization($grant);
		return $entity;
	}//end schemaEntity()
}//end class
