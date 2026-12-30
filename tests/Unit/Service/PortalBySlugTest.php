<?php

/**
 * PortalBySlug: finding one published portal by its exact slug.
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

use OCA\Portaliq\Service\PortalBySlug;
use PHPUnit\Framework\TestCase;

/**
 * The slug lookup trait, used through a small class that carries `$portals`.
 */
class PortalBySlugTest extends TestCase {
	/**
	 * A lookup over the given published portals.
	 *
	 * @param array<int, array<string, mixed>> $published The published portals.
	 *
	 * @return object An object whose find() calls the trait's lookup.
	 */
	private function lookup(array $published): object {
		$portals = new class ($published) {
			/**
			 * @param array<int, array<string, mixed>> $published The published portals.
			 */
			public function __construct(private array $published)
			{
			}

			/**
			 * @return array<int, array<string, mixed>>
			 */
			public function allPublishedPortals(): array
			{
				return $this->published;
			}
		};

		return new class ($portals) {
			use PortalBySlug;

			/**
			 * @param object $portals The portal source.
			 */
			public function __construct(private object $portals)
			{
			}

			/**
			 * @param string $slug The portal slug.
			 *
			 * @return array<string, mixed>|null
			 */
			public function find(string $slug): ?array
			{
				return $this->portalBySlug(slug: $slug);
			}
		};
	}

	/**
	 * The portal with exactly this slug is returned whole.
	 *
	 * @return void
	 */
	public function testReturnsThePortalWithTheExactSlug(): void {
		$lookup = $this->lookup(published: [
			['slug' => 'mijn', 'name' => 'Mijn'],
			['slug' => 'zaken', 'name' => 'Zaken'],
		]);

		$this->assertSame(expected: ['slug' => 'zaken', 'name' => 'Zaken'], actual: $lookup->find(slug: 'zaken'));
	}

	/**
	 * A slug that only starts like a portal's slug does not match.
	 *
	 * @return void
	 */
	public function testAPartialSlugDoesNotMatch(): void {
		$lookup = $this->lookup(published: [['slug' => 'mijn-conduction']]);

		$this->assertNull(actual: $lookup->find(slug: 'mijn'));
	}

	/**
	 * Slug comparison is exact: a different case is another slug.
	 *
	 * @return void
	 */
	public function testTheCaseMustMatch(): void {
		$lookup = $this->lookup(published: [['slug' => 'mijn']]);

		$this->assertNull(actual: $lookup->find(slug: 'Mijn'));
	}

	/**
	 * With two portals sharing a slug the first one wins.
	 *
	 * @return void
	 */
	public function testTheFirstPortalWithTheSlugWins(): void {
		$lookup = $this->lookup(published: [
			['slug' => 'mijn', 'name' => 'First'],
			['slug' => 'mijn', 'name' => 'Second'],
		]);

		$this->assertSame(expected: 'First', actual: $lookup->find(slug: 'mijn')['name']);
	}

	/**
	 * A portal without a slug is skipped and no portals gives null.
	 *
	 * @return void
	 */
	public function testPortalsWithoutASlugAreSkippedAndNoneGivesNull(): void {
		$this->assertNull(actual: $this->lookup(published: [['name' => 'No slug']])->find(slug: 'mijn'));
		$this->assertNull(actual: $this->lookup(published: [])->find(slug: 'mijn'));
	}
}//end class
