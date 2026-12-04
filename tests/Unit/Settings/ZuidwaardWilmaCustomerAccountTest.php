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
	 * Her inbox holds the three messages of board zuidwaard/PtOverview, each in her own inbox and naming who sent it.
	 *
	 * @return void
	 */
	public function testWilmasInboxNamesWhoWroteEachMessage(): void {
		$set      = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/example-sets/zuidwaard.json'), true);
		$messages = array_values(array_filter($set['objects'], static fn (array $object): bool => $object['schema'] === 'portalMessage'));

		$this->assertSame(['Zuidwaard planning', 'Joost Hermans', 'Kees Rozendaal'], array_column(array_column($messages, 'data'), 'senderRole'));
		foreach ($messages as $message) {
			$this->assertSame('portaliq', $message['register']);
			$this->assertSame('{{cast:wilma.uid}}', $message['data']['subjectRef']);
			$this->assertSame('zuidwaard', $message['data']['organisation']);
			$this->assertStringNotContainsString('—', $message['data']['body']);
		}

		$this->assertSame([true, false, false], array_column(array_column($messages, 'data'), 'read'));
	}//end testWilmasInboxNamesWhoWroteEachMessage()
}//end class
