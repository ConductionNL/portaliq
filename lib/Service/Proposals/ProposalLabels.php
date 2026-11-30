<?php

/**
 * Portaliq Proposal Labels
 *
 * The words a person reads beside a change proposal: the field's name as its
 * schema titles it, and who proposed it. A proposal stores property keys and
 * a proposer reference; the queue showed both raw ("description",
 * "dbg5120"), while board PtReviewProposal draws the field's title and the
 * proposer's name.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Proposals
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
 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Proposals;

use OCA\Portaliq\Kernel\Contracts\PortalSchemaReaderInterface;
use OCP\IUserManager;

/**
 * Adds a `title` to each changed or proposable field and a `proposedByName`
 * to a colleague's proposal.
 *
 * A field keeps its key when the schema cannot be read or has no title for
 * it. Only a staff proposal is named: its proposer is a Nextcloud account. A
 * portal proposer's reference is not a name, so it stays unnamed here.
 *
 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
 */
class ProposalLabels {

	/**
	 * The titles read per schema in this request.
	 *
	 * @var array<string, array<string, string>>
	 */
	private array $titles = [];

	/**
	 * Constructor.
	 *
	 * @param PortalSchemaReaderInterface $schemas Reads a schema's properties.
	 * @param IUserManager $users Names a colleague.
	 */
	public function __construct(
		private readonly PortalSchemaReaderInterface $schemas,
		private readonly IUserManager $users,
	) {
	}//end __construct()

	/**
	 * The proposals with field titles and, for a colleague's, the proposer's name.
	 *
	 * Each proposal's fields are titled from its own record's schema
	 * (`subjectSchema`).
	 *
	 * @param array<int, array<string, mixed>> $proposals The proposals.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	public function forProposals(array $proposals): array {
		$labelled = [];
		foreach ($proposals as $proposal) {
			if (is_array($proposal['changes'] ?? null) === true) {
				$schema = (string) ($proposal['subjectSchema'] ?? '');
				$proposal['changes'] = $this->withTitles(fields: $proposal['changes'], schema: $schema);
			}

			$proposal['proposedByName'] = $this->proposerName(proposal: $proposal);
			$labelled[] = $proposal;
		}

		return $labelled;
	}//end forProposals()

	/**
	 * Each field with its schema title, under `title`.
	 *
	 * @param array<int, mixed> $fields Each with a `property`.
	 * @param string $schema The schema the fields belong to.
	 *
	 * @return array<int, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	public function withTitles(array $fields, string $schema): array {
		$titles   = $this->titlesOf(schema: $schema);
		$withName = [];
		foreach ($fields as $field) {
			if (is_array($field) === true) {
				$property       = (string) ($field['property'] ?? '');
				$field['title'] = ($titles[$property] ?? $property);
			}

			$withName[] = $field;
		}

		return $withName;
	}//end withTitles()

	/**
	 * The display name of a colleague who proposed, or null.
	 *
	 * @param array<string, mixed> $proposal The proposal.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	private function proposerName(array $proposal): ?string {
		$uid = (string) ($proposal['proposedBy'] ?? '');
		if (($proposal['channel'] ?? '') !== 'staff' || $uid === '') {
			return null;
		}

		$name = $this->users->getDisplayName($uid);
		if ($name === null || $name === '') {
			return $uid;
		}

		return $name;
	}//end proposerName()

	/**
	 * The schema's property titles by key, read once per schema.
	 *
	 * @param string $schema The schema slug.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/archive/2026-11-30-change-proposals-reach-the-case-page/tasks.md#t07
	 */
	private function titlesOf(string $schema): array {
		if (isset($this->titles[$schema]) === true) {
			return $this->titles[$schema];
		}

		$titles     = [];
		$definition = null;
		if ($schema !== '') {
			$definition = $this->schemas->readSchema(slug: $schema);
		}

		$properties = ($definition['properties'] ?? []);
		if (is_array($properties) === true) {
			foreach ($properties as $key => $property) {
				if (is_array($property) === false) {
					continue;
				}

				$title = ($property['title'] ?? '');
				if (is_string($title) === true && trim($title) !== '') {
					$titles[(string) $key] = trim($title);
				}
			}
		}

		$this->titles[$schema] = $titles;

		return $titles;
	}//end titlesOf()

}//end class
