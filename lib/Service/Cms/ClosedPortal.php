<?php

/**
 * What a closed portal still shows a caller without a session.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A portal with `closed: true` shows a caller without a session only its sign-in, the
 * accessibility statement and the in-site pages its footer menus link to (its legal pages).
 * Everything else is refused by the content API, not only hidden by the site.
 *
 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
 */
class ClosedPortal {

	/**
	 * The accessibility statement's route, open on every portal.
	 */
	public const STATEMENT_ROUTE = '/toegankelijkheid';

	/**
	 * Whether the portal is closed: only a literal true closes it.
	 *
	 * @param array<string, mixed> $portal The portal object.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function isClosed(array $portal): bool {
		return (($portal['closed'] ?? false) === true);
	}//end isClosed()

	/**
	 * The footer menus: every menu whose position is not 0 (0 is the header).
	 *
	 * @param array<int, array<string, mixed>> $menus The shaped menus.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function footerMenus(array $menus): array {
		return array_values(
			array_filter(
				$menus,
				static fn ($menu): bool => is_array($menu) === true && (int)($menu['position'] ?? 0) !== 0
			)
		);
	}//end footerMenus()

	/**
	 * The routes a caller without a session may read: the statement route and every in-site
	 * link of the footer menus, children included.
	 *
	 * @param array<int, array<string, mixed>> $menus The shaped menus.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function publicRoutes(array $menus): array {
		$routes = [self::STATEMENT_ROUTE];
		foreach ($this->footerMenus(menus: $menus) as $menu) {
			foreach ((array)($menu['items'] ?? []) as $item) {
				$routes[] = $this->inSiteRoute(link: (string)($item['link'] ?? ''));
				foreach ((array)($item['children'] ?? []) as $child) {
					$routes[] = $this->inSiteRoute(link: (string)($child['link'] ?? ''));
				}
			}
		}

		return array_values(array_unique(array_filter($routes, static fn (string $route): bool => $route !== '')));
	}//end publicRoutes()

	/**
	 * Whether a route is one of the public routes.
	 *
	 * @param string             $route        The requested route.
	 * @param array<int, string> $publicRoutes The public routes.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function isPublic(string $route, array $publicRoutes): bool {
		return in_array($this->normalise(route: $route), $publicRoutes, true);
	}//end isPublic()

	/**
	 * The page summaries a caller without a session may see.
	 *
	 * @param array<int, array<string, mixed>> $pages        The page summaries.
	 * @param array<int, string>               $publicRoutes The public routes.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#requirement-a-portal-may-be-closed-to-signed-out-visitors
	 */
	public function publicPages(array $pages, array $publicRoutes): array {
		return array_values(
			array_filter(
				$pages,
				fn ($page): bool => is_array($page) === true
					&& $this->isPublic(route: (string)($page['route'] ?? ''), publicRoutes: $publicRoutes) === true
			)
		);
	}//end publicPages()

	/**
	 * The route an in-site link opens, or '' for an outside link, a mail or phone link.
	 *
	 * @param string $link The menu link.
	 *
	 * @return string
	 */
	private function inSiteRoute(string $link): string {
		if (str_starts_with($link, '/') === false || str_starts_with($link, '//') === true) {
			return '';
		}

		return $this->normalise(route: (string)strtok($link, '?#'));
	}//end inSiteRoute()

	/**
	 * A route with one leading slash and no trailing slash.
	 *
	 * @param string $route The route.
	 *
	 * @return string
	 */
	private function normalise(string $route): string {
		$trimmed = trim($route, '/');

		return '/'.$trimmed;
	}//end normalise()
}//end class
