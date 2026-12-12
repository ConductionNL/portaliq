<?php

/**
 * BareAddressRequest
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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

namespace OCA\Portaliq\Service;

use OCP\IRequest;
use Throwable;

/**
 * Whether a request is the bare address of the instance, read from the
 * request alone. The app's boot() asks it before it builds HostRootRedirect:
 * nearly every request is not the bare address, and none of those should
 * pay for the portal reader behind the redirect.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-host-root-redirect/specs/portal-settings/spec.md#requirement-any-other-host-must-keep-nextclouds-own-root-req-hrr-002
 */
final class BareAddressRequest {
	/**
	 * Whether the request is the bare address of the instance, asked for as
	 * a page.
	 *
	 * Core answers the same requests at the same point: an empty path info
	 * (which `/`, `/index.php` and `/index.php/` all give) through
	 * `index.php`, and not a JSON or XML client, which core answers with 404.
	 * The script name rules out `cron.php`, `status.php`, `remote.php` and
	 * the console, which give an empty path info too.
	 *
	 * @param IRequest $request The request.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-02-portal-host-root-redirect/specs/portal-settings/spec.md#requirement-any-other-host-must-keep-nextclouds-own-root-req-hrr-002
	 */
	public function matches(IRequest $request): bool {
		if (in_array($request->getMethod(), ['GET', 'HEAD'], true) === false) {
			return false;
		}

		$script = $request->getScriptName();
		if ($script !== 'index.php' && str_ends_with($script, '/index.php') === false) {
			return false;
		}

		try {
			if ($request->getRawPathInfo() !== '') {
				return false;
			}
		} catch (Throwable) {
			return false;
		}

		return in_array($request->getHeader('Accept'), ['application/json', 'application/xml'], true) === false;
	}//end matches()
}//end class
