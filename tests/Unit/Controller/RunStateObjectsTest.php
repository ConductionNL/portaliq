<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use Error;
use OCA\Portaliq\Contribution\NotificationNormaliseRun;
use OCA\Portaliq\Contribution\RowActionInputs;
use OCA\Portaliq\Controller\OidcLoginRun;
use OCA\Portaliq\Controller\OidcStartRun;
use OCA\Portaliq\Controller\ReferenceLinkRun;
use OCA\Portaliq\Controller\RegistrationRun;
use OCA\Portaliq\Controller\ReportFiling;
use OCA\Portaliq\Controller\RowForwardRun;
use OCA\Portaliq\Service\SessionRevokeRun;
use PHPUnit\Framework\TestCase;

/**
 * The run objects a controller step hands to the next one: they start with the
 * empty state the steps fill in, and the inputs they were made from cannot change.
 */
class RunStateObjectsTest extends TestCase {

	/**
	 * The proof-of-work challenge starts empty, in the shape the verifier reads.
	 *
	 * @return void
	 */
	public function testChallengeStartsEmptyInTheShapeTheVerifierReads(): void {
		$empty = ['nonce' => '', 'solution' => '', 'expiresAt' => 0, 'signature' => ''];

		self::assertSame(expected: $empty, actual: (new RegistrationRun(site: ['id' => 's'], email: 'a@b.nl'))->challenge);
		self::assertSame(expected: $empty, actual: (new ReportFiling(site: ['id' => 's'], report: ['text' => 't']))->challenge);
	}//end testChallengeStartsEmptyInTheShapeTheVerifierReads()

	/**
	 * A registration keeps the site and email it was made for, with no name or invitation yet.
	 *
	 * @return void
	 */
	public function testRegistrationRunKeepsItsInputs(): void {
		$run = new RegistrationRun(site: ['id' => 'site'], email: 'jan@example.nl');

		self::assertSame(expected: ['id' => 'site'], actual: $run->site);
		self::assertSame(expected: 'jan@example.nl', actual: $run->email);
		self::assertSame(expected: '', actual: $run->displayName);
		self::assertSame(expected: '', actual: $run->contactInvitation);
	}//end testRegistrationRunKeepsItsInputs()

	/**
	 * A report filing starts with no contact, case type, register or schema.
	 *
	 * @return void
	 */
	public function testReportFilingStartsUnresolved(): void {
		$filing = new ReportFiling(site: ['id' => 'site'], report: ['text' => 'a leak']);

		self::assertSame(expected: ['text' => 'a leak'], actual: $filing->report);
		self::assertSame(expected: [], actual: $filing->contact);
		self::assertSame(expected: ['', '', ''], actual: [$filing->caseType, $filing->register, $filing->schema]);
	}//end testReportFilingStartsUnresolved()

	/**
	 * A row forward starts with fresh action inputs and nothing resolved.
	 *
	 * @return void
	 */
	public function testRowForwardRunStartsWithFreshInputs(): void {
		$first  = new RowForwardRun(subject: ['uid' => 'u'], authorised: ['row' => true]);
		$second = new RowForwardRun(subject: ['uid' => 'u'], authorised: ['row' => true]);

		self::assertInstanceOf(expected: RowActionInputs::class, actual: $first->inputs);
		self::assertNotSame(expected: $first->inputs, actual: $second->inputs);
		self::assertSame(expected: [], actual: $first->row);
		self::assertSame(expected: ['', '', ''], actual: [$first->requestedId, $first->rowId, $first->actionId]);
		self::assertSame(expected: ['row' => true], actual: $first->authorised);
	}//end testRowForwardRunStartsWithFreshInputs()

	/**
	 * An OIDC start has no state, nonce or PKCE pair until the step makes them.
	 *
	 * @return void
	 */
	public function testOidcStartRunStartsWithoutSecrets(): void {
		$run = new OidcStartRun(org: 'org', provider: 'provider');

		self::assertSame(expected: ['org', 'provider'], actual: [$run->org, $run->provider]);
		self::assertNull(actual: $run->site);
		self::assertSame(expected: ['', ''], actual: [$run->state, $run->nonce]);
		self::assertSame(expected: ['verifier' => '', 'challenge' => ''], actual: $run->pkce);
		self::assertSame(expected: [], actual: $run->config);
		self::assertSame(expected: [], actual: $run->endpoints);
	}//end testOidcStartRunStartsWithoutSecrets()

	/**
	 * An OIDC login keeps the pending sign-in and code, with no claims yet.
	 *
	 * @return void
	 */
	public function testOidcLoginRunKeepsPendingAndCode(): void {
		$run = new OidcLoginRun(pending: ['state' => 's'], code: 'abc');

		self::assertSame(expected: ['state' => 's'], actual: $run->pending);
		self::assertSame(expected: 'abc', actual: $run->code);
		self::assertSame(expected: [[], [], [], []], actual: [$run->config, $run->endpoints, $run->claims, $run->mapped]);
	}//end testOidcLoginRunKeepsPendingAndCode()

	/**
	 * A reference link copies the five asked fields into read-only properties.
	 *
	 * @return void
	 */
	public function testReferenceLinkRunCopiesTheAskedFields(): void {
		$run = new ReferenceLinkRun(
			site: ['id' => 'site'],
			asked: ['register' => 'reg', 'schema' => 'sch', 'caseType' => 'ct', 'caseReference' => 'Z-1', 'email' => 'a@b.nl']
		);

		self::assertSame(
			expected: ['reg', 'sch', 'ct', 'Z-1', 'a@b.nl'],
			actual: [$run->register, $run->schema, $run->caseType, $run->caseReference, $run->email]
		);
		self::assertSame(expected: ['register' => '', 'schema' => ''], actual: $run->linkable);
		self::assertSame(expected: [], actual: $run->type);
	}//end testReferenceLinkRunCopiesTheAskedFields()

	/**
	 * A session revoke starts at the first page with nothing counted.
	 *
	 * @return void
	 */
	public function testSessionRevokeRunStartsAtZero(): void {
		$run = new SessionRevokeRun(organisation: 'org', admin: 'admin');

		self::assertSame(expected: ['org', 'admin'], actual: [$run->organisation, $run->admin]);
		self::assertSame(expected: ['', 0, 0, 0], actual: [$run->subjectRef, $run->offset, $run->revoked, $run->failed]);
	}//end testSessionRevokeRunStartsAtZero()

	/**
	 * A notification normalise run starts with nothing kept or dropped.
	 *
	 * @return void
	 */
	public function testNotificationNormaliseRunStartsEmpty(): void {
		$run = new NotificationNormaliseRun(collections: ['children'], appId: 'app');

		self::assertSame(expected: [['children'], 'app'], actual: [$run->collections, $run->appId]);
		self::assertSame(expected: [[], [], []], actual: [$run->kept, $run->dropped, $run->plainKeys]);
	}//end testNotificationNormaliseRunStartsEmpty()

	/**
	 * The inputs a run was made from cannot be replaced afterwards.
	 *
	 * @return void
	 */
	public function testInputsAreReadOnly(): void {
		$run = new RegistrationRun(site: ['id' => 'site'], email: 'a@b.nl');

		$this->expectException(exception: Error::class);
		$run->email = 'other@b.nl';
	}//end testInputsAreReadOnly()
}//end class
