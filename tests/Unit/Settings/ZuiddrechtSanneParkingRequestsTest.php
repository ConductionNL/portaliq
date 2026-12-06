<?php

/**
 * Example data for ThemeOverview: what Sanne de Vries still has to do for her
 * parking case, as the Parkeren theme page's "Wat moet ik regelen" lists it:
 * read and sign the declaration and pay the fee, two open requests on the
 * case, tagged for the theme. The copy of her ID is the portal task the set
 * already gives her.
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
 * Sanne's open requests on her parking case.
 */
class ZuiddrechtSanneParkingRequestsTest extends TestCase {

	/**
	 * Two open requests on the parking case, hers, on the Parkeren theme, created after the case.
	 *
	 * @return void
	 */
	public function testTheParkingCaseAsksForTheDeclarationAndTheFee(): void {
		$set   = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/example-sets/zuiddrecht.json'), true);
		$keys  = array_column($set['objects'], 'key');
		$byKey = array_column($set['objects'], null, 'key');

		$summaries = [];
		foreach (['vraag-parkeren-verklaring', 'vraag-parkeren-leges'] as $key) {
			$request = ($byKey[$key] ?? null);
			$this->assertNotNull(actual: $request, message: $key);
			$this->assertSame(expected: 'aanvullingsverzoek', actual: $request['schema']);
			$this->assertSame(
				expected: ['{{object:parkeervergunning-sanne.id}}', '{{cast:sanne.uid}}', 'parkeren', 'open'],
				actual: [$request['data']['case'], $request['data']['portalSubject'], $request['data']['portalTheme'], $request['data']['state']]
			);
			$this->assertGreaterThan(
				expected: array_search('parkeervergunning-sanne', $keys, true),
				actual: array_search($key, $keys, true),
				message: 'A request is written after the case it names.'
			);
			$summaries[] = $request['data']['summary'];
		}

		$this->assertSame(
			expected: ['Lees en onderteken de verklaring bij uw bewonersvergunning', 'Betaal de leges'],
			actual: $summaries
		);
		$this->assertTrue(condition: $byKey['parkeervergunning-sanne']['data']['waitingOnApplicant']);
	}//end testTheParkingCaseAsksForTheDeclarationAndTheFee()
}//end class
