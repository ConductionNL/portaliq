<?php

/**
 * Portaliq Case Page Answer
 *
 * Assembles what the case page shows about one case: the projected case, its
 * writable set, withdrawal, documents, questions, actions, outcome and layout.
 * Split out of the case controller (phpmd class complexity).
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

use OCA\Portaliq\Kernel\Contracts\CitizenCaseDocumentsInterface;
use OCA\Portaliq\Kernel\Contracts\CitizenWritableSetResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;

/**
 * Builds the answer of the case page.
 *
 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
 */
class CasePageAnswer {

	/**
	 * Constructor.
	 *
	 * @param CitizenWritableSetResolverInterface $writableSet What may be changed and withdrawn.
	 * @param CitizenCaseDocumentsInterface       $documents   The case's documents.
	 * @param PortalContributionRegistryInterface $registry    The contribution registry.
	 * @param CasePageReaders                     $pages       The case page's optional readers.
	 */
	public function __construct(
		private readonly CitizenWritableSetResolverInterface $writableSet,
		private readonly CitizenCaseDocumentsInterface $documents,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly CasePageReaders $pages,
	) {
	}//end __construct()

	/**
	 * The case page's answer for a resolved case.
	 *
	 * @param array<string, mixed> $context  The resolved case context.
	 * @param array<string, mixed> $visible  The case as the visitor may see it.
	 * @param array<string, string> $target  The register, schema and id of the case.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
	 */
	public function build(array $context, array $visible, array $target): array {
		return $this->caseFacts(context: $context, visible: $visible, target: $target) + $this->pageParts(context: $context, visible: $visible, target: $target);
	}//end build()

	/**
	 * The case itself: what the visitor may see, what they may write, how they may end it and its documents.
	 *
	 * @param array<string, mixed>  $context The resolved case context.
	 * @param array<string, mixed>  $visible The case as the visitor may see it.
	 * @param array<string, string> $target  The register, schema and id of the case.
	 *
	 * @return array<string, mixed>
	 */
	private function caseFacts(array $context, array $visible, array $target): array {
		return [
			'case' => $visible,
			'writableSet' => $context['set'],
			// What the portal may offer about ending this request, resolved
			// from the case type rather than from any list the portal keeps
			// (withdrawing-your-own-case REQ-WOC-001).
			'withdrawal' => $this->writableSet->withdrawal(
				action: $context['action'],
				case: $context['case'],
				closedField: (string)($context['closedField'] ?? '')
			),
			'documents' => $this->documents->listFor(context: $context, register: $target['register'], schema: $target['schema'], id: $target['id']),
			'documentsLabel' => (string)($context['documents']['label'] ?? ''),
		];
	}//end caseFacts()

	/**
	 * What the page shows around the case: its open questions, its actions, its outcome and its layout.
	 *
	 * @param array<string, mixed>  $context The resolved case context.
	 * @param array<string, mixed>  $visible The case as the visitor may see it.
	 * @param array<string, string> $target  The register, schema and id of the case.
	 *
	 * @return array<string, mixed>
	 */
	private function pageParts(array $context, array $visible, array $target): array {
		return [
			// The open questions of the case's app on this case, each with the
			// row action that answers it (woo-dossier-in-my-cases REQ-WDM-001).
			'questions' => $this->pages->questionsFor(registry: $this->registry, context: $context),
			// The create actions a contribution places on this case, open or closed
			// as the server reckons it (case-page-objection-and-complaint REQ-COC-002).
			'caseActions' => $this->pages->actionsFor(
				registry: $this->registry,
				context: $context,
				register: $target['register'],
				schema: $target['schema']
			),
			// Which projected fields hold the public outcome and its explanation
			// (case-outcome-on-the-case-page REQ-COC-001); the page shows them
			// only once the case has ended.
			'outcome' => ($context['outcome'] ?? null),
			// What buildiq's page layout shows on this case, asked as the
			// visitor (competitor-parity-2026-09 17.3); null renders as today.
			'layout' => $this->pages->pageLayout?->forCase(target: $target, case: $context['case'], visible: $visible),
		];
	}//end pageParts()
}//end class
