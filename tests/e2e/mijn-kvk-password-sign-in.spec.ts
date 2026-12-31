/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * KVK movie, step 'Inloggen': Fenna fills the Mijn KVK sign-in page with her
 * account and presses 'Inloggen'. She lands in Mijn KVK, signed in, and not on
 * the platform's own sign-in page with an empty password (what a request
 * token the platform does not know used to do, portal-signin-session-token).
 *
 * Needs `occ portaliq:example-site:install mijn-kvk`. The test makes its own
 * Mijn KVK account for Fenna through the clerk's 'Create account' route, as
 * admin, and signs in with her e-mail address and initial password, as the
 * page asks. Skips when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-kvk-password-sign-in
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-account-way-in-may-ask-for-its-fields-in-the-page
 */

import { expect, test } from '@playwright/test'

const ADMIN = process.env.NC_ADMIN_USER || 'admin'
const ADMIN_PASS = process.env.NC_ADMIN_PASS || 'admin'
const SITE = '/index.php/apps/portaliq/site?portal=mijn-kvk'

/**
 * Where the visitor's browser opens Mijn KVK: the run's own origin, except on
 * `localhost`. The e2e seed (fixtures/seed-cms.sh) gives the portal
 * `open-tilburg` the verified domain `localhost`, so on that host Tilburg is
 * the serving portal whatever `?portal=` names, and PortalSessionScope rightly
 * refuses a session minted for mijn-kvk there: she lands back on the sign-in
 * page. `127.0.0.1` is the same instance (Nextcloud always trusts it) on a
 * host no portal claims, so mijn-kvk is served by its slug, as on a platform
 * host without portal domains.
 *
 * @param baseURL The run's base URL.
 * @return The origin the visitor's browser uses.
 */
function visitorOrigin(baseURL: string | undefined): string {
	const url = new URL(baseURL || 'http://localhost')
	if (url.hostname === 'localhost') {
		url.hostname = '127.0.0.1'
	}
	return url.origin
}

const adminHeaders = {
	Authorization:
		'Basic ' + Buffer.from(`${ADMIN}:${ADMIN_PASS}`).toString('base64'),
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}

test('Fenna signs in on the Mijn KVK sign-in page and lands in Mijn KVK', async ({
	browser,
	request,
	baseURL,
}) => {
	// @e2e portaliq-cms::fenna-signs-in-on-mijn-kvk
	// @e2e portaliq-cms::a-visitor-without-a-session-signs-in
	const start = await request.get(SITE)
	test.skip(
		!(await start.text()).includes('Mijn KVK'),
		'The mijn-kvk example site is not installed.',
	)

	// Her Mijn KVK account, made the way a KVK clerk makes one: on the
	// organisation record, so the platform account and the portal account
	// exist together, with her e-mail address as the login name.
	const organisations = await request.get(
		'/index.php/apps/openregister/api/objects/directory/nc-organisation?_limit=1',
		{ headers: adminHeaders },
	)
	expect(organisations.ok(), await organisations.text()).toBe(true)
	const organisation = ((await organisations.json()).results || [])[0]
	test.skip(!organisation, 'No organisation record to make the account on.')
	const email = `fenna.roelofs.${Date.now()}@example.test`
	const created = await request.post(
		'/index.php/apps/portaliq/api/accounts/for-object',
		{
			headers: { ...adminHeaders, 'Content-Type': 'application/json' },
			data: {
				register: 'directory',
				schema: 'nc-organisation',
				objectId: organisation.id ?? organisation['@self']?.id,
				portal: 'mijn-kvk',
				email,
				displayName: 'Fenna Roelofs',
				audience: 'business',
			},
		},
	)
	expect(created.ok(), await created.text()).toBe(true)
	const account = await created.json()
	const password = account.initialPassword

	// A visitor without any session yet, as in the movie.
	const context = await browser.newContext({ locale: 'nl-NL' })
	const page = await context.newPage()
	const pageErrors: string[] = []
	page.on('pageerror', (error) => pageErrors.push(error.message))

	await page.goto(
		`${visitorOrigin(baseURL)}${SITE}&route=${encodeURIComponent('/mijn')}`,
	)
	const form = page.getByTestId('site-signin-password-form')
	await expect(form).toBeVisible()
	await page.getByTestId('site-signin-password-user').fill(email)
	await page.getByTestId('site-signin-password-password').fill(password)

	const posted = page.waitForRequest(
		(sent) => sent.method() === 'POST' && /\/login(\?|$)/.test(sent.url()),
	)
	await form.getByRole('button', { name: 'Inloggen' }).click()
	const request0 = await posted
	const post = request0.postData() || ''
	expect(post).toContain('requesttoken=')
	expect(post).not.toMatch(/requesttoken=(&|$)/)
	expect(post).toContain('timezone_offset=')
	// The post carries the site's own origin, not `null`.
	expect(await request0.headerValue('origin')).toBe(visitorOrigin(baseURL))
	// The platform accepts the post: it sends her on to the account route,
	// not back to its own sign-in page.
	const answer = await request0.response()
	const location = answer?.headers().location || ''
	expect(location).not.toMatch(/\/login\?/)
	expect(location).toContain('/apps/portaliq/portal/api/session/nextcloud')

	// Back in Mijn KVK through the account route, signed in.
	await page.waitForURL(
		(url) =>
			url.pathname.endsWith('/apps/portaliq/site')
			&& url.searchParams.get('portal') === 'mijn-kvk',
	)
	await expect(page.locator('input[type=password]')).toHaveCount(0)
	await expect(page.getByTestId('site-signin-password-form')).toHaveCount(0)
	await expect(page.getByTestId('site-account-signin')).toHaveCount(0)
	await expect(page.getByText('Fenna Roelofs').first()).toBeVisible()
	expect(pageErrors).toEqual([])

	await context.close()
	await request.delete(
		`/ocs/v2.php/cloud/users/${encodeURIComponent(account.loginName)}`,
		{ headers: adminHeaders },
	)
})

test("a wrong password stays on the portal's sign-in page, which says so", async ({
	browser,
	request,
}) => {
	// @e2e portaliq-cms::a-wrong-password
	const start = await request.get(SITE)
	test.skip(
		!(await start.text()).includes('Mijn KVK'),
		'The mijn-kvk example site is not installed.',
	)

	const context = await browser.newContext({ locale: 'nl-NL' })
	const page = await context.newPage()
	const entry = `${SITE}&route=${encodeURIComponent('/mijn')}`
	await page.goto(entry)
	const form = page.getByTestId('site-signin-password-form')
	await expect(form).toBeVisible()
	await page.getByTestId('site-signin-password-user').fill(ADMIN)
	await page
		.getByTestId('site-signin-password-password')
		.fill(`${ADMIN_PASS}-not-this-one`)
	await form.getByRole('button', { name: 'Inloggen' }).click()

	// The card names the refusal in its own words, on the portal page, and
	// keeps the e-mail address; the browser never shows the platform's page.
	await expect(form.getByRole('alert')).toBeVisible()
	await expect(page.getByTestId('site-signin-password-user')).toHaveValue(ADMIN)
	expect(new URL(page.url()).pathname).not.toMatch(/\/login$/)
	await expect(
		page.getByText(/Verkeerde gebruikersnaam of wachtwoord|Wrong login or password/i),
	).toHaveCount(0)

	await context.close()
})

test('the portal never sends a signed-out visitor to the workplace login', async ({
	browser,
	request,
}) => {
	// @e2e portaliq-cms::every-way-in-opens-the-portals-own-sign-in-page
	const start = await request.get(SITE)
	test.skip(
		!(await start.text()).includes('Mijn KVK'),
		'The mijn-kvk example site is not installed.',
	)

	const context = await browser.newContext({ locale: 'nl-NL' })
	const page = await context.newPage()
	const loginVisits: string[] = []
	page.on('framenavigated', (frame) => {
		if (frame === page.mainFrame() && /\/login(\?|$)/.test(frame.url())) {
			loginVisits.push(frame.url())
		}
	})
	// The account route a signed-out browser used to be bounced from.
	await page.goto('/index.php/apps/portaliq/portal/api/session/nextcloud?portal=mijn-kvk')
	await expect(page.getByTestId('site-signin-password-form')).toBeVisible()
	expect(loginVisits).toEqual([])

	await context.close()
})
