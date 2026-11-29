/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The publication blocks against a publication register at a realistic size
 * (retire-the-vendored-woo-bundle, task 1).
 *
 * WHAT IS MEASURED. `tests/e2e/fixtures/seed-woo-scale.sh` fills the
 * register with a known number of PUBLISHED publications in a known spread
 * over three topics, plus unpublished ones, all carrying one marker word. This
 * spec searches for that word on the authored `open-publicaties` site and on
 * the endpoint the search block reads, and checks the numbers, not the shape:
 *
 *   - the total equals the published rows, so no unpublished row is counted
 *     and none is lost to paging;
 *   - the page count is the total over the page size, and the last page holds
 *     exactly the remainder, reached through the block's own pagination;
 *   - every facet bucket equals its seeded count, and the buckets add up to
 *     the total; ticking one narrows the total to that bucket;
 *   - an unpublished publication's page and a never-valid id's page read the
 *     same, so the page does not reveal which ids exist.
 *
 * The row count the run was measured against is recorded as an annotation,
 * so a later reader can tell whether "it works" meant twenty rows or a
 * thousand.
 *
 * IT FAILS, IT NEVER SKIPS when the seed is missing: a silent pass on an empty
 * register is what this spec exists to prevent.
 *
 * Run: eval "$(NC_URL=<base> tests/e2e/fixtures/seed-woo-scale.sh)", then
 * `npx playwright test tests/e2e/woo-search-at-scale.spec.ts`.
 *
 * @spec openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-publication-blocks-must-serve-a-real-publication-register
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const APP = `${BASE}/index.php/apps/portaliq`
const ENDPOINT = `${BASE}/index.php/apps/opencatalogi/api/federation/publications`

const PORTAL = process.env.PORTALIQ_WOO_PORTAL ?? 'open-publicaties'
const TERM = process.env.PORTALIQ_WOO_SCALE_TERM ?? ''
const TOTAL = Number(process.env.PORTALIQ_WOO_SCALE_TOTAL ?? '0')
const HIDDEN_ID = process.env.PORTALIQ_WOO_SCALE_HIDDEN_ID ?? ''
const NEVER_VALID_ID = '00000000-0000-4000-8000-000000000000'

/** The block's own page size on `/zoeken` (FederatedSearchBlock `pageSize`). */
const PAGE_SIZE = 10

/** The facet the seed spreads its rows over. */
const FACET = 'topic'

/** `afval=500,verkeer=300,wonen=200` as a map. */
const BUCKETS: Record<string, number> = Object.fromEntries(
	(process.env.PORTALIQ_WOO_SCALE_BUCKETS ?? '')
		.split(',')
		.filter((pair) => pair.includes('='))
		.map((pair) => {
			const [value, count] = pair.split('=')
			return [value, Number(count)]
		}),
)

const SEED_HINT =
	'seed the register first: eval "$(NC_URL=<base> tests/e2e/fixtures/seed-woo-scale.sh)"'

// Anonymous visitors: no Nextcloud session may leak into these reads.
test.use({ storageState: { cookies: [], origins: [] } })

/**
 * An anonymous API context.
 *
 * @return the request context
 */
async function anonymousApi(): Promise<APIRequestContext> {
	return await request.newContext({
		storageState: { cookies: [], origins: [] },
		extraHTTPHeaders: { Accept: 'application/json' },
	})
}

/**
 * One search on the endpoint, in the shape the search block asks it.
 *
 * @param api the request context
 * @param params extra query parameters
 * @return the parsed answer
 */
async function search(
	api: APIRequestContext,
	params: Record<string, string | number>,
): Promise<{
	total: number
	pages: number
	page: number
	results: unknown[]
	facets?: Record<
		string,
		{ data?: { buckets?: Array<{ value: string; count: number }> } }
	>
}> {
	const answer = await api.get(ENDPOINT, {
		params: { _search: TERM, _limit: PAGE_SIZE, _page: 1, ...params },
	})
	expect(
		answer.status(),
		'the publication endpoint must answer an anonymous search',
	).toBe(200)
	return await answer.json()
}

/**
 * The address of one route of the authored portal.
 *
 * @param route the in-site route
 * @return the absolute URL
 */
function siteUrl(route: string): string {
	return `${APP}/site?portal=${encodeURIComponent(PORTAL)}&route=${encodeURIComponent(route)}`
}

/**
 * Search the marker word on the authored `/zoeken` page.
 *
 * @param page the page
 */
async function searchOnSite(page: Page): Promise<void> {
	const response = await page.goto(siteUrl('/zoeken'))
	expect(response?.status(), 'the site must answer /zoeken').toBeLessThan(400)
	const input = page.locator('#pq-federated-search')
	await expect(input, '/zoeken must render the search block').toBeVisible({
		timeout: 60_000,
	})
	await input.fill(TERM)
	await input.press('Enter')
}

test.describe('The WOO search at a realistic register size', () => {
	test.beforeAll(() => {
		expect(TERM, `no marker word; ${SEED_HINT}`).not.toBe('')
		expect(TOTAL, `no seeded size; ${SEED_HINT}`).toBeGreaterThan(PAGE_SIZE * 2)
		expect(
			Object.keys(BUCKETS).length,
			`no seeded spread; ${SEED_HINT}`,
		).toBeGreaterThan(1)
	})

	// @e2e portaliq-cms::search-returns-real-publications-with-facets
	test('the endpoint counts every published row and no unpublished one', async () => {
		const api = await anonymousApi()
		const answer = await search(api, { [`_facets[${FACET}][type]`]: 'terms' })

		test.info().annotations.push({
			type: 'published rows searched',
			description: String(answer.total),
		})
		expect(
			answer.total,
			'the total must be the published rows, no more (drafts) and no fewer',
		).toBe(TOTAL)
		expect(answer.pages).toBe(Math.ceil(TOTAL / PAGE_SIZE))

		const buckets = answer.facets?.[FACET]?.data?.buckets ?? []
		const counted = Object.fromEntries(
			buckets.map((bucket) => [bucket.value, bucket.count]),
		)
		expect(counted, 'every facet bucket must be its seeded count').toEqual(
			BUCKETS,
		)
		expect(
			buckets.reduce((sum, bucket) => sum + bucket.count, 0),
			'the buckets must add up to the total',
		).toBe(TOTAL)

		await api.dispose()
	})

	test('a ticked facet narrows the total to its bucket', async () => {
		const api = await anonymousApi()
		for (const [value, count] of Object.entries(BUCKETS)) {
			const narrowed = await search(api, {
				[`_facets[${FACET}][type]`]: 'terms',
				[FACET]: value,
			})
			expect(
				narrowed.total,
				`${FACET}=${value} must narrow to its bucket`,
			).toBe(count)
			expect(narrowed.total).toBeLessThan(TOTAL)
		}
		await api.dispose()
	})

	test('the last page holds exactly the remainder', async () => {
		const api = await anonymousApi()
		const pages = Math.ceil(TOTAL / PAGE_SIZE)
		const last = await search(api, { _page: pages })
		const remainder = TOTAL - (pages - 1) * PAGE_SIZE
		expect(last.results.length, `page ${pages} of ${pages}`).toBe(remainder)
		const past = await search(api, { _page: pages + 1 })
		expect(past.results.length, 'a page past the end holds nothing').toBe(0)
		await api.dispose()
	})

	test('the site shows the total and pages to the last page', async ({ page }) => {
		await searchOnSite(page)

		const block = page.getByTestId('federated-search')
		await expect(block.getByTestId('federated-search-count')).toHaveText(
			`${TOTAL} resultaten`,
			{ timeout: 60_000 },
		)
		await expect(block.getByTestId('federated-search-result')).toHaveCount(
			PAGE_SIZE,
		)

		const pages = Math.ceil(TOTAL / PAGE_SIZE)
		const lastLink = block.getByTestId(`federated-search-page-${pages}`)
		await expect(
			lastLink,
			'the pagination must offer the last page',
		).toBeVisible()
		await lastLink.click()

		await expect(lastLink).toHaveAttribute('aria-current', 'page')
		await expect(block.getByTestId('federated-search-result')).toHaveCount(
			TOTAL - (pages - 1) * PAGE_SIZE,
		)
		await expect(block.getByTestId('federated-search-page-next')).toHaveCount(0)
	})

	// @e2e portaliq-cms::an-absent-publication-reveals-nothing
	test('an unpublished publication reads the same as one that never existed', async ({
		page,
	}) => {
		expect(HIDDEN_ID, `no unpublished row; ${SEED_HINT}`).not.toBe('')

		const api = await anonymousApi()
		const hidden = await api.get(`${ENDPOINT}/${HIDDEN_ID}`)
		const never = await api.get(`${ENDPOINT}/${NEVER_VALID_ID}`)
		expect(
			hidden.status(),
			'an unpublished publication must not be served',
		).toBe(404)
		expect(never.status()).toBe(404)
		expect(await hidden.text(), 'the two refusals must be the same bytes').toBe(
			await never.text(),
		)
		await api.dispose()

		const shown: string[] = []
		for (const id of [HIDDEN_ID, NEVER_VALID_ID]) {
			await page.goto(siteUrl(`/publicatie/${id}`))
			const error = page.getByTestId('publication-detail-error')
			await expect(error).toBeVisible({ timeout: 60_000 })
			await expect(page.getByTestId('publication-detail-title')).toHaveCount(0)
			shown.push((await error.innerText()).trim())
		}
		expect(
			shown[0],
			'the page must not tell an unpublished id from a never-valid one',
		).toBe(shown[1])
	})
})
