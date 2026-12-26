<?php

/**
 * Tests for BlockNotePreset: the fields a note's button fills in.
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
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\BlockNotePreset;
use OCA\Portaliq\Service\Cms\PortalBlockNotes;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
class BlockNotePresetTest extends TestCase {

	/**
	 * A note whose button opens an action keeps its preset fields.
	 *
	 * @return void
	 */
	public function testANoteThatOpensAnActionKeepsItsPreset(): void {
		$out = (new BlockNotePreset())->project(
			note: ['action' => 'createRequest', 'preset' => ['requestType' => ' storing ']],
		);

		$this->assertSame(expected: ['preset' => ['requestType' => 'storing']], actual: $out);
	}//end testANoteThatOpensAnActionKeepsItsPreset()

	/**
	 * A note whose button is a link, or that has no button, keeps no preset.
	 *
	 * @return void
	 */
	public function testANoteWithoutAnActionKeepsNoPreset(): void {
		$preset = new BlockNotePreset();

		$this->assertSame(
			expected: [],
			actual: $preset->project(note: ['route' => '/tickets', 'preset' => ['requestType' => 'storing']]),
		);
		$this->assertSame(expected: [], actual: $preset->project(note: ['action' => 'bad action', 'preset' => ['requestType' => 'storing']]));
		$this->assertSame(expected: [], actual: $preset->project(note: ['action' => 'createRequest', 'preset' => 'storing']));
	}//end testANoteWithoutAnActionKeepsNoPreset()

	/**
	 * A field that is not a name, a value that is not a short text and every
	 * field past the fifth are left out; a preset left empty is dropped.
	 *
	 * @return void
	 */
	public function testIllFormedFieldsAreLeftOut(): void {
		$preset = new BlockNotePreset();
		$out    = $preset->project(
			note: [
				'action' => 'createRequest',
				'preset' => [
					'requestType' => 'storing',
					'bad field'   => 'x',
					'number'      => 3,
					'empty'       => '  ',
					'long'        => str_repeat('a', 201),
					'html'        => '<b>Hoog</b>',
					'b'           => '2',
					'c'           => '3',
					'd'           => '4',
					'e'           => '5',
				],
			],
		);

		$this->assertSame(
			expected: ['preset' => ['requestType' => 'storing', 'html' => 'Hoog', 'b' => '2', 'c' => '3', 'd' => '4']],
			actual: $out,
		);
		$this->assertSame(
			expected: [],
			actual: $preset->project(note: ['action' => 'createRequest', 'preset' => ['bad field' => 'x']]),
		);
	}//end testIllFormedFieldsAreLeftOut()

	/**
	 * The side-column outage note keeps its action and its preset through
	 * PortalBlockNotes (board conduction/PtTickets "Meld een storing").
	 *
	 * @return void
	 */
	public function testTheOutageNoteKeepsItsPresetThroughTheNotes(): void {
		$notes = (new PortalBlockNotes())->project(
			notes: [
				[
					'app'        => 'pipelinq',
					'collection' => 'clientRequests',
					'place'      => 'aside',
					'title'      => 'Storing? Bel direct.',
					'text'       => 'Een P1 pakken we binnen een uur op.',
					'link'       => ['label' => 'Meld een storing'],
					'action'     => 'createRequest',
					'preset'     => ['requestType' => 'storing'],
				],
			],
		);

		$this->assertSame(expected: 'createRequest', actual: $notes[0]['action']);
		$this->assertSame(expected: ['requestType' => 'storing'], actual: $notes[0]['preset']);
	}//end testTheOutageNoteKeepsItsPresetThroughTheNotes()
}//end class
