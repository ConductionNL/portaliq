<?php

/**
 * Example data for board rijkshuisstijl/PtForm: the Woo request form on
 * MijnOverheid (voorbeeld), bound to a page of the example site.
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
 * The ministry Woo form, its binding, its pages and the portal's statement wording.
 */
class MinistryWooFormTest extends TestCase {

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
		$part = json_decode((string)file_get_contents(self::SETTINGS.'example-sets/voorbeeldzaken.d/10-woo-form.json'), true);
		$this->assertSame(expected: 'voorbeeldzaken', actual: $part['set']);

		return array_column($part['objects'], null, 'key');
	}//end objects()

	/**
	 * The ministry site.
	 *
	 * @return array<string, mixed>
	 */
	private function site(): array {
		return json_decode((string)file_get_contents(self::SETTINGS.'sites/mijnoverheid-voorbeeld.json'), true);
	}//end site()

	/**
	 * The binding finds its form: the same case type lookup, audience and name.
	 *
	 * @return void
	 */
	public function testTheBindingFindsItsPublishedForm(): void {
		$objects = $this->objects();
		$form    = $objects['formulier-woo-verzoek-mijnoverheid'];
		$binding = $objects['koppeling-woo-verzoek-mijnoverheid'];

		$this->assertSame(expected: $form['lookups'], actual: $binding['lookups']);
		$this->assertSame(expected: ['identifier' => 'woo-verzoek', 'version' => 2], actual: $form['lookups']['zaaktype']['where']);
		$this->assertSame(expected: $form['data']['name'], actual: $binding['data']['formName']);
		$this->assertSame(expected: $form['data']['audience'], actual: $binding['data']['audience']);
		$this->assertSame(expected: 'published', actual: $form['data']['status']);
		$this->assertSame(expected: 'mijnoverheid-voorbeeld', actual: $binding['data']['portal']);
		$this->assertTrue(condition: $form['optional']);
		$this->assertTrue(condition: $binding['optional']);
	}//end testTheBindingFindsItsPublishedForm()

	/**
	 * Every step names declared fields, and every field sits in one step.
	 *
	 * @return void
	 */
	public function testTheStepsHoldEveryFieldOnce(): void {
		$form  = $this->objects()['formulier-woo-verzoek-mijnoverheid']['data'];
		$names = array_column($form['fields'], 'name');
		$used  = [];
		foreach ($form['steps'] as $step) {
			$used = array_merge($used, ($step['fields'] ?? []));
		}

		sort($names);
		sort($used);
		$this->assertSame(expected: $names, actual: $used);
	}//end testTheStepsHoldEveryFieldOnce()

	/**
	 * The organisation choice shows as cards, with words and a line for every option.
	 *
	 * @return void
	 */
	public function testTheOrganisationChoiceHasWordsForEveryOption(): void {
		$fields = array_column($this->objects()['formulier-woo-verzoek-mijnoverheid']['data']['fields'], null, 'name');
		$choice = $fields['organisatie'];

		$this->assertSame(expected: 'cards', actual: $choice['display']);
		$this->assertSame(expected: $choice['options'], actual: array_keys($choice['optionLabels']));
		$this->assertSame(expected: $choice['options'], actual: array_keys($choice['optionDescriptions']));
	}//end testTheOrganisationChoiceHasWordsForEveryOption()

	/**
	 * Each page on the binding's route places the form, in both languages.
	 *
	 * @return void
	 */
	public function testTheSitePlacesTheFormInBothLanguages(): void {
		$route   = $this->objects()['koppeling-woo-verzoek-mijnoverheid']['data']['route'];
		$locales = [];
		foreach ($this->site()['pages'] as $page) {
			if ($page['route'] !== $route) {
				continue;
			}

			$forms = array_filter(
				$page['body']['widgets'],
				static fn (array $widget): bool => ($widget['widgetKey'] ?? '') === 'intakeForm' && ($widget['props']['route'] ?? '') === $route
			);
			$this->assertCount(expectedCount: 1, haystack: $forms, message: $page['locale']);
			$locales[] = $page['locale'];
		}

		sort($locales);
		$this->assertSame(expected: ['en', 'nl'], actual: $locales);
	}//end testTheSitePlacesTheFormInBothLanguages()

	/**
	 * The English page reads the form in English: every step and its note, field, option, card beside the form and step button has its words.
	 *
	 * @return void
	 */
	public function testTheFormHasEnglishWordsForEverythingItShows(): void {
		$objects = $this->objects();
		$form    = $objects['formulier-woo-verzoek-mijnoverheid']['data'];
		$binding = $objects['koppeling-woo-verzoek-mijnoverheid']['data'];
		$english = $binding['translations']['en'];

		$this->assertNotSame(expected: '', actual: ($english['formName'] ?? ''));
		$this->assertNotSame(expected: '', actual: ($english['confirmationText'] ?? ''));
		$this->assertSame(expected: array_column($form['steps'], 'id'), actual: array_keys($english['steps']));
		// The cards beside the form, line for line, and each step's own button words (board rijkshuisstijl/PtForm).
		$this->assertCount(expectedCount: count($binding['aside']), haystack: $english['aside']);
		foreach ($binding['aside'] as $index => $card) {
			$this->assertCount(expectedCount: count($card['items'] ?? []), haystack: ($english['aside'][$index]['items'] ?? []), message: $card['title']);
		}

		$this->assertSame(expected: array_keys($binding['stepButtons']), actual: array_keys($english['stepButtons']));
		foreach ($form['steps'] as $step) {
			if (isset($step['note']['items']) === true) {
				$this->assertCount(expectedCount: count($step['note']['items']), haystack: $english['steps'][$step['id']]['note']['items'], message: $step['id']);
			}
		}

		foreach ($form['fields'] as $field) {
			$words = $english['fields'][$field['name']];
			$this->assertNotSame(expected: '', actual: ($words['label'] ?? ''), message: $field['name']);
			if (isset($field['description']) === true) {
				$this->assertNotSame(expected: '', actual: ($words['description'] ?? ''), message: $field['name']);
			}

			foreach (['optionLabels', 'optionDescriptions'] as $kind) {
				if (isset($field[$kind]) === true) {
					$this->assertSame(expected: array_keys($field[$kind]), actual: array_keys($words[$kind]), message: $field['name'].' '.$kind);
				}
			}
		}
	}//end testTheFormHasEnglishWordsForEverythingItShows()

	/**
	 * A required statement has its wording on the portal; without it the form is blocked.
	 *
	 * @return void
	 */
	public function testEveryRequiredStatementHasItsWording(): void {
		$statements = $this->objects()['koppeling-woo-verzoek-mijnoverheid']['data']['statements'];
		$texts      = $this->site()['portal']['statementTexts'];
		foreach ($statements as $name => $statement) {
			if (($statement['required'] ?? false) !== true) {
				continue;
			}

			$this->assertNotSame(expected: '', actual: ($texts[$name]['text'] ?? ''), message: $name);
			$this->assertNotSame(expected: '', actual: ($texts[$name]['version'] ?? ''), message: $name);
		}
	}//end testEveryRequiredStatementHasItsWording()
}//end class
