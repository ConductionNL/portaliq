<?php

/**
 * ColumnLinkNormaliser: a link column keeps a safe address and its word.
 *
 * @category Tests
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

use OCA\Portaliq\Contribution\ColumnLinkNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * A link column's `href` and `text`.
 *
 * @spec openspec/changes/line-column-link/specs/portal-contribution-contract/spec.md
 */
class ColumnLinkNormaliserTest extends TestCase {
	/**
	 * An https address and a path on the portal's host are kept with their word.
	 *
	 * @return void
	 */
	public function testALinkColumnKeepsItsAddressAndWord(): void {
		$normaliser = new ColumnLinkNormaliser();
		$entry      = ['field' => 'appId', 'render' => 'link'];

		$https = $normaliser->apply(
			entry: $entry,
			source: ['href' => 'https://apps.nextcloud.com/apps/{value}', 'text' => 'Details']
		);
		$this->assertSame(
			expected: ['field' => 'appId', 'render' => 'link', 'href' => 'https://apps.nextcloud.com/apps/{value}', 'text' => 'Details'],
			actual: $https
		);

		$path = $normaliser->apply(entry: $entry, source: ['href' => '/mijn/apps/{value}', 'text' => 'Details']);
		$this->assertSame(expected: '/mijn/apps/{value}', actual: $path['href']);
	}//end testALinkColumnKeepsItsAddressAndWord()

	/**
	 * Another scheme, a protocol-relative address, an address without
	 * `{value}`, or a missing word turn the column back to text.
	 *
	 * @return void
	 */
	public function testAnUnsafeOrIncompleteLinkReadsAsText(): void {
		$normaliser = new ColumnLinkNormaliser();
		$entry      = ['field' => 'appId', 'render' => 'link'];
		$sources    = [
			['href' => 'javascript:alert({value})', 'text' => 'Details'],
			['href' => 'http://apps.nextcloud.com/apps/{value}', 'text' => 'Details'],
			['href' => '//evil.example/{value}', 'text' => 'Details'],
			['href' => 'https://apps.nextcloud.com/apps/', 'text' => 'Details'],
			['href' => 'https://apps.nextcloud.com/apps/{value}', 'text' => ' '],
			['href' => 'https://apps.nextcloud.com/apps/{value}'],
			['href' => 'https://apps.nextcloud.com/' . str_repeat('x', 500) . '{value}', 'text' => 'Details'],
		];
		foreach ($sources as $source) {
			$this->assertSame(
				expected: ['field' => 'appId', 'render' => 'text'],
				actual: $normaliser->apply(entry: $entry, source: $source)
			);
		}
	}//end testAnUnsafeOrIncompleteLinkReadsAsText()

	/**
	 * A column of another render keeps no address, even when it declares one.
	 *
	 * @return void
	 */
	public function testAnotherRenderKeepsNoAddress(): void {
		$entry = ['field' => 'name', 'render' => 'text'];
		$this->assertSame(
			expected: $entry,
			actual: (new ColumnLinkNormaliser())->apply(
				entry: $entry,
				source: ['href' => 'https://apps.nextcloud.com/apps/{value}', 'text' => 'Details']
			)
		);
	}//end testAnotherRenderKeepsNoAddress()

	/**
	 * A total asking for a link reads as text; another total and no total
	 * are kept as they are.
	 *
	 * @return void
	 */
	public function testATotalNeverLinks(): void {
		$normaliser = new ColumnLinkNormaliser();
		$this->assertSame(
			expected: ['field' => 'total', 'render' => 'text'],
			actual: $normaliser->forTotal(entry: ['field' => 'total', 'render' => 'link'])
		);
		$this->assertSame(
			expected: ['field' => 'total', 'render' => 'currency'],
			actual: $normaliser->forTotal(entry: ['field' => 'total', 'render' => 'currency'])
		);
		$this->assertNull(actual: $normaliser->forTotal(entry: null));
	}//end testATotalNeverLinks()
}//end class
