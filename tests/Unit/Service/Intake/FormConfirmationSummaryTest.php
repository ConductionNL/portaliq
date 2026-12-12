<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\FormConfirmationSummary;
use PHPUnit\Framework\TestCase;

/**
 * form-statements-intro-and-confirmation-mail T05: the summary repeats the
 * visible answers and nothing sensitive.
 *
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
 */
class FormConfirmationSummaryTest extends TestCase {

	public function testTheSummaryHoldsLabelledAnswersInOrderAndWithholdsTheRest(): void {
		$fields = [
			['name' => 'naam', 'label' => 'Naam'],
			['name' => 'bsn', 'label' => 'BSN', 'format' => 'bsn'],
			['name' => 'bsn2', 'label' => 'BSN van de partner', 'type' => 'string', 'sensitive' => true],
			['name' => 'bijlage', 'label' => 'Bijlage', 'type' => 'file'],
			['name' => 'handtekening', 'label' => 'Handtekening', 'type' => 'signature'],
			['name' => 'mee', 'label' => 'Wie verhuist mee', 'type' => 'familyMembers'],
			['name' => 'woning', 'label' => 'Soort woning', 'options' => [['value' => 'flat', 'label' => 'Flat']]],
			['name' => 'adres', 'label' => 'Adres', 'type' => 'addressNL'],
			['name' => 'leeg', 'label' => 'Leeg'],
			['name' => 'zonderlabel'],
		];
		$answers = [
			'naam' => 'Sanne', 'bsn' => '111222333', 'bsn2' => '999993653', 'bijlage' => 'x.pdf', 'handtekening' => 'data:image/png;base64,AAA',
			'mee' => ['partner-aaaaaaaaaaaaaaaaaaaa'], 'woning' => 'flat', 'leeg' => '  ', 'zonderlabel' => 'ja',
			'adres' => ['postcode' => '1234 AB', 'number' => '12', 'letter' => 'A', 'addition' => '', 'street' => 'Lindelaan', 'town' => 'Zuiddrecht'],
		];

		$lines = (new FormConfirmationSummary())->build($fields, $answers);

		$this->assertSame(
			[
				['label' => 'Naam', 'value' => 'Sanne'],
				['label' => 'Soort woning', 'value' => 'Flat'],
				['label' => 'Adres', 'value' => 'Lindelaan 12A, 1234 AB Zuiddrecht'],
				['label' => 'zonderlabel', 'value' => 'ja'],
			],
			$lines
		);
		$all = json_encode($lines);
		foreach (['111222333', '999993653', 'x.pdf', 'base64', 'partner-'] as $secret) {
			$this->assertStringNotContainsString($secret, $all);
		}
	}//end testTheSummaryHoldsLabelledAnswersInOrderAndWithholdsTheRest()

	/**
	 * A ticked box reads as a mark, an unticked one stays out of the mail.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
	 */
	public function testATickShowsOnlyWhenTicked(): void {
		$fields = [
			['name' => 'isde', 'label' => 'ISDE-subsidie erbij', 'type' => 'checkbox'],
			['name' => 'opbrengst', 'label' => 'Opbrengstschatting erbij', 'type' => 'checkbox'],
		];

		$lines = (new FormConfirmationSummary())->build($fields, ['isde' => true, 'opbrengst' => false]);

		$this->assertSame([['label' => 'ISDE-subsidie erbij', 'value' => '✓']], $lines);
	}//end testATickShowsOnlyWhenTicked()

	/**
	 * A place reads as its address, a list answer of another type and an
	 * empty answer are left out, and a plain option shows the words its
	 * field declares for it.
	 *
	 * @return void
	 */
	public function testPlacesListsAndOptionWords(): void {
		$fields = [
			['name' => 'plek', 'label' => 'Locatie', 'type' => 'location'],
			['name' => 'lijst', 'label' => 'Lijst', 'type' => 'checkboxes'],
			['name' => 'leeg', 'label' => 'Leeg', 'type' => 'text'],
			['name' => 'keuze', 'label' => 'Keuze', 'type' => 'radio', 'optionLabels' => ['ja' => ' Ja, graag ']],
		];

		$lines = (new FormConfirmationSummary())->build($fields, [
			'plek' => ['address' => ' Markt 1, Utrecht ', 'lat' => 52.1],
			'lijst' => ['a', 'b'],
			'leeg' => null,
			'keuze' => 'ja',
		]);

		$this->assertSame([
			['label' => 'Locatie', 'value' => 'Markt 1, Utrecht'],
			['label' => 'Keuze', 'value' => 'Ja, graag'],
		], $lines);
	}//end testPlacesListsAndOptionWords()
}
