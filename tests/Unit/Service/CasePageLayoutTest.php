<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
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
 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
 */
class CasePageLayoutTest extends TestCase {

	private const CATALOGUE = 'OCA\\OpenRegister\\Service\\Integration\\IntegrationCatalogueInterface';

	private const TARGET = ['register' => 'dossiq', 'schema' => 'case', 'id' => 'c1'];

	/**
	 * A catalogue whose leaf records how it was asked and answers what it is given.
	 *
	 * @param array<string, mixed>|null $answer The leaf's answer; null for no leaf.
	 * @param array<int, mixed>         $calls  Collects each call's arguments.
	 * @param bool                      $throws Whether the leaf throws.
	 *
	 * @return object The catalogue.
	 */
	private function catalogue(?array $answer, array &$calls, bool $throws=false): object {
		$leaf = null;
		if ($answer !== null) {
			$leaf = new class($answer, $calls, $throws) {
				/**
				 * Constructor.
				 *
				 * @param array<string, mixed> $answer The answer.
				 * @param array<int, mixed>    $calls  The calls.
				 * @param bool                 $throws Whether list() throws.
				 */
				public function __construct(private array $answer, private array &$calls, private bool $throws) {
				}

				/**
				 * The leaf's list call.
				 *
				 * @param string               $register The register.
				 * @param string               $schema   The schema.
				 * @param string               $objectId The object id.
				 * @param array<string, mixed> $filters  The filters.
				 *
				 * @return array<string, mixed>
				 */
				public function list(string $register, string $schema, string $objectId, array $filters=[]): array {
					$this->calls[] = [$register, $schema, $objectId, $filters];
					if ($this->throws === true) {
						throw new RuntimeException(message: 'leaf down');
					}

					return $this->answer;
				}
			};
		}

		return new class($leaf) {
			/**
			 * Constructor.
			 *
			 * @param object|null $leaf The leaf.
			 */
			public function __construct(private ?object $leaf) {
			}

			/**
			 * The leaf by id.
			 *
			 * @param string $id The leaf id.
			 *
			 * @return object|null
			 */
			public function get(string $id): ?object {
				if ($id === CasePageLayout::LEAF_ID) {
					return $this->leaf;
				}

				return null;
			}
		};
	}//end catalogue()

	/**
	 * The service over a container that holds (or lacks) the catalogue.
	 *
	 * @param object|null $catalogue The catalogue; null when OpenRegister lacks it.
	 *
	 * @return CasePageLayout
	 */
	private function layout(?object $catalogue): CasePageLayout {
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('has')->willReturnCallback(fn (string $id): bool => $id === self::CATALOGUE && $catalogue !== null);
		$container->method('get')->willReturnCallback(fn (string $id): ?object => $catalogue);

		return new CasePageLayout(container: $container, logger: $this->createMock(originalClassName: LoggerInterface::class));
	}//end layout()

	/**
	 * The leaf is asked with the case and nothing about who asks.
	 *
	 * @return void
	 */
	public function testItAsksWithTheCaseAndNoAudienceOfItsOwn(): void {
		$calls  = [];
		$tabs   = [['id' => 'overview', 'label' => 'Overzicht']];
		$answer = ['items' => [['header' => ['fields' => ['identifier', 'status']], 'tabs' => $tabs]], 'total' => 1];
		$case   = ['id' => 'c1', 'identifier' => 'Z-1', 'status' => 'open', 'bsn' => '999'];

		$result = $this->layout(catalogue: $this->catalogue(answer: $answer, calls: $calls))
			->forCase(target: self::TARGET, case: $case, visible: ['identifier' => 'Z-1', 'status' => 'open']);

		self::assertSame(expected: [['dossiq', 'case', 'c1', ['object' => $case]]], actual: $calls);
		self::assertSame(expected: ['header' => ['fields' => ['identifier', 'status']], 'tabs' => $tabs], actual: $result);
	}//end testItAsksWithTheCaseAndNoAudienceOfItsOwn()

	/**
	 * A header field the projection withheld is never named; a tab without an id is left out.
	 *
	 * @return void
	 */
	public function testAHeaderFieldTheResidentCannotSeeIsNeverNamed(): void {
		$calls  = [];
		$answer = ['items' => [['header' => ['fields' => ['identifier', 'bsn', 'identifier', 7]], 'tabs' => [['label' => 'no id'], ['id' => 'docs']]]]];

		$result = $this->layout(catalogue: $this->catalogue(answer: $answer, calls: $calls))
			->forCase(target: self::TARGET, case: ['bsn' => '999', 'identifier' => 'Z-1'], visible: ['identifier' => 'Z-1']);

		self::assertSame(expected: ['header' => ['fields' => ['identifier']], 'tabs' => [['id' => 'docs', 'label' => '']]], actual: $result);
	}//end testAHeaderFieldTheResidentCannotSeeIsNeverNamed()

	/**
	 * No layout, no leaf or no catalogue: null, and the page renders as today.
	 *
	 * @return void
	 */
	public function testNothingAnswersAndThePageRendersAsToday(): void {
		$calls = [];
		$empty = $this->layout(catalogue: $this->catalogue(answer: ['items' => [], 'total' => 0], calls: $calls));
		self::assertNull(actual: $empty->forCase(target: self::TARGET, case: [], visible: []));

		$noLeaf = $this->layout(catalogue: $this->catalogue(answer: null, calls: $calls));
		self::assertNull(actual: $noLeaf->forCase(target: self::TARGET, case: [], visible: []));

		self::assertNull(actual: $this->layout(catalogue: null)->forCase(target: self::TARGET, case: [], visible: []));
	}//end testNothingAnswersAndThePageRendersAsToday()

	/**
	 * A leaf that throws leaves the page as it is today.
	 *
	 * @return void
	 */
	public function testAFailingLeafRendersAsToday(): void {
		$calls  = [];
		$result = $this->layout(catalogue: $this->catalogue(answer: ['items' => [['tabs' => []]]], calls: $calls, throws: true))
			->forCase(target: self::TARGET, case: [], visible: []);

		self::assertNull(actual: $result);
		self::assertCount(expectedCount: 1, haystack: $calls);
	}//end testAFailingLeafRendersAsToday()

	/**
	 * A leaf whose answer is no list renders the page as today.
	 *
	 * @return void
	 */
	public function testALeafAnswerThatIsNoListRendersAsToday(): void {
		$leaf = new class {
			/**
			 * The leaf's list call, answering text.
			 *
			 * @return string
			 */
			public function list(string $register, string $schema, string $objectId, array $filters=[]): string {
				return 'not a list';
			}
		};
		$catalogue = new class($leaf) {
			/**
			 * Constructor.
			 *
			 * @param object $leaf The leaf.
			 */
			public function __construct(private object $leaf) {
			}

			/**
			 * The leaf by id.
			 *
			 * @return object
			 */
			public function get(string $id): object {
				return $this->leaf;
			}
		};

		self::assertNull(actual: $this->layout(catalogue: $catalogue)->forCase(target: self::TARGET, case: [], visible: []));
	}//end testALeafAnswerThatIsNoListRendersAsToday()
}//end class
