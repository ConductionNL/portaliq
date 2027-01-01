<?php

/**
 * Portaliq Action Choice (a-portal-leaves-out-actions)
 *
 * A portal may leave out actions the installed apps offer. The apps offer
 * their actions to every portal on the instance; a ministry portal does not
 * want a municipality's parking permit start, even when the case app that
 * offers it is installed for another portal. The portal lists such actions as
 * `<app>:<actionId>` in `hiddenActions`; they leave the aggregate the portal
 * serves. Presentation only, like a hidden page: it is not access control.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-leaves-out-actions-it-does-not-offer-req-pgc-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Removes the actions a portal leaves out from an aggregate.
 *
 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-leaves-out-actions-it-does-not-offer-req-pgc-004
 */
final class ActionChoice {

	/**
	 * The aggregate without the actions the portal leaves out, and without a
	 * page that only starts such actions (an app's start page, which a tile
	 * under "Wat kan ik regelen" opens; with the page gone the tile goes too).
	 * An entry that is not `<app>:<actionId>` text names nothing.
	 *
	 * @param array<string, mixed> $aggregate The aggregate.
	 * @param mixed                $hidden    The portal's `hiddenActions`.
	 *
	 * @return array<string, mixed> The aggregate.
	 *
	 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-leaves-out-actions-it-does-not-offer-req-pgc-004
	 */
	public function arrange(array $aggregate, mixed $hidden): array {
		$names = $this->names(hidden: $hidden);
		if ($names === [] || is_array($aggregate['contributions'] ?? null) === false) {
			return $aggregate;
		}

		foreach ($aggregate['contributions'] as $index => $contribution) {
			if (is_array($contribution) === true) {
				$aggregate['contributions'][$index] = $this->arrangedContribution(
					contribution: $contribution,
					hiddenIds: $this->idsOf(names: $names, app: (string)($contribution['app'] ?? ''))
				);
			}
		}

		return $aggregate;
	}//end arrange()

	/**
	 * One contribution without the pages and actions the portal leaves out.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param array<string, true>  $hiddenIds    The contributing app's hidden action ids, as keys.
	 *
	 * @return array<string, mixed> The contribution.
	 */
	private function arrangedContribution(array $contribution, array $hiddenIds): array {
		if (is_array($contribution['pages'] ?? null) === true) {
			$contribution['pages'] = $this->withoutStartPages(pages: $contribution['pages'], hiddenIds: $hiddenIds);
		}

		if (is_array($contribution['actions'] ?? null) === true) {
			$kept = array_filter(
				$contribution['actions'],
				static fn (mixed $action): bool => is_array($action) === false
					|| isset($hiddenIds[(string)($action['id'] ?? '')]) === false
			);
			$contribution['actions'] = array_values($kept);
		}

		return $contribution;
	}//end arrangedContribution()

	/**
	 * The pages without those whose blocks are all actions the portal leaves
	 * out. A page with any other block, or with no block, stays.
	 *
	 * @param array<int, mixed>   $pages     The contribution's pages.
	 * @param array<string, true> $hiddenIds The contributing app's hidden action ids, as keys.
	 *
	 * @return array<int, mixed> The pages.
	 *
	 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-leaves-out-actions-it-does-not-offer-req-pgc-004
	 */
	private function withoutStartPages(array $pages, array $hiddenIds): array {
		if ($hiddenIds === []) {
			return $pages;
		}

		$kept = array_filter(
			$pages,
			static fn (mixed $page): bool => self::onlyStartsHidden(page: $page, hiddenIds: $hiddenIds) === false
		);

		return array_values($kept);
	}//end withoutStartPages()

	/**
	 * Whether a page's blocks are all actions the portal leaves out. A page
	 * with any other block, or with no block, does not.
	 *
	 * @param mixed               $page      One page of the contribution.
	 * @param array<string, true> $hiddenIds The contributing app's hidden action ids, as keys.
	 *
	 * @return bool
	 */
	private static function onlyStartsHidden(mixed $page, array $hiddenIds): bool {
		$blocks = self::blocksOf(page: $page);
		if ($blocks === []) {
			return false;
		}

		foreach ($blocks as $block) {
			if (self::isHiddenAction(block: $block, hiddenIds: $hiddenIds) === false) {
				return false;
			}
		}

		return true;
	}//end onlyStartsHidden()

	/**
	 * A page's blocks, or none when the page or its blocks are not a list.
	 *
	 * @param mixed $page One page of the contribution.
	 *
	 * @return array<int|string, mixed> The blocks.
	 */
	private static function blocksOf(mixed $page): array {
		if (is_array($page) === false || is_array($page['blocks'] ?? null) === false) {
			return [];
		}

		return $page['blocks'];
	}//end blocksOf()

	/**
	 * Whether one block is an action the portal leaves out.
	 *
	 * @param mixed               $block     One block of a page.
	 * @param array<string, true> $hiddenIds The contributing app's hidden action ids, as keys.
	 *
	 * @return bool
	 */
	private static function isHiddenAction(mixed $block, array $hiddenIds): bool {
		return is_array($block) === true
			&& ($block['type'] ?? null) === 'action'
			&& isset($hiddenIds[(string)($block['action'] ?? '')]) === true;
	}//end isHiddenAction()

	/**
	 * The action ids one app's entries name.
	 *
	 * @param array<string, true> $names The hidden `<app>:<actionId>` names.
	 * @param string              $app   The app.
	 *
	 * @return array<string, true> The action ids, as keys.
	 */
	private function idsOf(array $names, string $app): array {
		$ids    = [];
		$prefix = $app . ':';
		foreach (array_keys($names) as $name) {
			if ($app !== '' && str_starts_with($name, $prefix) === true) {
				$ids[substr($name, strlen($prefix))] = true;
			}
		}

		return $ids;
	}//end idsOf()

	/**
	 * The well-formed names, as keys.
	 *
	 * @param mixed $hidden The portal's `hiddenActions`.
	 *
	 * @return array<string, true>
	 */
	private function names(mixed $hidden): array {
		$names = [];
		if (is_array($hidden) === false) {
			return $names;
		}

		foreach ($hidden as $name) {
			if (is_string($name) === true && preg_match('/^[a-z0-9_-]+:\S+$/i', trim($name)) === 1) {
				$names[trim($name)] = true;
			}
		}

		return $names;
	}//end names()
}//end class
