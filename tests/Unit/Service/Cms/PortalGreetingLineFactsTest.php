<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalGreetingLineFacts;
use PHPUnit\Framework\TestCase;

/**
 * greeting-line-row-facts: a portal's greeting line facts reach the site
 * well formed only (a placeholder name, a source and a field).
 *
 * @spec openspec/changes/archive/2026-12-26-greeting-line-row-facts/specs/site-mijn-omgeving/spec.md#requirement-a-greeting-line-may-say-facts-from-the-clients-rows
 */
class PortalGreetingLineFactsTest extends TestCase {

	public function testWellFormedFactsAreKept(): void {
		$out = (new PortalGreetingLineFacts())->project(
			facts: [
				'host'      => ['source' => ['app' => 'stackiq', 'collection' => 'clientEnvironments'], 'field' => 'host'],
				'lastCheck' => ['source' => ['app' => 'stackiq', 'collection' => 'clientEnvironmentChecks'], 'field' => 'checkedAt', 'format' => 'time'],
			]
		);

		$this->assertSame(expected: ['host', 'lastCheck'], actual: array_keys($out));
		$this->assertSame(expected: 'host', actual: $out['host']['field']);
		$this->assertSame(expected: 'clientEnvironments', actual: $out['host']['source']['collection']);
		$this->assertArrayNotHasKey(key: 'format', array: $out['host']);
		$this->assertSame(expected: 'time', actual: $out['lastCheck']['format']);
	}//end testWellFormedFactsAreKept()

	public function testABadFactIsLeftOut(): void {
		$out = (new PortalGreetingLineFacts())->project(
			facts: [
				'host'     => ['field' => 'host'],
				'package'  => ['source' => ['app' => 'shillinq', 'collection' => 'subscriptions'], 'field' => 'a b'],
				'bad name' => ['source' => ['app' => 'shillinq', 'collection' => 'subscriptions'], 'field' => 'name'],
			]
		);

		$this->assertSame(expected: [], actual: $out);
		$this->assertSame(expected: [], actual: (new PortalGreetingLineFacts())->project(facts: ['x', 'y']));
		$this->assertSame(expected: [], actual: (new PortalGreetingLineFacts())->project(facts: null));
	}//end testABadFactIsLeftOut()
}//end class
