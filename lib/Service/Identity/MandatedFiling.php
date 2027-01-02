<?php

/**
 * Mandated Filing
 *
 * A create sent while acting under a mandate files for the party the mandate
 * is held on behalf of: the action's `partyField` gets that party, typed
 * (`kvk:<n>` or `subject:<ref>`, REQ-SMR-001), instead of the session's own.
 * The mandate must be held by the session, active, reach the entity it files
 * for and cover the case type the action files (dossiq
 * `site-business-and-authorisation` D2, last row).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/changes/archive/2026-12-04-a-new-case-filed-under-a-mandate/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Contribution\SessionPartyField;
use OCA\Portaliq\Kernel\Contracts\MandatePartiesInterface;
use OCA\Portaliq\Kernel\Contracts\PortalMandateServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalPartyTreeResolverInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * The party a create files for when it is sent under a mandate.
 *
 * @spec openspec/changes/archive/2026-12-04-a-new-case-filed-under-a-mandate/tasks.md#1
 */
class MandatedFiling {

	/**
	 * The value the site sends for "yourself" (REQ-CMC-004).
	 *
	 * @var string
	 */
	public const SELF = 'self';

	/**
	 * Constructor.
	 *
	 * @param PortalMandateServiceInterface    $mandates The mandates the session holds.
	 * @param PortalPartyTreeResolverInterface $tree     How far a mandate reaches.
	 * @param MandatePartiesInterface          $parties  Who holds a mandate for the session.
	 *
	 * @spec openspec/changes/archive/2026-12-04-a-new-case-filed-under-a-mandate/tasks.md#1
	 */
	public function __construct(
		private readonly PortalMandateServiceInterface $mandates,
		private readonly PortalPartyTreeResolverInterface $tree,
		private readonly MandatePartiesInterface $parties,
	) {
	}//end __construct()

	/**
	 * The typed party a create under the named mandate files for, null when
	 * it names none (or `self`, or the action names no party field, so the
	 * create files for the session as before), or the refusal.
	 *
	 * @param array<string, mixed> $action    The matched create action.
	 * @param array<string, mixed> $subject   The resolved subject.
	 * @param string               $mandateId The `mandate` parameter.
	 * @param string               $actingFor The `actingFor` parameter: an entity below the mandate's party.
	 *
	 * @return string|JSONResponse|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-sent-under-a-mandate-files-for-the-mandates-party
	 */
	public function partyFor(array $action, array $subject, string $mandateId, string $actingFor=''): string|JSONResponse|null {
		$mandateId = trim($mandateId);
		if ($mandateId === '' || $mandateId === self::SELF || is_string($action[SessionPartyField::KEY] ?? null) === false) {
			return null;
		}

		$mandate = $this->activeFor(subject: $subject, mandateId: $mandateId);
		if ($mandate === null) {
			return $this->refused();
		}

		$described = $this->mandates->describe(mandate: $mandate);
		$root      = self::rootOf(described: $described);

		$entity = $this->entityOf(actingFor: $actingFor, root: $root);
		if ($this->admits(mandate: $mandate, described: $described, entity: $entity, action: $action) === false) {
			return $this->refused();
		}

		return (new MandateParties())->typed(value: $entity);
	}//end partyFor()

	/**
	 * The party the filing is made for: the one named, else the mandate's root.
	 *
	 * @param string $actingFor The party named by the request, or ''.
	 * @param string $root      The mandate's root party.
	 *
	 * @return string
	 */
	private function entityOf(string $actingFor, string $root): string {
		$entity = $this->parties->untyped(value: $actingFor);
		if ($entity === '') {
			return $root;
		}

		return $entity;
	}//end entityOf()

	/**
	 * Whether the mandate reaches the party and covers the action's case type.
	 *
	 * @param array<string, mixed> $mandate   The active mandate.
	 * @param array<string, mixed> $described The described mandate.
	 * @param string               $entity    The party the filing is made for.
	 * @param array<string, mixed> $action    The action.
	 *
	 * @return bool
	 */
	private function admits(array $mandate, array $described, string $entity, array $action): bool {
		return $entity !== ''
			&& $this->reaches(mandate: $mandate, root: self::rootOf(described: $described), entity: $entity) === true
			&& $this->covers(described: $described, caseType: $this->caseTypeOf(action: $action)) === true;
	}//end admits()

	/**
	 * The active mandate the subject, or a party it holds, has under this id.
	 *
	 * @param array<string, mixed> $subject   The signed-in subject.
	 * @param string               $mandateId The mandate the create was sent under.
	 *
	 * @return array<string, mixed>|null
	 */
	private function activeFor(array $subject, string $mandateId): ?array {
		$held = $this->mandates->mandatesFor(
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			holders: $this->parties->holdersOf(subject: $subject)
		);

		return $this->mandates->activeMandate(mandates: $held, mandateId: $mandateId);
	}//end activeFor()

	/**
	 * The party a mandate acts for: who it is on behalf of, else its organisation.
	 *
	 * @param array<string, mixed> $described The described mandate.
	 *
	 * @return string
	 */
	private static function rootOf(array $described): string {
		$root = (string)($described['onBehalfOf'] ?? '');
		if ($root === '') {
			$root = (string)($described['organisation'] ?? '');
		}

		return $root;
	}//end rootOf()

	/**
	 * The body with the mandate's party in the field the action names; the
	 * body as it is without a party.
	 *
	 * @param array<string, mixed> $action The create action.
	 * @param array<string, mixed> $data   The body, already stamped with the session's party.
	 * @param string|null          $party  The party from partyFor().
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-sent-under-a-mandate-files-for-the-mandates-party
	 */
	public function stamp(array $action, array $data, ?string $party): array {
		$field = ($action[SessionPartyField::KEY] ?? null);
		if ($party === null || $party === '' || is_string($field) === false || preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $field) !== 1) {
			return $data;
		}

		$data[$field] = $party;

		return $data;
	}//end stamp()

	/**
	 * Whether the mandate reaches the entity: its own party, or one below it
	 * when it reaches down the tree. A group past the bound reaches nothing.
	 *
	 * @param array<string, mixed> $mandate The active mandate.
	 * @param string               $root    The party it is held on behalf of.
	 * @param string               $entity  The entity the create files for.
	 *
	 * @return bool
	 */
	private function reaches(array $mandate, string $root, string $entity): bool {
		if ($root === '') {
			return false;
		}

		$scope = $this->tree->entitiesFor(
			root: $root,
			reachesDown: ($this->mandates->reachOf(mandate: $mandate) === PortalMandateServiceInterface::REACH_TREE)
		);

		return $scope['refused'] === false && in_array($entity, $scope['entities'], true) === true;
	}//end reaches()

	/**
	 * Whether the mandate covers the case type: an empty list covers every
	 * type; a narrow mandate covers only what it names, and a create that
	 * names no type is not one of them.
	 *
	 * @param array<string, mixed> $described The mandate, described.
	 * @param string               $caseType  The case type the action files.
	 *
	 * @return bool
	 */
	private function covers(array $described, string $caseType): bool {
		$caseTypes = array_values(array_map('strval', (array)($described['caseTypes'] ?? [])));
		if ($caseTypes === []) {
			return true;
		}

		return $caseType !== '' && in_array($caseType, $caseTypes, true) === true;
	}//end covers()

	/**
	 * The case type the action files: its server default, never the body's.
	 *
	 * @param array<string, mixed> $action The create action.
	 *
	 * @return string
	 */
	private function caseTypeOf(array $action): string {
		$defaults = ($action['defaults'] ?? []);
		if (is_array($defaults) === false) {
			return '';
		}

		$caseType = ($defaults['caseType'] ?? '');
		if (is_string($caseType) === false) {
			return '';
		}

		return $caseType;
	}//end caseTypeOf()

	/**
	 * The one refusal, which says nothing about why.
	 *
	 * @return JSONResponse
	 */
	private function refused(): JSONResponse {
		return new JSONResponse(['error' => 'mandate_refused'], Http::STATUS_FORBIDDEN);
	}//end refused()
}//end class
