<?php

/**
 * Tests for the small run and context holders the portal services pass between steps.
 *
 * @category Test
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

use DateTimeImmutable;
use OCA\Portaliq\Contribution\BlockResolveRun;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Identity\WaitingClaimContext;
use OCA\Portaliq\Service\RollupRun;
use PHPUnit\Framework\TestCase;

/**
 * RollupRun, WaitingClaimContext and BlockResolveRun keep exactly what they are built with.
 */
class RunHoldersTest extends TestCase {

	/**
	 * A roll-up run keeps its slug, its member slugs and the clock it was given.
	 *
	 * @return void
	 */
	public function testARollupRunKeepsSlugMembersAndClock(): void {
		$now = new DateTimeImmutable('2026-12-29T10:00:00+00:00');
		$run = new RollupRun(slug: 'gemeente', members: ['a', 'b'], now: $now);

		$this->assertSame(expected: 'gemeente', actual: $run->slug);
		$this->assertSame(expected: ['a', 'b'], actual: $run->members);
		$this->assertSame(expected: $now, actual: $run->now);
	}

	/**
	 * A roll-up run with no members keeps the empty list, so a roll-up of nothing sums to nothing.
	 *
	 * @return void
	 */
	public function testARollupRunWithoutMembersKeepsTheEmptyList(): void {
		$run = new RollupRun(slug: 'empty', members: [], now: new DateTimeImmutable('2026-12-29'));

		$this->assertSame(expected: [], actual: $run->members);
	}

	/**
	 * A claim context keeps the caller's account, the waiting account, the session, the moment and the finder.
	 *
	 * @return void
	 */
	public function testAClaimContextKeepsTheFactsOfTheClaim(): void {
		$lookup  = $this->createMock(originalClassName: PortalAccountLookup::class);
		$moment  = new DateTimeImmutable('2026-12-29T11:30:00+00:00');
		$context = new WaitingClaimContext(
			account: ['id' => 'caller'],
			waiting: ['id' => 'waiting'],
			subject: ['sub' => 'sanne'],
			moment: $moment,
			lookup: $lookup,
		);

		$this->assertSame(expected: ['id' => 'caller'], actual: $context->account);
		$this->assertSame(expected: ['id' => 'waiting'], actual: $context->waiting);
		$this->assertSame(expected: ['sub' => 'sanne'], actual: $context->subject);
		$this->assertSame(expected: $moment, actual: $context->moment);
		$this->assertSame(expected: $lookup, actual: $context->lookup);
	}

	/**
	 * A block-resolve run keeps the valid ids, the sanitised collections and the page ids apart.
	 *
	 * @return void
	 */
	public function testABlockResolveRunKeepsItsListsApart(): void {
		$collections = [['id' => 'news', 'items' => []]];
		$run         = new BlockResolveRun(
			collectionIds: ['news'],
			actionIds: ['apply'],
			collections: $collections,
			pageIds: ['home', 'contact'],
		);

		$this->assertSame(expected: ['news'], actual: $run->collectionIds);
		$this->assertSame(expected: ['apply'], actual: $run->actionIds);
		$this->assertSame(expected: $collections, actual: $run->collections);
		$this->assertSame(expected: ['home', 'contact'], actual: $run->pageIds);
	}
}
