<?php

/**
 * Example data for the pupil-page board wilgenboom/LqDetail "Contact met de
 * ouders": Fatima's question about the topography and Meester Daan's answer.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @spec openspec/specs/example-set-wilgenboom/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * The conversation about Vera in portaliq's part of the Wilgenboom set.
 */
class WilgenboomTopographyConversationTest extends TestCase {

	/**
	 * The thread is about Vera, between her mother and her teacher, so learniq's
	 * pupil page finds it and only those two read it.
	 *
	 * @return void
	 */
	public function testTheThreadIsAboutVeraBetweenFatimaAndDaan(): void {
		$thread = $this->objectsOf(schema: 'messageThread');

		$this->assertCount(expectedCount: 1, haystack: $thread);
		$this->assertSame(
			expected: ['direct', ['po-ouder-009', 'po-leerkracht-09'], 'po-leerling-147', 'Meester Daan'],
			actual: [$thread[0]['kind'], $thread[0]['participantRefs'], $thread[0]['recordRef'], $thread[0]['staffName']]
		);
	}//end testTheThreadIsAboutVeraBetweenFatimaAndDaan()


	/**
	 * The two messages read as the board, oldest first, each with its sender and moment.
	 *
	 * @return void
	 */
	public function testTheMessagesReadAsTheBoard(): void {
		$messages = [];
		foreach ($this->objectsOf(schema: 'guardianMessage') as $data) {
			$messages[] = [$data['threadRef'], $data['senderRef'], $data['sentAt'], $data['body']];
		}

		$thread = '{{object:gesprek-fatima-daan-topografie.id}}';
		$this->assertSame(
			expected: [
				[
					$thread,
					'po-ouder-009',
					'2026-09-27T20:14:00+02:00',
					'Moet Vera de topografie voor donderdag uit het hoofd kennen? Ze maakt zich er zorgen over.',
				],
				[$thread, 'po-leerkracht-09', '2026-09-28T08:02:00+02:00', 'Nee hoor. Oefenen met de kaart is genoeg. Zeg maar tegen Vera dat het goed komt.'],
			],
			actual: $messages
		);
	}//end testTheMessagesReadAsTheBoard()


	/**
	 * The fragment is portaliq's own: it carries no cast, as only OpenRegister's file may.
	 *
	 * @return void
	 */
	public function testTheFragmentCarriesNoCast(): void {
		$fragment = $this->fragment();

		$this->assertSame(expected: 'wilgenboom', actual: $fragment['set']);
		$this->assertArrayNotHasKey(key: 'cast', array: $fragment);
	}//end testTheFragmentCarriesNoCast()


	/**
	 * The data of the fragment's objects of one schema, in file order.
	 *
	 * @param string $schema The schema slug.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function objectsOf(string $schema): array {
		$rows = array_filter(
			$this->fragment()['objects'],
			static fn (array $object): bool => $object['schema'] === $schema
		);

		return array_values(array_map(static fn (array $object): array => $object['data'], $rows));
	}//end objectsOf()


	/**
	 * The shipped wilgenboom fragment.
	 *
	 * @return array<string, mixed>
	 */
	private function fragment(): array {
		$file = dirname(__DIR__, 3).'/lib/Settings/example-sets/wilgenboom.json';

		return json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
	}//end fragment()
}//end class
