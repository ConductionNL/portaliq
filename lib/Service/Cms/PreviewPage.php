<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 * @copyright 2026 Conduction B.V.
 * @author   Conduction Development Team <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCA\Portaliq\Contribution\SubjectCollectionRows;
use OCA\Portaliq\Kernel\Contracts\AuditTrailServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Service\ExampleResident\ExampleResidentStore;
use OCP\IRequest;

/**
 * A Mijn page as one offered preview account sees it (mijn-pages-on-grid
 * REQ-MPG-009, design D7): the page the account's aggregate holds, its
 * published grid arranged for that account, and the rows of the page's
 * collections through the same screen passes the resident's own list uses.
 *
 * The subject is built the way the example resident's sign-in builds it,
 * but no session is minted: there is no token, no jti and nothing to act
 * with. The trust is the lowest a portal admits, so a preview never shows
 * more than the account's own lowest sign-in would. Each read is recorded in
 * the audit trail as `preview`, with the editor as actor and the account
 * previewed as detail. It writes nothing else: no read mark, no action.
 *
 * Callers guard it with `mayEdit()` and pass only an account
 * PreviewAccounts::offeredFor() returned.
 *
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-7
 */
class PreviewPage {

	/**
	 * The register the portal accounts live in.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The schema of a portal account.
	 */
	private const ACCOUNT_SCHEMA = 'portalAccount';

	/**
	 * The lowest assurance, as the example resident's own sign-in carries.
	 */
	private const TRUST = 'low';

	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The contributions per subject.
	 * @param PortalAccountLookupInterface        $accounts Finds an example resident's portal account.
	 * @param ExampleResidentStore                $store    Reads a listed portal account.
	 * @param SubjectCollectionRows               $rows     The screen's row passes.
	 * @param AuditTrailServiceInterface          $auditor  Records each preview.
	 * @param PortalPageGrids                     $grids    The serving portal's published grids.
	 */
	public function __construct(
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalAccountLookupInterface $accounts,
		private readonly ExampleResidentStore $store,
		private readonly SubjectCollectionRows $rows,
		private readonly AuditTrailServiceInterface $auditor,
		private readonly PortalPageGrids $grids,
	) {
	}//end __construct()

	/**
	 * The page as the offered account sees it, or null when the account has
	 * no active portal account or its aggregate holds no such page.
	 *
	 * @param IRequest                                                                   $request The request.
	 * @param array<string, mixed>                                                       $portal  The serving portal.
	 * @param array{id: string, name: string, role: string, kind: string, account: string} $offered The account, from PreviewAccounts::offeredFor().
	 * @param array{app: string, page: string, editor: string}                           $target  The app, the page and the editor's user id.
	 *
	 * @return array{page: array<string, mixed>, collections: array<string, array<string, mixed>>, rows: array<string, array<int, mixed>>}|null
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function read(IRequest $request, array $portal, array $offered, array $target): ?array {
		$subject = $this->subjectOf(portal: $portal, offered: $offered);
		if ($subject === null) {
			return null;
		}

		$aggregate    = $this->grids->withGrids(aggregate: $this->registry->aggregateFor($subject), portal: (string)($portal['slug'] ?? ''));
		$contribution = self::contributionOf(aggregate: $aggregate, app: $target['app']);
		$page         = self::pageOf(contribution: $contribution, page: $target['page']);
		if ($page === null) {
			return null;
		}

		$collections = [];
		$rows        = [];
		foreach (self::pageCollections(contribution: $contribution, page: $page) as $id => $collection) {
			$collections[$id] = self::readOnly(collection: $collection);
			$rows[$id]        = $this->rowsOf(read: ['request' => $request, 'subject' => $subject, 'app' => $target['app']], collection: $collection);
		}

		$this->record(subject: $subject, facts: ['portal' => $portal, 'offered' => $offered, 'target' => $target]);

		return ['page' => $page, 'collections' => $collections, 'rows' => $rows];
	}//end read()

	/**
	 * The rows one collection of the previewed page reads for the subject.
	 *
	 * @param array{request: IRequest, subject: array<string, mixed>, app: string} $read       The request, the previewed subject and the contributing app.
	 * @param array<string, mixed>                                               $collection The collection.
	 *
	 * @return array<int, mixed>
	 */
	private function rowsOf(array $read, array $collection): array {
		return $this->rows->rows(
			request: $read['request'],
			subject: $read['subject'],
			match: ['collection' => $collection, 'app' => $read['app']],
			target: ['register' => (string)($collection['register'] ?? ''), 'schema' => (string)($collection['schema'] ?? '')]
		);
	}//end rowsOf()

	/**
	 * Audit that the editor previewed the account's page.
	 *
	 * @param array<string, mixed> $subject The previewed subject.
	 * @param array<string, mixed> $facts   The portal, the offered preview account and the target (app, page, editor).
	 *
	 * @return void
	 */
	private function record(array $subject, array $facts): void {
		['portal' => $portal, 'offered' => $offered, 'target' => $target] = $facts;
		$this->auditor->record(
			verb: 'preview',
			subjectRef: $target['editor'],
			organisation: (string)$subject['organisation'],
			register: $target['app'],
			schema: $target['page'],
			id: $offered['id'],
			detail: ['account' => $offered['id'], 'portal' => (string)($portal['slug'] ?? '')]
		);
	}//end record()

	/**
	 * The subject a session of this account would carry, without a session:
	 * null when the account is gone or not active.
	 *
	 * @param array<string, mixed>                                                       $portal  The serving portal.
	 * @param array{id: string, name: string, role: string, kind: string, account: string} $offered The offered account.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function subjectOf(array $portal, array $offered): ?array {
		$account = $this->accountOf(offered: $offered);
		if ($account === null || ($account['status'] ?? 'active') !== 'active') {
			return null;
		}

		$subjectRef = (string)($account['subjectRef'] ?? '');
		if ($subjectRef === '' && $offered['kind'] === 'example') {
			$subjectRef = $offered['account'];
		}

		if ($subjectRef === '') {
			return null;
		}

		$audience = (string)($account['audience'] ?? 'client');

		return [
			'subjectRef'   => $subjectRef,
			'audience'     => $audience,
			'organisation' => (string)($account['organisation'] ?? ''),
			'trust'        => self::TRUST,
			'roles'        => [$audience.':read'],
			'jti'          => '',
			'authTime'     => 0,
			'portal'       => (string)($portal['slug'] ?? ''),
			'preview'      => true,
		];
	}//end subjectOf()

	/**
	 * The portal account behind an offered account.
	 *
	 * @param array{id: string, name: string, role: string, kind: string, account: string} $offered The offered account.
	 *
	 * @return array<string, mixed>|null
	 */
	private function accountOf(array $offered): ?array {
		if ($offered['kind'] === 'example') {
			return $this->accounts->bySubjectRef(subjectRef: $offered['account']);
		}

		return $this->store->get(register: self::REGISTER, schema: self::ACCOUNT_SCHEMA, id: $offered['account']);
	}//end accountOf()

	/**
	 * The app's contribution in the aggregate, or [] when it has none.
	 *
	 * @param array<string, mixed> $aggregate The subject's aggregate.
	 * @param string               $app       The app id.
	 *
	 * @return array<string, mixed>
	 */
	private static function contributionOf(array $aggregate, string $app): array {
		foreach ((array)($aggregate['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === true && (string)($contribution['app'] ?? '') === $app) {
				return $contribution;
			}
		}

		return [];
	}//end contributionOf()

	/**
	 * The page with this id in the contribution, or null.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param string               $page         The page id.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function pageOf(array $contribution, string $page): ?array {
		if ($page === '') {
			return null;
		}

		foreach ((array)($contribution['pages'] ?? []) as $entry) {
			if (is_array($entry) === true && (string)($entry['id'] ?? '') === $page) {
				return $entry;
			}
		}

		return null;
	}//end pageOf()

	/**
	 * The contribution's collections a block of the page names, by id. A
	 * collection the account's aggregate dropped (trust, audience) is not
	 * there, so it is not read.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param array<string, mixed> $page         The page.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function pageCollections(array $contribution, array $page): array {
		$named = [];
		foreach ((array)($page['blocks'] ?? []) as $block) {
			if (is_array($block) === true && is_string($block['collection'] ?? null) === true) {
				$named[$block['collection']] = true;
			}
		}

		$found = [];
		foreach ((array)($contribution['collections'] ?? []) as $collection) {
			if (is_array($collection) === false || is_string($collection['id'] ?? null) === false) {
				continue;
			}

			if (isset($named[$collection['id']]) === true) {
				$found[$collection['id']] = $collection;
			}
		}

		return $found;
	}//end pageCollections()

	/**
	 * The collection without what a resident could act with.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 */
	private static function readOnly(array $collection): array {
		unset($collection['rowActions'], $collection['actions'], $collection['itemList']);

		return $collection;
	}//end readOnly()
}//end class
