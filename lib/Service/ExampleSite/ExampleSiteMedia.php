<?php

/**
 * Portaliq Example Site Media
 *
 * Attaches the image files an example site ships to the media items the
 * install created, from `lib/Settings/sites/<site>-media/`.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\ExampleSite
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
 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

use OCA\Portaliq\Service\FileAttachment;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalRegisterContext;

/**
 * Puts a shipped file on a media item as its attached file.
 */
class ExampleSiteMedia {
	/**
	 * Constructor.
	 *
	 * @param PortalFileWriter|null $files  Attaches a file to an object; null attaches none.
	 * @param string                $folder The folder that holds the sites' media folders.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	public function __construct(
		private readonly ?PortalFileWriter $files=null,
		private readonly string $folder='',
	) {
	}//end __construct()

	/**
	 * The path of a shipped file, or null for an unsafe name or slug or a file that is not there.
	 *
	 * @param string $slug The example site's id, which names its media folder.
	 * @param string $file The file's name in the site's media folder.
	 *
	 * @return string|null The path.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	public function pathOf(string $slug, string $file): ?string {
		$safe = (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $file) === 1 && preg_match('/^[a-z0-9-]+$/', $slug) === 1);
		$base = $this->folder;
		if ($base === '') {
			$base = (dirname(__DIR__, 2) . '/Settings/sites');
		}

		$path = $base . '/' . $slug . '-media/' . $file;
		if ($safe === false || is_file($path) === false) {
			return null;
		}

		return $path;
	}//end pathOf()

	/**
	 * Attach one file to a media item.
	 *
	 * @param string $id   The media item's id.
	 * @param string $path The file's path, from pathOf().
	 *
	 * @return bool Whether the file was attached; false without a writer, an unreadable file or a refusal.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	public function attach(string $id, string $path): bool {
		$bytes = file_get_contents($path);
		if ($this->files === null || $bytes === false) {
			return false;
		}

		$attached = $this->files->attachFile(
			attachment: new FileAttachment(
				register: PortalRegisterContext::REGISTER,
				schema: 'media',
				id: $id,
				fileName: basename($path),
				content: $bytes
			)
		);

		return $attached !== null;
	}//end attach()

	/**
	 * Attach the declared files to the media items this run created, then turn
	 * each news item's `media:<title>` photo into `media:<id>` and drop the
	 * declared `file` keys, so the proof compares what is stored.
	 *
	 * @param array<string, mixed> $site      The declaration.
	 * @param array<string, mixed> $installed `ids`, the installed items' ids by title, and `created`, the titles created this run.
	 *
	 * @return array<string, mixed> The declaration to prove.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	public function placed(array $site, array $installed): array {
		foreach (($site['media'] ?? []) as $m => $declared) {
			$title = (string)($declared['title'] ?? '');
			$path  = $this->pathOf(slug: (string)$site['id'], file: (string)($declared['file'] ?? ''));
			if ($path !== null && in_array($title, $installed['created'], true) === true && isset($installed['ids'][$title]) === true) {
				$this->attach(id: $installed['ids'][$title], path: $path);
			}

			unset($site['media'][$m]['file']);
		}

		return $this->withPhotoRefs(site: $site, ids: $installed['ids']);
	}//end placed()

	/**
	 * The news items with each `media:<title>` photo as `media:<id>` of the installed item.
	 *
	 * @param array<string, mixed>  $site The declaration.
	 * @param array<string, string> $ids  The installed items' ids, by title.
	 *
	 * @return array<string, mixed> The declaration.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	private function withPhotoRefs(array $site, array $ids): array {
		foreach (($site['news'] ?? []) as $n => $item) {
			foreach ((array)($item['photoRefs'] ?? []) as $r => $ref) {
				$title = substr((string)$ref, 6);
				if (str_starts_with((string)$ref, 'media:') === true && isset($ids[$title]) === true) {
					$site['news'][$n]['photoRefs'][$r] = 'media:' . $ids[$title];
				}
			}
		}

		return $site;
	}//end withPhotoRefs()
}//end class
