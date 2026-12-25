<?php

/**
 * Unit tests for ObjectAccountFields' guards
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

use OCA\Portaliq\Service\Identity\ObjectAccountFields;
use PHPUnit\Framework\TestCase;

/**
 * Malformed claim mappings and odd values give no claim instead of noise.
 *
 * @covers \OCA\Portaliq\Service\Identity\ObjectAccountFields
 * @uses \OCA\Portaliq\Service\Identity\ObjectPathText
 */
class ObjectAccountFieldsEdgesTest extends TestCase {

	/**
	 * A named field wins; nothing usable is ''.
	 *
	 * @return void
	 */
	public function testObjectName(): void {
		$fields = new ObjectAccountFields();
		$this->assertSame('Acme', $fields->objectName(['org' => ['label' => ' Acme '], 'name' => 'Other'], 'org.label'));
		$this->assertSame('', $fields->objectName(['name' => '  ', 'title' => 5]));
		$this->assertSame(200, mb_strlen($fields->objectName(['naam' => str_repeat('x', 300)])));
	}//end testObjectName()

	/**
	 * Base claims: non-string register is '', the object id falls back to the ask.
	 *
	 * @return void
	 */
	public function testBaseClaims(): void {
		$fields = new ObjectAccountFields();
		$base   = ['organisationName' => 'N', 'objectRegister' => '', 'objectSchema' => 'org', 'objectId' => 'ask-id'];
		$this->assertSame($base, $fields->claims(['register' => 7, 'schema' => ' org ', 'objectId' => 'ask-id', 'claimFields' => 'junk'], [], 'N'));
		$this->assertSame('u1', $fields->claims([], ['uuid' => 'u1'], 'N')['objectId']);
	}//end testBaseClaims()

	/**
	 * Malformed mappings are skipped; the odd where/join fall back to defaults.
	 *
	 * @return void
	 */
	public function testMalformedMappingsGiveNoClaim(): void {
		$object = [
			'kvk'    => '123',
			'nested' => ['a' => ['b' => 'deep']],
			'people' => [['role' => 'owner', 'name' => 'Ann'], ['role' => 'staff', 'name' => 'Bob'], 'plain', ['role' => 'owner']],
			'tags'   => ['x', ' y ', ['no'], ''],
		];
		$claims = (new ObjectAccountFields())->claims(['claimFields' => [
			0            => 'kvk',
			''           => 'kvk',
			'noPath'     => ['where' => []],
			'emptyPath'  => ['path' => ''],
			'oddWhere'   => ['path' => 'people.*.name', 'where' => 'owner', 'join' => 5],
			'owners'     => ['path' => 'people.*.name', 'where' => ['role' => 'owner', 3 => 'x']],
			'ownerNames' => ['path' => 'people.*.name', 'where' => ['role' => 'owner'], 'join' => ' / '],
			'blank'      => '  ',
			'number'     => 42,
			'missing'    => 'nested.a.c',
			'notList'    => 'kvk.*',
			'deep'       => 'nested.a.b',
			'tags'       => 'tags.*',
			'tagNames'   => 'tags.*.name',
			'template'   => '{missing}, {other}',
			'filled'     => '{kvk} ,  , {missing}',
		]], $object, 'N');

		$this->assertSame('Ann, Bob', $claims['oddWhere']);
		$this->assertSame('Ann', $claims['ownerNames']);
		$this->assertSame('deep', $claims['deep']);
		$this->assertSame('x, y', $claims['tags']);
		$this->assertSame('123', $claims['filled']);
		foreach (['noPath', 'emptyPath', 'owners', 'blank', 'number', 'missing', 'notList', 'tagNames', 'template', ''] as $absent) {
			$this->assertArrayNotHasKey($absent, $claims, $absent);
		}

		$this->assertArrayNotHasKey(0, $claims);
	}//end testMalformedMappingsGiveNoClaim()
}//end class
