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

use OCA\Portaliq\Service\ExampleResident\ExampleResidentStore;
use OCA\Portaliq\Service\ExampleResident\ExampleSetResidents;

/**
 * The accounts a portal offers its page editors to preview a Mijn page as
 * (mijn-pages-on-grid REQ-MPG-009, design D7): the example residents of an
 * installed example set, and the portal accounts the portal's own
 * `previewAccounts` lists, each with its name and role.
 *
 * An editor is not a case handler, so no other account is ever offered: an
 * id this class does not list is not found, the same as an unknown one.
 * Callers guard it with `mayEdit()`.
 *
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-7
 */
class PreviewAccounts {

	/**
	 * The register the portal accounts live in.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The schema of a portal account.
	 */
	private const ACCOUNT_SCHEMA = 'portalAccount';

	/**
	 * The most accounts a portal may list for preview.
	 */
	public const MAX_LISTED = 24;

	/**
	 * Constructor.
	 *
	 * @param ExampleSetResidents  $residents The installed example residents per portal.
	 * @param ExampleResidentStore $store     Reads a listed portal account.
	 */
	public function __construct(
		private readonly ExampleSetResidents $residents,
		private readonly ExampleResidentStore $store,
	) {
	}//end __construct()

	/**
	 * The accounts offered for preview on this portal: the example residents
	 * first, then the listed accounts, each once.
	 *
	 * @param array<string, mixed> $portal The serving portal.
	 *
	 * @return list<array{id: string, name: string, role: string, kind: string, account: string}>
	 *         `id` is what the edit mode sends back; `account` is the portal account's id
	 *         for a listed account and the Nextcloud user id for an example resident.
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function offered(array $portal): array {
		$offered = $this->exampleResidents(portal: $portal);
		foreach ($this->listed(portal: $portal) as $entry) {
			$row = $this->store->get(register: self::REGISTER, schema: self::ACCOUNT_SCHEMA, id: $entry['account']);
			if ($row === null) {
				continue;
			}

			$offered[] = [
				'id'      => 'account:'.$entry['account'],
				'name'    => (string)($row['displayName'] ?? ''),
				'role'    => $entry['role'],
				'kind'    => 'listed',
				'account' => $entry['account'],
			];
		}

		return self::once(accounts: $offered);
	}//end offered()

	/**
	 * The example residents the portal offers for preview.
	 *
	 * @param array<string, mixed> $portal The serving portal.
	 *
	 * @return list<array<string, string>> One row per example resident.
	 */
	private function exampleResidents(array $portal): array {
		$rows = [];
		foreach ($this->residents->residentsOf(portal: (string)($portal['slug'] ?? '')) as $resident) {
			$rows[] = [
				'id'      => 'example:'.$resident['set'].'/'.$resident['key'],
				'name'    => $resident['name'],
				'role'    => '',
				'kind'    => 'example',
				'account' => $resident['uid'],
			];
		}

		return $rows;
	}//end exampleResidents()

	/**
	 * The offered account with this id, or null for any id this portal does
	 * not offer, known or not (REQ-MPG-009).
	 *
	 * @param array<string, mixed> $portal The serving portal.
	 * @param string               $id     The id the edit mode sent.
	 *
	 * @return array{id: string, name: string, role: string, kind: string, account: string}|null
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function offeredFor(array $portal, string $id): ?array {
		if ($id === '') {
			return null;
		}

		foreach ($this->offered(portal: $portal) as $account) {
			if ($account['id'] === $id) {
				return $account;
			}
		}

		return null;
	}//end offeredFor()

	/**
	 * The portal's `previewAccounts` entries with an account id, at most
	 * MAX_LISTED, the role as text.
	 *
	 * @param array<string, mixed> $portal The serving portal.
	 *
	 * @return list<array{account: string, role: string}>
	 */
	private function listed(array $portal): array {
		$listed = [];
		foreach ((array)($portal['previewAccounts'] ?? []) as $entry) {
			if (is_array($entry) === false || is_string($entry['account'] ?? null) === false || trim($entry['account']) === '') {
				continue;
			}

			$listed[] = ['account' => trim($entry['account']), 'role' => trim((string)($entry['role'] ?? ''))];
			if (count($listed) === self::MAX_LISTED) {
				break;
			}
		}

		return $listed;
	}//end listed()

	/**
	 * The accounts with each id once, the first kept.
	 *
	 * @param list<array{id: string, name: string, role: string, kind: string, account: string}> $accounts The accounts.
	 *
	 * @return list<array{id: string, name: string, role: string, kind: string, account: string}>
	 */
	private static function once(array $accounts): array {
		$seen = [];
		$kept = [];
		foreach ($accounts as $account) {
			if (isset($seen[$account['id']]) === true) {
				continue;
			}

			$seen[$account['id']] = true;
			$kept[] = $account;
		}

		return $kept;
	}//end once()
}//end class
