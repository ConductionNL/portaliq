<?php

/**
 * The customer portal of the business example (site mijn-zuidwaard) and
 * portaliq's fragment of the zuidwaard example set fit together: the site is
 * the portal the fragment's client and way in name, every link on the site
 * lands on one of its own pages, and every page says or links to the
 * statement that the company is fictional.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @spec openspec/changes/archive/2026-12-03-example-site-mijn-zuidwaard/specs/example-site/spec.md#requirement-portaliq-ships-a-customer-portal-example-site-for-the-business-example-req-exs-mz-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Site and fragment of the business example.
 */
class MijnZuidwaardSiteTest extends TestCase {

	/**
	 * Read a shipped JSON file.
	 *
	 * @param string $path Path under lib/Settings.
	 *
	 * @return array<string, mixed>
	 */
	private function read(string $path): array {
		$data = json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/'.$path), true);
		$this->assertIsArray($data, $path);

		return $data;
	}//end read()

	/**
	 * The portal is the business example's, in its house style, open to visitors.
	 *
	 * @return void
	 */
	public function testThePortalIsTheBusinessExamples(): void {
		$site   = $this->read(path: 'sites/mijn-zuidwaard.json');
		$portal = $site['portal'];

		$this->assertSame(expected: 'mijn-zuidwaard', actual: $site['id']);
		$this->assertSame(expected: 'mijn-zuidwaard', actual: $portal['slug']);
		$this->assertSame(expected: 'Mijn Zuidwaard', actual: $portal['title']);
		$this->assertSame(expected: 'zuidwaard', actual: $portal['organisation']);
		$this->assertSame(expected: 'zuidwaard', actual: $portal['theme']);
		$this->assertSame(expected: ['public'], actual: $portal['authentication']['modes']);
		$this->assertStringContainsString(needle: 'bestaat niet', haystack: $portal['footer']['colophon']);
	}//end testThePortalIsTheBusinessExamples()

	/**
	 * Every internal link of the menus and the pages lands on a page of the site or on the signed-in area.
	 *
	 * @return void
	 */
	public function testEveryLinkLandsOnAPage(): void {
		$site   = $this->read(path: 'sites/mijn-zuidwaard.json');
		$routes = array_column($site['pages'], 'route');
		$routes[] = '/mijn';

		$links = [$site['portal']['footer']['cta']['href']];
		foreach ($site['menus'] as $menu) {
			foreach ($menu['items'] as $item) {
				$links[] = $item['link'];
			}
		}

		foreach ($site['pages'] as $page) {
			foreach ($page['body']['widgets'] as $widget) {
				$props   = $widget['props'];
				$links[] = ($props['href'] ?? null);
				foreach (array_merge(($props['links'] ?? []), ($props['buttons'] ?? [])) as $link) {
					$links[] = $link['href'];
				}
			}
		}

		foreach (array_filter($links) as $link) {
			if (str_starts_with($link, 'tel:') === true) {
				continue;
			}

			$this->assertContains(needle: $link, haystack: $routes, message: $link);
		}
	}//end testEveryLinkLandsOnAPage()

	/**
	 * The fragment's client signs in on this portal, and its way in is a change on it.
	 *
	 * @return void
	 */
	public function testTheFragmentNamesThisPortal(): void {
		$fragment = $this->read(path: 'example-sets/zuidwaard.json');

		$this->assertSame(expected: 'zuidwaard', actual: $fragment['set']);
		$this->assertSame(expected: 'mijn-zuidwaard', actual: $fragment['exampleResident'][0]['portal']);
		$this->assertSame(expected: 'wilma', actual: $fragment['exampleResident'][0]['cast']);
		$this->assertSame(expected: $fragment['exampleResident'][0]['account'], actual: $fragment['objects'][0]['key']);
		$this->assertSame(expected: '{{cast:wilma.uid}}', actual: $fragment['objects'][0]['data']['subjectRef']);
		$this->assertSame(expected: 'zuidwaard', actual: $fragment['objects'][0]['data']['organisation']);
		$this->assertSame(expected: ['slug' => 'mijn-zuidwaard'], actual: $fragment['changes'][0]['where']);
		$this->assertSame(expected: 'nextcloud', actual: $fragment['changes'][0]['append']['authentication.modes']);
	}//end testTheFragmentNamesThisPortal()

	/**
	 * The start page's lookup block opens the page that asks planninq, in both languages.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-4
	 */
	public function testTheJobLookupOpensItsAnswerPage(): void {
		$site = $this->read(path: 'sites/mijn-zuidwaard.json');
		foreach (['nl', 'en'] as $locale) {
			$form   = null;
			$answer = null;
			foreach ($site['pages'] as $page) {
				if (($page['locale'] ?? '') !== $locale) {
					continue;
				}

				foreach ($page['body']['widgets'] as $widget) {
					if ($page['route'] === '/' && $widget['widgetKey'] === 'nlLookupForm') {
						$form = $widget['props'];
					}

					if ($page['route'] === '/stand-van-je-klus' && $widget['widgetKey'] === 'nlLookupAnswer') {
						$answer = $widget['props'];
					}
				}
			}

			$this->assertNotNull($form, $locale);
			$this->assertNotNull($answer, $locale);
			$this->assertSame(expected: '/stand-van-je-klus', actual: $form['href']);
			$this->assertSame(expected: ['reference', 'postcode'], actual: array_column($form['fields'], 'name'));
			$this->assertSame(expected: 'planninq', actual: $answer['app']);
		}
	}//end testTheJobLookupOpensItsAnswerPage()
}//end class
