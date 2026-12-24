<?php

/**
 * Portaliq Portal Record Head Links
 *
 * The links around a portal's head over an open record (board kvk/PtStatus):
 * the `trail` above it ("Mijn KVK > Mijn zaken > HR-2026-0412", the last
 * crumb the record's own `trailCurrent`), and the `foot` under the page's
 * blocks ("Terug naar het overzicht"). Each link is a label, optional
 * labels per language and an in-site route. Held to a fixed shape here.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a record head's trail and foot links to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
class PortalRecordHeadLinks {

	/**
	 * The shared text fields.
	 *
	 * @var PortalSiteText
	 */
	private readonly PortalSiteText $siteText;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->siteText = new PortalSiteText();
	}//end __construct()

	/**
	 * At most this many links in a trail or a foot.
	 */
	public const MAX_LINKS = 4;

	/**
	 * The longest label kept.
	 */
	private const LABEL_LENGTH = 80;

	/**
	 * The longest route kept.
	 */
	private const ROUTE_LENGTH = 200;

	/**
	 * The trail and the foot of one head, the ones that hold a link.
	 *
	 * @param array<string, mixed> $head The head as the portal wrote it.
	 *
	 * @return array<string, array<int, array<string, mixed>>> `trail` and `foot`, each when it holds a link.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md
	 */
	public function project(array $head): array {
		$out = [];
		foreach (['trail', 'foot'] as $key) {
			$links = $this->links(links: ($head[$key] ?? null));
			if ($links !== []) {
				$out[$key] = $links;
			}
		}

		return $out;
	}//end project()

	/**
	 * The well-formed links of a list, at most MAX_LINKS.
	 *
	 * @param mixed $links The links as written.
	 *
	 * @return array<int, array<string, mixed>> The links.
	 */
	private function links(mixed $links): array {
		if (is_array($links) === false || array_is_list($links) === false) {
			return [];
		}

		$out = [];
		foreach ($links as $link) {
			$one = $this->link(link: $link);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) === self::MAX_LINKS) {
				break;
			}
		}

		return $out;
	}//end links()

	/**
	 * One link: a label and an in-site route, with its labels per language.
	 *
	 * @param mixed $link The link as written.
	 *
	 * @return array<string, mixed>|null The link, or null when it is not one.
	 */
	private function link(mixed $link): ?array {
		if (is_array($link) === false) {
			return null;
		}

		$label = $this->siteText->text(value: ($link['label'] ?? ''), length: self::LABEL_LENGTH);
		$route = $this->siteText->text(value: ($link['route'] ?? ''), length: self::ROUTE_LENGTH);
		// An in-site route only: no scheme, no host, no way out of the site.
		if ($label === '' || preg_match('#^/(?!/)[A-Za-z0-9/_\-.%?=&]*$#', $route) !== 1) {
			return null;
		}

		$one    = ['label' => $label, 'route' => $route];
		$labels = $this->localeLabels(own: ($link['labels'] ?? null));
		if ($labels !== []) {
			$one['labels'] = $labels;
		}

		return $one;
	}//end link()

	/**
	 * A link's labels per language: only a well-formed locale with a non-empty text.
	 *
	 * @param mixed $own The labels as written, by locale.
	 *
	 * @return array<string, string> The clean labels by locale.
	 */
	private function localeLabels(mixed $own): array {
		if (is_array($own) === false) {
			return [];
		}

		$labels = [];
		foreach ($own as $locale => $word) {
			$text = $this->siteText->text(value: $word, length: self::LABEL_LENGTH);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $text !== '') {
				$labels[$locale] = $text;
			}
		}

		return $labels;
	}//end localeLabels()
}//end class
