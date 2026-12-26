/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look, "Three link lists on one page": a home page with the link
 * lists "Over onze school", "Praktisch" and "Meedoen". Each is a `nav`
 * named by its own heading, and axe finds no `landmark-unique` and no
 * `target-size` problem on the page.
 *
 * axe-core is injected from node_modules, as in
 * search-suggestions-while-typing.spec.ts. The portal and its page are this
 * file's own, created through OpenRegister's object API as the Nextcloud
 * admin and deleted afterwards. The visitor reads anonymously.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-three-link-lists-landmarks
 *
 * @spec openspec/specs/site-look/spec.md#requirement-a-link-list-must-be-a-named-landmark-with-targets-of-at-least-24px
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { resolveBaseURL } from './base-url.ts'

// CommonJS require, because this suite is compiled as CJS.
const AXE_SOURCE = readFileSync(require.resolve('axe-core'), 'utf8')

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-drie-lijsten-${STAMP}`
const LISTS = ['Over onze school', 'Praktisch', 'Meedoen']

/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips its
 * CSRF check. Seeding and cleanup only; the browser never holds it.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			'Content-Type': 'application/json',
		},
	})
}

/**
 * Create one portaliq object and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the portaliq schema
 * @param data the object
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(
		res.ok(),
		`creating a ${schema} failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`${schema}/${row['@self']?.id ?? row.id}`)
}

/**
 * A grid page of the portal.
 *
 * @param route the route
 * @param title the page title
 * @param widgets the placements
 */
function gridPage(
	route: string,
	title: string,
	widgets: object[],
): Record<string, unknown> {
	return {
		portal: PORTAL,
		route,
		title,
		status: 'published',
		locale: 'nl',
		body: { type: 'grid', widgets },
	}
}

/**
 * One full-width placement.
 *
 * @param id the placement id
 * @param widgetKey the block
 * @param y the grid row
 * @param props the authored props
 */
function placed(id: string, widgetKey: string, y: number, props: object): object {
	return { id, widgetKey, gridX: 0, gridY: y, gridWidth: 12, gridHeight: 1, props }
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Basisschool Drie Lijsten',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(
		api,
		'page',
		gridPage(
			'/',
			'Home',
			LISTS.map((heading, index) =>
				placed(`lijst-${index}`, 'nlLinkList', index, {
					heading,
					links: [
						{ label: `${heading}: eerste`, href: `/lijst-${index}/een` },
						{
							label: `${heading}: tweede`,
							href: `/lijst-${index}/twee`,
						},
					],
				}),
			),
		),
	)
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}
	await api.dispose()
})

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 900 },
	locale: 'nl-NL',
})

test('three link lists are three uniquely named landmarks with big enough targets', async ({
	page,
}) => {
	// @e2e site-look::three-link-lists-on-one-page
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${PORTAL}&route=${encodeURIComponent('/')}`,
	)
	await expect(page.getByTestId('site-header')).toBeVisible()
	for (const heading of LISTS) {
		const list = page.getByRole('navigation', { name: heading, exact: true })
		await expect(list).toHaveCount(1)
		await expect(
			list.getByRole('link', { name: `${heading}: eerste` }),
		).toBeVisible()
	}

	await page.addScriptTag({ content: AXE_SOURCE })
	const results = await page.evaluate<{
		violations: { id: string; help: string; nodes: unknown[] }[]
	}>(`
		window.axe.run(document, { runOnly: { type: 'rule', values: ['landmark-unique', 'target-size'] } })
	`)
	expect(
		results.violations.map((v) => `${v.id}: ${v.help} (${v.nodes.length})`),
	).toEqual([])
})
