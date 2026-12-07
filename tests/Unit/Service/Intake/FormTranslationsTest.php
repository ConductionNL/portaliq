<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\FormTranslations;
use PHPUnit\Framework\TestCase;

/**
 * A published form reads in the page's language: the render carries the
 * form's and the binding's translations, text only.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
 */
class FormTranslationsTest extends TestCase {
	/**
	 * The binding's words win over the form's; only text in a known language shape stays.
	 *
	 * @return void
	 */
	public function testTheBindingsWordsWinAndOnlyTextStays(): void {
		$form = [
			'translations' => [
				'EN' => [
					'formName' => 'Request a quote',
					'confirmationText' => 'Form says thanks.',
					'fields' => ['soort' => ['label' => ' Type of quote ', 'optionLabels' => ['warmtepomp' => 'Heat pump'], 'order' => 3]],
					'steps' => ['wat-wil-je' => ['note' => ['items' => ['Five minutes.', '', null]]]],
				],
				'not a language' => ['formName' => 'x'],
				'de' => 'Angebot',
			],
		];
		$binding = ['translations' => ['en' => ['confirmationText' => 'We have received your request.']]];

		$out = (new FormTranslations())->forForm(form: $form, binding: $binding);

		$this->assertSame(['en'], array_keys($out));
		$this->assertSame('Request a quote', $out['en']['formName']);
		$this->assertSame('We have received your request.', $out['en']['confirmationText']);
		$this->assertSame(['label' => 'Type of quote', 'optionLabels' => ['warmtepomp' => 'Heat pump']], $out['en']['fields']['soort']);
		$this->assertSame(['Five minutes.'], $out['en']['steps']['wat-wil-je']['note']['items']);
	}//end testTheBindingsWordsWinAndOnlyTextStays()

	/**
	 * A form without translations carries none.
	 *
	 * @return void
	 */
	public function testNoTranslationsIsEmpty(): void {
		$this->assertSame([], (new FormTranslations())->forForm(form: [], binding: ['translations' => 'nope']));
	}//end testNoTranslationsIsEmpty()
}
