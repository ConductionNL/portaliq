<?php

/**
 * Portaliq Account Export Store
 *
 * Keeps a resident's export zip in the app's data folder under a random
 * token, for one download by that resident within seven days, and remembers
 * when each resident last asked.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Export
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
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Export;

use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFolder;
use Throwable;

/**
 * The zips and the last-asked marks, by a hash of the subject; never the
 * subject reference itself.
 *
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */
class AccountExportStore {

	/**
	 * The app data folder.
	 *
	 * @var string
	 */
	public const FOLDER = 'account-exports';

	/**
	 * How long a link works, in seconds.
	 *
	 * @var int
	 */
	public const TTL = (7 * 86400);

	/**
	 * How long a resident waits between two requests, in seconds.
	 *
	 * @var int
	 */
	public const PAUSE = 3600;

	/**
	 * Constructor.
	 *
	 * @param IAppData $appData This app's data folder.
	 */
	public function __construct(
		private readonly IAppData $appData,
	) {
	}//end __construct()

	/**
	 * Keep a zip for the subject; answers its token.
	 *
	 * @param string $subjectRef The subject.
	 * @param string $zip        The zip's bytes.
	 * @param int    $now        The moment, epoch seconds.
	 *
	 * @return string The token.
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	public function put(string $subjectRef, string $zip, int $now): string {
		$folder = $this->folder();
		$this->purge(folder: $folder, now: $now);
		$token = bin2hex(random_bytes(24));
		$folder->newFile($token . '.zip', $zip);
		$folder->newFile($token . '.json', (string)json_encode(['subject' => $this->hashOf(subjectRef: $subjectRef), 'expires' => ($now + self::TTL)]));

		return $token;
	}//end put()

	/**
	 * Mark that the subject asked now.
	 *
	 * @param string $subjectRef The subject.
	 * @param int    $now        The moment, epoch seconds.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-resident-downloads-everything-the-portal-shows-them-as-one-zip-by-a-link-in-their-e-mail
	 */
	public function markAsked(string $subjectRef, int $now): void {
		$name = 'asked-' . $this->hashOf(subjectRef: $subjectRef);
		$folder = $this->folder();
		try {
			$folder->getFile($name)->putContent((string)$now);
		} catch (NotFoundException $e) {
			$folder->newFile($name, (string)$now);
		}
	}//end markAsked()

	/**
	 * Whether the subject asked less than an hour before now.
	 *
	 * @param string $subjectRef The subject.
	 * @param int    $now        The moment, epoch seconds.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	public function askedRecently(string $subjectRef, int $now): bool {
		try {
			$at = (int)$this->folder()->getFile('asked-' . $this->hashOf(subjectRef: $subjectRef))->getContent();
		} catch (Throwable $e) {
			return false;
		}

		return ($now - $at) < self::PAUSE;
	}//end askedRecently()

	/**
	 * The zip once, when the token is the subject's and still works; it is
	 * removed on the way out. Anything else is null.
	 *
	 * @param string $subjectRef The subject.
	 * @param string $token      The token from the link.
	 * @param int    $now        The moment, epoch seconds.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
	 */
	public function take(string $subjectRef, string $token, int $now): ?string {
		if (preg_match('/^[a-f0-9]{48}$/', $token) !== 1) {
			return null;
		}

		try {
			$folder = $this->folder();
			$meta   = json_decode($folder->getFile($token . '.json')->getContent(), true);
			if (is_array($meta) === false
				|| hash_equals((string)($meta['subject'] ?? ''), $this->hashOf(subjectRef: $subjectRef)) === false
			) {
				return null;
			}

			$zip = $folder->getFile($token . '.zip');
			$bytes = null;
			if ((int)($meta['expires'] ?? 0) > $now) {
				$bytes = $zip->getContent();
			}

			$zip->delete();
			$folder->getFile($token . '.json')->delete();

			return $bytes;
		} catch (Throwable $e) {
			return null;
		}
	}//end take()

	/**
	 * Remove the zips whose links stopped working.
	 *
	 * @param ISimpleFolder $folder The folder.
	 * @param int           $now    The moment, epoch seconds.
	 *
	 * @return void
	 */
	private function purge(ISimpleFolder $folder, int $now): void {
		foreach ($folder->getDirectoryListing() as $file) {
			$name = $file->getName();
			if (str_ends_with($name, '.json') === false || str_starts_with($name, 'asked-') === true) {
				continue;
			}

			$meta = json_decode($file->getContent(), true);
			if (is_array($meta) === true && (int)($meta['expires'] ?? 0) > $now) {
				continue;
			}

			$this->remove(folder: $folder, name: substr($name, 0, -5) . '.zip');
			$file->delete();
		}
	}//end purge()

	/**
	 * Remove one file when it is there.
	 *
	 * @param ISimpleFolder $folder The folder.
	 * @param string        $name   The file name.
	 *
	 * @return void
	 */
	private function remove(ISimpleFolder $folder, string $name): void {
		try {
			$folder->getFile($name)->delete();
		} catch (NotFoundException $e) {
			// Already gone.
		}
	}//end remove()

	/**
	 * The folder, made when absent.
	 *
	 * @return ISimpleFolder
	 */
	private function folder(): ISimpleFolder {
		try {
			return $this->appData->getFolder(self::FOLDER);
		} catch (NotFoundException $e) {
			return $this->appData->newFolder(self::FOLDER);
		}
	}//end folder()

	/**
	 * The stored name of a subject.
	 *
	 * @param string $subjectRef The subject.
	 *
	 * @return string
	 */
	private function hashOf(string $subjectRef): string {
		return hash('sha256', 'portaliq-export|' . $subjectRef);
	}//end hashOf()
}//end class
