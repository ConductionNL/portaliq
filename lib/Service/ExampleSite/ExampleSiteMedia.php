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

use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalRegisterContext;

/**
 * Puts a shipped file on a media item as its attached file.
 */
class ExampleSiteMedia {
	/**
	 * Constructor.
	 *
	 * @param PortalFileWriter $files   Attaches a file to an object.
	 * @param string                    $folder  The folder that holds the sites' media folders.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	public function __construct(
		private readonly PortalFileWriter $files,
		private readonly string $folder='',
	) {
	}//end __construct()

	/**
	 * Attach one shipped file to a media item.
	 *
	 * @param string $slug The example site's id, which names its media folder.
	 * @param string $id   The media item's id.
	 * @param string $file The file's name in the site's media folder.
	 *
	 * @return bool Whether the file was attached; false for an unsafe name, a missing file or a refusal.
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	public function attach(string $slug, string $id, string $file): bool {
		if ($id === '' || preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $file) !== 1 || preg_match('/^[a-z0-9-]+$/', $slug) !== 1) {
			return false;
		}

		$base = ($this->folder !== '') ? $this->folder : (dirname(__DIR__, 2) . '/Settings/sites');
		$path = $base . '/' . $slug . '-media/' . $file;
		$bytes = is_file($path) ? file_get_contents($path) : false;
		if ($bytes === false) {
			return false;
		}

		$attached = $this->files->attachFile(
			register: PortalRegisterContext::REGISTER,
			schema: 'media',
			id: $id,
			fileName: $file,
			content: $bytes
		);

		return $attached !== null;
	}//end attach()
}//end class
