<?php

/**
 * Portaliq Report Thread Facts
 *
 * What the app that took a report shows its reporter about the case beside
 * the conversation, such as where it stands ("In behandeling", board
 * ReportConversation). The app declares it on its contribution: the report
 * case type is one of its `reportCaseTypes`, and `reportThreadFacts` names a
 * public method of its provider that answers for a report id. Portaliq asks
 * only that app, only for that report, and keeps plain text only: the thread
 * shows only what the contribution declares visible (REQ-RWA-003).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Reports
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
 * @spec openspec/specs/report-without-an-account/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Reports;

use OCA\Portaliq\Contribution\ProviderMethodName;
use OCA\Portaliq\Contribution\TimelineProviderMethod;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Kernel\Contracts\ReportThreadFactsInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Asks the app that took a report what its reporter sees about the case.
 *
 * @spec openspec/specs/report-without-an-account/spec.md
 */
class ReportThreadFacts implements ReportThreadFactsInterface {

	/**
	 * The contribution key naming the provider method.
	 */
	public const KEY = 'reportThreadFacts';

	/**
	 * The most facts kept.
	 */
	public const MAX = 10;

	/**
	 * The kinds a fact may have; anything else reads as `text`.
	 */
	private const KINDS = ['text', 'status', 'date'];

	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The anonymous contributions, with the app each came from.
	 * @param PortalProviderLocatorInterface      $locator  Finds that app's provider.
	 * @param LoggerInterface                     $logger   Records a provider that failed.
	 */
	public function __construct(
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalProviderLocatorInterface $locator,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * What the app that took the report shows its reporter on the thread, or
	 * [] when no app declares it for the report's case type.
	 *
	 * @param array<string, mixed> $report The report, with its `id` and `caseType`.
	 *
	 * @return array<int, array{key: string, label: string, value: string, kind: string}>
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md
	 */
	public function forReport(array $report): array {
		$reportId = trim((string)($report['id'] ?? ''));
		$caseType = trim((string)($report['caseType'] ?? ''));
		if ($reportId === '' || $caseType === '') {
			return [];
		}

		$declared = $this->declaringApp(caseType: $caseType);
		if ($declared === null) {
			return [];
		}

		$provider = $this->locator->locate(appId: $declared['app']);
		$method   = new TimelineProviderMethod();
		if ($provider === null || $method->callableOn(provider: $provider, method: $declared['method']) === false) {
			return [];
		}

		try {
			$answer = $provider->{$declared['method']}($reportId);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: report thread facts provider failed', ['app' => $declared['app'], 'reason' => $e->getMessage()]);
			return [];
		}

		return $this->facts(answer: $answer);
	}//end forReport()

	/**
	 * The app whose contribution takes reports on this case type and names a
	 * facts method, with that method; null when none does.
	 *
	 * @param string $caseType The report's case type.
	 *
	 * @return array{app: string, method: string}|null
	 */
	private function declaringApp(string $caseType): ?array {
		$aggregate = $this->registry->aggregateAnonymous();
		foreach (($aggregate['contributions'] ?? []) as $contribution) {
			if (is_array($contribution) === false || $this->takes(contribution: $contribution, caseType: $caseType) === false) {
				continue;
			}

			$method = ($contribution[self::KEY] ?? null);
			if ((new ProviderMethodName())->accepts(name: $method) === true) {
				return ['app' => (string)($contribution['app'] ?? ''), 'method' => (string)$method];
			}
		}

		return null;
	}//end declaringApp()

	/**
	 * Whether a contribution lists the case type among its report case types.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param string               $caseType     The case type.
	 *
	 * @return bool
	 */
	private function takes(array $contribution, string $caseType): bool {
		foreach (($contribution['reportCaseTypes'] ?? []) as $entry) {
			if (is_array($entry) === true && (string)($entry['id'] ?? '') === $caseType) {
				return true;
			}
		}

		return false;
	}//end takes()

	/**
	 * The well-formed facts of an answer: plain text, a key and a value each,
	 * at most ten.
	 *
	 * @param mixed $answer What the provider answered.
	 *
	 * @return array<int, array{key: string, label: string, value: string, kind: string}>
	 */
	private function facts(mixed $answer): array {
		if (is_array($answer) === false) {
			return [];
		}

		$facts = [];
		foreach ($answer as $row) {
			$fact = $this->fact(row: $row);
			if ($fact === null) {
				continue;
			}

			$facts[] = $fact;
			if (count($facts) >= self::MAX) {
				break;
			}
		}

		return $facts;
	}//end facts()

	/**
	 * One fact, or null when it has no key or no value.
	 *
	 * @param mixed $row One row of the answer.
	 *
	 * @return array{key: string, label: string, value: string, kind: string}|null
	 */
	private function fact(mixed $row): ?array {
		if (is_array($row) === false) {
			return null;
		}

		$key   = $this->text(value: ($row['key'] ?? null), max: 64);
		$value = $this->text(value: ($row['value'] ?? null), max: 200);
		if ($key === '' || $value === '') {
			return null;
		}

		$kind = $this->text(value: ($row['kind'] ?? null), max: 16);

		if (in_array($kind, self::KINDS, true) === false) {
			$kind = 'text';
		}

		return [
			'key' => $key,
			'label' => $this->text(value: ($row['label'] ?? null), max: 80),
			'value' => $value,
			'kind' => $kind,
		];
	}//end fact()

	/**
	 * A value as trimmed plain text of at most `max` characters; '' for anything else.
	 *
	 * @param mixed $value The value.
	 * @param int   $max   The most characters kept.
	 *
	 * @return string
	 */
	private function text(mixed $value, int $max): string {
		if (is_string($value) === false) {
			return '';
		}

		return mb_substr(trim(strip_tags($value)), 0, $max);
	}//end text()
}//end class
