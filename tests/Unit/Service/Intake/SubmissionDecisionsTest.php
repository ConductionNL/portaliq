<?php

/**
 * Unit test for SubmissionDecisions.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\SubmissionDecisions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A form that declares a decision cannot be worked out without a decision
 * service; one that declares none passes its answers through.
 */
#[CoversClass(SubmissionDecisions::class)]
class SubmissionDecisionsTest extends TestCase {

	/**
	 * Without a decision service, a declared decision makes the submission
	 * unworkable; without one declared, the answers pass as they are.
	 *
	 * @return void
	 */
	public function testADeclaredDecisionNeedsADecisionService(): void {
		$decisions = new SubmissionDecisions(calculator: null, decision: null);

		$this->assertNull($decisions->workedOut(
			render: ['fields' => [], 'steps' => [['id' => 'besluit', 'decision' => ['table' => 'x']]]],
			answers: ['a' => 1]
		));
		$this->assertSame(
			['answers' => ['a' => 1], 'computed' => [], 'decisions' => []],
			$decisions->workedOut(render: ['fields' => [], 'steps' => [['id' => 'gewoon']]], answers: ['a' => 1])
		);
	}//end testADeclaredDecisionNeedsADecisionService()
}//end class
