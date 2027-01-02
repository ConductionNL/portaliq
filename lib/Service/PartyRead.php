<?php

/**
 * Portaliq Party Read
 *
 * One read of a case collection for a mandated party.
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
 * @spec openspec/specs/portal-mandates/spec.md#requirement-a-mandated-case-list-reads-the-party-in-its-typed-and-its-bare-form-req-mtp-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The collection, owning app, party, organisation and audience of one mandated read.
 *
 * @spec openspec/specs/portal-mandates/spec.md#requirement-a-mandated-case-list-reads-the-party-in-its-typed-and-its-bare-form-req-mtp-001
 */
final class PartyRead {
	/**
	 * The declared case collection.
	 *
	 * @var array<string, mixed>
	 */
	public array $collection = [];

	/**
	 * The owning app.
	 *
	 * @var string
	 */
	public string $contributingApp = '';

	/**
	 * The field holding the party.
	 *
	 * @var string
	 */
	public string $mandateField = '';

	/**
	 * The party the mandate is held for.
	 *
	 * @var string
	 */
	public string $party = '';

	/**
	 * The tenant of the mandate.
	 *
	 * @var string
	 */
	public string $organisation = '';

	/**
	 * The subject's audience.
	 *
	 * @var string
	 */
	public string $audience = '';
}//end class
