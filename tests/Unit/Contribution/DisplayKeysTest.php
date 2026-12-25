<?php

/**
 * DisplayKeys: the field, text, list, number and tone keys of each display.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\DisplayKeys;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The display keys, display by display.
 */
class DisplayKeysTest extends TestCase {
	/**
	 * The fields the collection projects.
	 */
	private const FIELDS = ['title', 'status', 'note', 'date', 'value', 'label', 'values', 'avg', 'who'];

	/**
	 * The keys of a block against a collection projecting the fields above.
	 *
	 * @param array<string, mixed> $block The declared block.
	 *
	 * @return array<string, mixed>
	 */
	private function keys(array $block): array {
		return (new DisplayKeys())->keys(block: $block, collection: ['fields' => self::FIELDS]);
	}//end keys()

	/**
	 * A display that is not one of the four yields no keys at all.
	 *
	 * @return void
	 */
	public function testAnUnknownDisplayYieldsNothing(): void {
		foreach ([null, 'table', 'Cards', 3, ['cards']] as $display) {
			$this->assertSame(expected: [], actual: $this->keys(block: ['display' => $display, 'statusField' => 'status']));
		}
	}//end testAnUnknownDisplayYieldsNothing()

	/**
	 * Each display and the field keys it owns.
	 *
	 * @return array<string, array{0: string, 1: array<string, string>}>
	 */
	public static function displayFields(): array {
		return [
			'cards' => ['cards', ['statusField' => 'status', 'noteField' => 'note', 'soonField' => 'date']],
			'rows'  => ['rows', ['dateField' => 'date', 'subtitleField' => 'who', 'quoteField' => 'note', 'statusField' => 'status']],
			'bars'  => ['bars', ['labelField' => 'label', 'valueField' => 'value', 'noteField' => 'note', 'captionField' => 'title']],
			'chips' => ['chips', ['labelField' => 'label', 'valuesField' => 'values', 'averageField' => 'avg']],
		];
	}//end displayFields()

	/**
	 * A display keeps its own projected field keys and ignores the others' keys.
	 *
	 * @param string $display The display.
	 * @param array<string, string> $fields Its field keys.
	 *
	 * @return void
	 */
	#[DataProvider('displayFields')]
	public function testADisplayKeepsOnlyItsOwnFieldKeys(string $display, array $fields): void {
		$foreign = ['statusField' => 'status', 'labelField' => 'label', 'dateField' => 'date', 'averageField' => 'avg'];
		$keys    = $this->keys(block: ['display' => $display] + $fields + $foreign);
		$this->assertSame(expected: 'display', actual: array_key_first($keys));
		foreach ($fields as $key => $field) {
			$this->assertSame(expected: $field, actual: $keys[$key]);
		}

		foreach (array_keys(array_diff_key($foreign, $fields)) as $key) {
			$this->assertArrayNotHasKey(key: $key, array: $keys, message: $display.' '.$key);
		}
	}//end testADisplayKeepsOnlyItsOwnFieldKeys()

	/**
	 * A field the collection does not project is dropped.
	 *
	 * @return void
	 */
	public function testAnUnprojectedFieldIsDropped(): void {
		$this->assertSame(expected: ['display' => 'rows'], actual: $this->keys(block: ['display' => 'rows', 'dateField' => 'bsn', 'quoteField' => '']));
		$keys = (new DisplayKeys())->keys(block: ['display' => 'rows', 'dateField' => 'date'], collection: null);
		$this->assertSame(expected: ['display' => 'rows'], actual: $keys);
	}//end testAnUnprojectedFieldIsDropped()

	/**
	 * The text keys are trimmed and at most 80 characters.
	 *
	 * @return void
	 */
	public function testTextKeysAreTrimmedAndBounded(): void {
		$this->assertSame(expected: 'Soon', actual: $this->keys(block: ['display' => 'cards', 'soonLabel' => ' Soon '])['soonLabel']);
		$this->assertSame(expected: 'Average', actual: $this->keys(block: ['display' => 'bars', 'noteLabel' => 'Average'])['noteLabel']);
		$this->assertArrayNotHasKey(key: 'soonLabel', array: $this->keys(block: ['display' => 'cards', 'soonLabel' => str_repeat('x', 81)]));
		$this->assertArrayNotHasKey(key: 'soonLabel', array: $this->keys(block: ['display' => 'cards', 'soonLabel' => '  ']));
		$this->assertArrayNotHasKey(key: 'soonLabel', array: $this->keys(block: ['display' => 'rows', 'soonLabel' => 'Soon']));
	}//end testTextKeysAreTrimmedAndBounded()

	/**
	 * A rows block keeps a well-formed link beside its heading; anything
	 * else, or the link on another display, is dropped.
	 *
	 * @return void
	 */
	public function testARowsBlockKeepsItsHeadLink(): void {
		$link = ['label' => ' Facturen ', 'app' => 'shillinq', 'page' => 'salesInvoices', 'extra' => 'x'];
		$this->assertSame(
			expected: ['label' => 'Facturen', 'page' => 'salesInvoices', 'app' => 'shillinq'],
			actual: $this->keys(block: ['display' => 'rows', 'headLink' => $link])['headLink']
		);
		$own = $this->keys(block: ['display' => 'rows', 'headLink' => ['label' => 'Alles', 'page' => 'clientProjects']]);
		$this->assertSame(expected: ['label' => 'Alles', 'page' => 'clientProjects'], actual: $own['headLink']);
		foreach ([
			['label' => '', 'page' => 'salesInvoices'],
			['label' => 'Facturen'],
			['label' => 'Facturen', 'page' => '../admin'],
			['label' => 'Facturen', 'page' => 'salesInvoices', 'app' => 'shil linq'],
			['label' => str_repeat('x', 81), 'page' => 'salesInvoices'],
			'salesInvoices',
		] as $bad) {
			$this->assertArrayNotHasKey(key: 'headLink', array: $this->keys(block: ['display' => 'rows', 'headLink' => $bad]));
		}

		$this->assertArrayNotHasKey(key: 'headLink', array: $this->keys(block: ['display' => 'cards', 'headLink' => $link]));
	}//end testARowsBlockKeepsItsHeadLink()

	/**
	 * Rows keep title fields, cards keep subtitle fields and an avatar.
	 *
	 * @return void
	 */
	public function testTheListKeysBelongToRowsAndCards(): void {
		$this->assertSame(
			expected: ['display' => 'rows', 'titleFields' => ['title', 'who']],
			actual: $this->keys(block: ['display' => 'rows', 'titleFields' => ['title', 'bsn', 'who'], 'subtitleFields' => ['who'], 'avatar' => true])
		);
		$this->assertSame(
			expected: ['display' => 'cards', 'subtitleFields' => ['who'], 'avatar' => true],
			actual: $this->keys(block: ['display' => 'cards', 'titleFields' => ['title'], 'subtitleFields' => ['who', 'bsn'], 'avatar' => true])
		);
		$this->assertArrayNotHasKey(key: 'avatar', array: $this->keys(block: ['display' => 'cards', 'avatar' => 'true']));
		$this->assertArrayNotHasKey(key: 'titleFields', array: $this->keys(block: ['display' => 'rows', 'titleFields' => ['bsn']]));
	}//end testTheListKeysBelongToRowsAndCards()

	/**
	 * A dated row may name the person it is about; a field the collection
	 * does not project, or another display, keeps no avatar field.
	 *
	 * @return void
	 */
	public function testRowsKeepAProjectedAvatarField(): void {
		$this->assertSame(expected: 'who', actual: $this->keys(block: ['display' => 'rows', 'avatarField' => 'who'])['avatarField']);
		$this->assertArrayNotHasKey(key: 'avatarField', array: $this->keys(block: ['display' => 'rows', 'avatarField' => 'bsn']));
		$this->assertArrayNotHasKey(key: 'avatarField', array: $this->keys(block: ['display' => 'bars', 'avatarField' => 'who']));
	}//end testRowsKeepAProjectedAvatarField()

	/**
	 * A dated row may list the entries of a projected field; a field the
	 * collection does not project, or another display, keeps no list field.
	 *
	 * @return void
	 */
	public function testRowsKeepAProjectedListField(): void {
		$this->assertSame(expected: 'who', actual: $this->keys(block: ['display' => 'rows', 'listField' => 'who'])['listField']);
		$this->assertArrayNotHasKey(key: 'listField', array: $this->keys(block: ['display' => 'rows', 'listField' => 'bsn']));
		$this->assertArrayNotHasKey(key: 'listField', array: $this->keys(block: ['display' => 'cards', 'listField' => 'who']));
	}//end testRowsKeepAProjectedListField()

	/**
	 * A dated row may hand a projected field to the foot of its block as a
	 * callout; a field the collection does not project, or another display,
	 * keeps no callout field.
	 *
	 * @return void
	 */
	public function testRowsKeepAProjectedCalloutField(): void {
		$this->assertSame(expected: 'who', actual: $this->keys(block: ['display' => 'rows', 'calloutField' => 'who'])['calloutField']);
		$this->assertArrayNotHasKey(key: 'calloutField', array: $this->keys(block: ['display' => 'rows', 'calloutField' => 'bsn']));
		$this->assertArrayNotHasKey(key: 'calloutField', array: $this->keys(block: ['display' => 'chips', 'calloutField' => 'who']));
	}//end testRowsKeepAProjectedCalloutField()

	/**
	 * Numbers and whether they are kept.
	 *
	 * @return array<string, array{0: mixed, 1: bool}>
	 */
	public static function numbers(): array {
		return [
			'int'      => [10, true],
			'float'    => [2.5, true],
			'maximum'  => [1000, true],
			'too big'  => [1001, false],
			'zero'     => [0, false],
			'negative' => [-3, false],
			'string'   => ['10', false],
		];
	}//end numbers()

	/**
	 * Bars take a max, chips a lowBelow, each a positive number up to 1000.
	 *
	 * @param mixed $value The declared number.
	 * @param bool $kept Whether it survives.
	 *
	 * @return void
	 */
	#[DataProvider('numbers')]
	public function testTheNumberKeysArePositiveAndBounded(mixed $value, bool $kept): void {
		$this->assertSame(expected: $kept, actual: array_key_exists('max', $this->keys(block: ['display' => 'bars', 'max' => $value])));
		$chips = $this->keys(block: ['display' => 'chips', 'lowBelow' => $value]);
		$this->assertSame(expected: $kept, actual: array_key_exists('lowBelow', $chips));
		$this->assertArrayNotHasKey(key: 'max', array: $this->keys(block: ['display' => 'chips', 'max' => $value]));
		$this->assertArrayNotHasKey(key: 'lowBelow', array: $this->keys(block: ['display' => 'rows', 'lowBelow' => $value]));
	}//end testTheNumberKeysArePositiveAndBounded()

	/**
	 * An availability block keeps its period in days and none of the other
	 * displays' keys (board conduction/PtEnvironment "Beschikbaarheid").
	 *
	 * @return void
	 */
	public function testAnAvailabilityBlockKeepsItsPeriod(): void {
		$this->assertSame(
			expected: ['display' => 'availability', 'days' => 30],
			actual: $this->keys(block: ['display' => 'availability', 'days' => 30, 'max' => 10, 'statusField' => 'status', 'noteLabel' => 'Let op'])
		);
		$this->assertSame(expected: ['display' => 'availability'], actual: $this->keys(block: ['display' => 'availability', 'days' => 0]));
	}//end testAnAvailabilityBlockKeepsItsPeriod()

	/**
	 * Status tones keep the known tones on rows and cards only.
	 *
	 * @return void
	 */
	public function testStatusTonesKeepTheKnownTones(): void {
		$tones = ['open' => 'warning', 'done' => 'success', 'lost' => 'red', '' => 'error', 'x' => null, 'closed' => 'neutral'];
		$this->assertSame(
			expected: ['open' => 'warning', 'done' => 'success', 'closed' => 'neutral'],
			actual: $this->keys(block: ['display' => 'rows', 'statusTones' => $tones])['statusTones']
		);
		$cards = $this->keys(block: ['display' => 'cards', 'statusTones' => ['open' => 'warning']]);
		$this->assertSame(expected: ['open' => 'warning'], actual: $cards['statusTones']);
		$this->assertArrayNotHasKey(key: 'statusTones', array: $this->keys(block: ['display' => 'bars', 'statusTones' => ['open' => 'warning']]));
		$this->assertArrayNotHasKey(key: 'statusTones', array: $this->keys(block: ['display' => 'rows', 'statusTones' => ['open' => 'purple']]));
		$this->assertArrayNotHasKey(key: 'statusTones', array: $this->keys(block: ['display' => 'rows', 'statusTones' => 'warning']));
	}//end testStatusTonesKeepTheKnownTones()

	/**
	 * Status words keep a word per stored value on rows and cards only, each
	 * trimmed and at most 80 characters (a-row-may-carry-a-line-above-its-title).
	 *
	 * @return void
	 */
	public function testStatusLabelsKeepAWordPerValue(): void {
		$labels = ['open' => ' Open ', 'submitted' => 'Ingeleverd', 'late' => '', '' => 'Leeg', 'x' => 3, 'long' => str_repeat('a', 81)];
		$this->assertSame(
			expected: ['open' => 'Open', 'submitted' => 'Ingeleverd'],
			actual: $this->keys(block: ['display' => 'rows', 'statusLabels' => $labels])['statusLabels']
		);
		$this->assertSame(
			expected: ['open' => 'Open'],
			actual: $this->keys(block: ['display' => 'cards', 'statusLabels' => ['open' => 'Open']])['statusLabels']
		);
		$this->assertArrayNotHasKey(key: 'statusLabels', array: $this->keys(block: ['display' => 'bars', 'statusLabels' => ['open' => 'Open']]));
		$this->assertArrayNotHasKey(key: 'statusLabels', array: $this->keys(block: ['display' => 'rows', 'statusLabels' => 'Open']));
	}//end testStatusLabelsKeepAWordPerValue()

	/**
	 * A rows block's switch keeps two different stored values of its status
	 * field, on rows with a status field only (rows-switch).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
	 */
	public function testSwitchValuesKeepTwoDifferentValues(): void {
		$rows = ['display' => 'rows', 'statusField' => 'state'];
		$this->assertSame(
			expected: ['on' => 'on', 'off' => 'off'],
			actual: $this->keys(block: $rows + ['switchValues' => ['on' => 'on', 'off' => 'off', 'x' => 'y']])['switchValues']
		);
		foreach ([['on' => 'on'], ['on' => 'on', 'off' => 'on'], ['on' => '', 'off' => 'off'], ['on' => 1, 'off' => 0], 'on'] as $values) {
			$this->assertArrayNotHasKey(key: 'switchValues', array: $this->keys(block: $rows + ['switchValues' => $values]));
		}

		$pair = ['on' => 'on', 'off' => 'off'];
		$this->assertArrayNotHasKey(key: 'switchValues', array: $this->keys(block: ['display' => 'rows', 'switchValues' => $pair]));
		$cards = ['display' => 'cards', 'statusField' => 'state', 'switchValues' => $pair];
		$this->assertArrayNotHasKey(key: 'switchValues', array: $this->keys(block: $cards));
	}//end testSwitchValuesKeepTwoDifferentValues()

	/**
	 * A row's line above its title keeps a projected date field and its
	 * projected fields, on rows only.
	 *
	 * @return void
	 */
	public function testRowsKeepTheLineAboveTheTitle(): void {
		$keys = $this->keys(block: ['display' => 'rows', 'overlineDateField' => 'date', 'overlineFields' => ['label', 'bsn']]);
		$this->assertSame(expected: 'date', actual: $keys['overlineDateField']);
		$this->assertSame(expected: ['label'], actual: $keys['overlineFields']);
		$unprojected = $this->keys(block: ['display' => 'rows', 'overlineDateField' => 'bsn', 'overlineFields' => ['bsn']]);
		$this->assertSame(expected: ['display' => 'rows'], actual: $unprojected);
		$cards = $this->keys(block: ['display' => 'cards', 'overlineDateField' => 'date', 'overlineFields' => ['label']]);
		$this->assertArrayNotHasKey(key: 'overlineDateField', array: $cards);
		$this->assertArrayNotHasKey(key: 'overlineFields', array: $cards);
	}//end testRowsKeepTheLineAboveTheTitle()

	/**
	 * At most twenty tones are kept, keeping their keys.
	 *
	 * @return void
	 */
	public function testStatusTonesAreCappedAtTwenty(): void {
		$tones = [];
		foreach (range(1, 25) as $n) {
			$tones['s'.$n] = 'neutral';
		}

		$kept = $this->keys(block: ['display' => 'rows', 'statusTones' => $tones])['statusTones'];
		$this->assertCount(expectedCount: 20, haystack: $kept);
		$this->assertSame(expected: 's20', actual: array_key_last($kept));
	}//end testStatusTonesAreCappedAtTwenty()
	/**
	 * Rows keep a note per status value: its projected name field, its
	 * moment and its template; an entry without a projected field is dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/rows-status-note-per-state/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
	 */
	public function testRowsKeepANotePerStatus(): void {
		$notes = [
			'submitted' => [
				'field'    => 'who',
				'atField'  => 'date',
				'render'   => 'user',
				'template' => '  Gezien door {name} om {time} uur ',
			],
			'approved'  => ['field' => 'who', 'atField' => 'secret', 'template' => str_repeat('x', 81)],
			'rejected'  => ['field' => 'secret'],
			''          => ['field' => 'who'],
			'odd'       => 'who',
		];
		$this->assertSame(
			expected: [
				'submitted' => ['field' => 'who', 'atField' => 'date', 'template' => 'Gezien door {name} om {time} uur'],
				'approved'  => ['field' => 'who'],
			],
			actual: $this->keys(block: ['display' => 'rows', 'statusNotes' => $notes])['statusNotes']
		);
		$this->assertArrayNotHasKey(key: 'statusNotes', array: $this->keys(block: ['display' => 'cards', 'statusNotes' => $notes]));
		$unprojected = $this->keys(block: ['display' => 'rows', 'statusNotes' => ['rejected' => ['field' => 'secret']]]);
		$this->assertArrayNotHasKey(key: 'statusNotes', array: $unprojected);
		$this->assertArrayNotHasKey(key: 'statusNotes', array: $this->keys(block: ['display' => 'rows', 'statusNotes' => 'who']));
	}//end testRowsKeepANotePerStatus()

	/**
	 * At most twenty notes are kept.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/rows-status-note-per-state/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
	 */
	public function testStatusNotesAreCappedAtTwenty(): void {
		$notes = [];
		foreach (range(1, 25) as $n) {
			$notes['s'.$n] = ['field' => 'who'];
		}

		$this->assertCount(expectedCount: 20, haystack: $this->keys(block: ['display' => 'rows', 'statusNotes' => $notes])['statusNotes']);
	}//end testStatusNotesAreCappedAtTwenty()
	/**
	 * A dated row keeps a `titleTemplate` whose names the collection projects,
	 * and only a dated row does ("{givenName} {familyName}", learniq's supervisors).
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-be-titled-by-a-sentence-with-fields
	 *
	 * @return void
	 */
	public function testADatedRowKeepsATitleTemplateOverProjectedFields(): void {
		$collection = ['fields' => ['givenName', 'familyName', 'trainingCompanyName']];
		$keys       = (new DisplayKeys())->keys(block: ['display' => 'rows', 'titleTemplate' => ' {givenName} {familyName} '], collection: $collection);
		$this->assertSame(expected: '{givenName} {familyName}', actual: $keys['titleTemplate']);

		$unknown = (new DisplayKeys())->keys(block: ['display' => 'rows', 'titleTemplate' => '{givenName} {bsn}'], collection: $collection);
		$this->assertArrayNotHasKey(key: 'titleTemplate', array: $unknown);
		$cards = (new DisplayKeys())->keys(block: ['display' => 'cards', 'titleTemplate' => '{givenName}'], collection: $collection);
		$this->assertArrayNotHasKey(key: 'titleTemplate', array: $cards);
	}//end testADatedRowKeepsATitleTemplateOverProjectedFields()

	/**
	 * A dated row keeps a `subtitleTemplate` and per-status `subtitleTemplates`
	 * whose names the collection projects, and only a dated row does
	 * (shillinq's invoices on Mijn Zuidwaard, board zuidwaard/PtOverview).
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-write-its-sub-line-as-a-sentence-with-fields
	 *
	 * @return void
	 */
	public function testADatedRowKeepsItsSubLineSentences(): void {
		$collection = ['fields' => ['invoiceNumber', 'invoiceDate', 'dueDate', 'lifecycleState']];
		$block      = [
			'display'           => 'rows',
			'subtitleTemplate'  => ' invoice {invoiceNumber} · {invoiceDate} · pay before {dueDate} ',
			'subtitleTemplates' => [
				'paid'     => 'invoice {invoiceNumber} · {invoiceDate}',
				'overdue'  => 'invoice {invoiceNumber} · {bsn}',
				'disputed' => ['not a sentence'],
			],
		];
		$keys       = (new DisplayKeys())->keys(block: $block, collection: $collection);
		$this->assertSame(expected: 'invoice {invoiceNumber} · {invoiceDate} · pay before {dueDate}', actual: $keys['subtitleTemplate']);
		$this->assertSame(expected: ['paid' => 'invoice {invoiceNumber} · {invoiceDate}'], actual: $keys['subtitleTemplates']);

		$unknown = (new DisplayKeys())->keys(block: ['display' => 'rows', 'subtitleTemplate' => '{bsn}'], collection: $collection);
		$this->assertArrayNotHasKey(key: 'subtitleTemplate', array: $unknown);
		$this->assertArrayNotHasKey(key: 'subtitleTemplates', array: $unknown);
		$cards = (new DisplayKeys())->keys(block: ['display' => 'cards'] + $block, collection: $collection);
		$this->assertArrayNotHasKey(key: 'subtitleTemplate', array: $cards);
	}//end testADatedRowKeepsItsSubLineSentences()

	/**
	 * A dated row's sentence may name a path into a projected field; a path
	 * whose field the collection does not project drops the sentence.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-rows-sentence-may-name-a-path-into-a-field
	 *
	 * @return void
	 */
	public function testADatedRowsSentenceMayNameAPathIntoAField(): void {
		$collection = ['fields' => ['invoiceNumber', 'invoiceLines']];
		$keys       = (new DisplayKeys())->keys(
			block: [
				'display'          => 'rows',
				'titleTemplate'    => '{invoiceLines.0.itemName}',
				'subtitleTemplate' => 'factuur {invoiceNumber} · {invoiceLines.0.netAmount}',
			],
			collection: $collection
		);
		$this->assertSame(expected: '{invoiceLines.0.itemName}', actual: $keys['titleTemplate']);
		$this->assertSame(expected: 'factuur {invoiceNumber} · {invoiceLines.0.netAmount}', actual: $keys['subtitleTemplate']);

		$unknown = (new DisplayKeys())->keys(block: ['display' => 'rows', 'titleTemplate' => '{dunning.stage}'], collection: $collection);
		$this->assertArrayNotHasKey(key: 'titleTemplate', array: $unknown);
		$tooDeep = (new DisplayKeys())->keys(block: ['display' => 'rows', 'titleTemplate' => '{invoiceLines.0.a.b.c}'], collection: $collection);
		$this->assertArrayNotHasKey(key: 'titleTemplate', array: $tooDeep);
	}//end testADatedRowsSentenceMayNameAPathIntoAField()

	/**
	 * Status labels without one usable word are no status labels; the usable
	 * ones are kept trimmed.
	 *
	 * @return void
	 */
	public function testStatusLabelsWithoutAUsableWordAreDropped(): void {
		$none = (new DisplayKeys())->keys(block: ['display' => 'rows', 'statusLabels' => ['open' => '  ', '' => 'Leeg', 'x' => 7]], collection: null);
		$this->assertArrayNotHasKey('statusLabels', $none);

		$some = (new DisplayKeys())->keys(block: ['display' => 'cards', 'statusLabels' => ['open' => ' Open ', 'shut' => '']], collection: null);
		$this->assertSame(['open' => 'Open'], $some['statusLabels']);
	}//end testStatusLabelsWithoutAUsableWordAreDropped()
}//end class
