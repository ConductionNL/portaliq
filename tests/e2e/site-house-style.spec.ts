/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal follows the instance's house style (portaliq-cms, REQ-PHS-001):
 * the theme app's active set (`thematiq token_set`) dresses a portal that
 * names no set, and every portal once `portaliq theme_follows_house_style` is
 * `1`; then the portal's own logo gives way to the set's. The stock set
 * `nextcloud` is no house style.
 *
 * WHAT IS REAL. Everything: the two app config values are written through
 * Nextcloud's provisioning API as an administrator (what `occ
 * config:app:set` writes), `mijn-kvk` is the example site from
 * tests/e2e/ci-seed.sh with theme `kvk` and its own logo, the portal without a
 * set is an OpenRegister object this file writes, and the page is the site
 * `templates/site.php` serves. The values found before the run are put back
 * after it. Skips when the mijn-kvk example site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-house-style
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site'
const CONTENT_SITE = '/index.php/apps/portaliq/api/content/site'
const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const APP_CONFIG = '/ocs/v2.php/apps/provisioning_api/api/v1/config/apps'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const ADMIN = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
const HEADERS = {
	Authorization: `Basic ${ADMIN}`,
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}

const KVK = 'mijn-kvk'
const BARE = `phs-bare-${Date.now()}`

/** The two config values as found before the run; null when unset. */
const before: Record<string, string | null> = {}
const state = { bare: '' }

test.use({ storageState: { cookies: [], origins: [] } })
test.describe.configure({ mode: 'serial' })

/**
 * Read one app config value as the administrator.
 *
 * @param request the request fixture
 * @param app the app id
 * @param key the key
 * @return the value, or null when it is not set
 */
async function readConfig(
	request: APIRequestContext,
	app: string,
	key: string,
): Promise<string | null> {
	const res = await request.get(`${APP_CONFIG}/${app}?format=json`, {
		headers: HEADERS,
	})
	expect(res.ok(), `reading ${app}'s keys: ${res.status()}`).toBeTruthy()
	const keys: string[] = (await res.json()).ocs.data.data ?? []
	if (!keys.includes(key)) {
		return null
	}
	const value = await request.get(`${APP_CONFIG}/${app}/${key}?format=json`, {
		headers: HEADERS,
	})
	return String((await value.json()).ocs.data.data ?? '')
}

/**
 * Write one app config value as the administrator, or delete it for null.
 *
 * @param request the request fixture
 * @param app the app id
 * @param key the key
 * @param value the value, or null to delete it
 */
async function writeConfig(
	request: APIRequestContext,
	app: string,
	key: string,
	value: string | null,
): Promise<void> {
	const res =
		value === null
			? await request.delete(`${APP_CONFIG}/${app}/${key}`, {
					headers: HEADERS,
				})
			: await request.post(`${APP_CONFIG}/${app}/${key}`, {
					headers: HEADERS,
					form: { value },
				})
	expect(
		res.ok(),
		`writing ${app} ${key}=${value}: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
}

/**
 * The token sets a portal's page links, in order, without the dark variants.
 *
 * @param request the request fixture
 * @param slug the portal
 * @return the set names
 */
async function linkedSets(
	request: APIRequestContext,
	slug: string,
): Promise<string[]> {
	const html = await (await request.get(`${SITE}?portal=${slug}`)).text()
	return [...html.matchAll(/href="[^"]*\/css\/tokens\/([a-z0-9-]+)\.css/g)].map(
		(m) => m[1],
	)
}

/**
 * The image the header's logo draws, as its address.
 *
 * @param page the page
 * @param slug the portal
 * @return the background image of the header logo
 */
async function headerLogo(page: Page, slug: string): Promise<string> {
	await page.goto(`${SITE}?portal=${slug}`)
	const logo = page
		.getByTestId('site-header')
		.locator('.con-logo-container')
		.first()
	await expect(logo).toBeAttached()
	await expect
		.poll(() =>
			logo.evaluate((element) => getComputedStyle(element).backgroundImage),
		)
		.toContain('url(')
	return logo.evaluate((element) => getComputedStyle(element).backgroundImage)
}

test.beforeAll(async ({ request }) => {
	const kvk = await request.get(`${SITE}?portal=${KVK}`)
	test.skip(
		!(await kvk.text()).includes('tokens/kvk.css'),
		'The mijn-kvk example site is not installed.',
	)

	before.tokenSet = await readConfig(request, 'thematiq', 'token_set')
	before.follows = await readConfig(
		request,
		'portaliq',
		'theme_follows_house_style',
	)

	const res = await request.post(`${OR_OBJECTS}/portal`, {
		headers: HEADERS,
		data: {
			title: 'Huisstijlproef',
			slug: BARE,
			status: 'published',
			locales: ['nl'],
		},
	})
	expect(
		res.ok(),
		`seeding the portal: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
	const body = await res.json()
	state.bare = String(body.id ?? body.uuid ?? body['@self']?.id)
})

test.afterAll(async ({ request }) => {
	if ('tokenSet' in before) {
		await writeConfig(request, 'thematiq', 'token_set', before.tokenSet)
		await writeConfig(
			request,
			'portaliq',
			'theme_follows_house_style',
			before.follows,
		)
	}
	if (state.bare) {
		await request.delete(`${OR_OBJECTS}/portal/${state.bare}`, {
			headers: HEADERS,
		})
	}
})

test('the instance asks every portal to follow: mijn-kvk wears rijkshuisstijl and its logo', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::the-instance-asks-every-portal-to-follow
	await writeConfig(request, 'thematiq', 'token_set', 'rijkshuisstijl')
	await writeConfig(request, 'portaliq', 'theme_follows_house_style', '1')

	expect(await linkedSets(request, KVK)).toEqual(['rijkshuisstijl'])
	const site = await (await request.get(`${CONTENT_SITE}?portal=${KVK}`)).json()
	expect(site.theme).toBe('rijkshuisstijl')

	const logo = await headerLogo(page, KVK)
	expect(logo).toContain('/logos/rijkshuisstijl.svg')
	expect(logo).not.toContain('kvk-logo')
})

test('a portal keeps its own set without the switch: kvk.css and the KVK logo', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::a-portal-keeps-its-own-set-without-the-switch
	await writeConfig(request, 'thematiq', 'token_set', 'rijkshuisstijl')
	await writeConfig(request, 'portaliq', 'theme_follows_house_style', null)

	expect(await linkedSets(request, KVK)).toEqual(['kvk'])
	expect(await headerLogo(page, KVK)).toContain('/example-sites/kvk-logo.svg')
})

test('a portal without a set takes the house style: zuiddrecht.css', async ({
	request,
}) => {
	// @e2e portaliq-cms::a-portal-without-a-set
	await writeConfig(request, 'portaliq', 'theme_follows_house_style', null)
	await writeConfig(request, 'thematiq', 'token_set', 'zuiddrecht')

	expect(await linkedSets(request, BARE)).toEqual(['zuiddrecht'])
})

test('no house style: with the stock set every portal renders as without one', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::no-house-style
	await writeConfig(request, 'thematiq', 'token_set', null)
	await writeConfig(request, 'portaliq', 'theme_follows_house_style', '1')
	const kvkWithout = await linkedSets(request, KVK)
	const bareWithout = await linkedSets(request, BARE)
	expect(kvkWithout).toEqual(['kvk'])

	await writeConfig(request, 'thematiq', 'token_set', 'nextcloud')
	expect(await linkedSets(request, KVK)).toEqual(kvkWithout)
	expect(await linkedSets(request, BARE)).toEqual(bareWithout)
	expect(
		(await (await request.get(`${CONTENT_SITE}?portal=${KVK}`)).json()).theme,
	).toBe('kvk')
	expect(await headerLogo(page, KVK)).toContain('/example-sites/kvk-logo.svg')
})
