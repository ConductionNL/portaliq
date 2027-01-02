<?php

/**
 * Reads a publication that only signed-in readers may open, for a resident
 * who is signed in on this portal.
 *
 * OpenCatalogi answers a `signedIn` publication with 404 to an anonymous
 * request. It serves it to a request that carries a consumer key allowed to
 * act for signed-in readers and the reader's level in `X-Reader-Assurance`,
 * when that level is at least the publication's minimum (opencatalogi
 * `publications-for-signed-in-readers` REQ-PSR-003). The key is the portal's,
 * kept server side as a sensitive app setting; the level comes from the
 * resident's session. A session at level `low` never asks: opencatalogi only
 * serves `substantial` and `high`.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Publication
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Publication;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Service\InstanceLoopback;
use OCP\IAppConfig;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The trusted read of one publication for a signed-in resident.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
 */
class SignedInPublicationRead {

	/**
	 * App setting holding opencatalogi's consumer key for this portal (sensitive).
	 *
	 * @var string
	 */
	public const KEY_SETTING = 'opencatalogi_reader_key';

	/**
	 * App setting holding the slug of the opencatalogi catalogue the key covers.
	 *
	 * @var string
	 */
	public const CATALOG_SETTING = 'opencatalogi_reader_catalog';

	/**
	 * The header opencatalogi reads the reader's level from.
	 *
	 * @var string
	 */
	public const ASSURANCE_HEADER = 'X-Reader-Assurance';

	/**
	 * The levels opencatalogi serves a sign-in publication at.
	 *
	 * @var list<string>
	 */
	public const LEVELS = ['substantial', 'high'];

	/**
	 * Constructor.
	 *
	 * @param InstanceLoopback $loopback  Calls opencatalogi on this instance.
	 * @param IAppConfig       $appConfig Holds the key and the catalogue.
	 * @param LoggerInterface  $logger    Logs a failed read.
	 */
	public function __construct(
		private readonly InstanceLoopback $loopback,
		private readonly IAppConfig $appConfig,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Read one publication for a signed-in resident.
	 *
	 * @param string               $id      The publication id.
	 * @param array<string, mixed> $subject The resident's session subject (`trust` is read).
	 *
	 * @return array{status: int, body: array<string, mixed>|null} 200 with the publication, or 404.
	 *
	 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
	 */
	public function read(string $id, array $subject): array {
		$notFound = ['status' => PublicPublicationRead::NOT_FOUND, 'body' => null];

		$id    = trim($id);
		$level = (new SessionTrust())->normaliseTrust(trust: ($subject['trust'] ?? ''));
		if (preg_match('/^[A-Za-z0-9._-]{1,128}$/', $id) !== 1 || in_array($level, self::LEVELS, true) === false) {
			return $notFound;
		}

		$key     = trim($this->appConfig->getValueString(app: AppIdentity::APP_ID, key: self::KEY_SETTING, default: ''));
		$catalog = trim($this->appConfig->getValueString(app: AppIdentity::APP_ID, key: self::CATALOG_SETTING, default: ''));
		if ($key === '' || preg_match('/^[A-Za-z0-9-]{1,128}$/', $catalog) !== 1) {
			return $notFound;
		}

		$body = $this->fetch(id: $id, catalog: $catalog, key: $key, level: $level);
		if ($body === null || self::idOf(row: $body) !== $id) {
			return $notFound;
		}

		return ['status' => PublicPublicationRead::FOUND, 'body' => $body];
	}//end read()

	/**
	 * Ask opencatalogi for the publication with the portal's key and the reader's level.
	 *
	 * @param string $id      The publication id.
	 * @param string $catalog The catalogue slug.
	 * @param string $key     The consumer key.
	 * @param string $level   The reader's level.
	 *
	 * @return array<string, mixed>|null The publication on a 200, null otherwise.
	 */
	private function fetch(string $id, string $catalog, string $key, string $level): ?array {
		try {
			$response = $this->loopback->request(
				method: 'GET',
				path: '/index.php/apps/opencatalogi/api/' . rawurlencode($catalog) . '/' . rawurlencode($id),
				options: $this->requestOptions(key: $key, level: $level)
			);
			return $this->foundBody(response: $response);
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq: the signed-in publication read failed', ['exception' => $failure->getMessage()]);
			return null;
		}
	}//end fetch()

	/**
	 * The loopback request options: JSON, the bearer key and the assurance level, no HTTP exceptions.
	 *
	 * @param string $key   The bearer key.
	 * @param string $level The assurance level of the signed-in person.
	 *
	 * @return array<string, mixed> The options.
	 */
	private function requestOptions(string $key, string $level): array {
		return [
			'headers'     => [
				'Accept'               => 'application/json',
				'Authorization'        => 'Bearer ' . $key,
				self::ASSURANCE_HEADER => $level,
			],
			'http_errors' => false,
			'timeout'     => 10,
		];
	}//end requestOptions()

	/**
	 * The decoded body of a 200 answer; null for any other status or a body that is not an object.
	 *
	 * @param object $response The loopback response.
	 *
	 * @return array<string, mixed>|null The publication.
	 */
	private function foundBody(object $response): ?array {
		if ((int)$response->getStatusCode() !== PublicPublicationRead::FOUND) {
			return null;
		}

		$body = json_decode((string)$response->getBody(), true);
		if (is_array($body) === false) {
			return null;
		}

		return $body;
	}//end foundBody()

	/**
	 * The id of a publication row.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string The id, or an empty string.
	 */
	private static function idOf(array $row): string {
		$self = ($row['@self'] ?? []);
		if (is_array($self) === false) {
			$self = [];
		}

		return (string)($row['id'] ?? $row['uuid'] ?? $self['id'] ?? '');
	}//end idOf()
}//end class
