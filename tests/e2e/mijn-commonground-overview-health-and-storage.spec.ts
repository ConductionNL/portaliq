/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Sanne's overview in Mijn commonground (client-environment-status): the
 * greeting says whether everything works, the health tiles show each
 * service's state, the storage line warns when the environment is almost
 * full, and nothing reads as working when the health source does not answer.
 *
 * What is real: the mijn-commonground example site (tests/e2e/ci-seed.sh), so
 * the greeting, its heading state and the overview's blocks come normalised
 * from the server. What is routed, because stackiq and shillinq are not on the
 * test instance: their contributions and the collections the overview reads,
 * in the shapes the portal's own routes answer.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-commonground-overview-health-and-storage
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-health-of-each-service-and-when-it-was-last-checked-req-ces-003
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-block-without-an-answering-source-says-so-req-ces-011
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	timezoneId: 'Europe/Amsterdam',
	serviceWorkers: 'block',
})

const ENVIRONMENT = 'env-noorderwaard'
const CHECKED_AT = '2026-12-07T09:12:00+01:00'
const TB = 1_000_000_000_000

const CHECKS = {
	id: 'clientEnvironmentChecks',
	register: 'stackiq',
	schema: 'environmentCheck',
	label: 'Service checks',
	listable: true,
	fieldConfigs: {
		service: {
			label: 'Dienst',
			valueLabels: { workplace: 'Werkplek', mail: 'Mail', backup: 'Back-up' },
		},
		state: {
			label: 'Status',
			valueLabels: {
				ok: 'Werkt',
				warning: 'Vraagt aandacht',
				failed: 'Werkt niet',
			},
		},
	},
}
const ENVIRONMENTS = {
	id: 'clientEnvironments',
	register: 'stackiq',
	schema: 'clientEnvironment',
	label: 'My environments',
	listable: true,
}
const SUBSCRIPTIONS = {
	id: 'subscriptions',
	register: 'shillinq',
	schema: 'RecurringInvoiceProfile',
	label: 'My subscriptions',
	listable: true,
}

/**
 * One service check of Noorderwaard's environment.
 *
 * @param service The service.
 * @param state Its state.
 * @param text Its text.
 * @return The row.
 */
function check(
	service: string,
	state: string,
	text: string,
): Record<string, unknown> {
	return {
		id: `check-${service}`,
		environment: ENVIRONMENT,
		service,
		state,
		text,
		checkedAt: CHECKED_AT,
		expectedIntervalMinutes: 5,
	}
}

const ALL_PASS = [
	check('workplace', 'ok', 'Bereikbaar in 120 ms'),
	check('mail', 'ok', 'Mail komt aan'),
	check('backup', 'ok', 'Back-up van vannacht gelukt'),
]

interface Setup {
	/** The check rows, or null for a health source that does not answer. */
	checks?: Array<Record<string, unknown>> | null
	/** Storage in use, in bytes. */
	storageUsed?: number
	/** Users on the environment. */
	users?: number
	/** Seats the active subscription covers. */
	seats?: number
}

/**
 * Sign Sanne in on Mijn commonground and open the overview.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param setup What the routed sources answer.
 */
async function openOverview(
	page: Page,
	request: APIRequestContext,
	setup: Setup = {},
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-commonground-home-${Date.now()}`,
		'client',
		'conduction',
	)
	await seedSiteSession(page, token)
	await page.clock.install({ time: new Date(2026, 11, 7, 9, 15, 0) })

	await page.route('**/portal/api/contributions', (route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'stackiq',
						collections: [CHECKS, ENVIRONMENTS],
						actions: [],
						pages: [],
					},
					{
						app: 'shillinq',
						collections: [SUBSCRIPTIONS],
						actions: [],
						pages: [],
					},
				],
			},
		}),
	)
	await page.route(
		'**/portal/api/collections/stackiq/environmentCheck?*',
		(route) =>
			setup.checks === null
				? route.fulfill({
						status: 503,
						json: { error: 'The source does not answer.' },
					})
				: route.fulfill({ json: { objects: setup.checks ?? ALL_PASS } }),
	)
	await page.route(
		'**/portal/api/collections/stackiq/clientEnvironment?*',
		(route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: ENVIRONMENT,
							host: 'noorderwaard.commonground.nu',
							status: 'active',
							subscription: 'sub-noorderwaard',
							storageUsedBytes: setup.storageUsed ?? 0.5 * TB,
							usersTotal: setup.users ?? 40,
						},
					],
				},
			}),
	)
	await page.route(
		'**/portal/api/collections/shillinq/RecurringInvoiceProfile?*',
		(route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 'sub-noorderwaard',
							status: 'active',
							contractedStorageBytes: 2 * TB,
							contractedSeats: setup.seats ?? 50,
						},
					],
				},
			}),
	)

	await page.goto(
		`${SITE_PATH}?portal=mijn-commonground&route=${encodeURIComponent('/mijn')}`,
	)
	await expect(page.getByTestId('mijn-greeting')).toBeVisible()
}

test.describe("the health of Noorderwaard's environment", () => {
	test('Everything works', async ({ page, request }) => {
		// @e2e client-environment-status::everything-works
		await openOverview(page, request)
		await expect(page.getByTestId('site-account-title')).toContainText(
			'alles werkt',
		)
		for (const [service, text] of [
			['Werkplek', 'Bereikbaar in 120 ms'],
			['Mail', 'Mail komt aan'],
			['Back-up', 'Back-up van vannacht gelukt'],
		]) {
			const tile = page
				.locator('main')
				.getByText(service, { exact: true })
				.first()
			await expect(tile).toBeVisible()
			await expect(page.locator('main').getByText(text)).toBeVisible()
		}
		await expect(page.locator('main').getByText('Werkt niet')).toHaveCount(0)
	})

	test('One service fails', async ({ page, request }) => {
		// @e2e client-environment-status::one-service-fails
		await openOverview(page, request, {
			checks: [
				check('workplace', 'ok', 'Bereikbaar in 120 ms'),
				check('mail', 'failed', 'Mail komt niet aan'),
				check('backup', 'ok', 'Back-up van vannacht gelukt'),
			],
		})
		await expect(page.getByTestId('site-account-title')).toContainText(
			'niet alles werkt',
		)
		await expect(
			page.locator('main').getByText('Mail komt niet aan'),
		).toBeVisible()
		await expect(
			page.locator('main').getByText('Werkt niet').first(),
		).toBeVisible()
	})

	test('Monitoring does not answer', async ({ page, request }) => {
		// @e2e client-environment-status::monitoring-does-not-answer
		await openOverview(page, request, { checks: null })
		await expect(page.getByTestId('site-account-title')).not.toContainText(
			'alles werkt',
		)
		await expect(
			page.locator('main').getByText('Werkt', { exact: true }),
		).toHaveCount(0)
		await expect(
			page.locator('main').getByText('Bereikbaar in 120 ms'),
		).toHaveCount(0)
	})
})

test.describe('the storage of the environment', () => {
	test('Storage is almost full', async ({ page, request }) => {
		// @e2e client-environment-status::storage-is-almost-full
		await openOverview(page, request, { storageUsed: 1.84 * TB })
		// The wrapper (GridFreeWidget) gives the widget's root its own test id,
		// so the block is found by its rows; the extend link is the heading's.
		const usage = page
			.getByTestId('mijn-home-declared-widget')
			.filter({ has: page.getByTestId('nl-own-usage-row') })
		const storage = usage
			.getByTestId('nl-own-usage-row')
			.filter({ hasText: 'Opslag' })
		await expect(storage).toContainText('92%')
		await expect(storage).toHaveClass(/pq-usage__row--warning/)
		await expect(
			usage.getByRole('link', { name: 'Uitbreiden' }),
		).toHaveAttribute('href', /bestellen/)
	})
})

test.describe('the figures read against the subscription', () => {
	test('Storage measured against the contracted storage', async ({
		page,
		request,
	}) => {
		// @e2e site-mijn-omgeving::storage-measured-against-the-contracted-storage
		await openOverview(page, request, { storageUsed: 1.84 * TB })
		const storage = page.locator(
			'[data-testid="mijn-figure"][data-figure="storage"]',
		)
		await expect(storage).toContainText('92%')
		await expect(storage).toContainText('van 2 TB opslag in gebruik')
		const chip = storage.getByTestId('mijn-figure-state')
		await expect(chip).toHaveText('Bijna vol')
		await expect(chip).toHaveClass(/pq-figures__state--warn/)
	})

	test('Seats left', async ({ page, request }) => {
		// @e2e site-mijn-omgeving::seats-left
		await openOverview(page, request, { users: 412, seats: 420 })
		const users = page.locator(
			'[data-testid="mijn-figure"][data-figure="users"]',
		)
		await expect(users).toContainText('8 licenties vrij')
	})
})
