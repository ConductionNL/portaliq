<?php

/**
 * Portaliq Case Write Context
 *
 * Resolves the context of a citizen case write: the write action the portal
 * declares for the case's schema, the trust the session needs, the case read
 * as its owner, and the writable set. Split out of the case controller (phpmd
 * class complexity).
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

use OCA\Portaliq\Contribution\CitizenWriteActionFinder;
use OCA\Portaliq\Kernel\Contracts\CitizenWritableSetResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalBranchScopeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IL10N;

/**
 * Resolves the context a citizen case write runs in.
 *
 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
 */
class CaseWriteContext {

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReaderInterface         $reader      Reads the caller's own case.
	 * @param CitizenWritableSetResolverInterface $writableSet What of the case may be changed.
	 * @param PortalBranchScopeInterface          $branches    The branch a session is limited to.
	 * @param CitizenWriteActionFinder            $actions     Finds the write action declared for a schema.
	 * @param IL10N                               $l10n        The sentences a refusal is given with.
	 * @param CaseRefusals                        $refusals    Builds the refusal responses.
	 */
	public function __construct(
		private readonly PortalObjectReaderInterface $reader,
		private readonly CitizenWritableSetResolverInterface $writableSet,
		private readonly PortalBranchScopeInterface $branches,
		private readonly CitizenWriteActionFinder $actions,
		private readonly IL10N $l10n,
		private readonly CaseRefusals $refusals,
	) {
	}//end __construct()

	/**
	 * The write context of an owned case, or the refusal.
	 *
	 * @param array<string, mixed>  $subject The resolved session.
	 * @param array<string, string> $target  The register, schema and id of the case.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	public function resolve(array $subject, array $target): array|JSONResponse {
		$writable = $this->writableMatch(subject: $subject, register: $target['register'], schema: $target['schema']);
		if ($writable instanceof JSONResponse) {
			return $writable;
		}

		$action = $writable['action'];

		$case = $this->readOwnCase(subject: $subject, writable: $writable, target: $target);
		// Change signin-eherkenning-branch D2: a branch session changes only its
		// branch's cases, and answers the same as for a case not its own.
		if ($case === null || $this->branches->admits(subject: $subject, collection: $action, row: $case) === false) {
			return $this->refusals->refuse(
				message: $this->l10n->t('This case is not yours.'),
				slug: 'case-not-yours',
				status: Http::STATUS_FORBIDDEN
			);
		}

		return $this->writeContext(subject: $subject, match: $writable, case: $case);
	}//end resolve()

	/**
	 * The case, read as its owner, or null.
	 *
	 * @param array<string, mixed>  $subject  The resolved session.
	 * @param array<string, mixed>  $writable The matched write action.
	 * @param array<string, string> $target   The register, schema and id of the case.
	 *
	 * @return array<string, mixed>|null
	 */
	private function readOwnCase(array $subject, array $writable, array $target): array|null {
		$action = $writable['action'];
		return $this->reader->readObject(
			register: $target['register'],
			schema: $target['schema'],
			scopeField: (string)($action['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $target['id'],
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($action['scopeClaim'] ?? ''),
			contributingApp: $writable['app'],
			audience: (string)($subject['audience'] ?? '')
		);
	}//end readOwnCase()

	/**
	 * The write context: the matched action with the case and its writable set.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 * @param array<string, mixed> $match   The matched write action.
	 * @param array<string, mixed> $case    The case.
	 *
	 * @return array<string, mixed>
	 */
	private function writeContext(array $subject, array $match, array $case): array {
		$action = $match['action'];

		return [
			'subject' => $subject,
			'action' => $action,
			'app' => $match['app'],
			'filesDownload' => $match['filesDownload'],
			'documents' => ($match['documents'] ?? null),
			'fields' => ($match['fields'] ?? null),
			'closedField' => (string)($match['closedField'] ?? ''),
			'outcome' => ($match['outcome'] ?? null),
			'case' => $case,
			'set' => $this->writableSet->resolve(
				action: $action,
				case: $case,
				audience: (string)($subject['audience'] ?? ''),
				closedField: (string)($match['closedField'] ?? '')
			),
		];
	}//end writeContext()

	/**
	 * The write action the portal declares for the schema, when the session's
	 * trust reaches the one it asks for; else the 403.
	 *
	 * @param array<string, mixed> $subject  The resolved session.
	 * @param string               $register The register.
	 * @param string               $schema   The schema.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function writableMatch(array $subject, string $register, string $schema): array|JSONResponse {
		$match = $this->actions->forSubject(subject: $subject, register: $register, schema: $schema);
		$trustOk = $match !== null && (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($match['action']['minTrust'] ?? null)) === true;
		if ($trustOk === false) {
			return $this->refusals->refuse(
				message: $this->l10n->t('This case cannot be changed from the portal.'),
				slug: 'portal-writes-not-declared',
				status: Http::STATUS_FORBIDDEN
			);
		}

		return $match;
	}//end writableMatch()
}//end class
