<?php

/**
 * Tests for a messages block's layout keys: the reply form open, the
 * conversation oldest first and the reply form's own label.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayout;
use PHPUnit\Framework\TestCase;

/**
 * Board conduction/PtTicket: the conversation reads from top to bottom with
 * the reply form open under it.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
 */
class PortalBlockLayoutMessagesTest extends TestCase {

	/**
	 * A messages block keeps askOpen, oldestFirst and its reply label in both languages.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
	 */
	public function testAMessagesBlockKeepsItsConversationKeys(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'        => 'messages',
					'collection'  => 'clientRequests',
					'app'         => 'pipelinq',
					'askOpen'     => true,
					'oldestFirst' => true,
					'askLabel'    => ' Je antwoord ',
					'askLabels'   => ['en' => 'Your reply'],
					'place'       => 'main',
				],
			]
		);

		$this->assertTrue(condition: $layout[0]['askOpen']);
		$this->assertTrue(condition: $layout[0]['oldestFirst']);
		$this->assertSame(expected: 'Je antwoord', actual: $layout[0]['askLabel']);
		$this->assertSame(expected: ['en' => 'Your reply'], actual: $layout[0]['askLabels']);
	}//end testAMessagesBlockKeepsItsConversationKeys()

	/**
	 * A messages block keeps the words beside a staff post's name in both
	 * languages, and a detail block does not take them (board
	 * conduction/PtTicket 'Jules · Conduction support').
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
	 */
	public function testAMessagesBlockKeepsItsStaffOrganisation(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'               => 'messages',
					'collection'         => 'clientRequests',
					'app'                => 'pipelinq',
					'place'              => 'main',
					'staffOrganisation'  => ' Conduction support ',
					'staffOrganisations' => ['en' => 'Conduction support'],
				],
				[
					'type'              => 'detail',
					'collection'        => 'clientRequests',
					'app'               => 'pipelinq',
					'place'             => 'aside',
					'staffOrganisation' => 'Conduction support',
				],
			]
		);

		$this->assertSame(expected: 'Conduction support', actual: $layout[0]['staffOrganisation']);
		$this->assertSame(expected: ['en' => 'Conduction support'], actual: $layout[0]['staffOrganisations']);
		$this->assertArrayNotHasKey(key: 'staffOrganisation', array: $layout[1]);
	}//end testAMessagesBlockKeepsItsStaffOrganisation()

	/**
	 * Only a boolean true is kept, and another block type does not take the keys.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
	 */
	public function testOnlyTrueOnAMessagesBlockIsKept(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'        => 'messages',
					'collection'  => 'clientRequests',
					'app'         => 'pipelinq',
					'place'       => 'main',
					'askOpen'     => 'yes',
					'oldestFirst' => 1,
					'askLabel'    => '  ',
				],
				[
					'type'        => 'detail',
					'collection'  => 'clientRequests',
					'app'         => 'pipelinq',
					'place'       => 'main',
					'askOpen'     => true,
					'oldestFirst' => true,
					'askLabel'    => 'Je antwoord',
				],
			]
		);

		$this->assertCount(expectedCount: 2, haystack: $layout);
		foreach ($layout as $entry) {
			$this->assertArrayNotHasKey(key: 'askOpen', array: $entry);
			$this->assertArrayNotHasKey(key: 'oldestFirst', array: $entry);
			$this->assertArrayNotHasKey(key: 'askLabel', array: $entry);
		}
	}//end testOnlyTrueOnAMessagesBlockIsKept()

	/**
	 * A messages block keeps its reply form's words per field, in the shape of an
	 * action block's form, and drops an empty one (board conduction/PtTicket).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
	 */
	public function testAMessagesBlockKeepsItsReplyFormWords(): void {
		$layout = (new PortalBlockLayout())->project(
			layout: [
				[
					'type'       => 'messages',
					'collection' => 'clientRequests',
					'app'        => 'pipelinq',
					'place'      => 'main',
					'askForm'    => [
						'fields' => [
							'description' => [
								'placeholder'  => 'Schrijf je antwoord.',
								'placeholders' => ['en' => 'Write your answer.'],
							],
						],
					],
				],
				[
					'type'       => 'messages',
					'collection' => 'clientRequests',
					'app'        => 'pipelinq',
					'place'      => 'main',
					'askForm'    => 'loose',
				],
			]
		);

		$this->assertSame(
			expected: 'Schrijf je antwoord.',
			actual: $layout[0]['askForm']['fields']['description']['placeholder']
		);
		$this->assertSame(
			expected: ['en' => 'Write your answer.'],
			actual: $layout[0]['askForm']['fields']['description']['placeholders']
		);
		$this->assertArrayNotHasKey(key: 'askForm', array: $layout[1]);
	}//end testAMessagesBlockKeepsItsReplyFormWords()
}//end class
