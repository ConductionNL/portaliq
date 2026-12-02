<?php

/**
 * Portaliq Case Page Readers
 *
 * The optional readers the case page's answer draws on beside the case itself:
 * the result link filter, the open questions, the create actions and the
 * buildiq page layout. Each may be absent, and the page then shows what it
 * shows without it. One holder keeps the case controller's constructor to the
 * boundaries it crosses (gate-122).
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
 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Holds the case page's optional readers.
 *
 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
 */
class CasePageReaders {

	/**
	 * Constructor.
	 *
	 * @param CaseResultLink|null      $resultLinks Keeps a case's result link only on a trusted domain (woo-dossier-in-my-cases).
	 * @param CaseQuestions|null       $questions   Reads the open questions of the case's app on this case (woo-dossier-in-my-cases).
	 * @param CaseActionsResolver|null $caseActions The create actions placed on the case page (REQ-COC-002).
	 * @param CasePageLayout|null      $pageLayout  What buildiq's page layout shows, asked as the visitor (competitor-parity-2026-09 17.3).
	 */
	public function __construct(
		public readonly ?CaseResultLink $resultLinks = null,
		public readonly ?CaseQuestions $questions = null,
		public readonly ?CaseActionsResolver $caseActions = null,
		public readonly ?CasePageLayout $pageLayout = null,
	) {
	}//end __construct()
}//end class
