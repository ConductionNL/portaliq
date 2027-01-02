<?php

/**
 * Tests for PortalHiddenFields (client-environment-status: a portal that
 * names no hosting party never sends it).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\PortalHiddenFields;
use PHPUnit\Framework\TestCase;

class PortalHiddenFieldsTest extends TestCase {

	private const PORTAL = ['hiddenFields' => ['stackiq:clientEnvironments' => ['hostingParty', 'hostingParty', 'bad name', 7]]];

	private const COLLECTION = [
		'id'      => 'clientEnvironments',
		'fields'  => ['host', 'hostingParty', 'nextcloudVersion'],
		'columns' => [['field' => 'host'], ['key' => 'hostingParty'], 'nextcloudVersion'],
		'detail'  => ['host', 'hostingParty'],
	];

	public function testAMalformedDeclarationHidesNothing(): void {
		$this->assertSame(expected: [], actual: PortalHiddenFields::fromPortal(portal: null)->fieldsFor(app: 'stackiq', collection: 'clientEnvironments'));
		$this->assertSame(expected: [], actual: PortalHiddenFields::fromPortal(portal: ['hiddenFields' => 'hostingParty'])->fieldsFor(app: 'stackiq', collection: 'clientEnvironments'));
		$this->assertSame(expected: [], actual: PortalHiddenFields::fromPortal(portal: ['hiddenFields' => ['clientEnvironments' => ['hostingParty']]])->fieldsFor(app: 'stackiq', collection: 'clientEnvironments'));
		$this->assertSame(expected: ['hostingParty'], actual: PortalHiddenFields::fromPortal(portal: self::PORTAL)->fieldsFor(app: 'stackiq', collection: 'clientEnvironments'));
	}//end testAMalformedDeclarationHidesNothing()

	public function testOnlyValidCollectionsAndDistinctValidFieldNamesAreKept(): void {
		$portal = ['hiddenFields' => [
			'stackiq:clientEnvironments' => ['hostingParty', 'hostingParty', 'bad name!', 7, 'owner'],
			'not a collection' => ['owner'],
			'stackiq:notAList' => 'owner',
			'stackiq:allInvalid' => ['bad name!', 7],
			3 => ['owner'],
		]];

		$hidden = PortalHiddenFields::fromPortal(portal: $portal);

		$this->assertSame(expected: ['hostingParty', 'owner'], actual: $hidden->fieldsFor(app: 'stackiq', collection: 'clientEnvironments'));
		$this->assertSame(expected: [], actual: $hidden->fieldsFor(app: 'stackiq', collection: 'notAList'));
		$this->assertSame(expected: [], actual: $hidden->fieldsFor(app: 'stackiq', collection: 'allInvalid'));
	}//end testOnlyValidCollectionsAndDistinctValidFieldNamesAreKept()

	public function testTheFieldLeavesTheRowsOfThatCollectionOnly(): void {
		$hidden = PortalHiddenFields::fromPortal(portal: self::PORTAL);
		$rows   = [['host' => 'noorderwaard.commonground.nu', 'hostingParty' => 'Conduction'], 'x'];

		$this->assertSame(expected: [['host' => 'noorderwaard.commonground.nu'], 'x'], actual: $hidden->rows(app: 'stackiq', collection: self::COLLECTION, rows: $rows));
		$this->assertSame(expected: $rows, actual: $hidden->rows(app: 'pipelinq', collection: self::COLLECTION, rows: $rows));
	}//end testTheFieldLeavesTheRowsOfThatCollectionOnly()

	public function testTheFieldLeavesTheCollectionsLists(): void {
		$aggregate = PortalHiddenFields::fromPortal(portal: self::PORTAL)->aggregate(aggregate: [
			'contributions' => [
				['app' => 'stackiq', 'collections' => [self::COLLECTION]],
				['app' => 'pipelinq', 'collections' => [self::COLLECTION]],
			],
		]);

		$this->assertSame(
			expected: ['id' => 'clientEnvironments', 'fields' => ['host', 'nextcloudVersion'], 'columns' => [['field' => 'host'], 'nextcloudVersion'], 'detail' => ['host']],
			actual: $aggregate['contributions'][0]['collections'][0]
		);
		$this->assertSame(expected: self::COLLECTION, actual: $aggregate['contributions'][1]['collections'][0]);
	}//end testTheFieldLeavesTheCollectionsLists()
}//end class
