/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for what-the-citizen-may-write-on-their-own-case: a citizen
 * corrects an answer, adds the document that was missing, and reads the words
 * the municipality chose, all without phoning the desk.
 *
 * WHAT THIS FILE ANCHORS, AND WHAT IT DOES NOT.
 *
 * Anchored here (citizen-writes-on-their-own-case):
 *   - only the declared fields are editable
 *   - a closed field says why
 *   - a correction lands without a phone call
 *   - the window closes
 *   - an aanvulling reaches the case
 *   - nothing already on the case is replaced
 *   - the citizen sees the public label
 *
 * NOT anchored here: the three task scenarios ("the citizen answers what was
 * asked", "a task is answered once", "a deadline is visible before it
 * passes"). The task leg runs through openregister's portal task seam, which
 * no portaliq e2e exercises today and which a fresh CI instance does not
 * provision. They are covered at the PHPUnit level by
 * tests/Unit/Controller/PortalTaskProxyControllerTest.php — specifically
 * testASecondAnswerIsRefusedWithASentence and
 * testAClientAnswerRaisesTheCitizenWriteEvent. Naming those here rather than
 * writing a task fixture that cannot reach a seam is deliberate: a test that
 * cannot fail reports the same green as one that passed.
 *
 * Everything the run needs is seeded here through OpenRegister's own object
 * API as the dev admin, the way tests/e2e/portal-inbox.spec.ts does: a
 * portalCaseType carrying the flags and the two windows, one portalCase owned
 * by the signed-in citizen, and the portalPage contribution that puts the
 * citizen case block on a page. Nothing is assumed about demo data.
 *
 * Requires the seeded instance tests/e2e/ci-seed.sh provisions (the register,
 * the signing secret and the dev-login flag). Run manually with:
 *
 *     NEXTCLOUD_URL=http://localhost:8080 npx playwright test what-the-citizen
 *
 * @spec openspec/changes/what-the-citizen-may-write-on-their-own-case/specs/citizen-writes-on-their-own-case/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import {
	accountLink,
	PORTAL_API,
	seedSiteSession,
	siteAddress,
} from './portal-nav.ts'

// The notice this suite asserts on -- "opgeslagen", "geen stukken meer aan" --
// is a TRANSLATED string, not seeded data like the case type's public label.
// The site speaks the serving portal's language (the seeded open-tilburg
// portal lists `nl` first) and falls back to the document's; a Dutch
// citizen's browser sends nl-NL, so does this suite, so neither source can
// turn the notice into "Your change has been saved." on a page that is
// otherwise entirely correct.
test.use({ locale: 'nl-NL' })

const API_BASE = PORTAL_API
const OR_OBJECTS_BASE = '/apps/openregister/api/objects'

const CLOSED_REASON = 'De aanvraag is in behandeling genomen.'
const DOCUMENTS_CLOSED_REASON = 'De zaak neemt geen stukken meer aan.'
const PUBLIC_LABEL = 'Wij hebben uw aanvraag ontvangen'

/**
 * What this spec wrote, as `<schema>/<id>`, removed again after each test:
 * a client page left behind shadows the next spec's own page in the resident
 * menu (the lowest-id active client page wins), so it must not outlive its test.
 */
const created: string[] = []

/**
 * Create one object through OpenRegister's own object API as the dev admin.
 * This stands in for the case app having written the row server-side.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	const admin = Buffer.from('admin:admin').toString('base64')
	const res = await request.post(`${OR_OBJECTS_BASE}/portaliq/${schema}`, {
		headers: { Authorization: `Basic ${admin}`, 'OCS-APIRequest': 'true' },
		data,
	})
	expect(
		res.ok(),
		`OpenRegister objects#create must be reachable for ${schema}`,
	).toBeTruthy()
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	expect(id).toBeTruthy()
	created.push(`${schema}/${id}`)
	return id
}

/**
 * The case type: two fields open to the client audience, an amendment window
 * and a document window, and the public words for the status.
 */
async function seedCaseType(
	request: APIRequestContext,
	openStatuses: string[],
	documentStatuses: string[],
): Promise<string> {
	return seed(request, 'portalCaseType', {
		title: `E2E zaaktype ${Date.now()}`,
		portalWritable: [
			{ field: 'omschrijving', audiences: ['client'] },
			{ field: 'toelichting', audiences: ['client'] },
		],
		portalAmendmentWindow: { openStatuses, closedReason: CLOSED_REASON },
		portalDocumentWindow: {
			openStatuses: documentStatuses,
			closedReason: DOCUMENTS_CLOSED_REASON,
		},
		portalStatusLabels: {
			ontvangen: {
				label: PUBLIC_LABEL,
				description: 'U hoort binnen acht weken van ons.',
			},
		},
	})
}

/**
 * The contribution that puts the citizen case block on a page for the client
 * audience, with the update action carrying the citizen write declaration.
 */
async function seedContribution(
	request: APIRequestContext,
	typeRegister: string,
): Promise<string> {
	return seed(request, 'portalPage', {
		label: 'Mijn zaken',
		audience: 'client',
		status: 'active',
		collections: [
			{
				id: 'cases',
				label: 'Mijn zaken',
				register: typeRegister,
				schema: 'portalCase',
				scopeField: 'subjectRef',
				columns: [
					{ field: 'reference', label: 'Zaaknummer' },
					{ field: 'omschrijving', label: 'Omschrijving' },
				],
			},
		],
		actions: [
			{
				id: 'amend-case',
				type: 'update',
				label: 'Mijn aanvraag wijzigen',
				register: typeRegister,
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['omschrijving', 'toelichting'],
				citizenWrite: {
					typeField: 'caseType',
					typeRegister,
					typeSchema: 'portalCaseType',
					statusField: 'status',
					recordField: 'portalWrites',
				},
			},
		],
		pages: [
			{
				id: 'mijn-zaken',
				label: 'Mijn zaken',
				blocks: [
					{ type: 'collection', collection: 'cases' },
					{ type: 'citizenCase', collection: 'cases' },
				],
			},
		],
	})
}

/**
 * Mint a client dev session and seed it into the SPA's token slot before the
 * app boots, so the portal loads already signed in.
 */
async function loginAsCitizen(
	request: APIRequestContext,
	page: Page,
	subjectRef: string,
	organisation: string,
): Promise<void> {
	const res = await request.post(`${API_BASE}/session/dev-login`, {
		data: { subjectRef, audience: 'client', organisation },
	})
	expect(
		res.ok(),
		'dev-login must be enabled on the target instance (see tests/e2e/ci-seed.sh)',
	).toBeTruthy()
	const body = await res.json()
	const token = body.token as string
	expect(token).toBeTruthy()

	await seedSiteSession(page, token)
}

/**
 * Open the site on the citizen's case: the seeded "Mijn zaken" page loads
 * (not the shell's own "Mijn zaken" section), the case row is clicked, and
 * the citizen case block renders it.
 */
async function openTheCase(page: Page, reference: string): Promise<void> {
	await page.goto(siteAddress())
	await page.waitForLoadState('domcontentloaded')
	await accountLink(page, 'portaliq/mijn-zaken').first().click()
	await page.getByText(reference).first().click()
	await expect(page.getByTestId('citizen-case')).toBeVisible()
}

test.describe('what a citizen may write on their own case', () => {
	test.afterEach(async ({ request }) => {
		const admin = Buffer.from('admin:admin').toString('base64')
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS_BASE}/portaliq/${ref}`, {
				headers: {
					Authorization: `Basic ${admin}`,
					'OCS-APIRequest': 'true',
				},
			})
		}
	})

	// @e2e citizen-writes-on-their-own-case::only-the-declared-fields-are-editable
	// @e2e citizen-writes-on-their-own-case::a-closed-field-says-why
	// @e2e citizen-writes-on-their-own-case::a-correction-lands-without-a-phone-call
	// @e2e citizen-writes-on-their-own-case::the-citizen-sees-the-public-label
	// @e2e citizen-writes-on-their-own-case::an-aanvulling-reaches-the-case
	// @e2e citizen-writes-on-their-own-case::nothing-already-on-the-case-is-replaced
	test('a citizen corrects an answer and adds the missing document', async ({
		page,
		request,
	}) => {
		const subjectRef = `e2e-client-${Date.now()}`
		const organisation = 'dev-org'
		const reference = `Z-${Date.now()}`

		const caseType = await seedCaseType(
			request,
			['ontvangen', 'aanvullen'],
			['ontvangen', 'aanvullen'],
		)
		await seedContribution(request, 'portaliq')
		await seed(request, 'portalCase', {
			subjectRef,
			organisation,
			caseType,
			reference,
			status: 'ontvangen',
			omschrijving: 'Een dakkapel',
			toelichting: 'Aan de achterzijde',
		})

		await loginAsCitizen(request, page, subjectRef, organisation)
		await openTheCase(page, reference)

		// The public label the case app supplied, rendered as given.
		await expect(page.getByTestId('case-status')).toContainText(PUBLIC_LABEL)

		// The two flagged fields are editable …
		await expect(page.getByTestId('case-input-omschrijving')).toBeVisible()
		await expect(page.getByTestId('case-input-toelichting')).toBeVisible()

		// … and the case number, which carries no flag, is not: never a control
		// that fails on submit. The case screen lists only the answers the
		// writable set names (citizen-case-shows-only-its-fields), so the number
		// is not listed there at all; the case list on the page shows it.
		await expect(page.getByTestId('case-input-reference')).toHaveCount(0)
		await expect(page.getByTestId('case-value-reference')).toHaveCount(0)
		await expect(page.getByRole('cell', { name: reference })).toBeVisible()

		// The correction lands.
		await page
			.getByTestId('case-input-omschrijving')
			.fill('Een dakkapel aan de achterzijde')
		await page.getByTestId('case-save').click()
		await expect(page.getByTestId('case-notice')).toContainText('opgeslagen')

		// It is on the case after a reload, so this is the stored answer and
		// not a screen that only looks saved.
		await page.reload()
		await openTheCase(page, reference)
		await expect(page.getByTestId('case-input-omschrijving')).toHaveValue(
			'Een dakkapel aan de achterzijde',
		)

		// The aanvulling reaches the case.
		await page.getByTestId('case-add-document').setInputFiles({
			name: 'aanvulling.pdf',
			mimeType: 'application/pdf',
			buffer: Buffer.from('%PDF-1.4 aanvulling'),
		})
		await expect(page.getByTestId('case-notice')).toContainText('aanvulling.pdf')
		await expect(page.getByTestId('case-document')).toHaveCount(1)

		// A second document of the SAME name adds rather than replaces: two
		// documents exist afterwards and the first keeps its name.
		await page.getByTestId('case-add-document').setInputFiles({
			name: 'aanvulling.pdf',
			mimeType: 'application/pdf',
			buffer: Buffer.from('%PDF-1.4 tweede aanvulling'),
		})
		await expect(page.getByTestId('case-document')).toHaveCount(2)
		// The row reads the name and then who sent it and its size ("Van u.
		// PDF, 1 kB"); one of the two still carries the name as given, not a
		// renamed copy. The rows come in the order the file listing returns
		// them (newest first on OpenRegister main), so the spec does not ask
		// which row it is.
		await expect(
			page
				.getByTestId('case-document')
				.filter({ hasText: /^aanvulling\.pdf(?!\s*\(\d)/ }),
		).toHaveCount(1)
	})

	// @e2e citizen-writes-on-their-own-case::the-window-closes
	test('the window closes and the case says why', async ({ page, request }) => {
		const subjectRef = `e2e-client-closed-${Date.now()}`
		const organisation = 'dev-org'
		const reference = `Z-closed-${Date.now()}`

		// The windows are open only in `concept`; the case is past it.
		const caseType = await seedCaseType(request, ['concept'], ['concept'])
		await seedContribution(request, 'portaliq')
		await seed(request, 'portalCase', {
			subjectRef,
			organisation,
			caseType,
			reference,
			status: 'in_behandeling',
			omschrijving: 'Een uitbouw',
			toelichting: 'Aan de zijkant',
		})

		await loginAsCitizen(request, page, subjectRef, organisation)
		await openTheCase(page, reference)

		// The answers are read-only, the reason is shown, and there is no save
		// button to press at all.
		await expect(page.getByTestId('case-window-closed')).toHaveText(
			CLOSED_REASON,
		)
		await expect(page.getByTestId('case-input-omschrijving')).toHaveCount(0)
		await expect(page.getByTestId('case-value-omschrijving')).toHaveText(
			'Een uitbouw',
		)
		await expect(page.getByTestId('case-save')).toHaveCount(0)
		await expect(page.getByTestId('case-documents-closed')).toHaveText(
			DOCUMENTS_CLOSED_REASON,
		)
		await expect(page.getByTestId('case-add-document')).toHaveCount(0)
	})
})
