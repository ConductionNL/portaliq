<?php

/**
 * The availability report template shipped in the register.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/availability-engine-template/specs/portal-availability/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Checks the template `availability` is declared the way the report engine reads it.
 */
class AvailabilityTemplateTest extends TestCase {
	/**
	 * The template object, read from the register file.
	 *
	 * @return array<string, mixed>
	 */
	private function template(): array {
		$register = (array)json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json'), true);
		foreach ($register['components']['objects'] as $object) {
			if (($object['@self']['schema'] ?? '') === 'report-templates' && ($object['slug'] ?? '') === 'availability') {
				return $object;
			}
		}

		$this->fail('The report template `availability` is not in the register.');
	}//end template()

	/**
	 * The template is owned by portaliq and names the three run-time parameters.
	 *
	 * @return void
	 */
	public function testTheTemplateIsOwnedByPortaliqAndTakesPortalAndPeriod(): void {
		$template = $this->template();

		$this->assertSame(expected: 'portaliq', actual: $template['app']);
		$this->assertSame(expected: ['portal', 'from', 'until'], actual: array_column($template['parameters'], 'name'));
		$this->assertContains(needle: 'csv', haystack: $template['formats']);
	}//end testTheTemplateIsOwnedByPortaliqAndTakesPortalAndPeriod()

	/**
	 * Every month counter is a sum over the daily records, grouped by month.
	 *
	 * @return void
	 */
	public function testEveryMonthCounterSumsTheDailyRecordsPerMonth(): void {
		$sections = [];
		foreach ($this->template()['sections'] as $section) {
			$sections[$section['key']] = $section;
		}

		foreach (['intervals', 'available', 'degraded', 'down', 'noCheck'] as $field) {
			$this->assertSame(expected: 'month', actual: $sections[$field]['groupBy']);
			$this->assertSame(expected: 'sum', actual: $sections[$field]['metric']);
			$this->assertSame(expected: $field, actual: $sections[$field]['field']);
			$this->assertSame(expected: ['$param' => 'portal'], actual: $sections[$field]['filters']['portal']);
		}
	}//end testEveryMonthCounterSumsTheDailyRecordsPerMonth()

	/**
	 * The engine narrows each section to the period on the record's own date,
	 * not on the moment the object was created (the engine's default `_created`).
	 *
	 * @return void
	 */
	public function testThePeriodNarrowsOnTheRecordsOwnDate(): void {
		$template = $this->template();
		$sections = [];
		foreach ($template['sections'] as $section) {
			$sections[$section['key']] = $section;
		}

		$this->assertSame(expected: 'date', actual: $template['dateField']);
		$this->assertSame(expected: 'startedAt', actual: $sections['outageMinutes']['dateField']);
	}//end testThePeriodNarrowsOnTheRecordsOwnDate()

	/**
	 * The daily schema carries the month the template groups by.
	 *
	 * @return void
	 */
	public function testTheDailySchemaDeclaresTheMonthTheTemplateGroupsBy(): void {
		$register = (array)json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json'), true);

		$this->assertSame(expected: 'string', actual: $register['components']['schemas']['portalAvailabilityDaily']['properties']['month']['type']);
	}//end testTheDailySchemaDeclaresTheMonthTheTemplateGroupsBy()
}//end class
