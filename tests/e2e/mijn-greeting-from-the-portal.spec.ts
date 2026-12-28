/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The overview's greeting as a portal words it (portal-contribution-contract):
 * the buttons beside it (REQ-GA-001), the line under it (REQ-GL-002) in the
 * page language (REQ-GL-003) with values in bold, the organisation button,
 * the greeting without a comma and the date in lower case, and the card with
 * the signed-in company's facts (REQ-EXS-KVK-002).
 *
 * The resident signs in through the portal's dev login (debug mode, see
 * tests/e2e/ci-seed.sh). What the scenarios vary is added to the real answers
 * through page.route, in the shapes the server serves them:
 *
 * - the portal record (`/api/content/site`): `greetingActions`,
 *   `greetingLine(s)`, `greetingLineStrong`, `greetingOrganisation`,
 *   `greetingComma`, `greetingDateCapitalised`, `organisationCard`, the way
 *   lib/Settings/sites/mijn-kvk.json declares them;
 * - the session (`/portal/api/session`): `displayName`, `organisationName`
 *   and `organisationFacts`, the claims SessionController serves from the
 *   account;
 * - the aggregate (`/portal/api/contributions`): one contribution whose home
 *   page opens with a greeting block, so the scenarios do not depend on which
 *   other apps are installed.
 *
 * The clock is fixed on Thursday 3 December 2026, 09:00, the morning the
 * scenarios name.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-greeting-from-the-portal
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-buttons-beside-the-greeting-req-ga-001
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-line-under-the-greeting-req-gl-002
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-greeting-line-and-the-menu-card-follow-the-page-language-req-gl-003
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-show-the-signed-in-companys-facts-on-the-overview-req-exs-kvk-002
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

const AUDIENCE = 'client'
const ORGANISATION = 'dev-org'

const COMPANY = 'Bakkerij De Gouden Korst'
const KVK_NUMBER = '90412736'

/** The KVK line, as lib/Settings/sites/mijn-kvk.json words it. */
const LINE = 'Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}.'
const LINE_EN = 'You are logged in for {organisationName}, KVK number {kvkNumber}.'

/** The ministry's two buttons (REQ-GA-001). */
const MINISTRY_ACTIONS = [
	{
		label: 'Iets aanvragen of melden',
		route: '/woo-verzoek-indienen',
		labels: { en: 'Request or report something' },
	},
	{ label: 'Uw gegevens bekijken', route: '/mijn/details' },
]

/** Fenna's company card, as mijn-kvk declares it (in the main column). */
const ORGANISATION_CARD = {
	title: 'Je organisatie',
	titles: { en: 'Your organisation' },
	rows: [
		{ label: 'Naam', labels: { en: 'Name' }, fact: 'organisationName' },
		{ label: 'KVK-nummer', labels: { en: 'KVK number' }, fact: 'kvkNumber' },
		{ label: 'Rechtsvorm', labels: { en: 'Legal form' }, fact: 'legalForm' },
	],
}

interface Setup {
	/** Keys added to the portal record. */
	portal?: Record<string, unknown>
	/** Keys added to the session. */
	session?: Record<string, unknown>
	/** The greeting block on the home page. */
	greeting?: Record<string, unknown>
	/** More blocks on the home page, after the greeting. */
	blocks?: Array<Record<string, unknown>>
	/** The page language, '' for the portal's own. */
	lang?: string
}

/**
 * Sign a resident in and open /mijn with what the scenario varies.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param setup What the scenario varies.
 * @return Nothing.
 */
async function openOverview(
	page: Page,
	request: Parameters<typeof devLogin>[0],
	setup: Setup = {},
): Promise<void> {
	const stamp = Date.now()
	const token = await devLogin(
		request,
		`subject-greeting-${stamp}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await page.clock.install({ time: new Date(2026, 11, 3, 9, 0, 0) })

	await page.route('**/api/content/site*', async (route) => {
		const response = await route.fetch()
		const json = await response.json()
		const locales = Array.from(
			new Set([...(json.locales || ['nl']), 'nl', 'en']),
		)
		await route.fulfill({
			response,
			json: { ...json, locales, ...(setup.portal || {}) },
		})
	})
	await page.route('**/portal/api/session', async (route) => {
		if (route.request().method() !== 'GET') {
			await route.fallback()
			return
		}
		const response = await route.fetch()
		const json = response.ok() ? await response.json() : {}
		await route.fulfill({
			response,
			json: {
				...json,
				displayName: 'Fenna Jansen',
				...(setup.session || {}),
			},
		})
	})
	await page.route('**/portal/api/contributions', async (route) => {
		await route.fulfill({
			status: 200,
			contentType: 'application/json',
			body: JSON.stringify({
				contributions: [
					{
						app: 'portaliq',
						collections: [],
						actions: [],
						pages: [
							{
								id: `overzicht-${stamp}`,
								label: 'Overzicht',
								icon: 'HomeOutline',
								home: true,
								blocks: [
									{
										type: 'greeting',
										showDate: true,
										...(setup.greeting || {}),
									},
									...(setup.blocks || []),
								],
							},
							{
								id: 'details',
								label: 'Uw gegevens',
								blocks: [],
							},
						],
					},
				],
			}),
		})
	})

	const address = siteAddress('/mijn')
	await page.goto(setup.lang ? `${address}&lang=${setup.lang}` : address)
	await expect(page.getByTestId('mijn-greeting')).toBeVisible()
}

/** The session of Fenna, signed in for her bakery. */
const FENNA = {
	organisationName: COMPANY,
	organisationFacts: { kvkNumber: KVK_NUMBER },
}

test.describe('the greeting a portal words', () => {
	test('the portal places two buttons beside the greeting', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministry-overview
		await openOverview(page, request, {
			portal: { greetingActions: MINISTRY_ACTIONS },
			session: { displayName: 'Esther van Dam' },
		})
		const buttons = page.getByTestId('mijn-greeting-portal-action')
		await expect(buttons).toHaveCount(2)
		await expect(buttons.nth(0)).toHaveText('Iets aanvragen of melden')
		await expect(buttons.nth(0)).toHaveClass(/utrecht-button--primary-action/)
		await expect(buttons.nth(1)).toHaveText('Uw gegevens bekijken')
		await expect(buttons.nth(1)).toHaveClass(/utrecht-button--secondary-action/)
		await expect(page.getByTestId('mijn-greeting-action')).toHaveCount(0)
		await expect(page.getByTestId('site-account-title')).toHaveText(
			'Goedemorgen, Esther',
		)
	})

	test('in English the button takes its English label', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::in-english
		await openOverview(page, request, {
			portal: { greetingActions: MINISTRY_ACTIONS },
			lang: 'en',
		})
		const buttons = page.getByTestId('mijn-greeting-portal-action')
		await expect(buttons.nth(0)).toHaveText('Request or report something')
		// The second entry has no English label: its own label stays.
		await expect(buttons.nth(1)).toHaveText('Uw gegevens bekijken')
	})

	test("the greeting block's own action wins over the portal's buttons", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-blocks-own-action-wins
		await openOverview(page, request, {
			portal: { greetingActions: MINISTRY_ACTIONS },
			greeting: { label: 'Melding maken', page: 'details' },
		})
		await expect(page.getByTestId('mijn-greeting-action')).toHaveText(
			'Melding maken',
		)
		await expect(page.getByTestId('mijn-greeting-actions')).toHaveCount(0)
		await expect(page.getByTestId('mijn-greeting-portal-action')).toHaveCount(0)
	})

	test('a portal without buttons, line or keys draws the greeting as before', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-portal-without-buttons
		// @e2e portal-contribution-contract::a-portal-without-a-line
		// @e2e portal-contribution-contract::a-portal-without-the-greeting-keys-is-unchanged
		// @e2e portal-contribution-contract::a-portal-without-the-greeting-wording-keys-is-unchanged
		// @e2e portal-contribution-contract::without-the-key-nothing-is-added
		await openOverview(page, request, { session: FENNA })
		await expect(page.getByTestId('site-account-title')).toHaveText(
			'Goedemorgen, Fenna',
		)
		const date = page.locator('.pq-greeting__date')
		await expect(date).toHaveText(/^Donderdag 3 december 2026$/)
		await expect(page.getByTestId('mijn-greeting-actions')).toHaveCount(0)
		await expect(page.getByTestId('mijn-greeting-line')).toHaveCount(0)
		await expect(page.getByTestId('mijn-greeting-organisation')).toHaveCount(0)
	})

	test('Mijn KVK greets without a comma and writes the date in lower case', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijn-kvk-greets-without-a-comma
		await openOverview(page, request, {
			portal: { greetingComma: false, greetingDateCapitalised: false },
			session: FENNA,
		})
		await expect(page.getByTestId('site-account-title')).toHaveText(
			'Goedemorgen Fenna',
		)
		await expect(page.locator('.pq-greeting__date')).toHaveText(
			'donderdag 3 december 2026',
		)
	})
})

test.describe('the line under the greeting', () => {
	test('the business overview names the company and its KVK number', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-business-overview
		// @e2e portal-contribution-contract::a-portal-without-the-key-keeps-a-plain-line
		await openOverview(page, request, {
			portal: { greetingLine: LINE },
			session: FENNA,
		})
		const line = page.getByTestId('mijn-greeting-line')
		await expect(line).toHaveText(
			`Je bent ingelogd voor ${COMPANY}, KVK-nummer ${KVK_NUMBER}.`,
		)
		await expect(line.locator('strong')).toHaveCount(0)
	})

	test('a value missing shows no line', async ({ page, request }) => {
		// @e2e portal-contribution-contract::a-value-missing
		await openOverview(page, request, {
			portal: { greetingLine: LINE },
			session: { organisationName: COMPANY, organisationFacts: {} },
		})
		await expect(page.getByTestId('site-account-title')).toHaveText(
			'Goedemorgen, Fenna',
		)
		await expect(page.getByTestId('mijn-greeting-line')).toHaveCount(0)
	})

	test('Mijn KVK sets the company name in bold', async ({ page, request }) => {
		// @e2e portal-contribution-contract::mijn-kvk-sets-the-company-name-in-bold
		await openOverview(page, request, {
			portal: { greetingLine: LINE, greetingLineStrong: ['organisationName'] },
			session: FENNA,
		})
		const line = page.getByTestId('mijn-greeting-line')
		await expect(line).toHaveText(
			`Je bent ingelogd voor ${COMPANY}, KVK-nummer ${KVK_NUMBER}.`,
		)
		const bold = line.locator('strong')
		await expect(bold).toHaveCount(1)
		await expect(bold).toHaveText(COMPANY)
		// Bolder than the rest of the line.
		const weightOf = (node: Element) => Number(getComputedStyle(node).fontWeight)
		expect(await bold.evaluate(weightOf)).toBeGreaterThan(
			await line.evaluate(weightOf),
		)
	})

	test('the English page reads the English line', async ({ page, request }) => {
		// @e2e portal-contribution-contract::the-english-page
		await openOverview(page, request, {
			portal: {
				greetingLine: LINE,
				greetingLines: { en: LINE_EN },
				organisationCard: ORGANISATION_CARD,
			},
			session: FENNA,
			lang: 'en',
		})
		await expect(page.getByTestId('mijn-greeting-line')).toHaveText(
			`You are logged in for ${COMPANY}, KVK number ${KVK_NUMBER}.`,
		)
		// The company card reads in English too (REQ-EXS-KVK-002).
		const card = page.getByTestId('mijn-home-organisation')
		await expect(card).toContainText('Your organisation')
		await expect(card).toContainText('Name')
		await expect(card).toContainText('KVK number')
	})

	test('a language without its own line reads the Dutch line', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-language-without-its-own-line
		await openOverview(page, request, {
			portal: { greetingLine: LINE, greetingLines: { en: LINE_EN } },
			session: FENNA,
		})
		await expect(page.getByTestId('mijn-greeting-line')).toHaveText(
			`Je bent ingelogd voor ${COMPANY}, KVK-nummer ${KVK_NUMBER}.`,
		)
	})
})

test.describe('the signed-in company on the overview', () => {
	test("Mijn KVK names Fenna's company and the button opens her details", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijn-kvk-names-fennas-company
		await openOverview(page, request, {
			portal: {
				greetingLine: LINE,
				greetingOrganisation: {
					label: 'Organisatie: {organisationName}, eigenaar',
					route: '/mijn/details',
				},
			},
			session: FENNA,
		})
		const button = page.getByTestId('mijn-greeting-organisation')
		await expect(button).toHaveText(`Organisatie: ${COMPANY}, eigenaar`)
		// It stands under the line.
		const lineBox = await page.getByTestId('mijn-greeting-line').boundingBox()
		const buttonBox = await button.boundingBox()
		expect(buttonBox!.y).toBeGreaterThanOrEqual(lineBox!.y + lineBox!.height - 1)
		await button.click()
		await expect(page).toHaveURL(/route=%2Fmijn%2Fdetails|\/mijn\/details/)
	})

	test("Fenna's overview shows her company without an empty legal form row", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-overview-shows-her-company
		await openOverview(page, request, {
			portal: { organisationCard: ORGANISATION_CARD },
			session: FENNA,
		})
		const card = page.getByTestId('mijn-home-organisation')
		await expect(card).toBeVisible()
		await expect(card).toContainText('Je organisatie')
		await expect(card).toContainText('Naam')
		await expect(card).toContainText(COMPANY)
		await expect(card).toContainText('KVK-nummer')
		await expect(card).toContainText(KVK_NUMBER)
		await expect(card).not.toContainText('Rechtsvorm')
		await expect(card.getByTestId('mijn-home-organisation-fact')).toHaveCount(2)
	})

	test('a resident who signs in for no company sees no company card', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-resident-who-signs-in-for-no-company
		await openOverview(page, request, {
			portal: { organisationCard: ORGANISATION_CARD },
			session: { organisationName: '', organisationFacts: {} },
		})
		await expect(page.getByTestId('site-account-title')).toHaveText(
			'Goedemorgen, Fenna',
		)
		await expect(page.getByTestId('mijn-home-organisation')).toHaveCount(0)
		await expect(page.getByText('Je organisatie')).toHaveCount(0)
	})
})

/** Mijn KVK's facts check, two of its rows (lib/Settings/sites/mijn-kvk.json). */
const FACTS_CHECK = {
	title: 'Klopt je inschrijving nog?',
	intro: 'Wat in het Handelsregister staat, geldt.',
	link: { label: 'Al je gegevens', route: '/mijn/details' },
	rows: [
		{
			label: 'Vestiging',
			fact: 'address',
			change: { label: 'Wijzigen', route: '/verhuizing-doorgeven' },
		},
		{
			label: 'Handelsnamen',
			fact: 'tradeNames',
			change: { label: 'Wijzigen', route: '/verhuizing-doorgeven' },
		},
	],
}

/** Mijn KVK's side column blocks. */
const SAFETY_NOTE = {
	title: 'Zo herken je KVK',
	tone: 'tint',
	icon: 'ShieldCheck',
	text: 'KVK stuurt nooit een link in een e-mail.',
	link: { label: 'Hoe je oplichting herkent', route: '/' },
}
const HELP_NOTE = {
	title: 'Hulp nodig?',
	text: 'Bel het KVK Adviesteam op 088 585 22 22 (voorbeeldnummer).',
	link: { label: 'Vraag stellen bij je zaak', route: '/mijn/cases' },
}

/** Fenna, with her establishment's address among the facts. */
const FENNA_WITH_ADDRESS = {
	organisationName: COMPANY,
	organisationFacts: {
		kvkNumber: KVK_NUMBER,
		address: 'Marktplein 4, Amersfoort',
	},
}

test.describe('the overview closes with a facts check and a side column', () => {
	test('Mijn KVK asks Fenna to check her registration', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijn-kvk-asks-fenna-to-check-her-registration
		await openOverview(page, request, {
			portal: { factsCheck: FACTS_CHECK },
			session: FENNA_WITH_ADDRESS,
		})
		const check = page.getByTestId('mijn-home-facts-check')
		await expect(check).toContainText('Klopt je inschrijving nog?')
		const rows = check.getByTestId('mijn-home-facts-check-row')
		// The trade names claim has no value: that row is not shown.
		await expect(rows).toHaveCount(1)
		await expect(rows.first()).toContainText('Vestiging')
		await expect(rows.first()).toContainText('Marktplein 4, Amersfoort')
		const change = rows
			.first()
			.getByRole('link', { name: 'Wijzigen: Vestiging' })
		await expect(change).toBeVisible()
		await change.click()
		await expect(page).toHaveURL(
			/route=%2Fverhuizing-doorgeven|\/verhuizing-doorgeven/,
		)
	})

	test('the company card stands in the side column beside the facts check', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-company-card-stands-in-the-side-column
		await page.setViewportSize({ width: 1440, height: 1000 })
		await openOverview(page, request, {
			portal: {
				factsCheck: FACTS_CHECK,
				organisationCard: {
					...ORGANISATION_CARD,
					placement: 'aside',
					link: { label: 'Bekijken', route: '/mijn/details' },
				},
				overviewAside: [SAFETY_NOTE, HELP_NOTE],
			},
			session: FENNA_WITH_ADDRESS,
		})
		const check = page.getByTestId('mijn-home-facts-check')
		const card = page.getByTestId('mijn-home-organisation')
		await expect(card).toContainText('Je organisatie')
		await expect(card.getByRole('link', { name: 'Bekijken' })).toBeVisible()
		const checkBox = await check.boundingBox()
		const cardBox = await card.boundingBox()
		// Right of the facts check.
		expect(cardBox!.x).toBeGreaterThanOrEqual(checkBox!.x + checkBox!.width - 1)
		// Facts stacked label over value.
		const fact = card.getByTestId('mijn-home-organisation-fact').first()
		const term = await fact.locator('dt').boundingBox()
		const value = await fact.locator('dd').boundingBox()
		expect(value!.y).toBeGreaterThanOrEqual(term!.y + term!.height - 1)
		// Under it the tinted safety note and the plain help card with its link.
		const notes = page.getByTestId('mijn-home-aside-block')
		await expect(notes).toHaveCount(2)
		await expect(notes.nth(0)).toContainText('Zo herken je KVK')
		await expect(notes.nth(0)).toHaveClass(/pq-block-note--tint/)
		await expect(notes.nth(1)).toContainText('Hulp nodig?')
		await expect(notes.nth(1)).not.toHaveClass(/pq-block-note--tint/)
		await expect(notes.nth(1)).toHaveClass(/pq-mijn-home__aside-block--plain/)
		await expect(
			notes.nth(1).getByRole('link', { name: 'Vraag stellen bij je zaak' }),
		).toBeVisible()
		expect((await notes.nth(0).boundingBox())!.y).toBeGreaterThan(cardBox!.y)
	})

	test('a company card without placement shows under the overview as a list', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-portal-without-the-overview-close-keys-is-unchanged
		await openOverview(page, request, {
			portal: { organisationCard: ORGANISATION_CARD },
			session: FENNA,
		})
		await expect(page.getByTestId('mijn-home-organisation')).toBeVisible()
		await expect(page.getByTestId('mijn-home-organisation')).not.toHaveClass(
			/--aside/,
		)
		await expect(page.getByTestId('mijn-home-facts-check')).toHaveCount(0)
		await expect(page.getByTestId('mijn-home-aside-block')).toHaveCount(0)
	})

	test("Fenna's safety note carries a shield before its title", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-safety-note
		await openOverview(page, request, {
			portal: { factsCheck: FACTS_CHECK, overviewAside: [SAFETY_NOTE] },
			session: FENNA_WITH_ADDRESS,
		})
		const note = page.getByTestId('mijn-home-aside-block')
		const icon = note.getByTestId('mijn-block-note-icon')
		await expect(icon).toBeVisible()
		const iconBox = await icon.boundingBox()
		expect(Math.round(iconBox!.width)).toBe(22)
		const title = note.locator('.pq-block-note__title')
		await expect(title).toContainText('Zo herken je KVK')
		// The icon stands before the words of the title.
		const words = await title.evaluate((node) => {
			const range = document.createRange()
			const text = Array.from(node.childNodes).find(
				(child) =>
					child.nodeType === Node.TEXT_NODE
					&& child.textContent!.trim() !== '',
			)
			if (!text) {
				return null
			}
			range.selectNodeContents(text)
			const box = range.getBoundingClientRect()
			return { x: box.x }
		})
		expect(words).not.toBeNull()
		expect(words!.x).toBeGreaterThan(iconBox!.x + iconBox!.width)
		// The link follows the text.
		const text = note.getByText('KVK stuurt nooit een link in een e-mail.')
		const link = note.getByRole('link', { name: 'Hoe je oplichting herkent' })
		expect((await link.boundingBox())!.y).toBeGreaterThanOrEqual(
			(await text.boundingBox())!.y,
		)
	})

	test('a name that is not an icon name draws the title without an icon', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-name-that-is-not-an-icon-name
		await openOverview(page, request, {
			portal: {
				factsCheck: FACTS_CHECK,
				overviewAside: [
					{ ...SAFETY_NOTE, icon: '<img src=x onerror=alert(1)>' },
					{ ...HELP_NOTE, icon: ['ShieldCheck'] },
				],
			},
			session: FENNA_WITH_ADDRESS,
		})
		const notes = page.getByTestId('mijn-home-aside-block')
		await expect(notes).toHaveCount(2)
		await expect(notes.nth(0)).toContainText('Zo herken je KVK')
		await expect(page.getByTestId('mijn-block-note-icon')).toHaveCount(0)
		await expect(page.locator('.pq-block-note img')).toHaveCount(0)
	})
})

test.describe('the tiles under the greeting', () => {
	test('a tile says what it does under its label, a tile without a line shows its label only', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-tile-with-a-line
		// @e2e portal-contribution-contract::a-tile-without-a-line
		await openOverview(page, request, {
			session: FENNA,
			blocks: [
				{
					type: 'cta',
					route: '/mijn/cases',
					label: 'Uittreksel bestellen',
					text: 'Een digitaal gewaarmerkt uittreksel van je eigen onderneming.',
					groupHeading: 'Wat wil je regelen',
				},
				{
					type: 'cta',
					route: '/verhuizing-doorgeven',
					label: 'Wijziging doorgeven',
				},
			],
		})
		const section = page.getByTestId('mijn-quick-tiles-section')
		await expect(
			section.getByRole('heading', { name: 'Wat wil je regelen' }),
		).toBeVisible()
		const tiles = section.getByTestId('mijn-quick-tile')
		await expect(tiles).toHaveCount(2)

		const withLine = tiles.nth(0)
		await expect(withLine.locator('.pq-quick-tiles__label')).toHaveText(
			'Uittreksel bestellen',
		)
		const text = withLine.getByTestId('mijn-quick-tile-text')
		await expect(text).toHaveText(
			'Een digitaal gewaarmerkt uittreksel van je eigen onderneming.',
		)
		const labelBox = await withLine
			.locator('.pq-quick-tiles__label')
			.boundingBox()
		expect((await text.boundingBox())!.y).toBeGreaterThanOrEqual(
			labelBox!.y + labelBox!.height - 1,
		)

		const plain = tiles.nth(1)
		await expect(plain.locator('.pq-quick-tiles__label')).toHaveText(
			'Wijziging doorgeven',
		)
		await expect(plain.getByTestId('mijn-quick-tile-text')).toHaveCount(0)
	})
})
