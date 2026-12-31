<?php

/**
 * Tests for PortalBlockNotes: a portal's note under a contributed block.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockNotes;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
class PortalBlockNotesTest extends TestCase {

	/**
	 * The Zuidwaard note keeps its words, its link and its English.
	 *
	 * @return void
	 */
	public function testANoteKeepsItsWordsLinkAndLanguages(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'app'          => 'planninq',
					'collection'   => 'clientInstallations',
					'title'        => ' Onderhoudscontract ',
					'text'         => 'Na de oplevering kun je kiezen voor Basis of Zeker.',
					'link'         => ['label' => 'Vergelijk Basis en Zeker', 'route' => '/onderhoudscontract'],
					'translations' => [
						'en'  => ['title' => 'Maintenance contract', 'text' => 'After the handover you can choose.', 'label' => 'Compare'],
						'x y' => ['title' => 'dropped'],
						'de'  => 'dropped',
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'collection'   => 'clientInstallations',
					'app'          => 'planninq',
					'title'        => 'Onderhoudscontract',
					'text'         => 'Na de oplevering kun je kiezen voor Basis of Zeker.',
					'label'        => 'Vergelijk Basis en Zeker',
					'route'        => '/onderhoudscontract',
					'translations' => [
						'en' => ['title' => 'Maintenance contract', 'text' => 'After the handover you can choose.', 'label' => 'Compare'],
					],
				],
			],
			actual: $notes,
		);
	}//end testANoteKeepsItsWordsLinkAndLanguages()

	/**
	 * A side-column note filled from the record keeps its figure, its rows
	 * and a well formed term; a note not filled from the record keeps its
	 * display (rows or terms) but no term.
	 *
	 * @return void
	 */
	public function testANoteFilledFromTheRecordKeepsItsTermFigureAndRows(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection'   => 'mijnZaken',
					'place'        => 'aside',
					'fromRecord'   => true,
					'title'        => 'Termijn',
					'figure'       => 'Dag {termDay} van {termDays}',
					'figureNote'   => 'uiterlijk {termUntil}',
					'text'         => '{termNote}',
					'term'         => ['from' => ['termStartsAt', 'startDate', 'bad field'], 'until' => 'deadline', 'endedField' => 'isFinalStatus'],
					'translations' => ['en' => ['title' => 'Term', 'figure' => 'Day {termDay} of {termDays}', 'text' => '{termNote}']],
				],
				[
					'collection' => 'mijnZaken',
					'place'      => 'aside',
					'fromRecord' => true,
					'display'    => 'rows',
					'text'       => '{viewer} | verzoeker (u)',
					'term'       => ['from' => 'startDate', 'until' => '../x'],
				],
				[
					'collection' => 'mijnZaken',
					'display'    => 'rows',
					'term'       => ['from' => 'startDate', 'until' => 'deadline'],
					'text'       => 'Not filled from the record: rows, but no term.',
				],
				[
					'collection' => 'mijnZaken',
					'place'      => 'aside',
					'display'    => 'terms',
					'text'       => "Naam | {viewer}\nUit de Basisregistratie Personen.",
				],
				[
					'collection' => 'mijnZaken',
					'display'    => 'zigzag',
					'text'       => 'An unknown display is dropped.',
				],
			],
		);

		$this->assertSame(
			expected: [
				'collection'   => 'mijnZaken',
				'title'        => 'Termijn',
				'text'         => '{termNote}',
				'figure'       => 'Dag {termDay} van {termDays}',
				'figureNote'   => 'uiterlijk {termUntil}',
				'place'        => 'aside',
				'fromRecord'   => true,
				'term'         => ['from' => ['termStartsAt', 'startDate'], 'until' => 'deadline', 'endedField' => 'isFinalStatus'],
				'translations' => ['en' => ['title' => 'Term', 'text' => '{termNote}', 'figure' => 'Day {termDay} of {termDays}']],
			],
			actual: $notes[0]
		);
		$filling = array_intersect_key($notes[1], array_flip(['fromRecord', 'display', 'term']));
		$this->assertSame(expected: ['display' => 'rows', 'fromRecord' => true], actual: $filling);
		// How the lines draw holds with or without a record; the term does not.
		$this->assertSame(expected: 'rows', actual: $notes[2]['display']);
		$this->assertArrayNotHasKey(key: 'term', array: $notes[2]);
		$this->assertArrayNotHasKey(key: 'fromRecord', array: $notes[3]);
		$this->assertSame(expected: 'terms', actual: $notes[3]['display']);
		$this->assertArrayNotHasKey(key: 'display', array: $notes[4]);
	}//end testANoteFilledFromTheRecordKeepsItsTermFigureAndRows()

	/**
	 * A note above its block may draw its rows as cards side by side
	 * (board commonground/PtCredentials "Eén keer bekijken").
	 *
	 * @return void
	 */
	public function testANoteAboveItsBlockKeepsTheCardsDisplay(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'app'        => 'keepiq',
					'collection' => 'credentialHandovers',
					'at'         => 'top',
					'display'    => 'cards',
					'text'       => "Eén keer bekijken | Je toont een gegeven één keer.\nKwijt of twijfel | Vraag rotatie aan.",
				],
			],
		);

		$this->assertCount(expectedCount: 1, haystack: $notes);
		$this->assertSame(expected: 'cards', actual: $notes[0]['display']);
		$this->assertSame(expected: 'top', actual: $notes[0]['at']);
		$this->assertArrayNotHasKey(key: 'place', array: $notes[0]);
	}//end testANoteAboveItsBlockKeepsTheCardsDisplay()

	/**
	 * A note without a collection or a text is left out; a link to another site loses its link.
	 *
	 * @return void
	 */
	public function testIllFormedNotesAndLinksAreLeftOut(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'clientInstallations'],
				['text' => 'No block named.'],
				['collection' => '../x', 'text' => 'A collection id is a name.'],
				'not a note',
				[
					'collection' => 'clientInstallations',
					'text'       => 'A note.',
					'link'       => ['label' => 'Elsewhere', 'route' => '//example.com/x'],
				],
				['collection' => 'clientProjects', 'text' => 'Plain.', 'link' => 'not a link', 'app' => 'Not An App'],
			],
		);

		$this->assertSame(
			expected: [
				['collection' => 'clientInstallations', 'text' => 'A note.'],
				['collection' => 'clientProjects', 'text' => 'Plain.'],
			],
			actual: $notes,
		);
	}//end testIllFormedNotesAndLinksAreLeftOut()

	/**
	 * A note that names whom the person acts for keeps its sentence for
	 * nobody, in each language, and only the placeholders it may bolden.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for
	 */
	public function testANoteNamingMandatesKeepsItsEmptyTextAndEmphasis(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection' => 'mijnZaken',
					'place' => 'aside',
					'title' => 'Machtigingen',
					'text' => 'U handelt ook namens {mandates}.',
					'emptyText' => 'Bepaal wie uw zaken mag inzien.',
					'emphasis' => ['mandates', 'secret', 'mandates', 7],
					'translations' => ['en' => ['text' => 'You also act on behalf of {mandates}.', 'emptyText' => 'Decide who may see your cases.']],
				],
				['collection' => 'mijnZaken', 'text' => 'Plain.', 'emphasis' => ['nothing'], 'emptyText' => ['not text']],
			],
		);

		$this->assertSame(expected: 'Bepaal wie uw zaken mag inzien.', actual: $notes[0]['emptyText']);
		$this->assertSame(expected: ['mandates'], actual: $notes[0]['emphasis']);
		$this->assertSame(expected: 'Decide who may see your cases.', actual: $notes[0]['translations']['en']['emptyText']);
		$this->assertSame(expected: ['collection' => 'mijnZaken', 'text' => 'Plain.'], actual: $notes[1]);
	}//end testANoteNamingMandatesKeepsItsEmptyTextAndEmphasis()

	/**
	 * A note for the card a collection's detailAction draws keeps `place:
	 * action` (board zuidwaard/PtInvoices); an unknown place is left out.
	 *
	 * @return void
	 */
	public function testANoteForTheActionCardKeepsItsPlace(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'app' => 'shillinq',
					'collection' => 'salesInvoices',
					'place' => 'action',
					'text' => 'Zuidwaard rekent geen kosten voor iDEAL.',
				],
				['collection' => 'salesInvoices', 'place' => 'header', 'text' => 'Elsewhere.'],
			],
		);

		$this->assertSame(
			expected: ['collection' => 'salesInvoices', 'app' => 'shillinq', 'text' => 'Zuidwaard rekent geen kosten voor iDEAL.', 'place' => 'action'],
			actual: $notes[0]
		);
		$this->assertArrayNotHasKey(key: 'place', array: $notes[1]);
	}//end testANoteForTheActionCardKeepsItsPlace()

	/**
	 * A note for the row of cards under the page keeps `place: foot` (board
	 * commonground/PtTickets: three cards under the ticket box).
	 *
	 * @return void
	 */
	public function testANoteForTheRowUnderThePageKeepsItsPlace(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'app'        => 'pipelinq',
					'collection' => 'clientRequests',
					'place'      => 'foot',
					'title'      => 'Zelf oplossen',
					'text'       => 'Een app aan- of uitzetten.',
				],
			],
		);

		$this->assertSame(expected: 'foot', actual: $notes[0]['place']);
		$this->assertSame(expected: 'Zelf oplossen', actual: $notes[0]['title']);
	}//end testANoteForTheRowUnderThePageKeepsItsPlace()

	/**
	 * A person note keeps its display, and a label without a route names the
	 * button that opens a call to action when the note names a well-formed
	 * action (board kvk/PtStatus "Behandeld door").
	 *
	 * @return void
	 */
	public function testAPersonNoteKeepsItsDisplayAndAction(): void {
		$notes = new PortalBlockNotes();
		$one   = $notes->project(
			notes: [
				[
					'collection' => 'mijnZaken',
					'place'      => 'aside',
					'fromRecord' => true,
					'display'    => 'person',
					'text'       => '{assigneePublicName} | {assignedGroupPublicName}',
					'link'       => ['label' => 'Vraag stellen'],
					'action'     => 'replyToMessage',
				],
			]
		)[0];
		$this->assertSame(expected: 'person', actual: $one['display']);
		$this->assertSame(expected: 'Vraag stellen', actual: $one['label']);
		$this->assertSame(expected: 'replyToMessage', actual: $one['action']);
		$this->assertArrayNotHasKey(key: 'route', array: $one);

		$bad = $notes->project(
			notes: [['collection' => 'x', 'text' => 'y', 'link' => ['label' => 'Ga'], 'action' => 'not an action']]
		)[0];
		$this->assertArrayNotHasKey(key: 'action', array: $bad);
		$this->assertArrayNotHasKey(key: 'label', array: $bad);

		$linked = $notes->project(
			notes: [['collection' => 'x', 'text' => 'y', 'link' => ['label' => 'Ga', 'route' => '/mijn'], 'action' => 'replyToMessage']]
		)[0];
		$this->assertSame(expected: '/mijn', actual: $linked['route']);
		$this->assertArrayNotHasKey(key: 'action', array: $linked);
	}//end testAPersonNoteKeepsItsDisplayAndAction()

	/**
	 * A note filled from the record keeps `figureDisplay: bar`; any other
	 * value, or the key on a note not filled from the record, is dropped
	 * (board kvk/PtStatus Termijn).
	 *
	 * @return void
	 */
	public function testABarFigureIsKeptOnARecordNote(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'x', 'text' => 'y', 'fromRecord' => true, 'figure' => 'Dag {termDay}', 'figureDisplay' => 'bar'],
				['collection' => 'x', 'text' => 'y', 'fromRecord' => true, 'figureDisplay' => 'huge'],
				['collection' => 'x', 'text' => 'y', 'figureDisplay' => 'bar'],
			]
		);
		$this->assertSame(expected: 'bar', actual: $notes[0]['figureDisplay']);
		$this->assertArrayNotHasKey(key: 'figureDisplay', array: $notes[1]);
		$this->assertArrayNotHasKey(key: 'figureDisplay', array: $notes[2]);
	}//end testABarFigureIsKeptOnARecordNote()

	/**
	 * `tone: tint` is kept with or without a record; any other value is
	 * dropped, so a note is plain unless it asks for the tint (board
	 * kvk/PtStatus "Wat andere organisaties nu doen").
	 *
	 * @return void
	 */
	public function testATintToneIsKept(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'x', 'text' => 'y', 'place' => 'aside', 'tone' => 'tint'],
				['collection' => 'x', 'text' => 'y', 'fromRecord' => true, 'tone' => 'tint'],
				['collection' => 'x', 'text' => 'y', 'tone' => 'loud'],
				['collection' => 'x', 'text' => 'y', 'tone' => 'plain'],
			]
		);
		$this->assertSame(expected: 'tint', actual: $notes[0]['tone']);
		$this->assertSame(expected: 'tint', actual: $notes[1]['tone']);
		$this->assertArrayNotHasKey(key: 'tone', array: $notes[2]);
		$this->assertArrayNotHasKey(key: 'tone', array: $notes[3]);
	}//end testATintToneIsKept()

	/**
	 * `tone: inverse` is kept as well (board conduction/PtTickets "Storing?
	 * Bel direct.": a card on the primary colour with an accent button).
	 *
	 * @return void
	 */
	public function testAnInverseToneIsKept(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection' => 'x', 'text' => 'y', 'place' => 'aside', 'tone' => 'inverse', 'action' => 'createRequest',
					'link' => ['label' => 'Meld een storing'],
				],
			]
		);
		$this->assertSame(expected: 'inverse', actual: $notes[0]['tone']);
	}//end testAnInverseToneIsKept()

	/**
	 * A note's `icon` is kept when it is a Material Design Icons name, and
	 * dropped otherwise (board conduction/PtTickets: the alert tile).
	 *
	 * @return void
	 */
	public function testAnIconNameIsKept(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'x', 'text' => 'y', 'place' => 'aside', 'tone' => 'inverse', 'icon' => 'Alert'],
				['collection' => 'x', 'text' => 'y', 'icon' => '<svg onload=x>'],
				['collection' => 'x', 'text' => 'y', 'icon' => ['Alert']],
			]
		);
		$this->assertSame(expected: 'Alert', actual: $notes[0]['icon']);
		$this->assertArrayNotHasKey(key: 'icon', array: $notes[1]);
		$this->assertArrayNotHasKey(key: 'icon', array: $notes[2]);
	}//end testAnIconNameIsKept()

	/**
	 * A note's `chip` keeps the app, collection and field it names, and is
	 * dropped when one of them is not a plain name (board conduction/PtTickets:
	 * "SLA Plus" beside "Je afspraken").
	 *
	 * @return void
	 */
	public function testAChipKeepsOnlyPlainNames(): void {
		$chip  = ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'supportTier'];
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'x', 'text' => 'y', 'place' => 'aside', 'chip' => $chip + ['value' => 'SLA Plus']],
				['collection' => 'x', 'text' => 'y', 'chip' => ['app' => 'stackiq', 'collection' => 'clientEnvironments', 'field' => 'a.b']],
				['collection' => 'x', 'text' => 'y', 'chip' => ['app' => '../x', 'collection' => 'c', 'field' => 'f']],
				['collection' => 'x', 'text' => 'y', 'chip' => 'SLA Plus'],
			]
		);
		$this->assertSame(expected: $chip, actual: $notes[0]['chip']);
		$this->assertArrayNotHasKey(key: 'chip', array: $notes[1]);
		$this->assertArrayNotHasKey(key: 'chip', array: $notes[2]);
		$this->assertArrayNotHasKey(key: 'chip', array: $notes[3]);
	}//end testAChipKeepsOnlyPlainNames()

	/**
	 * No notes, or something else than a list, gives none; at most MAX (24) are kept.
	 *
	 * @return void
	 */
	public function testNoneOrTooMany(): void {
		$notes = new PortalBlockNotes();
		$this->assertSame(expected: [], actual: $notes->project(notes: null));
		$this->assertSame(expected: [], actual: $notes->project(notes: ['a' => ['collection' => 'x', 'text' => 'y']]));
		$many = array_fill(start_index: 0, count: 30, value: ['collection' => 'x', 'text' => 'y']);
		$this->assertCount(expectedCount: PortalBlockNotes::MAX, haystack: $notes->project(notes: $many));
	}//end testNoneOrTooMany()

	/**
	 * The shell serves the portal's notes to the site.
	 *
	 * @return void
	 */
	public function testTheShellServesTheNotes(): void {
		$shell = (new PortalShell())->project(
			portal: ['blockNotes' => [['collection' => 'clientInstallations', 'text' => 'A note.']]],
		);
		$this->assertSame(expected: [['collection' => 'clientInstallations', 'text' => 'A note.']], actual: $shell['blockNotes']);
		$this->assertSame(expected: [], actual: (new PortalShell())->project(portal: [])['blockNotes']);
	}//end testTheShellServesTheNotes()

	/**
	 * A side note may stand above the blocks placed there.
	 *
	 * @return void
	 */
	public function testASideNoteMayStandAtTheTop(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'zaken', 'place' => 'aside', 'at' => 'top', 'text' => 'Termijn.'],
				['collection' => 'zaken', 'place' => 'aside', 'at' => 'bottom', 'text' => 'Afspraak.'],
			],
		);

		$this->assertSame(expected: 'top', actual: $notes[0]['at']);
		$this->assertSame(expected: 'aside', actual: $notes[0]['place']);
		$this->assertArrayNotHasKey(key: 'at', array: $notes[1]);
	}//end testASideNoteMayStandAtTheTop()

	/**
	 * A note may draw inside its block's card (`in: card`, board
	 * conduction/PtEnvironment "Opslag" in the Kerngegevens card); any other
	 * value is dropped, so the note stands under its block.
	 *
	 * @return void
	 */
	public function testANoteMayDrawInsideItsBlockCard(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['app' => 'stackiq', 'collection' => 'clientEnvironments', 'in' => 'card', 'text' => 'Opslag.'],
				['app' => 'stackiq', 'collection' => 'clientEnvironments', 'in' => 'aside', 'text' => 'Under.'],
			],
		);

		$this->assertSame(expected: 'card', actual: $notes[0]['in']);
		$this->assertArrayNotHasKey(key: 'in', array: $notes[1]);
	}//end testANoteMayDrawInsideItsBlockCard()
	/**
	 * The client portals' ticket list carries its side column (boards
	 * conduction/PtTickets and commonground/PtTickets): the agreements as
	 * rows, on Mijn Conduction this month's figures as terms, then the outage
	 * card whose button opens the new-ticket form.
	 *
	 * @return void
	 */
	public function testTheClientPortalsPutTheirTicketSideColumnBesideTheList(): void {
		// Mijn-commonground stands its three cards in a row under the list (board
		// commonground/PtTickets, notes-in-a-row-under-the-page).
		$places = ['mijn-conduction' => 'aside', 'mijn-commonground' => 'foot'];
		foreach (['mijn-conduction' => 'Je afspraken', 'mijn-commonground' => 'Reactietijden deze maand'] as $site => $agreements) {
			$file  = json_decode((string) file_get_contents(__DIR__.'/../../../../lib/Settings/sites/'.$site.'.json'), true);
			$notes = array_values(
				array_filter(
					(new PortalBlockNotes())->project(notes: $file['portal']['blockNotes']),
					static fn (array $note): bool => $note['collection'] === 'clientRequests'
				)
			);

			// Mijn-conduction adds 'Deze maand', counted over the tickets (aside-note-counts),
			// and the outage card; mijn-commonground adds 'Storingen en onderhoud' with the live
			// state and 'Zelf oplossen', its outage button stands in the page head (board
			// commonground/PtTickets has no outage card).
			$this->assertCount(expectedCount: 3, haystack: $notes, message: $site);
			foreach ($notes as $note) {
				$this->assertSame(
					expected: ['pipelinq', 'clientRequests', 'collection', $places[$site]],
					actual: [$note['app'], $note['collection'], $note['type'], $note['place']],
					message: $site,
				);
				$this->assertArrayHasKey(key: 'en', array: $note['translations'], message: $site);
				$this->assertDoesNotMatchRegularExpression(pattern: '/\b(u|uw)\b/i', string: $note['text'], message: $site);
			}

			$agreed = array_values(array_filter($notes, static fn (array $note): bool => $note['title'] === $agreements));
			$this->assertSame(expected: 'rows', actual: ($agreed[0]['display'] ?? null), message: $site);
			$outages = array_values(array_filter($notes, static fn (array $note): bool => ($note['action'] ?? '') === 'createRequest'));
			if ($site === 'mijn-commonground') {
				$this->assertCount(expectedCount: 0, haystack: $outages, message: $site);
			}

			if ($site === 'mijn-conduction') {
				$this->assertCount(expectedCount: 1, haystack: $outages, message: $site);
				$this->assertSame(expected: 'Report an outage', actual: $outages[0]['translations']['en']['label'], message: $site);
				$this->assertSame(expected: 'inverse', actual: $outages[0]['tone'], message: $site);
				$this->assertSame(expected: 'Alert', actual: $outages[0]['icon'], message: $site);
				$this->assertSame(expected: ['Deze maand', 'terms'], actual: [$notes[1]['title'], $notes[1]['display']], message: $site);
				// Board conduction/PtTickets: 'Lees de volledige SLA' under the agreements.
				$sla = [$notes[0]['label'], $notes[0]['route']];
				$this->assertSame(expected: ['Lees de volledige SLA', '/mijn/pipelinq/contracts'], actual: $sla, message: $site);
				$this->assertSame(expected: 'Read the full SLA', actual: $notes[0]['translations']['en']['label'], message: $site);
				$this->assertSame(expected: ['reported', 'resolved', 'replyTime', 'satisfaction'], actual: array_keys($notes[1]['counts']), message: $site);
				// Board conduction/PtTickets: 'Oplossing P1 < 8 uur' and 'Oplossing P2 < 2 dagen' are
				// measured from occurredAt to resolvedAt per priority, each with its meter.
				$counts = $notes[0]['counts'];
				$this->assertSame(expected: ['replyTime', 'onTime', 'p1Time', 'p1OnTime', 'p2Time', 'p2OnTime'], actual: array_keys($counts), message: $site);
				$this->assertSame(expected: ['field' => 'priority', 'in' => ['urgent']], actual: $counts['p1OnTime']['where'], message: $site);
				$this->assertSame(expected: ['from' => 'occurredAt', 'to' => 'resolvedAt', 'minutes' => 480], actual: $counts['p1OnTime']['within'], message: $site);
				$this->assertSame(expected: ['from' => 'occurredAt', 'to' => 'resolvedAt', 'minutes' => 2880], actual: $counts['p2OnTime']['within'], message: $site);
				$this->assertStringContainsString(needle: 'Oplossing P2 | < 2 dagen | Gemiddeld {p2Time} deze maand | {p2OnTime}', haystack: $notes[0]['text'], message: $site);
			}
		}
	}//end testTheClientPortalsPutTheirTicketSideColumnBesideTheList()

	/**
	 * Mijn commonground.nu's access details carry their side column (board
	 * commonground/PtCredentials): who may view with a link to the roles, and
	 * the administrator account on the tint. How it works stands above the
	 * list as three cards across the column, as the board draws it.
	 *
	 * @return void
	 */
	public function testMijnCommongroundPutsTheCredentialsSideColumnBesideTheList(): void {
		$file  = json_decode((string) file_get_contents(__DIR__.'/../../../../lib/Settings/sites/mijn-commonground.json'), true);
		$notes = array_values(
			array_filter(
				(new PortalBlockNotes())->project(notes: $file['portal']['blockNotes']),
				static fn (array $note): bool => $note['collection'] === 'credentialHandovers'
					&& ($note['place'] ?? '') === 'aside'
					&& isset($note['whenRecord']) === false
			)
		);

		$this->assertCount(expectedCount: 2, haystack: $notes);
		foreach ($notes as $note) {
			$this->assertSame(
				expected: ['keepiq', 'credentialHandovers', 'collection', 'aside'],
				actual: [$note['app'], $note['collection'], $note['type'], $note['place']],
			);
			$this->assertArrayHasKey(key: 'en', array: $note['translations']);
			$this->assertDoesNotMatchRegularExpression(pattern: '/\b(u|uw)\b/i', string: $note['text']);
		}

		$this->assertStringContainsString(needle: '(/gebruikers-en-groepen)', haystack: $notes[0]['text']);
		$this->assertSame(expected: 'tint', actual: $notes[1]['tone']);

		$cards = array_values(
			array_filter(
				(new PortalBlockNotes())->project(notes: $file['portal']['blockNotes']),
				static fn (array $note): bool => $note['collection'] === 'credentialHandovers' && ($note['display'] ?? '') === 'cards'
			)
		);
		$this->assertCount(expectedCount: 1, haystack: $cards);
		$this->assertSame(expected: 'top', actual: $cards[0]['at']);
		$this->assertArrayNotHasKey(key: 'place', array: $cards[0]);
		$this->assertSame(expected: 3, actual: substr_count($cards[0]['text'], ' | '));
		$this->assertStringStartsWith(prefix: 'Eén keer bekijken | ', string: $cards[0]['text']);
	}//end testMijnCommongroundPutsTheCredentialsSideColumnBesideTheList()

	/**
	 * Mijn commonground.nu's done step (board commonground/PtCredentialDone):
	 * "Opgeslagen en bevestigd", "Wat er nu gebeurt" and "Goed om te weten"
	 * are filled from the open handover and drawn only once it is confirmed,
	 * in Dutch and English, with no word for "u" (credential-done-step).
	 *
	 * @return void
	 */
	public function testMijnCommongroundDrawsTheDoneStepOnlyOnAConfirmedHandover(): void {
		$file  = json_decode((string) file_get_contents(__DIR__.'/../../../../lib/Settings/sites/mijn-commonground.json'), true);
		$notes = array_values(
			array_filter(
				(new PortalBlockNotes())->project(notes: $file['portal']['blockNotes']),
				static fn (array $note): bool => $note['collection'] === 'credentialHandovers' && isset($note['whenRecord']) === true
			)
		);

		$this->assertSame(
			expected: ['Opgeslagen en bevestigd', 'Wat er nu gebeurt', 'Nog één gegeven staat klaar', 'Goed om te weten'],
			actual: array_column($notes, 'title')
		);
		foreach ($notes as $note) {
			$this->assertTrue(condition: $note['fromRecord']);
			$this->assertSame(expected: ['field' => 'status', 'in' => ['confirmed']], actual: $note['whenRecord']);
			$this->assertArrayHasKey(key: 'en', array: $note['translations']);
			$this->assertDoesNotMatchRegularExpression(pattern: '/\b(u|uw)\b/i', string: $note['text']);
		}

		$this->assertStringContainsString(needle: 'Het platform ziet | deze twee regels, niets meer', haystack: $notes[0]['text']);
		$this->assertStringContainsString(needle: '{confirmedByName}', haystack: $notes[0]['text']);
		$this->assertSame(expected: 'aside', actual: $notes[3]['place']);
		$this->assertSame(expected: ['field' => 'status', 'in' => ['sent']], actual: $notes[2]['fromRow']);
	}//end testMijnCommongroundDrawsTheDoneStepOnlyOnAConfirmedHandover()

	/**
	 * Mijn Conduction's done step (board conduction/PtCredentialDone): the same
	 * four notes as mijn-commonground's, drawn only on a confirmed handover, with
	 * Conduction named as who sees the two lines and who never asks for a key
	 * back, in Dutch and English, with no word for "u".
	 *
	 * @return void
	 *
	 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md
	 */
	public function testMijnConductionDrawsTheDoneStepOnlyOnAConfirmedHandover(): void {
		$file  = json_decode((string) file_get_contents(__DIR__.'/../../../../lib/Settings/sites/mijn-conduction.json'), true);
		$notes = array_values(
			array_filter(
				(new PortalBlockNotes())->project(notes: $file['portal']['blockNotes']),
				static fn (array $note): bool => $note['collection'] === 'credentialHandovers' && isset($note['whenRecord']) === true
			)
		);

		$this->assertSame(
			expected: ['Opgeslagen en bevestigd', 'Wat er nu gebeurt', 'Nog één gegeven staat klaar', 'Goed om te weten'],
			actual: array_column($notes, 'title')
		);
		foreach ($notes as $note) {
			$this->assertTrue(condition: $note['fromRecord']);
			$this->assertSame(expected: ['field' => 'status', 'in' => ['confirmed']], actual: $note['whenRecord']);
			$this->assertArrayHasKey(key: 'en', array: $note['translations']);
			$this->assertDoesNotMatchRegularExpression(pattern: '/\b(u|uw)\b/i', string: $note['text']);
			$this->assertStringNotContainsString(needle: 'platform', haystack: $note['text'].' '.$note['translations']['en']['text']);
		}

		$this->assertStringContainsString(needle: 'Conduction ziet | deze twee regels, niets meer', haystack: $notes[0]['text']);
		$this->assertStringContainsString(needle: '{confirmedByName}', haystack: $notes[0]['text']);
		$this->assertStringContainsString(needle: 'het volgende onderhoudsvenster', haystack: $notes[1]['text']);
		$this->assertSame(expected: ['field' => 'status', 'in' => ['sent']], actual: $notes[2]['fromRow']);
		$this->assertSame(expected: 'aside', actual: $notes[3]['place']);
		$this->assertStringContainsString(needle: 'Conduction vraagt je nooit', haystack: $notes[3]['text']);

		$heads = array_values(
			array_filter(
				$file['portal']['recordHeads'],
				static fn (array $head): bool => ($head['collection'] ?? '') === 'credentialHandovers'
			)
		);
		$this->assertCount(expectedCount: 1, haystack: $heads);
		$this->assertSame(expected: 'Toegangsgegeven · {environmentLabel}', actual: $heads[0]['eyebrow']);
		$this->assertSame(expected: ['Omgeving', 'Toegangsgegevens'], actual: array_column($heads[0]['trail'], 'label'));
	}//end testMijnConductionDrawsTheDoneStepOnlyOnAConfirmedHandover()


	/**
	 * Mijn Conduction's access details carry the same side column (board
	 * conduction/PtCredentials), with Conduction named as who sees the log and
	 * the roles changed under Team. Only the side column of the list is counted:
	 * the notes above the list and those of the done step are not in it.
	 *
	 * @return void
	 */
	public function testMijnConductionPutsTheCredentialsSideColumnBesideTheList(): void {
		$file  = json_decode((string) file_get_contents(__DIR__.'/../../../../lib/Settings/sites/mijn-conduction.json'), true);
		$notes = array_values(
			array_filter(
				(new PortalBlockNotes())->project(notes: $file['portal']['blockNotes']),
				static fn (array $note): bool => $note['collection'] === 'credentialHandovers'
					&& ($note['place'] ?? '') === 'aside'
					&& isset($note['whenRecord']) === false
			)
		);

		$this->assertCount(expectedCount: 3, haystack: $notes);
		foreach ($notes as $note) {
			$this->assertSame(
				expected: ['keepiq', 'credentialHandovers', 'collection', 'aside'],
				actual: [$note['app'], $note['collection'], $note['type'], $note['place']],
			);
			$this->assertArrayHasKey(key: 'en', array: $note['translations']);
			$this->assertDoesNotMatchRegularExpression(pattern: '/\b(u|uw)\b/i', string: $note['text']);
		}

		$this->assertSame(expected: ['Zo werkt het', 'rows', 'top'], actual: [$notes[0]['title'], $notes[0]['display'], $notes[0]['at']]);
		$this->assertStringContainsString(needle: 'Wat Conduction ziet', haystack: $notes[0]['text']);
		$this->assertStringContainsString(needle: '(/team)', haystack: $notes[1]['text']);
		$this->assertSame(expected: 'tint', actual: $notes[2]['tone']);
		$this->assertSame(
			expected: 'Omgeving · {organisationName}',
			actual: $file['portal']['pageHeads']['keepiq:credentialHandovers']['eyebrow'],
		);
	}//end testMijnConductionPutsTheCredentialsSideColumnBesideTheList()


	/**
	 * A side-column note may draw a live widget (board commonground/PtTickets
	 * "Storingen en onderhoud"): a public key and plain props are kept, a
	 * note with only a widget stands, anything else in it is dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
	 */
	public function testAnAsideNoteKeepsAPublicWidgetWithPlainProps(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection' => 'clientRequests',
					'place'      => 'aside',
					'title'      => 'Storingen en onderhoud',
					'widget'     => [
						'widgetKey' => 'nlOwnHealth',
						'props'     => [
							'app'         => 'stackiq',
							'summaryOnly' => true,
							'limit'       => 3,
							'nested'      => ['dropped'],
							'bad name'    => 'dropped',
						],
					],
				],
				['collection' => 'clientRequests', 'widget' => ['widgetKey' => 'mijnCases']],
				['collection' => 'clientRequests', 'widget' => ['nlOwnHealth']],
			],
		);

		$this->assertSame(
			expected: [
				[
					'collection' => 'clientRequests',
					'title'      => 'Storingen en onderhoud',
					'place'      => 'aside',
					'widget'     => [
						'widgetKey' => 'nlOwnHealth',
						'props'     => ['app' => 'stackiq', 'summaryOnly' => true, 'limit' => 3],
					],
				],
			],
			actual: $notes
		);
	}//end testAnAsideNoteKeepsAPublicWidgetWithPlainProps()


	/**
	 * A widget prop may be a list of plain entries (board
	 * commonground/PtInvoices "Je contract": the facts of nlOwnFacts with a
	 * label per language and a render, and words per value per language);
	 * deeper values, lists and odd entries are dropped, and at most twelve
	 * entries are kept.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-a-live-widget
	 */
	public function testAWidgetPropMayBeAListOfPlainEntries(): void {
		$many  = array_fill(0, 20, ['field' => 'title']);
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection' => 'salesInvoices',
					'place'      => 'aside',
					'title'      => 'Je contract',
					'widget'     => [
						'widgetKey' => 'nlOwnFacts',
						'props'     => [
							'collection' => 'clientContracts',
							'fields'     => [
								[
									'field'  => 'startDate',
									'label'  => 'Sinds',
									'labels' => ['en' => 'Since', 'bad key' => 'x', 'fr' => ['deep']],
									'render' => 'date',
									'deep'   => [['x']],
								],
								[
									'field'                 => 'billingInterval',
									'valueLabels'           => ['monthly' => 'per maand'],
									'valueLabelsByLanguage' => [
										'en'    => ['monthly' => 'monthly', 'deeper' => ['x' => 'y']],
										'de'    => ['list'],
										'fr'    => [],
										'nl'    => ['bad key' => 'x'],
									],
								],
								'not an entry',
								['bad key' => 'x'],
							],
							'many'       => $many,
						],
					],
				],
			],
		);

		$props = $notes[0]['widget']['props'];
		$this->assertSame(
			expected: [
				[
					'field'  => 'startDate',
					'label'  => 'Sinds',
					'labels' => ['en' => 'Since'],
					'render' => 'date',
				],
				[
					'field'                 => 'billingInterval',
					'valueLabels'           => ['monthly' => 'per maand'],
					'valueLabelsByLanguage' => ['en' => ['monthly' => 'monthly']],
				],
			],
			actual: $props['fields']
		);
		$this->assertCount(expectedCount: 12, haystack: $props['many']);
		$this->assertSame(expected: 'clientContracts', actual: $props['collection']);
	}//end testAWidgetPropMayBeAListOfPlainEntries()


	/**
	 * A side-column note may draw several live widgets in order (board
	 * commonground/PtTickets "Storingen en onderhoud": the environment's
	 * state, then the next planned maintenance): the first three entries,
	 * ill-formed ones among them dropped (as noteWidgetsOf in the browser).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-draw-several-live-widgets
	 */
	public function testAnAsideNoteKeepsAListOfAtMostThreeWidgets(): void {
		$health = ['widgetKey' => 'nlOwnHealth', 'props' => ['summaryOnly' => true]];
		$next   = ['widgetKey' => 'nlOwnMaintenance', 'props' => ['app' => 'stackiq']];
		$notes  = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection' => 'clientRequests',
					'place'      => 'aside',
					'title'      => 'Storingen en onderhoud',
					'widget'     => [$health, ['widgetKey' => 'mijnCases'], $next, $health, $next],
				],
			],
		);

		$this->assertSame(
			expected: [
				['widgetKey' => 'nlOwnHealth', 'props' => ['summaryOnly' => true]],
				['widgetKey' => 'nlOwnMaintenance', 'props' => ['app' => 'stackiq']],
			],
			actual: $notes[0]['widget']
		);
	}//end testAnAsideNoteKeepsAListOfAtMostThreeWidgets()

	/**
	 * A side-column note keeps its well-formed counts; a malformed count is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-count-the-rows-of-its-collection
	 */
	public function testANoteKeepsItsWellFormedCounts(): void {
		$notes = (new PortalBlockNotes())->project(
			[
				[
					'collection' => 'clientRequests',
					'place'      => 'aside',
					'display'    => 'terms',
					'title'      => 'Deze maand',
					'text'       => "Gemeld | {reported}\nOpgelost | {resolved}",
					'counts'     => [
						'reported'  => ['since' => ['field' => 'occurredAt', 'period' => 'month']],
						'resolved'  => [
							'where' => ['field' => 'status', 'in' => ['resolved', 'closed']],
							'since' => ['field' => 'occurredAt', 'period' => 'month'],
						],
						'yearly'    => ['since' => ['field' => 'occurredAt', 'period' => 'year']],
						'bad name'  => [],
						'emptyIn'   => ['where' => ['field' => 'status', 'in' => []]],
						'badField'  => ['where' => ['field' => 'a b', 'in' => ['x']]],
						'replyTime' => [
							'since'   => ['field' => 'occurredAt', 'period' => 'month'],
							'average' => ['from' => 'occurredAt', 'to' => 'firstResponseAt'],
						],
						'rating'    => ['mean' => ['field' => 'satisfaction']],
						'halfAvg'   => ['average' => ['from' => 'occurredAt']],
						'badAvg'    => ['average' => ['from' => 'a b', 'to' => 'firstResponseAt']],
					],
				],
				[
					'collection' => 'clientRequests',
					'text'       => 'Geen telling',
					'counts'     => ['only', 'a', 'list'],
				],
			]
		);

		$this->assertSame(
			expected: [
				'reported' => ['since' => ['field' => 'occurredAt', 'period' => 'month']],
				'resolved' => [
					'where' => ['field' => 'status', 'in' => ['resolved', 'closed']],
					'since' => ['field' => 'occurredAt', 'period' => 'month'],
				],
				'replyTime' => [
					'since'   => ['field' => 'occurredAt', 'period' => 'month'],
					'average' => ['from' => 'occurredAt', 'to' => 'firstResponseAt'],
				],
				'rating'    => ['mean' => ['field' => 'satisfaction']],
			],
			actual: $notes[0]['counts']
		);
		$this->assertArrayNotHasKey(key: 'counts', array: $notes[1]);
	}//end testANoteKeepsItsWellFormedCounts()

	/**
	 * A `within` count keeps its two moments and a positive whole number of
	 * minutes; one without minutes or with zero is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-share-of-its-rows-done-within-a-time
	 */
	public function testANoteKeepsAWellFormedWithinCount(): void {
		$notes = (new PortalBlockNotes())->project(
			[
				[
					'collection' => 'clientRequests',
					'display'    => 'rows',
					'title'      => 'Je afspraken',
					'text'       => 'Eerste reactie | < 4 uur | Gemiddeld deze maand | {onTime}',
					'counts'     => [
						'onTime'    => ['within' => ['from' => 'occurredAt', 'to' => 'firstResponseAt', 'minutes' => 240]],
						'noLimit'   => ['within' => ['from' => 'occurredAt', 'to' => 'firstResponseAt']],
						'zeroLimit' => ['within' => ['from' => 'occurredAt', 'to' => 'firstResponseAt', 'minutes' => 0]],
						'textLimit' => ['within' => ['from' => 'occurredAt', 'to' => 'firstResponseAt', 'minutes' => '240']],
					],
				],
			]
		);

		$this->assertSame(
			expected: ['onTime' => ['within' => ['from' => 'occurredAt', 'to' => 'firstResponseAt', 'minutes' => 240]]],
			actual: $notes[0]['counts']
		);
	}//end testANoteKeepsAWellFormedWithinCount()


	/**
	 * `display: widget` is kept on a note that is only its live widget (board
	 * conduction/PtEnvironment "Onderhoudsvenster"); without text and widget
	 * a note is still left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/block-note-widget-display/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-be-only-its-live-widget
	 */
	public function testAWidgetDisplayIsKeptOnANoteWithoutText(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection' => 'clientEnvironments',
					'place'      => 'aside',
					'display'    => 'widget',
					'widget'     => [['widgetKey' => 'nlOwnMaintenance', 'props' => ['collection' => 'clientMaintenance', 'display' => 'card']]],
				],
				['collection' => 'clientEnvironments', 'place' => 'aside', 'display' => 'widget'],
			]
		);
		$this->assertCount(expectedCount: 1, haystack: $notes);
		$this->assertSame(expected: 'widget', actual: $notes[0]['display']);
		$this->assertSame(expected: 'nlOwnMaintenance', actual: $notes[0]['widget'][0]['widgetKey']);
		$this->assertArrayNotHasKey(key: 'text', array: $notes[0]);
	}//end testAWidgetDisplayIsKeptOnANoteWithoutText()


	/**
	 * A note without a place keeps `at: top` and its counts, so it stands
	 * above its own block counted over the block's rows (board
	 * commonground/PtCredentials); another `at` is dropped.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-above-a-contributed-block
	 */
	public function testANoteAboveItsBlockKeepsItsPositionAndCounts(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'app'        => 'keepiq',
					'collection' => 'credentialHandovers',
					'at'         => 'top',
					'text'       => 'Staat klaar: {ready}',
					'counts'     => ['ready' => ['where' => ['field' => 'status', 'in' => ['sent']]]],
				],
				['collection' => 'clientInstallations', 'at' => 'bottom', 'text' => 'Onder.'],
			]
		);
		$this->assertCount(expectedCount: 2, haystack: $notes);
		$this->assertSame(expected: 'top', actual: $notes[0]['at']);
		$this->assertArrayNotHasKey(key: 'place', array: $notes[0]);
		$this->assertSame(expected: ['sent'], actual: $notes[0]['counts']['ready']['where']['in']);
		$this->assertArrayNotHasKey(key: 'at', array: $notes[1]);
	}//end testANoteAboveItsBlockKeepsItsPositionAndCounts()


	/**
	 * A count may name the distinct values of a field (`names`); a `names`
	 * part without a field name leaves the whole count out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/block-note-above-its-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-name-the-distinct-values-of-a-field-over-its-rows
	 */
	public function testANamesCountIsKeptWithAFieldName(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'collection' => 'credentialHandovers',
					'place'      => 'aside',
					'text'       => 'Beheerders: {recipients} {bad}',
					'counts'     => [
						'recipients' => ['names' => ['field' => 'recipients']],
						'bad'        => ['names' => ['field' => 'not a field']],
					],
				],
			]
		);
		$this->assertSame(expected: ['recipients' => ['names' => ['field' => 'recipients']]], actual: $notes[0]['counts']);
	}//end testANamesCountIsKeptWithAFieldName()


	/**
	 * A note filled from the open record may name the first row of its block
	 * it is filled from (`fromRow`); a malformed one is left out.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
	 */
	public function testANoteFromARowKeepsItsFilter(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'credentialHandovers', 'at' => 'top', 'fromRecord' => true, 'fromRow' => ['field' => 'status', 'in' => ['sent']], 'text' => '{label}'],
				['collection' => 'credentialHandovers', 'fromRecord' => true, 'fromRow' => ['field' => 'status', 'in' => []], 'text' => '{label}'],
				['collection' => 'credentialHandovers', 'fromRow' => ['field' => 'status', 'in' => ['sent']], 'text' => 'Plain'],
			]
		);
		$this->assertSame(expected: ['field' => 'status', 'in' => ['sent']], actual: $notes[0]['fromRow']);
		$this->assertArrayNotHasKey(key: 'fromRow', array: $notes[1]);
		$this->assertArrayNotHasKey(key: 'fromRow', array: $notes[2]);
	}//end testANoteFromARowKeepsItsFilter()
}//end class
