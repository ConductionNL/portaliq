<?php

/**
 * Contract of ReferenceLookup
 *
 * The public surface of ReferenceLookup that other components call, so they depend
 * on this contract instead of the implementation.
 *
 * @category  Kernel
 * @package   OCA\Portaliq\Kernel\Contracts
 *
 * @author    Conduction b.v. <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version   GIT: <git_id>
 *
 * @link      https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Contracts;

/**
 * Contract of ReferenceLookup.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface ReferenceLookupInterface {

	/**
	 * The contract method an app may implement:
	 * `lookupByReference(string $portal, string $reference, string $postcode, string $locale): ?array`.
	 */
	public const METHOD = 'lookupByReference';

	/**
	 * What the app answers for a reference and a postcode, or null when it
	 * holds no such record or the postcode does not match it.
	 *
	 * @param string $portal    The portal slug.
	 * @param string $app       The app asked.
	 * @param string $reference The reference the visitor typed.
	 * @param string $postcode  The postcode the visitor typed.
	 * @param string $locale    The page language (`nl`, `en`).
	 *
	 * @return array<string, mixed>|null `{title?, facts, sections}`.
	 *
	 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-1
	 */
	public function answerFor(string $portal, string $app, string $reference, string $postcode, string $locale): ?array;
}//end interface
