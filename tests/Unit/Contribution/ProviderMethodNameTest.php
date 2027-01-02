<?php

/**
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://portaliq.app
 */

declare(strict_types=1);

// phpcs:disable PEAR.Commenting.FunctionComment.Missing -- arrange/act/assert PHPUnit conventions.
// phpcs:disable CustomSniffs.Functions.NamedParameters.RequireNamedParameters -- PHPUnit assertion helpers use positional args.

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ProviderMethodName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A declared provider method name is a plain lower-camel identifier and never a method of the provider contract.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
#[CoversClass(ProviderMethodName::class)]
class ProviderMethodNameTest extends TestCase {

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function acceptedNames(): array {
		return ['timeline' => ['caseTimeline'], 'single letter' => ['a'], 'digits' => ['list2']];
	}//end acceptedNames()

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function refusedNames(): array {
		return [
			'contract method'     => ['getContribution'],
			'audience method'     => ['getAudience'],
			'audiences method'    => ['getAudiences'],
			'public index method' => ['getPublicIndex'],
			'magic method'        => ['__call'],
			'upper camel'         => ['CaseTimeline'],
			'dash'                => ['case-timeline'],
			'empty'               => [''],
			'not text'            => [12],
			'null'                => [null],
		];
	}//end refusedNames()

	#[DataProvider('acceptedNames')]
	public function testAPlainIdentifierIsAccepted(mixed $name): void {
		$this->assertTrue(ProviderMethodName::accepts($name));
	}//end testAPlainIdentifierIsAccepted()

	#[DataProvider('refusedNames')]
	public function testAMalformedOrReservedNameIsRefused(mixed $name): void {
		$this->assertFalse(ProviderMethodName::accepts($name));
	}//end testAMalformedOrReservedNameIsRefused()
}//end class
