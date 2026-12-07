<?php

/**
 * Contract of FormRunDrafts
 *
 * The public surface of FormRunDrafts that other components call, so they depend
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
 * Contract of FormRunDrafts.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
 * @author   Conduction b.v. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Structural contract, no functional requirement.
 */
interface FormRunDraftsInterface {

	/**
	 * Whether the binding can keep a draft at all: it names its journey.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function offered(array $binding): bool;

	/**
	 * Save the visible answers so far as the binding's journey run.
	 *
	 * @param array<string, mixed> $binding    The form binding.
	 * @param array<string, mixed> $render     What the binding renders to.
	 * @param array<string, mixed> $answers    The answers so far, by field name.
	 * @param string               $subjectRef The signed-in subject, or '' for an anonymous visitor.
	 * @param string               $code       The anonymous visitor's resume code from an earlier save, or ''.
	 *
	 * @return array{ok: bool, status: int, error?: string, savedAt?: string, keptUntil?: string|null, code?: string}
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function save(array $binding, array $render, array $answers, string $subjectRef, string $code = ''): array;

	/**
	 * The signed-in subject's own draft of the binding, or null.
	 *
	 * @param array<string, mixed> $binding    The form binding.
	 * @param array<string, mixed> $render     What the binding renders to.
	 * @param string               $subjectRef The signed-in subject.
	 *
	 * @return array{answers: array<string, mixed>, savedAt: string, keptUntil: string|null}|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function own(array $binding, array $render, string $subjectRef): ?array;

	/**
	 * The draft a resume code stands for, or null for every miss alike.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $render  What the binding renders to.
	 * @param string               $code    The resume code.
	 *
	 * @return array{answers: array<string, mixed>, savedAt: string, keptUntil: string|null}|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function resume(array $binding, array $render, string $code): ?array;
}//end interface
