<?php

/**
 * ActionConfigNormaliser: the presentation hints of an action field
 * (site-multi-step-forms wave 2, REQ-SMF-005).
 *
 * Runs the real normaliser chain (PortalManifestNormaliser) with a schema
 * reader double, so the widget hints meet the real option providers and
 * input hints they depend on.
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

use OCA\Portaliq\Contribution\FieldWidgetNormaliser;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Service\PortalSchemaReader;
use PHPUnit\Framework\TestCase;

/**
 * The widget hints on an action field config.
 */
class ActionConfigNormaliserTest extends TestCase {
	/**
	 * `choices` and `dateChoices` are kept; any other widget is dropped and
	 * the field falls back to its default input.
	 *
	 * @return void
	 */
	public function testAWidgetHintIsKeptOnlyWhenKnown(): void {
		$configs = $this->absenceConfigs(
			[
				'reasonKind' => ['label' => 'Waarom?', 'widget' => 'choices'],
				'dateFrom'   => ['widget' => 'dateChoices'],
				'dateTo'     => ['widget' => 'slider'],
				'reason'     => ['widget' => ['choices']],
			]
		);

		$this->assertSame('choices', $configs['reasonKind']['widget']);
		$this->assertSame('Waarom?', $configs['reasonKind']['label']);
		$this->assertSame('dateChoices', $configs['dateFrom']['widget']);
		$this->assertSame(2, $configs['dateFrom']['dateChoices'], 'two named days by default');
		$this->assertArrayNotHasKey('widget', $configs['dateTo']);
		$this->assertSame('date', $configs['dateTo']['input'], 'the field keeps its date input');
		$this->assertArrayNotHasKey('widget', $configs['reason']);
	}//end testAWidgetHintIsKeptOnlyWhenKnown()

	/**
	 * A local `visibleWhen` is kept, so the form shows the field once the
	 * other answer holds; a condition the portal cannot decide is dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-show-only-when-another-answer-holds
	 */
	public function testALocalVisibleWhenIsKeptAndAnUndecidableOneDropped(): void {
		$local   = ['field' => 'reasonKind', 'op' => '==', 'value' => 'ziek'];
		$configs = $this->absenceConfigs(
			[
				'reason'  => ['label' => 'Toelichting', 'visibleWhen' => $local],
				'dateTo'  => ['visibleWhen' => ['field' => 'dateFrom', 'op' => '<', 'value' => '@today']],
				'dateFrom' => ['visibleWhen' => 'reasonKind'],
			]
		);

		$this->assertSame(expected: $local, actual: $configs['reason']['visibleWhen']);
		$this->assertArrayNotHasKey(key: 'visibleWhen', array: $configs['dateTo'], message: 'a clock condition is not decided locally');
		$this->assertArrayNotHasKey(key: 'visibleWhen', array: $configs['dateFrom'], message: 'a condition is an object');
	}//end testALocalVisibleWhenIsKeptAndAnUndecidableOneDropped()

	/**
	 * A `labelWhen` keeps only entries with a label and an eq or in
	 * condition, in their declared order.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
	 */
	public function testALabelWhenKeepsOnlyWellFormedEntries(): void {
		$bug     = ['when' => ['field' => 'reasonKind', 'op' => 'in', 'value' => ['ziek', 'zorg']], 'label' => 'Wat is er?'];
		$leave   = ['when' => ['field' => 'reasonKind', 'op' => 'eq', 'value' => 'verlof'], 'label' => 'Waarom verlof?'];
		$configs = $this->absenceConfigs(
			[
				'reason'  => [
					'label'     => 'Toelichting',
					'labelWhen' => [
						$bug,
						['when' => ['field' => 'reasonKind', 'op' => '<', 'value' => 'x'], 'label' => 'Geen'],
						['when' => ['field' => 'reasonKind', 'op' => 'eq', 'value' => 'x'], 'label' => '  '],
						['when' => ['field' => 'reasonKind', 'op' => 'in', 'value' => [1]], 'label' => 'Geen'],
						$leave,
					],
				],
				'dateTo'  => ['labelWhen' => [['when' => 'reasonKind', 'label' => 'Tot']]],
			]
		);

		$this->assertSame(expected: [$bug, $leave], actual: $configs['reason']['labelWhen']);
		$this->assertSame(expected: 'Toelichting', actual: $configs['reason']['label']);
		$this->assertArrayNotHasKey(key: 'labelWhen', array: $configs['dateTo'], message: 'a condition is an object');
	}//end testALabelWhenKeepsOnlyWellFormedEntries()

	/**
	 * A well-formed `optionsFrom` reaches the field config; a malformed one is dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function testAnOptionsFromDeclarationReachesTheFieldConfig(): void {
		$source  = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'value' => 'id', 'label' => 'host'];
		$configs = $this->absenceConfigs(
			[
				'reason'   => ['label' => 'Toelichting', 'optionsFrom' => $source],
				'dateFrom' => ['optionsFrom' => ['app' => 'stackiq']],
			]
		);

		$this->assertSame(expected: $source, actual: $configs['reason']['optionsFrom']);
		$this->assertArrayNotHasKey(key: 'optionsFrom', array: $configs['dateFrom'], message: 'a declaration without collection is dropped');
	}//end testAnOptionsFromDeclarationReachesTheFieldConfig()

	/**
	 * `draftLabel` names the "save for later" button in the app's words; a
	 * value that is not text is dropped (action-draft-label).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-name-its-save-for-later-button
	 */
	public function testADraftLabelIsKeptOnlyAsText(): void {
		$normalise = fn (mixed $label): array => (new PortalManifestNormaliser($this->schemaReader()))->normalise(
			[
				'collections' => [],
				'actions'     => [
					[
						'id'         => 'createExcuseRequest',
						'type'       => 'create',
						'schema'     => 'excuse-request',
						'fields'     => ['dateFrom', 'dateTo', 'reason', 'reasonKind'],
						'draftLabel' => $label,
					],
				],
			]
		)['actions'][0];

		$this->assertSame('Bewaren voor later', $normalise('Bewaren voor later')['draftLabel']);
		$this->assertArrayNotHasKey('draftLabel', $normalise(['Bewaren voor later']));
		$this->assertArrayNotHasKey('draftLabel', $normalise(7));
	}//end testADraftLabelIsKeptOnlyAsText()

	/**
	 * `choiceOptions` keeps only values among the field's options, in the
	 * declared order; `otherLabel` travels with it.
	 *
	 * @return void
	 */
	public function testChoiceOptionsAreASubsetOfTheOptions(): void {
		$configs = $this->absenceConfigs(
			[
				'reasonKind' => [
					'widget'        => 'choices',
					'choiceOptions' => ['medical-appointment', 'iban', 'illness', 'illness', 7, ['x']],
					'otherLabel'    => 'Een andere reden',
				],
			]
		);

		$this->assertSame(['medical-appointment', 'illness'], $configs['reasonKind']['choiceOptions']);
		$this->assertSame('Een andere reden', $configs['reasonKind']['otherLabel']);
	}//end testChoiceOptionsAreASubsetOfTheOptions()

	/**
	 * A subset with nothing usable goes, and its `otherLabel` with it; an
	 * `otherLabel` without a subset is never kept.
	 *
	 * @return void
	 */
	public function testAnEmptySubsetTakesItsOtherLabelAlong(): void {
		$none = $this->absenceConfigs(
			['reasonKind' => ['widget' => 'choices', 'choiceOptions' => ['iban'], 'otherLabel' => 'Anders']]
		);
		$this->assertSame('choices', $none['reasonKind']['widget']);
		$this->assertArrayNotHasKey('choiceOptions', $none['reasonKind']);
		$this->assertArrayNotHasKey('otherLabel', $none['reasonKind']);

		$label = $this->absenceConfigs(['reasonKind' => ['widget' => 'choices', 'otherLabel' => 'Anders']]);
		$this->assertArrayNotHasKey('otherLabel', $label['reasonKind']);

		$blank = $this->absenceConfigs(
			['reasonKind' => ['widget' => 'choices', 'choiceOptions' => ['illness'], 'otherLabel' => '  ']]
		);
		$this->assertSame(['illness'], $blank['reasonKind']['choiceOptions']);
		$this->assertArrayNotHasKey('otherLabel', $blank['reasonKind']);
	}//end testAnEmptySubsetTakesItsOtherLabelAlong()

	/**
	 * A widget that does not fit its field is dropped: choice cards on a field
	 * without options, named days on a field that is no date.
	 *
	 * @return void
	 */
	public function testAWidgetThatDoesNotFitItsFieldIsDropped(): void {
		$configs = $this->absenceConfigs(
			[
				'reason'     => ['widget' => 'choices', 'choiceOptions' => ['illness']],
				'reasonKind' => ['widget' => 'dateChoices', 'dateChoices' => 3],
			]
		);

		$this->assertArrayNotHasKey('widget', $configs['reason']);
		$this->assertArrayNotHasKey('choiceOptions', $configs['reason']);
		$this->assertArrayNotHasKey('widget', $configs['reasonKind']);
		$this->assertArrayNotHasKey('dateChoices', $configs['reasonKind']);
	}//end testAWidgetThatDoesNotFitItsFieldIsDropped()

	/**
	 * A count stepper keeps its bounds, unit and price label; a companion that
	 * does not fit goes, and on a date or a field with options the widget goes
	 * (count-field).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-field-may-declare-a-count-stepper
	 */
	public function testACountStepperKeepsWhatFits(): void {
		$configs = $this->absenceConfigs(
			[
				'reason'     => ['widget' => 'count', 'min' => 1, 'max' => 12, 'unit' => ['one' => 'deelnemer', 'other' => 'deelnemers'], 'priceLabel' => '[PRIJS]'],
				'dateTo'     => ['widget' => 'count', 'min' => 1],
				'reasonKind' => ['widget' => 'count'],
			]
		);

		$this->assertSame(
			['widget' => 'count', 'min' => 1, 'max' => 12, 'unit' => ['one' => 'deelnemer', 'other' => 'deelnemers'], 'priceLabel' => '[PRIJS]'],
			array_intersect_key($configs['reason'], array_flip(['widget', 'min', 'max', 'unit', 'priceLabel']))
		);
		$this->assertArrayNotHasKey('widget', $configs['dateTo'], 'a date is no count');
		$this->assertArrayNotHasKey('min', $configs['dateTo']);
		$this->assertArrayNotHasKey('widget', $configs['reasonKind'], 'a field with options is no count');

		$odd = $this->absenceConfigs(['reason' => ['widget' => 'count', 'min' => 5, 'max' => 2, 'unit' => ['one' => 'x'], 'priceLabel' => str_repeat('a', 61)]]);
		$this->assertSame('count', $odd['reason']['widget']);
		$this->assertSame(5, $odd['reason']['min']);
		$this->assertArrayNotHasKey('max', $odd['reason'], 'a max below the min goes');
		$this->assertArrayNotHasKey('unit', $odd['reason'], 'a unit needs both forms');
		$this->assertArrayNotHasKey('priceLabel', $odd['reason'], 'a long price label goes');
	}//end testACountStepperKeepsWhatFits()

	/**
	 * The named-day count is an integer from 1 to 5; anything else reads 2.
	 *
	 * @return void
	 */
	public function testTheNamedDayCountIsClamped(): void {
		foreach ([[1, 1], [5, 5], [0, 2], [6, 2], ['3', 2], [null, 2]] as [$declared, $kept]) {
			$configs = $this->absenceConfigs(['dateFrom' => ['widget' => 'dateChoices', 'dateChoices' => $declared]]);
			$this->assertSame($kept, $configs['dateFrom']['dateChoices'], var_export($declared, true));
		}
	}//end testTheNamedDayCountIsClamped()

	/**
	 * Choice cards on a collection-backed field are kept; their subset cannot
	 * be checked before the options arrive, so the site filters it.
	 *
	 * @return void
	 */
	public function testACollectionFieldKeepsItsSubsetForTheSiteToFilter(): void {
		$out = (new PortalManifestNormaliser($this->schemaReader()))->normalise(
			[
				'collections' => [],
				'actions'     => [
					[
						'id'               => 'createExcuseRequest',
						'type'             => 'create',
						'schema'           => 'excuse-request',
						'fields'           => ['learnerRef'],
						'optionsProviders' => [
							'learnerRef' => [
								'type'       => 'collection',
								'register'   => 'learniq',
								'schema'     => 'learner-profile',
								'valueField' => 'id',
								'labelField' => 'name',
							],
						],
						'fieldConfigs'     => [
							'learnerRef' => ['widget' => 'choices', 'choiceOptions' => ['vera-1']],
						],
					],
				],
			]
		);

		$config = $out['actions'][0]['fieldConfigs']['learnerRef'];
		$this->assertSame('choices', $config['widget']);
		$this->assertSame(['vera-1'], $config['choiceOptions']);
	}//end testACollectionFieldKeepsItsSubsetForTheSiteToFilter()

	/**
	 * A collection provider keeps a `descriptionField` for the card's second
	 * line, and drops one that is not a field name.
	 *
	 * @return void
	 */
	public function testACollectionProviderKeepsItsDescriptionField(): void {
		$provider = [
			'type'             => 'collection',
			'register'         => 'learniq',
			'schema'           => 'learner-profile',
			'valueField'       => 'id',
			'labelField'       => 'givenName',
			'descriptionField' => 'groupLabel',
		];
		$kept     = $this->providerOf($provider);
		$this->assertSame('groupLabel', $kept['descriptionField']);

		$provider['descriptionField'] = ['groupLabel'];
		$dropped = $this->providerOf($provider);
		$this->assertArrayNotHasKey('descriptionField', $dropped);
		$this->assertSame('givenName', $dropped['labelField'], 'the provider itself stays');
	}//end testACollectionProviderKeepsItsDescriptionField()

	/**
	 * The normalised `learnerRef` provider of an absence action.
	 *
	 * @param array<string, mixed> $provider The declared provider.
	 *
	 * @return array<string, mixed>
	 */
	private function providerOf(array $provider): array {
		$out = (new PortalManifestNormaliser($this->schemaReader()))->normalise(
			[
				'collections' => [],
				'actions'     => [
					[
						'id'               => 'createExcuseRequest',
						'type'             => 'create',
						'schema'           => 'excuse-request',
						'fields'           => ['learnerRef'],
						'optionsProviders' => ['learnerRef' => $provider],
					],
				],
			]
		);
		return $out['actions'][0]['optionsProviders']['learnerRef'];
	}//end providerOf()

	/**
	 * A subset is capped at twenty cards and keeps whole numbers as text.
	 *
	 * @return void
	 */
	public function testASubsetIsCappedAtTwentyCards(): void {
		$entry = (new FieldWidgetNormaliser())->apply(
			entry: [],
			source: ['widget' => 'choices', 'choiceOptions' => range(1, 25)]
		);

		$this->assertCount(20, $entry['choiceOptions']);
		$this->assertSame('1', $entry['choiceOptions'][0]);
		$this->assertSame('20', $entry['choiceOptions'][19]);
	}//end testASubsetIsCappedAtTwentyCards()

	/**
	 * `requiredMessage` is kept as text, like a label; anything else is
	 * dropped, and it never makes a field required (REQ-SMF-006, REQ-SMF-023).
	 *
	 * @return void
	 */
	public function testARequiredMessageIsKeptAsText(): void {
		$configs = $this->absenceConfigs(
			[
				'dateTo'     => ['required' => true, 'requiredMessage' => 'Kies de laatste dag dat Vera afwezig is'],
				'reasonKind' => ['requiredMessage' => ['Kies een reden']],
				'reason'     => ['requiredMessage' => 'Vertel ons waarom'],
			]
		);

		$this->assertSame('Kies de laatste dag dat Vera afwezig is', $configs['dateTo']['requiredMessage']);
		$this->assertTrue($configs['dateTo']['required']);
		$this->assertArrayNotHasKey('requiredMessage', $configs['reasonKind']);
		$this->assertSame('Vertel ons waarom', $configs['reason']['requiredMessage']);
		// `reason` is schema-required, so a create marks it required (REQ-SMF-023);
		// the words themselves never do: see testWordsAloneNeverRequireAField.
		$this->assertTrue($configs['reason']['required']);
	}//end testARequiredMessageIsKeptAsText()

	/**
	 * A declared flag reads as true for `true`, `'true'` and `1`, and as false
	 * for any other value.
	 *
	 * @return void
	 */
	public function testAFlagReadsAsTrueOnlyForTrueTextTrueOrOne(): void {
		$configs = $this->absenceConfigs(
			[
				'dateTo'     => ['visible' => 'true', 'disabled' => 1],
				'reasonKind' => ['visible' => 'yes', 'disabled' => 0],
			]
		);

		$this->assertTrue($configs['dateTo']['visible']);
		$this->assertTrue($configs['dateTo']['disabled']);
		$this->assertFalse($configs['reasonKind']['visible']);
		$this->assertFalse($configs['reasonKind']['disabled']);
	}//end testAFlagReadsAsTrueOnlyForTrueTextTrueOrOne()

	/**
	 * A step naming a field the action lacks is dropped, and its other
	 * fields go to the last step, before the review (REQ-SMF-020).
	 *
	 * @return void
	 */
	public function testStepsNamingUnknownFieldsAreDropped(): void {
		$action = $this->wooAction(
			[
				'steps' => [
					['id' => 'vraag', 'title' => 'Uw vraag', 'fields' => ['onderwerp', 'omschrijving']],
					['id' => 'betalen', 'title' => 'Betalen', 'fields' => ['periodeVan', 'iban']],
					['id' => 'controle', 'title' => 'Controleren en versturen', 'review' => true],
					['id' => 'tweede', 'title' => 'Dubbel', 'fields' => ['onderwerp']],
					'not a step',
				],
			]
		);

		$this->assertSame(['vraag', 'more', 'controle'], array_column($action['steps'], 'id'));
		$this->assertSame(['periodeVan'], $action['steps'][1]['fields']);
		$this->assertSame('', $action['steps'][1]['title']);
		$this->assertTrue($action['steps'][2]['review']);
	}//end testStepsNamingUnknownFieldsAreDropped()

	/**
	 * A step without an id gets one; a review that names fields, a step
	 * without fields and steps that keep no field leave a one-page form.
	 *
	 * @return void
	 */
	public function testMalformedStepsFallBackToOnePage(): void {
		$named = $this->wooAction(['steps' => [['title' => 'Uw vraag', 'fields' => ['onderwerp']], ['id' => 'more', 'fields' => ['omschrijving']]]]);
		$this->assertSame(['step-1', 'step-2', 'more'], array_column($named['steps'], 'id'));

		$none = $this->wooAction(
			[
				'steps' => [
					['id' => 'controle', 'review' => true, 'fields' => ['onderwerp']],
					['id' => 'leeg', 'fields' => []],
					['id' => 'raar', 'fields' => 'onderwerp'],
					['id' => 'onbekend', 'fields' => ['iban']],
				],
			]
		);
		$this->assertArrayNotHasKey('steps', $none);
	}//end testMalformedStepsFallBackToOnePage()

	/**
	 * `draft.retentionDays` is an integer clamped to 1 to 90; anything else
	 * drops the draft.
	 *
	 * @return void
	 */
	public function testDraftRetentionIsClampedTo1To90(): void {
		foreach ([[30, 30], [0, 1], [400, 90]] as [$declared, $kept]) {
			$action = $this->wooAction(['draft' => ['retentionDays' => $declared]]);
			$this->assertSame(['retentionDays' => $kept], $action['draft']);
		}

		$this->assertArrayNotHasKey('draft', $this->wooAction(['draft' => ['retentionDays' => '30']]));
		$this->assertArrayNotHasKey('draft', $this->wooAction(['draft' => true]));
	}//end testDraftRetentionIsClampedTo1To90()

	/**
	 * A confirmation keeps its title, body and next as text, and nothing else;
	 * without a title it goes.
	 *
	 * @return void
	 */
	public function testConfirmationKeepsOnlyText(): void {
		$action = $this->wooAction(
			[
				'confirmation' => [
					'title' => 'Wij hebben uw verzoek ontvangen',
					'body'  => 'Uw zaaknummer is {identifier}.',
					'next'  => ['<script>'],
					'html'  => '<b>x</b>',
				],
			]
		);
		$this->assertSame(
			['title' => 'Wij hebben uw verzoek ontvangen', 'body' => 'Uw zaaknummer is {identifier}.'],
			$action['confirmation']
		);
		$this->assertArrayNotHasKey('confirmation', $this->wooAction(['confirmation' => ['body' => 'Geen titel']]));
	}//end testConfirmationKeepsOnlyText()

	/**
	 * A summary keeps its template, label and phrases for the action's own
	 * fields; a placeholder for any other field drops it whole, and so does
	 * an update action (action-summary-sentence).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-sum-up-the-answers-in-one-sentence
	 */
	public function testASummaryNamesOnlyTheActionsOwnFields(): void {
		$create = $this->absenceAction(
			[
				'answerSummary' => [
					'label'    => 'U meldt',
					'template' => 'Uw kind is {dateFrom} {reason}.',
					'phrases'  => [
						'reason' => ['sick' => 'ziek', 'doctor' => ['<b>'], 'long' => str_repeat('x', 121)],
						'secret' => ['a' => 'b'],
					],
					'html'     => '<b>x</b>',
				],
			]
		);
		$this->assertSame(
			['template' => 'Uw kind is {dateFrom} {reason}.', 'label' => 'U meldt', 'phrases' => ['reason' => ['sick' => 'ziek']]],
			$create['answerSummary']
		);

		$this->assertArrayNotHasKey('answerSummary', $this->absenceAction(['answerSummary' => ['template' => '{reason} door {bsn}.']]), 'a placeholder for a field the action does not send drops the summary');
		$this->assertArrayNotHasKey('answerSummary', $this->absenceAction(['answerSummary' => ['template' => 'Geen antwoord erin.']]), 'a sentence without an answer is no summary');
		$this->assertArrayNotHasKey('answerSummary', $this->absenceAction(['type' => 'update', 'answerSummary' => ['template' => '{reason}.']]));
		$this->assertSame('Over {onderwerp}.', $this->wooAction(['answerSummary' => ['template' => 'Over {onderwerp}.']])['answerSummary']['template']);
	}//end testASummaryNamesOnlyTheActionsOwnFields()

	/**
	 * An app that still declares the sentence under `summary` (the object
	 * shape before decision 127) keeps it, moved to `answerSummary`; the
	 * object never stays under `summary`, which is now a string.
	 *
	 * @return void
	 */
	public function testTheOldObjectSummaryMovesToAnswerSummary(): void {
		$create = $this->absenceAction(['summary' => ['label' => 'U meldt', 'template' => 'Uw kind is {reason}.']]);

		$this->assertSame(['template' => 'Uw kind is {reason}.', 'label' => 'U meldt'], $create['answerSummary']);
		$this->assertArrayNotHasKey('summary', $create);

		$both = $this->absenceAction(
			[
				'summary'       => ['template' => 'Oud {reason}.'],
				'answerSummary' => ['template' => 'Nieuw {reason}.'],
			]
		);
		$this->assertSame('Nieuw {reason}.', $both['answerSummary']['template'], 'the new key wins');
		$this->assertArrayNotHasKey('summary', $both);
	}//end testTheOldObjectSummaryMovesToAnswerSummary()

	/**
	 * `summary` is one sentence for a start tile: a string of 1 to 200
	 * characters on a create or endpoint action; anything else is dropped.
	 *
	 * @return void
	 */
	public function testSummaryIsKeptUpTo200Characters(): void {
		$sentence = 'Bent u het niet eens met een besluit? Maak binnen zes weken bezwaar.';
		$this->assertSame($sentence, $this->wooAction(['summary' => '  ' . $sentence . ' '])['summary']);
		$this->assertSame(str_repeat('a', 200), $this->absenceAction(['summary' => str_repeat('a', 200)])['summary']);

		$this->assertArrayNotHasKey('summary', $this->absenceAction(['summary' => str_repeat('a', 201)]), 'over 200 characters is dropped');
		$this->assertArrayNotHasKey('summary', $this->absenceAction(['summary' => '   ']), 'an empty sentence is dropped');
		$this->assertArrayNotHasKey('summary', $this->absenceAction(['summary' => 42]));
		$this->assertArrayNotHasKey('summary', $this->absenceAction(['type' => 'update', 'summary' => 'Wijzig iets.']), 'an update action is no start tile');
	}//end testSummaryIsKeptUpTo200Characters()

	/**
	 * `audiences` keeps only audiences the provider serves; none left, or no
	 * served audiences known, drops the key.
	 *
	 * @return void
	 */
	public function testUnknownAudiencesAreDropped(): void {
		$served = ['servedAudiences' => ['citizen', 'business']];
		$this->assertSame(['citizen'], $this->wooAction(['audiences' => ['citizen', 'alien', 'citizen', 7]], $served)['audiences']);
		$this->assertArrayNotHasKey('audiences', $this->wooAction(['audiences' => ['alien']], $served));
		$this->assertArrayNotHasKey('audiences', $this->wooAction(['audiences' => 'citizen'], $served));
		$this->assertArrayNotHasKey('audiences', $this->wooAction(['audiences' => ['citizen']]), 'without the served audiences nothing can be checked');

		$out = (new PortalManifestNormaliser($this->schemaReader()))->normalise(['actions' => [], 'servedAudiences' => ['citizen']]);
		$this->assertArrayNotHasKey('servedAudiences', $out, 'the served audiences are input, never output');
	}//end testUnknownAudiencesAreDropped()

	/**
	 * Steps, draft and confirmation live on a create action and an endpoint
	 * action with fields; an update action loses them.
	 *
	 * @return void
	 */
	public function testOnlyCreateAndEndpointActionsRunInSteps(): void {
		$flow = [
			'steps'        => [['id' => 'een', 'title' => 'Een', 'fields' => ['reason']]],
			'confirmation' => ['title' => 'Ontvangen'],
		];
		$create = $this->absenceAction($flow);
		$this->assertSame(['een', 'more'], array_column($create['steps'], 'id'));
		$this->assertSame(['title' => 'Ontvangen'], $create['confirmation']);

		$update = $this->absenceAction(array_merge($flow, ['type' => 'update']));
		$this->assertArrayNotHasKey('steps', $update);
		$this->assertArrayNotHasKey('confirmation', $update);

		$plain = $this->wooAction(['fields' => [], 'steps' => $flow['steps']]);
		$this->assertArrayNotHasKey('steps', $plain, 'an endpoint action without fields has nothing to step through');
	}//end testOnlyCreateAndEndpointActionsRunInSteps()

	/**
	 * An endpoint action writes no schema, so its own `input` is the only way
	 * a field says it is a date; a known hint is kept, anything else dropped
	 * (endpoint-action-forms-keep-their-field-shape REQ-EAF-001).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-an-endpoint-action-may-declare-a-fields-input-req-eaf-001
	 */
	public function testAnEndpointActionKeepsTheInputItDeclares(): void {
		$action = $this->wooAction(
			[
				'fieldConfigs' => [
					'periodeVan'   => ['label' => 'Vanaf welke datum?', 'input' => 'date'],
					'omschrijving' => ['input' => 'colour'],
					'onderwerp'    => ['input' => ['date']],
				],
			]
		);

		$this->assertSame('date', $action['fieldConfigs']['periodeVan']['input']);
		$this->assertSame('Vanaf welke datum?', $action['fieldConfigs']['periodeVan']['label']);
		$this->assertArrayNotHasKey('input', $action['fieldConfigs']['omschrijving'], 'an unknown hint is dropped');
		$this->assertArrayNotHasKey('input', $action['fieldConfigs']['onderwerp'], 'a malformed hint is dropped');
	}//end testAnEndpointActionKeepsTheInputItDeclares()

	/**
	 * On a create action the schema's format still decides the input.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-an-endpoint-action-may-declare-a-fields-input-req-eaf-001
	 */
	public function testOnACreateActionTheSchemaDecidesTheInput(): void {
		$configs = $this->absenceConfigs(['reason' => ['input' => 'date'], 'dateFrom' => ['input' => 'number']]);

		$this->assertSame('date', $configs['dateFrom']['input'], 'the schema says date');
	}//end testOnACreateActionTheSchemaDecidesTheInput()

	/**
	 * dossiq's Woo endpoint action, normalised.
	 *
	 * @param array<string, mixed> $overrides Keys to declare.
	 * @param array<string, mixed> $contribution Contribution keys beside the action.
	 *
	 * @return array<string, mixed> The normalised action.
	 */
	private function wooAction(array $overrides, array $contribution = []): array {
		$out = (new PortalManifestNormaliser($this->schemaReader()))->normalise(
			$contribution + [
				'collections' => [],
				'actions'     => [
					array_merge(
						[
							'id'       => 'startWooVerzoek',
							'endpoint' => '/index.php/apps/dossiq/api/portal/woo-verzoek',
							'method'   => 'POST',
							'fields'   => ['onderwerp', 'omschrijving', 'periodeVan'],
						],
						$overrides
					),
				],
			]
		);

		return $out['actions'][0];
	}//end wooAction()

	/**
	 * learniq's absence create action, normalised.
	 *
	 * @param array<string, mixed> $overrides Keys to declare.
	 *
	 * @return array<string, mixed> The normalised action.
	 */
	private function absenceAction(array $overrides): array {
		$out = (new PortalManifestNormaliser($this->schemaReader()))->normalise(
			[
				'collections' => [],
				'actions'     => [
					array_merge(
						[
							'id'     => 'createExcuseRequest',
							'type'   => 'create',
							'schema' => 'excuse-request',
							'fields' => ['dateFrom', 'reason'],
						],
						$overrides
					),
				],
			]
		);

		return $out['actions'][0];
	}//end absenceAction()

	/**
	 * `prefill` survives only as `name` or `email`; any other source, or a
	 * value that is not a string, is dropped.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-start-from-the-signed-in-residents-name-or-e-mail-address
	 *
	 * @return void
	 */
	public function testAPrefillSourceIsKeptOnlyWhenKnown(): void {
		$configs = $this->absenceConfigs(
			[
				'reason'     => ['prefill' => 'name'],
				'reasonKind' => ['prefill' => 'email'],
				'dateFrom'   => ['prefill' => 'bsn'],
				'dateTo'     => ['prefill' => ['name']],
			]
		);

		$this->assertSame('name', $configs['reason']['prefill']);
		$this->assertSame('email', $configs['reasonKind']['prefill']);
		$this->assertArrayNotHasKey('prefill', $configs['dateFrom']);
		$this->assertArrayNotHasKey('prefill', $configs['dateTo']);
	}//end testAPrefillSourceIsKeptOnlyWhenKnown()

	/**
	 * The normalised field configs of learniq's absence action.
	 *
	 * @param array<string, array<string, mixed>> $fieldConfigs The declared field configs.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function absenceConfigs(array $fieldConfigs): array {
		$out = (new PortalManifestNormaliser($this->schemaReader()))->normalise(
			[
				'collections' => [],
				'actions'     => [
					[
						'id'           => 'createExcuseRequest',
						'type'         => 'create',
						'schema'       => 'excuse-request',
						'fields'       => ['dateFrom', 'dateTo', 'reason', 'reasonKind'],
						'fieldConfigs' => $fieldConfigs,
					],
				],
			]
		);

		return $out['actions'][0]['fieldConfigs'];
	}//end absenceConfigs()

	/**
	 * A schema reader that answers learniq's excuse-request schema.
	 *
	 * @return PortalSchemaReader
	 */
	private function schemaReader(): PortalSchemaReader {
		$reader = $this->createMock(PortalSchemaReader::class);
		$reader->method('readSchema')->willReturn(
			[
				'required'   => ['dateFrom', 'dateTo', 'reason', 'reasonKind'],
				'properties' => [
					'dateFrom'   => ['type' => 'string', 'format' => 'date'],
					'dateTo'     => ['type' => 'string', 'format' => 'date'],
					'reason'     => ['type' => 'string'],
					'reasonKind' => [
						'type' => 'string',
						'enum' => ['illness', 'medical-appointment', 'bereavement', 'religious', 'family', 'other'],
					],
					'learnerRef' => ['type' => 'string'],
				],
			]
		);
		return $reader;
	}//end schemaReader()
}//end class
