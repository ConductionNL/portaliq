/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An action field may start from the signed-in resident's name or e-mail
 * address (portal-contribution-contract, "An action field may start from the
 * signed-in resident's name or e-mail address"):
 *
 * - on the step "Uw gegevens" the name and e-mail fields show the resident's
 *   own details, and the resident can change them;
 * - a saved draft with another e-mail address wins over the details when the
 *   form is opened again.
 *
 * What is real: a portal account provisioned with a name and a verified
 * e-mail address, the dev sign-in on it, the zuiddrecht site, the contribution
 * (a portalPage stored in OpenRegister, run through the server's normaliser),
 * the resident's details, the draft routes and Mijn zaken. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test stored-action-prefill-from-the-residents-details
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-start-from-the-signed-in-residents-name-or-e-mail-address
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const OR_OBJECTS = '/apps/openregister/api/objects/portaliq'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
	requesttoken: 'x',
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = 'client'

const STAMP = Date.now()
const NAME = `Henk Bakker ${STAMP}`
const EMAIL = `henk.${STAMP}@example.org`
const OTHER_EMAIL = `h.bakker.${STAMP}@example.net`
const ACTION_LABEL = `Woo-verzoek ${STAMP}`
const PAGE_LABEL = `Informatie opvragen ${STAMP}`

const LABELS = {
	reference: 'Waar gaat uw verzoek over?',
	name: 'Uw naam',
	email: 'Uw e-mailadres',
}

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []
/** The provisioned resident. */
let subjectRef = ''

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
 * Store the contribution and provision Henk, once for the file.
 *
 * @param request The request fixture.
 */
async function seedOnce(request: APIRequestContext): Promise<void> {
	if (subjectRef !== '') {
		return
	}
	const provisioned = await request.post('/apps/portaliq/api/accounts/provision', {
		headers: ADMIN,
		data: {
			audience: AUDIENCE,
			organisation: ORGANISATION,
			identityType: 'email',
			identityRef: EMAIL,
			email: EMAIL,
			verifiedEmail: true,
			displayName: NAME,
		},
	})
	expect(
		provisioned.ok(),
		`provisioning must succeed: ${await provisioned.text()}`,
	).toBeTruthy()
	subjectRef = (await provisioned.json()).subjectRef as string

	await seed(request, 'portalPage', {
		label: `Gegevens ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		// Mijn zaken, where the unfinished form is listed.
		collections: [
			{
				id: `zaken-${STAMP}`,
				kind: 'cases',
				label: 'Zaken',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
			},
		],
		actions: [
			{
				id: `woo-${STAMP}`,
				type: 'create',
				label: ACTION_LABEL,
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				subjectField: 'subjectRef',
				fields: ['reference', 'omschrijving', 'toelichting'],
				fieldConfigs: {
					reference: { label: LABELS.reference },
					omschrijving: { label: LABELS.name, prefill: 'name' },
					toelichting: { label: LABELS.email, prefill: 'email' },
				},
				steps: [
					{ id: 'vraag', title: 'Uw vraag', fields: ['reference'] },
					{
						id: 'gegevens',
						title: 'Uw gegevens',
						fields: ['omschrijving', 'toelichting'],
					},
				],
				draft: { retentionDays: 30 },
				submitLabel: 'Verzoek versturen',
			},
		],
		pages: [
			{
				id: `woo-${STAMP}`,
				label: PAGE_LABEL,
				blocks: [{ type: 'action', action: `woo-${STAMP}` }],
			},
		],
	})
}

/**
 * Sign Henk in and open the form from the resident menu.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return The form.
 */
async function openForm(page: Page, request: APIRequestContext): Promise<Locator> {
	await seedOnce(request)
	const token = await devLogin(request, subjectRef, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: PAGE_LABEL })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
	const form = page.getByTestId('schema-form')
	await expect(form).toBeVisible({ timeout: 30_000 })
	return form
}

/**
 * Answer the first step and go on to "Uw gegevens".
 *
 * @param form The form.
 */
async function toDetails(form: Locator): Promise<void> {
	await form.getByLabel(LABELS.reference).fill(`Windparken ${STAMP}`)
	await form.getByTestId('schema-form-next').click()
	await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
		/^Stap 2 van 3: uw gegevens$/,
	)
}

test.describe("fields that start from the resident's details", () => {
	test.describe.configure({ mode: 'serial' })

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test("the name and e-mail fields show the resident's own, and can be changed", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-woo-request-knows-who-is-asking
		const form = await openForm(page, request)
		await toDetails(form)

		await expect(form.getByLabel(LABELS.name)).toHaveValue(NAME, {
			timeout: 30_000,
		})
		await expect(form.getByLabel(LABELS.email)).toHaveValue(EMAIL)

		await form.getByLabel(LABELS.name).fill('H. Bakker')
		await expect(form.getByLabel(LABELS.name)).toHaveValue('H. Bakker')
	})

	test('a saved draft with another e-mail address wins over the details', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-saved-draft-wins
		let form = await openForm(page, request)
		await toDetails(form)
		await expect(form.getByLabel(LABELS.email)).toHaveValue(EMAIL, {
			timeout: 30_000,
		})
		await form.getByLabel(LABELS.email).fill(OTHER_EMAIL)
		await form.getByTestId('schema-form-save-draft').click()
		await page.getByTestId('form-save-draft-save').click()
		await expect(page.getByTestId('schema-form')).toHaveCount(0, {
			timeout: 30_000,
		})

		// Opened again from Mijn zaken and continued.
		await page.goto(siteAddress('/mijn/zaken'))
		const unfinished = page
			.getByTestId('unfinished-form')
			.filter({ hasText: ACTION_LABEL })
		await expect(unfinished).toBeVisible({ timeout: 30_000 })
		await unfinished.getByTestId('unfinished-form-open').click()
		await page.getByTestId('form-resume-draft-resume').click({ timeout: 30_000 })
		form = page.getByTestId('schema-form')

		// Every answer is there, so the form reopens on its review: the e-mail
		// address it reads back is the draft's, not the details'.
		const heading = form.getByTestId('schema-form-step-heading')
		await expect(heading).toHaveText('Stap 3 van 3: controleren en versturen', {
			timeout: 30_000,
		})
		await expect(form.getByTestId('review-answer-toelichting')).toContainText(
			OTHER_EMAIL,
		)
		await expect(
			form.getByTestId('review-answer-toelichting'),
		).not.toContainText(EMAIL)
		await expect(form.getByTestId('review-answer-omschrijving')).toContainText(
			NAME,
		)

		// One step back, the field itself holds it too.
		await form
			.getByRole('button', { name: /vorige|terug/i })
			.first()
			.click()
		await expect(heading).toHaveText(/uw gegevens$/)
		await expect(form.getByLabel(LABELS.email)).toHaveValue(OTHER_EMAIL)
	})
})
