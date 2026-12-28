<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\FormStepDecision;
use OCA\Portaliq\Contribution\FormStepFetch;
use OCA\Portaliq\Contribution\FormStepsRun;
use OCA\Portaliq\Contribution\FormText;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * A step may close with a note ("Goed om te weten") that keeps only its words,
 * and keeps the fetches it runs at the step change.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-step-may-close-with-a-note
 */
#[CoversClass(FormStepsRun::class)]
#[UsesClass(FormText::class)]
#[UsesClass(FormStepDecision::class)]
#[UsesClass(FormStepFetch::class)]
class FormStepsRunTest extends TestCase {

	private const KNOWN = ['postcode', 'huisnummer', 'eigenaar'];

	private function first(array $step): array {
		return (new FormStepsRun(known: self::KNOWN))->kept(steps: [$step + ['id' => 'adres', 'title' => 'Adres', 'fields' => ['postcode']]])[0];
	}

	public function testANoteKeepsItsTitleTextAndWordedItems(): void {
		$step = $this->first(['note' => ['title' => ' Goed om te weten ', 'text' => 'Neem uw paspoort mee.', 'items' => ['Eén', '', 7, ' Twee ']]]);

		$this->assertSame(['title' => 'Goed om te weten', 'text' => 'Neem uw paspoort mee.', 'items' => ['Eén', 'Twee']], $step['note']);
	}

	public function testANoteWithoutWordsIsNoNote(): void {
		$this->assertArrayNotHasKey('note', $this->first(['note' => ['title' => '', 'items' => 'geen lijst']]));
		$this->assertArrayNotHasKey('note', $this->first(['note' => 'alleen tekst']));
	}

	public function testANoteWithOnlyItemsKeepsTheItems(): void {
		$this->assertSame(['items' => ['Punt']], $this->first(['note' => ['text' => 5, 'items' => ['Punt']]])['note']);
	}

	public function testAStepKeepsItsFetches(): void {
		$fetch = ['id' => 'eigenaar', 'source' => 'kadaster-eigendom', 'inputs' => ['postcode' => 'postcode'], 'outputs' => ['naam' => 'eigenaar']];

		$this->assertSame([$fetch], $this->first(['fetch' => [$fetch]])['fetch']);
	}

	public function testAStepKeepsItsForwardLabelTrimmed(): void {
		$this->assertSame('Verder naar bijlagen', $this->first(['nextLabel' => ' Verder naar bijlagen '])['nextLabel']);
	}

	public function testAForwardLabelWithoutWordsIsDropped(): void {
		$this->assertArrayNotHasKey('nextLabel', $this->first(['nextLabel' => '']));
		$this->assertArrayNotHasKey('nextLabel', $this->first(['nextLabel' => ['Verder']]));
	}

	public function testAReviewStepKeepsNoNote(): void {
		$steps = (new FormStepsRun(known: self::KNOWN))->kept(
			steps: [
				['id' => 'adres', 'fields' => ['postcode', 'huisnummer', 'eigenaar']],
				['id' => 'check', 'title' => 'Controleren', 'review' => true, 'note' => ['text' => 'x'], 'description' => 'Kijk alles na'],
			]
		);

		$this->assertSame(['id' => 'check', 'title' => 'Controleren', 'fields' => [], 'description' => 'Kijk alles na', 'review' => true], $steps[1]);
	}
}
