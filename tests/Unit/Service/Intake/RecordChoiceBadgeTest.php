<?php

/**
 * Portaliq Record Choice Badge Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\RecordChoiceBadge;
use PHPUnit\Framework\TestCase;

/**
 * A record choice's badge and description follow the record's state: the state
 * is read from the badge field, a badge needs a label for that state, and a
 * state-specific description beats the general one.
 *
 * @covers \OCA\Portaliq\Service\Intake\RecordChoiceBadge
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class RecordChoiceBadgeTest extends TestCase {

	public function testTheStateIsTheScalarInTheBadgeField(): void {
		$badge = new RecordChoiceBadge();

		$this->assertSame('open', $badge->state(['status' => 'open'], ['badge' => 'status']));
		$this->assertSame('3', $badge->state(['status' => 3], ['badge' => ' status ']));
		$this->assertSame('', $badge->state(['status' => ['open']], ['badge' => 'status']));
		$this->assertSame('', $badge->state(['other' => 'x'], ['badge' => 'status']));
		$this->assertSame('', $badge->state(['status' => 'open'], []));
		$this->assertSame('', $badge->state(['status' => 'open'], ['badge' => '  ']));
	}//end testTheStateIsTheScalarInTheBadgeField()

	public function testAnOptionGetsABadgeOnlyWhenTheStateHasALabel(): void {
		$badge  = new RecordChoiceBadge();
		$option = ['value' => 'a', 'label' => 'A'];
		$source = ['badgeLabels' => ['open' => ' Open ', 'blank' => '  '], 'badgeTones' => ['open' => 'success']];

		$this->assertSame($option + ['badge' => 'Open', 'badgeTone' => 'success'], $badge->withBadge($option, $source, 'open'));
		$this->assertSame($option, $badge->withBadge($option, $source, 'blank'));
		$this->assertSame($option, $badge->withBadge($option, $source, 'unknown'));
		$this->assertSame($option, $badge->withBadge($option, [], ''));
	}//end testAnOptionGetsABadgeOnlyWhenTheStateHasALabel()

	public function testABadgeWithoutAToneKeepsNoTone(): void {
		$option = (new RecordChoiceBadge())->withBadge([], ['badgeLabels' => ['open' => 'Open'], 'badgeTones' => ['open' => ' ']], 'open');

		$this->assertSame(['badge' => 'Open'], $option);
	}//end testABadgeWithoutAToneKeepsNoTone()

	public function testAStateDescriptionBeatsTheGeneralOne(): void {
		$badge  = new RecordChoiceBadge();
		$source = ['description' => 'General {x}', 'descriptions' => ['' => 'Empty state {x}', 'open' => 'Open {x}', 'bad' => 5]];

		$this->assertSame('Open {x}', $badge->descriptionTemplate($source, 'open'));
		$this->assertSame('General {x}', $badge->descriptionTemplate($source, 'closed'));
		$this->assertSame('General {x}', $badge->descriptionTemplate($source, 'bad'));
		$this->assertSame('General {x}', $badge->descriptionTemplate($source, ''));
		$this->assertSame('', $badge->descriptionTemplate([], 'open'));
	}//end testAStateDescriptionBeatsTheGeneralOne()
}//end class
