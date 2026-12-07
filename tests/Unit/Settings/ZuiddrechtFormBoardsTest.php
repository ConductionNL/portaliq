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
	 * Each form files a dossiq case of its own case type, found by identifier; both sides stay optional.
	 *
	 * @return void
	 */
	public function testEachFormFilesADossiqCaseOfItsCaseType(): void {
		$objects = $this->objects();
		foreach (['buurtfeest' => 'buurtfeest', 'woo-verzoek' => 'woo-verzoek-site'] as $name => $identifier) {
			$form    = $objects['formulier-'.$name];
			$binding = $objects['koppeling-'.$name];
			foreach ([$form, $binding] as $object) {
				$this->assertTrue(condition: $object['optional']);
				$this->assertSame(
					expected: ['register' => 'dossiq', 'schema' => 'caseType', 'where' => ['identifier' => $identifier]],
					actual: $object['lookups']['zaaktype']
				);
			}

			$this->assertSame(expected: ['dossiq', 'case', '{{lookup:zaaktype}}'], actual: [$form['data']['register'], $form['data']['schema'], $form['data']['typeValue']]);
			$this->assertSame(expected: ['dossiq', 'caseType'], actual: [$binding['data']['typeRegister'], $binding['data']['typeSchema']]);
			$this->assertSame(expected: 'dossiq', actual: $binding['data']['destination']['register']);
			$this->assertSame(expected: 'case', actual: $binding['data']['destination']['schema']);
			$this->assertSame(expected: 'portalSubject', actual: $binding['data']['destination']['subjectField']);
			$this->assertSame(expected: 'website', actual: $binding['data']['destination']['fixed']['intakeChannel']);
			$this->assertSame(expected: 'intakeAnswers', actual: $binding['data']['destination']['answersAt']);
		}
	}//end testEachFormFilesADossiqCaseOfItsCaseType()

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
			$route = $this->objects()[$key]['data']['route'];
			// A page may open with a lead paragraph (board FormMap); the form is the page's intakeForm block.
			$forms  = array_values(
				array_filter(
					($pages[$route]['body']['widgets'] ?? []),
					static fn (array $widget): bool => (($widget['widgetKey'] ?? '') === 'intakeForm')
				)
			);
			$widget = ($forms[0] ?? []);
			$this->assertCount(expectedCount: 1, haystack: $forms, message: $route);
			$this->assertSame(expected: 'intakeForm', actual: ($widget['widgetKey'] ?? ''), message: $route);
			$this->assertSame(expected: $route, actual: ($widget['props']['route'] ?? ''), message: $route);
		}
	}//end testTheSitePlacesEachFormOnItsRoute()
}//end class
