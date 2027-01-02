<?php

/**
 * Tests for BearerSessionResolver: a live session bearer resolves, every
 * other bearer is refused.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Session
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

namespace OCA\Portaliq\Tests\Unit\Service\Session;

use OCA\Portaliq\Auth\PortalSessionScope;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\PortalJwtService;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSessionRevoker;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCA\Portaliq\Kernel\Support\SessionRecords;
use OCA\Portaliq\Kernel\Support\SessionSigningKey;
use OCA\Portaliq\Kernel\Support\VerifiedSessionClaims;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#2.2
 */
class BearerSessionResolverTest extends TestCase {

	private const SECRET = 'unit-test-signing-secret-000000000';

	public function testALiveSessionBearerResolvesToItsSubject(): void {
		$token = (new PortalJwtService(signingSecret: self::SECRET))->createSession(
			subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'live'],
			options: ['trust' => 'substantial']
		);

		$subject = $this->resolver(rows: ['live' => ['jti' => 'live', 'revoked' => false]])->resolveFromBearer('Bearer ' . $token);

		$this->assertSame('s1', $subject['subjectRef']);
		$this->assertSame('substantial', $subject['trust']);
		$this->assertSame('live', $subject['jti']);

	}//end testALiveSessionBearerResolvesToItsSubject()

	public function testEveryOtherBearerIsRefused(): void {
		$jwt = new PortalJwtService(signingSecret: self::SECRET);
		$live = $jwt->createSession(subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'live']);
		$revoked = $jwt->createSession(subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'gone']);
		$unknown = $jwt->createSession(subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'nobody']);
		$resolver = $this->resolver(rows: ['live' => ['jti' => 'live'], 'gone' => ['jti' => 'gone', 'revoked' => 'yes']]);

		foreach ([null, '', 'Bearer ', 'bearer ' . $live, 'Basic ' . $live, 'Bearer ' . $live . 'x', 'Bearer ' . $revoked, 'Bearer ' . $unknown] as $header) {
			$this->assertNull($resolver->resolveFromBearer($header), (string)$header);
			$this->assertNull($resolver->resolveReferenceFromBearer($header), (string)$header);
		}

		$this->assertNull($resolver->resolveReferenceFromBearer('Bearer ' . $live), 'a portal session is no reference session');
		$this->assertNull($this->resolver(rows: ['live' => ['jti' => 'live']], secret: 'short')->resolveFromBearer('Bearer ' . $live));

	}//end testEveryOtherBearerIsRefused()

	/**
	 * A session minted on portal A resolves where the scope admits portal A,
	 * and is refused, exactly as an invalid bearer, where it does not.
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 */
	public function testAPortalBoundSessionResolvesOnlyWhereItsPortalIsAdmitted(): void {
		$token = (new PortalJwtService(signingSecret: self::SECRET))->createSession(
			subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'live'],
			options: ['context' => ['portal' => 'portal-a']]
		);
		$rows = ['live' => ['jti' => 'live', 'revoked' => false]];

		$asked = [];
		$scope = $this->createMock(PortalSessionScope::class);
		$scope->method('admits')->willReturnCallback(function (string $portal) use (&$asked): bool {
			$asked[] = $portal;
			return false;
		});
		$this->assertNull($this->resolver(rows: $rows, scope: $scope)->resolveFromBearer('Bearer ' . $token));
		$this->assertSame(['portal-a'], $asked);

		$home = $this->createMock(PortalSessionScope::class);
		$home->method('admits')->willReturn(true);
		$subject = $this->resolver(rows: $rows, scope: $home)->resolveFromBearer('Bearer ' . $token);
		$this->assertSame('portal-a', $subject['portal']);
		$this->assertSame('s1', $subject['subjectRef']);

	}//end testAPortalBoundSessionResolvesOnlyWhereItsPortalIsAdmitted()

	/**
	 * Without a scope to ask, a portal-bound session is refused and a session
	 * bound to no portal is admitted; with a scope, the unbound session is
	 * asked about with its own trust level, so the serving portal's floor
	 * applies to it too.
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function testAPortalBoundSessionWithoutAScopeIsRefusedAndAnUnboundOneIsAskedWithItsTrust(): void {
		$jwt   = new PortalJwtService(signingSecret: self::SECRET);
		$bound = $jwt->createSession(subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'bound'], options: ['context' => ['portal' => 'portal-a']]);
		$free  = $jwt->createSession(subject: ['subjectRef' => 's2', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'free']);
		$rows  = ['bound' => ['jti' => 'bound'], 'free' => ['jti' => 'free']];

		$this->assertNull($this->resolver(rows: $rows)->resolveFromBearer('Bearer ' . $bound));
		$this->assertSame(expected: 's2', actual: $this->resolver(rows: $rows)->resolveFromBearer('Bearer ' . $free)['subjectRef']);

		$asked = [];
		$scope = $this->createMock(PortalSessionScope::class);
		$scope->method('admits')->willReturnCallback(function (string $portal, string $trust) use (&$asked): bool {
			$asked[] = [$portal, $trust];
			return true;
		});
		$subject = $this->resolver(rows: $rows, scope: $scope)->resolveFromBearer('Bearer ' . $free);
		$this->assertSame('s2', $subject['subjectRef']);
		$this->assertSame('', $subject['portal']);
		$this->assertSame(expected: [['', 'low']], actual: $asked);

	}//end testAPortalBoundSessionWithoutAScopeIsRefusedAndAnUnboundOneIsAskedWithItsTrust()

	/**
	 * A session the serving portal refuses for its trust level resolves to no
	 * subject, exactly as an invalid bearer does.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function testASessionBelowTheServingPortalsFloorResolvesToNoSubject(): void {
		$jwt  = new PortalJwtService(signingSecret: self::SECRET);
		$bind = ['portal' => 'portal-a'];
		$low  = $jwt->createSession(subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'low'], options: ['trust' => 'low', 'context' => $bind]);
		$high = $jwt->createSession(subject: ['subjectRef' => 's2', 'audience' => 'client', 'organisation' => 'org-1', 'jti' => 'high'], options: ['trust' => 'substantial', 'context' => $bind]);
		$rows = ['low' => ['jti' => 'low'], 'high' => ['jti' => 'high']];

		$scope = $this->createMock(PortalSessionScope::class);
		$scope->method('admits')->willReturnCallback(fn (string $portal, string $trust): bool => $trust !== 'low');

		$this->assertNull(actual: $this->resolver(rows: $rows, scope: $scope)->resolveFromBearer('Bearer ' . $low));
		$this->assertSame(expected: 'substantial', actual: $this->resolver(rows: $rows, scope: $scope)->resolveFromBearer('Bearer ' . $high)['trust']);

	}//end testASessionBelowTheServingPortalsFloorResolvesToNoSubject()

	/**
	 * An admitted eHerkenning session's company is kept for this request's
	 * readers; a refused bearer leaves nothing behind.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#1
	 */
	public function testAnAdmittedSessionsCompanyIsKeptForTheRequest(): void {
		$jwt = new PortalJwtService(signingSecret: self::SECRET);
		$company = $jwt->createSession(subject: ['subjectRef' => 'emp-1', 'audience' => 'employer', 'organisation' => 'org-1', 'jti' => 'live'], options: ['context' => ['kvk' => '12345678']]);
		$revoked = $jwt->createSession(subject: ['subjectRef' => 'emp-2', 'audience' => 'employer', 'organisation' => 'org-1', 'jti' => 'gone'], options: ['context' => ['kvk' => '87654321']]);
		$verified = new VerifiedSessionClaims();
		$verified->forget();
		$resolver = $this->resolver(rows: ['live' => ['jti' => 'live'], 'gone' => ['jti' => 'gone', 'revoked' => 'yes']]);

		$this->assertNotNull(actual: $resolver->resolveFromBearer(authorizationHeader: 'Bearer ' . $company));
		$this->assertNull(actual: $resolver->resolveFromBearer(authorizationHeader: 'Bearer ' . $revoked));

		$this->assertSame(expected: '12345678', actual: $verified->valueFor(scopeClaim: 'session.kvk', subjectRef: 'emp-1'));
		$this->assertNull(actual: $verified->valueFor(scopeClaim: 'session.kvk', subjectRef: 'emp-2'));
		$verified->forget();

	}//end testAnAdmittedSessionsCompanyIsKeptForTheRequest()

	/**
	 * A live reference session resolves to its reference, and one that lacks
	 * a field (here the case number) resolves to nothing.
	 *
	 * @return void
	 */
	public function testALiveReferenceSessionNeedsEveryField(): void {
		$jwt = new PortalJwtService(signingSecret: self::SECRET);
		$whole = $jwt->createReferenceSession(identity: ['subjectRef' => 'reference:abc', 'organisation' => 'org-1', 'jti' => 'ref'], case: ['reference' => 'Z-1', 'register' => 'dossiq', 'schema' => 'case']);
		$blank = $jwt->createReferenceSession(identity: ['subjectRef' => 'reference:abc', 'organisation' => 'org-1', 'jti' => 'ref'], case: ['reference' => '', 'register' => 'dossiq', 'schema' => 'case']);
		$resolver = $this->resolver(rows: ['ref' => ['jti' => 'ref']]);

		$this->assertSame(
			['subjectRef' => 'reference:abc', 'organisation' => 'org-1', 'caseReference' => 'Z-1', 'register' => 'dossiq', 'schema' => 'case', 'jti' => 'ref'],
			$resolver->resolveReferenceFromBearer('Bearer ' . $whole)
		);
		$this->assertNull($resolver->resolveReferenceFromBearer('Bearer ' . $blank));

	}//end testALiveReferenceSessionNeedsEveryField()

	/**
	 * A resolver over recorded session rows, keyed by jti.
	 *
	 * @param array<string, array<string, mixed>> $rows   The recorded sessions.
	 * @param string                              $secret The configured signing secret.
	 *
	 * @return BearerSessionResolver
	 */
	private function resolver(array $rows, string $secret = self::SECRET, ?PortalSessionScope $scope = null): BearerSessionResolver {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturnCallback(
			fn (string $app, string $key, string $default = '') => ($key === 'jwt_signing_secret' ? $secret : $default)
		);
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			fn (string $register, string $schema, string $scopeField, string $subjectRef) => (isset($rows[$subjectRef]) === true ? [$rows[$subjectRef]] : [])
		);
		$logger = $this->createMock(LoggerInterface::class);
		$revoker = new PortalSessionRevoker($reader, $this->createMock(PortalObjectWriter::class), $this->createMock(AuditTrailService::class), $logger);

		return new BearerSessionResolver(new SessionSigningKey($appConfig), new SessionRecords($reader, $revoker), $logger, $scope);

	}//end resolver()
}//end class
