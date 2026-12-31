<?php

/**
 * Portaliq Example Site Installer
 *
 * Puts a shipped example site on an instance. It writes only what is
 * missing, records what it wrote, and after writing reads the instance back
 * to prove what arrived.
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
 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-install-an-example-site-with-one-command
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

use OCA\Portaliq\Kernel\Contracts\ExampleSiteInstallerInterface;
use OCA\Portaliq\Service\PortalNameSetting;
use OCA\Portaliq\Service\PortalThemeResolver;

/**
 * Installs an example site.
 *
 * WHY THE PROOF IS A SECOND READ. OpenRegister answers a write with the
 * object as it was sent, also for a key the schema does not know and
 * therefore does not keep. A count of answers would call a site complete
 * whose header search never reached the portal record. So the install reads
 * every type back and compares it with the declaration, key by key.
 *
 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-the-install-must-prove-what-arrived
 */
class ExampleSiteInstaller implements ExampleSiteInstallerInterface {
	/**
	 * The schema behind each list of a declaration, in install order: forms
	 * and shared blocks before the pages that place them.
	 */
	private const SCHEMAS = [
		'forms'        => 'form',
		'sharedBlocks' => 'sharedBlock',
		'menus'        => 'menu',
		'pages'        => 'page',
		'media'        => 'media',
		'news'         => 'newsItem',
		'glossary'     => 'glossaryTerm',
	];

	/**
	 * Writes a reloaded declaration over unchanged objects and keeps the fingerprints.
	 *
	 * @var ExampleSiteReloader
	 */
	private readonly ExampleSiteReloader $reloader;

	/**
	 * What a reload does with the portal object itself.
	 *
	 * @var ExampleSitePortalReloader
	 */
	private readonly ExampleSitePortalReloader $portalReloader;

	/**
	 * Constructor.
	 *
	 * @param ExampleSiteStore    $store  Writes rows.
	 * @param ExampleSiteRows     $rows   Finds the portal's rows.
	 * @param ExampleSiteRecord   $record Keeps what was created.
	 * @param ExampleSiteProof    $proof  Compares declared with stored.
	 * @param PortalThemeResolver $themes Says whether the theme app offers the site's set.
	 * @param PortalNameSetting   $name   Names the portal for other apps.
	 * @param ExampleSitePortalBinding|null $binding Binds the portal to this instance; null installs it as declared.
	 * @param ExampleSiteMedia|null         $media   Attaches the shipped image files; null attaches none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function __construct(
		private readonly ExampleSiteStore $store,
		private readonly ExampleSiteRows $rows,
		private readonly ExampleSiteRecord $record,
		private readonly ExampleSiteProof $proof,
		private readonly PortalThemeResolver $themes,
		private readonly PortalNameSetting $name,
		private readonly ?ExampleSitePortalBinding $binding=null,
		private readonly ?ExampleSiteMedia $media=null,
	) {
		$fingerprint          = new ExampleSiteFingerprint();
		$this->reloader       = new ExampleSiteReloader(store: $store, fingerprint: $fingerprint);
		$this->portalReloader = new ExampleSitePortalReloader(store: $store, fingerprint: $fingerprint);
	}//end __construct()

	/**
	 * Write what the declaration holds and the instance lacks, then prove it.
	 *
	 * With a reload mode, objects that still hold what the install last wrote
	 * take their new declaration and the report names what was `replaced`,
	 * kept as `edited` by staff and kept as `unrecorded` (see ExampleSiteReloader).
	 *
	 * @param array<string, mixed>       $site A declaration from ExampleSiteCatalogue.
	 * @param ExampleSiteReloadMode|null $mode Reload over the installed site; null only adds what is missing.
	 *
	 * @return array<string, mixed> `site`, `portal`, `available`, `themeOffered`,
	 *                              `types` (per schema: declared, created, kept,
	 *                              arrived), `missing`, `lost`, `ok` and
	 *                              `refusal` (OpenRegister's first reason, '' when none).
	 *
	 * @spec openspec/changes/example-site-zuiddrecht/specs/example-site/spec.md#requirement-an-administrator-must-be-able-to-install-an-example-site-with-one-command
	 */
	public function install(array $site, ?ExampleSiteReloadMode $mode=null): array {
		$report = $this->opening(site: $site);
		if ($report['available'] === false) {
			return $report;
		}

		// The organisation and the logo address only this instance can name
		// (example-site-binds-its-organisation-and-logo), before anything is
		// written, so shared blocks and the proof see the bound portal too.
		if ($this->binding !== null) {
			$site = $this->binding->bound(site: $site);
		}

		$run = $this->reloader->begin(run: new ExampleSiteInstallRun(site: $site, record: $this->record->read(site: $report['site'])), mode: $mode);

		$report['types']['portal'] = $this->installPortal(run: $run);
		$this->name->fillFrom(portal: $run->site['portal']);

		foreach (self::SCHEMAS as $list => $schema) {
			$report['types'][$schema] = $this->installList(list: $list, run: $run);
			// The forms exist now, so a page's form block can carry the id of the form it names.
			$this->withInstalledForms(schema: $schema, run: $run);
			// The media items exist now: their files go on, and the news names them.
			$this->withInstalledMedia(schema: $schema, run: $run);
		}

		$this->record->write(site: $report['site'], record: $run->record);

		return $this->proven(report: $this->reloader->reported(report: $report, run: $run), run: $run);
	}//end install()

	/**
	 * The report before anything is written.
	 *
	 * @param array<string, mixed> $site The declaration.
	 *
	 * @return array<string, mixed> The report.
	 */
	private function opening(array $site): array {
		$theme = (string)($site['portal']['theme'] ?? '');

		return [
			'site'         => (string)$site['id'],
			'portal'       => (string)$site['portal']['slug'],
			'available'    => $this->store->available(),
			'themeOffered' => ($theme === '' || $this->themes->stylesheetFor(theme: $theme) !== null),
			'types'        => [],
			'missing'      => [],
			'lost'         => [],
			'ok'           => false,
			'refusal'      => '',
		];
	}//end opening()

	/**
	 * Create the portal when the instance lacks it.
	 *
	 * A portal this site installed earlier gets the declared keys it does not
	 * hold yet, such as a logo added to the declaration after the first
	 * install: without that a reinstall never brought the new key to an
	 * instance that already had the portal. A key it holds is never changed,
	 * so what an administrator set stays; a portal that was there before the
	 * install is not touched at all.
	 *
	 * @param ExampleSiteInstallRun $run The run.
	 *
	 * @return array{declared: int, created: int, kept: int, arrived: int} The counts.
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-a-reinstall-completes-the-portal-the-site-installed-req-exs-reinstall-001
	 */
	private function installPortal(ExampleSiteInstallRun $run): array {
		$counts = ['declared' => 1, 'created' => 0, 'kept' => 1, 'arrived' => 0];
		$stored = $this->rows->portal(slug: $run->slug);
		if ($stored !== null) {
			$this->portalReloader->existing(run: $run, stored: $stored);
			return $counts;
		}

		$id = $this->store->create(schema: 'portal', data: $run->site['portal']);
		$counts['kept'] = 0;
		if ($id !== null) {
			$counts['created'] = 1;
			$this->portalReloader->created(run: $run, id: $id);
		}

		return $counts;
	}//end installPortal()


	/**
	 * Create the objects of one list that the instance lacks.
	 *
	 * @param string                $list The list in the declaration.
	 * @param ExampleSiteInstallRun $run  The run; what is created is kept on it.
	 *
	 * @return array{declared: int, created: int, kept: int, arrived: int} The counts.
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function installList(string $list, ExampleSiteInstallRun $run): array {
		$schema   = self::SCHEMAS[$list];
		$objects  = ($run->site[$list] ?? []);
		$counts   = ['declared' => count($objects), 'created' => 0, 'kept' => 0, 'arrived' => 0];
		$locale   = $this->firstLocale(site: $run->site);
		$existing = $this->rows->keyed(schema: $schema, slug: $run->slug, defaultLocale: $locale);
		foreach ($objects as $object) {
			$key   = $this->rows->keyOf(schema: $schema, object: $object, defaultLocale: $locale);
			$entry = ['schema' => $schema, 'key' => $key, 'stored' => ($existing[$key] ?? null)];
			$entry['data'] = $this->owned(schema: $schema, object: $object, run: $run);
			if ($entry['stored'] !== null) {
				$counts['kept'] += (int) ($this->reloader->replaced(entry: $entry, run: $run) === false);
				continue;
			}

			$entry['id'] = $this->store->create(schema: $schema, data: $entry['data']);
			$counts['created'] += (int) $this->reloader->created(entry: $entry, run: $run);
		}

		return $counts;
	}//end installList()

	/**
	 * An object as it is written: owned by the portal, or, for a shared block,
	 * by the portal's organisation, since a block belongs to no portal.
	 *
	 * @param string                $schema The schema.
	 * @param array<string, mixed>  $object The declared object.
	 * @param ExampleSiteInstallRun $run    The run.
	 *
	 * @return array<string, mixed> The data to write.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-example-site-may-ship-a-shared-block-and-place-it-by-its-title
	 */
	private function owned(string $schema, array $object, ExampleSiteInstallRun $run): array {
		if ($schema === 'sharedBlock') {
			return $object + ['organisation' => (string)($run->site['portal']['organisation'] ?? ''), 'status' => 'published'];
		}

		if ($schema === 'media') {
			// The file is attached after the item exists, it is no property of the item.
			unset($object['file']);
		}

		return $object + ['portal' => $run->slug];
	}//end owned()

	/**
	 * Point the run's pages' form blocks at the installed forms, once the forms are installed.
	 *
	 * @param string                $schema The list just installed.
	 * @param ExampleSiteInstallRun $run    The run; its declaration is updated.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/example-site/spec.md#requirement-an-example-site-can-ship-a-form-with-the-page-that-shows-it
	 */
	private function withInstalledForms(string $schema, ExampleSiteInstallRun $run): void {
		if ($schema === 'form') {
			$run->site['pages'] = $this->withPlacedIds(
				pages: $run->site['pages'],
				widgetKey: 'form',
				keyProp: 'formKey',
				idProp: 'formId',
				installed: $this->rows->keyed(schema: 'form', slug: $run->slug)
			);
		}

		if ($schema === 'sharedBlock') {
			$run->site['pages'] = $this->withPlacedIds(
				pages: $run->site['pages'],
				widgetKey: 'sharedBlock',
				keyProp: 'blockKey',
				idProp: 'block',
				installed: $this->rows->keyed(schema: 'sharedBlock', slug: $run->slug)
			);
		}
	}//end withInstalledForms()

	/**
	 * Attach the declared files to the media items this run created, then point
	 * the news items at them: a news item's `photoRefs` of `media:<title>` become
	 * `media:<id>`, the only form the news reader accepts.
	 *
	 * @param string                $schema The list just installed.
	 * @param ExampleSiteInstallRun $run    The run; its declaration is updated.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-media/specs/example-site/spec.md#requirement-the-example-site-shows-a-rights-free-photo-with-each-news-item
	 */
	private function withInstalledMedia(string $schema, ExampleSiteInstallRun $run): void {
		if ($schema !== 'media') {
			return;
		}

		$installed = $this->rows->keyed(schema: 'media', slug: $run->slug);
		foreach ($run->site['media'] ?? [] as $declared) {
			$title = (string)($declared['title'] ?? '');
			$file  = (string)($declared['file'] ?? '');
			if ($this->media !== null && $file !== '' && in_array($title, $run->created['media'], true) === true && isset($installed[$title]) === true) {
				$this->media->attach(slug: $run->site['id'], id: $this->store->idOf(row: $installed[$title]), file: $file);
			}
		}

		foreach ($run->site['media'] ?? [] as $m => $declared) {
			unset($run->site['media'][$m]['file']);
		}

		foreach ($run->site['news'] ?? [] as $n => $item) {
			foreach ((array)($item['photoRefs'] ?? []) as $r => $ref) {
				$title = substr((string)$ref, 6);
				if (str_starts_with((string)$ref, 'media:') === true && isset($installed[$title]) === true) {
					$run->site['news'][$n]['photoRefs'][$r] = 'media:' . $this->store->idOf(row: $installed[$title]);
				}
			}
		}
	}//end withInstalledMedia()

	/**
	 * The pages with each placement of a widget's key written as the
	 * installed object's id: a `sharedBlock`'s `blockKey` (the block's title)
	 * as `block`, which the content API expands, and a `form` block's
	 * `formKey` as `formId`. A key that names no installed object leaves the
	 * placement without an id: a block then draws nothing and a form cannot
	 * send, and the install proof names the loss.
	 *
	 * @param array<int, array<string, mixed>>    $pages     The declared pages.
	 * @param string                              $widgetKey The widget whose placements are filled in.
	 * @param string                              $keyProp   The prop that names the object.
	 * @param string                              $idProp    The prop that gets the installed id.
	 * @param array<string, array<string, mixed>> $installed The installed objects, by key.
	 *
	 * @return array<int, array<string, mixed>> The pages to install.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-example-site-may-ship-a-shared-block-and-place-it-by-its-title
	 * @spec openspec/specs/example-site/spec.md#requirement-an-example-site-can-ship-a-form-with-the-page-that-shows-it
	 */
	private function withPlacedIds(array $pages, string $widgetKey, string $keyProp, string $idProp, array $installed): array {
		foreach ($pages as $p => $page) {
			foreach ((array)($page['body']['widgets'] ?? []) as $w => $widget) {
				$key = $widget['props'][$keyProp] ?? null;
				if (($widget['widgetKey'] ?? '') !== $widgetKey || is_string($key) === false) {
					continue;
				}

				unset($pages[$p]['body']['widgets'][$w]['props'][$keyProp]);
				$object = ($installed[$key] ?? null);
				if (is_array($object) === true) {
					$pages[$p]['body']['widgets'][$w]['props'][$idProp] = $this->store->idOf(row: $object);
				}
			}
		}

		return $pages;
	}//end withPlacedIds()

	/**
	 * Read the instance back and fill in what arrived, what is missing and
	 * which keys the objects of this run lost.
	 *
	 * An object that was there before this run is counted and not compared:
	 * an editor may have changed it, and that is not a loss.
	 *
	 * @param array<string, mixed>  $report The report so far.
	 * @param ExampleSiteInstallRun $run    The run.
	 *
	 * @return array<string, mixed> The finished report.
	 */
	private function proven(array $report, ExampleSiteInstallRun $run): array {
		$stored = $this->stored(slug: $report['portal'], defaultLocale: $this->firstLocale(site: $run->site));
		foreach ($this->declared(site: $run->site) as $schema => $objects) {
			foreach ($objects as $key => $object) {
				$report = $this->provenObject(
					report: $report,
					entry: [
						'schema'  => $schema,
						'key'     => $key,
						'object'  => $object,
						'stored'  => ($stored[$schema][$key] ?? null),
						'created' => in_array((string)$key, $run->created[$schema], true),
					]
				);
			}
		}

		$report['ok'] = ($report['missing'] === [] && $report['lost'] === []);
		// The first reason OpenRegister gave, so "0 created" never stands alone.
		$report['refusal'] = $this->store->refusal();

		return $report;
	}//end proven()

	/**
	 * The report with one declared object's arrival and, for an object this run created, its lost keys.
	 *
	 * @param array<string, mixed>                                                                       $report The report so far.
	 * @param array{schema: string, key: int|string, object: mixed, stored: mixed, created: bool} $entry  The object.
	 *
	 * @return array<string, mixed> The report.
	 */
	private function provenObject(array $report, array $entry): array {
		$name = $entry['schema'] . ' ' . $entry['key'];
		if ($entry['stored'] === null) {
			$report['missing'][] = $name;
			return $report;
		}

		$report['types'][$entry['schema']]['arrived']++;
		if ($entry['created'] === false) {
			return $report;
		}

		foreach ($this->proof->lostPaths(declared: $entry['object'], stored: $entry['stored']) as $path) {
			$report['lost'][] = $name . ': ' . $path;
		}

		return $report;
	}//end provenObject()

	/**
	 * What the declaration holds, per schema, by what tells objects apart.
	 *
	 * @param array<string, mixed> $site The declaration.
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function declared(array $site): array {
		$declared = ['portal' => [(string)$site['portal']['slug'] => $site['portal']]];
		$locale   = $this->firstLocale(site: $site);
		foreach (self::SCHEMAS as $list => $schema) {
			$declared[$schema] = [];
			foreach (($site[$list] ?? []) as $object) {
				$declared[$schema][$this->rows->keyOf(schema: $schema, object: $object, defaultLocale: $locale)] = $object;
			}
		}

		return $declared;
	}//end declared()

	/**
	 * What the instance holds for the portal, in the same shape.
	 *
	 * @param string $slug          The portal's slug.
	 * @param string $defaultLocale The portal's first locale ('' when it names none).
	 *
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function stored(string $slug, string $defaultLocale): array {
		$stored = ['portal' => []];
		$portal = $this->rows->portal(slug: $slug);
		if ($portal !== null) {
			$stored['portal'][$slug] = $portal;
		}

		foreach (self::SCHEMAS as $schema) {
			$stored[$schema] = $this->rows->keyed(schema: $schema, slug: $slug, defaultLocale: $defaultLocale);
		}

		return $stored;
	}//end stored()

	/**
	 * The first locale the declared portal publishes in, '' when it names none.
	 *
	 * @param array<string, mixed> $site The declaration.
	 *
	 * @return string
	 */
	private function firstLocale(array $site): string {
		$locales = ($site['portal']['locales'] ?? []);
		if (is_array($locales) === false || isset($locales[0]) === false || is_string($locales[0]) === false) {
			return '';
		}

		return $locales[0];
	}//end firstLocale()
}//end class
