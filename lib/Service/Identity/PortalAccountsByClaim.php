<?php

/**
 * Portaliq Portal Accounts By Claim
 *
 * Finds the active portal accounts whose server-managed claim of one app holds
 * one value: `claims.<app>.<claim> === value`. A change rule that names its
 * recipients by a claim (claim-addressed-change-notices) asks this for the
 * residents a record is about, when the record holds the app's own reference
 * of the resident (a school's guardian reference) and not their portal
 * subject reference.
 *
 * The accounts are listed page by page and matched here, in memory, on the
 * exact app, claim and value, so a store that ignores a filter can never
 * widen the answer. A pending or withdrawn account cannot sign in and is
 * never returned. The listing is read once per request and app claim.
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
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Event\PortalClaimScopeEvent;
use OCA\Portaliq\Service\Tenancy\ActsForTheOrganisation;
use OCA\Portaliq\Service\Tenancy\ClaimScopeCheck;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The active accounts whose app claim holds a value.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
 */
class PortalAccountsByClaim {
	use ActsForTheOrganisation;

	/**
	 * The register the accounts live in.
	 *
	 * @var string
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The account schema.
	 *
	 * @var string
	 */
	private const SCHEMA = 'portalAccount';

	/**
	 * Rows per page. The listing pages until a short page comes back.
	 *
	 * @var integer
	 */
	private const PAGE = 500;

	/**
	 * A hard stop, so a misbehaving store can never loop forever.
	 *
	 * @var integer
	 */
	private const MAX_PAGES = 40;

	/**
	 * Per `app|claim|organisation`: claim value to the accounts holding it.
	 *
	 * @var array<string, array<string, array<int, array<string, mixed>>>>
	 */
	private array $byValue = [];

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves OpenRegister's object service.
	 * @param LoggerInterface    $logger    The logger.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The active accounts whose claim `$claim` of `$appId` is `$value`.
	 *
	 * The accounts are listed acting for the record's organisation, so only
	 * that organisation's accounts are read. A record without one lists as
	 * before.
	 *
	 * @param string $appId        The app whose claim it is.
	 * @param string $claim        The claim name.
	 * @param string $value        The value the record holds.
	 * @param string $organisation The record's organisation uuid, or ''.
	 *
	 * @return array<int, array<string, mixed>> The accounts; empty when none or OpenRegister is unavailable.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
	 * @spec openspec/changes/portal-acts-for-its-organisation/specs/portal-tenancy/spec.md#requirement-claim-addressed-recipients-are-found-in-the-records-organisation-req-pao-003
	 */
	public function find(string $appId, string $claim, string $value, string $organisation=''): array {
		if ($appId === '' || $claim === '' || $value === '') {
			return [];
		}

		$key = $appId.'|'.$claim.'|'.$organisation;
		if (isset($this->byValue[$key]) === false) {
			$this->byValue[$key] = $this->index(
				address: ['appId' => $appId, 'claimName' => $claim],
				objectService: $this->actingObjectServiceForUuid(organisationUuid: $organisation)
			);
		}

		return ($this->byValue[$key][$value] ?? []);
	}//end find()

	/**
	 * Every active account holding the app claim, by its value.
	 *
	 * @param array{appId: string, claimName: string} $address       The claim's app and name.
	 * @param object|null                             $objectService The object service to list with, or null.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	private function index(array $address, ?object $objectService): array {
		if ($objectService === null) {
			return [];
		}

		$index = [];
		for ($page = 0; $page < self::MAX_PAGES; $page++) {
			$rows = $this->page(objectService: $objectService, offset: ($page * self::PAGE));
			$index = $this->withAdmittedAccounts(index: $index, rows: $rows, address: $address);

			if (count($rows) < self::PAGE) {
				break;
			}
		}

		return $index;
	}//end index()

	/**
	 * The index with the active accounts of one page that hold the claim, and
	 * whose app lets it stand, added under the claim's value.
	 *
	 * @param array<string, array<int, array<string, mixed>>> $index   The index so far.
	 * @param array<int, mixed>                               $rows    One page of accounts.
	 * @param array{appId: string, claimName: string}         $address The claim's app and name.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	private function withAdmittedAccounts(array $index, array $rows, array $address): array {
		foreach ($rows as $row) {
			$account = $this->activeAccount(row: $row);
			$held = $this->admittedClaim(account: $account, address: $address);
			if ($held !== null) {
				$index[$held][] = $account;
			}
		}

		return $index;
	}//end withAdmittedAccounts()

	/**
	 * The claim value an active account holds when its app lets it stand, or null.
	 *
	 * @param array<string, mixed>|null               $account The active account, or null.
	 * @param array{appId: string, claimName: string} $address The claim's app and name.
	 *
	 * @return string|null
	 */
	private function admittedClaim(array|null $account, array $address): string|null {
		$held = ($account['claims'][$address['appId']][$address['claimName']] ?? null);
		$admitted = ($account !== null && is_string($held) === true && $held !== '');
		if ($admitted === true && $this->admitted(address: $address, account: $account) === true) {
			return $held;
		}

		return null;
	}//end admittedClaim()

	/**
	 * Whether the app that owns the claim lets it stand for the account's organisation.
	 *
	 * @param array{appId: string, claimName: string} $address The claim's app and name.
	 * @param array<string, mixed>                    $account The account holding it.
	 *
	 * @return bool
	 */
	private function admitted(array $address, array $account): bool {
		$event = new PortalClaimScopeEvent(
			claim: $address,
			holder: [
				'value' => (string)$account['claims'][$address['appId']][$address['claimName']],
				'organisation' => (string)($account['organisation'] ?? ''),
			]
		);

		return (new ClaimScopeCheck(container: $this->container, logger: $this->logger))->admits(event: $event);
	}//end admitted()

	/**
	 * One page of active accounts.
	 *
	 * @param object $objectService OpenRegister's ObjectService.
	 * @param int    $offset        The offset.
	 *
	 * @return array<int, mixed>
	 */
	private function page(object $objectService, int $offset): array {
		try {
			$objectService->setRegister(register: self::REGISTER);
			$objectService->setSchema(schema: self::SCHEMA);
			$rows = $objectService->findAll(
				config: ['filters' => ['status' => 'active'], 'limit' => self::PAGE, 'offset' => $offset],
				_rbac: false,
				_multitenancy: false
			);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: account listing by claim failed', ['reason' => $e->getMessage()]);
			return [];
		}

		if (is_array($rows) === false) {
			return [];
		}

		return array_values($rows);
	}//end page()

	/**
	 * The row as an account when it is active and has a subject reference.
	 * The status is checked again here: a store that ignores the filter must
	 * not hand a withdrawn account a message.
	 *
	 * @param mixed $row The row.
	 *
	 * @return array<string, mixed>|null
	 */
	private function activeAccount(mixed $row): ?array {
		$row = $this->rowArray(row: $row);
		if ($row === null || ($row['status'] ?? null) !== 'active') {
			return null;
		}

		$subjectRef = ($row['subjectRef'] ?? null);
		if (is_string($subjectRef) === false || $subjectRef === '' || is_array($row['claims'] ?? null) === false) {
			return null;
		}

		return $row;
	}//end activeAccount()

	/**
	 * The row as an array: a row entity is serialised, anything else that is no array gives null.
	 *
	 * @param mixed $row A mapper row.
	 *
	 * @return array<string, mixed>|null
	 */
	private function rowArray(mixed $row): ?array {
		if (is_object($row) === true && method_exists($row, 'jsonSerialize') === true) {
			$row = $row->jsonSerialize();
		}

		if (is_array($row) === true) {
			return $row;
		}

		return null;
	}//end rowArray()
}//end class
