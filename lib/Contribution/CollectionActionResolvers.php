<?php

/**
 * Portaliq Collection Action Resolvers
 *
 * Resolves what a collection names of its contribution's actions: the timed
 * task's endpoints, the item list's remove action, an inbox's reply and answer
 * form, and a collection read through an endpoint action. Split out of the
 * manifest normaliser (phpmd coupling).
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-page-composition-with-resolvable-same-contribution-blocks
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Runs the collection resolvers in the order their references need.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-page-composition-with-resolvable-same-contribution-blocks
 */
class CollectionActionResolvers {

	/**
	 * Resolve every collection's references to this contribution's actions.
	 *
	 * @param array<int, array<string, mixed>> $collections The collections.
	 * @param array<int, array<string, mixed>> $actions     The contribution's normalised actions.
	 * @param string                           $app         The contributing app's id.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-page-composition-with-resolvable-same-contribution-blocks
	 */
	public function resolve(array $collections, array $actions, string $app): array {
		// A timed task names five endpoint actions of THIS contribution
		// (portal-take-assessment); a block that cannot be resolved falls
		// back to an ordinary list.
		$collections = (new TimedTaskConfigNormaliser())->resolve(collections: $collections, actions: $actions);

		// The item list (my-dossiers): its remove action must be one of the
		// collection's own row actions, so it resolves after them.
		$collections = (new ItemListConfigNormaliser())->resolve(collections: $collections, actions: $actions);

		// An inbox collection's reply must be one of this contribution's create
		// actions (inbox-reply-with-attachments REQ-IRA-001).
		$collections = (new InboxReplyConfigNormaliser())->resolve(collections: $collections, actions: $actions);

		// A message may carry the app's own form to answer it in place
		// (a-message-carries-its-answer-form): one of this contribution's
		// create actions.
		$collections = (new InboxFormActionNormaliser())->resolve(collections: $collections, actions: $actions);

		// A collection read through one of its endpoint actions (keepiq portal-handover).
		return (new EndpointCollectionSource())->resolve(collections: $collections, actions: $actions, app: $app);
	}//end resolve()
}//end class
