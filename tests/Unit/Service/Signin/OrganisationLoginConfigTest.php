<?php

/**
 * OrganisationLoginConfigTest
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Signin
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

namespace OCA\Portaliq\Tests\Unit\Service\Signin;

use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\Signin\BrokerLoginRoute;
use OCA\Portaliq\Service\Signin\LoginProviders;
use OCA\Portaliq\Service\Signin\OrganisationLoginConfig;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * An organisation's sign-in settings: its presentation, its broker secret
 * (stored sensitive, never shown) and the login route per provider.
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md
 */
class OrganisationLoginConfigTest extends TestCase {

	/**
	 * The stored presentation of the Zuiddrecht organisation.
	 */
	private const PRESENTATION = ['uuid' => 'org-1', 'overrides' => ['digid' => ['enabled' => true]]];


	/**
	 * A blank slug, or an organisation without a presentation, has none, no
	 * broker settings, and the plain OIDC login route.
	 *
	 * @return void
	 */
	public function testNoPresentationMeansNoSettingsAndThePlainRoute(): void {
		$orgConfig = $this->createMock(PortalOrganisationConfigService::class);
		$orgConfig->expects($this->once())->method('presentationFor')->with('unknown')->willReturn(null);
		$config = new OrganisationLoginConfig($orgConfig, $this->createMock(IAppConfig::class));

		$this->assertNull($config->presentationFor('  '));
		$this->assertNull($config->resolveBrokerConfig('', 'digid'));
		$this->assertSame(BrokerLoginRoute::ROUTE_OIDC, $config->loginRouteFor('unknown', 'digid'));
	}//end testNoPresentationMeansNoSettingsAndThePlainRoute()


	/**
	 * The presentation says whether a broker secret is stored, never the secret.
	 *
	 * @return void
	 */
	public function testThePresentationSaysWhetherASecretIsStoredButNotWhichOne(): void {
		$with = $this->config(secret: 's3cret')->presentationFor('zuiddrecht');
		$this->assertSame(self::PRESENTATION + ['hasBrokerSecret' => true], $with);
		$this->assertStringNotContainsString('s3cret', json_encode($with));

		$this->assertFalse($this->config(secret: '')->presentationFor('zuiddrecht')['hasBrokerSecret']);
	}//end testThePresentationSaysWhetherASecretIsStoredButNotWhichOne()


	/**
	 * Broker settings come from the overrides and the stored secret, and name
	 * the organisation; none when the provider has none.
	 *
	 * @return void
	 */
	public function testBrokerSettingsComeFromTheOverridesAndTheSecret(): void {
		$providers = $this->createMock(LoginProviders::class);
		$providers->method('brokerSettings')->willReturnCallback(
			static fn (array $overrides, string $brokerSecret, string $provider): ?array => ($provider === 'digid' ? ['secret' => $brokerSecret, 'enabled' => $overrides['digid']['enabled']] : null)
		);
		$config = $this->config(secret: 's3cret', providers: $providers);

		$this->assertSame(['secret' => 's3cret', 'enabled' => true, 'organisationUuid' => 'org-1'], $config->resolveBrokerConfig('zuiddrecht', 'digid'));
		$this->assertNull($config->resolveBrokerConfig('zuiddrecht', 'eherkenning'));
	}//end testBrokerSettingsComeFromTheOverridesAndTheSecret()


	/**
	 * The login route is the broker route's answer for the organisation's overrides.
	 *
	 * @return void
	 */
	public function testTheLoginRouteFollowsTheOverrides(): void {
		$route = $this->createMock(BrokerLoginRoute::class);
		$route->expects($this->once())->method('routeFor')->with(self::PRESENTATION['overrides'], 'digid')->willReturn('broker');
		$orgConfig = $this->createMock(PortalOrganisationConfigService::class);
		$orgConfig->method('presentationFor')->willReturn(self::PRESENTATION);

		$config = new OrganisationLoginConfig($orgConfig, $this->createMock(IAppConfig::class), new LoginProviders(), $route);

		$this->assertSame('broker', $config->loginRouteFor('zuiddrecht', 'digid'));
	}//end testTheLoginRouteFollowsTheOverrides()


	/**
	 * Writing needs an organisation: a blank uuid writes nothing.
	 *
	 * @return void
	 */
	public function testWritesNeedAnOrganisation(): void {
		$orgConfig = $this->createMock(PortalOrganisationConfigService::class);
		$orgConfig->expects($this->once())->method('writePresentation')->with('org-1', ['a' => 1])->willReturn(true);
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->expects($this->never())->method('setValueString');
		$config = new OrganisationLoginConfig($orgConfig, $appConfig);

		$this->assertFalse($config->writePresentation('', ['a' => 1]));
		$this->assertTrue($config->writePresentation('org-1', ['a' => 1]));
		$this->assertFalse($config->setBrokerSecret('', 'x'));
	}//end testWritesNeedAnOrganisation()


	/**
	 * The broker secret is stored per organisation, as a sensitive value.
	 *
	 * @return void
	 */
	public function testTheBrokerSecretIsStoredSensitivePerOrganisation(): void {
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->expects($this->once())->method('setValueString')
			->with('portaliq', LoginProviders::SECRET_KEY_PREFIX . 'org-1', 'new-secret', false, true)
			->willReturn(true);
		$config = new OrganisationLoginConfig($this->createMock(PortalOrganisationConfigService::class), $appConfig);

		$this->assertTrue($config->setBrokerSecret('org-1', 'new-secret'));
	}//end testTheBrokerSecretIsStoredSensitivePerOrganisation()


	/**
	 * A config for the Zuiddrecht presentation with one stored secret.
	 *
	 * @param string              $secret    The stored broker secret, or ''.
	 * @param LoginProviders|null $providers The providers, or the real ones.
	 *
	 * @return OrganisationLoginConfig
	 */
	private function config(string $secret, ?LoginProviders $providers = null): OrganisationLoginConfig {
		$orgConfig = $this->createMock(PortalOrganisationConfigService::class);
		$orgConfig->method('presentationFor')->with('zuiddrecht')->willReturn(self::PRESENTATION);
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturnCallback(
			static fn (string $app, string $key, string $default = ''): string => ($app === 'portaliq' && $key === LoginProviders::SECRET_KEY_PREFIX . 'org-1' ? $secret : $default)
		);

		return new OrganisationLoginConfig($orgConfig, $appConfig, $providers ?? new LoginProviders());
	}//end config()
}//end class
