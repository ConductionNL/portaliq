/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-chrome, "The footer must carry the motif, the light logo and the brand
 * column first": a footer with a contact column reads brand column, contact
 * column, menus; a footer without a button or contact column keeps its order,
 * the menus first and the brand column last.
 *
 * The portals, their menus and pages are this file's own, created through
 * OpenRegister's object API as the Nextcloud admin and deleted afterwards.
 * The visitor reads anonymously; nothing is stubbed.
 *
 *   @e2e site-chrome::a-designed-footer
 *   @e2e site-chrome::an-existing-footer
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-footer-must-carry-the-motif-the-light-logo-and-the-brand-column-first
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const DESIGNED = `e2e-voet-ontwerp-${STAMP}`
const PLAIN = `e2e-voet-gewoon-${STAMP}`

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
 * Seed a portal with a main menu, one footer menu and a home page.
 *
 * @param api the admin context
 * @param slug the portal slug
 * @param footer the portal's footer declaration
 */
async function seedPortal(
	api: APIRequestContext,
	slug: string,
	footer: Record<string, unknown>,
): Promise<void> {
	await seed(api, 'portal', {
		slug,
		title: `Gemeente ${slug}`,
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
		footer,
	})
	await seed(api, 'menu', {
		portal: slug,
		title: 'Hoofdmenu',
		position: 0,
		items: [{ order: 1, name: 'Home', link: '/' }],
	})
	await seed(api, 'menu', {
		portal: slug,
		title: 'Onderwerpen',
		position: 1,
		items: [{ order: 1, name: 'Onderwerpen eerste link', link: '/onderwerpen' }],
	})
	await seed(api, 'menu', {
		portal: slug,
		title: 'Juridisch',
		position: 2,
		items: [{ order: 1, name: 'Privacy', link: '/privacy' }],
	})
	await seed(api, 'page', {
		portal: slug,
		route: '/',
		title: 'Home',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'tekst',
					widgetKey: 'markdown',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 1,
					props: { markdown: 'Welkom.' },
				},
			],
		},
	})
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seedPortal(api, DESIGNED, {
		description: 'De gemeente voor iedereen.',
		contact: {
			title: 'Contact',
			lines: [
				{ text: 'Dorpsstraat 1' },
				{ text: '14 0000', href: 'tel:140000' },
			],
		},
	})
	await seedPortal(api, PLAIN, { description: 'De gemeente voor iedereen.' })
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
 * The left edge of the brand column, the contact column and the first menu
 * column of a portal's footer, at desktop width.
 *
 * @param page the test's page
 * @param portal the portal slug
 */
async function columnLefts(
	page: Page,
	portal: string,
): Promise<{ brand: number; contact: number | null; menu: number }> {
	await page.setViewportSize({ width: 1440, height: 900 })
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${portal}&route=${encodeURIComponent('/')}`,
	)
	const footer = page.getByTestId('site-footer')
	await expect(
		footer.getByRole('link', { name: 'Onderwerpen eerste link' }),
	).toBeVisible()
	return await footer.evaluate((root) => {
		const columnOf = (el: Element | null): number | null => {
			let node = el as HTMLElement | null
			while (
				node
				&& node.parentElement
				&& !node.parentElement.classList.contains('ac-footer__container')
			) {
				node = node.parentElement
			}
			return node ? node.getBoundingClientRect().left : null
		}
		const link =
			[...root.querySelectorAll('a')].find(
				(a) => a.textContent?.trim() === 'Onderwerpen eerste link',
			) ?? null
		return {
			brand: columnOf(root.querySelector('.ac-footer__logo')) as number,
			contact: columnOf(root.querySelector('.pq-footer__contact')),
			menu: columnOf(link) as number,
		}
	})
}

test('a footer with a contact column reads brand, contact, menus', async ({
	page,
}) => {
	const { brand, contact, menu } = await columnLefts(page, DESIGNED)
	expect(contact).not.toBeNull()
	expect(brand).toBeLessThan(contact as number)
	expect(contact as number).toBeLessThan(menu)
})

test('a footer without a button or contact column keeps the menus first and the brand last', async ({
	page,
}) => {
	const { brand, contact, menu } = await columnLefts(page, PLAIN)
	expect(contact).toBeNull()
	expect(menu).toBeLessThan(brand)
})
