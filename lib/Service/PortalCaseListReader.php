<?php

/**
 * Portaliq Portal Case List Reader
 *
 * "Mijn zaken": every `kind: cases` collection across the subject's
 * contributions, merged into one list and tagged with the app it came from.
 * A collection scoped by a `scopeClaim` reaches the cases a case app attached
 * to the account before its owner ever logged in, which is what makes a case
 * filed at the desk show up on the first login.
 *
 * Every read goes through PortalObjectReader, so the per-row subject, tenant
 * and trust boundary is the same one an ordinary collection read crosses. A
 * collection with no way to scope it is skipped, never read unscoped.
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
 * @spec openspec/specs/portal-identity-space/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Contribution\CaseStatusLabelField;
use OCA\Portaliq\Kernel\Contracts\PortalCaseListReaderInterface;
use OCA\Portaliq\Kernel\Support\PortalBranchScope;
use OCA\Portaliq\Service\Identity\MandateParties;
use OCA\Portaliq\Kernel\Support\SessionTrust;

/**
 * Merges every `kind: cases` collection into the subject's own case list.
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
class PortalCaseListReader implements PortalCaseListReaderInterface {
	/**
	 * The collection kind this reader fans out over.
	 */
	public const KIND = 'cases';

	/**
	 * Row cap per case collection.
	 */
	private const ROW_LIMIT = 200;

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader The subject-scoped OpenRegister reader.
	 * @param Identity\PortalMandateService|null $mandates Resolves what a
	 *                                                     mandate covers.
	 *                                                     Optional so the
	 *                                                     subject's own cases
	 *                                                     never depend on the
	 *                                                     mandate record.
	 * @param PortalBranchScope $branches The branch filter of signin-eherkenning-branch.
	 * @param CaseTypeNames|null $typeNames Names each row's case type
	 *                                      (site-mijn-omgeving-components
	 *                                      REQ-SMO-030); without it rows
	 *                                      carry no name.
	 */
	public function __construct(
		private readonly ScopedCollectionReaderInterface $reader,
		private readonly ?Identity\PortalMandateService $mandates = null,
		private readonly PortalBranchScope $branches = new PortalBranchScope(),
		private readonly ?CaseTypeNames $typeNames = null,
	) {
	}//end __construct()

	/**
	 * Every case the subject may see, across every contributing app.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $aggregate The subject's aggregated manifest.
	 * @param array<int, string> $hiddenCaseTypes The case type ids the serving
	 *                                            portal does not show.
	 *
	 * @return array<int, array<string, mixed>> The merged case rows.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-hidden-case-type-does-not-reach-residents-req-osc-002
	 */
	public function listCases(array $subject, array $aggregate, array $hiddenCaseTypes = []): array {
		$run  = new CaseListRun(subject: $subject, hidden: $hiddenCaseTypes);
		$rows = [];
		foreach (($aggregate['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === false) {
				continue;
			}

			$rows = array_merge($rows, $this->ownRowsOfContribution(run: $run, contribution: $contribution));
		}

		return $this->newestFirst(rows: $rows);
	}//end listCases()

	/**
	 * The subject's own case rows one contributing app's case collections
	 * yield.
	 *
	 * @param CaseListRun          $run          The listing.
	 * @param array<string, mixed> $contribution One app's contribution.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function ownRowsOfContribution(CaseListRun $run, array $contribution): array {
		$lists = [];
		foreach (($contribution['collections'] ?? []) as $collection) {
			if ($this->isListedCollection(run: $run, collection: $collection) === false) {
				continue;
			}

			$source  = new CaseListSource(contribution: $contribution, collection: $collection);
			$lists[] = $this->ownRowsOfCollection(run: $run, source: $source);
		}

		// A case two collections of the app hold (Mijn zaken and a theme's
		// cases) is listed once, as the first collection stamped it.
		return (new UniqueCaseRows())->merged(lists: $lists);
	}//end ownRowsOfContribution()

	/**
	 * Whether a collection is a case collection the subject's trust meets.
	 *
	 * Defence in depth: the aggregate is trust-filtered already, and a case
	 * list is exactly the surface where a second check is worth its line.
	 *
	 * @param CaseListRun $run        The listing.
	 * @param mixed       $collection One declared collection.
	 *
	 * @return bool
	 */
	private function isListedCollection(CaseListRun $run, mixed $collection): bool {
		if (is_array($collection) === false || ($collection['kind'] ?? '') !== self::KIND) {
			return false;
		}

		return (new SessionTrust())->trustSatisfies((string)($run->subject['trust'] ?? ''), ($collection['minTrust'] ?? null));
	}//end isListedCollection()

	/**
	 * The subject's own rows of one case collection, the hidden case types
	 * left out, each stamped with where it came from.
	 *
	 * @param CaseListRun    $run    The listing.
	 * @param CaseListSource $source The case collection and its app.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function ownRowsOfCollection(CaseListRun $run, CaseListSource $source): array {
		$read = (new UniqueCaseRows())->merged(
			lists: [
				$this->readCases(subject: $run->subject, collection: $source->collection, contributingApp: $source->appId),
				$this->companyCases(subject: $run->subject, source: $source),
			]
		);

		$rows = [];
		foreach ($read as $row) {
			if (in_array($source->typeOf(row: $row), $run->hidden, true) === true) {
				continue;
			}

			$rows[] = $this->stampedRow(row: $row, source: $source);
		}

		return $rows;
	}//end ownRowsOfCollection()

	/**
	 * The cases filed for the company an eHerkenning session signs in for.
	 *
	 * Such a session files as its company (`kvk:<8 digits>` in the party
	 * field, SessionPartyField), so the company's own cases are read by the
	 * party field the collection declares (`mandateField`), whoever of the
	 * company filed them. Any other session, an eHerkenning session without
	 * its company's number, or a collection without a party field, reads
	 * nothing here. A branch session still sees its branch only.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param CaseListSource       $source  The case collection and its app.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-a-company-session-lists-the-cases-filed-for-its-company
	 */
	private function companyCases(array $subject, CaseListSource $source): array {
		$collection   = $source->collection;
		$mandateField = (string)($collection['mandateField'] ?? '');
		$party        = (new MandateParties())->partyOf(subject: $subject);
		if ($mandateField === '' || $party === null || str_starts_with($party, 'kvk:') === false) {
			return [];
		}

		$rows = $this->readParty(
			collection: $collection,
			contributingApp: $source->appId,
			mandateField: $mandateField,
			party: substr($party, 4),
			organisation: (string)($subject['organisation'] ?? ''),
			audience: (string)($subject['audience'] ?? '')
		);

		return $this->branches->rows(subject: $subject, collection: $collection, rows: $rows);
	}//end companyCases()

	/**
	 * A case row stamped with its source, whether it is closed, its status
	 * label and its case type's name.
	 *
	 * @param array<string, mixed> $row    The case row.
	 * @param CaseListSource       $source The case collection and its app.
	 *
	 * @return array<string, mixed>
	 */
	private function stampedRow(array $row, CaseListSource $source): array {
		$collection = $source->collection;
		$caseType   = $source->typeOf(row: $row);

		$row['_source'] = $source->stamp();
		$row['_closed'] = (new CaseRowMarker())->isClosed(row: $row, collection: $collection);
		$row = (new CaseStatusLabelField())->stamp(row: $row, collection: $collection);
		return ($this->typeNames?->stamp(row: $row, collection: $collection, typeId: $caseType) ?? $row);
	}//end stampedRow()

	/**
	 * The rows, newest first.
	 *
	 * @param array<int, array<string, mixed>> $rows The case rows.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function newestFirst(array $rows): array {
		$marker = new CaseRowMarker();
		usort(
			$rows,
			static function (array $first, array $second) use ($marker): int {
				return strcmp($marker->dateOf(row: $second), $marker->dateOf(row: $first));
			}
		);

		return $rows;
	}//end newestFirst()

	/**
	 * The cases a mandate opens, on top of the subject's own.
	 *
	 * A mandate reads a collection by the party field the collection declares
	 * (`mandateField`), never by the subject field: the whole point is that
	 * these are somebody else's cases, read because a mandate says so. A
	 * collection that declares no party field is skipped, so an app that never
	 * thought about mandates cannot leak its rows through one. Every row names
	 * the mandate that granted it.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $aggregate The subject's aggregated manifest.
	 * @param array<int, array<string, mixed>> $mandates The live mandates.
	 * @param array<int, string> $hiddenCaseTypes The case type ids the serving
	 *                                            portal does not show.
	 *
	 * @return array<int, array<string, mixed>> The mandated case rows.
	 *
	 * @spec openspec/specs/portal-identity-and-the-organisations-cases/spec.md
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-hidden-case-type-does-not-reach-residents-req-osc-002
	 */
	public function listMandatedCases(array $subject, array $aggregate, array $mandates, array $hiddenCaseTypes = []): array {
		if ($this->mandates === null || $mandates === []) {
			// No mandate recorded is the closed default: none of the
			// organisation's cases, not all of them.
			return [];
		}

		$run = new CaseListRun(subject: $subject, hidden: $hiddenCaseTypes);
		$run->mandates = $mandates;
		$rows = [];
		foreach (($aggregate['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === false) {
				continue;
			}

			$rows = array_merge($rows, $this->mandatedRowsOfContribution(run: $run, contribution: $contribution));
		}

		return $rows;
	}//end listMandatedCases()

	/**
	 * The mandated rows one contributing app's case collections yield.
	 *
	 * A collection that declares no party field (`mandateField`) is skipped,
	 * so an app that never thought about mandates cannot leak its rows
	 * through one.
	 *
	 * @param CaseListRun          $run          The mandated listing.
	 * @param array<string, mixed> $contribution One app's contribution.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-identity-and-the-organisations-cases/spec.md
	 */
	private function mandatedRowsOfContribution(CaseListRun $run, array $contribution): array {
		$rows = [];
		foreach (($contribution['collections'] ?? []) as $collection) {
			if ($this->isListedCollection(run: $run, collection: $collection) === false) {
				continue;
			}

			if ((string)($collection['mandateField'] ?? '') === '') {
				continue;
			}

			$source = new CaseListSource(contribution: $contribution, collection: $collection);
			$rows[] = $this->mandatedRowsOfCollection(run: $run, source: $source);
		}

		return (new UniqueCaseRows())->merged(lists: $rows);
	}//end mandatedRowsOfContribution()

	/**
	 * The rows every live mandate opens on one case collection, the hidden
	 * case types left out.
	 *
	 * @param CaseListRun    $run    The mandated listing.
	 * @param CaseListSource $source The case collection and its app.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function mandatedRowsOfCollection(CaseListRun $run, CaseListSource $source): array {
		$rows = [];
		foreach ($run->mandates as $mandate) {
			foreach ($this->mandatedRowsOfMandate(run: $run, source: $source, mandate: $mandate) as $row) {
				if (in_array($source->typeOf(row: $row), $run->hidden, true) === false) {
					$rows[] = $row;
				}
			}
		}

		return $rows;
	}//end mandatedRowsOfCollection()

	/**
	 * The rows one mandate opens on one collection.
	 *
	 * The entities a mandate reaches are resolved by the caller from the party
	 * tree at request time (REQ-PTV-003). A flat mandate reaches the entity it
	 * names and no other.
	 *
	 * @param CaseListRun          $run     The mandated listing.
	 * @param CaseListSource       $source  The case collection and its app.
	 * @param array<string, mixed> $mandate The mandate being spent.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	private function mandatedRowsOfMandate(CaseListRun $run, CaseListSource $source, array $mandate): array {
		$described = $this->mandates?->describe(mandate: $mandate);
		if ($described === null) {
			return [];
		}

		$read = new MandatedRead(source: $source, mandate: $mandate);
		$read->described = $described;
		$read->party     = $read->heldFor();
		if ($read->party === '') {
			return [];
		}

		$rows = [];
		foreach ($read->reachedEntities() as $entity) {
			if ((string)$entity === '') {
				continue;
			}

			$read->entity = (string)$entity;
			$rows = array_merge($rows, $this->mandatedRowsOfEntity(run: $run, read: $read));
		}

		return $rows;
	}//end mandatedRowsOfMandate()

	/**
	 * The rows one entity a mandate reaches holds in the collection, those
	 * the mandate covers, stamped.
	 *
	 * @param CaseListRun  $run  The mandated listing.
	 * @param MandatedRead $read The mandate's read, at the entity being read.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function mandatedRowsOfEntity(CaseListRun $run, MandatedRead $read): array {
		$collection = $read->source->collection;
		$partyRows  = $this->readParty(
			collection: $collection,
			contributingApp: $read->source->appId,
			mandateField: (string)($collection['mandateField'] ?? ''),
			party: $read->entity,
			organisation: $read->described['organisation'],
			audience: (string)($run->subject['audience'] ?? '')
		);

		return $this->stampMandatedRows(partyRows: $partyRows, read: $read);
	}//end mandatedRowsOfEntity()

	/**
	 * The rows of one party that this mandate really covers, each stamped
	 * with where it came from and what granted it.
	 *
	 * @param array<int, array<string, mixed>> $partyRows The rows read for the entity.
	 * @param MandatedRead                     $read      The mandate's read, at the entity being read.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	private function stampMandatedRows(array $partyRows, MandatedRead $read): array {
		$rows = [];
		foreach ($partyRows as $row) {
			if ($this->isCoveredRow(read: $read, row: $row) === false) {
				continue;
			}

			$row = $this->stampedRow(row: $row, source: $read->source);
			$row['_mandate'] = $read->described;
			// The case is the subsidiary's, and says so: it is never presented
			// as the parent's own (REQ-PTV-005).
			$row['_entity'] = $read->entity;

			$rows[] = $row;
		}

		return $rows;
	}//end stampMandatedRows()

	/**
	 * Whether the mandate really covers a row of the entity being read.
	 *
	 * @param MandatedRead         $read The mandate's read, at the entity being read.
	 * @param array<string, mixed> $row  The row read for the entity.
	 *
	 * @return bool
	 */
	private function isCoveredRow(MandatedRead $read, array $row): bool {
		$caseType = $read->source->typeOf(row: $row);
		if ($this->mandates?->covers(mandate: $read->mandate, caseType: $caseType) !== true) {
			// A mandate narrower than the organisation lists only what it
			// names.
			return false;
		}

		// REQ-PTV-002: a case type that says nothing about parent access is
		// not reachable that way, whatever the mandate says.
		return $read->entity === $read->party || $read->source->reachableThroughAParent(caseType: $caseType) === true;
	}//end isCoveredRow()

	/**
	 * Read one case collection by the party a mandate names.
	 *
	 * @param array<string, mixed> $collection The declared case collection.
	 * @param string $contributingApp The owning app.
	 * @param string $mandateField The field holding the party.
	 * @param string $party The party the mandate is held for.
	 * @param string $organisation The tenant of the mandate.
	 * @param string $audience The subject's audience.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- the parameters are
	 * the scoping boundary itself; folding them away would hide it.
	 *
	 * @spec openspec/specs/portal-mandates/spec.md#requirement-a-mandated-case-list-reads-the-party-in-its-typed-and-its-bare-form-req-mtp-001
	 */
	private function readParty(
		array $collection,
		string $contributingApp,
		string $mandateField,
		string $party,
		string $organisation,
		string $audience,
	): array {
		// A case app stores the party in the typed form a mandate names it in
		// (`subject:<ref>`, `kvk:<8 digits>`); one written before the typed
		// form stores it bare. Both are read, and a case found both ways is
		// listed once (mandate-reads-the-typed-party REQ-MTP-001).
		$forms = array_values(array_unique([(new MandateParties())->typed(value: $party), $party]));
		$reads = array_map(
			fn (string $form): array => $this->reader->readCollection(
				register: (string)($collection['register'] ?? ''),
				schema: (string)($collection['schema'] ?? ''),
				scopeField: $mandateField,
				subjectRef: $form,
				organisation: $organisation,
				limit: self::ROW_LIMIT,
				contributingApp: $contributingApp,
				audience: $audience,
				fields: ($collection['fields'] ?? null),
				filter: (array)($collection['filter'] ?? [])
			),
			$forms
		);

		return (new UniqueCaseRows())->merged(lists: $reads);
	}//end readParty()

	/**
	 * Read one case collection, subject-scoped, or nothing when it cannot be
	 * scoped at all.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array<string, mixed> $collection The declared case collection.
	 * @param string $contributingApp The owning app, the claim's namespace.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function readCases(array $subject, array $collection, string $contributingApp): array {
		// Fail closed, for the same reason PortalInboxReader does: a case list
		// with nothing to scope it by is every subject's cases, not none.
		if ($this->isUnscoped(subject: $subject, collection: $collection) === true) {
			return [];
		}

		$rows = $this->readScoped(subject: $subject, collection: $collection, contributingApp: $contributingApp);

		// Change signin-eherkenning-branch D2: a branch session sees its branch only.
		return $this->branches->rows(subject: $subject, collection: $collection, rows: $rows);
	}//end readCases()

	/**
	 * Whether nothing scopes the case list: no subject, or no field, claim or via.
	 *
	 * @param array<string, mixed> $subject    The resolved subject.
	 * @param array<string, mixed> $collection The declared case collection.
	 *
	 * @return bool
	 */
	private function isUnscoped(array $subject, array $collection): bool {
		$scopeField = (string)($collection['scopeField'] ?? 'subjectRef');
		$scopeClaim = (string)($collection['scopeClaim'] ?? '');

		return (string)($subject['subjectRef'] ?? '') === ''
			|| ($scopeField === '' && $scopeClaim === '' && ($collection['via'] ?? null) === null);
	}//end isUnscoped()

	/**
	 * The rows of the case collection, scoped to the subject.
	 *
	 * @param array<string, mixed> $subject         The resolved subject.
	 * @param array<string, mixed> $collection      The declared case collection.
	 * @param string               $contributingApp The owning app, the claim's namespace.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function readScoped(array $subject, array $collection, string $contributingApp): array {
		return $this->reader->readCollection(
			register: (string)($collection['register'] ?? ''),
			schema: (string)($collection['schema'] ?? ''),
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			organisation: (string)($subject['organisation'] ?? ''),
			limit: self::ROW_LIMIT,
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $contributingApp,
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null),
			filter: (array)($collection['filter'] ?? [])
		);
	}//end readScoped()
}//end class
