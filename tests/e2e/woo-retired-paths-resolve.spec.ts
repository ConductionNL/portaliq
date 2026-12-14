import { expect, test } from '@playwright/test'
/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "The authored portal MUST answer on the paths the bundle
 * answered on": every one of the 47 paths the retired WOO bundle served,
 * enumerated from the record the retirement wrote
 * (openspec/changes/archive/2026-12-02-retire-the-vendored-woo-bundle/bundle-routes.json),
 * is opened in a browser under /apps/portaliq/woo. Each must land on the
 * authored site of `open-publicaties` at the place the record names (a
 * public page keeps its route, the own-area and sign-in screens go to
 * /mijn, the out-of-scope forms and administration to the home), and none
 * may end on the site's not-found page, except the bundle's own catch-all.
 *
 * The redirect allows an anonymous caller 120 requests a minute
 * (RetiredBundleController), so one run's 47 fit; do not --repeat-each it
 * within the same minute.
 *
 * Real example site: `occ portaliq:example-site:install open-publicaties`
 * (tests/e2e/ci-seed.sh) with opencatalogi's publications. Fails, never
 * skips, without it.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test woo-retired-paths-resolve
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-authored-portal-must-answer-on-the-paths-the-bundle-answered-on
 */
import { readFileSync } from 'node:fs'
import { join } from 'node:path'

/** One route the bundle answered, as the retirement recorded it. */
interface BundleRoute {
	path: string
	kind: 'page' | 'auth' | 'own-area' | 'out-of-scope'
	to?: string
}

const RECORD = join(
	__dirname,
	'..',
	'..',
	'openspec/changes/archive/2026-12-02-retire-the-vendored-woo-bundle/bundle-routes.json',
)
const record = JSON.parse(readFileSync(RECORD, 'utf8')) as {
	site: string
	routes: BundleRoute[]
}
const PORTAL = record.site

test.use({
	storageState: { cookies: [], origins: [] },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test.setTimeout(240_000)

/**
 * The route on the authored site the record sends a bundle path to.
 *
 * @param route the recorded route
 */
function destination(route: BundleRoute): string {
	if (route.kind === 'page') {
		return route.to ?? route.path
	}
	if (route.kind === 'out-of-scope') {
		return '/'
	}
	return '/mijn'
}

test('every path the WOO bundle served resolves on the authored portal, and none ends on not-found', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::a-previously-served-path-still-resolves
	expect(record.routes, 'the enumerated set, not a sample').toHaveLength(47)

	// A real publication, so the detail address opens a real detail.
	const found = await request.get(
		'/index.php/apps/opencatalogi/api/federation/publications?_limit=1',
	)
	expect(found.ok(), 'opencatalogi answers its public publications').toBeTruthy()
	const publication = String((await found.json()).results?.[0]?.id ?? '')
	expect(
		publication,
		'the open-publicaties register holds a publication',
	).not.toBe('')

	const misses: string[] = []
	for (const route of record.routes) {
		const path =
			route.path === '*'
				? '/een-adres-dat-nooit-bestond'
				: route.path
						.replace(
							':id',
							route.path.startsWith('/publicatie')
								? publication
								: 'e2e-1',
						)
						.replace(':type', 'applicaties')
		const address = `/index.php/apps/portaliq/woo${path}`
		const answer = await page.goto(address)
		const status = answer?.status() ?? 0
		const landed = new URL(page.url())
		const want = destination(route)

		if (status >= 400) {
			misses.push(`${route.path}: HTTP ${status} at ${landed.pathname}`)
			continue
		}
		if (
			landed.searchParams.get('portal') !== PORTAL
			|| !landed.pathname.includes('/apps/portaliq/site')
		) {
			misses.push(
				`${route.path}: landed on ${landed.pathname}${landed.search}, not the ${PORTAL} site`,
			)
			continue
		}
		await expect(
			page.getByTestId('site-header'),
			`${route.path} renders the site`,
		).toBeVisible()
		const siteRoute =
			decodeURIComponent(
				landed.pathname.replace(/^.*\/apps\/portaliq\/site/, ''),
			) || '/'
		if (
			want !== '*'
			&& !(siteRoute === want || siteRoute.startsWith(`${want}/`))
		) {
			misses.push(
				`${route.path}: landed on ${siteRoute}, the record says ${want}`,
			)
			continue
		}
		if (want === '*') {
			// The bundle's own catch-all: the site's not-found page, as before.
			await expect(
				page.getByTestId('not-found-code'),
				'the catch-all shows not-found',
			).toBeVisible()
			continue
		}
		// The site settles its route from the content API before it draws a heading.
		await expect(
			page.locator('#pq-main').getByRole('heading').first(),
			`${route.path} draws its page`,
		).toBeVisible()
		if ((await page.getByTestId('not-found-code').count()) > 0) {
			misses.push(`${route.path}: ends on the not-found page`)
		}
	}

	expect(misses, 'every bundle path renders or redirects, none 404s').toEqual([])
})
