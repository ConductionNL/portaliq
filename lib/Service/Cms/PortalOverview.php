<?php

/**
 * Portaliq Portal Overview
 *
 * A portal's own overview (`portal.overview`): an ordered list of blocks the
 * signed-in start page `/mijn` draws instead of the overview composed from
 * contributed home pages. A block the portal draws itself (greeting band,
 * figures, tasks, inbox) needs no app; any other block names the app and the
 * collection it reads, and stands only when that app contributes. A `figures`
 * block carries its key figures, each with a label, a calm empty value and an
 * optional source (a collection count, a filtered count or one field). Which
 * figures a portal shows is the portal's choice, not the app's, so this lives
 * in the site definition. An entry of an unknown type, or of an app block
 * without app or collection, is left out; an unknown display or place is
 * dropped.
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
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's declared overview to a fixed shape.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
class PortalOverview {

	/**
	 * At most this many blocks reach the site.
	 */
	public const MAX = 16;

	/**
	 * The blocks the portal draws itself, without an app.
	 */
	public const OWN_BLOCKS = ['greeting', 'figures', 'tasks', 'inbox'];

	/**
	 * The blocks that read an app's collection.
	 */
	public const APP_BLOCKS = ['collection', 'detail', 'tasks', 'inbox'];

	/**
	 * Where a block may stand.
	 */
	public const PLACES = ['top', 'main', 'aside'];

	/**
	 * The displays a block may take, per block type.
	 */
	public const DISPLAYS = [
		'greeting'   => ['band'],
		'figures'    => ['row', 'overEdge'],
		'collection' => ['list', 'table', 'tiles'],
		'detail'     => ['pairs'],
		'tasks'      => ['checklist'],
	];

	/**
	 * The highest `limit` a block may give.
	 */
	public const MAX_LIMIT = 50;

	/**
	 * Constructor.
	 *
	 * @param PortalOverviewFigures $figures The figures of a figures block, and the shared text rules.
	 */
	public function __construct(
		private readonly PortalOverviewFigures $figures=new PortalOverviewFigures(),
	) {
	}//end __construct()

	/**
	 * The blocks, well formed, in the portal's order.
	 *
	 * @param mixed $overview The portal's `overview`.
	 *
	 * @return array<int, array<string, mixed>> The blocks.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
	 */
	public function project(mixed $overview): array {
		if (is_array($overview) === false || array_is_list($overview) === false) {
			return [];
		}

		$out = [];
		foreach ($overview as $block) {
			$one = $this->block(block: $block);
			if ($one === null) {
				continue;
			}

			$out[] = $one;
			if (count($out) >= self::MAX) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One block in a fixed shape, or null when it cannot stand.
	 *
	 * @param mixed $block The entry.
	 *
	 * @return array<string, mixed>|null The block.
	 */
	private function block(mixed $block): ?array {
		$one = $this->head(block: $block);
		if ($one === null) {
			return null;
		}

		$one = [...$one, ...$this->figures->wording(entry: $block, field: 'label'), ...$this->options(block: $block, type: $one['type'])];
		if ($one['type'] === 'greeting') {
			return [...$one, ...$this->greeting(block: $block)];
		}

		if ($one['type'] !== 'figures') {
			return $one;
		}

		$one['figures'] = $this->figures->project(figures: ($block['figures'] ?? null));
		if ($one['figures'] === []) {
			return null;
		}

		return $one;
	}//end block()

	/**
	 * A block's type and, for an app block, its app and collection; null for
	 * an unknown type or an app block without app or collection.
	 *
	 * @param mixed $block The entry.
	 *
	 * @return array<string, string>|null The head.
	 */
	private function head(mixed $block): ?array {
		if (is_array($block) === false) {
			return null;
		}

		$type       = $this->figures->identifier(value: ($block['type'] ?? ''));
		$app        = $this->figures->identifier(value: ($block['app'] ?? ''));
		$collection = $this->figures->identifier(value: ($block['collection'] ?? ''));
		if ($app === '' && in_array($type, self::OWN_BLOCKS, true) === true) {
			return ['type' => $type];
		}

		if ($app === '') {
			return null;
		}

		if (in_array($type, self::APP_BLOCKS, true) === false || $collection === '') {
			return null;
		}

		return ['type' => $type, 'app' => $app, 'collection' => $collection];
	}//end head()

	/**
	 * What a greeting band adds: the eyebrow over the greeting, per language,
	 * with the session's claims as {placeholders} (the site fills them), and
	 * `showDate: false` for a band that leaves today's date out.
	 *
	 * @param array<mixed> $block The entry.
	 *
	 * @return array<string, mixed> The eyebrow and the date option.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-open-its-overview-on-a-greeting-band
	 */
	private function greeting(array $block): array {
		$out = $this->figures->wording(entry: $block, field: 'eyebrow');
		if (($block['showDate'] ?? true) === false) {
			$out['showDate'] = false;
		}

		return $out;
	}//end greeting()

	/**
	 * A block's display, place and limit, each only when valid.
	 *
	 * @param array<mixed> $block The entry.
	 * @param string       $type  The block's type.
	 *
	 * @return array<string, mixed> The options.
	 */
	private function options(array $block, string $type): array {
		$out     = [];
		$display = ($block['display'] ?? '');
		if (in_array($display, (self::DISPLAYS[$type] ?? []), true) === true) {
			$out['display'] = $display;
		}

		$place = ($block['place'] ?? '');
		if (in_array($place, self::PLACES, true) === true) {
			$out['place'] = $place;
		}

		$limit = ($block['limit'] ?? null);
		if (is_int($limit) === true && $limit >= 1) {
			$out['limit'] = min($limit, self::MAX_LIMIT);
		}

		return $out;
	}//end options()

}//end class
