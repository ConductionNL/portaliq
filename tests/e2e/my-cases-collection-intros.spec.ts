/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The intros of the contributed cases collections on "My cases"
 * (portal-contribution-contract, "A collection MAY carry an intro shown
 * above its list"):
 *
 * - an intro of only spaces is dropped: no empty paragraph above the list;
 * - markup in an intro reads as typed, never as HTML.
 *
 * A non-text intro (`intro: 42`) cannot be stored: the portalPage schema
 * refuses it with a 400, so the register, not the normaliser, keeps it out of
 * a stored contribution.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution (a
 * portalPage stored in OpenRegister, run through the server's normaliser) and
 * "My cases". Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test my-cases-collection-intros
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-carry-an-intro-shown-above-its-list
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const OR_OBJECTS = '/apps/openregister/api/objects/portaliq'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

const STAMP = Date.now()
const SENTENCE = `Hier ziet u al uw lopende zaken ${STAMP}.`
const MARKUP = `<b>Let op ${STAMP}</b>`

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []

/**
 * Create one object through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await request.post(`${OR_OBJECTS}/${schema}`, {
		headers: ADMIN,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister must store the ${schema}: ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	created.push(`${schema}/${(body.id ?? body['@self']?.id) as string}`)
}

/**
 * A cases collection on portalCase with an intro.
 *
 * @param id The collection id.
 * @param intro The declared intro.
 * @return The collection.
 */
function casesCollection(id: string, intro: string): Record<string, unknown> {
	return {
		id: `${id}-${STAMP}`,
		kind: 'cases',
		label: 'Zaken',
		register: 'portaliq',
		schema: 'portalCase',
		scopeField: 'subjectRef',
		intro,
	}
}

test.describe('the intros above My cases', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('a blank intro is dropped and markup reads as typed', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-empty-or-non-text-intro-is-dropped
		// @e2e portal-contribution-contract::markup-in-an-intro-shows-as-typed
		const subjectRef = `subject-intro-${STAMP}`
		await seed(request, 'portalPage', {
			label: `Intro ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				casesCollection('lopend', `  ${SENTENCE}  `),
				casesCollection('leeg', '   '),
				casesCollection('opmaak', MARKUP),
			],
			pages: [
				{
					id: `zaken-${STAMP}`,
					label: `Zaken ${STAMP}`,
					blocks: [{ type: 'cases', collection: `lopend-${STAMP}` }],
				},
			],
		})
		await seed(request, 'portalCase', {
			subjectRef,
			organisation: ORGANISATION,
			reference: `Kapvergunning ${STAMP}`,
		})
		const token = await devLogin(request, subjectRef, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress('/mijn/cases'))

		const intros = page.getByTestId('my-cases-intro')
		await expect(intros.filter({ hasText: SENTENCE })).toHaveText(SENTENCE, {
			timeout: 30_000,
		})
		await expect(page.getByTestId('my-cases-row').first()).toContainText(
			`Kapvergunning ${STAMP}`,
		)

		// Two intros, the sentence and the markup: the blank one left no paragraph.
		await expect(intros).toHaveCount(2)
		for (const text of await intros.allTextContents()) {
			expect(text.trim()).not.toBe('')
		}

		// The markup reads as typed: its tags are text, nothing is bold.
		const markup = intros.filter({ hasText: `Let op ${STAMP}` })
		await expect(markup).toHaveText(MARKUP)
		await expect(markup.locator('b')).toHaveCount(0)
	})
})
