<?php

/**
 * Portaliq Text Properties As Text
 *
 * OpenRegister reads a property its schema types as text, and that holds JSON
 * text, back as a structure. An update that re-saves the row it read would
 * then send an array where the schema asks for a string, and the store
 * refuses the whole write. This puts such a property back as the JSON text it
 * was stored as, for the properties the write itself did not set.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Sends a stored text property that reads back as a structure as text again.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
 */
trait TextPropertiesAsText {

	/**
	 * The row to save, with every text-only property that holds a structure
	 * and that the write did not set turned back into JSON text.
	 *
	 * @param array<string, mixed>|null $schema  The target schema definition, null when it could not be read.
	 * @param array<string, mixed>      $row     The merged row about to be saved.
	 * @param array<string, mixed>      $written The fields the write set itself.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-must-send-a-stored-text-property-back-as-text
	 */
	private function textPropertiesAsText(?array $schema, array $row, array $written): array {
		foreach ($this->textProperties(schema: $schema) as $name) {
			if (array_key_exists($name, $written) === true || is_array(($row[$name] ?? null)) === false) {
				continue;
			}

			$text = json_encode($row[$name], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
			if (is_string($text) === true) {
				$row[$name] = $text;
			}
		}

		return $row;
	}//end textPropertiesAsText()

	/**
	 * The top-level properties the schema types as text only: `string`, or
	 * `string` with `null`.
	 *
	 * @param array<string, mixed>|null $schema The schema definition.
	 *
	 * @return list<string>
	 */
	private function textProperties(?array $schema): array {
		$text = [];
		foreach ((array)($schema['properties'] ?? []) as $name => $definition) {
			if (is_array($definition) === false) {
				continue;
			}

			$type = (array)($definition['type'] ?? []);
			if (in_array('string', $type, true) === true && array_diff($type, ['string', 'null']) === []) {
				$text[] = (string)$name;
			}
		}

		return $text;
	}//end textProperties()
}//end class
