<?php

/**
 * CaseListSource: a row's case type, and whether the collection lets it be reached through a parent.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CaseListSource;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Reads the case type of a row and its parent reach from the declared collection.
 */
#[CoversClass(CaseListSource::class)]
final class CaseListSourceTypeTest extends TestCase {

	/**
	 * The type comes from the collection's caseTypeField, else `caseType`.
	 *
	 * @return void
	 */
	public function testTheTypeComesFromTheDeclaredFieldOrCaseType(): void {
		$this->assertSame(expected: 'ct-1', actual: $this->source(collection: [])->typeOf(row: ['caseType' => 'ct-1']));
		$declared = $this->source(collection: ['caseTypeField' => 'zaaktype']);
		$this->assertSame(expected: 'ct-2', actual: $declared->typeOf(row: ['zaaktype' => 'ct-2', 'caseType' => 'x']));
		$this->assertSame(expected: '12', actual: $this->source(collection: [])->typeOf(row: ['caseType' => 12]));
	}//end testTheTypeComesFromTheDeclaredFieldOrCaseType()

	/**
	 * A reference object answers its id, else its uuid; anything else is no type.
	 *
	 * @return void
	 */
	public function testAReferenceAnswersItsIdOrUuid(): void {
		$source = $this->source(collection: []);

		$this->assertSame(expected: 'a', actual: $source->typeOf(row: ['caseType' => ['id' => 'a', 'uuid' => 'b']]));
		$this->assertSame(expected: 'b', actual: $source->typeOf(row: ['caseType' => ['uuid' => 'b']]));
		$this->assertSame(expected: '', actual: $source->typeOf(row: ['caseType' => ['id' => ['x']]]));
		$this->assertSame(expected: '', actual: $source->typeOf(row: []));
	}//end testAReferenceAnswersItsIdOrUuid()

	/**
	 * Only a type the collection lists is reachable through a parent; silence refuses.
	 *
	 * @return void
	 */
	public function testOnlyADeclaredTypeIsReachableThroughAParent(): void {
		$this->assertTrue(condition: $this->source(collection: ['parentReachableTypes' => ['ct-1']])->reachableThroughAParent(caseType: 'ct-1'));
		$this->assertFalse(condition: $this->source(collection: ['parentReachableTypes' => ['ct-1']])->reachableThroughAParent(caseType: 'ct-2'));
		$this->assertFalse(condition: $this->source(collection: ['parentReachableTypes' => []])->reachableThroughAParent(caseType: 'ct-1'));
		$this->assertFalse(condition: $this->source(collection: ['parentReachableTypes' => 'ct-1'])->reachableThroughAParent(caseType: 'ct-1'));
		$this->assertFalse(condition: $this->source(collection: [])->reachableThroughAParent(caseType: 'ct-1'));
	}//end testOnlyADeclaredTypeIsReachableThroughAParent()

	/**
	 * A source over a collection of app `dossiq`.
	 *
	 * @param array<string, mixed> $collection The declared collection.
	 *
	 * @return CaseListSource
	 */
	private function source(array $collection): CaseListSource {
		return new CaseListSource(contribution: ['app' => 'dossiq'], collection: $collection);
	}//end source()
}//end class
