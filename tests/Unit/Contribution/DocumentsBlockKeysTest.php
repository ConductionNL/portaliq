<?php

/**
 * Portaliq Documents Block Keys Test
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

use OCA\Portaliq\Contribution\DocumentsBlockKeys;
use PHPUnit\Framework\TestCase;

/**
 * The keys of a documents block that survive: the bundle button only when the
 * collection declares its bundle method, and the per-record keys only on an
 * each-record block, narrowed to the fields the collection projects.
 *
 * @covers \OCA\Portaliq\Contribution\DocumentsBlockKeys
 * @uses   \OCA\Portaliq\Contribution\CollectionProjection
 * @uses   \OCA\Portaliq\Contribution\BoardKeys
 * @uses   \OCA\Portaliq\Contribution\DocumentsBlockExtras
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md
 */
class DocumentsBlockKeysTest extends TestCase {

	private const COLLECTION = ['fields' => ['title', 'subtitle', 'status'], 'documents' => ['bundle' => 'downloadAll']];

	public function testABlockWithoutEachRecordKeepsNoPerRecordKeys(): void {
		$block = ['titleFields' => ['title'], 'together' => true, 'rowWhen' => ['field' => 'status', 'in' => ['paid']]];

		$out = (new DocumentsBlockKeys())->keys($block, self::COLLECTION);

		$this->assertArrayNotHasKey('eachRecord', $out);
		$this->assertArrayNotHasKey('titleFields', $out);
		$this->assertArrayNotHasKey('together', $out);
		$this->assertArrayNotHasKey('rowWhen', $out);
	}//end testABlockWithoutEachRecordKeepsNoPerRecordKeys()

	public function testEachRecordKeepsTheProjectedFieldsTogetherAndRowWhen(): void {
		$block = [
			'eachRecord' => true,
			'titleFields' => ['title', 'secret', 5],
			'subtitleFields' => ['hidden'],
			'together' => true,
			'rowWhen' => ['field' => 'status', 'in' => ['paid', 3, ['x'], null]],
		];

		$out = (new DocumentsBlockKeys())->keys($block, self::COLLECTION);

		$this->assertTrue($out['eachRecord']);
		$this->assertSame(['title'], $out['titleFields']);
		$this->assertArrayNotHasKey('subtitleFields', $out);
		$this->assertTrue($out['together']);
		$this->assertSame(['field' => 'status', 'in' => ['paid', 3]], $out['rowWhen']);
	}//end testEachRecordKeepsTheProjectedFieldsTogetherAndRowWhen()

	public function testTogetherNeedsToBeTrue(): void {
		$out = (new DocumentsBlockKeys())->keys(['eachRecord' => true, 'together' => 'yes'], self::COLLECTION);

		$this->assertTrue($out['eachRecord']);
		$this->assertArrayNotHasKey('together', $out);
	}//end testTogetherNeedsToBeTrue()

	public function testARowWhenNeedsAProjectedFieldAndAListWithAScalar(): void {
		$keys = new DocumentsBlockKeys();
		$each = ['eachRecord' => true];

		foreach ([
			'x',
			['field' => 'status'],
			['field' => 'status', 'in' => 'paid'],
			['field' => 'status', 'in' => []],
			['field' => 'status', 'in' => [['x'], null]],
			['field' => 'secret', 'in' => ['paid']],
			['field' => 5, 'in' => ['paid']],
		] as $rowWhen) {
			$this->assertArrayNotHasKey('rowWhen', $keys->keys($each + ['rowWhen' => $rowWhen], self::COLLECTION));
		}
	}//end testARowWhenNeedsAProjectedFieldAndAListWithAScalar()

	public function testTheBundleButtonNeedsADeclaredBundleMethod(): void {
		$block = ['bulkDownload' => 'Alle geldige certificaten downloaden'];
		$keys  = new DocumentsBlockKeys();

		$withBundle = $keys->keys($block, self::COLLECTION);
		$without    = $keys->keys($block, ['documents' => []]);
		$noBundle   = $keys->keys($block, ['documents' => ['bundle' => 5]]);

		$this->assertArrayNotHasKey('bulkDownload', $without);
		$this->assertArrayNotHasKey('bulkDownload', $noBundle);
		$this->assertSame(['label' => 'Alle geldige certificaten downloaden'], $withBundle['bulkDownload']);
	}//end testTheBundleButtonNeedsADeclaredBundleMethod()
}//end class
