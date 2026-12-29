<?php

/**
 * OpenRegister RegisterSchemaSlugs
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category Service
 * @package  OCA\OpenRegister\Contract
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git_id>
 *
 * @link https://www.OpenRegister.app
 *
 * @spec exclude Test stub of OpenRegister's value object; used only when OpenRegister itself is not loadable.
 */

declare(strict_types=1);

namespace OCA\OpenRegister\Contract;

/**
 * The register and schema slugs one searchObjectsBySlug() call names.
 *
 * @spec exclude Test stub of OpenRegister's value object; used only when OpenRegister itself is not loadable.
 */
final class RegisterSchemaSlugs {

	/**
	 * Constructor.
	 *
	 * @param string $register The register slug.
	 * @param string $schema   The schema slug.
	 */
	public function __construct(
		public readonly string $register,
		public readonly string $schema,
	) {
	}//end __construct()
}//end class
