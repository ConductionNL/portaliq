<?php

/**
 * ProviderMethodName: which declared provider method names portaliq may call.
 *
 * @category Tests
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ProviderMethodName;
use OCA\Portaliq\Contribution\TimelineProviderMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The provider method name rules.
 */
class ProviderMethodNameTest extends TestCase {
	/**
	 * Names and whether portaliq may call them.
	 *
	 * @return array<string, array{0: mixed, 1: bool}>
	 */
	public static function names(): array {
		return [
			'plain identifier'        => ['caseTimeline', true],
			'with digits'             => ['events2', true],
			'leading capital'         => ['CaseTimeline', false],
			'leading digit'           => ['2events', false],
			'contains a dash'         => ['case-timeline', false],
			'magic method'            => ['__call', false],
			'empty'                   => ['', false],
			'reserved getContribution' => ['getContribution', false],
			'reserved getAudience'    => ['getAudience', false],
			'reserved getAudiences'   => ['getAudiences', false],
			'reserved getPublicIndex' => ['getPublicIndex', false],
			'not a string'            => [['events'], false],
			'null'                    => [null, false],
		];
	}//end names()

	/**
	 * Only a well-formed, non-reserved string is accepted.
	 *
	 * @param mixed $name     The declared name.
	 * @param bool  $expected Whether it is accepted.
	 *
	 * @return void
	 */
	#[DataProvider('names')]
	public function testAcceptsOnlyAPlainNonReservedIdentifier(mixed $name, bool $expected): void {
		$this->assertSame(expected: $expected, actual: (new ProviderMethodName())->accepts(name: $name));
	}//end testAcceptsOnlyAPlainNonReservedIdentifier()

	/**
	 * The timeline helper answers exactly as the name check does.
	 *
	 * @param mixed $name     The declared name.
	 * @param bool  $expected Whether it is accepted.
	 *
	 * @return void
	 */
	#[DataProvider('names')]
	public function testTheTimelineHelperAgrees(mixed $name, bool $expected): void {
		$this->assertSame(expected: $expected, actual: (new TimelineProviderMethod())->accepts(name: $name));
	}//end testTheTimelineHelperAgrees()
}//end class
