<?php

/**
 * Contract of AccountExport
 *
 * The public surface of AccountExport that other components call, so they depend
 * on this contract instead of the implementation.
 *
 * @category  Kernel
 * @package   OCA\Portaliq\Kernel\Contracts
 * @author    Conduction b.v. <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @version   GIT: <git_id>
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
 * Contract of AccountExport.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface AccountExportInterface {

	/**
	 * The request was taken and the link mailed.
	 *
	 * @var string
	 */
	public const SENT = 'sent';

	/**
	 * The resident asked less than an hour ago.
	 *
	 * @var string
	 */
	public const TOO_SOON = 'too_soon';

	/**
	 * The account has no address to mail the link to.
	 *
	 * @var string
	 */
	public const NO_ADDRESS = 'no_address';

	/**
	 * The zip could not be built, stored or mailed.
	 *
	 * @var string
	 */
	public const FAILED = 'failed';

	/**
	 * Pack the parts as one zip, keep it under a one-time token and mail the link.
	 *
	 * @param array<string, mixed>                                                            $subject The resolved subject.
	 * @param array<int, array{app: string, collection: string, title: string, rows: array}> $parts   The collections and their screen rows.
	 *
	 * @return string One of the constants above.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-resident-downloads-everything-the-portal-shows-them-as-one-zip-by-a-link-in-their-e-mail
	 */
	public function request(array $subject, array $parts): string;

	/**
	 * Whether the subject asked less than an hour ago.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-resident-downloads-everything-the-portal-shows-them-as-one-zip-by-a-link-in-their-e-mail
	 */
	public function tooSoon(array $subject): bool;

	/**
	 * The zip once, for the subject who asked, or null.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string               $token   The token from the link.
	 *
	 * @return string|null The zip's bytes.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-resident-downloads-everything-the-portal-shows-them-as-one-zip-by-a-link-in-their-e-mail
	 */
	public function take(array $subject, string $token): ?string;
}//end interface
