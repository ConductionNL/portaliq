/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-notifications-and-preferences, requirement "A resident
 * can delete their own inbox messages": the confirmation on the page, the
 * cancel path, the select-all bulk delete and the notice afterwards.
 *
 * Seeds portaliq `portalMessage` rows for a throw-away subject through
 * OpenRegister's object API (as portal-inbox.spec.ts does) and signs in with
 * the dev-login endpoint.
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import {
	accountLink,
	devLogin,
	oneOf,
	seedSiteSession,
	siteAddress,
	someOf,
} from './portal-nav.ts'

const ORGANISATION = 'dev-org'
const OR_OBJECTS_BASE = '/apps/openregister/api/objects'

/**
 * Write one notice for the subject.
 *
 * @param request the request fixture
 * @param subjectRef the subject the notice is for
 * @param subject the notice's subject line
 * @return nothing
 */
async function seedNotice(
	request: APIRequestContext,
	subjectRef: string,
	subject: string,
): Promise<void> {
	const admin = Buffer.from('admin:admin').toString('base64')
	const res = await request.post(`${OR_OBJECTS_BASE}/portaliq/portalMessage`, {
		headers: { Authorization: `Basic ${admin}`, 'OCS-APIRequest': 'true' },
		data: {
			subjectRef,
			organisation: ORGANISATION,
			subject,
			body: `Tekst van ${subject}`,
			read: false,
			receivedAt: '2026-07-23T10:00:00Z',
		},
	})
	expect(res.ok(), `seeding the notice ${subject}`).toBeTruthy()
}

test.describe('portal-notifications-and-preferences: deleting inbox messages', () => {
	// @e2e portal-notifications-and-preferences::a-parent-deletes-one-message-after-confirming
	// @e2e portal-notifications-and-preferences::cancel-deletes-nothing
	test('delete asks on the page, cancel keeps the notice, confirm removes it', async ({
		page,
		request,
	}) => {
		const subjectRef = `e2e-inbox-del-${Date.now()}`
		await seedNotice(request, subjectRef, 'Eerste bericht')
		await seedNotice(request, subjectRef, 'Tweede bericht')
		await seedSiteSession(
			page,
			await devLogin(request, subjectRef, 'client', ORGANISATION),
		)
		// A browser dialog would be a defect: the question is on the page.
		page.on('dialog', async (dialog) => {
			throw new Error(`unexpected browser dialog: ${dialog.message()}`)
		})

		await page.goto(siteAddress())
		await accountLink(page, 'inbox').click()
		const rows = page.locator('.pq-inbox-row')
		await expect(rows).toHaveCount(2)

		const target = rows.filter({ hasText: 'Eerste bericht' })
		await target.getByTestId('inbox-delete').click()
		const confirm = page.getByTestId('inbox-delete-confirm')
		await expect(confirm).toContainText(
			someOf('Dit bericht verwijderen?', 'Delete this message?'),
		)

		// Cancel: nothing is deleted.
		await confirm
			.getByRole('button', { name: oneOf('Annuleren', 'Cancel') })
			.click()
		await expect(confirm).toHaveCount(0)
		await expect(rows).toHaveCount(2)

		// Confirm: the notice is gone and the page says so.
		await target.getByTestId('inbox-delete').click()
		await page.getByTestId('inbox-delete-yes').click()
		await expect(page.getByRole('status')).toContainText(
			someOf('Het bericht is verwijderd.', 'The message is deleted.'),
		)
		await expect(rows).toHaveCount(1)
		await expect(rows.first()).toContainText('Tweede bericht')

		// It stays gone after a reload: the server deleted it.
		await page.reload()
		await accountLink(page, 'inbox').click()
		await expect(page.locator('.pq-inbox-row')).toHaveCount(1)
		await expect(page.locator('.pq-inbox-row')).not.toContainText(
			'Eerste bericht',
		)
	})

	// @e2e portal-notifications-and-preferences::several-messages-at-once
	test('select all deletes every notice after one confirmation', async ({
		page,
		request,
	}) => {
		const subjectRef = `e2e-inbox-bulk-${Date.now()}`
		for (const name of ['Een', 'Twee', 'Drie']) {
			await seedNotice(request, subjectRef, `Bericht ${name}`)
		}
		await seedSiteSession(
			page,
			await devLogin(request, subjectRef, 'client', ORGANISATION),
		)

		await page.goto(siteAddress())
		await accountLink(page, 'inbox').click()
		await expect(page.locator('.pq-inbox-row')).toHaveCount(3)

		await page.getByTestId('inbox-select-all').check()
		await page.getByTestId('inbox-delete-selected').click()
		await expect(page.getByTestId('inbox-delete-confirm')).toContainText(
			someOf('3 berichten verwijderen?', 'Delete 3 messages?'),
		)
		await page.getByTestId('inbox-delete-yes').click()

		await expect(page.getByRole('status')).toContainText(
			someOf('3 berichten zijn verwijderd.', '3 messages are deleted.'),
		)
		await expect(page.locator('.pq-inbox-row')).toHaveCount(0)
	})
})
