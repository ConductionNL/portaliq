<?php

/**
 * Example data: the contact moments on the Lindelaan Woo case name Sanne de
 * Vries's BRP person as their contact, so a handler who opens Sanne as a
 * contact sees her history.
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
 *
 * @spec openspec/specs/example-set-contact-moments-name-sanne/spec.md#requirement-the-lindelaan-moments-name-sanne-as-their-contact
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * The Lindelaan contact moments name Sanne as their contact.
 *
 * @spec openspec/specs/example-set-contact-moments-name-sanne/spec.md#requirement-the-lindelaan-moments-name-sanne-as-their-contact
 */
class ZuiddrechtContactMomentsNameSanneTest extends TestCase {

	/**
	 * The four moments Sanne had with the municipality about the Lindelaan request.
	 */
	private const SANNES_MOMENTS = [
		'woo-fietspad-telefoon',
		'woo-fietspad-uitleg',
		'woo-fietspad-reactie',
		'woo-fietspad-aanvulling',
	];

	/**
	 * Scenario "Sanne's history": every contact moment on the Lindelaan case
	 * names Sanne's BRP person as its contact, her four moments among them.
	 *
	 * @return void
	 */
	public function testEveryLindelaanMomentNamesSannesBrpPerson(): void {
		$moments = $this->lindelaanMoments();

		foreach (self::SANNES_MOMENTS as $key) {
			$this->assertArrayHasKey(key: $key, array: $moments, message: 'Sanne\'s moment '.$key.' is on the Lindelaan case');
		}

		foreach ($moments as $key => $object) {
			$this->assertSame(
				expected: '{{lookup:sanne}}',
				actual: ($object['data']['contact'] ?? null),
				message: $key.' names Sanne as its contact'
			);
			$this->assertSame(
				expected: ['schema' => 'brpPerson', 'where' => ['citizenServiceNumber' => '{{cast:sanne.bsn}}']],
				actual: ($object['lookups']['sanne'] ?? null),
				message: $key.' finds Sanne as the BRP person with her citizen service number'
			);
		}
	}//end testEveryLindelaanMomentNamesSannesBrpPerson()

	/**
	 * The contact moments on the Lindelaan Woo case, by key.
	 *
	 * @return array<string, array<string, mixed>> The set objects.
	 */
	private function lindelaanMoments(): array {
		$set = json_decode((string) file_get_contents(__DIR__.'/../../../lib/Settings/example-sets/zuiddrecht.json'), true);
		$this->assertIsArray(actual: $set);

		$moments = [];
		foreach ($set['objects'] as $object) {
			if (($object['schema'] ?? '') === 'contactmoment' && ($object['data']['case'] ?? '') === '{{object:woo-fietspad.id}}') {
				$moments[$object['key']] = $object;
			}
		}

		return $moments;
	}//end lindelaanMoments()
}//end class
