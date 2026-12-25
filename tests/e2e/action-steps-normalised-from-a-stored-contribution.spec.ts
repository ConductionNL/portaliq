/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The steps of an app's form, as the server's normaliser leaves them
 * (portal-contribution-contract, "A create or endpoint action MAY run in
 * steps", REQ-SMF-020):
 *
 * - a step that names a field the action does not have is dropped, and its
 *   other fields go to the last step;
 * - a field the action has but no step names goes in a last step of its own;
 * - a field the server fills (a key of `defaults`, the `subjectField`) is
 *   never required, even when `requiredFields` names it;
 * - a `requiredFields` that is text instead of a list is dropped whole.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution (a
 * portalPage stored in OpenRegister, run through the server's normaliser), the
 * resident menu and the form. Nothing is routed and nothing is sent.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test action-steps-normalised-from-a-stored-contribution
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-name-its-required-fields-req-smf-023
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
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

const STAMP = Date.now()
const PAGE_LABEL = `Aanvraag ${STAMP}`
const REQUIRED_PAGE_LABEL = `Melding ${STAMP}`
const MALFORMED_PAGE_LABEL = `Contact ${STAMP}`

/** The questions, by field. */
const LABELS = {
	reference: 'Waar gaat uw aanvraag over?',
	omschrijving: 'Beschrijf uw aanvraag',
	caseType: 'Soort aanvraag',
	toelichting: 'Wilt u nog iets toelichten?',
}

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
 * Store the contribution: a create action in steps, where the second step
 * names `iban`, a field the action does not have, and no step names
 * `toelichting`.
 *
 * @param request The request fixture.
 */
async function seedContribution(request: APIRequestContext): Promise<void> {
	await seed(request, 'portalPage', {
		label: `Stappen ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		actions: [
			{
				id: `aanvragen-${STAMP}`,
				type: 'create',
				label: `Aanvraag doen ${STAMP}`,
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['reference', 'omschrijving', 'caseType', 'toelichting'],
				fieldConfigs: {
					reference: { label: LABELS.reference },
					omschrijving: { label: LABELS.omschrijving, size: 'large' },
					caseType: { label: LABELS.caseType },
					toelichting: { label: LABELS.toelichting, size: 'large' },
				},
				steps: [
					{
						id: 'vraag',
						title: 'Uw vraag',
						fields: ['reference', 'omschrijving'],
					},
					{
						id: 'betalen',
						title: 'Betaalgegevens',
						fields: ['caseType', 'iban'],
					},
				],
				submitLabel: 'Aanvraag versturen',
			},
			{
				// `status` is a default and `subjectRef` the subject field: the
				// server fills both, so neither may be required of the resident.
				id: `melden-${STAMP}`,
				type: 'create',
				label: `Melding doen ${STAMP}`,
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['reference', 'status', 'subjectRef'],
				defaults: { status: 'nieuw' },
				subjectField: 'subjectRef',
				requiredFields: ['status', 'subjectRef', 'reference'],
				fieldConfigs: {
					reference: { label: LABELS.reference },
					status: { label: 'Status' },
					subjectRef: { label: 'Uw kenmerk' },
				},
				submitLabel: 'Melding versturen',
			},
			{
				// `requiredFields` as text, not a list: dropped whole.
				id: `vragen-${STAMP}`,
				type: 'create',
				label: `Vraag stellen ${STAMP}`,
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['reference', 'toelichting'],
				requiredFields: 'reference',
				fieldConfigs: {
					reference: { label: LABELS.reference },
					toelichting: { label: LABELS.toelichting, size: 'large' },
				},
				submitLabel: 'Vraag versturen',
			},
		],
		pages: [
			{
				id: `aanvraag-${STAMP}`,
				label: PAGE_LABEL,
				blocks: [{ type: 'action', action: `aanvragen-${STAMP}` }],
			},
			{
				id: `melding-${STAMP}`,
				label: REQUIRED_PAGE_LABEL,
				blocks: [{ type: 'action', action: `melden-${STAMP}` }],
			},
			{
				id: `vraag-${STAMP}`,
				label: MALFORMED_PAGE_LABEL,
				blocks: [{ type: 'action', action: `vragen-${STAMP}` }],
			},
		],
	})
}

/**
 * Sign a resident in (storing the contribution the first time) and open the
 * contributed page's form from the resident menu.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param label The page's menu label.
 * @return The form.
 */
async function openForm(
	page: Page,
	request: APIRequestContext,
	label: string = PAGE_LABEL,
): Promise<Locator> {
	if (created.length === 0) {
		await seedContribution(request)
	}
	const token = await devLogin(
		request,
		`subject-steps-${STAMP}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: label })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
	const form = page.getByTestId('schema-form')
	await expect(form).toBeVisible({ timeout: 30_000 })
	return form
}

test.describe("the steps of a stored contribution's form, normalised", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('a step naming a field the action lacks is dropped; loose fields make a last step', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-step-naming-a-field-the-action-lacks-is-dropped
		// @e2e portal-contribution-contract::fields-in-no-step-go-in-a-last-step-of-their-own
		const form = await openForm(page, request)

		// "Uw vraag", the last step of the loose fields ("Overige vragen") and
		// the site's own review. "Betaalgegevens" is gone.
		const heading = form.getByTestId('schema-form-step-heading')
		await expect(heading).toHaveText('Stap 1 van 3: uw vraag')
		const steps = form.getByTestId('form-progress-list').locator('li')
		await expect(steps).toHaveCount(3)
		await expect(steps.nth(0)).toContainText('Uw vraag')
		await expect(steps.nth(1)).toContainText('Overige vragen')
		await expect(steps.nth(2)).toContainText('Controleren en versturen')
		await expect(form.getByTestId('form-progress-list')).not.toContainText(
			'Betaalgegevens',
		)

		// Step 1 asks only its own two questions.
		await expect(form.getByLabel(LABELS.reference)).toBeVisible()
		await expect(form.getByLabel(LABELS.omschrijving)).toBeVisible()
		await expect(form.getByLabel(LABELS.caseType)).toHaveCount(0)
		await expect(form.getByLabel(LABELS.toelichting)).toHaveCount(0)

		// The last step holds the dropped step's other field and the field no
		// step named, and nothing asks for an IBAN.
		await form.getByLabel(LABELS.reference).fill(`Dakkapel ${STAMP}`)
		await form.getByTestId('schema-form-next').click()
		await expect(heading).toHaveText(/^Stap 2 van 3/)
		await expect(form.getByLabel(LABELS.caseType)).toBeVisible()
		await expect(form.getByLabel(LABELS.toelichting)).toBeVisible()
		await expect(form.getByLabel(LABELS.reference)).toHaveCount(0)
		await expect(form.getByLabel(/iban/i)).toHaveCount(0)
		await form.getByTestId('schema-form-next').click()
		await expect(heading).toHaveText(/^Stap 3 van 3/)
		await expect(form.getByTestId('schema-form-submit')).toHaveText(
			'Aanvraag versturen',
		)
	})

	test('a field the server fills is not required, even when requiredFields names it', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-field-the-server-fills-cannot-be-required
		const form = await openForm(page, request, REQUIRED_PAGE_LABEL)

		// The resident's own question stays required.
		await expect(form.getByLabel(LABELS.reference)).toHaveAttribute(
			'aria-required',
			'true',
		)
		await expect(form.getByTestId('schema-field-reference')).not.toContainText(
			'niet verplicht',
		)

		// The default and the subject field are not.
		for (const field of ['status', 'subjectRef']) {
			const shell = form.getByTestId(`schema-field-${field}`)
			await expect(shell).toContainText('(niet verplicht)')
			await expect(shell.locator('input')).not.toHaveAttribute(
				'aria-required',
				'true',
			)
		}
	})

	test('a requiredFields that is no list is dropped whole', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-malformed-list-is-dropped-whole
		const form = await openForm(page, request, MALFORMED_PAGE_LABEL)

		// No field is required from the text "reference": both read as optional.
		for (const field of ['reference', 'toelichting']) {
			const shell = form.getByTestId(`schema-field-${field}`)
			await expect(shell).toContainText('(niet verplicht)')
			await expect(shell.locator('input, textarea')).not.toHaveAttribute(
				'aria-required',
				'true',
			)
		}
	})
})
