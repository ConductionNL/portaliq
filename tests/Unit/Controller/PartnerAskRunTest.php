<?php

/**
 * Tests for the state the partner ask controller keeps while it builds an ask.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PartnerAskRun;
use OCP\IUser;
use PHPUnit\Framework\TestCase;

/**
 * PartnerAskRun keeps the handler and the partner it is built with and starts with an empty ask.
 */
class PartnerAskRunTest extends TestCase {

	/**
	 * A run keeps the handler and the partner, and the ask starts empty.
	 *
	 * @return void
	 */
	public function testARunKeepsHandlerAndPartnerAndStartsWithAnEmptyAsk(): void {
		$user    = $this->createMock(originalClassName: IUser::class);
		$partner = ['kvk' => '12345678', 'email' => 'info@example.org', 'name' => 'Example BV'];
		$run     = new PartnerAskRun(user: $user, partner: $partner);

		$this->assertSame(expected: $user, actual: $run->user);
		$this->assertSame(expected: $partner, actual: $run->partner);
		$this->assertSame(expected: [], actual: $run->ask);
	}

	/**
	 * The ask is filled in after the run is built.
	 *
	 * @return void
	 */
	public function testTheAskIsFilledInLater(): void {
		$run      = new PartnerAskRun(user: $this->createMock(originalClassName: IUser::class), partner: ['subjectRef' => 'p1']);
		$run->ask = ['title' => 'Send the deed'];

		$this->assertSame(expected: ['title' => 'Send the deed'], actual: $run->ask);
	}
}
