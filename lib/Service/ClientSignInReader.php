<?php

/**
 * Client Sign-In Reader
 *
 * Answers a bearer how its client organisation signs in, for the client
 * administrator only. The acting account and its organisation come from the
 * bearer, never from the request, and the administrator role is checked here
 * on the server before the operator's override is read.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCP\AppFramework\Http;

/**
 * The sign-in link of the bearer's client organisation, with the status to answer it with.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
 */
class ClientSignInReader {

	/**
	 * Constructor.
	 *
	 * @param BearerSessionResolverInterface  $session   Resolves the bearer.
	 * @param PortalAccountService            $accounts  Finds the signed-in account.
	 * @param PortalOrganisationConfigService $orgConfig Reads the operator organisation's override.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly BearerSessionResolverInterface $session,
		private readonly PortalAccountService $accounts,
		private readonly PortalOrganisationConfigService $orgConfig,
	) {
	}//end __construct()

	/**
	 * The answer for the bearer: 401 without a session, 403 for anyone but the
	 * client administrator, else the link.
	 *
	 * @param string|null $authorization The Authorization header.
	 *
	 * @return array{status: int, data: array<string, mixed>}
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
	 */
	public function forBearer(?string $authorization): array {
		$subject = $this->session->resolveFromBearer($authorization);
		if ($subject === null) {
			return ['status' => Http::STATUS_UNAUTHORIZED, 'data' => ['authenticated' => false]];
		}

		$organisation = $this->managedOrganisation(subject: $subject);
		if ($organisation === null) {
			return ['status' => Http::STATUS_FORBIDDEN, 'data' => ['result' => 'forbidden']];
		}

		$link = (new ClientSignInLink())->for(overrides: $this->overridesOf(subject: $subject), clientOrganisation: $organisation);

		return ['status' => Http::STATUS_OK, 'data' => $link];
	}//end forBearer()

	/**
	 * The client organisation the bearer administers, or null when it administers none.
	 *
	 * @param array<string, mixed> $subject The resolved bearer.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
	 */
	private function managedOrganisation(array $subject): ?string {
		$actor = $this->accounts->findBySubjectRef(subjectRef: (string)($subject['subjectRef'] ?? ''));
		if ($actor === null) {
			return null;
		}

		$organisation = (string)($actor['clientOrganisation'] ?? '');
		if ((new ClientTeamRules())->mayManage(actor: $actor, organisation: $organisation) === false) {
			return null;
		}

		return $organisation;
	}//end managedOrganisation()

	/**
	 * The presentation override of the bearer's operator organisation, or none.
	 *
	 * @param array<string, mixed> $subject The resolved bearer.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
	 */
	private function overridesOf(array $subject): array {
		$presentation = $this->orgConfig->presentationFor(orgSlug: (string)($subject['organisation'] ?? ''));
		if ($presentation === null) {
			return [];
		}

		return (array)($presentation['overrides'] ?? []);
	}//end overridesOf()
}//end class
