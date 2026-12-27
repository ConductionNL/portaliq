<?php

/**
 * Unit tests for AppointmentsProviderMethod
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
 *
 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-appointments-of-one-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\AppointmentsProviderMethod;
use PHPUnit\Framework\TestCase;

/**
 * The appointments declaration and the rows a provider answers.
 *
 * @covers \OCA\Portaliq\Contribution\AppointmentsProviderMethod
 * @uses   \OCA\Portaliq\Contribution\TimelineProviderMethod
 * @uses   \OCA\Portaliq\Contribution\LabelledProviderKey
 *
 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-declare-the-appointments-of-one-record
 */
class AppointmentsProviderMethodTest extends TestCase {

	/**
	 * A collection without the key is untouched; an unsound one loses it.
	 *
	 * @return void
	 */
	public function testAnUnsoundDeclarationIsDropped(): void {
		$method = new AppointmentsProviderMethod();
		$this->assertSame(['slug' => 'cases'], $method->normalise(['slug' => 'cases']));
		$this->assertSame(['slug' => 'cases'], $method->normalise(['slug' => 'cases', 'appointments' => 'nope']));
		$this->assertSame(['slug' => 'cases'], $method->normalise(['slug' => 'cases', 'appointments' => ['provider' => 'Bad name!']]));
		$this->assertSame(['slug' => 'cases'], $method->normalise(['slug' => 'cases', 'appointments' => []]));
	}//end testAnUnsoundDeclarationIsDropped()

	/**
	 * A sound declaration keeps label and provider only; a non-string label is ''.
	 *
	 * @return void
	 */
	public function testASoundDeclarationIsKept(): void {
		$method = new AppointmentsProviderMethod();
		$this->assertSame(
			['slug' => 'cases', 'appointments' => ['label' => 'Afspraken', 'provider' => 'appointmentsFor']],
			$method->normalise(['slug' => 'cases', 'appointments' => ['provider' => 'appointmentsFor', 'label' => 'Afspraken', 'extra' => 1]])
		);
		$this->assertSame(
			['appointments' => ['label' => '', 'provider' => 'appointmentsFor']],
			$method->normalise(['appointments' => ['provider' => 'appointmentsFor', 'label' => ['x']]])
		);
		$this->assertSame(
			['appointments' => ['label' => '', 'provider' => 'appointmentsFor']],
			$method->normalise(['appointments' => ['provider' => 'appointmentsFor']])
		);
	}//end testASoundDeclarationIsKept()

	/**
	 * Rows without title or start are dropped, lines are squeezed and cut, at most 10.
	 *
	 * @return void
	 */
	public function testAppointmentsAreHeldToTheirShape(): void {
		$method = new AppointmentsProviderMethod();
		$rows   = $method->appointments([
			'not an array',
			['title' => 'No start'],
			['start' => '2026-12-01T10:00'],
			['title' => 7, 'start' => '2026-12-01T10:00'],
			['title' => "  Intake \n  gesprek ", 'start' => ' 2026-12-01T10:00 ', 'location' => str_repeat('a', 200), 'end' => 5],
		]);
		$this->assertSame([[
			'title'    => 'Intake gesprek',
			'location' => str_repeat('a', 160),
			'start'    => '2026-12-01T10:00',
			'end'      => '',
		]], $rows);

		$many = array_fill(0, 12, ['title' => 'T', 'start' => 'S', 'end' => 'E', 'location' => 'L']);
		$this->assertCount(10, $method->appointments($many));
		$this->assertSame(['title' => 'T', 'location' => 'L', 'start' => 'S', 'end' => 'E'], $method->appointments($many)[9]);
		$this->assertSame(120, mb_strlen($method->appointments([['title' => str_repeat('é', 130), 'start' => 'S']])[0]['title']));
	}//end testAppointmentsAreHeldToTheirShape()
}//end class
