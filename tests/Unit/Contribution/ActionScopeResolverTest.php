<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ActionScopeResolver;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use PHPUnit\Framework\TestCase;

/**
 * A write action stamps the subject's own claim into the field it names, so a
 * guardian's report carries the guardian's reference and nothing a client sent.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#scenario-a-guardians-absence-report-carries-the-guardians-learniq-reference
 */
class ActionScopeResolverTest extends TestCase {

	/**
	 * A reader that answers the guardian's learniq reference for `guardianRef`, else nothing.
	 *
	 * @return PortalObjectReaderInterface
	 */
	private function reader(): PortalObjectReaderInterface {
		$reader = $this->createStub(PortalObjectReaderInterface::class);
		$reader->method('resolveScopeValue')->willReturnCallback(
			static fn (string $scopeClaim, string $contributingApp, array $subject): ?string => (
				$scopeClaim === 'guardianRef' && $contributingApp === 'learniq' ? 'guardian-7' : null
			)
		);

		return $reader;
	}//end reader()

	/**
	 * The stored report's `submittedByRef` is the guardian's learniq reference,
	 * whatever the body said for it.
	 *
	 * @return void
	 */
	public function testTheReportCarriesTheGuardiansLearniqReference(): void {
		$action  = ['scopeField' => 'submittedByRef', 'scopeClaim' => 'guardianRef', 'subjectField' => 'submittedByRef'];
		$subject = ['subjectRef' => 'portal-account-1'];

		$prepared = (new ActionScopeResolver(reader: $this->reader()))->prepare(
			action: $action,
			subject: $subject,
			appId: 'learniq',
			body: ['child' => 'Noor', 'submittedByRef' => 'someone-else']
		);

		$this->assertSame(expected: 'guardian-7', actual: $prepared['body']['submittedByRef']);
		$this->assertSame(expected: 'Noor', actual: $prepared['body']['child']);
		$this->assertSame(expected: 'guardian-7', actual: $prepared['scopeValue']);
	}//end testTheReportCarriesTheGuardiansLearniqReference()

	/**
	 * A guardian without the claim writes nothing: the stamp does not resolve.
	 *
	 * @return void
	 */
	public function testAMissingClaimWritesNothing(): void {
		$action = ['scopeField' => 'submittedByRef', 'scopeClaim' => 'guardianRef', 'subjectField' => 'submittedByRef'];

		$this->assertNull(
			actual: (new ActionScopeResolver(reader: $this->reader()))->prepare(action: $action, subject: [], appId: 'other', body: [])
		);
		$this->assertNull(
			actual: (new ActionScopeResolver(reader: $this->reader()))->createStamp(action: $action, subject: [], appId: 'other')
		);
	}//end testAMissingClaimWritesNothing()
}//end class
