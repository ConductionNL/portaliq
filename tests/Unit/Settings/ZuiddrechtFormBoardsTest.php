<?php

/**
 * Example data for boards FormMap and FormSignIn: two published forms on the
 * Zuiddrecht portal, each bound to a page of the example site.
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
 * @spec exclude example-set data integrity; no requirement covers the demo fragment
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * The two form boards' forms, bindings and pages.
 */
class ZuiddrechtFormBoardsTest extends TestCase {

	/**
	 * The folder of the settings files.
	 *
	 * @var string
	 */
	private const SETTINGS = __DIR__.'/../../../lib/Settings/';

	/**
	 * The fragment's objects by key.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function objects(): array {
		$part = json_decode((string)file_get_contents(self::SETTINGS.'example-sets/zuiddrecht.d/50-form-boards.json'), true);

		return array_column($part['objects'], null, 'key');
	}//end objects()

	/**
	 * Each binding finds its published form: same type, audience and name, as the binding resolver matches them.
	 *
	 * @return void
	 */
	public function testEachBindingFindsItsPublishedForm(): void {
		$objects = $this->objects();
		foreach (['buurtfeest', 'woo-verzoek'] as $name) {
			$form    = $objects['formulier-'.$name];
			$binding = $objects['koppeling-'.$name]['data'];

			$this->assertSame(expected: ['buildiq', 'registrationForm'], actual: [$form['register'], $form['schema']]);
			$this->assertSame(expected: 'published', actual: $form['data']['status']);
			$this->assertSame(expected: 'published', actual: $binding['status']);
			$this->assertSame(expected: 'zuiddrecht', actual: $binding['portal']);
			$this->assertSame(expected: $form['data']['typeValue'], actual: $binding['typeId']);
			$this->assertSame(expected: $form['data']['audience'], actual: $binding['audience']);
			$this->assertSame(expected: $form['data']['name'], actual: $binding['formName']);
		}
	}//end testEachBindingFindsItsPublishedForm()

	/**
	 * The neighbourhood party asks the place as a location field in its step "Waar en wie", behind a sign-in.
	 *
	 * @return void
	 */
	public function testThePartyFormAsksThePlaceOnAMap(): void {
		$form   = $this->objects()['formulier-buurtfeest']['data'];
		$fields = array_column($form['fields'], 'type', 'name');

		$this->assertFalse(condition: $form['isPublic']);
		$this->assertSame(expected: 'location', actual: $fields['plek']);
		$this->assertSame(expected: 'group', actual: $fields['bewoners']);
		$this->assertSame(expected: 'signature', actual: $fields['handtekening']);
		$this->assertSame(expected: 'Waar en wie', actual: $form['steps'][1]['title']);
		$this->assertContains(needle: 'plek', haystack: $form['steps'][1]['fields']);
	}//end testThePartyFormAsksThePlaceOnAMap()

	/**
	 * The Woo request is public, opens with its introduction and may be filled in by an employee.
	 *
	 * @return void
	 */
	public function testTheWooRequestOffersTheSignInChoice(): void {
		$objects = $this->objects();
		$form    = $objects['formulier-woo-verzoek']['data'];
		$binding = $objects['koppeling-woo-verzoek']['data'];

		$this->assertTrue(condition: $form['isPublic']);
		$this->assertArrayNotHasKey(key: 'minTrust', array: $form);
		$this->assertTrue(condition: $binding['intro']['enabled']);
		$this->assertTrue(condition: $binding['staffMayFill']);
	}//end testTheWooRequestOffersTheSignInChoice()

	/**
	 * The example site has a page on each binding's route that places the form there.
	 *
	 * @return void
	 */
	public function testTheSitePlacesEachFormOnItsRoute(): void {
		$site  = json_decode((string)file_get_contents(self::SETTINGS.'sites/zuiddrecht.json'), true);
		$pages = array_column($site['pages'], null, 'route');
		foreach (['koppeling-buurtfeest', 'koppeling-woo-verzoek'] as $key) {
			$route  = $this->objects()[$key]['data']['route'];
			$widget = ($pages[$route]['body']['widgets'][0] ?? []);
			$this->assertSame(expected: 'intakeForm', actual: ($widget['widgetKey'] ?? ''), message: $route);
			$this->assertSame(expected: $route, actual: ($widget['props']['route'] ?? ''), message: $route);
		}
	}//end testTheSitePlacesEachFormOnItsRoute()
}//end class
