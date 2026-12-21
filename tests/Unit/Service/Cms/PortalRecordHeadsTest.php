<?php

/**
 * Tests for PortalRecordHeads: a portal's own head over an open record.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalRecordHeadButtons;
use OCA\Portaliq\Service\Cms\PortalRecordHeads;
use OCA\Portaliq\Service\Cms\PortalShell;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */
class PortalRecordHeadsTest extends TestCase {

	/**
	 * The ministry's case head keeps its badge field, its words and its English.
	 *
	 * @return void
	 */
	public function testAHeadKeepsItsBadgeWordsAndLanguages(): void {
		$heads = (new PortalRecordHeads())->project(
			heads: [
				[
					'collection'   => 'mijnZaken',
					'app'          => 'dossiq',
					'badgeField'   => 'statusPublicLabel',
					'meta'         => ' Ministerie van Voorbeeldzaken · zaaknummer {identifier} ',
					'intro'        => 'Ingediend op {startDate}.',
					'translations' => [
						'en'  => ['meta' => 'Ministry of Example Affairs', 'intro' => 'Submitted on {startDate}.'],
						'x y' => ['meta' => 'dropped'],
						'de'  => 'dropped',
					],
				],
			],
		);

		$this->assertSame(
			expected: [
				[
					'collection'   => 'mijnZaken',
					'app'          => 'dossiq',
					'badgeField'   => 'statusPublicLabel',
					'meta'         => 'Ministerie van Voorbeeldzaken · zaaknummer {identifier}',
					'intro'        => 'Ingediend op {startDate}.',
					'translations' => ['en' => ['meta' => 'Ministry of Example Affairs', 'intro' => 'Submitted on {startDate}.']],
				],
			],
			actual: $heads,
		);
	}//end testAHeadKeepsItsBadgeWordsAndLanguages()

	/**
	 * A head without a collection, or with nothing to show, is left out; a bad field name is dropped.
	 *
	 * @return void
	 */
	public function testIllFormedHeadsAreLeftOut(): void {
		$heads = new PortalRecordHeads();
		$this->assertSame(expected: [], actual: $heads->project(heads: [['meta' => 'No collection.']]));
		$this->assertSame(expected: [], actual: $heads->project(heads: [['collection' => 'mijnZaken']]));
		$this->assertSame(expected: [], actual: $heads->project(heads: [['collection' => 'mijnZaken', 'badgeField' => '../x']]));
		$this->assertSame(expected: [], actual: $heads->project(heads: 'x'));
		$this->assertSame(expected: [], actual: $heads->project(heads: ['not a head', 7]), message: 'an entry that is no list is left out');
		$this->assertSame(expected: [], actual: $heads->project(heads: [['collection' => ['mijnZaken'], 'meta' => 'y']]), message: 'a collection that is no text names nothing');
		$this->assertSame(expected: [], actual: $heads->project(heads: ['a' => ['collection' => 'x', 'meta' => 'y']]));
		$many = array_fill(start_index: 0, count: 20, value: ['collection' => 'x', 'meta' => 'y']);
		$this->assertCount(expectedCount: PortalRecordHeads::MAX, haystack: $heads->project(heads: $many));
	}//end testIllFormedHeadsAreLeftOut()

	/**
	 * Buttons keep an action, a label, a preset and their translations; one without an action or label is dropped, at most three.
	 *
	 * @return void
	 */
	public function testButtonsAreHeldToTheirShape(): void {
		$heads = new PortalRecordHeads();
		$out   = $heads->project(
			heads: [
				[
					'collection' => 'mijnZaken',
					'buttons'    => [
						[
							'action'       => 'replyToMessage',
							'label'        => ' Vraag stellen ',
							'preset'       => ['subject' => 'Vraag', '../x' => 'y', 'empty' => ''],
							'translations' => ['en' => ['label' => 'Ask a question'], 'bad lang' => ['label' => 'x']],
						],
						['action' => 'replyToMessage'],
						['label' => 'No action'],
						['action' => '../x', 'label' => 'Bad action'],
						['action' => 'a', 'label' => 'A'],
						['action' => 'b', 'label' => 'B'],
						['action' => 'c', 'label' => 'C'],
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				'action'       => 'replyToMessage',
				'label'        => 'Vraag stellen',
				'preset'       => ['subject' => 'Vraag'],
				'translations' => ['en' => ['label' => 'Ask a question']],
			],
			actual: $out[0]['buttons'][0]
		);
		$this->assertSame(expected: ['replyToMessage', 'a', 'b'], actual: array_column($out[0]['buttons'], 'action'));
		$this->assertCount(expectedCount: PortalRecordHeadButtons::MAX_BUTTONS, haystack: $out[0]['buttons']);
	}//end testButtonsAreHeldToTheirShape()

	/**
	 * A head may carry a fixed eyebrow over the title, translated like its
	 * other words (board commonground/PtEnvironment "Omgeving en apps").
	 *
	 * @return void
	 */
	public function testAHeadKeepsItsEyebrow(): void {
		$out = (new PortalRecordHeads())->project(
			heads: [
				[
					'collection'   => 'clientEnvironments',
					'eyebrow'      => ' Omgeving en apps ',
					'translations' => ['en' => ['eyebrow' => 'Environment and apps']],
				],
			]
		);

		$this->assertSame(expected: 'Omgeving en apps', actual: $out[0]['eyebrow']);
		$this->assertSame(expected: ['en' => ['eyebrow' => 'Environment and apps']], actual: $out[0]['translations']);
	}//end testAHeadKeepsItsEyebrow()

	/**
	 * A button may open an address in place of an action: a path in the site
	 * or an https address, either naming record fields; any other address is
	 * left out (board commonground/PtEnvironment "Open de werkplek").
	 *
	 * @return void
	 */
	public function testALinkButtonKeepsOnlyASafeAddress(): void {
		$out = (new PortalRecordHeads())->project(
			heads: [
				[
					'collection' => 'clientEnvironments',
					'buttons'    => [
						['href' => 'https://{testHost}', 'label' => 'Open de testomgeving', 'secondary' => true],
						['href' => 'javascript:alert(1)', 'label' => 'Script'],
						['href' => '//evil.example', 'label' => 'Other host'],
						['href' => 'http://{host}', 'label' => 'Plain http'],
						['href' => '/mijn/pipelinq/organisationRequests', 'label' => 'Tickets'],
					],
				],
			]
		);

		$this->assertSame(
			expected: [
				['href' => 'https://{testHost}', 'label' => 'Open de testomgeving', 'secondary' => true],
				['href' => '/mijn/pipelinq/organisationRequests', 'label' => 'Tickets'],
			],
			actual: $out[0]['buttons']
		);
	}//end testALinkButtonKeepsOnlyASafeAddress()

	/**
	 * An entry that is no button is left out, a preset value that is no text
	 * is dropped, and a preset holds at most five fields.
	 *
	 * @return void
	 */
	public function testPresetsAreBoundedAndNonButtonsLeftOut(): void {
		$preset = ['note' => ['x'], 'a' => '1', 'b' => '2', 'c' => '3', 'd' => '4', 'e' => '5', 'f' => '6'];
		$out    = (new PortalRecordHeads())->project(
			heads: [['collection' => 'mijnZaken', 'buttons' => ['not a button', ['action' => 'reply', 'label' => 'Reply', 'preset' => $preset]]]]
		);

		$this->assertSame(expected: ['reply'], actual: array_column($out[0]['buttons'], 'action'));
		$this->assertSame(expected: ['a' => '1', 'b' => '2', 'c' => '3', 'd' => '4', 'e' => '5'], actual: $out[0]['buttons'][0]['preset']);
	}//end testPresetsAreBoundedAndNonButtonsLeftOut()

	/**
	 * A button may say it is outlined; only true is kept (record-cards, board kvk/PtStatus).
	 *
	 * @return void
	 */
	public function testAButtonMaySayItIsOutlined(): void {
		$out = (new PortalRecordHeads())->project(
			heads: [
				[
					'collection' => 'mijnZaken',
					'buttons'    => [
						['action' => 'a', 'label' => 'A', 'secondary' => true],
						['action' => 'b', 'label' => 'B', 'secondary' => 'yes'],
					],
				],
			]
		);
		$this->assertSame(expected: ['action' => 'a', 'label' => 'A', 'secondary' => true], actual: $out[0]['buttons'][0]);
		$this->assertSame(expected: ['action' => 'b', 'label' => 'B'], actual: $out[0]['buttons'][1]);
	}//end testAButtonMaySayItIsOutlined()

	/**
	 * A head may carry a trail and a foot of in-site links; a link out of the site is left out (record-head-trail-and-foot).
	 *
	 * @return void
	 */
	public function testAHeadKeepsItsTrailAndFoot(): void {
		$out = (new PortalRecordHeads())->project(
			heads: [
				[
					'collection'   => 'mijnZaken',
					'trailCurrent' => ' {identifier} ',
					'trail'        => [
						['label' => 'Mijn KVK', 'route' => '/mijn'],
						['label' => 'Mijn zaken', 'labels' => ['en' => 'My cases', 'bad lang' => 'x'], 'route' => '/mijn/cases'],
						['label' => 'Out', 'route' => 'https://example.com'],
						['label' => 'Out too', 'route' => '//example.com'],
						['label' => '', 'route' => '/mijn'],
					],
					'foot'         => [['label' => 'Terug naar het overzicht', 'route' => '/mijn']],
				],
			]
		);
		$this->assertSame(expected: '{identifier}', actual: $out[0]['trailCurrent']);
		$this->assertSame(
			expected: [
				['label' => 'Mijn KVK', 'route' => '/mijn'],
				['label' => 'Mijn zaken', 'route' => '/mijn/cases', 'labels' => ['en' => 'My cases']],
			],
			actual: $out[0]['trail']
		);
		$this->assertSame(expected: [['label' => 'Terug naar het overzicht', 'route' => '/mijn']], actual: $out[0]['foot']);
	}//end testAHeadKeepsItsTrailAndFoot()

	/**
	 * A head may drop the page's own way back; only an explicit false does.
	 *
	 * @return void
	 */
	public function testAHeadMayDropTheWayBack(): void {
		$heads = new PortalRecordHeads();
		$out   = $heads->project(heads: [['collection' => 'mijnZaken', 'meta' => 'Zaak', 'back' => false]]);
		$this->assertFalse(condition: $out[0]['back']);
		$kept = $heads->project(heads: [['collection' => 'mijnZaken', 'meta' => 'Zaak', 'back' => 'no']]);
		$this->assertArrayNotHasKey(key: 'back', array: $kept[0], message: 'only a boolean false drops it');
		$alone = $heads->project(heads: [['collection' => 'mijnZaken', 'back' => false]]);
		$this->assertSame(
			expected: [['collection' => 'mijnZaken', 'back' => false]],
			actual: $alone,
			message: 'a head that only drops the way back still stands'
		);
	}//end testAHeadMayDropTheWayBack()

	/**
	 * A head may drop the list's hint; only an explicit false does.
	 *
	 * @return void
	 */
	public function testAHeadMayDropTheListHint(): void {
		$heads = new PortalRecordHeads();
		$out   = $heads->project(heads: [['collection' => 'clientRequests', 'meta' => '{reference}', 'hint' => false]]);
		$this->assertFalse(condition: $out[0]['hint']);
		$kept = $heads->project(heads: [['collection' => 'clientRequests', 'meta' => '{reference}', 'hint' => 0]]);
		$this->assertArrayNotHasKey(key: 'hint', array: $kept[0], message: 'only a boolean false drops it');
		$alone = $heads->project(heads: [['collection' => 'clientRequests', 'hint' => false]]);
		$this->assertSame(
			expected: [['collection' => 'clientRequests', 'hint' => false]],
			actual: $alone,
			message: 'a head that only drops the hint still stands'
		);
	}//end testAHeadMayDropTheListHint()

	/**
	 * A head keeps its badge fields and their words, held to their shape.
	 *
	 * @return void
	 */
	public function testAHeadKeepsItsBadgeFieldsAndWords(): void {
		$heads = new PortalRecordHeads();
		$out   = $heads->project(
			heads: [
				[
					'collection'  => 'clientRequests',
					'badgeFields' => ['status', 'priority', 'status', 'bad name', 7, 'category', 'a', 'b'],
					'badgeLabels' => [
						'priority'  => ['urgent' => 'P1', 'high' => 'P2', 'low' => '', 'odd' => ['x']],
						'status'    => ['in_progress' => ['nl' => 'In behandeling', 'en' => 'In progress', 'xx-long' => 'no']],
						'bad name'  => ['a' => 'b'],
						'empty'     => ['a' => ''],
					],
				],
			]
		);
		$this->assertSame(expected: ['status', 'priority', 'category', 'a'], actual: $out[0]['badgeFields']);
		$this->assertSame(
			expected: [
				'priority' => ['urgent' => 'P1', 'high' => 'P2'],
				'status'   => ['in_progress' => ['nl' => 'In behandeling', 'en' => 'In progress']],
			],
			actual: $out[0]['badgeLabels']
		);
		$none = $heads->project(heads: [['collection' => 'clientRequests', 'meta' => 'x', 'badgeFields' => 'status']]);
		$this->assertArrayNotHasKey(key: 'badgeFields', array: $none[0], message: 'a list only');
		$alone = $heads->project(heads: [['collection' => 'clientRequests', 'badgeFields' => ['status']]]);
		$this->assertSame(expected: ['status'], actual: $alone[0]['badgeFields'], message: 'chips alone keep the head');
	}//end testAHeadKeepsItsBadgeFieldsAndWords()

	/**
	 * A head keeps the fields it writes as a moment as plain names, a list only.
	 *
	 * @return void
	 */
	public function testMomentsAreKeptAsFieldNames(): void {
		$heads = new PortalRecordHeads();
		$out   = $heads->project(
			heads: [
				[
					'collection' => 'clientRequests',
					'intro'      => 'Gemeld op {occurredAt}.',
					'moments'    => ['occurredAt', 'occurredAt', 'bad name', 3, 'updatedAt', 'a', 'b', 'c'],
				],
			]
		);
		$this->assertSame(expected: ['occurredAt', 'updatedAt', 'a', 'b'], actual: $out[0]['moments']);
		$none = $heads->project(heads: [['collection' => 'clientRequests', 'intro' => 'x', 'moments' => 'occurredAt']]);
		$this->assertArrayNotHasKey(key: 'moments', array: $none[0], message: 'a list only');
	}//end testMomentsAreKeptAsFieldNames()

	/**
	 * The shell serves the portal's heads to the site.
	 *
	 * @return void
	 */
	public function testTheShellServesTheHeads(): void {
		$shell = (new PortalShell())->project(
			portal: ['recordHeads' => [['collection' => 'mijnZaken', 'badgeField' => 'statusPublicLabel']]],
		);
		$this->assertSame(expected: [['collection' => 'mijnZaken', 'badgeField' => 'statusPublicLabel']], actual: $shell['recordHeads']);
		$this->assertSame(expected: [], actual: (new PortalShell())->project(portal: [])['recordHeads']);
	}//end testTheShellServesTheHeads()
	/**
	 * Value labels keep their field-to-value-to-word shape, per language too.
	 *
	 * @return void
	 */
	public function testValueLabelsAreHeldToTheirShape(): void {
		$heads = (new PortalRecordHeads())->project(
			heads: [
				[
					'collection'   => 'clientEnvironments',
					'meta'         => '{hostingLocation}',
					'valueLabels'  => [
						'hostingLocation' => ['NL' => ' Nederland ', 'XX' => ' ', 'DE' => 3],
						'not a name'      => ['NL' => 'dropped'],
						'packageName'     => 'dropped',
					],
					'translations' => [
						'en' => ['valueLabels' => ['hostingLocation' => ['NL' => 'the Netherlands']]],
					],
				],
			],
		);

		$this->assertSame(expected: ['hostingLocation' => ['NL' => 'Nederland']], actual: $heads[0]['valueLabels']);
		$this->assertSame(
			expected: ['en' => ['valueLabels' => ['hostingLocation' => ['NL' => 'the Netherlands']]]],
			actual: $heads[0]['translations']
		);
	}//end testValueLabelsAreHeldToTheirShape()

}//end class
