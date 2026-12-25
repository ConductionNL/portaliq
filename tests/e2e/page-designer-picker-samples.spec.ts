/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The widget picker in the page layout designer: what its Formulieren kind
 * holds, and the sample content a card's miniature draws for a widget that
 * reads its data (portal-page-designer).
 *
 * THE FIXTURE IS THIS FILE'S OWN: a published page at `/e2e-designer-picker`
 * in the seeded `open-tilburg` portal, created before and deleted after.
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const ROUTE = '/e2e-designer-picker'
const PORTAL = 'open-tilburg'
const TITLE = 'E2E designer picker fixture'
const WIDGET = 'picker-intro'

let pageId = ''

/**
 * An admin API context authenticated with Basic auth.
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
 * Sign in as the admin, open the fixture in the designer and open the picker,
 * recording every request the page makes from then on.
 *
 * @param page the browser page
 * @return the picker and the requested URLs
 */
async function openPicker(
	page: Page,
): Promise<{ picker: Locator; requests: string[] }> {
	// The first-visit support dialog, setup wizard and tour are not under test
	// (as dialog-shell.spec.ts); on a fresh install they cover the designer.
	await page.addInitScript(() => {
		const original = Storage.prototype.getItem
		Storage.prototype.getItem = function getItem(key: string) {
			if (typeof key === 'string') {
				if (
					key.startsWith('cn-setup-wizard-dismissed:')
					|| key.startsWith('cn-support-dialog-shown:')
				) {
					return '1'
				}
				if (key.startsWith('cn-walkthrough-seen:')) {
					return '999.0.0'
				}
			}
			return original.call(this, key)
		}
	})
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })

	await page.goto(`${BASE}/index.php/apps/portaliq/`)
	await expect(page.locator('#content > *').first()).toBeVisible({
		timeout: 60_000,
	})
	const app = new URL(page.url()).pathname.replace(/\/+$/, '')
	await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
	await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
		timeout: 30_000,
	})

	const requests: string[] = []
	page.on('request', (r) => requests.push(r.url()))
	await page.getByTestId('designer-add-widget').click()
	const picker = page.getByTestId('cn-widget-picker')
	await expect(picker.locator('.cn-widget-picker__card').first()).toBeVisible({
		timeout: 30_000,
	})

	return { picker, requests }
}

/** A load error or empty state a miniature must never show. */
const NOT_A_SAMPLE =
	/not found|niet gevonden|could not|kon niet|geen resultaten|no results|went wrong|ging (iets )?mis/i

test.beforeAll(async () => {
	const api = await adminApi()
	const existing = await api.get(`${OBJECTS}?_limit=500`)
	if (existing.ok()) {
		for (const row of (await existing.json()).results ?? []) {
			if (row.route === ROUTE) {
				await api.delete(`${OBJECTS}/${row['@self']?.id ?? row.id}`)
			}
		}
	}
	const created = await api.post(OBJECTS, {
		data: {
			title: TITLE,
			route: ROUTE,
			portal: PORTAL,
			status: 'published',
			locale: 'nl',
			summary: 'Fixture page for the designer picker e2e.',
			body: {
				type: 'grid',
				widgets: [
					{
						id: WIDGET,
						widgetKey: 'markdown',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 6,
						gridHeight: 3,
						props: { markdown: 'Een testpagina.' },
					},
				],
			},
		},
	})
	expect(created.ok(), `creating the fixture failed: ${created.status()}`).toBe(
		true,
	)
	const row = await created.json()
	pageId = row['@self']?.id ?? row.id
	expect(pageId).toBeTruthy()
	await api.dispose()
})

test.afterAll(async () => {
	if (pageId === '') {
		return
	}
	const api = await adminApi()
	await api.delete(`${OBJECTS}/${pageId}`)
	await api.dispose()
})

test.describe("the designer's widget picker", () => {
	// @e2e portal-page-designer::no-form-selected
	test('Formulieren holds form widgets, and no card adds a single field', async ({
		page,
	}) => {
		const { picker } = await openPicker(page)
		const kind = picker.getByRole('button', { name: /^Formulieren\b/ })
		await kind.click()
		await expect(kind).toHaveAttribute('aria-pressed', 'true')

		const cards = picker.locator('[data-testid^="cn-widget-picker-card-"]')
		await expect(cards.first()).toBeVisible()
		const keys = (
			await cards.evaluateAll((els) =>
				els.map((e) => e.getAttribute('data-testid') ?? ''),
			)
		).map((id) => id.replace('cn-widget-picker-card-', ''))
		// The form widgets: the form, the intake blocks and the report.
		for (const key of ['form', 'intakeForm', 'report']) {
			expect(keys, `Formulieren lists ${key}`).toContain(key)
		}
		// The count on the kind is the number of cards it shows.
		await expect(kind).toHaveAccessibleName(new RegExp(`\\b${keys.length}$`))
		// No single field type (text, date, choice ...) is a card of its own.
		const fieldTypes = [
			'text',
			'textarea',
			'email',
			'date',
			'number',
			'select',
			'radio',
			'checkbox',
			'file',
			'phone',
			'formField',
		]
		expect(
			keys.filter((k) => fieldTypes.includes(k) || /field$/i.test(k)),
			'single fields among the cards',
		).toEqual([])
	})

	// @e2e portal-page-designer::the-search-in-publications-shows-sample-results
	test('the search and topic page cards stay samples: a submit asks no federation, the topic reads no theme', async ({
		page,
	}) => {
		const { picker, requests } = await openPicker(page)
		const topic = picker.getByTestId('cn-widget-picker-card-nlSubjectLanding')
		await topic.scrollIntoViewIfNeeded()
		await expect(topic).toContainText('Wonen en verbouwen')
		await expect(topic).toContainText('Besluit omgevingsvergunning dakkapel')
		await expect(topic).not.toContainText(NOT_A_SAMPLE)
		const search = picker.getByTestId('cn-widget-miniature-federatedSearch')
		await search.scrollIntoViewIfNeeded()
		await expect(search).toContainText('Besluit op Woo-verzoek over de sporthal')
		await page.waitForLoadState('domcontentloaded')
		const before = requests.length
		await search
			.locator('form')
			.first()
			.evaluate((form) => (form as HTMLFormElement).requestSubmit())
		await page.waitForTimeout(1_000)
		await page.waitForLoadState('domcontentloaded')
		await expect(search).toContainText('Besluit op Woo-verzoek over de sporthal')
		expect(
			requests.filter((u) => /federation|\/api\/themes\//i.test(u)),
			'requests a sample must not make',
		).toEqual([])
		expect(
			requests.slice(before).filter((u) => /federation/i.test(u)),
			'a submitted sample must not search',
		).toEqual([])
	})

	// @e2e portal-page-designer::the-search-in-publications-shows-sample-results
	test('the search-in-publications card lists two sample publications without asking the federation', async ({
		page,
	}) => {
		const { picker, requests } = await openPicker(page)
		const card = picker.getByTestId('cn-widget-picker-card-federatedSearch')
		await card.scrollIntoViewIfNeeded()
		await expect(card).toBeVisible()
		await expect(card).toContainText('2 resultaten')
		await expect(card).toContainText('Besluit op Woo-verzoek over de sporthal')
		await expect(card).toContainText('Raadsvoorstel begroting 2027')
		// The miniature is a picture inside a button, so its links are not
		// links to assistive tech: count them by their text.
		await expect(card.getByText(/^Lees meer over /)).toHaveCount(2)
		await expect(card).not.toContainText(NOT_A_SAMPLE)
		// Let a lazy miniature finish what it would load, then check the wire.
		await page.waitForLoadState('domcontentloaded')
		expect(
			requests.filter((u) =>
				/federat|\/api\/publications|\/api\/search/i.test(u),
			),
			'requests a sample must not make',
		).toEqual([])
	})

	// @e2e portal-page-designer::a-publications-page-shows-a-sample-publication
	test('the publication card shows the sample publication\'s title, not "not found"', async ({
		page,
	}) => {
		const { picker } = await openPicker(page)
		const card = picker.getByTestId('cn-widget-picker-card-publicationDetail')
		await card.scrollIntoViewIfNeeded()
		await expect(card).toBeVisible()
		await expect(
			card
				.getByText('Besluit op Woo-verzoek over de sporthal', {
					exact: true,
				})
				.first(),
		).toBeVisible()
		await expect(card).not.toContainText(NOT_A_SAMPLE)
	})

	// @e2e portal-page-designer::a-layout-widget-draws-its-sample
	test('the tabs, expandable text, site menu, shared block and contributions cards draw their samples', async ({
		page,
	}) => {
		const { picker } = await openPicker(page)
		// What each miniature draws, from its sample (portalWidgetEntries.js).
		const samples: Record<string, string[]> = {
			nlAccordion: ['Hoe lang duurt het?', 'Binnen vijf werkdagen.'],
			siteNavigation: ['Afval', 'Ophaaldagen', 'Grofvuil'],
			sharedBlock: [
				'Openingstijden',
				'Maandag tot en met vrijdag van 9.00 tot 17.00 uur.',
			],
			contributions: ['Regel het bij ons', 'Mijn zaken'],
			nlTabs: ['Particulier', 'Voor inwoners.'],
		}
		for (const [key, words] of Object.entries(samples)) {
			const card = picker.getByTestId(`cn-widget-picker-card-${key}`)
			await card.scrollIntoViewIfNeeded()
			await expect(card, `${key} has a card`).toBeVisible()
			for (const word of words) {
				await expect(card, `${key} draws its sample`).toContainText(word)
			}
			await expect(card).not.toContainText(NOT_A_SAMPLE)
			// Not a blank frame: the miniature draws text of its own above the
			// card's name and description.
			const lines = (await card.innerText())
				.split('\n')
				.map((l) => l.trim())
				.filter((l) => l !== '')
			expect(
				lines.length,
				`${key}'s miniature is not blank: ${JSON.stringify(lines)}`,
			).toBeGreaterThan(3)
		}
	})
	// @e2e portal-page-designer::a-form-intake-report-or-list-block-draws-its-sample
	test('the assistant card is offered, with its sample, when the portal offers the assistant', async ({
		page,
	}) => {
		// The designer reads the portal's site answer; hermiq is not part of
		// this stack, so its `assistantEnabled` is stubbed on, the rest is real.
		await page.route('**/apps/portaliq/api/content/site*', async (route) => {
			const response = await route.fetch()
			const body = await response.json()
			await route.fulfill({
				response,
				json: { ...body, assistantEnabled: true },
			})
		})
		const { picker } = await openPicker(page)
		const card = picker.getByTestId('cn-widget-picker-card-assistant')
		await card.scrollIntoViewIfNeeded()
		await expect(card, 'assistant has a card').toBeVisible()
		const miniature = card.getByTestId('cn-widget-miniature-assistant')
		await expect(miniature).toHaveAttribute('data-state', 'ready')
		await expect(miniature).toContainText(
			'Grofvuil halen we op afspraak op, meestal binnen twee weken.',
		)
		await expect(miniature).not.toContainText(NOT_A_SAMPLE)
	})

	test('the assistant card is not offered while the portal does not offer the assistant', async ({
		page,
	}) => {
		await page.route('**/apps/portaliq/api/content/site*', async (route) => {
			const response = await route.fetch()
			const body = await response.json()
			await route.fulfill({
				response,
				json: { ...body, assistantEnabled: false },
			})
		})
		const { picker } = await openPicker(page)
		await expect(picker.getByTestId('cn-widget-picker-card-form')).toBeAttached()
		await expect(
			picker.getByTestId('cn-widget-picker-card-assistant'),
		).toHaveCount(0)
	})

	// @e2e portal-page-designer::a-form-intake-report-or-list-block-draws-its-sample
	test('the form, intake, report, list and section cards draw their samples and send nothing, also when submitted', async ({
		page,
	}) => {
		const { picker, requests } = await openPicker(page)
		// What each miniature draws, from its sample (portalWidgetEntries.js).
		// The assistant is left out here: its card is offered only while the
		// portal offers the assistant (the next test).
		const samples: Record<string, string[]> = {
			form: ['Naam', 'E-mailadres', 'Uw bericht', 'Versturen'],
			intakeCatalogue: [
				'Aanvragen en meldingen',
				'Wonen',
				'Parkeervergunning',
				'Extra container',
				'Ondernemen',
				'Terrasvergunning',
			],
			intakeForm: [
				'Extra container aanvragen',
				'Adres',
				'Soort container',
				'Toelichting',
			],
			intakeStatus: ['AV-2026-0142'],
			contactForm: [
				'Stel uw vraag, wij antwoorden binnen vijf werkdagen.',
				'Onderwerp',
				'Uw vraag',
			],
			publicRecords: [
				'Overzichten',
				'Stemmingen 2026',
				'24 stemmingen',
				'Ingekomen stukken',
				'Moties en amendementen',
			],
			report: [
				'Zag u iets dat niet in orde is? Meld het hier, ook zonder account.',
				'U krijgt een code om uw melding te volgen.',
				'Wij reageren binnen tien werkdagen.',
			],
			reportThread: [
				'Lantaarnpaal brandt niet',
				'In behandeling',
				'De lantaarnpaal brandt al een week niet.',
				'Dank u. Een monteur komt deze week langs.',
			],
			section: [
				'Over de gemeente',
				'Een band over de hele breedte, met een kop en een korte tekst.',
			],
		}
		for (const [key, words] of Object.entries(samples)) {
			const card = picker.getByTestId(`cn-widget-picker-card-${key}`)
			await card.scrollIntoViewIfNeeded()
			await expect(card, `${key} has a card`).toBeVisible()
			const miniature = card.getByTestId(`cn-widget-miniature-${key}`)
			// The miniature draws the widget, not the card's icon.
			await expect(miniature, `${key} draws a miniature`).toHaveAttribute(
				'data-state',
				'ready',
			)
			for (const word of words) {
				await expect(miniature, `${key} draws its sample`).toContainText(
					word,
				)
			}
			await expect(miniature).not.toContainText(NOT_A_SAMPLE)
		}
		await page.waitForLoadState('domcontentloaded')

		// Submit every form these miniatures draw. The miniature is inert to the
		// pointer, so submit it the way a script would; a sample must still
		// read, store, report or send nothing.
		const before = requests.length
		const miniatures = Object.keys(samples)
			.map((key) => `[data-testid="cn-widget-miniature-${key}"] form`)
			.join(', ')
		const submitted = await picker.locator(miniatures).evaluateAll((forms) => {
			for (const form of forms as HTMLFormElement[]) {
				form.requestSubmit()
			}
			return forms.length
		})
		expect(submitted, 'miniature forms submitted').toBeGreaterThanOrEqual(6)
		await page.waitForTimeout(1_000)
		await page.waitForLoadState('domcontentloaded')
		const sent = requests
			.slice(before)
			.filter((u) => !/\.(js|mjs|css|svg|png|woff2?)(\?|$)/.test(u))
		expect(sent, 'requests a submitted sample must not make').toEqual([])
		expect(
			requests.filter((u) =>
				/\/api\/(intake|forms?|reports?|contact|submissions?|records)\b/i.test(
					u,
				),
			),
			'reads a sample must not make',
		).toEqual([])
		// No miniature turned into a sent or failed state.
		for (const key of Object.keys(samples)) {
			await expect(
				picker.getByTestId(`cn-widget-miniature-${key}`),
			).not.toContainText(
				/verzonden|is sent|has been sent|could not be sent|kon niet worden verzonden/i,
			)
		}
	})

	// @e2e portal-page-designer::a-widget-that-reads-its-data-draws-a-sample-instead
	test('the language choice, publication counts and start tiles cards draw their samples without a request', async ({
		page,
	}) => {
		const { picker, requests } = await openPicker(page)
		const samples: Record<string, string[]> = {
			nlLanguageNav: ['Nederlands', 'English'],
			nlPortalCounts: [
				'Openbare informatie',
				'128',
				'Besluiten',
				'46',
				'Rapporten',
				'312',
				'Vergaderstukken',
				'9',
				'Convenanten',
			],
			nlStartTiles: [
				'Waar ben je naar op zoek?',
				'Parkeervergunning aanvragen',
				'Verhuizing doorgeven',
				'Afvalpas aanvragen',
			],
		}
		for (const [key, words] of Object.entries(samples)) {
			const card = picker.getByTestId(`cn-widget-picker-card-${key}`)
			await card.scrollIntoViewIfNeeded()
			await expect(card, `${key} has a card`).toBeVisible()
			const miniature = card.getByTestId(`cn-widget-miniature-${key}`)
			await expect(miniature, `${key} draws a miniature`).toHaveAttribute(
				'data-state',
				'ready',
			)
			for (const word of words) {
				await expect(miniature, `${key} draws its sample`).toContainText(
					word,
				)
			}
			// Never an empty state.
			await expect(miniature).not.toContainText(NOT_A_SAMPLE)
			await expect(miniature).not.toContainText(
				/nog niets|nothing yet|no tiles|geen tegels|geen publicaties|no publications/i,
			)
		}
		await page.waitForLoadState('domcontentloaded')
		// The counts read the federation search, the tiles the content API, the language
		// choice the portal's locales: none of them asks.
		expect(
			requests.filter((u) =>
				/federation\/publications|start-tiles|locales|languages/i.test(u),
			),
			'requests a sample must not make',
		).toEqual([])
	})
})
