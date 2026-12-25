/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The public content API answers other sites (portaliq-cms, REQ-RSP-016): a
 * script on a municipality's own website reads a published page of the portal
 * across origins, and the same script is refused a resident's own API route.
 *
 * The other site is a page this test serves at http://gemeente.localhost/
 * (a second origin; *.localhost stays on this machine), whose script calls
 * the real portal on the base URL. What the browser lets the script read is
 * the proof; the answers' headers are read from the network as well.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-public-api-cors
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-public-content-api-answers-other-sites-req-rsp-016
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const OTHER_SITE = 'http://gemeente.localhost'

test.use({
	storageState: { cookies: [], origins: [] },
	serviceWorkers: 'block',
	// The portal runs on this machine; Chromium asks before a page of another
	// site reaches a loopback address (Local Network Access). A real
	// municipality's site and a real portal are both public: no such prompt.
	permissions: ['local-network-access'],
})

/**
 * Open the other site: a plain page of a municipality's own website.
 *
 * @param page the test's page
 */
async function openOtherSite(page: Page): Promise<void> {
	await page.route(`${OTHER_SITE}/**`, (route) =>
		route.fulfill({
			contentType: 'text/html',
			body: '<!doctype html><html lang="nl"><head><title>Gemeente</title></head><body><h1>Gemeente</h1></body></html>',
		}),
	)
	await page.goto(`${OTHER_SITE}/`)
	expect(await page.evaluate(() => window.location.origin)).toBe(OTHER_SITE)
}

/**
 * Let the other site's script fetch a URL of the portal.
 *
 * @param page the test's page, on the other site
 * @param url the absolute URL
 * @return what the script could read: the status and body, or the error
 */
async function fetchFromOtherSite(
	page: Page,
	url: string,
): Promise<{ read: boolean; status?: number; body?: string; error?: string }> {
	return await page.evaluate(async (target) => {
		try {
			const answer = await fetch(target)
			return { read: true, status: answer.status, body: await answer.text() }
		} catch (error) {
			return { read: false, error: String(error) }
		}
	}, url)
}

test('a script on another site reads a published page from the content API', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-municipal-website-reads-a-page
	await openOtherSite(page)
	const url = `${BASE}/index.php/apps/portaliq/api/content/page?portal=${PORTAL}&route=${encodeURIComponent('/')}`
	const seen = page.waitForResponse(
		(answer) => answer.url().split('?')[0] === url.split('?')[0],
	)
	const result = await fetchFromOtherSite(page, url)
	const answer = await seen

	expect(
		result.read,
		`the browser let the other site read the answer: ${result.error ?? ''}`,
	).toBe(true)
	expect(result.status).toBe(200)
	const body = JSON.parse(result.body!)
	expect(body.route ?? body.page?.route ?? '/').toBe('/')
	expect(JSON.stringify(body)).toContain('"body"')

	const headers = await answer.allHeaders()
	expect(headers['access-control-allow-origin']).toBe(OTHER_SITE)
	expect(headers['access-control-allow-credentials']).toBeUndefined()
	expect(headers.vary ?? '').toMatch(/Origin/)
})

test("the same script is refused a resident's own API route", async ({ page }) => {
	// @e2e portaliq-cms::another-route-stays-closed
	await openOtherSite(page)
	const url = `${BASE}/index.php/apps/portaliq/portal/api/session`
	const failed = page.waitForEvent(
		'requestfailed',
		(request) => request.url() === url,
	)
	const result = await fetchFromOtherSite(page, url)

	// The browser keeps the answer from the other site: the fetch fails.
	expect(result.read, 'the browser keeps the answer from the other site').toBe(
		false,
	)
	expect(result.error).toMatch(/TypeError/)
	await failed

	// The route did answer; its answer carries no cross-origin header, which
	// is why the browser withheld it.
	const answer = await page.request.get(url, { headers: { Origin: OTHER_SITE } })
	expect(answer.status()).toBeLessThan(500)
	expect(answer.headers()['access-control-allow-origin']).toBeUndefined()

	// The control: the content API, asked by the same script, does answer.
	const open = await fetchFromOtherSite(
		page,
		`${BASE}/index.php/apps/portaliq/api/content/page?portal=${PORTAL}&route=${encodeURIComponent('/')}`,
	)
	expect(open.read).toBe(true)
})
