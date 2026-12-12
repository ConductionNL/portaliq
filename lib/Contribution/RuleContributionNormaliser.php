<?php

/**
 * Portaliq Rule Contribution Normaliser
 *
 * Normalises a trust-filtered contribution only as far as a notification rule
 * reads it: its collections (PortalManifestNormaliser::normaliseCollections)
 * and its notification rules (NotificationRuleNormaliser). The change-rule
 * index asks this through PortalContributionRegistry::ruleContributionsFor()
 * on every object write of any app.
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
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-declared-change-reaches-the-residents-inbox-req-nap-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Normalises the collections and notification rules of one contribution.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-declared-change-reaches-the-residents-inbox-req-nap-002
 */
class RuleContributionNormaliser {

	/**
	 * Wire the normaliser.
	 *
	 * @param PortalManifestNormaliser $normaliser The manifest normaliser whose collection step is shared.
	 * @param LoggerInterface          $logger     The logger.
	 */
	public function __construct(
		private readonly PortalManifestNormaliser $normaliser,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The contribution with its collections and notification rules normalised.
	 *
	 * Like the full aggregate, a normaliser failure is logged and leaves the
	 * trust-filtered collections as they are, rather than failing the write.
	 *
	 * @param array<string, mixed> $contribution The trust-filtered contribution.
	 * @param string               $appId        The contributing app.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-declared-change-reaches-the-residents-inbox-req-nap-002
	 */
	public function normalise(array $contribution, string $appId): array {
		try {
			$contribution = $this->normaliser->normaliseCollections(contribution: $contribution);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: manifest normalisation failed', ['app' => $appId, 'reason' => $e->getMessage()]);
		}

		return (new NotificationRuleNormaliser())->normaliseContribution(
			contribution: $contribution,
			appId: $appId,
			logger: $this->logger
		);
	}//end normalise()
}//end class
