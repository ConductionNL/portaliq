<?php

/**
 * Tests for PortalBlockLayout: a portal's layout of contributed blocks.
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
use OCA\Portaliq\Service\Cms\PortalBlockNotes;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutTest extends TestCase {

	/**
	 * The ministry's steps keep their display, place and headings.
	 *
	 * @return void
	 */
	public function testAnEntryKeepsItsDisplayPlaceAndHeadings(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'steps',
					'collection' => 'mijnZaken',
					'app'        => 'dossiq',
					'page'       => 'mijnZaken',
					'display'    => 'bars',
					'place'      => 'top',
					'label'      => ' Stappen ',
					'labels'     => ['en' => 'Steps', 'x y' => 'dropped', 'de' => ['dropped']],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'steps',
					'collection' => 'mijnZaken',
					'app'        => 'dossiq',
					'page'       => 'mijnZaken',
					'display'    => 'bars',
					'place'      => 'top',
					'label'      => 'Stappen',
					'labels'     => ['en' => 'Steps'],
				],
			],
			actual: $layout,
		);
	}//end testAnEntryKeepsItsDisplayPlaceAndHeadings()

	/**
	 * An entry may give each item a line under its title, also per language (board rijkshuisstijl/PtOverview).
	 *
	 * @return void
	 */
	public function testAnEntryMayGiveEachItemALine(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'cases',
					'collection' => 'mijnZaken',
					'display'    => 'row',
					'line'       => ' {identifier} · ingediend {startDate} ',
					'lines'      => ['en' => '{identifier} · submitted {startDate}', 'x y' => 'dropped', 'de' => ['dropped']],
				],
				['type' => 'cases', 'collection' => 'other', 'line' => ['not text']],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'cases',
					'collection' => 'mijnZaken',
					'display'    => 'row',
					'line'       => '{identifier} · ingediend {startDate}',
					'lines'      => ['en' => '{identifier} · submitted {startDate}'],
				],
			],
			actual: $layout,
		);
	}//end testAnEntryMayGiveEachItemALine()

	/**
	 * An unknown display or place is dropped; an entry that names no block or changes nothing is left out.
	 *
	 * @return void
	 */
	public function testUnknownValuesAndEmptyEntriesAreLeftOut(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'documents', 'collection' => 'mijnZaken', 'display' => 'bars', 'place' => 'aside'],
				['type' => 'steps', 'collection' => 'mijnZaken', 'display' => 'zigzag', 'place' => 'footer'],
				['type' => '', 'collection' => 'mijnZaken', 'place' => 'aside'],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'app' => 'dossiq', 'page' => 'mijnZaken'],
				['type' => 'tasks', 'collection' => '<b>', 'place' => 'aside'],
				'not an entry',
			],
		);

		$this->assertSame(
			expected: [['type' => 'documents', 'collection' => 'mijnZaken', 'place' => 'aside']],
			actual: $layout,
		);
		$this->assertSame(expected: [], actual: (new PortalBlockLayout())->project(layout: ['a' => ['type' => 'steps']]));
		$this->assertSame(expected: [], actual: (new PortalBlockLayout())->project(layout: null));
	}//end testUnknownValuesAndEmptyEntriesAreLeftOut()

	/**
	 * The ministry's overview: a start tile named without a collection is
	 * hidden, two message blocks on one collection are told apart by the
	 * app's display, cases draw as rows and blocks take an order.
	 *
	 * @return void
	 */
	public function testAnEntryMayHideOrderAndTellBlocksApartByDisplay(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'cta', 'collection' => '', 'page' => 'overzicht', 'hidden' => true],
				['type' => 'inbox', 'collection' => 'berichten', 'blockDisplay' => 'recent', 'hidden' => true],
				['type' => 'inbox', 'collection' => 'berichten', 'blockDisplay' => 'list', 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'display' => 'row', 'order' => 2],
				['type' => 'cases', 'collection' => 'mijnZaken', 'order' => 100, 'hidden' => 'yes'],
				['type' => 'cases', 'collection' => 'mijnZaken', 'blockDisplay' => '../x', 'order' => -1],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'cta', 'collection' => '', 'page' => 'overzicht', 'hidden' => true],
				['type' => 'inbox', 'collection' => 'berichten', 'blockDisplay' => 'recent', 'hidden' => true],
				['type' => 'inbox', 'collection' => 'berichten', 'blockDisplay' => 'list', 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'display' => 'row', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testAnEntryMayHideOrderAndTellBlocksApartByDisplay()

	/**
	 * Two documents blocks on one collection are told apart by whether they
	 * gather several rows in one card; only a real boolean is kept.
	 *
	 * @return void
	 */
	public function testAnEntryMayTellDocumentsApartByTogether(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'documents', 'collection' => 'salesInvoices', 'blockTogether' => true, 'place' => 'aside'],
				['type' => 'documents', 'collection' => 'salesInvoices', 'blockTogether' => false, 'order' => 1],
				['type' => 'documents', 'collection' => 'salesInvoices', 'blockTogether' => 'yes', 'place' => 'main'],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'documents', 'collection' => 'salesInvoices', 'blockTogether' => true, 'place' => 'aside'],
				['type' => 'documents', 'collection' => 'salesInvoices', 'blockTogether' => false, 'order' => 1],
				['type' => 'documents', 'collection' => 'salesInvoices', 'place' => 'main'],
			],
			actual: $layout,
		);
	}//end testAnEntryMayTellDocumentsApartByTogether()

	/**
	 * A detail block's opensRow is kept as a field name and a short list, on
	 * detail blocks only.
	 *
	 * @return void
	 */
	public function testADetailEntryMayOpenOnARow(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'detail', 'collection' => 'salesInvoices', 'opensRow' => ['field' => 'lifecycleState', 'in' => ['issued', ['x'], 'overdue']]],
				['type' => 'detail', 'collection' => 'salesInvoices', 'opensRow' => ['field' => '../x', 'in' => ['issued']], 'order' => 1],
				['type' => 'detail', 'collection' => 'salesInvoices', 'opensRow' => ['field' => 'state', 'in' => []], 'order' => 2],
				['type' => 'collection', 'collection' => 'salesInvoices', 'opensRow' => ['field' => 'state', 'in' => ['open']]],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'detail', 'collection' => 'salesInvoices', 'opensRow' => ['field' => 'lifecycleState', 'in' => ['issued', 'overdue']]],
				['type' => 'detail', 'collection' => 'salesInvoices', 'order' => 1],
				['type' => 'detail', 'collection' => 'salesInvoices', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testADetailEntryMayOpenOnARow()

	/**
	 * A collection entry keeps besideRecord only as a real true, and no other block type takes it.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/list-beside-open-record/specs/portal-contribution-contract/spec.md#requirement-a-collection-list-may-stay-beside-an-open-record
	 */
	public function testACollectionEntryMayStayBesideAnOpenRecord(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'collection', 'collection' => 'clientRequests', 'besideRecord' => true],
				['type' => 'collection', 'collection' => 'clientRequests', 'besideRecord' => 'yes', 'order' => 1],
				['type' => 'detail', 'collection' => 'clientRequests', 'besideRecord' => true, 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'collection', 'collection' => 'clientRequests', 'besideRecord' => true],
				['type' => 'collection', 'collection' => 'clientRequests', 'order' => 1],
				['type' => 'detail', 'collection' => 'clientRequests', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testACollectionEntryMayStayBesideAnOpenRecord()

	/**
	 * A detail block keeps its own words per value (board conduction/PtTicket
	 * reads the priority as 'P2, verstoring zonder uitval'); a steps block
	 * does not take them.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-block-may-name-its-own-words-per-value
	 */
	public function testADetailEntryMayNameItsOwnWordsPerValue(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'        => 'detail',
					'collection'  => 'clientRequests',
					'valueLabels' => ['priority' => ['high' => 'P2, verstoring zonder uitval', 'low' => ' '], 'bad field' => ['a' => 'b']],
				],
				['type' => 'steps', 'collection' => 'clientRequests', 'valueLabels' => ['priority' => ['high' => 'P2']], 'order' => 1],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'detail', 'collection' => 'clientRequests', 'valueLabels' => ['priority' => ['high' => 'P2, verstoring zonder uitval']]],
				['type' => 'steps', 'collection' => 'clientRequests', 'order' => 1],
			],
			actual: $layout,
		);
	}//end testADetailEntryMayNameItsOwnWordsPerValue()

	/**
	 * A cases block's open-only filter is kept as a boolean, on cases only.
	 *
	 * @return void
	 */
	public function testACasesEntryMayListTheClosedCasesToo(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'cases', 'collection' => 'mijnZaken', 'open' => false],
				['type' => 'cases', 'collection' => 'mijnZaken', 'open' => 'no', 'order' => 1],
				['type' => 'tasks', 'collection' => 'mijnZaken', 'open' => false],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'cases', 'collection' => 'mijnZaken', 'open' => false],
				['type' => 'cases', 'collection' => 'mijnZaken', 'order' => 1],
			],
			actual: $layout,
		);
	}//end testACasesEntryMayListTheClosedCasesToo()

	/**
	 * A tasks block may also list the unfinished forms; only true on a tasks block is kept.
	 *
	 * @return void
	 */
	public function testATasksEntryMayListTheUnfinishedForms(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'tasks', 'collection' => 'vragenAanU', 'drafts' => true],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'drafts' => 'yes', 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'drafts' => true, 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'tasks', 'collection' => 'vragenAanU', 'drafts' => true],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testATasksEntryMayListTheUnfinishedForms()

	/**
	 * A tasks block may draw as a checklist with ticked rows; checklist and
	 * doneWhen are kept on a tasks block only (tasks-checklist-display).
	 *
	 * @return void
	 */
	public function testATasksEntryMayDrawAsAChecklist(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'tasks', 'collection' => 'vragenAanU', 'display' => 'checklist', 'doneWhen' => ['field' => 'state', 'in' => ['answered']]],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'doneWhen' => ['field' => 'state', 'in' => []], 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'display' => 'checklist', 'doneWhen' => ['field' => 'state', 'in' => ['x']], 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'tasks', 'collection' => 'vragenAanU', 'display' => 'checklist', 'doneWhen' => ['field' => 'state', 'in' => ['answered']]],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testATasksEntryMayDrawAsAChecklist()

	/**
	 * A messages block may read as a conversation; the display is kept on a
	 * messages block only (board conduction/PtTicket).
	 *
	 * @return void
	 */
	public function testAMessagesEntryMayReadAsAConversation(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'messages', 'collection' => 'clientRequests', 'display' => 'conversation'],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'display' => 'conversation', 'order' => 1],
			],
		);

		$this->assertSame(expected: 'conversation', actual: ($layout[0]['display'] ?? null));
		$this->assertArrayNotHasKey(key: 'display', array: $layout[1]);
	}//end testAMessagesEntryMayReadAsAConversation()

	/**
	 * A block may stand without its heading, a tasks block's highlight button
	 * may be the secondary one; only false and 'secondary' are kept, the
	 * button on a tasks block only (board rijkshuisstijl/PtOverview).
	 *
	 * @return void
	 */
	public function testAnEntryMayDropItsHeadingAndATasksButtonMayBeSecondary(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'tasks', 'collection' => 'vragenAanU', 'heading' => false, 'button' => 'secondary'],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'heading' => 'no', 'button' => 'tertiary', 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'heading' => false, 'button' => 'secondary', 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'tasks', 'collection' => 'vragenAanU', 'heading' => false, 'button' => 'secondary'],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'order' => 1],
				['type' => 'cases', 'collection' => 'mijnZaken', 'order' => 2, 'heading' => false],
			],
			actual: $layout,
		);
	}//end testAnEntryMayDropItsHeadingAndATasksButtonMayBeSecondary()

	/**
	 * An inbox or cases block may write its count after the link to all of
	 * them; only true is kept, on those two block types only (board
	 * rijkshuisstijl/PtOverview: 'Alle berichten (14)', 'Alle zaken (5)').
	 *
	 * @return void
	 */
	public function testAnInboxOrCasesEntryMayCountItsAllLink(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'inbox', 'collection' => 'berichten', 'allCount' => true],
				['type' => 'cases', 'collection' => 'mijnZaken', 'allCount' => true],
				['type' => 'cases', 'collection' => 'mijnZaken', 'allCount' => 'yes', 'order' => 1],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'allCount' => true, 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'inbox', 'collection' => 'berichten', 'allCount' => true],
				['type' => 'cases', 'collection' => 'mijnZaken', 'allCount' => true],
				['type' => 'cases', 'collection' => 'mijnZaken', 'order' => 1],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testAnInboxOrCasesEntryMayCountItsAllLink()

	/**
	 * A documents block may leave out its add button; only false on a documents block is kept (record-cards).
	 *
	 * @return void
	 */
	public function testADocumentsEntryMayLeaveOutItsAddButton(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'documents', 'collection' => 'mijnZaken', 'upload' => false],
				['type' => 'documents', 'collection' => 'mijnZaken', 'upload' => true, 'order' => 1],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'upload' => false, 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'documents', 'collection' => 'mijnZaken', 'upload' => false],
				['type' => 'documents', 'collection' => 'mijnZaken', 'order' => 1],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testADocumentsEntryMayLeaveOutItsAddButton()

	/**
	 * A case block may leave out its withdraw button; only false on a case block is kept (board rijkshuisstijl/PtCase).
	 *
	 * @return void
	 */
	public function testACaseEntryMayLeaveOutItsWithdrawButton(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'citizenCase', 'collection' => 'mijnZaken', 'withdraw' => false],
				['type' => 'citizenCase', 'collection' => 'mijnZaken', 'withdraw' => 'no', 'order' => 1],
				['type' => 'documents', 'collection' => 'mijnZaken', 'withdraw' => false, 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'citizenCase', 'collection' => 'mijnZaken', 'withdraw' => false],
				['type' => 'citizenCase', 'collection' => 'mijnZaken', 'order' => 1],
				['type' => 'documents', 'collection' => 'mijnZaken', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testACaseEntryMayLeaveOutItsWithdrawButton()

	/**
	 * A detail block may draw its facts as pairs and carry one in-site
	 * heading link; a link out of the site, or on another type, is dropped
	 * (detail-facts-as-pairs, board kvk/PtStatus).
	 *
	 * @return void
	 */
	public function testADetailEntryMayDrawPairsWithAHeadingLink(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'mijnZaken',
					'display'    => 'pairs',
					'link'       => ['label' => 'Al je gegevens', 'labels' => ['en' => 'All your details'], 'route' => '/mijn/details'],
				],
				['type' => 'detail', 'collection' => 'zaken', 'link' => ['label' => 'Elders', 'route' => '//example.com'], 'order' => 1],
				['type' => 'steps', 'collection' => 'mijnZaken', 'display' => 'pairs', 'link' => ['label' => 'Mijn', 'route' => '/mijn'], 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'detail',
					'collection' => 'mijnZaken',
					'display'    => 'pairs',
					'link'       => ['label' => 'Al je gegevens', 'route' => '/mijn/details', 'labels' => ['en' => 'All your details']],
				],
				['type' => 'detail', 'collection' => 'zaken', 'order' => 1],
				['type' => 'steps', 'collection' => 'mijnZaken', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testADetailEntryMayDrawPairsWithAHeadingLink()

	/**
	 * A collection block may draw its rows as label and value pairs; a
	 * display the collection does not know is dropped (collection-row-pairs,
	 * board conduction/PtEnvironment).
	 *
	 * @spec openspec/changes/collection-row-pairs/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-row-as-label-and-value-pairs
	 *
	 * @return void
	 */
	public function testACollectionEntryMayDrawItsRowsAsPairs(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'collection', 'collection' => 'clientEnvironments', 'display' => 'pairs'],
				['type' => 'collection', 'collection' => 'clientRequests', 'display' => 'checklist', 'order' => 1],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'collection', 'collection' => 'clientEnvironments', 'display' => 'pairs'],
				['type' => 'collection', 'collection' => 'clientRequests', 'order' => 1],
			],
			actual: $layout,
		);
	}//end testACollectionEntryMayDrawItsRowsAsPairs()

	/**
	 * A detail block may leave fields out; names that are not field names,
	 * repeats and `omit` on another type are dropped (detail-omit-fields,
	 * board kvk/PtStatus).
	 *
	 * @return void
	 */
	public function testADetailEntryMayLeaveFieldsOut(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				['type' => 'detail', 'collection' => 'mijnZaken', 'omit' => ['assignedGroupPublicName', 'assignedGroupPublicName', 'not a field', 7]],
				['type' => 'steps', 'collection' => 'mijnZaken', 'omit' => ['deadline'], 'order' => 1],
				['type' => 'detail', 'collection' => 'zaken', 'omit' => 'deadline', 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				['type' => 'detail', 'collection' => 'mijnZaken', 'omit' => ['assignedGroupPublicName']],
				['type' => 'steps', 'collection' => 'mijnZaken', 'order' => 1],
				['type' => 'detail', 'collection' => 'zaken', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testADetailEntryMayLeaveFieldsOut()

	/**
	 * A detail block may order its fields and facts and read some facts as
	 * one; bad names, half joins and both keys on another type are dropped
	 * (board rijkshuisstijl/PtCase: Periode on one line, Contact last).
	 *
	 * @return void
	 */
	public function testADetailEntryMayOrderAndJoinItsFacts(): void {
		$join   = [
			'field'     => 'portalFacts',
			'facts'     => ['Periode van', 'Periode tot', 'Periode van'],
			'label'     => 'Periode',
			'labels'    => ['en' => 'Period', 'not a locale' => 'x'],
			'template'  => '{1} tot {2}',
			'templates' => ['en' => '{1} to {2}', 'de' => 'ohne Platz'],
		];
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'mijnZaken',
					'fieldOrder' => ['portalFacts', 'assignedGroupPublicName', 'portalFacts:Contact', 'portalFacts', 'not a field', "x:\n", 7],
					'joinFacts'  => [
						$join,
						['field' => 'portalFacts', 'facts' => ['Alleen'], 'label' => 'Een', 'template' => '{1}'],
						['field' => 'portalFacts', 'facts' => ['A', 'B'], 'label' => 'Geen plaats', 'template' => 'A en B'],
						'not a join',
					],
				],
				['type' => 'steps', 'collection' => 'mijnZaken', 'fieldOrder' => ['deadline'], 'joinFacts' => [$join], 'order' => 1],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'detail',
					'collection' => 'mijnZaken',
					'fieldOrder' => ['portalFacts', 'assignedGroupPublicName', 'portalFacts:Contact'],
					'joinFacts'  => [
						[
							'field'     => 'portalFacts',
							'facts'     => ['Periode van', 'Periode tot'],
							'label'     => 'Periode',
							'template'  => '{1} tot {2}',
							'labels'    => ['en' => 'Period'],
							'templates' => ['en' => '{1} to {2}'],
						],
					],
				],
				['type' => 'steps', 'collection' => 'mijnZaken', 'order' => 1],
			],
			actual: $layout,
		);
	}//end testADetailEntryMayOrderAndJoinItsFacts()

	/**
	 * A detail entry keeps where a link-rows field's kinds lead, in-site only.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-link-rows
	 */
	public function testADetailEntryMayRouteItsLinkRowKinds(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'clientRequests',
					'kindRoutes' => [
						'environment' => '/mijn/stackiq/clientEnvironments',
						'away'        => 'https://example.org',
						'twice'       => '//example.org',
						'backslash'   => '/\\example.org',
						'Bad kind'    => '/x',
						'number'      => 7,
					],
					'apartFields' => ['relations', 'relations', 'not a field', 'facts:Label', 7],
				],
				['type' => 'detail', 'collection' => 'clientRequests', 'kindRoutes' => ['/x'], 'order' => 1],
				['type' => 'steps', 'collection' => 'clientRequests', 'kindRoutes' => ['environment' => '/x'], 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'        => 'detail',
					'collection'  => 'clientRequests',
					'kindRoutes'  => ['environment' => '/mijn/stackiq/clientEnvironments'],
					'apartFields' => ['relations'],
				],
				['type' => 'detail', 'collection' => 'clientRequests', 'order' => 1],
				['type' => 'steps', 'collection' => 'clientRequests', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testADetailEntryMayRouteItsLinkRowKinds()

	/**
	 * A join keeps only its text facts, and per-language labels or templates
	 * stored as anything but a map are left out rather than read.
	 *
	 * @return void
	 */
	public function testAJoinDropsFactsThatAreNotTextAndLanguageTextsThatAreNotAMap(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'detail',
					'collection' => 'mijnZaken',
					'joinFacts'  => [
						[
							'field'     => 'portalFacts',
							'facts'     => ['Periode van', 7, ['nested'], 'Periode tot'],
							'label'     => 'Periode',
							'labels'    => 'Period',
							'template'  => '{1} tot {2}',
							'templates' => null,
						],
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'detail',
					'collection' => 'mijnZaken',
					'joinFacts'  => [
						['field' => 'portalFacts', 'facts' => ['Periode van', 'Periode tot'], 'label' => 'Periode', 'template' => '{1} tot {2}'],
					],
				],
			],
			actual: $layout,
		);
	}//end testAJoinDropsFactsThatAreNotTextAndLanguageTextsThatAreNotAMap()

	/**
	 * A steps block may draw only the reached steps with a count line; on
	 * another type, or as anything but true, `reached` is dropped
	 * (steps-reached-and-count, board kvk/PtStatus).
	 *
	 * @return void
	 */
	public function testAStepsEntryMayDrawTheReachedStepsWithACount(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'steps',
					'collection' => 'mijnZaken',
					'reached'    => true,
					'count'      => '{done} van {total} stappen klaar',
					'counts'     => ['en' => '{done} of {total} steps done', 'xx-yyy' => 'no'],
				],
				['type' => 'steps', 'collection' => 'zaken', 'reached' => 'yes', 'order' => 1],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'reached' => true, 'count' => '{done}', 'order' => 2],
			],
		);

		$this->assertSame(
			expected: [
				[
					'type'       => 'steps',
					'collection' => 'mijnZaken',
					'reached'    => true,
					'count'      => '{done} van {total} stappen klaar',
					'counts'     => ['en' => '{done} of {total} steps done'],
				],
				['type' => 'steps', 'collection' => 'zaken', 'order' => 1],
				['type' => 'tasks', 'collection' => 'vragenAanU', 'order' => 2],
			],
			actual: $layout,
		);
	}//end testAStepsEntryMayDrawTheReachedStepsWithACount()

	/**
	 * A note may stand in the side column; any other place is dropped.
	 *
	 * @return void
	 */
	public function testANoteMayStandAside(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				['collection' => 'mijnZaken', 'type' => 'steps', 'title' => 'Uw rechten', 'text' => "Een.\nTwee.", 'place' => 'aside'],
				['collection' => 'mijnZaken', 'text' => 'Onder het blok.', 'place' => 'left'],
			],
		);

		$this->assertSame(expected: 'aside', actual: $notes[0]['place']);
		$this->assertSame(expected: 'steps', actual: $notes[0]['type']);
		$this->assertSame(expected: "Een.\nTwee.", actual: $notes[0]['text']);
		$this->assertArrayNotHasKey(key: 'place', array: $notes[1]);
	}//end testANoteMayStandAside()

	/**
	 * The shell serves the layout.
	 *
	 * @return void
	 */
	public function testTheShellServesTheLayout(): void {
		$shell = (new PortalShell())->project(
			portal: ['blockLayout' => [['type' => 'tasks', 'collection' => 'vragenAanU', 'place' => 'aside']]],
		);

		$this->assertSame(
			expected: [['type' => 'tasks', 'collection' => 'vragenAanU', 'place' => 'aside']],
			actual: $shell['blockLayout'],
		);
	}//end testTheShellServesTheLayout()

	/**
	 * A collection table drawn as a list keeps its row keys to a fixed shape.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-collection-table-as-a-list
	 *
	 * @return void
	 */
	public function testACollectionTableMayBeDrawnAsAList(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'collection',
					'collection' => 'salesInvoices',
					'display'    => 'list',
					'rows'       => [
						'titleTemplate'     => ' {invoiceLines.0.itemName} ',
						'subtitleTemplate'  => 'factuur {invoiceNumber}',
						'subtitleTemplates' => ['paid' => 'betaald', 'bad key!' => 'x', 'issued' => ['x']],
						'amountField'       => 'grossAmount',
						'statusField'       => 'lifecycle state',
						'statusTones'       => ['paid' => 'success', 'issued' => 'loud'],
						'translations'      => ['en' => ['subtitleTemplate' => 'invoice {invoiceNumber}'], 'x y' => ['titleTemplate' => 'no']],
						'onClick'           => 'alert(1)',
					],
				],
				['type' => 'collection', 'collection' => 'other', 'display' => 'cards'],
				['type' => 'steps', 'collection' => 'mijnZaken', 'display' => 'list', 'rows' => ['amountField' => 'x']],
			],
		);

		$this->assertSame(
			expected: [
				'titleTemplate'     => '{invoiceLines.0.itemName}',
				'subtitleTemplate'  => 'factuur {invoiceNumber}',
				'subtitleTemplates' => ['paid' => 'betaald'],
				'amountField'       => 'grossAmount',
				'statusTones'       => ['paid' => 'success'],
				'translations'      => ['en' => ['subtitleTemplate' => 'invoice {invoiceNumber}']],
			],
			actual: $layout[0]['rows'],
		);
		$this->assertSame(expected: 'list', actual: $layout[0]['display']);
		$this->assertCount(expectedCount: 2, haystack: $layout, message: 'an unknown display alone changes nothing');
		$this->assertArrayNotHasKey(key: 'rows', array: $layout[1], message: 'rows belong to a collection block only');
	}//end testACollectionTableMayBeDrawnAsAList()

	/**
	 * An omit list without one field name is no omit at all, and the layout
	 * keeps at most MAX entries.
	 *
	 * @return void
	 */
	public function testAnEmptyOmitIsDroppedAndTheLayoutIsCapped(): void {
		$entries = [['type' => 'detail', 'collection' => 'mijnZaken', 'omit' => [7, 'not a field'], 'order' => 3]];
		for ($i = 1; $i <= (PortalBlockLayout::MAX + 5); $i++) {
			$entries[] = ['type' => 'list', 'collection' => 'c'.$i, 'order' => 1];
		}

		$layout = (new PortalBlockLayout())->project(layout: $entries);

		$this->assertCount(PortalBlockLayout::MAX, $layout);
		$this->assertSame(['type' => 'detail', 'collection' => 'mijnZaken', 'order' => 3], $layout[0]);
		$this->assertSame('c'.(PortalBlockLayout::MAX - 1), $layout[(PortalBlockLayout::MAX - 1)]['collection']);
	}//end testAnEmptyOmitIsDroppedAndTheLayoutIsCapped()
}//end class
