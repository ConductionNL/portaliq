<?php

/**
 * Tests for PortalBlockLayoutForm: an action block's form in the portal's own steps and words.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use OCA\Portaliq\Service\Cms\PortalBlockLayoutForm;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutFormTest extends TestCase {

	/**
	 * Steps and fields keep their well formed parts only.
	 *
	 * @return void
	 */
	public function testAFormKeepsItsStepsAndWords(): void {
		$out = (new PortalBlockLayoutForm())->forEntry(
			entry: [
				'form' => [
					'steps'  => [
						[
							'id'     => 'what',
							'title'  => ' Wat wil je ',
							'titles' => ['en' => 'What you want', 'english' => 'x'],
							'fields' => ['category', 'bad name', 3],
							'extra'  => 1,
						],
						['id' => 'confirm', 'title' => 'Bevestig', 'review' => true, 'fields' => ['title']],
						['id' => 'no title', 'title' => 'x', 'fields' => ['title']],
						['id' => 'empty', 'title' => 'Leeg', 'fields' => []],
					],
					'fields' => [
						'category' => [
							'label'   => 'Wat vraag je aan?',
							'widget'  => 'choices',
							'script'  => 'x',
							'options' => [
								['value' => 'Sales', 'label' => 'Een app erbij', 'text' => 'In je huidige omgeving.'],
								['value' => 'Leeg'],
								['value' => 3, 'label' => 'Getal'],
							],
						],
						'title'    => ['widget' => 'html'],
						'bad name' => ['label' => 'x'],
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				'form' => [
					'steps'  => [
						['id' => 'what', 'title' => 'Wat wil je', 'titles' => ['en' => 'What you want'], 'fields' => ['category']],
						['id' => 'confirm', 'title' => 'Bevestig', 'review' => true],
					],
					'fields' => [
						'category' => [
							'label'   => 'Wat vraag je aan?',
							'widget'  => 'choices',
							'options' => [['value' => 'Sales', 'label' => 'Een app erbij', 'text' => 'In je huidige omgeving.']],
						],
					],
				],
			],
			actual: $out,
		);
		$none = ['form' => ['steps' => 'x', 'fields' => ['a', 'b']]];
		$this->assertSame(expected: [], actual: (new PortalBlockLayoutForm())->forEntry(entry: $none));
		$this->assertSame(expected: [], actual: (new PortalBlockLayoutForm())->forEntry(entry: []));
	}//end testAFormKeepsItsStepsAndWords()

	/**
	 * A step keeps its note: title, text, at most eight lines and its words per language.
	 *
	 * @return void
	 */
	public function testAStepKeepsItsNoteWithinItsLimits(): void {
		$lines = ['een', '', 'twee', 3, 'drie', 'vier', 'vijf', 'zes', 'zeven', 'acht', 'negen'];
		$out   = (new PortalBlockLayoutForm())->forEntry(
			entry: [
				'form' => [
					'steps' => [
						[
							'id'     => 'rotate',
							'title'  => 'Rotatie',
							'fields' => ['reason'],
							'note'   => [
								'title'        => ' Wat er daarna gebeurt ',
								'items'        => $lines,
								'translations' => ['en' => ['title' => 'What happens next'], 'english' => ['title' => 'x'], 'nl' => []],
								'script'       => 'x',
							],
						],
						['id' => 'empty', 'title' => 'Leeg', 'fields' => ['reason'], 'note' => ['title' => ' ', 'items' => []]],
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				'title'        => 'Wat er daarna gebeurt',
				'items'        => ['een', 'twee', '3', 'drie', 'vier', 'vijf', 'zes', 'zeven'],
				'translations' => ['en' => ['title' => 'What happens next']],
			],
			actual: $out['form']['steps'][0]['note']
		);
		$this->assertArrayNotHasKey(key: 'note', array: $out['form']['steps'][1]);

	}//end testAStepKeepsItsNoteWithinItsLimits()

	/**
	 * A field keeps the help line it falls back to when the record has no word for it.
	 *
	 * @return void
	 */
	public function testAFieldKeepsItsFallbackHelp(): void {
		$out = (new PortalBlockLayoutForm())->forEntry(
			entry: [
				'form' => [
					'fields' => [
						'description' => [
							'help'          => 'Je antwoord gaat naar {handlerName}.',
							'fallbackHelp'  => ' Je antwoord gaat naar je behandelaar. ',
							'fallbackHelps' => ['en' => 'Your reply goes to your handler.', 'english' => 'x'],
						],
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				'form' => [
					'fields' => [
						'description' => [
							'help'          => 'Je antwoord gaat naar {handlerName}.',
							'fallbackHelp'  => 'Je antwoord gaat naar je behandelaar.',
							'fallbackHelps' => ['en' => 'Your reply goes to your handler.'],
						],
					],
				],
			],
			actual: $out,
		);
	}//end testAFieldKeepsItsFallbackHelp()

	/**
	 * Only an action block keeps a form, beside its behindButton; both client portals walk the new-ticket form in three steps.
	 *
	 * @return void
	 */
	public function testTheClientPortalsWalkTheNewTicketFormInSteps(): void {
		$form = ['steps' => [['id' => 'a', 'title' => 'A', 'fields' => ['title']]]];
		$out  = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'collection', 'collection' => 'x', 'label' => 'Lijst', 'form' => $form],
				['type' => 'action', 'collection' => '', 'behindButton' => true, 'form' => $form],
			],
		);
		$this->assertArrayNotHasKey(key: 'form', array: $out[0]);
		$this->assertSame(expected: [true, 'A'], actual: [$out[1]['behindButton'], $out[1]['form']['steps'][0]['title']]);

		foreach (['mijn-conduction', 'mijn-commonground'] as $site) {
			$file   = dirname(path: __DIR__, levels: 4).'/lib/Settings/sites/'.$site.'.json';
			$layout = json_decode(json: (string) file_get_contents(filename: $file), associative: true)['portal']['blockLayout'];
			$found  = array_values(
				array_filter(
					(new PortalBlockLayout())->project(layout: $layout),
					static fn (array $entry): bool => isset($entry['form']) === true && ($entry['app'] ?? '') === 'pipelinq'
				)
			);
			$this->assertCount(expectedCount: 1, haystack: $found, message: $site);
			$this->assertSame(
				expected: ['Wat wil je', 'Details', 'Bevestig'],
				actual: array_column($found[0]['form']['steps'], 'title'),
				message: $site
			);
			$this->assertStringStartsWith(prefix: 'Drie stappen.', string: $found[0]['form']['steps'][0]['description'], message: $site);
			$this->assertCount(expectedCount: 3, haystack: $found[0]['form']['fields']['category']['options'], message: $site);
		}
	}//end testTheClientPortalsWalkTheNewTicketFormInSteps()

	/**
	 * The words of the action's button and of its submit button are kept per language, and junk is dropped.
	 *
	 * @return void
	 */
	public function testAFormKeepsTheWordsOfItsButtons(): void {
		$out = (new PortalBlockLayoutForm())->forEntry(
			entry: [
				'form' => [
					'label'         => ' Reageren ',
					'labels'        => ['en' => 'Reply', 'english' => 'x'],
					'submitLabel'   => 'Verstuur antwoord',
					'submitLabels'  => ['en' => 'Send reply', 'nl' => ''],
					'script'        => 'x',
				],
			],
		);

		$this->assertSame(
			expected: [
				'form' => [
					'label'        => 'Reageren',
					'labels'       => ['en' => 'Reply'],
					'submitLabel'  => 'Verstuur antwoord',
					'submitLabels' => ['en' => 'Send reply'],
				],
			],
			actual: $out
		);
	}//end testAFormKeepsTheWordsOfItsButtons()

	/**
	 * At most eight steps and thirty field names per step are kept; a step without a title or that is not a list is left out.
	 *
	 * @return void
	 */
	public function testStepsAreCappedAndAStepWithoutATitleIsLeftOut(): void {
		$names = array_map(static fn (int $i): string => 'field' . $i, range(1, 35));
		$steps = [
			'not a step',
			['id' => 'untitled', 'fields' => ['title']],
		];
		foreach (range(1, 9) as $i) {
			$steps[] = ['id' => 'step' . $i, 'title' => 'Stap ' . $i, 'fields' => $names];
		}

		$out = (new PortalBlockLayoutForm())->forEntry(entry: ['form' => ['steps' => $steps]]);

		$kept = $out['form']['steps'];
		$this->assertSame(expected: ['step1', 'step2', 'step3', 'step4', 'step5', 'step6'], actual: array_column($kept, 'id'));
		$this->assertSame(expected: array_slice($names, 0, 30), actual: $kept[0]['fields']);
	}//end testStepsAreCappedAndAStepWithoutATitleIsLeftOut()

	/**
	 * A form without steps, fields or button words keeps nothing.
	 *
	 * @return void
	 */
	public function testAFormWithoutWordsKeepsNothing(): void {
		$this->assertSame(expected: [], actual: (new PortalBlockLayoutForm())->forEntry(entry: ['form' => ['script' => 'x']]));
	}//end testAFormWithoutWordsKeepsNothing()
}//end class
