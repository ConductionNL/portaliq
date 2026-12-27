<?php

/**
 * The route the account menu's first entry opens.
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
 * @spec openspec/changes/account-menu-opens-account/specs/site-chrome/spec.md#requirement-a-portal-may-name-the-route-of-the-account-menus-first-entry
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * A portal with the account menu on may name the route its first entry opens
 * (`headerTools.accountEntryRoute`). Only a route passes: it starts with one "/", so a
 * protocol-relative "//host" does not.
 *
 * @spec openspec/changes/account-menu-opens-account/specs/site-chrome/spec.md#requirement-a-portal-may-name-the-route-of-the-account-menus-first-entry
 */
class AccountEntryRoute {

	/**
	 * The route of the account menu's first entry, when the portal names a valid one.
	 *
	 * @param array<string, mixed> $tools The portal's `headerTools`.
	 *
	 * @return array<string, string> The route as `accountEntryRoute`, or nothing.
	 *
	 * @spec openspec/changes/account-menu-opens-account/specs/site-chrome/spec.md#requirement-a-portal-may-name-the-route-of-the-account-menus-first-entry
	 */
	public static function of(array $tools): array {
		$route = (string) ($tools['accountEntryRoute'] ?? '');
		$menu  = (($tools['accountMenu'] ?? false) === true);
		if ($menu === true && preg_match('#^/(?!/)#', $route) === 1) {
			return ['accountEntryRoute' => $route];
		}

		return [];
	}//end of()
}//end class
