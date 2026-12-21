<?php

/**
 * Portaliq OpenRegister App Import
 *
 * Hands a register definition to OpenRegister's importer through the import
 * value object (importApp(AppImport)) when the installed OpenRegister has it,
 * and through the older importFromApp(..., force) call when it does not.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 *
 * @author    Conduction Development Team <dev@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\OpenRegister\Kernel\Contracts\Value\AppImport;

/**
 * Calls OpenRegister's app import with the API the installed version offers.
 *
 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-003
 */
final class OpenRegisterAppImport {

	/**
	 * Import one app configuration into OpenRegister.
	 *
	 * @param object                                                               $importer OpenRegister's ConfigurationService.
	 * @param array{appId: string, data: array, version: string, force: bool} $import   The import, named as AppImport names it.
	 *
	 * @return array The importer's result, or an empty array when it answered nothing.
	 *
	 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-003
	 */
	public function run(object $importer, array $import): array {
		if (class_exists(AppImport::class) === true && method_exists($importer, 'importApp') === true) {
			return $this->asArray(result: $importer->importApp(import: new AppImport(...$import)));
		}

		return $this->asArray(result: $importer->importFromApp(...$import));
	}//end run()

	/**
	 * The importer's answer as an array.
	 *
	 * A test double or an older importer may answer nothing; callers read an array.
	 *
	 * @param mixed $result What the importer answered.
	 *
	 * @return array The answer, or an empty array when it was not one.
	 *
	 * @spec openspec/specs/settings-management/spec.md#REQ-CFG-003
	 */
	private function asArray(mixed $result): array {
		if (is_array($result) === false) {
			return [];
		}

		return $result;
	}//end asArray()
}//end class
