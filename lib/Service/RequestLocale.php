<?php

/**
 * Portaliq Request Locale
 *
 * The languages a public site request asks for: the one the visitor chose
 * with the site's switch (`?lang=`) and the first `Accept-Language` tag.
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
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCP\IRequest;

/**
 * Reads the requested language from a request. Built by SiteShell.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
 */
final class RequestLocale {
	/**
	 * Constructor.
	 *
	 * @param IRequest $request The site request.
	 */
	public function __construct(
		private readonly IRequest $request,
	) {
	}//end __construct()

	/**
	 * The language the visitor chose with the site's switch (`?lang=`), or ''.
	 *
	 * @return string A well-formed language tag, or ''.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
	 */
	public function chosen(): string {
		$value = $this->request->getParam('lang');
		if (is_string($value) === false) {
			return '';
		}

		$value = strtolower(trim($value));
		if (preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})*$/', $value) !== 1) {
			return '';
		}

		return $value;
	}//end chosen()

	/**
	 * Resolve the visitor's locale from the `Accept-Language` header
	 * (portal-spa-i18n-locale-support) — the visitor is unauthenticated at
	 * this point, so there is no session/tenant locale to prefer yet. Only
	 * the first (highest-priority) language tag is read; normalisation to a
	 * supported locale (falling back to `nl`) happens in
	 * `PortalOrganisationConfigService`.
	 *
	 * @return string The raw first `Accept-Language` tag, or `''` when absent.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-the-public-site-must-render-its-own-words-through-a-locale-aware-translation-layer
	 */
	public function accepted(): string {
		$header = $this->request->getHeader('Accept-Language');
		if ($header === '') {
			return '';
		}

		$first = explode(',', $header)[0];
		$first = explode(';', $first)[0];

		return trim($first);
	}//end accepted()
}//end class
