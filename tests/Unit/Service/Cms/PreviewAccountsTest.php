<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PreviewAccounts;
use OCA\Portaliq\Service\ExampleResident\ExampleResidentStore;
use OCA\Portaliq\Service\ExampleResident\ExampleSetResidents;
use PHPUnit\Framework\TestCase;

/**
 * The accounts a portal offers its page editors to preview a Mijn page as
 * (mijn-pages-on-grid REQ-MPG-009, task 7).
 *
 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
 */
class PreviewAccountsTest extends TestCase {

	/**
	 * The offer over two example residents and the stored portal accounts.
	 *
	 * @param array<string, array<string, mixed>> $accounts The stored portal accounts by id.
	 *
	 * @return PreviewAccounts The offer.
	 */
	private function offer(array $accounts = ['acc-fenna' => ['displayName' => 'Fenna Roelofs']]): PreviewAccounts {
		$residents = $this->createMock(ExampleSetResidents::class);
		$residents->method('residentsOf')->willReturnCallback(
			static fn (string $portal): array => $portal === 'kvk' ? [
				['set' => 'kvk-demo', 'key' => 'sanne', 'uid' => 'pq-sanne', 'name' => 'Sanne de Vries', 'card' => []],
				['set' => 'kvk-demo', 'key' => 'henk', 'uid' => 'pq-henk', 'name' => 'Henk Jansen', 'card' => []],
			] : []
		);

		$store = $this->createMock(ExampleResidentStore::class);
		$store->method('get')->willReturnCallback(
			static fn (string $register, string $schema, string $id): ?array => ($register === 'portaliq' && $schema === 'portalAccount' && isset($accounts[$id]) === true) ? (['id' => $id] + $accounts[$id]) : null
		);

		return new PreviewAccounts($residents, $store);
	}//end offer()

	/**
	 * The example residents and the listed accounts, with name and role, and no other account.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testOnlyOfferedAccountsAreListed(): void {
		$portal = ['slug' => 'kvk', 'previewAccounts' => [
			['account' => 'acc-fenna', 'role' => 'eigenaar'],
			['account' => 'acc-gone', 'role' => 'medewerker'],
			['role' => 'no account'],
			['account' => 'acc-fenna', 'role' => 'twice'],
		]];

		$offered = $this->offer()->offered($portal);

		$this->assertSame(
			[
				['example:kvk-demo/sanne', 'Sanne de Vries', '', 'example'],
				['example:kvk-demo/henk', 'Henk Jansen', '', 'example'],
				['account:acc-fenna', 'Fenna Roelofs', 'eigenaar', 'listed'],
			],
			array_map(static fn (array $a): array => [$a['id'], $a['name'], $a['role'], $a['kind']], $offered)
		);
	}//end testOnlyOfferedAccountsAreListed()

	/**
	 * An account the portal does not offer is not found, the same as an unknown id.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testAnAccountNotOfferedIsNotFound(): void {
		$offer  = $this->offer(['acc-fenna' => ['displayName' => 'Fenna Roelofs'], 'acc-other' => ['displayName' => 'Other']]);
		$portal = ['slug' => 'kvk', 'previewAccounts' => [['account' => 'acc-fenna', 'role' => 'eigenaar']]];

		$this->assertSame('Fenna Roelofs', $offer->find($portal, 'account:acc-fenna')['name']);
		$this->assertSame('pq-sanne', $offer->find($portal, 'example:kvk-demo/sanne')['account']);
		$this->assertNull($offer->find($portal, 'account:acc-other'));
		$this->assertNull($offer->find($portal, 'account:nobody'));
		$this->assertNull($offer->find($portal, ''));
		$this->assertNull($offer->find(['slug' => 'elders', 'previewAccounts' => []], 'example:kvk-demo/sanne'));
	}//end testAnAccountNotOfferedIsNotFound()

	/**
	 * At most MAX_LISTED listed accounts are read.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-7
	 */
	public function testTheListIsCapped(): void {
		$accounts = [];
		$listed   = [];
		for ($i = 0; $i < 30; $i++) {
			$accounts['acc-'.$i] = ['displayName' => 'Account '.$i];
			$listed[]            = ['account' => 'acc-'.$i];
		}

		$offered = $this->offer($accounts)->offered(['slug' => 'elders', 'previewAccounts' => $listed]);

		$this->assertCount(PreviewAccounts::MAX_LISTED, $offered);
	}//end testTheListIsCapped()
}//end class
