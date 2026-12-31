<?php

/**
 * TrafficToken: the command that mints a portal's server token.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Command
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
 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-server-side-caller-must-hold-the-portals-token
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Command;

use OCA\Portaliq\Command\TrafficToken;
use OCA\Portaliq\Kernel\Contracts\TrafficServerTokenInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * The traffic token command.
 */
class TrafficTokenTest extends TestCase {
	/**
	 * A minted token is printed once, with how to send it, and the command succeeds.
	 *
	 * @return void
	 */
	public function testAMintedTokenIsPrintedWithHowToUseIt(): void {
		$tokens = $this->createMock(originalClassName: TrafficServerTokenInterface::class);
		$tokens->expects($this->once())->method('issue')->with(slug: 'noorderwaard')->willReturn('secret-token');

		$tester = new CommandTester(command: new TrafficToken(tokens: $tokens));
		$status = $tester->execute(input: ['portal' => ' noorderwaard ']);

		$this->assertSame(expected: 0, actual: $status);
		$display = $tester->getDisplay();
		$this->assertStringContainsString(needle: 'Token for noorderwaard', haystack: $display);
		$this->assertStringContainsString(needle: 'secret-token', haystack: $display);
		$this->assertStringContainsString(needle: '"portal": "noorderwaard"', haystack: $display);
	}//end testAMintedTokenIsPrintedWithHowToUseIt()

	/**
	 * An unknown portal, or a failed write, fails the command and prints no token.
	 *
	 * @return void
	 */
	public function testAnUnknownPortalFailsTheCommand(): void {
		$tokens = $this->createMock(originalClassName: TrafficServerTokenInterface::class);
		$tokens->method('issue')->willReturn(null);

		$tester = new CommandTester(command: new TrafficToken(tokens: $tokens));
		$status = $tester->execute(input: ['portal' => 'nowhere']);

		$this->assertSame(expected: 1, actual: $status);
		$this->assertStringContainsString(needle: 'No published portal with slug "nowhere"', haystack: $tester->getDisplay());
		$this->assertStringNotContainsString(needle: 'Token for', haystack: $tester->getDisplay());
	}//end testAnUnknownPortalFailsTheCommand()

	/**
	 * The command is named and takes the portal slug as a required argument.
	 *
	 * @return void
	 */
	public function testTheCommandIsNamedAndNeedsAPortal(): void {
		$command = new TrafficToken(tokens: $this->createMock(originalClassName: TrafficServerTokenInterface::class));

		$this->assertSame(expected: 'portaliq:traffic:token', actual: $command->getName());
		$this->assertTrue(condition: $command->getDefinition()->getArgument(name: 'portal')->isRequired());
	}//end testTheCommandIsNamedAndNeedsAPortal()
}//end class
