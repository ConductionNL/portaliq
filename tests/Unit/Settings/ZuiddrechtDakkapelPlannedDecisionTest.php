<?php

/**
 * Example data for board Zaak: Sanne's running "Dakkapel Lindelaan 14" has a
 * planned end date, so dossiq writes the planned decision date the case page
 * shows as "Verwacht besluit op" (case-page-tasks-decision-dates-and-next-step T08).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * The dakkapel case plans its decision after it started.
 */
class ZuiddrechtDakkapelPlannedDecisionTest extends TestCase {

	/**
	 * The planned end date is a day relative to the install, after the start.
	 *
	 * @return void
	 */
	public function testTheDakkapelCasePlansItsDecision(): void {
		$set     = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/example-sets/zuiddrecht.json'), true);
		$objects = array_column($set['objects'], null, 'key');

		$case = ($objects['vergunning-dakkapel'] ?? null);
		$this->assertNotNull(actual: $case);
		$this->assertSame(expected: 'Dakkapel Lindelaan 14', actual: $case['data']['title']);
		$this->assertMatchesRegularExpression(pattern: '/^\{\{date:(-?\d+)\}\}$/', string: $case['data']['plannedEndDate']);

		preg_match('/(-?\d+)/', $case['data']['plannedEndDate'], $planned);
		preg_match('/(-?\d+)/', $case['data']['startDate'], $started);
		$this->assertGreaterThan(expected: 0, actual: (int)$planned[1], message: 'a running case plans its decision in the future');
		$this->assertGreaterThan(expected: (int)$started[1], actual: (int)$planned[1]);
	}//end testTheDakkapelCasePlansItsDecision()
}//end class
