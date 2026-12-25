/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look, "Four columns after the brand": a designed footer (it has a
 * contact block) with three menus, the last "Over deze website". At 1440px
 * every column stands on one row after the brand column: "Over deze website"
 * beside the others, not under the logo. At 1024px and below the footer
 * wraps, so the same column then sits lower than the brand. A fourth
 * footer menu at the highest position is the legal strip, as always.
 *
 * The portal, its menus and page are this file's own, created through
 * OpenRegister's object API as the Nextcloud admin and deleted afterwards.
 * The visitor reads anonymously; nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-designed-footer-one-row
 *
 * @spec openspec/specs/site-look/spec.md#requirement-the-designed-footer-must-keep-every-column-on-one-row-on-a-desktop
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-voet-rij-${STAMP}`
const MENUS = ['Onderwerpen', 'Diensten', 'Over deze website']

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
		title: 'Gemeente Voetrij',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
		footer: {
			description: 'De gemeente voor iedereen.',
			contact: {
				title: 'Contact',
				lines: [
					{ text: 'Dorpsstraat 1' },
					{ text: '14 0000', href: 'tel:140000' },
				],
			},
		},
	})
	await seed(api, 'menu', {
		portal: PORTAL,
		title: 'Hoofdmenu',
		position: 0,
		items: [{ order: 1, name: 'Home', link: '/' }],
	})
	for (const [index, title] of MENUS.entries()) {
		await seed(api, 'menu', {
			portal: PORTAL,
			title,
			position: index + 1,
			items: [
				{ order: 1, name: `${title} eerste link`, link: `/voet-${index}` },
			],
		})
	}
	// The menu with the highest position is the legal strip, not a column.
	await seed(api, 'menu', {
		portal: PORTAL,
		title: 'Juridisch',
		position: MENUS.length + 1,
		items: [{ order: 1, name: 'Privacy', link: '/privacy' }],
	})
	await seed(
		api,
		'page',
		gridPage('/', 'Home', [
			placed('tekst', 'markdown', 0, { markdown: 'Welkom.' }),
		]),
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

test.use({ storageState: { cookies: [], origins: [] }, locale: 'nl-NL' })

/**
 * Where the brand column and the last menu column stand, at one width.
 *
 * @param page the test's page
 * @param width the viewport width
 */
async function footerAt(
	page: Page,
	width: number,
): Promise<{ brand: DOMRect; last: DOMRect; contact: DOMRect }> {
	await page.setViewportSize({ width, height: 900 })
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${PORTAL}&route=${encodeURIComponent('/')}`,
	)
	const footer = page.getByTestId('site-footer')
	await expect(
		footer.getByRole('link', { name: 'Over deze website eerste link' }),
	).toBeVisible()
	await expect(footer.locator('.pq-footer__band--designed')).toHaveCount(1)
	return await footer.evaluate((root) => {
		const columnOf = (el: Element | null): DOMRect => {
			let node = el as HTMLElement | null
			while (
				node
				&& node.parentElement
				&& !node.parentElement.classList.contains('ac-footer__container')
			) {
				node = node.parentElement
			}
			return (node as HTMLElement).getBoundingClientRect().toJSON()
		}
		const lastLink =
			[...root.querySelectorAll('a')].find(
				(a) => a.textContent?.trim() === 'Over deze website eerste link',
			) ?? null
		return {
			brand: columnOf(root.querySelector('.ac-footer__logo')),
			last: columnOf(lastLink),
			contact: columnOf(root.querySelector('.pq-footer__contact')),
		}
	})
}

test('at 1440px "Over deze website" stands beside the other columns, not under the logo', async ({
	page,
}) => {
	// @e2e site-look::four-columns-after-the-brand
	const { brand, last, contact } = await footerAt(page, 1440)
	// One row: the last menu starts where the brand starts, to its right.
	expect(Math.abs(last.top - brand.top)).toBeLessThan(4)
	expect(Math.abs(contact.top - brand.top)).toBeLessThan(4)
	expect(last.left).toBeGreaterThanOrEqual(brand.right)
	expect(last.left).toBeGreaterThan(contact.left)
})

test('at 1024px the same footer wraps, so the last menu sits below the brand', async ({
	page,
}) => {
	const { brand, last } = await footerAt(page, 1024)
	expect(last.top).toBeGreaterThanOrEqual(brand.bottom)
})
