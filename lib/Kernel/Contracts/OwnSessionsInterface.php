<?php

/**
 * Contract of OwnSessions
 *
 * The public surface of OwnSessions that other components call, so they depend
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
 * Contract of OwnSessions.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface OwnSessionsInterface {

	/**
	 * The signed-in person's live sessions, this one first, or null when
	 * they cannot be read.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array<int, array{id: string, device: array<string, string>, lastActive: string, signedIn: string, current: bool, way: string}>|null
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	public function listFor(array $subject): ?array;

	/**
	 * Sign one of the person's own live sessions out; false when no live
	 * session of theirs has that id.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 * @param string               $id      The session's id from listFor().
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	public function signOut(array $subject, string $id): bool;

	/**
	 * Sign every live session of the person out, this one included.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array{revoked: int, complete: bool}
	 *
	 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
	 */
	public function signOutEverywhere(array $subject): array;
}//end interface
