<?php

/**
 * Create Body
 *
 * The body a portal create writes: the action's whitelisted fields, then the
 * action's declared `defaults` stamped over them, so a client can never
 * override a default (for example pipelinq's `ticketType` supertype
 * discriminator, required by the schema but never client-edited). Shared by
 * the authenticated and the anonymous create path.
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
 * @spec openspec/changes/archive/2026-10-07-claim-scoped-create-stamps-the-claim/tasks.md#T1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use DateTimeImmutable;
use DateTimeZone;
use OCA\Portaliq\Kernel\Contracts\CreateBodyInterface;
use OCA\Portaliq\Service\NamedResident;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * Applies an action's declared defaults over its whitelisted body.
 *
 * @spec openspec/changes/archive/2026-10-07-claim-scoped-create-stamps-the-claim/tasks.md#T1
 */
class CreateBody implements CreateBodyInterface {

	/**
	 * The action key naming the field the server stamps with the moment of the create.
	 *
	 * @var string
	 */
	public const CREATED_AT_FIELD = 'createdAtField';

	/**
	 * A field name the stamp may write: a plain property name, never a path.
	 *
	 * @var string
	 */
	private const FIELD_NAME = '/^[A-Za-z_][A-Za-z0-9_]*$/';

	/**
	 * Constructor.
	 *
	 * @param NamedResident|null $namedResidents Swaps a named resident's number for their subject.
	 *                                           Absent, an action that declares one is refused.
	 */
	public function __construct(
		private readonly ?NamedResident $namedResidents = null,
	) {
	}//end __construct()

	/**
	 * The checked body with a resident it names by citizen service number
	 * swapped for their portal subject, or the refusal.
	 *
	 * Fail closed: an action that declares a named resident is refused when
	 * the step is not wired, so the number is never written as typed.
	 *
	 * @param array<string, mixed> $action  The create action.
	 * @param array<string, mixed> $data    The checked body.
	 * @param array<string, mixed> $subject The session.
	 * @param string               $app     The contributing app.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
	 */
	public function named(array $action, array $data, array $subject, string $app): array|JSONResponse {
		if (array_key_exists(NamedResident::KEY, $action) === false) {
			return $data;
		}

		if ($this->namedResidents === null) {
			return new JSONResponse(['error' => 'unavailable'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return $this->namedResidents->apply(action: $action, data: $data, subject: $subject, app: $app);
	}//end named()

	/**
	 * The whitelisted body with the action's defaults stamped over it.
	 *
	 * The field the action names in `createdAtField` is stamped with the
	 * moment of the create, over anything the client sent.
	 *
	 * @param array<string, mixed>   $action      The create action.
	 * @param array<string, mixed>   $whitelisted The whitelisted client body.
	 * @param DateTimeImmutable|null $now         The moment; now when null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-10-07-claim-scoped-create-stamps-the-claim/tasks.md#T1
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-the-field-that-holds-when-it-was-made
	 */
	public function build(array $action, array $whitelisted, ?DateTimeImmutable $now = null): array {
		foreach ((array)($action['defaults'] ?? []) as $key => $value) {
			if (is_string($key) === true && $key !== '') {
				$whitelisted[$key] = $value;
			}
		}

		$field = ($action[self::CREATED_AT_FIELD] ?? null);
		if (is_string($field) === true && preg_match(self::FIELD_NAME, $field) === 1) {
			$moment = ($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')));
			$whitelisted[$field] = $moment->format(DATE_ATOM);
		}

		return $whitelisted;
	}//end build()
}//end class
