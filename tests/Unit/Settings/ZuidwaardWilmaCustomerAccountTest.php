<?php

/**
 * Example data for Mijn Zuidwaard: Wilma Brands signs in as a customer (a
 * household), and her account names her client in pipelinq and her debtor in
 * shillinq, so the signed-in pages show her project, its steps and visits
 * (planninq) and her invoices (shillinq).
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @spec exclude example-set data integrity; no requirement covers the demo fragment
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Wilma's customer account on Mijn Zuidwaard.
 */
class ZuidwaardWilmaCustomerAccountTest extends TestCase {

	/**
	 * Her account is a customer account whose claims point at her own records, found after pipelinq and shillinq.
	 *
	 * @return void
	 */
	public function testWilmaIsACustomerWithHerOwnRecords(): void {
		$set     = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/example-sets/zuidwaard.json'), true);
		$object  = array_column($set['objects'], null, 'key')['portaalaccount-wilma'];
		$account = $object['data'];

		$this->assertSame('customer', $account['audience']);
		$this->assertSame('{{lookup:klant}}', $account['claims']['planninq']['clientRef']);
		$this->assertSame('{{lookup:debiteur}}', $account['claims']['shillinq']['customerMasterId']);
		$this->assertSame(['pipelinq', 'client'], [$object['lookups']['klant']['register'], $object['lookups']['klant']['schema']]);
		$this->assertSame(['shillinq', 'CustomerMaster'], [$object['lookups']['debiteur']['register'], $object['lookups']['debiteur']['schema']]);
		$this->assertSame(['pipelinq', 'shillinq', 'planninq'], $set['after']);
	}//end testWilmaIsACustomerWithHerOwnRecords()

	/**
	 * Her messages are pipelinq's portal interactions (board zuidwaard/PtMessages), read
	 * through her pipelinq client claim; this fragment seeds none of its own, so no
	 * conversation shows twice.
	 *
	 * @return void
	 */
	public function testWilmasMessagesComeFromPipelinqNotFromThisFragment(): void {
		$set      = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/example-sets/zuidwaard.json'), true);
		$messages = array_filter($set['objects'], static fn (array $object): bool => $object['schema'] === 'portalMessage');
		$this->assertSame([], $messages);

		$accounts = array_values(array_filter($set['objects'], static fn (array $object): bool => $object['key'] === 'portaalaccount-wilma'));
		// pipelinq's one client claim: the name its myMessages and myQuotes scope on and
		// the client link writes; a second name (clientRef) left Berichten empty.
		$this->assertSame('{{lookup:klant}}', $accounts[0]['data']['claims']['pipelinq']['clientId']);
		$this->assertArrayNotHasKey('clientRef', $accounts[0]['data']['claims']['pipelinq']);
		$this->assertContains('pipelinq', $set['after']);
	}//end testWilmasMessagesComeFromPipelinqNotFromThisFragment()
}//end class
