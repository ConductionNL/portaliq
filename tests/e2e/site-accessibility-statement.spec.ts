/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Each portal publishes an accessibility statement in the national model, and
 * its status never goes beyond the evidence (portaliq-cms, REQ-SAS-002 and
 * REQ-SAS-003). An anonymous visitor opens `/toegankelijkheid` and reads the
 * known issues of the latest measurement with its date; a newer measurement
 * replaces them; without an audit the status stays below A and B and says an
 * automated check does not establish compliance; a recorded audit with result
 * B makes the status B and names the party, the date and the report.
 *
 * WHAT IS REAL. The portal is an OpenRegister object this file writes; the
 * measurements are stored through POST
 * /api/portals/{slug}/accessibility/measurements and the audit through PUT
 * /api/portals/{slug}/accessibility, as the admin's "Measure accessibility"
 * and its audit form send them (the axe run itself is the admin's, not under
 * test here); the statement is the site's own page at /toegankelijkheid.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-accessibility-statement
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site'
const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const PORTALS = '/index.php/apps/portaliq/api/portals'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const ADMIN = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
const HEADERS = {
	Authorization: `Basic ${ADMIN}`,
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']

const SLUG = `sas-${Date.now()}`
const state = { portal: '' }

test.use({ storageState: { cookies: [], origins: [] }, locale: 'nl-NL' })
test.describe.configure({ mode: 'serial' })

/**
 * Store one measurement as the admin's run would.
 *
 * @param request the request fixture
 * @param pages per page what was found
 * @return the stored measurement's moment
 */
async function measure(
	request: APIRequestContext,
	pages: Array<Record<string, unknown>>,
): Promise<string> {
	const res = await request.post(`${PORTALS}/${SLUG}/accessibility/measurements`, {
		headers: HEADERS,
		data: { axeVersion: '4.10.0', tags: TAGS, theme: 'vng', pages },
	})
	expect(
		res.status(),
		`storing a measurement: ${(await res.text()).slice(0, 200)}`,
	).toBe(201)
	return (await res.json()).measurement.measuredAt
}

/**
 * A measured page with one colour-contrast violation.
 *
 * @param url the page
 * @return the page's row
 */
function contrastOn(url: string): Record<string, unknown> {
	return {
		url,
		measured: true,
		violations: [
			{
				rule: 'color-contrast',
				impact: 'serious',
				nodes: 2,
				helpUrl: 'https://dequeuniversity.com/rules/axe/4.10/color-contrast',
			},
		],
	}
}

/**
 * Opens the statement as an anonymous visitor.
 *
 * @param page the page
 */
async function openStatement(page: Page): Promise<void> {
	await page.goto(
		`${SITE}?portal=${SLUG}&route=${encodeURIComponent('/toegankelijkheid')}`,
	)
	await expect(page.getByTestId('accessibility-statement')).toBeVisible()
}

/**
 * The measurement's day as the statement writes it in Dutch.
 *
 * @param moment the ISO moment
 * @return for instance "13 december 2026"
 */
function dutchDay(moment: string): string {
	return new Date(moment).toLocaleDateString('nl-NL', {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
		timeZone: 'UTC',
	})
}

test.beforeAll(async ({ request }) => {
	const res = await request.post(`${OR_OBJECTS}/portal`, {
		headers: HEADERS,
		data: {
			title: 'Proefgemeente Toegankelijk',
			slug: SLUG,
			status: 'published',
			theme: 'vng',
			locales: ['nl'],
		},
	})
	expect(
		res.ok(),
		`seeding the portal: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
	const body = await res.json()
	state.portal = String(body.id ?? body.uuid ?? body['@self']?.id)
})

test.afterAll(async ({ request }) => {
	if (state.portal) {
		await request.delete(`${OR_OBJECTS}/portal/${state.portal}`, {
			headers: HEADERS,
		})
	}
})

test('the statement names a contrast issue, serious, on two pages, with the measurement date', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::the-statement-follows-the-measurement
	const when = await measure(request, [contrastOn('/'), contrastOn('/zoeken')])
	await openStatement(page)

	const issues = page.getByTestId('accessibility-statement-issues')
	await expect(issues).toContainText('te weinig contrast')
	await expect(issues).toContainText('Ernstig')
	await expect(issues).toContainText("op 2 pagina's")
	await expect(page.getByTestId('accessibility-statement-evidence')).toContainText(
		dutchDay(when),
	)
})

test('a newer measurement without violations drops the contrast issue', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::a-newer-measurement-updates-it
	const when = await measure(request, [
		{ url: '/', measured: true, violations: [] },
		{ url: '/zoeken', measured: true, violations: [] },
	])
	await openStatement(page)

	await expect(page.getByTestId('accessibility-statement')).not.toContainText(
		'te weinig contrast',
	)
	const evidence = page.getByTestId('accessibility-statement-evidence')
	await expect(evidence).toContainText(dutchDay(when))
	await expect(evidence).toContainText("2 pagina's gemeten")
})

test('no audit, no full compliance claim: the status stays below A and B', async ({
	page,
}) => {
	// @e2e portaliq-cms::no-audit-no-full-compliance-claim
	await openStatement(page)

	const status = page.getByTestId('accessibility-statement-status')
	await expect(status).toContainText(/Status [C-E]\b/)
	await expect(status).not.toContainText(/Status [AB]\b/)
	await expect(page.getByTestId('accessibility-statement')).toContainText(
		'Een automatische controle bewijst niet dat de website aan de eisen voldoet',
	)
})

test('an audit with result B makes the status B and names the party, the date and the report', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::an-audit-supports-b
	const res = await request.put(`${PORTALS}/${SLUG}/accessibility`, {
		headers: HEADERS,
		data: {
			audit: {
				party: 'Stichting Onafhankelijk Toetsen',
				date: '2026-06-01',
				reportUrl: 'https://example.org/toets-rapport.pdf',
				result: 'B',
			},
		},
	})
	expect(
		res.ok(),
		`recording the audit: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
	await openStatement(page)

	const status = page.getByTestId('accessibility-statement-status')
	await expect(status).toContainText(/Status B\b/)
	const statement = page.getByTestId('accessibility-statement')
	await expect(statement).not.toContainText(
		'Een automatische controle bewijst niet',
	)
	await expect(statement).toContainText('Stichting Onafhankelijk Toetsen')
	await expect(statement).toContainText('1 juni 2026')
	await expect(
		statement.locator('a[href="https://example.org/toets-rapport.pdf"]'),
	).toHaveCount(1)
})

test('a portal that publishes its own /toegankelijkheid page shows that page; one without keeps the generated statement', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::an-authored-page-takes-the-route
	const own = `${SLUG}-eigen`
	const made: string[] = []
	try {
		for (const [schema, data] of [
			[
				'portal',
				{
					title: 'Proefgemeente Eigen Verklaring',
					slug: own,
					status: 'published',
					theme: 'vng',
					locales: ['nl'],
				},
			],
			[
				'page',
				{
					title: 'Toegankelijkheidsverklaring',
					route: '/toegankelijkheid',
					portal: own,
					status: 'published',
					locale: 'nl',
					body: {
						type: 'grid',
						widgets: [
							{
								id: 'eigen-tekst',
								widgetKey: 'nlParagraph',
								gridX: 0,
								gridY: 0,
								gridWidth: 12,
								gridHeight: 2,
								props: {
									text: 'Onze eigen verklaring, door de redactie geschreven.',
								},
							},
						],
					},
				},
			],
		] as const) {
			const res = await request.post(`${OR_OBJECTS}/${schema}`, {
				headers: HEADERS,
				data,
			})
			expect(
				res.ok(),
				`seeding the ${schema}: ${res.status()} ${(await res.text()).slice(0, 200)}`,
			).toBeTruthy()
			const body = await res.json()
			made.unshift(`${schema}/${body['@self']?.id ?? body.id}`)
		}

		await page.goto(
			`${SITE}?portal=${own}&route=${encodeURIComponent('/toegankelijkheid')}`,
		)
		await expect(
			page.getByText('Onze eigen verklaring, door de redactie geschreven.'),
		).toBeVisible()
		await expect(
			page.getByRole('heading', {
				level: 1,
				name: 'Toegankelijkheidsverklaring',
			}),
		).toBeVisible()
		await expect(page.getByTestId('accessibility-statement')).toHaveCount(0)
		await expect(page.getByTestId('site-breadcrumb')).toContainText(
			'Toegankelijkheidsverklaring',
		)

		// The portal without such a page keeps the generated statement.
		await openStatement(page)
		await expect(
			page.getByTestId('accessibility-statement-status'),
		).toBeVisible()
	} finally {
		for (const ref of made) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: HEADERS })
		}
	}
})
