<?php

/**
 * Which journeys a resident may run, and what their committed writes carry.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\OpenRegister\Kernel\Contracts\Value\ObjectFindOptions;
use OCA\OpenRegister\Kernel\Contracts\Value\ObjectSaveOptions;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Intake\JourneyWriteStamps;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Intake\JourneyWriteStamps
 * @uses   \OCA\Portaliq\Service\Intake\AccountStampedValues
 *
 * @spec openspec/specs/portal-intake-payment/spec.md#requirement-a-portal-page-runs-a-published-journey-through-a-portal-session-proxy-req-ips-009
 */
class JourneyWriteStampsTest extends TestCase {

	private const BINDING = [
		'journeyRef' => 'j-1',
		'destination' => ['register' => 'zaken', 'schema' => 'aanvraag', 'subjectField' => 'aanvrager'],
	];

	/**
	 * The stamps service over a container and a bindings double.
	 *
	 * @param object|null                     $objectService The ObjectService double.
	 * @param PortalFormBindingResolverInterface|null $bindings The bindings.
	 * @param PortalAccountLookup|null        $accounts      The account lookup.
	 * @param LoggerInterface|null            $logger        The logger.
	 */
	private function stamps(?object $objectService = null, ?PortalFormBindingResolverInterface $bindings = null, ?PortalAccountLookup $accounts = null, ?LoggerInterface $logger = null): JourneyWriteStamps {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($objectService ?? new \stdClass());

		return new JourneyWriteStamps(
			$container,
			$logger ?? $this->createMock(LoggerInterface::class),
			$bindings ?? $this->createMock(PortalFormBindingResolverInterface::class),
			$accounts
		);
	}//end stamps()

	/**
	 * A store whose find answers $row (or throws) and records saves.
	 *
	 * @param mixed $row        What find returns.
	 * @param bool  $saveThrows Whether a save throws.
	 */
	private function store(mixed $row, bool $saveThrows = false): object {
		return new class($row, $saveThrows) {
			/**
			 * @var list<array<string,mixed>>
			 */
			public array $saved = [];

			public function __construct(
				private mixed $row,
				private bool $saveThrows,
			) {
			}//end __construct()

			public function find(string $id, ObjectFindOptions $options, bool $_rbac = true, bool $_multitenancy = true): mixed {
				return $this->row;
			}//end find()

			public function saveObject(array $object, ObjectSaveOptions $options, bool $_rbac = true, bool $_multitenancy = true): array {
				if ($this->saveThrows === true) {
					throw new RuntimeException('locked');
				}

				$this->saved[] = ['object' => $object, 'uuid' => $options->uuid];
				return $object;
			}//end saveObject()
		};
	}//end store()

	public function testBindingForFindsThePublishedBindingOfTheJourney(): void {
		$bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$bindings->method('allPublishedBindings')->willReturn(['junk', ['journeyRef' => 'other'], self::BINDING]);

		$this->assertSame(self::BINDING, $this->stamps(bindings: $bindings)->bindingFor(' j-1 '));
		$this->assertNull($this->stamps(bindings: $bindings)->bindingFor('j-404'));
	}//end testBindingForFindsThePublishedBindingOfTheJourney()

	public function testBindingForAnEmptyJourneyIsNullWithoutReadingBindings(): void {
		$bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$bindings->expects($this->never())->method('allPublishedBindings');

		$this->assertNull($this->stamps(bindings: $bindings)->bindingFor('  '));
	}//end testBindingForAnEmptyJourneyIsNullWithoutReadingBindings()

	public function testBindingForIsNullAndLoggedWhenTheBindingsCannotBeRead(): void {
		$bindings = $this->createMock(PortalFormBindingResolverInterface::class);
		$bindings->method('allPublishedBindings')->willThrowException(new RuntimeException('db down'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('could not be read'), ['reason' => 'db down']);

		$this->assertNull($this->stamps(bindings: $bindings, logger: $logger)->bindingFor('j-1'));
	}//end testBindingForIsNullAndLoggedWhenTheBindingsCannotBeRead()

	public function testValuesForANonArrayDestinationIsEmpty(): void {
		$this->assertSame([], $this->stamps()->valuesFor(['destination' => 'zaken'], 's-1'));
	}//end testValuesForANonArrayDestinationIsEmpty()

	public function testValuesForCarriesTheAccountValuesAndTheSubject(): void {
		$accounts = $this->createMock(PortalAccountLookup::class);
		$accounts->method('bySubjectRef')->with('s-1')->willReturn(['email' => 'a@example.org', 'name' => '']);
		$binding = ['destination' => ['subjectField' => 'aanvrager', 'fromAccount' => ['mail' => 'email', 'naam' => 'name']]];

		$this->assertSame(['mail' => 'a@example.org', 'aanvrager' => 's-1'], $this->stamps(accounts: $accounts)->valuesFor($binding, 's-1'));
	}//end testValuesForCarriesTheAccountValuesAndTheSubject()

	public function testValuesForWithoutAnAccountCarriesOnlyTheSubject(): void {
		$accounts = $this->createMock(PortalAccountLookup::class);
		$accounts->method('bySubjectRef')->willReturn(null);
		$binding = ['destination' => ['subjectField' => 'aanvrager', 'fromAccount' => ['mail' => 'email']]];

		$this->assertSame(['aanvrager' => 's-1'], $this->stamps(accounts: $accounts)->valuesFor($binding, 's-1'));
	}//end testValuesForWithoutAnAccountCarriesOnlyTheSubject()

	public function testStampWritesTheSubjectOverOnlyTheDestinationObjects(): void {
		$store     = $this->store(['titel' => 'x', '@self' => ['id' => 'o-1']]);
		$committed = ['objects' => [
			['register' => 'zaken', 'schema' => 'aanvraag', 'id' => 'o-1'],
			['register' => 'zaken', 'schema' => 'bijlage', 'id' => 'o-2'],
			['register' => 'zaken', 'schema' => 'aanvraag', 'id' => ' '],
			'junk',
		]];

		$this->assertSame(1, $this->stamps(objectService: $store)->stamp(self::BINDING, 's-1', $committed));
		$this->assertSame([['object' => ['titel' => 'x', 'aanvrager' => 's-1'], 'uuid' => 'o-1']], $store->saved);
	}//end testStampWritesTheSubjectOverOnlyTheDestinationObjects()

	public function testStampWithoutADestinationRegisterStampsNothing(): void {
		$store   = $this->store(['titel' => 'x']);
		$binding = ['destination' => ['register' => '', 'schema' => 'aanvraag', 'subjectField' => 'aanvrager']];

		$this->assertSame(0, $this->stamps(objectService: $store)->stamp($binding, 's-1', ['objects' => [['register' => '', 'schema' => 'aanvraag', 'id' => 'o-1']]]));
		$this->assertSame([], $store->saved);
	}//end testStampWithoutADestinationRegisterStampsNothing()

	public function testStampSkipsAnObjectThatReadsAsNothing(): void {
		$store = $this->store(null);

		$this->assertSame(0, $this->stamps(objectService: $store)->stamp(self::BINDING, 's-1', ['objects' => [['register' => 'zaken', 'schema' => 'aanvraag', 'id' => 'o-1']]]));
		$this->assertSame([], $store->saved);
	}//end testStampSkipsAnObjectThatReadsAsNothing()

	public function testStampLogsAndCountsNothingWhenTheSaveFails(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with($this->stringContains('could not be stamped'), ['schema' => 'aanvraag', 'reason' => 'locked']);

		$stamped = $this->stamps(objectService: $this->store(['titel' => 'x'], saveThrows: true), logger: $logger)
			->stamp(self::BINDING, 's-1', ['objects' => [['register' => 'zaken', 'schema' => 'aanvraag', 'id' => 'o-1']]]);

		$this->assertSame(0, $stamped);
	}//end testStampLogsAndCountsNothingWhenTheSaveFails()
}//end class
