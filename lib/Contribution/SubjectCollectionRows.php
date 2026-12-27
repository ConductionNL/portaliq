<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
 * @copyright 2026 Conduction B.V.
 * @author   Conduction Development Team <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCA\Portaliq\Kernel\Contracts\CaseTypeNamesInterface;
use OCA\Portaliq\Kernel\Contracts\CaseTypeVisibilityInterface;
use OCA\Portaliq\Kernel\Contracts\ColumnOverridesInterface;
use OCA\Portaliq\Kernel\Contracts\PortalBranchScopeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalUserDisplayNamesInterface;
use OCA\Portaliq\Kernel\Contracts\VisibleFromGateInterface;
use OCA\Portaliq\Kernel\Support\PortalBranchScope;
use OCA\Portaliq\Service\CaseTypeColumns\ColumnOverrides;
use OCA\Portaliq\Service\PortalUserDisplayNames;
use OCA\Portaliq\Service\Tenancy\SchemaTenancy;
use OCP\IRequest;

/**
 * The rows a collection's screen shows a subject: the scoped read, then the
 * branch, waiting-row, hidden-case-type, user-name, case-type-name and column
 * passes. The resident's list, the PDF of that list and an editor's preview
 * of a Mijn page (mijn-pages-on-grid REQ-MPG-009) all read here, so none of
 * them can hold a row the others would not. It only reads: no read mark, no
 * action.
 *
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-7
 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t02
 */
class SubjectCollectionRows {

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReaderInterface      $reader          Reads the subject's own rows.
	 * @param VisibleFromGateInterface         $visibleFromGate Holds a row back until its moment has passed.
	 * @param PortalBranchScopeInterface       $branches        Keeps a branch session to its branch.
	 * @param PortalUserDisplayNamesInterface  $userNames       Reads a `render: "user"` column as the user's name.
	 * @param CaseTypeVisibilityInterface|null $caseTypes       The case types and columns of the serving portal; absent hides nothing.
	 * @param CaseTypeNamesInterface|null      $typeNames       Names each case's type; absent names none.
	 */
	public function __construct(
		private readonly PortalObjectReaderInterface $reader,
		private readonly VisibleFromGateInterface $visibleFromGate,
		private readonly PortalBranchScopeInterface $branches=new PortalBranchScope(),
		private readonly PortalUserDisplayNamesInterface $userNames=new PortalUserDisplayNames(),
		private readonly ?CaseTypeVisibilityInterface $caseTypes=null,
		private readonly ?CaseTypeNamesInterface $typeNames=null,
	) {
	}//end __construct()

	/**
	 * The rows the collection's screen shows this subject.
	 *
	 * @param IRequest                                            $request The request, for the serving portal's case types.
	 * @param array<string, mixed>                                $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $match   The subject's own collection.
	 * @param array{register: string, schema: string}             $target  The register and schema read.
	 *
	 * @return array<int, mixed> The rows.
	 *
	 * @SuppressWarnings(PHPMD.StaticAccess) SchemaTenancy::isOrganisationScoped() is the one static tenancy table every read path asks.
	 *
	 * @spec openspec/changes/archive/2026-10-09-cases-export-own-data-pdf/tasks.md#t02
	 */
	public function rows(IRequest $request, array $subject, array $match, array $target): array {
		$collection = $match['collection'];
		$schema     = $target['schema'];
		// A session with no organisation reads nothing of an organisation-scoped schema
		// (operate-portals-per-organisation REQ-OPO-002).
		if ((string)($subject['organisation'] ?? '') === '' && SchemaTenancy::isOrganisationScoped(schema: $schema) === true) {
			return [];
		}

		$objects = $this->readRows(subject: $subject, match: $match, target: $target);

		// Change signin-eherkenning-branch D2: a branch session sees its branch only.
		$objects = $this->branches->rows(subject: $subject, collection: $collection, rows: $objects);

		// A row waits until its moment has passed on the server clock
		// (site-school-blocks, `visibleFromField`).
		$objects = $this->visibleFromGate->rows(rows: $objects, collection: $collection);
		$objects = $this->withoutHiddenTypes(request: $request, subject: $subject, collection: $collection, rows: $objects);

		// A `render: "user"` column answers the user's name, never the user id
		// (contribution-user-display-name).
		$objects = $this->userNames->rows(rows: $objects, collection: $collection);

		// A case card names its case's type, as Mijn zaken does
		// (site-mijn-omgeving-components REQ-SMO-030).
		$objects = ($this->typeNames?->stampRows(rows: $objects, collection: $collection) ?? $objects);

		return $this->columns(request: $request, subject: $subject)->rows(rows: $objects, collection: $collection);
	}//end rows()

	/**
	 * The serving portal's column settings per case type, or none without a
	 * case type service.
	 *
	 * @param IRequest             $request The request.
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return ColumnOverridesInterface
	 *
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-case-row-reads-with-its-case-types-columns
	 */
	public function columns(IRequest $request, array $subject): ColumnOverridesInterface {
		if ($this->caseTypes === null) {
			return new ColumnOverrides(byType: [], types: null);
		}

		return $this->caseTypes->servingColumns(request: $request, subject: $subject);
	}//end columns()

	/**
	 * The rows without a case of a type this portal does not show
	 * (operate-show-per-case-type REQ-OSC-002).
	 *
	 * @param IRequest             $request    The request.
	 * @param array<string, mixed> $subject    The resolved subject.
	 * @param array<string, mixed> $collection The collection.
	 * @param array<int, mixed>    $rows       The rows.
	 *
	 * @return array<int, mixed>
	 */
	private function withoutHiddenTypes(IRequest $request, array $subject, array $collection, array $rows): array {
		$hidden = ($this->caseTypes?->hiddenForCollection(request: $request, subject: $subject, collection: $collection) ?? []);
		if ($hidden === []) {
			return $rows;
		}

		return array_values(
			array_filter(
				$rows,
				fn ($row): bool => (is_array($row) === false || $this->caseTypes?->rowIsHidden(row: $row, collection: $collection, hidden: $hidden) !== true)
			)
		);
	}//end withoutHiddenTypes()

	/**
	 * The collection's rows before the screen's passes: what the public may
	 * read for a collection its app declares `anonymous`, else the rows the
	 * subject owns.
	 *
	 * @param array<string, mixed>                                $subject The resolved subject.
	 * @param array{collection: array<string, mixed>, app: string} $match   The subject's own collection.
	 * @param array{register: string, schema: string}             $target  The register and schema read.
	 *
	 * @return array<int, mixed> The rows.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-anonymous-collection-shows-what-the-public-may-read
	 */
	private function readRows(array $subject, array $match, array $target): array {
		$collection = $match['collection'];
		$register   = $target['register'];
		$schema     = $target['schema'];
		if (($collection['anonymous'] ?? false) === true) {
			return $this->publicRows(collection: $collection, target: $target + ['organisation' => (string)($subject['organisation'] ?? '')]);
		}

		return $this->reader->readCollection(
			register: $register,
			schema: $schema,
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			limit: 200,
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null),
			// Declared narrowing filter: applied BEFORE the scope filter, so it
			// can only ever subset the subject's own rows.
			filter: (array)($collection['filter'] ?? [])
		);
	}//end readRows()

	/**
	 * The rows an anonymous collection shows: what the public may read.
	 *
	 * @param array<string, mixed>                                          $collection The declared collection.
	 * @param array{register: string, schema: string, organisation: string} $target     The register and schema read, and the subject's organisation.
	 *
	 * @return array<int, mixed> The rows.
	 */
	private function publicRows(array $collection, array $target): array {
		return $this->reader->readPublicCollection(
			register: $target['register'],
			schema: $target['schema'],
			organisation: $target['organisation'],
			limit: 200,
			fields: ($collection['fields'] ?? null),
			filter: (array)($collection['filter'] ?? [])
		);
	}//end publicRows()
}//end class
