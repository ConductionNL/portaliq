<?php

/**
 * MandatedRead: whom a mandate is held for and which entities it reaches.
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
use OCA\Portaliq\Service\MandatedRead;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Reads the party and the entities of a mandate.
 */
#[CoversClass(MandatedRead::class)]
#[UsesClass(CaseListSource::class)]
final class MandatedReadTest extends TestCase {

	/**
	 * The party is the entity the mandate names, else its tenant.
	 *
	 * @return void
	 */
	public function testThePartyIsTheNamedEntityElseTheTenant(): void {
		$read = $this->read(mandate: []);

		$read->described = ['onBehalfOf' => 'kvk-2', 'organisation' => 'kvk-1'];
		$this->assertSame(expected: 'kvk-2', actual: $read->heldFor());

		$read->described = ['onBehalfOf' => '', 'organisation' => 'kvk-1'];
		$this->assertSame(expected: 'kvk-1', actual: $read->heldFor());
	}//end testThePartyIsTheNamedEntityElseTheTenant()

	/**
	 * A mandate reaches the entities resolved for it, else only its party.
	 *
	 * @return void
	 */
	public function testAMandateReachesItsResolvedEntitiesElseItsParty(): void {
		$tree = $this->read(mandate: ['_entities' => ['a' => 'kvk-1', 'b' => 'kvk-3']]);
		$tree->party = 'kvk-1';
		$this->assertSame(expected: ['kvk-1', 'kvk-3'], actual: $tree->reachedEntities());

		$flat = $this->read(mandate: ['_entities' => []]);
		$flat->party = 'kvk-1';
		$this->assertSame(expected: ['kvk-1'], actual: $flat->reachedEntities());
	}//end testAMandateReachesItsResolvedEntitiesElseItsParty()

	/**
	 * A read of a mandate on an empty collection.
	 *
	 * @param array<string, mixed> $mandate The mandate.
	 *
	 * @return MandatedRead
	 */
	private function read(array $mandate): MandatedRead {
		return new MandatedRead(source: new CaseListSource(contribution: [], collection: []), mandate: $mandate);
	}//end read()
}//end class
