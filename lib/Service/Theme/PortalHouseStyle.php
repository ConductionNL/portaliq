<?php
/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal wears the house style the theme app has active, when it sets none
 * of its own or when the instance asks every portal to follow it.
 *
 * @category  Service
 * @package   OCA\Portaliq\Service\Theme
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://github.com/ConductionNL/portaliq
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Theme;

use OCA\Portaliq\Kernel\Contracts\PortalThemeResolverInterface;
use OCP\IConfig;

/**
 * Decides which set a portal renders with: its own `theme`, or the theme
 * app's active set (its app config `token_set`, the house style Nextcloud
 * itself wears).
 *
 * - A portal without a theme of its own follows the house style.
 * - With this app's switch `theme_follows_house_style` = `1`, every portal
 *   follows it, so restyling the instance restyles its portals too. The
 *   portal's own brand tweaks (token overrides, logo, favicon) belong to the
 *   set it named, so they give way with it and the set's own logo shows.
 * - The theme app's stock set (`nextcloud`) is no house style: a portal then
 *   keeps what it has.
 *
 * Read per request from app config: a change is picked up on the next page
 * load, nothing is cached here.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-follows-the-instances-house-style-req-phs-001
 */
class PortalHouseStyle {

	/**
	 * This app's switch: `1` makes every portal follow the house style.
	 *
	 * @var string
	 */
	public const FOLLOW_KEY = 'theme_follows_house_style';

	/**
	 * The theme app's app config key that names its active set.
	 *
	 * @var string
	 */
	public const ACTIVE_SET_KEY = 'token_set';

	/**
	 * The theme app's stock set: Nextcloud's own look, no house style.
	 *
	 * @var string
	 */
	public const STOCK_SET = 'nextcloud';

	/**
	 * The portal fields that are the portal's own brand, dropped when the
	 * house style replaces the set the portal named.
	 *
	 * @var string[]
	 */
	private const OWN_BRAND_FIELDS = ['tokens', 'tokensDark', 'logo', 'logoInverse', 'favicon'];

	/**
	 * Constructor.
	 *
	 * @param PortalThemeResolverInterface $resolver Resolves sets and names the installed theme app.
	 * @param IConfig|null                 $config   Reads both apps' config; null follows nothing.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly PortalThemeResolverInterface $resolver,
		private readonly ?IConfig $config = null,
	) {
	}//end __construct()

	/**
	 * The portal as it renders: with the house style as its `theme` when it
	 * follows it, else unchanged.
	 *
	 * @param array<string, mixed>|null $portal The serving portal, or null.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-follows-the-instances-house-style-req-phs-001
	 */
	public function applyTo(?array $portal): ?array {
		if ($portal === null) {
			return null;
		}

		$own = trim((string)($portal['theme'] ?? ''));
		$house = $this->activeSet();
		if ($house === null || $this->follows(own: $own, house: $house) === false) {
			return $portal;
		}

		return self::wearing(portal: $portal, house: $house);
	}//end applyTo()

	/**
	 * The portal wearing the house style. A portal that named a set of its
	 * own gives up that set's tweaks with it; a portal that named none keeps
	 * its own logo.
	 *
	 * @param array<string, mixed> $portal The serving portal.
	 * @param string               $house  The house style's set.
	 *
	 * @return array<string, mixed>
	 */
	private static function wearing(array $portal, string $house): array {
		if (trim((string)($portal['theme'] ?? '')) !== '') {
			foreach (self::OWN_BRAND_FIELDS as $field) {
				unset($portal[$field]);
			}
		}

		$portal['theme'] = $house;

		return $portal;
	}//end wearing()

	/**
	 * Whether a portal takes on the house style: it names another set, and a
	 * portal that names a set of its own follows only when the instance says
	 * every portal does.
	 *
	 * @param string $own   The set the portal names, or ''.
	 * @param string $house The house style's set.
	 *
	 * @return bool
	 */
	private function follows(string $own, string $house): bool {
		if ($house === $own) {
			return false;
		}

		return $own === '' || $this->followsEverywhere() === true;
	}//end follows()

	/**
	 * The theme app's active set, when it is a house style a portal can wear:
	 * set, not the stock set, and resolving to a token file.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-follows-the-instances-house-style-req-phs-001
	 */
	public function activeSet(): ?string {
		$appId = $this->resolver->themeAppId();
		if ($this->config === null || $appId === null) {
			return null;
		}

		$set = trim($this->config->getAppValue($appId, self::ACTIVE_SET_KEY, ''));
		if ($set === '' || $set === self::STOCK_SET || $this->resolver->stylesheetFor(theme: $set) === null) {
			return null;
		}

		return $set;
	}//end activeSet()

	/**
	 * Whether this instance asks every portal to follow the house style.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-follows-the-instances-house-style-req-phs-001
	 */
	private function followsEverywhere(): bool {
		return $this->config !== null && $this->config->getAppValue('portaliq', self::FOLLOW_KEY, '0') === '1';
	}//end followsEverywhere()

}//end class
