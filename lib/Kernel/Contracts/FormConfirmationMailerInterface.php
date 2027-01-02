<?php

/**
 * Contract of FormConfirmationMailer
 *
 * The public surface of FormConfirmationMailer that other components call, so they depend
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
 * Contract of FormConfirmationMailer.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface FormConfirmationMailerInterface {

	/**
	 * The address in the form's answers: its first e-mail field that holds a valid one.
	 *
	 * @param array<int, array<string, mixed>> $fields  The form's fields.
	 * @param array<string, mixed>             $answers The accepted answers.
	 *
	 * @return string The address, or ''.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	public function addressIn(array $fields, array $answers): string;

	/**
	 * Send the confirmation.
	 *
	 * @param string               $email      The address.
	 * @param array<string, mixed> $submission The submission: site (the portal), reference (the submission's
	 *                                         reference), formName (the form's name), summary (the answers to
	 *                                         repeat, as label and value pairs) and moments (the destination's
	 *                                         confirmation moments: receivedAt, termStartsAt, deadline; optional).
	 *
	 * @return bool True when the mail server took it.
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t05
	 */
	public function send(string $email, array $submission): bool;
}//end interface
