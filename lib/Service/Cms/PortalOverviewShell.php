<?php

/**
 * The overview, greeting, My details and block fields of a portal's public shell.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-header-must-be-a-block-whose-shape-the-portal-chooses-req-ptb-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * The overview part of the portal shell projection.
 *
 * PortalShell::project() serves these keys in its own order; this class
 * projects them from the portal record: the greeting's buttons and counts,
 * the company card and facts check, the overview and its aside, the notes
 * and layout of contributed blocks, record and page heads, and the cards of
 * My details.
 */
class PortalOverviewShell {
	/**
	 * The overview fields of the shell, keyed as PortalShell serves them.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
	 */
	public function project(array $portal): array {
		return $this->greetingFields(portal: $portal) + [
			'organisationCard' => (new PortalOrganisationCard())->project(card: ($portal['organisationCard'] ?? null)),
			'factsCheck'     => (new PortalOrganisationCard())->project(card: ($portal['factsCheck'] ?? null)),
			'overviewAside'  => (new PortalOverviewAside())->project(blocks: ($portal['overviewAside'] ?? null)),
			'blockNotes'     => (new PortalBlockNotes())->project(notes: ($portal['blockNotes'] ?? null)),
			'blockLayout'    => (new PortalBlockLayout())->project(layout: ($portal['blockLayout'] ?? null)),
			'overview'       => (new PortalOverview())->project(overview: ($portal['overview'] ?? null)),
			'recordHeads'    => (new PortalRecordHeads())->project(heads: ($portal['recordHeads'] ?? null)),
			'pageHeads'      => (new PortalPageHeads())->project(heads: ($portal['pageHeads'] ?? null)),
		];
	}//end project()

	/**
	 * The greeting's buttons, organisation button and counts, and the cards of My details.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
	 */
	private function greetingFields(array $portal): array {
		return [
			'detailsCards'   => (new PortalDetailsCards())->project(cards: ($portal['detailsCards'] ?? null)),
			'greetingActions' => (new PortalGreetingActions())->project(actions: ($portal['greetingActions'] ?? null)),
			'greetingOrganisation' => ((new PortalGreetingActions())->project(actions: [($portal['greetingOrganisation'] ?? null)])[0] ?? null),
			'greetingCounts' => (new PortalGreetingCounts())->project(counts: ($portal['greetingCounts'] ?? null)),
		];
	}//end greetingFields()
}//end class
