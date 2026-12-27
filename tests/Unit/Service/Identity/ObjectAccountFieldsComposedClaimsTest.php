<?php

/**
 * An account's claims can be composed from several fields and from a list (board kvk/PtOverview).
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/object-account-composed-claims/specs/portal-identity-space/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\ObjectAccountFields;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Identity\ObjectAccountFields
 * @uses \OCA\Portaliq\Service\Identity\ObjectPathText
 */
class ObjectAccountFieldsComposedClaimsTest extends TestCase {

	/**
	 * Groenwerk Van Dijk & Zn. VOF, as dossiq's kvkCompany holds it.
	 */
	private const VOF = [
		'id' => 'org-1',
		'tradeName' => 'Groenwerk Van Dijk & Zn. VOF',
		'kvkNumber' => '90587214',
		'legalForm' => 'Vennootschap onder firma',
		'address' => ['streetName' => 'Polderweg', 'houseNumber' => '5', 'postcode' => '8021 PD', 'place' => 'Zwolle'],
		'activityCodes' => [['code' => '81301', 'description' => 'Hoveniers', 'main' => true]],
		'officers' => [
			['name' => 'Gerrit van Dijk', 'role' => 'Vennoot'],
			['name' => 'Mila van Dijk', 'role' => 'Vennoot'],
			['name' => 'Jan Smit', 'role' => 'Gevolmachtigde'],
		],
	];

	/**
	 * The ask dossiq's organisation page sends.
	 */
	private const FIELDS = [
		'kvkNumber' => 'kvkNumber',
		'legalForm' => 'legalForm',
		'address' => '{address.streetName} {address.houseNumber}, {address.postcode} {address.place}',
		'activity' => '{activityCodes.0.code} {activityCodes.0.description}',
		'partners' => ['path' => 'officers.*.name', 'where' => ['role' => 'Vennoot']],
	];

	/**
	 * The card's rows read as the board writes them.
	 *
	 * @return void
	 */
	public function testTheBoardsRowsAreComposed(): void {
		$claims = (new ObjectAccountFields())->claims(ask: ['claimFields' => self::FIELDS], object: self::VOF, name: 'Groenwerk');

		self::assertSame(expected: '90587214', actual: $claims['kvkNumber']);
		self::assertSame(expected: 'Vennootschap onder firma', actual: $claims['legalForm']);
		self::assertSame(expected: 'Polderweg 5, 8021 PD Zwolle', actual: $claims['address']);
		self::assertSame(expected: '81301 Hoveniers', actual: $claims['activity']);
		self::assertSame(expected: 'Gerrit van Dijk, Mila van Dijk', actual: $claims['partners']);
	}//end testTheBoardsRowsAreComposed()

	/**
	 * What the object does not hold leaves no claim and no stray separator.
	 *
	 * @return void
	 */
	public function testWhatIsMissingLeavesNoClaim(): void {
		$sole = ['legalForm' => 'Eenmanszaak', 'address' => ['place' => 'Amersfoort'], 'officers' => [['name' => 'Fenna Roelofs', 'role' => 'Eigenaar']]];
		$claims = (new ObjectAccountFields())->claims(ask: ['claimFields' => self::FIELDS], object: $sole, name: 'Bakkerij');

		self::assertSame(expected: 'Amersfoort', actual: $claims['address']);
		self::assertArrayNotHasKey(key: 'activity', array: $claims);
		self::assertArrayNotHasKey(key: 'partners', array: $claims, message: 'an owner is no partner');
		self::assertArrayNotHasKey(key: 'kvkNumber', array: $claims);
	}//end testWhatIsMissingLeavesNoClaim()

	/**
	 * A bare list path joins every item.
	 *
	 * @return void
	 */
	public function testABareListPathJoinsEveryItem(): void {
		$claims = (new ObjectAccountFields())->claims(ask: ['claimFields' => ['people' => 'officers.*.name']], object: self::VOF, name: 'x');

		self::assertSame(expected: 'Gerrit van Dijk, Mila van Dijk, Jan Smit', actual: $claims['people']);
	}//end testABareListPathJoinsEveryItem()
}//end class
