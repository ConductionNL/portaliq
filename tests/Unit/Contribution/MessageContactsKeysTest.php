<?php

/**
 * A collection's `contacts` key survives the manifest normaliser in shape,
 * and a provider name portaliq may not call drops it (site-messages-per-record).
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-name-who-a-resident-may-write-to-about-each-row
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\MessageContactsKeys;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/archive/2026-12-02-site-messages-per-record/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-name-who-a-resident-may-write-to-about-each-row
 */
class MessageContactsKeysTest extends TestCase {

	/**
	 * One collection through the real manifest normaliser.
	 *
	 * @param mixed $contacts The declared key.
	 *
	 * @return array<string, mixed>
	 */
	private function collection(mixed $contacts): array {
		$out = (new PortalManifestNormaliser())->normalise(
			['collections' => [['id' => 'inschrijvingen', 'register' => 'learniq', 'schema' => 'enrolment', 'fields' => ['learnerName', 'cohortName'], 'contacts' => $contacts]]]
		);

		return $out['collections'][0];
	}

	public function testTheKeyKeepsItsProviderProjectedLabelFieldsAndWords(): void {
		$collection = $this->collection(
			['provider' => 'messageContactsFor', 'recordLabelFields' => ['learnerName', 'secret', 'cohortName'], 'composeLabel' => ' Een bericht aan de leerkracht ', 'composeHint' => '', 'extra' => 'x']
		);

		$this->assertSame(
			['provider' => 'messageContactsFor', 'recordLabelFields' => ['learnerName', 'cohortName'], 'composeLabel' => 'Een bericht aan de leerkracht'],
			$collection['contacts'],
			'a field the collection does not project, an empty word and an unknown key are dropped'
		);
	}

	public function testAProviderPortaliqMayNotCallDropsTheKey(): void {
		foreach (['getContribution', 'Messages', 'a-b', '', null] as $provider) {
			$this->assertArrayNotHasKey('contacts', $this->collection(['provider' => $provider]));
		}

		$this->assertArrayNotHasKey('contacts', $this->collection('messageContactsFor'));
	}

	/**
	 * A record link is kept when it is a path of this instance under `/apps/`
	 * with `{id}` once and at most 200 characters, and dropped otherwise while
	 * the rest of the key stays.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-name-who-a-resident-may-write-to-about-each-row
	 */
	public function testARecordLinkIsKeptOnlyAsAPathOfThisInstanceWithItsId(): void {
		$this->assertSame(
			['provider' => 'messageContactsFor', 'recordLink' => '/apps/learniq/#/enrolments/{id}'],
			$this->collection(['provider' => 'messageContactsFor', 'recordLink' => ' /apps/learniq/#/enrolments/{id} '])['contacts']
		);

		$dropped = [
			'https://example.org/{id}',
			'//example.org/apps/{id}',
			'/index.php/apps/learniq/{id}',
			'/apps/learniq/#/enrolments',
			'/apps/learniq/{id}/{id}',
			'/apps/'.str_repeat('x', 200).'{id}',
			42,
		];
		foreach ($dropped as $link) {
			$this->assertSame(['provider' => 'messageContactsFor'], $this->collection(['provider' => 'messageContactsFor', 'recordLink' => $link])['contacts']);
		}
	}

	/**
	 * At most three projected label fields, in the declared order (a single
	 * name reads as a list of one); both
	 * words trimmed, a word over 200 characters dropped; keys in a fixed
	 * order; a collection without the key untouched.
	 *
	 * @return void
	 */
	public function testEveryContactsPartIsAsRecorded(): void {
		$keys       = new MessageContactsKeys();
		$collection = ['id' => 'c', 'fields' => ['a', 'b', 'c', 'd']];

		$this->assertSame(
			['id' => 'c', 'fields' => ['a', 'b', 'c', 'd'], 'contacts' => ['provider' => 'contactsFor', 'recordLabelFields' => ['d', 'a', 'b'], 'composeLabel' => 'L', 'composeHint' => 'H']],
			$keys->normalise($collection + ['contacts' => ['composeHint' => ' H ', 'composeLabel' => 'L', 'recordLabelFields' => ['d', 7, 'x', 'a', 'b', 'c'], 'provider' => 'contactsFor']])
		);
		$this->assertSame(
			['provider' => 'contactsFor', 'recordLabelFields' => ['a']],
			$keys->normalise($collection + ['contacts' => ['provider' => 'contactsFor', 'recordLabelFields' => 'a', 'composeLabel' => str_repeat('l', 201)]])['contacts']
		);
		$this->assertSame($collection, $keys->normalise($collection));
	}

	/**
	 * A provider's answer keeps at most 30 contacts, each staff member once,
	 * and drops entries without a reference or a name.
	 *
	 * @return void
	 */
	public function testContactsAreCappedAndOncePerStaffMember(): void {
		$entries = ['not-an-entry', ['staffRef' => 's0', 'name' => 'Zero'], ['staffRef' => 's0', 'name' => 'Again']];
		for ($i = 1; $i <= 40; $i++) {
			$entries[] = ['staffRef' => 's' . $i, 'name' => 'Name ' . $i, 'role' => 'Role'];
		}

		$contacts = (new MessageContactsKeys())->contacts($entries);

		$this->assertCount(30, $contacts);
		$this->assertSame(['staffRef' => 's0', 'name' => 'Zero', 'role' => ''], $contacts[0]);
		$this->assertSame('s29', $contacts[29]['staffRef']);
	}
}
