/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Dossiq's folded steps (portal-contribution-contract, a collection may fold
 * a provider's steps into its case page): dossiq's `mijnZaken` declares
 * `steps: {label: "Waar staat uw aanvraag?", provider: caseSteps}`, and the
 * case page's steps block shows the provider's steps under that heading.
 *
 * Everything is real: the Zuiddrecht example site, the dev login, dossiq's
 * contribution (dossiq installed on the test instance), the resident's case,
 * created through the portal's own create route for dossiq's Woo request,
 * and the steps dossiq's `caseSteps` provider answers for it. Nothing is
 * routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test dossiq-case-steps-live
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, PORTAL_API, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

interface Step {
	label: string
	state: string
	description?: string
}

/**
 * File a Woo request for the resident through the portal's create route, as
 * the site's form does, and return the new case's id.
 *
 * @param request The request fixture.
 * @param token The resident's bearer.
 * @return The case id.
 */
async function fileAWooRequest(
	request: APIRequestContext,
	token: string,
): Promise<string> {
	const created = await request.post(
		`${PORTAL_API}/collections/dossiq/case?actionId=startWooVerzoekAlgemeen`,
		{
			headers: {
				Authorization: `Bearer ${token}`,
				Accept: 'application/json',
			},
			data: {
				onderwerp: 'Windparken',
				omschrijving: 'Alle vergunningen voor windparken sinds 2024',
			},
		},
	)
	expect(
		created.status(),
		'dossiq must be installed: the create writes a real case',
	).toBe(200)
	const id = String((await created.json())?.object?.id || '')
	expect(id).not.toBe('')
	return id
}

test.describe("Dossiq's folded steps", () => {
	test('the case page shows the provider\'s steps under "Waar staat uw aanvraag?"', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::dossiqs-folded-steps
		const token = await devLogin(
			request,
			`subject-steps-${Date.now()}`,
			AUDIENCE,
			ORGANISATION,
		)
		const caseId = await fileAWooRequest(request, token)

		// What dossiq's provider answers the site for this case, read on its
		// way through.
		let answer: { label: string; steps: Step[] } | null = null
		await page.route(
			`**/portal/api/collections/dossiq/case/${caseId}/steps*`,
			async (route) => {
				const response = await route.fetch()
				const json = await response.json()
				answer = json
				await route.fulfill({ response, json })
			},
		)

		await seedSiteSession(page, token)
		const params = new URLSearchParams({
			portal: PORTAL,
			route: `/mijn/dossiq/mijnZaken/${caseId}`,
		})
		await page.goto(`${SITE_PATH}?${params.toString()}`)
		await expect.poll(() => answer !== null).toBe(true)
		const steps = answer as unknown as { label: string; steps: Step[] }
		expect(steps.label).toBe('Waar staat uw aanvraag?')
		expect(steps.steps.length).toBeGreaterThan(1)

		const block = page.getByTestId('mijn-steps-block')
		await expect(block).toBeVisible()
		await expect(
			block.getByRole('heading', { name: 'Waar staat uw aanvraag?' }),
		).toBeVisible()

		// The provider's steps, in its order, the current one marked.
		const items = block.getByTestId('mijn-process-steps').locator(':scope > li')
		await expect(items).toHaveCount(steps.steps.length)
		for (const [index, step] of steps.steps.entries()) {
			await expect(items.nth(index)).toContainText(step.label)
			if (step.description) {
				await expect(items.nth(index)).toContainText(step.description)
			}
		}
		const current = steps.steps.findIndex((step) => step.state === 'current')
		expect(current).toBeGreaterThanOrEqual(0)
		await expect(items.nth(current)).toHaveAttribute('aria-current', 'step')
		await expect(block.locator('[aria-current="step"]')).toHaveCount(1)
	})
})
