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

	public function testAnEmptyPortalGetsTheDefaults(): void {
		$out = (new PortalGreetingShell())->project(portal: []);

		$this->assertSame('', $out['greetingLine']);
		$this->assertSame([], $out['greetingLines']);
		$this->assertSame('today', $out['greetingDateLine']);
		$this->assertTrue($out['greetingComma']);
		$this->assertTrue($out['greetingDateCapitalised']);
		$this->assertFalse($out['greetingSalutation']);
		$this->assertSame([], $out['greetingLineStrong']);
	}

	public function testALineIsTrimmedAndCutAt300(): void {
		$out = (new PortalGreetingShell())->project(portal: ['greetingLine' => '  '.str_repeat('x', 400)]);

		$this->assertSame(300, mb_strlen($out['greetingLine']));
	}

	public function testOnlyValidLanguageTagsAndNonEmptyLinesPass(): void {
		$lines = (new PortalGreetingShell())->lines(lines: ['en' => ' Hi ', 'en-GB' => 'Hello', 'EN' => 'no', 'fr' => '', 'de' => ['x']]);

		$this->assertSame(['en' => 'Hi', 'en-GB' => 'Hello'], $lines);
		$this->assertSame([], (new PortalGreetingShell())->lines(lines: 'x'));
	}

	public function testStrongNamesAreUniqueValidAndAtMostTen(): void {
		$names = ['a', 'a', '1bad', 'b-c', 'ok_2', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j', 'k'];
		$out   = (new PortalGreetingShell())->project(portal: ['greetingLineStrong' => $names])['greetingLineStrong'];

		$this->assertSame(['a', 'ok_2', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j'], $out);
	}

	public function testTheDateLineAndFlagsFollowThePortal(): void {
		$out = (new PortalGreetingShell())->project(portal: [
			'greetingDateLine' => 'lastLogin', 'greetingComma' => false, 'greetingDateCapitalised' => false, 'greetingSalutation' => true,
		]);

		$this->assertSame('lastLogin', $out['greetingDateLine']);
		$this->assertFalse($out['greetingComma']);
		$this->assertFalse($out['greetingDateCapitalised']);
		$this->assertTrue($out['greetingSalutation']);
	}
}
