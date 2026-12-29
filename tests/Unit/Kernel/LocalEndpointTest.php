<?php

/**
 * LocalEndpoint: an endpoint is a path on this instance.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Kernel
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

namespace OCA\Portaliq\Tests\Unit\Kernel;

use OCA\Portaliq\Kernel\LocalEndpoint;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A destination's endpoint is kept, trimmed, only when it stays on this
 * instance (the SSRF guard).
 *
 * @covers \OCA\Portaliq\Kernel\LocalEndpoint
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-an-endpoint-destination-is-checked-and-drained-as-such-req-lfe-003
 */
final class LocalEndpointTest extends TestCase {

	public function testALocalEndpointIsKeptTrimmed(): void {
		$this->assertSame('/apps/dossiq/api/cases', (new LocalEndpoint())->endpointOf(['endpoint' => '  /apps/dossiq/api/cases ']));
	}

	/**
	 * @return array<string, array{0: mixed}>
	 */
	public static function noEndpoint(): array {
		return [
			'not an array' => ['/apps/x'],
			'no endpoint' => [['register' => 'r']],
			'endpoint not a string' => [['endpoint' => 5]],
			'protocol relative' => [['endpoint' => '//evil.example/x']],
			'absolute url' => [['endpoint' => 'https://evil.example/x']],
			'embedded scheme' => [['endpoint' => '/redirect?to=http://evil']],
			'backslash' => [['endpoint' => '/\\evil.example']],
			'relative' => [['endpoint' => 'apps/x']],
		];
	}

	#[DataProvider('noEndpoint')]
	public function testAnEndpointThatLeavesTheInstanceIsNone(mixed $destination): void {
		$this->assertNull((new LocalEndpoint())->endpointOf($destination));
	}
}
