<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Service\Signin
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Signin;

use OCA\Portaliq\Service\OidcClaimMapperService;
use OCA\Portaliq\Service\OidcStateStoreService;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\Signin\BrokerExchangeClient;
use OCA\Portaliq\Service\Signin\OrganisationLoginConfig;
use OCA\Portaliq\Service\Signin\BrokerLogin;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * T04, T05, T07: the broker login from start to minted session, over the real
 * organisation config, state store, exchange client and envelope check. Only
 * the HTTP answer, OpenRegister's rows, the account store and the session
 * minter are doubled.
 *
 * @spec openspec/specs/portal-broker-envelope-login/spec.md
 */
class BrokerLoginTest extends TestCase {

	/**
	 * The state rows, as OpenRegister would hold them.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $rows = [];

	/**
	 * What the exchange was asked, in order.
	 *
	 * @var array<int, array{url: string, options: array<string, mixed>}>
	 */
	private array $exchanged = [];

	/**
	 * What the account store was asked.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $accountCalls = [];

	/**
	 * What the session minter was asked.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $sessionCalls = [];

	/**
	 * The audience the found account holds, or null for a new account.
	 *
	 * @var string|null
	 */
	private ?string $accountAudience = null;

	/**
	 * Which collaborator fails: '' for none, or post, write, account, session.
	 *
	 * @var string
	 */
	private string $failing = '';


	/**
	 * The login over an organisation whose override is given, and an exchange
	 * that answers the given status and body.
	 *
	 * @param array<string, mixed> $overrides The organisation's override.
	 * @param int                  $status    The exchange's status.
	 * @param string               $body      The exchange's body.
	 *
	 * @return BrokerLogin
	 */
	private function login(array $overrides, int $status = 200, string $body = ''): BrokerLogin {
		$organisations = new class {
			/**
			 * @param string $slug The slug.
			 *
			 * @return object
			 */
			public function findBySlug(string $slug): object {
				if ($slug !== 'gemeente-x') {
					throw new \RuntimeException('not found');
				}

				return new class {
					public function getUuid(): string {
						return 'org-uuid-1';
					}

					public function getName(): string {
						return 'Gemeente X';
					}
				};
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($organisations);
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturnCallback(
			static fn (string $app, string $key, string $default = ''): string => match ($key) {
				'broker_secret_org-uuid-1' => 'consumer-secret-1',
				'org_presentation_org-uuid-1' => (string)json_encode($overrides),
				default => $default,
			}
		);
		$orgConfig = new OrganisationLoginConfig(
			new PortalOrganisationConfigService($container, $appConfig, $this->createMock(LoggerInterface::class), new OidcClaimMapperService()),
			$appConfig
		);

		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$response->method('getBody')->willReturn($body);
		$client = $this->createMock(IClient::class);
		$client->method('post')->willReturnCallback(
			function (string $url, array $options) use ($response): IResponse {
				$this->exchanged[] = ['url' => $url, 'options' => $options];
				if ($this->failing === 'post') {
					throw new \RuntimeException('connection refused');
				}

				return $response;
			}
		);
		$clients = $this->createMock(IClientService::class);
		$clients->method('newClient')->willReturn($client);

		$accounts = $this->getMockBuilder(PortalAccountService::class)->disableOriginalConstructor()->onlyMethods(['findOrCreate'])->getMock();
		$accounts->method('findOrCreate')->willReturnCallback(
			function (...$args): ?array {
				$this->accountCalls[] = $args;
				if ($this->failing === 'account') {
					return null;
				}

				if ($this->accountAudience !== null) {
					return ['subjectRef' => 'subject-9', 'isNew' => false, 'audience' => $this->accountAudience];
				}

				return ['subjectRef' => 'subject-9', 'isNew' => true];
			}
		);
		$session = $this->getMockBuilder(PortalSessionService::class)->disableOriginalConstructor()->onlyMethods(['issueBrokerSession'])->getMock();
		$session->method('issueBrokerSession')->willReturnCallback(
			function (array $login, string $wayIn): ?array {
				// subjectRef, audience, organisation, trust, roles, attributes, portal, way in.
				$this->sessionCalls[] = [
					$login['subjectRef'],
					$login['audience'],
					$login['organisation'],
					$login['trust'],
					$login['roles'],
					$login['attributes'],
					$login['portal'],
					$wayIn,
				];
				if ($this->failing === 'session') {
					return null;
				}

				return ['token' => 'bearer-1', 'jti' => 'j1'];
			}
		);

		return new BrokerLogin(
			$orgConfig,
			new OidcStateStoreService($this->writer(), $this->reader()),
			new BrokerExchangeClient($clients, $this->createMock(LoggerInterface::class)),
			$accounts,
			$session
		);
	}//end login()


	/**
	 * The organisation's override with DigiD routed to a complete broker.
	 *
	 * @return array<string, mixed>
	 */
	private function routed(): array {
		return [
			'loginRoutes' => ['digid' => 'broker'],
			'broker' => [
				'startUrl' => 'https://integriq.example/idp/start',
				'exchangeUrl' => 'https://integriq.example/api/idp/envelope/exchange',
				'consumerId' => 'portaliq-venray',
			],
			'oidc' => ['eherkenning' => ['issuer' => 'https://idp.example', 'clientId' => 'c1']],
		];
	}//end routed()


	/**
	 * The organisation's override with one provider routed to a complete broker.
	 *
	 * @param string $provider The provider.
	 *
	 * @return array<string, mixed>
	 */
	private function routedFor(string $provider): array {
		$routed = $this->routed();
		$routed['loginRoutes'] = [$provider => 'broker'];
		unset($routed['oidc']);
		return $routed;
	}//end routedFor()


	/**
	 * The writer over $this->rows.
	 *
	 * @return PortalObjectWriter
	 */
	private function writer(): PortalObjectWriter {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('createObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, array $data): ?array {
				if ($this->failing === 'write') {
					return null;
				}

				$data['uuid'] = 'row-' . (count($this->rows) + 1);
				$this->rows[$data['uuid']] = $data;
				return $data;
			}
		);
		$writer->method('updateObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, array $data): ?array {
				if (isset($this->rows[$id]) === false) {
					return null;
				}

				$this->rows[$id] = array_merge($this->rows[$id], $data);
				return $this->rows[$id];
			}
		);
		return $writer;
	}//end writer()


	/**
	 * The reader over $this->rows.
	 *
	 * @return PortalObjectReader
	 */
	private function reader(): PortalObjectReader {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			fn (string $register, string $schema, string $scopeField, string $subjectRef): array => array_values(
				array_filter($this->rows, static fn (array $row): bool => ($row[$scopeField] ?? null) === $subjectRef)
			)
		);
		return $reader;
	}//end reader()


	/**
	 * The relay state the start wrote into integriq's address.
	 *
	 * @param string $url The start address.
	 *
	 * @return array<string, string>
	 */
	private function queryOf(string $url): array {
		parse_str((string)parse_url($url, PHP_URL_QUERY), $query);
		return $query;
	}//end queryOf()


	/**
	 * A body integriq answers for a DigiD login at gemeente-x, fresh now.
	 *
	 * @param array<string, mixed> $change Claims to change.
	 *
	 * @return string
	 */
	private function exchangeBody(array $change = []): string {
		$claims = array_merge(BrokerEnvelopeCheckTest::claims(), ['iat' => (time() - 5), 'exp' => (time() + 55)], $change);
		return (string)json_encode(['envelope' => BrokerEnvelopeCheckTest::envelope($claims)]);
	}//end exchangeBody()


	/**
	 * T04: the start sends the browser to integriq with the organisation, the
	 * provider, the trust asked for, the consumer and a relay state that is
	 * also the single-use row's key.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 */
	public function testStartRedirectsWithRelayState(): void {
		$url = $this->login($this->routed())->start(org: 'gemeente-x', provider: 'digid', returnTo: '/apps/portaliq/portal', callbackUrl: 'https://portal.example/callback');

		$this->assertStringStartsWith('https://integriq.example/idp/start?', (string)$url);
		$query = $this->queryOf((string)$url);
		$this->assertSame('gemeente-x', $query['organisation']);
		$this->assertSame('digid', $query['provider']);
		$this->assertSame('substantial', $query['trust']);
		$this->assertSame('portaliq-venray', $query['consumer']);
		$this->assertSame('https://portal.example/callback', $query['returnUrl']);
		$this->assertStringNotContainsString('consumer-secret-1', (string)$url);

		$row = array_values($this->rows)[0];
		// Integriq reads and hands back `relayState` (digid-eherkenning-auth-adapter
		// REQ-IDP-001); a `state` it does not read came back empty.
		$this->assertSame($query['relayState'], $row['state']);
		$this->assertArrayNotHasKey('state', $query);
		$this->assertSame('broker', $row['route']);
		$this->assertSame('gemeente-x', $row['org']);
	}//end testStartRedirectsWithRelayState()


	/**
	 * T04: a provider this organisation routes to its own OIDC broker cannot
	 * be started here, and nothing is written.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 */
	public function testStartRefusesAnOidcRoutedProvider(): void {
		$login = $this->login($this->routed());
		$this->assertNull($login->start(org: 'gemeente-x', provider: 'eherkenning', returnTo: '/p', callbackUrl: 'https://p/cb'));
		$this->assertNull($login->start(org: 'gemeente-y', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'), 'an unknown organisation');
		$this->assertNull($login->start(org: 'gemeente-x', provider: 'generic', returnTo: '/p', callbackUrl: 'https://p/cb'));
		$this->assertSame([], $this->rows);
	}//end testStartRefusesAnOidcRoutedProvider()


	/**
	 * A provider the organisation explicitly routes to `oidc` is not started
	 * on the broker route, even when that organisation also has a complete
	 * broker configured for another provider: nothing is written.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 */
	public function testAnExplicitlyOidcRoutedProviderIsNotStartedBesideACompleteBroker(): void {
		$routed = $this->routed();
		$routed['loginRoutes'] = ['digid' => 'broker', 'eherkenning' => 'oidc'];
		$login = $this->login($routed);

		$this->assertNull($login->start(org: 'gemeente-x', provider: 'eherkenning', returnTo: '/p', callbackUrl: 'https://p/cb'));
		$this->assertSame([], $this->rows);

		// The same organisation's broker-routed provider still starts, so
		// the refusal above is the route, not a missing broker.
		$this->assertNotNull($login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'));
		$this->assertCount(1, $this->rows);
	}//end testAnExplicitlyOidcRoutedProviderIsNotStartedBesideACompleteBroker()


	/**
	 * T07: the envelope becomes an ordinary session with integriq's trust, and
	 * the account is keyed on the provider and the envelope's subject.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-envelope-becomes-an-ordinary-portal-session-req-bel-005
	 */
	public function testEnvelopeMintsASessionWithItsTrust(): void {
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/apps/portaliq/portal', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertSame(['token' => 'bearer-1', 'returnTo' => '/apps/portaliq/portal'], $login->complete(state: $state, code: 'one-time-code'));

		$this->assertSame('https://integriq.example/api/idp/envelope/exchange', $this->exchanged[0]['url']);
		$this->assertSame('Bearer consumer-secret-1', $this->exchanged[0]['options']['headers']['Authorization']);
		$this->assertSame(['code' => 'one-time-code', 'consumer' => 'portaliq-venray'], $this->exchanged[0]['options']['json']);
		// the identity and the proposed audience; no subject override and no
		// verified e-mail (the broker supplies none).
		$this->assertSame([['identityType' => 'digid', 'identityRef' => 'pseudonym-3f2a', 'organisation' => 'gemeente-x'], ['audience' => 'client']], $this->accountCalls[0]);
		// subjectRef, audience, organisation, trust, roles, and no branch:
		// integriq's envelope carries none yet (signin-eherkenning-branch),
		// and no OIDC provider: integriq's route has no broker sign-out
		// (signin-session-idle-warning-and-sso D6), no company KVK number
		// (site-mandates-the-represented-manage D8), and a DigiD envelope carries
		// no disclosed attributes (resident-identity-in-forms T05).
		$this->assertSame(['subject-9', 'client', 'gemeente-x', 'substantial', ['client:read'], [], '', 'digid'], $this->sessionCalls[0]);
	}//end testEnvelopeMintsASessionWithItsTrust()


	/**
	 * portal-scoping-and-auth Task 4: a broker login started on a portal mints
	 * a session bound to that portal, carried through the login state.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 */
	public function testABrokerSessionIsBoundToThePortalTheLoginStartedOn(): void {
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/apps/portaliq/portal', callbackUrl: 'https://p/cb', portal: 'portal-a'))['relayState'];

		$this->assertSame(['token' => 'bearer-1', 'returnTo' => '/apps/portaliq/portal'], $login->complete(state: $state, code: 'one-time-code'));
		$this->assertSame('portal-a', $this->sessionCalls[0][6]);
	}//end testABrokerSessionIsBoundToThePortalTheLoginStartedOn()


	/**
	 * A Yivi login through the broker signs in a `yivi` account and hands the
	 * disclosed attributes, and nothing else, to the session.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T05
	 */
	public function testAYiviEnvelopeMintsASessionWithTheDisclosedAttributes(): void {
		$routed = $this->routed();
		$routed['loginRoutes'] = ['yivi' => 'broker'];
		$body = $this->exchangeBody(
			[
				'provider' => 'yivi',
				'trust' => 'low',
				'attributes' => ['pbdf.gemeente.personalData.fullname' => 'Sanne de Vries', 'nickname' => 'S'],
			]
		);
		$login = $this->login($routed, 200, $body);
		$query = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'yivi', returnTo: '/apps/portaliq/portal', callbackUrl: 'https://p/cb'));
		$this->assertSame('yivi', $query['provider']);

		$this->assertSame(['token' => 'bearer-1', 'returnTo' => '/apps/portaliq/portal'], $login->complete(state: $query['relayState'], code: 'one-time-code'));

		$this->assertSame([['identityType' => 'yivi', 'identityRef' => 'pseudonym-3f2a', 'organisation' => 'gemeente-x'], ['audience' => 'client']], $this->accountCalls[0]);
		$this->assertSame(
			['subject-9', 'client', 'gemeente-x', 'low', ['client:read'], ['pbdf.gemeente.personalData.fullname' => 'Sanne de Vries'], '', 'yivi'],
			$this->sessionCalls[0]
		);
	}//end testAYiviEnvelopeMintsASessionWithTheDisclosedAttributes()


	/**
	 * An eHerkenning envelope mints a business session: identity type
	 * `eherkenning`, audience `supplier`.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-an-eherkenning-sign-in-is-a-business-sign-in-req-see-001
	 */
	public function testAnEherkenningEnvelopeMintsASupplierSession(): void {
		$login = $this->login($this->routedFor('eherkenning'), 200, $this->exchangeBody(['provider' => 'eherkenning', 'sub' => 'kvk-12345678', 'subType' => 'kvk']));
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'eherkenning', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertSame('bearer-1', $login->complete(state: $state, code: 'one-time-code')['token']);
		$this->assertSame([['identityType' => 'eherkenning', 'identityRef' => 'kvk-12345678', 'organisation' => 'gemeente-x'], ['audience' => 'supplier']], $this->accountCalls[0]);
		$this->assertSame('supplier', $this->sessionCalls[0][1]);
		$this->assertSame(['supplier:read'], $this->sessionCalls[0][4]);
		// The way in reaches the session for the Beveiliging card; a broker
		// session sets no OIDC `provider`, which picks the sign-out and the mandate party.
		$this->assertSame('eherkenning', $this->sessionCalls[0][7]);
	}//end testAnEherkenningEnvelopeMintsASupplierSession()


	/**
	 * An eIDAS envelope mints a visitor's session: identity type `eidas`,
	 * audience `client`, and the trust integriq states.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-an-eidas-sign-in-is-a-visitor-from-another-eu-country-req-see-002
	 */
	public function testAnEidasEnvelopeMintsAClientSession(): void {
		$login = $this->login($this->routedFor('eidas'), 200, $this->exchangeBody(['provider' => 'eidas', 'sub' => 'DE/NL/0123456789', 'subType' => 'eidas']));
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'eidas', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertSame('bearer-1', $login->complete(state: $state, code: 'one-time-code')['token']);
		$this->assertSame([['identityType' => 'eidas', 'identityRef' => 'DE/NL/0123456789', 'organisation' => 'gemeente-x'], ['audience' => 'client']], $this->accountCalls[0]);
		$this->assertSame('client', $this->sessionCalls[0][1]);
		$this->assertSame('substantial', $this->sessionCalls[0][3]);
	}//end testAnEidasEnvelopeMintsAClientSession()


	/**
	 * An eHerkenning account that names its own audience keeps it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-an-eherkenning-sign-in-is-a-business-sign-in-req-see-001
	 */
	public function testAnEherkenningAccountThatNamesItsAudienceKeepsIt(): void {
		$this->accountAudience = 'employer';
		$login = $this->login($this->routedFor('eherkenning'), 200, $this->exchangeBody(['provider' => 'eherkenning', 'sub' => 'kvk-12345678', 'subType' => 'kvk']));
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'eherkenning', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertSame('bearer-1', $login->complete(state: $state, code: 'one-time-code')['token']);
		$this->assertSame('supplier', $this->accountCalls[0][1]['audience']);
		$this->assertSame('employer', $this->sessionCalls[0][1]);
	}//end testAnEherkenningAccountThatNamesItsAudienceKeepsIt()


	/**
	 * An account an app invited as `employer` signs in through the broker:
	 * the session takes the account's audience, not the preset's.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-existing-accounts-audience-wins-over-the-sign-in-routes
	 */
	public function testAnInvitedAccountKeepsItsAudience(): void {
		$this->accountAudience = 'employer';
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertSame('bearer-1', $login->complete(state: $state, code: 'one-time-code')['token']);
		$this->assertSame('client', $this->accountCalls[0][1]['audience']);
		$this->assertSame('employer', $this->sessionCalls[0][1]);
		$this->assertSame(['employer:read'], $this->sessionCalls[0][4]);
	}//end testAnInvitedAccountKeepsItsAudience()


	/**
	 * T07: a trust value the portal does not know is under-privileged to low.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-envelope-becomes-an-ordinary-portal-session-req-bel-005
	 */
	public function testUnknownTrustBecomesLow(): void {
		$login = $this->login($this->routed(), 200, $this->exchangeBody(['trust' => 'eidas-high']));
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertNotNull($login->complete(state: $state, code: 'c'));
		$this->assertSame('low', $this->sessionCalls[0][3]);
	}//end testUnknownTrustBecomesLow()


	/**
	 * T05: a state written for the OIDC route cannot complete a broker login,
	 * and integriq is not asked.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-callback-redeems-the-code-once-over-the-authenticated-exchange-req-bel-003
	 */
	public function testCallbackRefusesAnOidcState(): void {
		$this->rows['row-1'] = [
			'uuid' => 'row-1', 'state' => 'oidc-state', 'nonce' => 'n', 'codeVerifier' => 'v', 'org' => 'gemeente-x',
			'provider' => 'digid', 'returnTo' => '/p', 'expiresAt' => (new \DateTimeImmutable('+5 minutes'))->format(DATE_ATOM), 'used' => false,
		];

		$this->assertNull($this->login($this->routed(), 200, $this->exchangeBody())->complete(state: 'oidc-state', code: 'c'));
		$this->assertSame([], $this->exchanged);
		$this->assertSame([], $this->sessionCalls);
	}//end testCallbackRefusesAnOidcState()


	/**
	 * T05: anything but a 200 with an envelope ends the login, and so does a
	 * replay of a callback that already succeeded.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-callback-redeems-the-code-once-over-the-authenticated-exchange-req-bel-003
	 */
	public function testCallbackRefusesANon200Exchange(): void {
		foreach ([[401, '{"error":"unauthorized"}'], [200, '{"envelope":""}'], [200, 'not json'], [500, '']] as [$status, $body]) {
			$this->rows = [];
			$login = $this->login($this->routed(), $status, $body);
			$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];
			$this->assertSame(['token' => '', 'returnTo' => '/p'], $login->complete(state: $state, code: 'c'), $status . ' ' . $body);
		}

		$this->assertSame([], $this->sessionCalls);
		$this->assertSame([], $this->accountCalls, 'no account is created for a refused exchange');

		$this->rows = [];
		$this->exchanged = [];
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];
		$this->assertNotNull($login->complete(state: $state, code: 'c'));
		$this->assertNull($login->complete(state: $state, code: 'c'), 'a replayed callback is refused');
		$this->assertCount(1, $this->exchanged, 'the replay never reached integriq');
	}//end testCallbackRefusesANon200Exchange()


	/**
	 * T06 in the flow: an envelope minted for another organisation is refused
	 * after the exchange, and no session is minted.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-every-claim-portaliq-acts-on-is-checked-req-bel-004
	 */
	public function testAnEnvelopeForAnotherOrganisationIsRefused(): void {
		$login = $this->login($this->routed(), 200, $this->exchangeBody(['organisation' => 'gemeente-y']));
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		// A failure after the state row is spent still names where the login
		// started, so the failure message shows on that portal.
		$this->assertSame(['token' => '', 'returnTo' => '/p'], $login->complete(state: $state, code: 'c'));
		$this->assertSame([], $this->accountCalls);
	}//end testAnEnvelopeForAnotherOrganisationIsRefused()

	/**
	 * A login started for DigiD whose exchange returns an eHerkenning
	 * envelope mints no session; the failure still names the portal.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#scenario-an-envelope-for-another-provider-is-refused
	 */
	public function testAnEnvelopeForAnotherProviderIsRefused(): void {
		$login = $this->login($this->routed(), 200, $this->exchangeBody(['provider' => 'eherkenning']));
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertSame(['token' => '', 'returnTo' => '/p'], $login->complete(state: $state, code: 'c'));
		$this->assertSame([], $this->accountCalls);
		$this->assertSame([], $this->sessionCalls);
	}//end testAnEnvelopeForAnotherProviderIsRefused()



	/**
	 * A start address that already carries a query gets the login's
	 * parameters appended with `&`, not a second `?`.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 */
	public function testAStartAddressWithAQueryKeepsIt(): void {
		$overrides = $this->routed();
		$overrides['broker']['startUrl'] = 'https://integriq.example/idp/start?tenant=7';

		$url = (string)$this->login($overrides)->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb');

		$this->assertStringStartsWith('https://integriq.example/idp/start?tenant=7&organisation=gemeente-x&', $url);
		$this->assertSame('7', $this->queryOf($url)['tenant']);
	}//end testAStartAddressWithAQueryKeepsIt()


	/**
	 * A broker route without a complete broker configuration, or a state row
	 * that cannot be written, starts nothing.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-broker-start-binds-the-login-to-one-organisation-and-one-provider-req-bel-002
	 */
	public function testStartRefusesAnIncompleteBrokerOrAnUnwrittenState(): void {
		$incomplete = $this->routed();
		unset($incomplete['broker']['exchangeUrl']);
		$this->assertNull($this->login($incomplete)->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'));
		$this->assertSame([], $this->rows);

		$this->failing = 'write';
		$this->assertNull($this->login($this->routed())->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'));
	}//end testStartRefusesAnIncompleteBrokerOrAnUnwrittenState()


	/**
	 * A callback without a state or a code is refused before any row is
	 * spent or integriq is asked.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-callback-redeems-the-code-once-over-the-authenticated-exchange-req-bel-003
	 */
	public function testACallbackWithoutStateOrCodeIsRefused(): void {
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];

		$this->assertNull($login->complete(state: '', code: 'c'));
		$this->assertNull($login->complete(state: $state, code: ''));
		$this->assertSame([], $this->exchanged);
		$this->assertNotNull($login->complete(state: $state, code: 'c'), 'the row was not spent by the refused calls');
	}//end testACallbackWithoutStateOrCodeIsRefused()


	/**
	 * A broker the organisation removed between start and callback, or an
	 * exchange that cannot be reached, ends the login on the portal it
	 * started from.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-callback-redeems-the-code-once-over-the-authenticated-exchange-req-bel-003
	 */
	public function testALostBrokerOrAnUnreachableExchangeEndsTheLogin(): void {
		$state = $this->queryOf((string)$this->login($this->routed())->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];
		$this->assertSame(['token' => '', 'returnTo' => '/p'], $this->login([])->complete(state: $state, code: 'c'));
		$this->assertSame([], $this->exchanged);

		$this->rows = [];
		$this->failing = 'post';
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];
		$this->assertSame(['token' => '', 'returnTo' => '/p'], $login->complete(state: $state, code: 'c'));
		$this->assertCount(1, $this->exchanged);
		$this->assertSame([], $this->accountCalls);
	}//end testALostBrokerOrAnUnreachableExchangeEndsTheLogin()


	/**
	 * No account, or no session issued for it, ends a checked login without
	 * a token.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-envelope-becomes-an-ordinary-portal-session-req-bel-005
	 */
	public function testNoAccountOrNoSessionEndsTheLoginWithoutAToken(): void {
		$this->failing = 'account';
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];
		$this->assertSame(['token' => '', 'returnTo' => '/p'], $login->complete(state: $state, code: 'c'));
		$this->assertSame([], $this->sessionCalls);

		$this->rows = [];
		$this->failing = 'session';
		$login = $this->login($this->routed(), 200, $this->exchangeBody());
		$state = $this->queryOf((string)$login->start(org: 'gemeente-x', provider: 'digid', returnTo: '/p', callbackUrl: 'https://p/cb'))['relayState'];
		$this->assertSame(['token' => '', 'returnTo' => '/p'], $login->complete(state: $state, code: 'c'));
		$this->assertCount(1, $this->sessionCalls);
	}//end testNoAccountOrNoSessionEndsTheLoginWithoutAToken()
}//end class
