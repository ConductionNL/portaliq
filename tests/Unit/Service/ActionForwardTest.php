<?php

/**
 * Tests for the state an action forward carries.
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

use OCA\Portaliq\Service\ActionForward;
use PHPUnit\Framework\TestCase;

/**
 * ActionForward: the action and subject it is built with, and its working
 * state starting empty.
 */
class ActionForwardTest extends TestCase {

	/**
	 * It keeps the action and subject, and starts with nothing whitelisted, no scope value and no files.
	 *
	 * @return void
	 */
	public function testItKeepsItsInputsAndStartsEmpty(): void {
		$forward = new ActionForward(action: ['id' => 'createRequest'], subject: ['sub' => 'sanne']);

		$this->assertSame(expected: ['id' => 'createRequest'], actual: $forward->action);
		$this->assertSame(expected: ['sub' => 'sanne'], actual: $forward->subject);
		$this->assertNull($forward->whitelisted);
		$this->assertSame(expected: '', actual: $forward->scopeValue);
		$this->assertSame(expected: [], actual: $forward->files);

		$forward->whitelisted = ['title' => 'x'];
		$forward->scopeValue  = 'org-1';
		$forward->files       = [['name' => 'a.pdf']];
		$this->assertSame(expected: ['title' => 'x'], actual: $forward->whitelisted);
		$this->assertSame(expected: 'org-1', actual: $forward->scopeValue);
		$this->assertSame(expected: [['name' => 'a.pdf']], actual: $forward->files);
	}//end testItKeepsItsInputsAndStartsEmpty()
}//end class
