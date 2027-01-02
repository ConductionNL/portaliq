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

	/**
	 * Restated blocks resolve against the contribution's own references, and
	 * an unresolvable block is dropped.
	 *
	 * @return void
	 */
	public function testRestatedBlocksResolveAgainstTheContribution(): void {
		$resolver = new PortalPageResolver(new PortalBlockResolver());
		$blocks   = $resolver->restatedBlocks(
			['id' => 'home'],
			[
				'blocks'      => [
					['type' => 'collection', 'collection' => 'cases'],
					['type' => 'collection', 'collection' => 'unknown'],
				],
				'collections' => [['id' => 'cases', 'schema' => 'case']],
				'actions'     => [],
				'pages'       => [],
			]
		);

		$this->assertSame([['type' => 'collection', 'collection' => 'cases']], $blocks);
	}//end testRestatedBlocksResolveAgainstTheContribution()

	/**
	 * Restating nothing that survives gives no blocks.
	 *
	 * @return void
	 */
	public function testRestatedBlocksAreEmptyWhenNoneSurvive(): void {
		$resolver = new PortalPageResolver(new PortalBlockResolver());

		$this->assertSame([], $resolver->restatedBlocks(['id' => 'home'], ['blocks' => 'x', 'collections' => [], 'actions' => [], 'pages' => []]));
	}//end testRestatedBlocksAreEmptyWhenNoneSurvive()
}//end class
