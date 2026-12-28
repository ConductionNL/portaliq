/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A file field on an app's form (portal-contribution-contract, "The generic
 * portal form MUST render a file field as a file picker"):
 *
 * - the field renders as a labelled `<input type="file" multiple
 *   accept=".pdf">`, not a text box;
 * - with two picked files the form creates the record first, without the
 *   file field in the create body, then uploads each file to the created
 *   record; `notities.txt`, which the field's `accept` refuses with 415, does
 *   not attach, `essay.pdf` does, and the form keeps the record and names
 *   only the file that did not attach. (`termNote` holds one value, so the
 *   text file goes first: had it attached, the essay would have found no
 *   room.)
 *
 * The scenarios name learniq's `createSubmission`; the same declaration is
 * made here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase, `termNote` as the file field.
 * What is real: the zuiddrecht site, the dev sign-in, the contribution, the
 * create, the field upload endpoint (which attaches into Nextcloud files and
 * refuses the .exe) and the form. Nothing is routed; the requests are only
 * observed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test action-file-field-picker-and-uploads
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-generic-portal-form-must-render-a-file-field-as-a-file-picker
 */

import type { APIRequestContext, Locator, Page, Request } from '@playwright/test'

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
const SUBJECT = `subject-files-${STAMP}`
const PAGE_LABEL = `Werk inleveren ${STAMP}`
const ACTION = `inleveren-${STAMP}`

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
 * Store the contribution once, sign the pupil in and open the form.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return The form.
 */
async function openForm(page: Page, request: APIRequestContext): Promise<Locator> {
	if (created.length === 0) {
		await seed(request, 'portalPage', {
			label: `Inleveren ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			actions: [
				{
					id: ACTION,
					type: 'create',
					label: `Nieuw werk ${STAMP}`,
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					subjectField: 'subjectRef',
					fields: ['reference', 'termNote'],
					fieldConfigs: {
						reference: { label: 'Titel' },
						termNote: {
							label: 'Bijlage',
							type: 'file',
							multiple: true,
							accept: ['.pdf'],
						},
					},
					confirmation: { title: `Wij hebben je werk ontvangen ${STAMP}` },
					submitLabel: 'Inleveren',
				},
			],
			pages: [
				{
					id: ACTION,
					label: PAGE_LABEL,
					blocks: [{ type: 'action', action: ACTION }],
				},
			],
		})
	}
	const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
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

test.describe("a file field on an app's form", () => {
	test.describe.configure({ mode: 'serial' })

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
		const res = await request.get(
			`${OR_OBJECTS}/portalCase?subjectRef=${SUBJECT}&_limit=20`,
			{ headers: ADMIN },
		)
		if (res.ok()) {
			for (const row of ((await res.json()).results ?? []) as Array<
				Record<string, unknown>
			>) {
				const id = (row.id
					?? (row['@self'] as Record<string, unknown> | undefined)
						?.id) as string
				await request.delete(`${OR_OBJECTS}/portalCase/${id}`, {
					headers: ADMIN,
				})
			}
		}
	})

	test('the field is a labelled file picker, not a text box', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-form-renders-a-picker-not-a-text-box
		const form = await openForm(page, request)
		const picker = form.getByTestId('schema-field-termNote').locator('input')
		await expect(picker).toHaveCount(1)
		await expect(picker).toHaveAttribute('type', 'file')
		await expect(picker).toHaveAttribute('multiple', '')
		await expect(picker).toHaveAttribute('accept', '.pdf')
		await expect(form.getByTestId('schema-field-termNote')).toContainText(
			'Bijlage',
		)
	})

	test('the record is made first, each file goes to it, and a refused one is named', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::create-first-then-upload-each-file
		const form = await openForm(page, request)
		const sent: Request[] = []
		page.on('request', (req) => {
			if (
				req.method() === 'POST'
				&& req.url().includes('/portal/api/collections/portaliq/portalCase')
			) {
				sent.push(req)
			}
		})
		await form.getByLabel('Titel').fill(`Werkstuk ${STAMP}`)
		await form
			.getByTestId('schema-field-termNote')
			.locator('input')
			.setInputFiles([
				{
					name: 'notities.txt',
					mimeType: 'text/plain',
					buffer: Buffer.from('Mijn aantekeningen.'),
				},
				{
					name: 'essay.pdf',
					mimeType: 'application/pdf',
					buffer: Buffer.from('%PDF-1.4\n%%EOF\n'),
				},
			])
		await form.getByTestId('schema-form-submit').click()

		// The record is kept, and the file that did not attach is named.
		const contribution = page.getByTestId('contribution-page')
		await expect(contribution).toContainText(
			'Opgeslagen, maar deze bestanden zijn niet toegevoegd: notities.txt',
			{ timeout: 30_000 },
		)
		await expect(contribution).not.toContainText('essay.pdf')

		// The create came first, without the file field; both uploads went to the record it made.
		await expect.poll(() => sent.length).toBe(3)
		const create = sent[0]
		expect(create.url()).toContain(`actionId=${ACTION}`)
		expect(
			Object.keys((create.postDataJSON() ?? {}) as Record<string, unknown>),
		).not.toContain('termNote')
		const id = (
			(await (await create.response())?.json()) as { object: { id: string } }
		).object.id
		for (const upload of sent.slice(1)) {
			expect(upload.url()).toContain(`/portalCase/${id}/fields/termNote`)
		}
	})
})
