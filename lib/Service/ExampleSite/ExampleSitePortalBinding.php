<?php

/**
 * Portaliq Example Site Portal Binding
 *
 * Fills the parts of an example portal that only the instance can name: the
 * organisation it binds to and the address of a logo the app ships.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\ExampleSite
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/example-site/spec.md#requirement-an-example-portal-may-bind-the-instances-default-organisation
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

use OCA\Portaliq\AppInfo\Application;
use OCP\IURLGenerator;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Binds an example portal declaration to the instance it is installed on.
 *
 * WHY. A declaration names its organisation by slug, but an example site is
 * installed on instances whose organisations it cannot know. A slug that
 * names no organisation makes every portal read and write refuse ("the portal
 * organisation does not resolve"). So a declaration may say
 * `bindsDefaultOrganisation: true`, and the install writes the slug of the
 * instance's default organisation instead. The same holds for a logo the app
 * ships: its address depends on where the app is served, so a declaration
 * names it as `logoAsset` (a path under the app's `img/`).
 *
 * Only a new portal is written this way; an existing portal row is never
 * changed by an install.
 */
class ExampleSitePortalBinding {
	/**
	 * OpenRegister's organisation service, resolved by name so portaliq loads without it.
	 */
	private const ORGANISATION_SERVICE = 'OCA\\OpenRegister\\Service\\OrganisationService';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Hands out OpenRegister's organisation service.
	 * @param IURLGenerator      $urls      Builds the address of an app image.
	 * @param LoggerInterface    $logger    Names what could not be bound.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly IURLGenerator $urls,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The declaration with its portal bound to this instance.
	 *
	 * `bindsDefaultOrganisation: true` sets `organisation` to the default
	 * organisation's slug; when that cannot be resolved the declared value
	 * stays. `logoAsset` sets `logo` to the image's address when the portal
	 * declares no `logo` of its own. Both keys are removed: the portal schema
	 * does not know them.
	 *
	 * @param array<string, mixed> $site A declaration from ExampleSiteCatalogue.
	 *
	 * @return array<string, mixed> The declaration as it is installed.
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-an-example-portal-may-bind-the-instances-default-organisation
	 * @spec openspec/specs/example-site/spec.md#requirement-an-example-portal-may-name-a-logo-the-app-ships
	 */
	public function bound(array $site): array {
		$portal = ($site['portal'] ?? null);
		if (is_array($portal) === false) {
			return $site;
		}

		$binds = (($portal['bindsDefaultOrganisation'] ?? false) === true);
		$asset = ($portal['logoAsset'] ?? null);
		$lightAsset = ($portal['logoInverseAsset'] ?? null);
		unset($portal['bindsDefaultOrganisation'], $portal['logoAsset'], $portal['logoInverseAsset']);

		if ($binds === true) {
			$slug = $this->defaultOrganisationSlug();
			if ($slug !== '') {
				$portal['organisation'] = $slug;
			}
		}

		$portal = $this->withAssetLogo(portal: $portal, asset: $asset, key: 'logo');

		// The light logo for a dark footer band (mijn-kvk-footer), the same way.
		$portal = $this->withAssetLogo(portal: $portal, asset: $lightAsset, key: 'logoInverse');

		$site['portal'] = $portal;

		return $site;
	}//end bound()

	/**
	 * The portal with `$key` set to the shipped image's address, when the
	 * asset names one and the portal declares no value of its own.
	 *
	 * @param array<string, mixed> $portal The portal declaration.
	 * @param mixed                $asset  The declared asset path.
	 * @param string               $key    The logo key to fill.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-an-example-portal-may-name-a-logo-the-app-ships
	 */
	private function withAssetLogo(array $portal, mixed $asset, string $key): array {
		if (is_string($asset) === false || trim($asset) === '' || trim((string) ($portal[$key] ?? '')) !== '') {
			return $portal;
		}

		$address = $this->imageAddress(path: trim($asset));
		if ($address !== '') {
			$portal[$key] = $address;
		}

		return $portal;
	}//end withAssetLogo()

	/**
	 * The slug of the instance's default organisation, or '' when it has none.
	 *
	 * @return string
	 */
	private function defaultOrganisationSlug(): string {
		try {
			$organisations = $this->container->get(self::ORGANISATION_SERVICE);
			return trim((string) $organisations->ensureDefaultOrganisation()->getSlug());
		} catch (Throwable $e) {
			$this->logger->warning(
				'Portaliq: the default organisation could not be resolved, the example portal keeps its declared organisation',
				['reason' => $e->getMessage()]
			);
			return '';
		}
	}//end defaultOrganisationSlug()

	/**
	 * The root-relative address of an image under this app's `img/`, or ''.
	 *
	 * @param string $path The path under `img/`, e.g. `example-sites/kvk-logo.svg`.
	 *
	 * @return string
	 */
	private function imageAddress(string $path): string {
		if (str_contains($path, '..') === true) {
			return '';
		}

		try {
			return $this->urls->imagePath(Application::APP_ID, $path);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: the example portal logo is not shipped', ['logoAsset' => $path, 'reason' => $e->getMessage()]);
			return '';
		}
	}//end imageAddress()
}//end class
