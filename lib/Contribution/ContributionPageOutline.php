<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
 * @copyright 2026 Conduction B.V.
 * @author   Conduction Development Team <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use OCP\App\IAppManager;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The outline of one contributed page for an editor: its blocks and the
 * names of the collections they read, never a row.
 *
 * An editor of a Mijn page has no resident session, so the resident's
 * aggregate cannot tell the edit mode which blocks the page holds. The
 * outline asks the app's provider for its contribution per audience it
 * serves, with no subject but the audience (as the anonymous aggregate
 * does), normalises it, and keeps the page's structure. It applies no trust
 * filter: an editor arranges every block the page may hold, and the server
 * drops what a resident may not see when it serves the grid
 * (mijn-pages-on-grid REQ-MPG-004).
 *
 * Callers guard it: CmsEditorController asks only after `mayEdit()`.
 *
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-6
 */
class ContributionPageOutline {

	/**
	 * Constructor.
	 *
	 * @param IAppManager              $appManager The installed apps.
	 * @param PortalProviderLocator    $locator    Finds and calls an app's provider.
	 * @param LoggerInterface          $logger     The logger.
	 * @param PortalManifestNormaliser $normaliser The contribution normaliser.
	 */
	public function __construct(
		private readonly IAppManager $appManager,
		private readonly PortalProviderLocator $locator,
		private readonly LoggerInterface $logger,
		private readonly PortalManifestNormaliser $normaliser=new PortalManifestNormaliser(),
	) {
	}//end __construct()

	/**
	 * The page's outline, or null when the app is not installed, contributes
	 * nothing or holds no such page.
	 *
	 * @param string $app  The contributing app.
	 * @param string $page The page id.
	 *
	 * @return array{page: array<string, mixed>, collections: array<int, array{id: string, label: string}>}|null
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-6
	 */
	public function outline(string $app, string $page): ?array {
		$provider = $this->contributingProvider(app: $app, page: $page);
		if ($provider === null) {
			return null;
		}

		foreach ((new ProviderAudiences())->served(provider: $provider) as $audience) {
			$contribution = $this->contribution(provider: $provider, app: $app, audience: (string)$audience);
			$found        = self::pageIn(contribution: $contribution, page: $page);
			if ($found !== null) {
				return ['page' => $found, 'collections' => self::collectionNames(contribution: $contribution)];
			}
		}

		return null;
	}//end outline()

	/**
	 * The provider of an installed app that can contribute pages, or null.
	 *
	 * @param string $app  The contributing app.
	 * @param string $page The page id.
	 *
	 * @return object|null
	 */
	private function contributingProvider(string $app, string $page): ?object {
		if ($app === '' || $page === '' || in_array($app, $this->appManager->getInstalledApps(), true) === false) {
			return null;
		}

		$provider = $this->locator->locate(appId: $app);
		if ($provider === null || method_exists($provider, 'getContribution') === false) {
			return null;
		}

		return $provider;
	}//end contributingProvider()

	/**
	 * The app's normalised contribution for one audience, or [] when it fails.
	 *
	 * @param object $provider The app's provider.
	 * @param string $app      The app id, for the log.
	 * @param string $audience The audience.
	 *
	 * @return array<string, mixed>
	 */
	private function contribution(object $provider, string $app, string $audience): array {
		try {
			$contribution = $this->locator->contributionOf(provider: $provider, subject: ['audience' => $audience]);
			if (is_array($contribution) === false) {
				return [];
			}

			return $this->normaliser->normalise(contribution: $contribution);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: contribution outline failed', ['app' => $app, 'audience' => $audience, 'reason' => $e->getMessage()]);
			return [];
		}
	}//end contribution()

	/**
	 * The page with this id in a contribution, or null.
	 *
	 * @param array<string, mixed> $contribution The normalised contribution.
	 * @param string               $page         The page id.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function pageIn(array $contribution, string $page): ?array {
		foreach ((array)($contribution['pages'] ?? []) as $entry) {
			if (is_array($entry) === true && (string)($entry['id'] ?? '') === $page) {
				return $entry;
			}
		}

		return null;
	}//end pageIn()

	/**
	 * Each collection's id and label: what a block's strip names, nothing it reads.
	 *
	 * @param array<string, mixed> $contribution The normalised contribution.
	 *
	 * @return array<int, array{id: string, label: string}>
	 */
	private static function collectionNames(array $contribution): array {
		$names = [];
		foreach ((array)($contribution['collections'] ?? []) as $collection) {
			if (is_array($collection) === false || is_string($collection['id'] ?? null) === false) {
				continue;
			}

			$names[] = ['id' => $collection['id'], 'label' => (string)($collection['label'] ?? $collection['id'])];
		}

		return $names;
	}//end collectionNames()
}//end class
