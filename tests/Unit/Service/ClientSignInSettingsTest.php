<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Test
 * @package   OCA\Portaliq\Tests\Unit\Service
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\ClientSignInEntry;
use OCA\Portaliq\Service\ClientSignInLink;
use OCA\Portaliq\Service\ClientSignInSettings;
use OCA\Portaliq\Service\OidcClaimMapperService;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * The operator's client sign-in links over the real organisation config, with
 * app config held in memory, read back the way the client's team page reads them.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
class ClientSignInSettingsTest extends TestCase {

	/**
	 * The app config values.
	 *
	 * @var array<string, string>
	 */
	private array $config = [];

	/**
	 * Whether every write fails.
	 *
	 * @var bool
	 */
	private bool $refuseWrites = false;

	/**
	 * The organisation config the last settings() built.
	 *
	 * @var PortalOrganisationConfigService|null
	 */
	private ?PortalOrganisationConfigService $orgConfig = null;

	/**
	 * The portal every call is about.
	 */
	private const PORTAL = ['slug' => 'mijn-conduction', 'organisation' => 'conduction'];

	/**
	 * The settings over in-memory app config and one operator organisation.
	 *
	 * @return ClientSignInSettings
	 */
	private function settings(): ClientSignInSettings {
		$organisations = new class {
			/**
			 * @param string $slug The slug.
			 *
			 * @return object
			 */
			public function findBySlug(string $slug): object {
				if ($slug !== 'conduction') {
					throw new \RuntimeException('not found');
				}

				return new class {
					public function getUuid(): string {
						return 'org-uuid-1';
					}

					public function getName(): string {
						return 'Conduction';
					}
				};
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($organisations);
		$appConfig = $this->createMock(IAppConfig::class);
		$appConfig->method('getValueString')->willReturnCallback(fn (string $app, string $key, string $default = ''): string => ($this->config[$key] ?? $default));
		$appConfig->method('setValueString')->willReturnCallback(
			function (string $app, string $key, string $value): bool {
				// As Nextcloud does: false when refused or when the value is already held.
				if ($this->refuseWrites === true || ($this->config[$key] ?? null) === $value) {
					return false;
				}

				$this->config[$key] = $value;
				return true;
			}
		);

		$this->orgConfig = new PortalOrganisationConfigService($container, $appConfig, $this->createMock(LoggerInterface::class), new OidcClaimMapperService());
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			fn (string $register, string $schema, string $scopeField, string $subjectRef): array => $subjectRef === 'mijn-conduction' ? [self::PORTAL] : []
		);
		return new ClientSignInSettings($this->orgConfig, $reader);
	}//end settings()

	/**
	 * The link the client's team page reads for this client organisation.
	 *
	 * @param string $client The client organisation.
	 *
	 * @return array<string, mixed>
	 */
	private function teamPageLink(string $client): array {
		$presentation = (array)$this->orgConfig?->presentationFor(orgSlug: 'conduction');
		return (new ClientSignInLink())->for(overrides: (array)($presentation['overrides'] ?? []), clientOrganisation: $client);
	}//end teamPageLink()

	/**
	 * Scenario: the operator sets a client's sign-in link, and the client's team page reads it.
	 *
	 * @return void
	 */
	public function testTheOperatorSetsAClientsSignInLink(): void {
		$settings = $this->settings();
		$result   = $settings->save(portal: self::PORTAL, entry: new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => ' Zuiddrecht.NL ', 'since' => '2024-05-02']));

		$this->assertArrayNotHasKey('error', $result);
		$this->assertSame(
			[['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02']],
			$result['links']
		);
		$this->assertSame(
			['configured' => true, 'provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02'],
			$this->teamPageLink(client: 'zuiddrecht')
		);
	}//end testTheOperatorSetsAClientsSignInLink()

	/**
	 * Scenario: the operator removes a link; the team page then reads portal accounts.
	 *
	 * @return void
	 */
	public function testTheOperatorRemovesALink(): void {
		$settings = $this->settings();
		$settings->save(portal: self::PORTAL, entry: new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '']));
		$settings->save(portal: self::PORTAL, entry: new ClientSignInEntry(input: ['clientOrganisation' => 'noorderwaard', 'provider' => 'Google', 'domain' => '', 'since' => '']));

		$result = $settings->save(portal: self::PORTAL, entry: new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => '', 'domain' => '', 'since' => '']));

		$this->assertSame(['noorderwaard'], array_column($result['links'], 'clientOrganisation'));
		$this->assertFalse($this->teamPageLink(client: 'zuiddrecht')['configured']);
		$this->assertTrue($this->teamPageLink(client: 'noorderwaard')['configured'], 'another client keeps its link');
	}//end testTheOperatorRemovesALink()

	/**
	 * The rest of the override (theme, login routes) stays as it was.
	 *
	 * @return void
	 */
	public function testOtherOverridesStay(): void {
		$this->config['org_presentation_org-uuid-1'] = (string)json_encode(['theme' => 'conduction-new', 'loginRoutes' => ['digid' => 'broker']]);
		$settings = $this->settings();
		$settings->save(portal: self::PORTAL, entry: new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => '', 'since' => '']));

		$overrides = (array)$this->orgConfig?->presentationFor(orgSlug: 'conduction')['overrides'];
		$this->assertSame('conduction-new', $overrides['theme'] ?? null);
		$this->assertSame(['digid' => 'broker'], $overrides['loginRoutes'] ?? null);
	}//end testOtherOverridesStay()

	/**
	 * Saving a link the override already holds answers the links, not save_failed.
	 *
	 * @return void
	 */
	public function testSavingTheSameLinkAgainIsNotAFailure(): void {
		$settings = $this->settings();
		$entry    = new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => 'zuiddrecht.nl', 'since' => '2024-05-02']);
		$settings->save(portal: self::PORTAL, entry: $entry);

		$result = $settings->save(portal: self::PORTAL, entry: $entry);

		$this->assertArrayNotHasKey('error', $result);
		$this->assertSame(['zuiddrecht'], array_column($result['links'], 'clientOrganisation'));
	}//end testSavingTheSameLinkAgainIsNotAFailure()

	/**
	 * Removing a link the operator organisation does not hold is not a failure either.
	 *
	 * @return void
	 */
	public function testRemovingAnAbsentLinkIsNotAFailure(): void {
		$this->config['org_presentation_org-uuid-1'] = (string)json_encode(['clientSignIn' => []]);
		$result = $this->settings()->save(portal: self::PORTAL, entry: new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => '']));

		$this->assertSame(['organisation' => 'conduction', 'links' => []], $result);
	}//end testRemovingAnAbsentLinkIsNotAFailure()

	/**
	 * The portal is found by its slug, and an unknown slug finds none.
	 *
	 * @return void
	 */
	public function testThePortalIsFoundBySlug(): void {
		$settings = $this->settings();
		$this->assertSame(self::PORTAL, $settings->portalBySlug(slug: 'mijn-conduction'));
		$this->assertNull($settings->portalBySlug(slug: 'unknown'));
	}//end testThePortalIsFoundBySlug()

	/**
	 * A portal without a known organisation, and a write that fails.
	 *
	 * @return void
	 */
	public function testNoOrganisationAndAFailedWrite(): void {
		$settings = $this->settings();
		$this->assertNull($settings->view(portal: ['slug' => 'x', 'organisation' => 'unknown']));
		$this->assertSame(['error' => 'no_organisation'], $settings->save(portal: ['organisation' => 'unknown'], entry: new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => '', 'since' => ''])));

		$this->refuseWrites = true;
		$this->assertSame(['error' => 'save_failed'], $settings->save(portal: self::PORTAL, entry: new ClientSignInEntry(input: ['clientOrganisation' => 'zuiddrecht', 'provider' => 'Entra ID', 'domain' => '', 'since' => ''])));
	}//end testNoOrganisationAndAFailedWrite()

	/**
	 * The view lists the stored links sorted, without empty entries.
	 *
	 * @return void
	 */
	public function testTheViewListsTheLinksSorted(): void {
		$this->config['org_presentation_org-uuid-1'] = (string)json_encode(
			['clientSignIn' => ['zuiddrecht' => ['provider' => 'Entra ID'], 'aa' => ['provider' => ''], 'noorderwaard' => ['provider' => 'Google', 'domain' => 'NW.nl']]]
		);
		$view = $this->settings()->view(portal: self::PORTAL);

		$this->assertSame('conduction', $view['organisation']);
		$this->assertSame(['noorderwaard', 'zuiddrecht'], array_column($view['links'], 'clientOrganisation'));
		$this->assertSame('nw.nl', $view['links'][0]['domain']);
	}//end testTheViewListsTheLinksSorted()
}//end class
