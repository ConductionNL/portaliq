<?php

/**
 * Tests for ClientContactChoice.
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

use OCA\Portaliq\Service\Identity\ClientContactChoice;
use PHPUnit\Framework\TestCase;

/**
 * The contact a person at several clients links through.
 *
 * @covers \OCA\Portaliq\Service\Identity\ClientContactChoice
 */
class ClientContactChoiceTest extends TestCase {

	private const MATCHES = [
		['id' => 'c1', 'client' => 'zeta'],
		['id' => 'c2'],
		['id' => 'c3', 'client' => ['id' => 'alpha']],
		['id' => 'c4', 'client' => 'zeta'],
	];

	public function testLinkedKeepsOneContactPerClientOrderedByClientId(): void {
		$linked = (new ClientContactChoice(clientField: 'client'))->linked(matches: self::MATCHES);

		$this->assertSame(expected: ['alpha', 'zeta'], actual: array_keys($linked));
		$this->assertSame(expected: 'c1', actual: $linked['zeta']['id']);
	}//end testLinkedKeepsOneContactPerClientOrderedByClientId()

	public function testPickTakesTheChosenClientElseTheFirst(): void {
		$choice = new ClientContactChoice(clientField: 'client');

		$this->assertSame(expected: 'c1', actual: $choice->pick(matches: self::MATCHES, preferred: ['zeta'])['id']);
		$this->assertSame(expected: 'c3', actual: $choice->pick(matches: self::MATCHES, preferred: [''])['id']);
		$this->assertSame(expected: 'c3', actual: $choice->pick(matches: self::MATCHES, preferred: ['nobody'])['id']);
		$this->assertSame(expected: 'c1', actual: $choice->pick(matches: self::MATCHES, preferred: ['nobody', 'zeta'])['id']);
	}//end testPickTakesTheChosenClientElseTheFirst()

	public function testPickWithoutAClientFallsBackToTheFirstMatchAndNullWithoutMatches(): void {
		$choice = new ClientContactChoice(clientField: 'client');

		$this->assertSame(expected: 'c2', actual: $choice->pick(matches: [['id' => 'c2']], preferred: [])['id']);
		$this->assertNull(actual: $choice->pick(matches: [], preferred: ['zeta']));
	}//end testPickWithoutAClientFallsBackToTheFirstMatchAndNullWithoutMatches()

	public function testClientOfReadsAPlainIdOrAnObjectWithOne(): void {
		$choice = new ClientContactChoice(clientField: 'client');

		$this->assertSame(expected: 'a', actual: $choice->clientOf(contact: ['client' => ' a ']));
		$this->assertSame(expected: 'b', actual: $choice->clientOf(contact: ['client' => ['uuid' => 'b']]));
		$this->assertSame(expected: '', actual: $choice->clientOf(contact: ['client' => 7]));
		$this->assertSame(expected: '', actual: $choice->clientOf(contact: []));
	}//end testClientOfReadsAPlainIdOrAnObjectWithOne()
}//end class
