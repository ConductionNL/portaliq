<?php

/**
 * Portaliq Row Action Kit
 *
 * The five stateless helpers a row-scoped forward reads its action, row,
 * files and required fields with, handed to the controller as one object.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\AttachedActionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\RequiredFieldsGuardInterface;
use OCA\Portaliq\Kernel\Contracts\RowActionFilesInterface;
use OCA\Portaliq\Kernel\Contracts\RowActionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\RowIdentifierInterface;
use OCA\Portaliq\Service\Actions\ActionClientRole;

/**
 * The helpers of one row-scoped forward.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
 */
final class RowActionKit {

	/**
	 * Constructor.
	 *
	 * @param AttachedActionResolverInterface $attachedActions   Finds an attached action.
	 * @param RequiredFieldsGuardInterface    $requiredFieldsGuard Refuses a body missing required fields.
	 * @param RowActionFilesInterface         $rowActionFiles    Collects the uploaded files.
	 * @param RowActionResolverInterface      $rowActionResolver Matches an action to a row.
	 * @param RowIdentifierInterface          $rowIdentifier     Proves a row's id.
	 * @param ActionClientRole|null           $clientRole        Checks an action's `clientRole`; without it such an action is refused.
	 */
	public function __construct(
		public readonly AttachedActionResolverInterface $attachedActions,
		public readonly RequiredFieldsGuardInterface $requiredFieldsGuard,
		public readonly RowActionFilesInterface $rowActionFiles,
		public readonly RowActionResolverInterface $rowActionResolver,
		public readonly RowIdentifierInterface $rowIdentifier,
		public readonly ?ActionClientRole $clientRole = null,
	) {
	}//end __construct()
}//end class
