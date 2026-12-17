<?php

/**
 * The plain version of a site page, as the controller needs it.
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
 * @spec openspec/changes/archive/2026-11-28-site-honest-without-javascript/tasks.md#2.4
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCA\Portaliq\Kernel\Contracts\PlainPageRendererInterface;
use OCP\IURLGenerator;

/**
 * Renders one plain page for the portal a request named, with the addresses
 * its links need. Without a renderer the page answers as a route that does
 * not exist, never with content.
 *
 * @spec openspec/changes/archive/2026-11-28-site-honest-without-javascript/specs/site-without-javascript/spec.md#requirement-the-server-renders-a-plain-version-of-every-public-page-req-shj-002
 */
class PlainSitePage {

	/**
	 * HTTP 404 Not Found: what a page that does not exist answers.
	 */
	public const STATUS_NOT_FOUND = 404;

	/**
	 * Constructor.
	 *
	 * @param IURLGenerator                   $urlGenerator Builds the site address the plain links start from.
	 * @param PlainPageRendererInterface|null $renderer     The plain page renderer; absent, every page is a 404.
	 */
	public function __construct(
		private readonly IURLGenerator $urlGenerator,
		private readonly ?PlainPageRendererInterface $renderer=null,
	) {
	}//end __construct()

	/**
	 * The plain view of the page a request asked for.
	 *
	 * @param array<string, mixed> $asked What `SiteShell::plainRequest()` read from the request.
	 *
	 * @return array<string, mixed> The view: status, title, summary, blocks and menu.
	 *
	 * @spec openspec/changes/archive/2026-11-28-site-honest-without-javascript/tasks.md#2.4
	 */
	public function view(array $asked): array {
		if ($this->renderer === null) {
			return ['status' => self::STATUS_NOT_FOUND, 'title' => '', 'summary' => '', 'blocks' => [], 'menu' => []];
		}

		$address = new PlainAddress(
			siteBase: $this->urlGenerator->linkToRoute('portaliq.portalPage.site'),
			portalSlug: $asked['slug']
		);
		return $this->renderer->render(
			portal: $asked['portal'],
			route: $asked['route'],
			locale: $asked['locale'],
			asked: $asked,
			address: $address
		);
	}//end view()
}//end class
