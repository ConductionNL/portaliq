<?php

/**
 * Portaliq Citizen Write Config Normaliser
 *
 * Sanitises the `citizenWrite` declaration a case app puts on a `type: update`
 * action. The declaration says where the case type lives and which field
 * carries the status, and nothing else: the writable set itself is authored on
 * the case type, per field, because D16 puts the portal flag on the field.
 *
 * Fail closed, like every other normaliser here. A malformed or incomplete
 * declaration is dropped whole, and a dropped declaration means the citizen
 * write surface does not exist for that action, not that it is open.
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
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\CitizenWriteConfigNormaliserInterface;

/**
 * Validates the per-action `citizenWrite` declaration, fail closed.
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */
class CitizenWriteConfigNormaliser implements CitizenWriteConfigNormaliserInterface {

	/**
	 * Keys the case app MUST supply; without all three the portal cannot
	 * reach the case type, and a writable set it cannot read is an empty one.
	 */
	private const REQUIRED = ['typeField', 'typeRegister', 'typeSchema'];

	/**
	 * Keys with a default, so a case app declares only what it moves.
	 */
	private const DEFAULTS = [
		'statusField' => 'status',
		'recordField' => 'portalWrites',
		'documentsField' => 'portalDocuments',
	];

	/**
	 * Sanitise the declaration on one action, or drop it.
	 *
	 * Only a `type: update` action may carry it: the three citizen acts all
	 * write to an existing case, and an action that cannot update one has no
	 * case to open a window on.
	 *
	 * @param array<string, mixed> $action The action as declared.
	 *
	 * @return array<string, mixed> The action, with a valid declaration or none.
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function normaliseAction(array $action): array {
		if (array_key_exists(self::KEY, $action) === false) {
			return $action;
		}

		$declared = $action[self::KEY];
		if (is_array($declared) === false || ($action['type'] ?? '') !== 'update') {
			unset($action[self::KEY]);
			return $action;
		}

		$config = $this->normaliseConfig(declared: $declared);
		if ($config === null) {
			unset($action[self::KEY]);
			return $action;
		}

		$action[self::KEY] = $config;
		return $action;
	}//end normaliseAction()

	/**
	 * The declaration's own fields, or null when a required one is absent.
	 *
	 * Split out of normaliseAction() so neither method carries the whole
	 * decision tree: this one answers "is the declaration itself sound", and
	 * the caller answers "what happens to the action when it is not".
	 *
	 * @param array<string, mixed> $declared The declaration as authored.
	 *
	 * @return array<string, mixed>|null The sanitised config, or null.
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
	 * @spec openspec/changes/personal-data-left-untranslated/tasks.md#t03
	 */
	private function normaliseConfig(array $declared): ?array {
		$config = $this->requiredKeys(declared: $declared);
		if ($config === null) {
			return null;
		}

		$config = $config + $this->defaultedKeys(declared: $declared);

		// How a field's value is shown (personal data, its format) rides along
		// only when the declaration says something about at least one field.
		$hints = (new CaseFieldDisplayHints())->normalise(declared: ($declared['fields'] ?? null));
		if ($hints !== []) {
			$config['fields'] = $hints;
		}

		return $config;
	}//end normaliseConfig()

	/**
	 * The keys the declaration must name, or null when one is missing or
	 * empty.
	 *
	 * @param array<string, mixed> $declared The declaration as authored.
	 *
	 * @return array<string, string>|null
	 */
	private function requiredKeys(array $declared): ?array {
		$config = [];
		foreach (self::REQUIRED as $key) {
			$value = ($declared[$key] ?? null);
			if (is_string($value) === false || $value === '') {
				return null;
			}

			$config[$key] = $value;
		}

		return $config;
	}//end requiredKeys()

	/**
	 * The keys with a default: the declared value when it is a non-empty
	 * string, else the default.
	 *
	 * @param array<string, mixed> $declared The declaration as authored.
	 *
	 * @return array<string, string>
	 */
	private function defaultedKeys(array $declared): array {
		$config = [];
		foreach (self::DEFAULTS as $key => $fallback) {
			$value        = ($declared[$key] ?? null);
			$config[$key] = $fallback;
			if (is_string($value) === true && $value !== '') {
				$config[$key] = $value;
			}
		}

		return $config;
	}//end defaultedKeys()
}//end class
