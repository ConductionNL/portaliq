<?php

/**
 * Tests for the writable set a citizen sees on their own case.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\CitizenWriteConfigNormaliser;
use OCA\Portaliq\Service\CaseRowMarker;
use OCA\Portaliq\Service\CaseTypeReader;
use OCA\Portaliq\Service\CitizenWritableSetResolver;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

/**
 * The portal keeps no writable list: everything here is read from the case
 * type, narrowed by the action's own whitelist, and everything fails closed.
 *
 * @covers \OCA\Portaliq\Service\CitizenWritableSetResolver
 * @uses   \OCA\Portaliq\Contribution\CitizenWriteConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\CaseFieldDisplayHints
 * @uses   \OCA\Portaliq\Service\CaseRowMarker
 * @uses   \OCA\Portaliq\Service\CaseStatusView
 *
 * @spec openspec/changes/what-the-citizen-may-write-on-their-own-case/specs/citizen-writes-on-their-own-case/spec.md
 */
class CitizenWritableSetResolverTest extends TestCase {
	private const CASE_ROW = [
		'omschrijving' => 'een dakkapel',
		'toelichting' => 'aan de achterzijde',
		'referentie' => 'Z-2026-1',
		'status' => 'ontvangen',
		'zaaktype' => 'type-1',
	];

	private const ACTION = [
		'id' => 'amend-request',
		'type' => 'update',
		'register' => 'zaken',
		'schema' => 'zaak',
		'fields' => ['omschrijving', 'toelichting'],
		'citizenWrite' => [
			'typeField' => 'zaaktype',
			'typeRegister' => 'zaken',
			'typeSchema' => 'zaaktype',
			'statusField' => 'status',
			'recordField' => 'portalWrites',
			'documentsField' => 'portalDocuments',
		],
	];

	/**
	 * Two fields flagged writable for the client audience are the only two
	 * that come back writable; everything else on the case reads closed.
	 */
	public function testOnlyTheDeclaredFieldsAreWritable(): void {
		$set = $this->resolve(caseType: $this->caseType());

		$this->assertSame(['omschrijving', 'toelichting'], $set['writable']);
		$this->assertTrue($set['fields']['omschrijving']['writable']);
		$this->assertTrue($set['fields']['toelichting']['writable']);
		// `referentie` carries no flag at all, so it is not in the set.
		$this->assertArrayNotHasKey('referentie', $set['fields']);
		$this->assertFalse($this->resolver()->isWritable(set: $set, field: 'referentie'));
	}//end testOnlyTheDeclaredFieldsAreWritable()

	/**
	 * A flag for another audience is not a flag for this one. The supplier
	 * entry never reaches a client session's writable set.
	 */
	public function testAFlagForAnotherAudienceIsNotWritable(): void {
		$caseType = $this->caseType();
		$caseType['portalWritable'][] = [
			'field' => 'toelichting',
			'audiences' => ['supplier'],
		];
		// The later entry wins for the same field, which is what makes this a
		// real test: the supplier-only flag must close it, not be ignored.
		$set = $this->resolve(caseType: $caseType);

		$this->assertSame(['omschrijving'], $set['writable']);
		$this->assertFalse($set['fields']['toelichting']['writable']);
		$this->assertNotSame('', $set['fields']['toelichting']['reason']);
	}//end testAFlagForAnotherAudienceIsNotWritable()

	/**
	 * A field the case type flags but the action does not whitelist stays out
	 * of the set: a case type can never widen what the contribution granted.
	 */
	public function testTheCaseTypeCannotWidenTheActionsWhitelist(): void {
		$caseType = $this->caseType();
		$caseType['portalWritable'][] = ['field' => 'status', 'audiences' => ['client']];

		$set = $this->resolve(caseType: $caseType);

		$this->assertNotContains('status', $set['writable']);
		$this->assertArrayNotHasKey('status', $set['fields']);
	}//end testTheCaseTypeCannotWidenTheActionsWhitelist()

	/**
	 * The window closes everything at once, with the case type's own sentence,
	 * even for a field whose own flag would still be open.
	 */
	public function testAClosedWindowClosesEveryFieldWithItsReason(): void {
		$caseType = $this->caseType();
		$caseType['portalAmendmentWindow'] = [
			'openStatuses' => ['ontvangen'],
			'closedReason' => 'De aanvraag is in behandeling genomen.',
		];
		$case = self::CASE_ROW;
		$case['status'] = 'in_behandeling';

		$set = $this->resolve(caseType: $caseType, case: $case);

		$this->assertSame([], $set['writable']);
		$this->assertFalse($set['window']['open']);
		$this->assertSame('De aanvraag is in behandeling genomen.', $set['window']['reason']);
		$this->assertSame('De aanvraag is in behandeling genomen.', $set['fields']['omschrijving']['reason']);
	}//end testAClosedWindowClosesEveryFieldWithItsReason()

	/**
	 * A field may close before the window does, and it says so in its own
	 * words rather than the window's.
	 */
	public function testAFieldClosesWithItsOwnSentence(): void {
		$caseType = $this->caseType();
		$caseType['portalWritable'][1] = [
			'field' => 'toelichting',
			'audiences' => ['client'],
			'openStatuses' => ['concept'],
			'closedReason' => 'De toelichting hoort bij de indiening en staat vast.',
		];

		$set = $this->resolve(caseType: $caseType);

		$this->assertSame(['omschrijving'], $set['writable']);
		$this->assertSame(
			'De toelichting hoort bij de indiening en staat vast.',
			$set['fields']['toelichting']['reason']
		);
	}//end testAFieldClosesWithItsOwnSentence()

	/**
	 * Every way the declaration can be missing fails closed: no case type, no
	 * `citizenWrite` on the action, and a malformed flag list.
	 */
	public function testEveryMissingDeclarationFailsClosed(): void {
		$withoutType = $this->resolve(caseType: null);
		$this->assertSame([], $withoutType['writable']);
		$this->assertFalse($withoutType['window']['open']);
		$this->assertFalse($withoutType['documents']['open']);
		$this->assertNotSame('', $withoutType['window']['reason']);

		$action = self::ACTION;
		unset($action['citizenWrite']);
		$withoutDeclaration = $this->resolve(caseType: $this->caseType(), action: $action);
		$this->assertSame([], $withoutDeclaration['writable']);
		$this->assertFalse($withoutDeclaration['window']['open']);

		$malformed = $this->caseType();
		$malformed['portalWritable'] = 'alles';
		$malformed['portalAmendmentWindow'] = 'altijd';
		$set = $this->resolve(caseType: $malformed);
		$this->assertSame([], $set['fields']);
		$this->assertFalse($set['window']['open']);
	}//end testEveryMissingDeclarationFailsClosed()

	/**
	 * Documents have their own window, so a case can stay open for an
	 * aanvulling after the answers themselves are fixed.
	 */
	public function testDocumentsHaveTheirOwnWindow(): void {
		$caseType = $this->caseType();
		$caseType['portalAmendmentWindow'] = ['openStatuses' => ['concept'], 'closedReason' => 'Vast.'];
		$caseType['portalDocumentWindow'] = ['openStatuses' => ['ontvangen'], 'closedReason' => 'Gesloten.'];

		$set = $this->resolve(caseType: $caseType);

		$this->assertFalse($set['window']['open']);
		$this->assertTrue($set['documents']['open']);
	}//end testDocumentsHaveTheirOwnWindow()

	/**
	 * The public status label is rendered exactly as the case app supplied it,
	 * and an unlabelled status yields nothing rather than a portal-invented
	 * word.
	 */
	public function testTheStatusLabelIsTheCaseAppsOwnOrNothing(): void {
		$set = $this->resolve(caseType: $this->caseType());
		$this->assertSame('ontvangen', $set['status']['value']);
		$this->assertSame('Wij hebben uw aanvraag ontvangen', $set['status']['label']);
		$this->assertSame('U hoort binnen acht weken van ons.', $set['status']['description']);

		$caseType = $this->caseType();
		unset($caseType['portalStatusLabels']);
		$unlabelled = $this->resolve(caseType: $caseType);
		$this->assertSame('ontvangen', $unlabelled['status']['value']);
		$this->assertSame('', $unlabelled['status']['label']);
		$this->assertSame('', $unlabelled['status']['description']);
	}//end testTheStatusLabelIsTheCaseAppsOwnOrNothing()

	/**
	 * The current status names its button and the next status is the one the
	 * case type lists after it (case-page-tasks-decision-dates-and-next-step).
	 */
	public function testTheCurrentStatusOffersItsActionAndNamesTheNextStep(): void {
		$caseType = $this->caseType();
		$caseType[CitizenWritableSetResolver::STATUS_LABELS_PROPERTY]['besluit'] = ['label' => 'Besluit'];
		$caseType[CitizenWritableSetResolver::STATUS_ACTIONS_PROPERTY] = [
			'ontvangen' => ['label' => 'Stuur de ontbrekende stukken', 'kind' => 'task', 'target' => 'aanvullen'],
		];

		$status = $this->resolve(caseType: $caseType)['status'];

		$this->assertSame(['label' => 'Stuur de ontbrekende stukken', 'kind' => 'task', 'target' => 'aanvullen'], $status['action']);
		$this->assertSame(['value' => 'besluit', 'label' => 'Besluit'], $status['next']);
	}//end testTheCurrentStatusOffersItsActionAndNamesTheNextStep()

	/**
	 * A status without an entry, or with a malformed one, shows no button.
	 */
	public function testAMissingOrMalformedActionOffersNoButton(): void {
		$none = $this->resolve(caseType: $this->caseType())['status'];
		$this->assertNull($none['action']);
		$this->assertNull($none['next'], 'the last status has no next step');

		foreach ([['label' => '', 'kind' => 'task', 'target' => 'x'], ['label' => 'Go', 'kind' => 'url', 'target' => 'x'], ['label' => 'Go', 'kind' => 'page', 'target' => ''], 'text'] as $entry) {
			$caseType = $this->caseType();
			$caseType[CitizenWritableSetResolver::STATUS_ACTIONS_PROPERTY] = ['ontvangen' => $entry];
			$this->assertNull($this->resolve(caseType: $caseType)['status']['action']);
		}
	}//end testAMissingOrMalformedActionOffersNoButton()

	/**
	 * A withdrawn case closes every window with the neutral sentence, not the
	 * case type's invitation to send more, and says it has ended.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/citizen-case-ended-shows-only-its-state/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-that-has-ended-offers-nothing-and-explains-nothing
	 */
	public function testAWithdrawnCaseHasEndedAndInvitesNothing(): void {
		$case = self::CASE_ROW;
		$case['status'] = 'in_behandeling';
		$case['withdrawnAt'] = '2026-10-02T20:00:24+00:00';

		$set = $this->resolve(caseType: $this->caseType(), case: $case);

		$neutral = 'This case is not open for changes from the portal.';
		$this->assertTrue($set['ended']);
		$this->assertSame([], $set['writable']);
		$this->assertSame(['open' => false, 'reason' => $neutral], $set['window']);
		$this->assertSame(['open' => false, 'reason' => $neutral], $set['documents']);
		$this->assertSame(['writable' => false, 'reason' => $neutral], $set['fields']['omschrijving']);
		$this->assertSame('', $set['status']['label'], 'the status words stay the case type\'s');
	}//end testAWithdrawnCaseHasEndedAndInvitesNothing()

	/**
	 * A case its collection marks closed has ended too, even in a status the
	 * case type still lists as open; without the marker it has not.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/citizen-case-ended-shows-only-its-state/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-that-has-ended-offers-nothing-and-explains-nothing
	 */
	public function testACaseTheCollectionMarksClosedHasEnded(): void {
		$case = self::CASE_ROW;
		$case['isFinalStatus'] = true;

		$closed = $this->resolver(caseType: $this->caseType())->resolve(
			action: self::ACTION,
			case: $case,
			audience: 'client',
			closedField: 'isFinalStatus'
		);
		$this->assertTrue($closed['ended']);
		$this->assertFalse($closed['window']['open']);
		$this->assertFalse($closed['documents']['open']);
		$this->assertSame([], $closed['writable']);

		$unmarked = $this->resolve(caseType: $this->caseType(), case: $case);
		$this->assertFalse($unmarked['ended']);
		$this->assertTrue($unmarked['window']['open']);
		$this->assertSame(['omschrijving', 'toelichting'], $unmarked['writable']);

		$running = $case;
		$running['isFinalStatus'] = false;
		$this->assertFalse((new CaseRowMarker())->hasEnded(row: $running, closedField: 'isFinalStatus'));
		$running['withdrawnAt'] = '';
		$this->assertFalse((new CaseRowMarker())->hasEnded(row: $running, closedField: ''));
	}//end testACaseTheCollectionMarksClosedHasEnded()

	/**
	 * A running case keeps the case type's own sentences.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/citizen-case-ended-shows-only-its-state/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-that-has-ended-offers-nothing-and-explains-nothing
	 */
	public function testARunningCaseKeepsTheCaseTypesSentences(): void {
		$case = self::CASE_ROW;
		$case['status'] = 'in_behandeling';

		$set = $this->resolve(caseType: $this->caseType(), case: $case);

		$this->assertFalse($set['ended']);
		$this->assertSame('De aanvraag is in behandeling genomen.', $set['window']['reason']);
		$this->assertSame('De zaak neemt geen stukken meer aan.', $set['documents']['reason']);
	}//end testARunningCaseKeepsTheCaseTypesSentences()

	/**
	 * A field the contribution marked personal carries the mark on its state,
	 * open or ended, and the mark changes nothing about who may write it.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/personal-data-left-untranslated/specs/site-chrome/spec.md#scenario-a-personal-field-of-a-contribution
	 */
	public function testAPersonalFieldCarriesItsMarkAndNothingMore(): void {
		$action = (new CitizenWriteConfigNormaliser())->normaliseAction(action: array_merge(
			self::ACTION,
			['citizenWrite' => self::ACTION['citizenWrite'] + ['fields' => ['toelichting' => ['personal' => true, 'format' => 'email']]]]
		));

		$open = $this->resolve(caseType: $this->caseType(), action: $action);
		$this->assertSame(['writable' => true, 'reason' => '', 'personal' => true, 'format' => 'email'], $open['fields']['toelichting']);
		$this->assertSame(['writable' => true, 'reason' => ''], $open['fields']['omschrijving']);
		$this->assertSame(['omschrijving', 'toelichting'], $open['writable']);

		$case = self::CASE_ROW;
		$case['withdrawnAt'] = '2026-10-02T20:00:24+00:00';
		$ended = $this->resolve(caseType: $this->caseType(), case: $case, action: $action);
		$neutral = 'This case is not open for changes from the portal.';
		$this->assertSame(['writable' => false, 'reason' => $neutral, 'personal' => true, 'format' => 'email'], $ended['fields']['toelichting']);
		$this->assertSame([], $ended['writable']);
	}//end testAPersonalFieldCarriesItsMarkAndNothingMore()

	/**
	 * A case type dossiq could ship today.
	 *
	 * @return array<string, mixed>
	 */
	private function caseType(): array {
		return [
			'id' => 'type-1',
			CitizenWritableSetResolver::WRITABLE_PROPERTY => [
				['field' => 'omschrijving', 'audiences' => ['client']],
				['field' => 'toelichting', 'audiences' => ['client']],
			],
			CitizenWritableSetResolver::WINDOW_PROPERTY => [
				'openStatuses' => ['ontvangen', 'aanvullen'],
				'closedReason' => 'De aanvraag is in behandeling genomen.',
			],
			CitizenWritableSetResolver::DOCUMENTS_PROPERTY => [
				'openStatuses' => ['ontvangen', 'aanvullen'],
				'closedReason' => 'De zaak neemt geen stukken meer aan.',
			],
			CitizenWritableSetResolver::STATUS_LABELS_PROPERTY => [
				'ontvangen' => [
					'label' => 'Wij hebben uw aanvraag ontvangen',
					'description' => 'U hoort binnen acht weken van ons.',
				],
			],
		];
	}//end caseType()

	/**
	 * Resolve one set against a fake case type reader.
	 *
	 * @param array<string, mixed>|null $caseType The case type the fake answers with.
	 * @param array<string, mixed>|null $case The case row.
	 * @param array<string, mixed>|null $action The matched action.
	 *
	 * @return array<string, mixed>
	 */
	private function resolve(?array $caseType, ?array $case = null, ?array $action = null): array {
		return $this->resolver(caseType: $caseType)->resolve(
			action: ($action ?? self::ACTION),
			case: ($case ?? self::CASE_ROW),
			audience: 'client'
		);
	}//end resolve()

	/**
	 * A resolver over a fake case type reader, because dossiq's declaration
	 * does not exist yet and the contract is what is under test.
	 *
	 * @param array<string, mixed>|null $caseType The case type the fake answers with.
	 */
	private function resolver(?array $caseType = null): CitizenWritableSetResolver {
		$reader = $this->createMock(CaseTypeReader::class);
		$reader->method('readCaseType')->willReturn($caseType);

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text) => $text);

		return new CitizenWritableSetResolver($reader, $l10n);
	}//end resolver()

	/**
	 * The declaration the resolver reads is the one the normaliser produced,
	 * not a shape invented by this test.
	 */
	public function testTheDeclarationUnderTestIsTheSanitisedOne(): void {
		$normalised = (new CitizenWriteConfigNormaliser())->normaliseAction(action: self::ACTION);

		$this->assertSame(self::ACTION['citizenWrite'], $normalised['citizenWrite']);
	}//end testTheDeclarationUnderTestIsTheSanitisedOne()


	/**
	 * An action without a `fields` whitelist grants no field, whatever the case type flags.
	 */
	public function testAnActionWithoutAWhitelistGrantsNothing(): void {
		$action = self::ACTION;
		unset($action['fields']);

		$set = $this->resolve(caseType: $this->caseType(), action: $action);

		$this->assertSame([], $set['fields']);
		$this->assertSame([], $set['writable']);
	}//end testAnActionWithoutAWhitelistGrantsNothing()

	/**
	 * A flag for another audience inside a closed window takes the window's sentence.
	 */
	public function testAForeignFlagInAClosedWindowTakesTheWindowsSentence(): void {
		$caseType = $this->caseType();
		$caseType[CitizenWritableSetResolver::WRITABLE_PROPERTY][1] = ['field' => 'toelichting', 'audiences' => ['supplier']];
		$case = self::CASE_ROW;
		$case['status'] = 'in_behandeling';

		$set = $this->resolve(caseType: $caseType, case: $case);

		$this->assertSame(['writable' => false, 'reason' => 'De aanvraag is in behandeling genomen.'], $set['fields']['toelichting']);
	}//end testAForeignFlagInAClosedWindowTakesTheWindowsSentence()

	/**
	 * A window declared without a sentence closes with the portal's own.
	 */
	public function testAWindowWithoutASentenceClosesWithThePortals(): void {
		$caseType = $this->caseType();
		unset($caseType[CitizenWritableSetResolver::DOCUMENTS_PROPERTY]['closedReason']);
		$case = self::CASE_ROW;
		$case['status'] = 'in_behandeling';

		$set = $this->resolve(caseType: $caseType, case: $case);

		$this->assertSame(['open' => false, 'reason' => 'This case is not open for changes from the portal.'], $set['documents']);
	}//end testAWindowWithoutASentenceClosesWithThePortals()
}//end class
