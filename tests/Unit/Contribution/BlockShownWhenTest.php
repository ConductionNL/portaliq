<?php

/**
 * BlockShownWhen: the rows a block needs before the site draws it, kept fail-closed.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\BlockShownWhen;
use PHPUnit\Framework\TestCase;

/**
 * The block gate.
 */
class BlockShownWhenTest extends TestCase {
	/**
	 * A gate on the environment's kind stays as declared.
	 *
	 * @return void
	 */
	public function testWellFormedGateStays(): void {
		$gate = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'where' => ['field' => 'kind', 'in' => ['platform', 'instance']]];
		$this->assertSame(expected: ['shownWhen' => $gate], actual: (new BlockShownWhen())->keys(block: ['shownWhen' => $gate]));
	}//end testWellFormedGateStays()

	/**
	 * Values that are empty, not text or repeated are dropped.
	 *
	 * @return void
	 */
	public function testValuesAreCleaned(): void {
		$where = ['field' => 'kind', 'in' => ['self-hosted', '', 3, 'self-hosted']];
		$keys  = (new BlockShownWhen())->keys(block: ['shownWhen' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'where' => $where]]);
		$this->assertSame(expected: ['self-hosted'], actual: $keys['shownWhen']['where']['in']);
	}//end testValuesAreCleaned()

	/**
	 * A gate missing its app, collection, field or values, or not a list, is left out.
	 *
	 * @return void
	 */
	public function testMalformedGateIsLeftOut(): void {
		$gate  = new BlockShownWhen();
		$where = ['field' => 'kind', 'in' => ['instance']];
		$this->assertSame(expected: [], actual: $gate->keys(block: []));
		$this->assertSame(expected: [], actual: $gate->keys(block: ['shownWhen' => 'kind']));
		$this->assertSame(expected: [], actual: $gate->keys(block: ['shownWhen' => ['collection' => 'clientEnvironments', 'where' => $where]]));
		$spaced = ['app' => 'stackiq', 'collection' => 'client environments', 'where' => $where];
		$this->assertSame(expected: [], actual: $gate->keys(block: ['shownWhen' => $spaced]));
		$noValues = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'where' => ['field' => 'kind', 'in' => []]];
		$this->assertSame(expected: [], actual: $gate->keys(block: ['shownWhen' => $noValues]));
		$noField = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'where' => ['in' => ['instance']]];
		$this->assertSame(expected: [], actual: $gate->keys(block: ['shownWhen' => $noField]));
	}//end testMalformedGateIsLeftOut()
}//end class
