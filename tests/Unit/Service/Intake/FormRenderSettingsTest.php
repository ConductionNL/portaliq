<?php

/**
 * Tests for the render settings a form binding hands the page.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\FormRenderSettings;
use PHPUnit\Framework\TestCase;

/**
 * FormRenderSettings: every setting's default, and what a binding may switch on.
 */
class FormRenderSettingsTest extends TestCase {

	/**
	 * An empty binding draws the plain form: steps from 1, help link on, everything else off or absent.
	 *
	 * @return void
	 */
	public function testAnEmptyBindingHasTheDefaults(): void {
		$this->assertSame(
			expected: [
				'addressLookup'           => false,
				'progress'                => 'steps',
				'progressFrom'            => 1,
				'aside'                   => null,
				'stepButtons'             => null,
				'helpLink'                => true,
				'prefillFromEarlierCases' => false,
				'challenge'               => false,
				'staffMayFill'            => false,
				'confirmationText'        => '',
				'intro'                   => null,
				'statementsDeclared'      => null,
				'confirmation'            => null,
				'confirmationMail'        => false,
				'savesDrafts'             => false,
			],
			actual: (new FormRenderSettings())->settings(binding: [])
		);
	}//end testAnEmptyBindingHasTheDefaults()

	/**
	 * A binding switches each setting on, only with exactly the value that means on.
	 *
	 * @return void
	 */
	public function testABindingSwitchesSettingsOn(): void {
		$settings = (new FormRenderSettings())->settings(
			binding: [
				'addressLookup'           => true,
				'progress'                => 'tasks',
				'progressFrom'            => 0,
				'aside'                   => [['title' => 'Hulp']],
				'stepButtons'             => ['next' => 'Verder'],
				'helpLink'                => false,
				'prefillFromEarlierCases' => true,
				'challenge'               => true,
				'staffMayFill'            => true,
				'confirmationText'        => 'Dank je.',
				'intro'                   => ['text' => 'Voordat je begint'],
				'statements'              => [['id' => 'truth']],
				'confirmation'            => ['title' => 'Verstuurd'],
				'confirmationMail'        => ['enabled' => true],
				'journeyRef'              => ' journey-1 ',
			]
		);

		$this->assertSame(expected: true, actual: $settings['addressLookup']);
		$this->assertSame(expected: 'tasks', actual: $settings['progress']);
		$this->assertSame(expected: 0, actual: $settings['progressFrom']);
		$this->assertSame(expected: [['title' => 'Hulp']], actual: $settings['aside']);
		$this->assertSame(expected: ['next' => 'Verder'], actual: $settings['stepButtons']);
		$this->assertSame(expected: false, actual: $settings['helpLink']);
		$this->assertSame(expected: [true, true, true], actual: [$settings['prefillFromEarlierCases'], $settings['challenge'], $settings['staffMayFill']]);
		$this->assertSame(expected: 'Dank je.', actual: $settings['confirmationText']);
		$this->assertSame(expected: ['text' => 'Voordat je begint'], actual: $settings['intro']);
		$this->assertSame(expected: [['id' => 'truth']], actual: $settings['statementsDeclared']);
		$this->assertSame(expected: ['title' => 'Verstuurd'], actual: $settings['confirmation']);
		$this->assertSame(expected: true, actual: $settings['confirmationMail']);
		$this->assertSame(expected: true, actual: $settings['savesDrafts']);
		$this->assertArrayNotHasKey(key: 'journeyRef', array: $settings);
	}//end testABindingSwitchesSettingsOn()

	/**
	 * Values that only look like on stay off: truthy non-booleans, an unknown progress, a non-list aside, a disabled intro.
	 *
	 * @return void
	 */
	public function testLookalikeValuesStayOff(): void {
		$settings = (new FormRenderSettings())->settings(
			binding: [
				'addressLookup' => 'yes',
				'progress'      => 'bars',
				'progressFrom'  => '0',
				'aside'         => ['title' => 'Not a list'],
				'stepButtons'   => 'Verder',
				'helpLink'      => 0,
				'intro'         => ['enabled' => false, 'text' => 'x'],
				'journeyRef'    => '  ',
			]
		);

		$this->assertSame(expected: false, actual: $settings['addressLookup']);
		$this->assertSame(expected: 'steps', actual: $settings['progress']);
		$this->assertSame(expected: 1, actual: $settings['progressFrom']);
		$this->assertNull($settings['aside']);
		$this->assertNull($settings['stepButtons']);
		$this->assertSame(expected: true, actual: $settings['helpLink']);
		$this->assertNull($settings['intro']);
		$this->assertSame(expected: false, actual: $settings['savesDrafts']);
		$this->assertSame(expected: 'line', actual: (new FormRenderSettings())->settings(binding: ['progress' => 'line'])['progress']);
		$this->assertNull((new FormRenderSettings())->settings(binding: ['aside' => []])['aside']);
		$this->assertNull((new FormRenderSettings())->settings(binding: ['intro' => 'text'])['intro']);
	}//end testLookalikeValuesStayOff()
}//end class
