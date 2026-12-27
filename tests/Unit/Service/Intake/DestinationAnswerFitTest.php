<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\DestinationAnswerFit;
use PHPUnit\Framework\TestCase;

/**
 * choices-from-the-accounts-own-records: a destination that declares only
 * some of a form's answers keeps the rest as one summary, and a file bound
 * for a file property travels as its data address (board zuidwaard/PtFault:
 * a fault report becomes a work item with the photo as a file).
 *
 * @covers \OCA\Portaliq\Service\Intake\DestinationAnswerFit
 * @uses   \OCA\Portaliq\Service\Intake\FormConfirmationSummary
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-destination-may-keep-the-answers-it-has-no-place-for-as-one-summary-req-das-001
 */
class DestinationAnswerFitTest extends TestCase {

	private const PHOTO = 'data:image/jpeg;base64,/9j/4AAQ';

	public function testAnswersTheDestinationHasNoPlaceForBecomeOneSummary(): void {
		$fitted = (new DestinationAnswerFit())->fitted(
			binding: $this->binding(),
			fields: $this->fields(),
			answers: $this->answers(),
			properties: $this->properties()
		);

		$names = array_column($fitted['fields'], 'name');
		$this->assertSame(['installation', 'photos', 'description'], $names);
		$this->assertSame('inst-1', $fitted['answers']['installation']);
		$this->assertArrayNotHasKey('problem', $fitted['answers']);
		$this->assertArrayNotHasKey('errorCode', $fitted['answers']);
		$this->assertSame(
			"Wat is er mis?: De omvormer geeft een foutmelding\nFoutcode op het display: Grid fault 32\nSinds wanneer?: Gisteren\nWat zie je precies?: Het lampje knippert rood.",
			$fitted['answers']['description']
		);
	}

	public function testAFileForAListOfFilesTravelsAsItsDataAddresses(): void {
		$fitted = (new DestinationAnswerFit())->fitted(
			binding: $this->binding(),
			fields: $this->fields(),
			answers: $this->answers(),
			properties: $this->properties()
		);

		$this->assertSame([self::PHOTO], $fitted['answers']['photos']);
		$photos = array_values(array_filter($fitted['fields'], static fn (array $field): bool => $field['name'] === 'photos'));
		$this->assertSame('files', $photos[0]['type']);
	}

	public function testTheCheckSeesAListOfFilesWithoutAnswers(): void {
		$fitted = (new DestinationAnswerFit())->fitted(binding: $this->binding(), fields: $this->fields(), answers: [], properties: $this->properties());

		$photos = array_values(array_filter($fitted['fields'], static fn (array $field): bool => $field['name'] === 'photos'));
		$this->assertSame('files', $photos[0]['type']);
	}

	public function testAFileForOneFilePropertyTakesTheFirst(): void {
		$properties           = $this->properties();
		$properties['photos'] = ['type' => 'file'];
		$fitted = (new DestinationAnswerFit())->fitted(binding: $this->binding(), fields: $this->fields(), answers: $this->answers(), properties: $properties);

		$this->assertSame(self::PHOTO, $fitted['answers']['photos']);
	}

	public function testTheSummaryTravelsAsAFreeTextFieldOnTheSummaryProperty(): void {
		$properties = $this->properties();
		unset($properties['photos']);
		$fitted = (new DestinationAnswerFit())->fitted(binding: $this->binding(), fields: $this->fields(), answers: $this->answers(), properties: $properties);

		$summaryFields = array_values(array_filter($fitted['fields'], static fn (array $field): bool => $field['name'] === 'description'));
		$this->assertSame('textarea', $summaryFields[count($summaryFields) - 1]['type']);
	}

	public function testAFileTheDestinationHasNoPlaceForIsNamedInTheSummary(): void {
		$properties = $this->properties();
		unset($properties['photos']);
		$fitted = (new DestinationAnswerFit())->fitted(binding: $this->binding(), fields: $this->fields(), answers: $this->answers(), properties: $properties);

		$this->assertArrayNotHasKey('photos', $fitted['answers']);
		$this->assertStringContainsString('Foto: display.jpg', $fitted['answers']['description']);
		$this->assertStringNotContainsString('base64', $fitted['answers']['description']);
	}

	public function testAnUnlabelledFileIsNamedByItsFieldAndJunkEntriesAreSkipped(): void {
		$properties = $this->properties();
		unset($properties['photos']);
		$fields = array_map(
			static function (array $field): array {
				if ($field['name'] === 'photos') {
					unset($field['label']);
				}

				return $field;
			},
			$this->fields()
		);
		$answers           = $this->answers();
		$answers['photos'] = ['not-a-file', ['name' => 'display.jpg', 'data' => self::PHOTO]];

		$fitted = (new DestinationAnswerFit())->fitted(binding: $this->binding(), fields: $fields, answers: $answers, properties: $properties);

		$this->assertStringContainsString("photos: display.jpg", $fitted['answers']['description']);
		$this->assertStringNotContainsString('not-a-file', $fitted['answers']['description']);
	}

	public function testWithoutSummaryAtTheAnswersStayAsTheyAre(): void {
		$binding = $this->binding();
		unset($binding['destination']['summaryAt']);
		$fitted = (new DestinationAnswerFit())->fitted(binding: $binding, fields: $this->fields(), answers: $this->answers(), properties: $this->properties());

		$this->assertSame(['problem', 'errorCode', 'since', 'installation', 'photos', 'notes'], array_column($fitted['fields'], 'name'));
		$this->assertSame('Grid fault 32', $fitted['answers']['errorCode']);
	}

	public function testAnUnreadSchemaChangesNothing(): void {
		$fitted = (new DestinationAnswerFit())->fitted(binding: $this->binding(), fields: $this->fields(), answers: $this->answers(), properties: []);

		$this->assertSame($this->answers(), $fitted['answers']);
	}

	public function testTheCheckSeesTheSummaryPropertyWithoutAnswers(): void {
		$fitted = (new DestinationAnswerFit())->fitted(binding: $this->binding(), fields: $this->fields(), answers: [], properties: $this->properties());

		$this->assertContains('description', array_column($fitted['fields'], 'name'));
		$this->assertSame([], $fitted['answers']);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function binding(): array {
		return ['destination' => ['register' => 'planninq', 'schema' => 'task', 'summaryAt' => 'description', 'fields' => ['photos' => 'photos']]];
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function fields(): array {
		return [
			['name' => 'problem', 'label' => 'Wat is er mis?', 'type' => 'select', 'options' => [['value' => 'omvormer', 'label' => 'De omvormer geeft een foutmelding']]],
			['name' => 'errorCode', 'label' => 'Foutcode op het display', 'type' => 'text'],
			['name' => 'since', 'label' => 'Sinds wanneer?', 'type' => 'select', 'options' => ['vandaag', 'gisteren'], 'optionLabels' => ['gisteren' => 'Gisteren']],
			['name' => 'installation', 'label' => 'Om welke installatie gaat het?', 'type' => 'select'],
			['name' => 'photos', 'label' => 'Foto', 'type' => 'file', 'multiple' => true],
			['name' => 'notes', 'label' => 'Wat zie je precies?', 'type' => 'textarea'],
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	private function answers(): array {
		return [
			'problem' => 'omvormer',
			'errorCode' => 'Grid fault 32',
			'since' => 'gisteren',
			'installation' => 'inst-1',
			'photos' => [['name' => 'display.jpg', 'type' => 'image/jpeg', 'size' => 12, 'data' => self::PHOTO]],
			'notes' => 'Het lampje knippert rood.',
		];
	}

	/**
	 * @return array<string, mixed>
	 */
	private function properties(): array {
		return [
			'title' => ['type' => 'string'],
			'description' => ['type' => 'string'],
			'installation' => ['type' => 'string', 'format' => 'uuid'],
			'photos' => ['type' => 'array', 'items' => ['type' => 'file']],
		];
	}
}
