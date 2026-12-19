<?php

/**
 * PortalFieldProjector::projectRow(): a declaration may keep the envelope's
 * `updated` and `created` moments, and nothing else of the envelope.
 *
 * @category Tests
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalFieldProjector;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * The envelope moments a collection may show (board conduction/PtTickets "Laatste update").
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
 */
class PortalFieldProjectorEnvelopeMomentsTest extends TestCase {
	/**
	 * A ticket as OpenRegister hands it, with its full envelope.
	 *
	 * @var array<string, mixed>
	 */
	private const TICKET_ROW = [
		'id'     => 't-1',
		'title'  => 'Koppeling met het zaaksysteem geeft 502',
		'notes'  => 'intern',
		'@self'  => [
			'id'           => 't-1',
			'uuid'         => 'u-1',
			'owner'        => 'jules',
			'organisation' => 'org-1',
			'register'     => 7,
			'created'      => '2026-12-18T08:00:00+00:00',
			'updated'      => '2026-12-19T09:40:00+00:00',
		],
	];

	/**
	 * Naming `@self.updated` keeps that one member beside the identifiers.
	 *
	 * @return void
	 */
	public function testANamedMomentIsKept(): void {
		$row = (new PortalFieldProjector(logger: new NullLogger()))
			->projectRow(row: self::TICKET_ROW, fields: ['title', '@self.updated']);

		$this->assertSame(
			expected: [
				'title' => 'Koppeling met het zaaksysteem geeft 502',
				'id'    => 't-1',
				'@self' => ['id' => 't-1', 'uuid' => 'u-1', 'updated' => '2026-12-19T09:40:00+00:00'],
			],
			actual: $row
		);
	}//end testANamedMomentIsKept()

	/**
	 * Any other envelope member named the same way stays out.
	 *
	 * @return void
	 */
	public function testAnotherEnvelopeMemberStaysOut(): void {
		$row = (new PortalFieldProjector(logger: new NullLogger()))
			->projectRow(row: self::TICKET_ROW, fields: ['title', '@self.owner', '@self.organisation']);

		$this->assertSame(expected: ['id' => 't-1', 'uuid' => 'u-1'], actual: $row['@self']);
	}//end testAnotherEnvelopeMemberStaysOut()

	/**
	 * Without a named moment the envelope reduces to its identifiers, as before.
	 *
	 * @return void
	 */
	public function testWithoutANamedMomentOnlyIdentifiersStay(): void {
		$row = (new PortalFieldProjector(logger: new NullLogger()))
			->projectRow(row: self::TICKET_ROW, fields: ['title']);

		$this->assertSame(expected: ['id' => 't-1', 'uuid' => 'u-1'], actual: $row['@self']);
	}//end testWithoutANamedMomentOnlyIdentifiersStay()

	/**
	 * Both moments may be named; a row without an envelope gains none.
	 *
	 * @return void
	 */
	public function testBothMomentsAndARowWithoutEnvelope(): void {
		$projector = new PortalFieldProjector(logger: new NullLogger());
		$row       = $projector->projectRow(row: self::TICKET_ROW, fields: ['@self.created', '@self.updated']);

		$this->assertSame(expected: '2026-12-18T08:00:00+00:00', actual: $row['@self']['created']);
		$this->assertSame(expected: '2026-12-19T09:40:00+00:00', actual: $row['@self']['updated']);
		$this->assertSame(
			expected: ['title' => 'y', 'id' => 'x'],
			actual: $projector->projectRow(row: ['id' => 'x', 'title' => 'y'], fields: ['title', '@self.updated'])
		);
	}//end testBothMomentsAndARowWithoutEnvelope()
}//end class
