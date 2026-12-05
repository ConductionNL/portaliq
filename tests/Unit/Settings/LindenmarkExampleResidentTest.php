<?php

/**
 * Example data for La Frankendesk's citizen portal Mijn Lindenmark: the
 * example resident Noor Lindqvist's account, mandates and messages in
 * portaliq's fragment of the frankendesk set (boards frankendesk/PtOverview,
 * PtMessages and PtMyData).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec exclude example-set data integrity; no requirement covers the demo fragment
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Noor's account, mandates and inbox on Mijn Lindenmark.
 */
class LindenmarkExampleResidentTest extends TestCase {

	/**
	 * The folder of the settings files.
	 *
	 * @var string
	 */
	private const SETTINGS = __DIR__.'/../../../lib/Settings/';

	/**
	 * The fragment, decoded.
	 *
	 * @return array<string, mixed>
	 */
	private function fragment(): array {
		return json_decode((string) file_get_contents(self::SETTINGS.'example-sets/frankendesk.json'), true, 512, JSON_THROW_ON_ERROR);
	}//end fragment()

	/**
	 * The fragment's objects of one schema.
	 *
	 * @param string $schema The schema slug.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function objects(string $schema): array {
		return array_values(array_filter($this->fragment()['objects'], static fn (array $o): bool => $o['schema'] === $schema));
	}//end objects()

	/**
	 * The example resident's card points at an account of the fragment, on the site that ships.
	 *
	 * @return void
	 */
	public function testTheCardNamesHerAccountOnTheSite(): void {
		$fragment = $this->fragment();
		$resident = $fragment['exampleResident'][0];
		$site     = json_decode((string) file_get_contents(self::SETTINGS.'sites/mijn-lindenmark.json'), true);

		$this->assertSame(expected: 'mijn-lindenmark', actual: $site['portal']['slug']);
		$this->assertSame(expected: $site['portal']['slug'], actual: $resident['portal']);
		$this->assertSame(expected: 'noor', actual: $resident['cast']);
		$this->assertContains(needle: $resident['account'], haystack: array_column($fragment['objects'], 'key'));
		$this->assertSame(expected: ['dossiq'], actual: $fragment['after']);
	}//end testTheCardNamesHerAccountOnTheSite()

	/**
	 * Account and mandates are held for the organisation the site names.
	 *
	 * @return void
	 */
	public function testEverythingIsHeldForTheSitesOrganisation(): void {
		$site = json_decode((string) file_get_contents(self::SETTINGS.'sites/mijn-lindenmark.json'), true);
		foreach (array_merge($this->objects(schema: 'portalAccount'), $this->objects(schema: 'portalMandate')) as $object) {
			$this->assertSame(expected: $site['portal']['organisation'], actual: $object['data']['organisation'], message: $object['key']);
			$this->assertSame(expected: '{{cast:noor.uid}}', actual: $object['data']['subjectRef'], message: $object['key']);
		}

		$this->assertCount(expectedCount: 2, haystack: $this->objects(schema: 'portalMandate'));
	}//end testEverythingIsHeldForTheSitesOrganisation()

	/**
	 * Five messages to Noor, each finding its case by number, two of them unread.
	 *
	 * @return void
	 */
	public function testTheInboxHoldsFiveMessagesTwoUnread(): void {
		$messages = $this->objects(schema: 'portaalBericht');
		$this->assertCount(expectedCount: 5, haystack: $messages);
		foreach ($messages as $message) {
			$lookedUp = $message['lookups']['zaak']['where']['identifier'];
			$this->assertSame(expected: $message['data']['caseReference'], actual: $lookedUp, message: $message['key']);
			$this->assertSame(expected: '{{cast:noor.uid}}', actual: $message['data']['recipientRef'], message: $message['key']);
		}

		$unread = array_filter($messages, static fn (array $m): bool => isset($m['data']['readByRecipientAt']) === false);
		$this->assertCount(expectedCount: 2, haystack: $unread);
	}//end testTheInboxHoldsFiveMessagesTwoUnread()

	/**
	 * The example-resident way in is added to the installed portal, labelled in Dutch and English.
	 *
	 * @return void
	 */
	public function testTheExampleResidentWayInIsLabelled(): void {
		$change = $this->fragment()['changes'][0];
		$this->assertSame(expected: ['slug' => 'mijn-lindenmark'], actual: $change['where']);
		$this->assertSame(expected: 'nextcloud', actual: $change['append']['authentication.modes']);
		$this->assertArrayHasKey(key: 'authentication.modeLabels.nextcloud', array: $change['set']);
		$this->assertArrayHasKey(key: 'authentication.translations.en.modeLabels.nextcloud', array: $change['set']);
	}//end testTheExampleResidentWayInIsLabelled()
}//end class
