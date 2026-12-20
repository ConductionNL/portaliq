<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteFingerprint;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
class ExampleSiteFingerprintTest extends TestCase {
	public function testARowThatGainedFieldsStillMatches(): void {
		$fingerprint = (new ExampleSiteFingerprint())->fingerprintOf(written: ['title' => 'Home', 'blocks' => [['type' => 'text', 'body' => 'Hallo']]]);

		$stored = ['id' => 'page-1', '@self' => ['updated' => 'now'], 'blocks' => [['body' => 'Hallo', 'type' => 'text']], 'title' => 'Home'];

		$this->assertTrue((new ExampleSiteFingerprint())->matches(stored: $stored, fingerprint: $fingerprint));
	}//end testARowThatGainedFieldsStillMatches()

	public function testAnEditedFieldDoesNotMatch(): void {
		$fingerprint = (new ExampleSiteFingerprint())->fingerprintOf(written: ['title' => 'Home', 'blocks' => []]);

		$this->assertFalse((new ExampleSiteFingerprint())->matches(stored: ['title' => 'Thuis', 'blocks' => []], fingerprint: $fingerprint));
		$this->assertFalse((new ExampleSiteFingerprint())->matches(stored: ['title' => 'Home'], fingerprint: $fingerprint));
	}//end testAnEditedFieldDoesNotMatch()

	public function testListOrderCounts(): void {
		$fingerprint = (new ExampleSiteFingerprint())->fingerprintOf(written: ['items' => ['a', 'b']]);

		$this->assertFalse((new ExampleSiteFingerprint())->matches(stored: ['items' => ['b', 'a']], fingerprint: $fingerprint));
	}//end testListOrderCounts()

	public function testABrokenFingerprintNeverMatches(): void {
		$this->assertFalse((new ExampleSiteFingerprint())->matches(stored: [], fingerprint: ['fields' => []]));
	}//end testABrokenFingerprintNeverMatches()
}//end class
