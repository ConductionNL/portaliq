<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/competitor-parity-2026-09/tasks.md (17.3)
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CasePageLayout;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The case page asks buildiq's page layout as the visitor, and keeps only names.
 *
 * @spec openspec/changes/competitor-parity-2026-09/tasks.md (17.3)
 */
class CasePageLayoutTest extends TestCase {

	private const CATALOGUE = 'OCA\\OpenRegister\\Service\\Integration\\IntegrationCatalogueInterface';

	/**
	 * A leaf that records how it was asked and answers what it is given.
	 *
	 * @param array<string, mixed>|null $answer The leaf's answer; null for no leaf.
	 * @param array<int, mixed>         $calls  Collects each call's arguments.
	 *
	 * @return object The catalogue.
	 */
	private function catalogue(?array $answer, array &$calls, bool $throws = false): object {
		$leaf = ($answer === null) ? null : new class($answer, $calls, $throws) {
			/**
			 * @param array<string, mixed> $answer The answer.
			 * @param array<int, mixed>    $calls  The calls.
			 * @param bool                 $throws Whether list() throws.
			 */
			public function __construct(private array $answer, private array &$calls, private bool $throws) {
			}

			/**
			 * @return array<string, mixed>
			 */
			public function list(string $register, string $schema, string $objectId, array $filters = []): array {
				$this->calls[] = func_get_args();
				if ($this->throws === true) {
					throw new RuntimeException('leaf down');
				}
				return $this->answer;
			}
		};

		return new class($leaf) {
			/**
			 * @param object|null $leaf The leaf.
			 */
			public function __construct(private ?object $leaf) {
			}

			public function get(string $id): ?object {
				return ($id === CasePageLayout::LEAF_ID) ? $this->leaf : null;
			}
		};
	}

	/**
	 * The service over a container that holds (or lacks) the catalogue.
	 *
	 * @param object|null $catalogue The catalogue; null when OpenRegister lacks it.
	 *
	 * @return CasePageLayout
	 */
	private function layout(?object $catalogue): CasePageLayout {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('has')->willReturnCallback(fn (string $id): bool => $id === self::CATALOGUE && $catalogue !== null);
		$container->method('get')->willReturnCallback(fn (string $id): ?object => $catalogue);

		return new CasePageLayout(container: $container, logger: $this->createMock(LoggerInterface::class));
	}

	public function testItAsksWithTheCaseAndNoAudienceOfItsOwn(): void {
		$calls  = [];
		$answer = ['items' => [['header' => ['fields' => ['identifier', 'status']], 'tabs' => [['id' => 'overview', 'label' => 'Overzicht']]]], 'total' => 1];
		$case   = ['id' => 'c1', 'identifier' => 'Z-1', 'status' => 'open', 'bsn' => '999'];

		$result = $this->layout(catalogue: $this->catalogue(answer: $answer, calls: $calls))
			->forCase(register: 'dossiq', schema: 'case', id: 'c1', case: $case, visible: ['identifier' => 'Z-1', 'status' => 'open']);

		self::assertSame([['dossiq', 'case', 'c1', ['object' => $case]]], $calls);
		self::assertSame(['header' => ['fields' => ['identifier', 'status']], 'tabs' => [['id' => 'overview', 'label' => 'Overzicht']]], $result);
	}

	public function testAHeaderFieldTheResidentCannotSeeIsNeverNamed(): void {
		$calls  = [];
		$answer = ['items' => [['header' => ['fields' => ['identifier', 'bsn', 'identifier', 7]], 'tabs' => [['label' => 'no id'], ['id' => 'docs']]]]];

		$result = $this->layout(catalogue: $this->catalogue(answer: $answer, calls: $calls))
			->forCase(register: 'r', schema: 's', id: 'c1', case: ['bsn' => '999', 'identifier' => 'Z-1'], visible: ['identifier' => 'Z-1']);

		self::assertSame(['header' => ['fields' => ['identifier']], 'tabs' => [['id' => 'docs', 'label' => '']]], $result);
	}

	public function testNothingAnswersAndThePageRendersAsToday(): void {
		$calls = [];
		$empty = $this->layout(catalogue: $this->catalogue(answer: ['items' => [], 'total' => 0], calls: $calls));
		self::assertNull($empty->forCase(register: 'r', schema: 's', id: 'c1', case: [], visible: []));

		$noLeaf = $this->layout(catalogue: $this->catalogue(answer: null, calls: $calls));
		self::assertNull($noLeaf->forCase(register: 'r', schema: 's', id: 'c1', case: [], visible: []));

		self::assertNull($this->layout(catalogue: null)->forCase(register: 'r', schema: 's', id: 'c1', case: [], visible: []));
	}

	public function testAFailingLeafRendersAsToday(): void {
		$calls  = [];
		$result = $this->layout(catalogue: $this->catalogue(answer: ['items' => [['tabs' => []]]], calls: $calls, throws: true))
			->forCase(register: 'r', schema: 's', id: 'c1', case: [], visible: []);

		self::assertNull($result);
		self::assertCount(1, $calls);
	}
}//end class
