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
 * @spec openspec/changes/a-portal-leaves-out-actions/specs/portal-page-choice/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Removes the actions a portal leaves out from an aggregate.
 *
 * @spec openspec/changes/a-portal-leaves-out-actions/specs/portal-page-choice/spec.md
 */
final class ActionChoice {

	/**
	 * The aggregate without the actions the portal leaves out. An entry that
	 * is not `<app>:<actionId>` text names nothing.
	 *
	 * @param array<string, mixed> $aggregate The aggregate.
	 * @param mixed                $hidden    The portal's `hiddenActions`.
	 *
	 * @return array<string, mixed> The aggregate.
	 *
	 * @spec openspec/changes/a-portal-leaves-out-actions/specs/portal-page-choice/spec.md
	 */
	public function arrange(array $aggregate, mixed $hidden): array {
		$names = $this->names(hidden: $hidden);
		if ($names === [] || is_array($aggregate['contributions'] ?? null) === false) {
			return $aggregate;
		}

		foreach ($aggregate['contributions'] as $index => $contribution) {
			if (is_array($contribution) === false || is_array($contribution['actions'] ?? null) === false) {
				continue;
			}

			$app  = (string)($contribution['app'] ?? '');
			$kept = array_filter(
				$contribution['actions'],
				static fn (mixed $action): bool => is_array($action) === false
					|| isset($names[PageChoice::keyOf(app: $app, pageId: (string)($action['id'] ?? ''))]) === false
			);
			$aggregate['contributions'][$index]['actions'] = array_values($kept);
		}

		return $aggregate;
	}//end arrange()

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
