<?php

/**
 * PortalPageResolver: a contribution's pages, or the defaults it falls back to.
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

use OCA\Portaliq\Contribution\PortalBlockResolver;
use OCA\Portaliq\Contribution\PortalPageResolver;
use PHPUnit\Framework\TestCase;

/**
 * Pages that are not maps are dropped; with none left, every listable
 * collection gets a default page, with its create action only when one is
 * declared for the collection's own schema.
 */
final class PortalPageResolverTest extends TestCase {

	/**
	 * A page that is not a map is dropped, and the defaults are synthesised.
	 *
	 * @return void
	 */
	public function testNonMapPagesFallBackToDefaultPages(): void {
		$pages = (new PortalPageResolver(new PortalBlockResolver()))->normalisePages(
			['not a page', 42],
			[
				['id' => 'noSchema'],
				['id' => 'cases', 'schema' => 'case', 'label' => 'Cases'],
			],
			[
				['id' => 'schemaless', 'type' => 'create', 'schema' => ''],
				['id' => 'newCase', 'type' => 'create', 'schema' => 'case'],
			]
		);

		$this->assertSame(
			[
				[
					'id'     => 'noSchema',
					'blocks' => [
						['type' => 'collection', 'collection' => 'noSchema'],
						['type' => 'detail', 'collection' => 'noSchema'],
					],
				],
				[
					'id'     => 'cases',
					'blocks' => [
						['type' => 'action', 'action' => 'newCase'],
						['type' => 'collection', 'collection' => 'cases'],
						['type' => 'detail', 'collection' => 'cases'],
					],
					'label'  => 'Cases',
				],
			],
			$pages
		);
	}//end testNonMapPagesFallBackToDefaultPages()
}//end class
