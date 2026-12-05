/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * KVK movie, step 'Inloggen': Fenna fills the Mijn KVK sign-in page with her
 * account and presses 'Inloggen'. She lands in Mijn KVK, signed in, and not on
 * the platform's own sign-in page with an empty password (what a request
 * token the platform does not know used to do, portal-signin-session-token).
 *
 * Needs `occ portaliq:example-site:install mijn-kvk`. The test makes its own
 * Nextcloud account for Fenna, as admin, and signs in with her e-mail address,
 * as the page asks. Skips when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-kvk-password-sign-in
 *
 * @spec openspec/changes/portal-signin-session-token/specs/portaliq-cms/spec.md
 */
import { expect, test } from '@playwright/test'

const ADMIN = process.env.NC_ADMIN_USER || 'admin'
const ADMIN_PASS = process.env.NC_ADMIN_PASS || 'admin'
const SITE = '/index.php/apps/portaliq/site?portal=mijn-kvk'

const adminHeaders = {
	Authorization: 'Basic ' + Buffer.from(`${ADMIN}:${ADMIN_PASS}`).toString('base64'),
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}

test('Fenna signs in on the Mijn KVK sign-in page and lands in Mijn KVK', async ({ browser, request }) => {
	const start = await request.get(SITE)
	test.skip(!(await start.text()).includes('Mijn KVK'), 'The mijn-kvk example site is not installed.')

	const stamp = Date.now()
	const login = `e2e-fenna-${stamp}`
	const email = `fenna.roelofs.${stamp}@example.test`
	const password = `Kvk-demo-${stamp}!`
	const created = await request.post('/ocs/v2.php/cloud/users', {
		headers: adminHeaders,
		form: { userid: login, password, email, displayName: 'Fenna Roelofs' },
	})
	expect(created.ok(), await created.text()).toBe(true)

	// A visitor without any session yet, as in the movie.
	const context = await browser.newContext()
	const page = await context.newPage()
	const pageErrors: string[] = []
	page.on('pageerror', (error) => pageErrors.push(error.message))

	await page.goto(`${SITE}&route=${encodeURIComponent('/mijn')}`)
	const form = page.getByTestId('site-signin-password-form')
	await expect(form).toBeVisible()
	await page.getByTestId('site-signin-password-user').fill(email)
	await page.getByTestId('site-signin-password-password').fill(password)

	const posted = page.waitForRequest((sent) => sent.method() === 'POST' && /\/login(\?|$)/.test(sent.url()))
	await form.getByRole('button', { name: 'Inloggen' }).click()
	const post = (await posted).postData() || ''
	expect(post).toContain('requesttoken=')
	expect(post).not.toMatch(/requesttoken=(&|$)/)
	expect(post).toContain('timezone_offset=')

	// Back in Mijn KVK through the account route, signed in.
	await page.waitForURL(/\/apps\/portaliq\/site\?portal=mijn-kvk/)
	await expect(page.locator('#password')).toHaveCount(0)
	await expect(page.getByTestId('site-signin-password-form')).toHaveCount(0)
	await expect(page.getByText('Fenna Roelofs').first()).toBeVisible()
	expect(pageErrors).toEqual([])

	await context.close()
	await request.delete(`/ocs/v2.php/cloud/users/${login}`, { headers: adminHeaders })
})
