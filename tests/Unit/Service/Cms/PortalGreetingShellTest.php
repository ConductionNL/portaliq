<?php

/**
 * Tests for the greeting fields of a portal's shell.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalGreetingShell;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
 */
class PortalGreetingShellTest extends TestCase {

	/**
	 * An empty portal gets the default greeting fields.
	 *
	 * @return void
	 */
	public function testAnEmptyPortalGetsTheDefaults(): void {
		$out = (new PortalGreetingShell())->project(portal: []);

		$this->assertSame(expected: '', actual: $out['greetingLine']);
		$this->assertSame(expected: [], actual: $out['greetingLines']);
		$this->assertSame(expected: 'today', actual: $out['greetingDateLine']);
		$this->assertTrue(condition: $out['greetingComma']);
		$this->assertTrue(condition: $out['greetingDateCapitalised']);
		$this->assertFalse(condition: $out['greetingSalutation']);
		$this->assertSame(expected: [], actual: $out['greetingLineStrong']);
	}

	/**
	 * A greeting line is trimmed and cut at 300 characters.
	 *
	 * @return void
	 */
	public function testALineIsTrimmedAndCutAt300(): void {
		$out = (new PortalGreetingShell())->project(portal: ['greetingLine' => '  '.str_repeat('x', 400)]);

		$this->assertSame(expected: 300, actual: mb_strlen($out['greetingLine']));
	}

	/**
	 * Only valid language tags with a non-empty line pass.
	 *
	 * @return void
	 */
	public function testOnlyValidLanguageTagsAndNonEmptyLinesPass(): void {
		$lines = (new PortalGreetingShell())->lines(lines: ['en' => ' Hi ', 'en-GB' => 'Hello', 'EN' => 'no', 'fr' => '', 'de' => ['x']]);

		$this->assertSame(expected: ['en' => 'Hi', 'en-GB' => 'Hello'], actual: $lines);
		$this->assertSame(expected: [], actual: (new PortalGreetingShell())->lines(lines: 'x'));
	}

	/**
	 * Bold names are unique, valid and at most ten.
	 *
	 * @return void
	 */
	public function testStrongNamesAreUniqueValidAndAtMostTen(): void {
		$names = ['a', 'a', '1bad', 'b-c', 'ok_2', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'];
		$out   = (new PortalGreetingShell())->project(portal: ['greetingLineStrong' => $names])['greetingLineStrong'];

		$this->assertSame(expected: ['a', 'ok_2', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j'], actual: $out);
	}

	/**
	 * The date line and the styling flags follow the portal.
	 *
	 * @return void
	 */
	public function testTheDateLineAndFlagsFollowThePortal(): void {
		$out = (new PortalGreetingShell())->project(portal: [
			'greetingDateLine' => 'lastLogin', 'greetingComma' => false, 'greetingDateCapitalised' => false, 'greetingSalutation' => true,
		]);

		$this->assertSame(expected: 'lastLogin', actual: $out['greetingDateLine']);
		$this->assertFalse(condition: $out['greetingComma']);
		$this->assertFalse(condition: $out['greetingDateCapitalised']);
		$this->assertTrue(condition: $out['greetingSalutation']);
	}
}
