<?php

/**
 * Portaliq Submitted Case Link
 *
 * Names the record a signed-in resident's submission became, as the
 * `#open=<app>/<collection>/<id>` target the site already opens, so the
 * confirmation page can say "Naar uw zaak".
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
 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;

/**
 * The case a submission became, in the subject's own collections.
 *
 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
 */
final class SubmittedCaseLink {
	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The contribution registry.
	 */
	public function __construct(
		private readonly PortalContributionRegistryInterface $registry,
	) {
	}//end __construct()

	/**
	 * The case links over a registry, or null without one.
	 *
	 * @param PortalContributionRegistryInterface|null $registry The contribution registry.
	 *
	 * @return self|null
	 *
	 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
	 */
	public static function over(?PortalContributionRegistryInterface $registry): ?self {
		if ($registry === null) {
			return null;
		}

		return new self(registry: $registry);
	}//end over()

	/**
	 * The record the submission became, or null.
	 *
	 * Only for a signed-in subject whose own manifest carries a collection on
	 * the destination's register and schema: the record is then read through
	 * that subject's scoped read, so the link opens nothing it may not see.
	 *
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 * @param array<string, mixed>      $binding The form binding.
	 * @param array<string, mixed>      $answer  The destination's answer.
	 *
	 * @return array{app: string, collection: string, id: string}|null
	 *
	 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
	 */
	public function forSubmission(?array $subject, array $binding, array $answer): ?array {
		$id          = (string)($answer['id'] ?? '');
		$destination = (array)($binding['destination'] ?? []);
		$register    = (string)($destination['register'] ?? '');
		$schema      = (string)($destination['schema'] ?? '');
		if ($subject === null || $id === '' || $register === '' || $schema === '') {
			return null;
		}

		$found = (new SubjectCollectionFinder(registry: $this->registry))->find(
			subject: $subject,
			requested: ['register' => $register, 'schema' => $schema, 'collection' => '']
		);
		$collection = (string)($found['collection']['id'] ?? '');
		if ($found === null || $found['app'] === '' || $collection === '') {
			return null;
		}

		return ['app' => $found['app'], 'collection' => $collection, 'id' => $id];
	}//end forSubmission()
}//end class
