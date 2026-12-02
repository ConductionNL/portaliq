<?php

/**
 * Example data for board MessageDetail: Sanne's Woo decision message names
 * its case and its sender and carries the decision and the inventory list as
 * files, so the message page has a case to point at and a "Bijlagen" list.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Sanne's messages and their files.
 */
class ZuiddrechtMessageFilesTest extends TestCase {

	/**
	 * The folder the set's files are read from.
	 *
	 * @var string
	 */
	private const FILES = __DIR__.'/../../../lib/Settings/example-sets/';

	/**
	 * The set's objects by key.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function objects(): array {
		$set = json_decode((string)file_get_contents(self::FILES.'zuiddrecht.json'), true);

		return array_column($set['objects'], null, 'key');
	}//end objects()

	/**
	 * The decision message is about the Woo case, from the municipality, read, with two PDF files.
	 *
	 * @return void
	 */
	public function testTheWooDecisionMessageCarriesItsCaseSenderAndFiles(): void {
		$message = ($this->objects()['bericht-woo-besluit'] ?? null);
		$this->assertNotNull(actual: $message);
		$this->assertSame(expected: 'portaalBericht', actual: $message['schema']);
		$this->assertSame(expected: '{{object:woo-fietspad.id}}', actual: $message['data']['caseId']);
		$this->assertSame(expected: '{{object:woo-fietspad.identifier}}', actual: $message['data']['caseReference']);
		$this->assertSame(expected: 'Gemeente Zuiddrecht', actual: $message['data']['senderName']);
		$this->assertSame(expected: 'Het besluit op uw Woo-verzoek is gepubliceerd', actual: $message['data']['subject']);
		$this->assertArrayHasKey(key: 'readByRecipientAt', array: $message['data']);
		$this->assertSame(
			expected: ['Besluit Woo-verzoek', 'Inventarislijst'],
			actual: array_column($message['files'], 'title')
		);
	}//end testTheWooDecisionMessageCarriesItsCaseSenderAndFiles()

	/**
	 * Every file a message names is a PDF that exists in the set's folder.
	 *
	 * @return void
	 */
	public function testEveryMessageFileIsAPdfInTheSet(): void {
		$count = 0;
		foreach ($this->objects() as $object) {
			if (($object['schema'] ?? '') !== 'portaalBericht') {
				continue;
			}

			foreach (($object['files'] ?? []) as $file) {
				$content = (string)file_get_contents(self::FILES.$file['path']);
				$this->assertStringStartsWith(prefix: '%PDF-', string: $content, message: $file['path']);
				$count++;
			}
		}

		$this->assertSame(expected: 3, actual: $count);
	}//end testEveryMessageFileIsAPdfInTheSet()
}//end class
