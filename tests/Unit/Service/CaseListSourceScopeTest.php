<?php

/**
 * CaseListSource: whether a case collection can be scoped to a subject.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CaseListSource;
use PHPUnit\Framework\TestCase;

/**
 * The unscoped check of a case collection.
 */
class CaseListSourceScopeTest extends TestCase {
	/**
	 * Whether a collection is unscoped for a subject.
	 *
	 * @param array<string, mixed> $subject    The subject.
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return bool
	 */
	private function unscoped(array $subject, array $collection): bool {
		return (new CaseListSource(contribution: [], collection: $collection))->isUnscopedFor(subject: $subject);
	}//end unscoped()

	/**
	 * A subject with no reference leaves the list unscoped, whatever the collection says.
	 *
	 * @return void
	 */
	public function testASubjectWithoutReferenceIsUnscoped(): void {
		$this->assertTrue(condition: $this->unscoped(subject: [], collection: ['scopeField' => 'subjectRef']));
		$this->assertTrue(condition: $this->unscoped(subject: ['subjectRef' => ''], collection: ['scopeClaim' => 'c']));
	}//end testASubjectWithoutReferenceIsUnscoped()

	/**
	 * The default scope field scopes a collection that names nothing.
	 *
	 * @return void
	 */
	public function testTheDefaultScopeFieldScopes(): void {
		$this->assertFalse(condition: $this->unscoped(subject: ['subjectRef' => 'u1'], collection: []));
	}//end testTheDefaultScopeFieldScopes()

	/**
	 * With an empty field, a claim or a via still scopes; with none of them nothing does.
	 *
	 * @return void
	 */
	public function testAClaimOrViaScopesWhenTheFieldIsEmpty(): void {
		$subject = ['subjectRef' => 'u1'];

		$this->assertTrue(condition: $this->unscoped(subject: $subject, collection: ['scopeField' => '']));
		$this->assertFalse(condition: $this->unscoped(subject: $subject, collection: ['scopeField' => '', 'scopeClaim' => 'kvk']));
		$this->assertFalse(condition: $this->unscoped(subject: $subject, collection: ['scopeField' => '', 'via' => ['x']]));
	}//end testAClaimOrViaScopesWhenTheFieldIsEmpty()
}//end class
