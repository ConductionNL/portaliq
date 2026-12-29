<?php

/**
 * Tests for the request holders the controllers pass between steps.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\DetailsChange;
use OCA\Portaliq\Controller\RecordsExport;
use OCA\Portaliq\Listener\ChangeNotice;
use PHPUnit\Framework\TestCase;

/**
 * DetailsChange, RecordsExport and ChangeNotice keep what they are built with.
 */
class RequestHoldersTest extends TestCase {

	/**
	 * A details change keeps the new name, address and choices it is built with.
	 *
	 * @return void
	 */
	public function testADetailsChangeKeepsWhatTheResidentChanged(): void {
		$change = new DetailsChange(
			subjectRef: 'sanne',
			organisation: 'org-1',
			displayName: 'Sanne de Vries',
			email: 'sanne@example.org',
			emailNotifications: false,
			messageLanguage: 'nl',
		);

		$this->assertSame(expected: 'sanne', actual: $change->subjectRef);
		$this->assertSame(expected: 'org-1', actual: $change->organisation);
		$this->assertSame(expected: 'Sanne de Vries', actual: $change->displayName);
		$this->assertSame(expected: 'sanne@example.org', actual: $change->email);
		$this->assertFalse(condition: $change->emailNotifications);
		$this->assertSame(expected: 'nl', actual: $change->messageLanguage);
	}

	/**
	 * A details change that leaves the channel and the language alone keeps them as null, not as false or empty.
	 *
	 * @return void
	 */
	public function testALeftAloneChoiceStaysNull(): void {
		$change = new DetailsChange(
			subjectRef: 'sanne',
			organisation: 'org-1',
			displayName: '',
			email: '',
			emailNotifications: null,
			messageLanguage: null,
		);

		$this->assertNull(actual: $change->emailNotifications);
		$this->assertNull(actual: $change->messageLanguage);
		$this->assertSame(expected: '', actual: $change->displayName);
		$this->assertSame(expected: '', actual: $change->email);
	}

	/**
	 * A records export keeps the portal, the day range, the segment and the format.
	 *
	 * @return void
	 */
	public function testARecordsExportKeepsItsRangeAndFormat(): void {
		$export = new RecordsExport(
			portal: 'zuiddrecht',
			from: '2026-12-01',
			to: '2026-12-29',
			segment: '',
			format: 'csv',
		);

		$this->assertSame(expected: 'zuiddrecht', actual: $export->portal);
		$this->assertSame(expected: '2026-12-01', actual: $export->from);
		$this->assertSame(expected: '2026-12-29', actual: $export->to);
		$this->assertSame(expected: '', actual: $export->segment);
		$this->assertSame(expected: 'csv', actual: $export->format);
	}

	/**
	 * A change notice keeps the rule, the record uuid and the new value.
	 *
	 * @return void
	 */
	public function testAChangeNoticeKeepsTheRuleTheRecordAndTheValue(): void {
		$notice = new ChangeNotice(rule: ['field' => 'status'], recordId: 'uuid-1', value: 'closed');

		$this->assertSame(expected: ['field' => 'status'], actual: $notice->rule);
		$this->assertSame(expected: 'uuid-1', actual: $notice->recordId);
		$this->assertSame(expected: 'closed', actual: $notice->value);
	}
}
