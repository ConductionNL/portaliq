<?php

/**
 * Portaliq Case Acting As
 *
 * Works out on whose behalf a citizen write is made: the entity and mandate a
 * request names, accepted only when the identity holds the mandate and it
 * reaches the entity. Split out of the case controller (phpmd class size).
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
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\MandatePartiesInterface;
use OCA\Portaliq\Kernel\Contracts\PortalMandateServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalPartyTreeResolverInterface;

/**
 * Stamps the acting entity and mandate onto a resolved subject.
 *
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md#requirement-acting-for-an-entity-below-the-mandate-is-recorded-req-ptv-006
 */
class CaseActingAs {

	/**
	 * Constructor.
	 *
	 * @param PortalMandateServiceInterface    $mandates       The mandates the identity holds.
	 * @param PortalPartyTreeResolverInterface $tree           How far a mandate reaches.
	 * @param MandatePartiesInterface          $mandateParties The MandateParties helper.
	 */
	public function __construct(
		private readonly PortalMandateServiceInterface $mandates,
		private readonly PortalPartyTreeResolverInterface $tree,
		private readonly MandatePartiesInterface $mandateParties,
	) {
	}//end __construct()

	/**
	 * Stamp the entity and mandate this write is made under onto the subject.
	 *
	 * A request may NAME an entity; it can never grant itself one. The named
	 * mandate must be one the identity holds, and the named entity must be one
	 * that mandate reaches at this moment. Anything else leaves the subject
	 * exactly as it was, so the write is recorded as their own. The entity may
	 * be named in the mandate's typed form (`kvk:00001001`) or bare; it is
	 * matched and recorded bare, as the party tree and the case apps name it.
	 * A write that names a held mandate and no entity acts for the party the
	 * mandate is held on behalf of, as the site's case page reads it: the
	 * page sends `mandate=` only, so its writes named nobody (found live,
	 * 29 Nov 2026).
	 *
	 * @param array<string, mixed> $subject   The resolved subject.
	 * @param string               $actingFor  The entity the request names, or ''.
	 * @param string               $mandateId  The mandate the request names, or ''.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md#requirement-acting-for-an-entity-below-the-mandate-is-recorded-req-ptv-006
	 */
	public function actingAs(array $subject, string $actingFor, string $mandateId): array {
		$entity = $this->mandateParties->untyped(value: $actingFor);
		if ($entity === '') {
			$entity = $this->mandateParty(subject: $subject, mandateId: $mandateId);
		}

		if ($entity === '') {
			return $subject;
		}

		$described = $this->mandateReaching(subject: $subject, entity: $entity, mandateId: $mandateId);
		if ($described === null) {
			return $subject;
		}

		$subject['actingForEntity'] = $entity;
		$subject['actingUnderMandate'] = $described['id'];
		// The name the mandate holder and the represented person know it by,
		// so the case app can say "namens" in words (write-record-names-the-mandate).
		$subject['actingForLabel'] = (string)($described['label'] ?? '');

		return $subject;
	}//end actingAs()

	/**
	 * The bare party the named held mandate is held on behalf of, or ''.
	 *
	 * @param array<string, mixed> $subject   The resolved subject.
	 * @param string               $mandateId The mandate the request names.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md#requirement-acting-for-an-entity-below-the-mandate-is-recorded-req-ptv-006
	 */
	private function mandateParty(array $subject, string $mandateId): string {
		if ($mandateId === '') {
			return '';
		}

		$active = $this->heldMandate(subject: $subject, mandateId: $mandateId);
		if ($active === null) {
			return '';
		}

		return $this->mandateParties->untyped(value: (string)($this->mandates->describe(mandate: $active)['onBehalfOf'] ?? ''));
	}//end mandateParty()

	/**
	 * The described mandate the request names when the identity holds it and
	 * it reaches the named entity at this moment, else null.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string               $entity  The entity the request names.
	 * @param string               $mandateId The mandate the request names.
	 *
	 * @return array<string, mixed>|null
	 */
	private function mandateReaching(array $subject, string $entity, string $mandateId): ?array {
		$active = $this->heldMandate(subject: $subject, mandateId: $mandateId);
		if ($active === null) {
			return null;
		}

		$described = $this->mandates->describe(mandate: $active);
		$scope     = $this->mandateScope(mandate: $active, described: $described);
		if ($scope['refused'] === true || in_array($entity, $scope['entities'], true) === false) {
			return null;
		}

		return $described;
	}//end mandateReaching()

	/**
	 * The active mandate the request names among those the identity holds,
	 * or null.
	 *
	 * @param array<string, mixed> $subject   The resolved subject.
	 * @param string               $mandateId The mandate the request names.
	 *
	 * @return array<string, mixed>|null
	 */
	private function heldMandate(array $subject, string $mandateId): ?array {
		$held = $this->mandates->mandatesFor(
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			holders: $this->mandateParties->holdersOf(subject: $subject)
		);
		return $this->mandates->activeMandate(mandates: $held, mandateId: $mandateId);
	}//end heldMandate()

	/**
	 * The entities a mandate reaches: from the party it is held on behalf of,
	 * else its organisation, down the tree when its reach says so.
	 *
	 * @param array<string, mixed> $mandate   The active mandate.
	 * @param array<string, mixed> $described The mandate, described.
	 *
	 * @return array{entities: array<int, string>, refused: bool}
	 */
	private function mandateScope(array $mandate, array $described): array {
		$party = $described['onBehalfOf'];
		if ($party === '') {
			$party = $described['organisation'];
		}

		return $this->tree->entitiesFor(
			root: $party,
			reachesDown: ($this->mandates->reachOf(mandate: $mandate) === PortalMandateServiceInterface::REACH_TREE)
		);
	}//end mandateScope()
}//end class
