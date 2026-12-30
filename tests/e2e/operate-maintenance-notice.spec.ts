/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * operate-maintenance-notice: a notice written in OpenRegister shows above
 * every page of the public site while its window runs, an expired one does
 * not, and a visitor who closes one keeps it closed for the visit while a
 * second one still shows.
 *
 * Runs on the seed of seed-cms.sh (portal open-tilburg). The notices are
 * written as the administrator through OpenRegister's objects API and
 * removed afterwards. The draft case is pinned by
 * PortalNoticeReaderTest::testDraftIsNotActive; the refusal for a user
 * outside the editor groups by PageEditorServiceTest.
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { ADMIN_HEADERS, APP, ENABLED, OR_OBJECTS } from './lib/traffic.ts'

const created: string[] = []

/**
 * Write a notice for the portal as the administrator.
 *
 * @param request The request context.
 * @param notice The fields that differ from a running site warning.
 * @return The new notice's id.
 */
async function writeNotice(
	request: APIRequestContext,
	notice: Record<string, unknown>,
): Promise<string> {
	const hour = 3600 * 1000
	const res = await request.post(`${OR_OBJECTS}/portalNotice`, {
		headers: ADMIN_HEADERS,
		data: {
			portal: ENABLED,
			message: 'Saturday from 22:00 to 02:00 you cannot submit requests.',
			level: 'warning',
			startsAt: new Date(Date.now() - hour).toISOString(),
			endsAt: new Date(Date.now() + hour).toISOString(),
			surfaces: ['site', 'portal'],
			status: 'published',
			...notice,
		},
	})
	expect(res.ok()).toBeTruthy()
	const body = await res.json()
	const id = String(body.id ?? body['@self']?.id ?? '')
	created.push(id)
	return id
}

/**
 * Wait until the site record lists a notice. PortalNoticeReader caches a
 * portal's published notices for a minute, so a notice written while an
 * earlier read is cached shows once that minute is over.
 *
 * @param request The request context.
 * @param message The notice text to wait for.
 */
async function noticeListed(
	request: APIRequestContext,
	message: string,
): Promise<void> {
	await expect
		.poll(
			async () => {
				const site = await request.get(
					`${APP}/api/content/site?portal=${ENABLED}`,
				)
				return ((await site.json()).notices ?? []).map(
					(n: { message: string }) => n.message,
				)
			},
			{ timeout: 75_000, intervals: [2_000, 5_000] },
		)
		.toContain(message)
}

test.afterAll(async ({ request }) => {
	for (const id of created) {
		await request.delete(`${OR_OBJECTS}/portalNotice/${id}`, {
			headers: ADMIN_HEADERS,
		})
	}
})

// @e2e site-portal-parity::a-running-maintenance-notice
// @e2e portal-notices::a-notice-disappears-when-its-window-ends
// @e2e portal-notices::a-draft-is-not-shown
// @e2e portal-notices::visitors-read-about-planned-maintenance
test('visitors read the maintenance notice, and an expired or draft one is gone', async ({
	page,
	request,
}) => {
	await writeNotice(request, {})
	await writeNotice(request, {
		message: 'This notice is still a draft.',
		status: 'draft',
	})
	await writeNotice(request, {
		message: 'This notice has ended.',
		startsAt: new Date(Date.now() - 7200 * 1000).toISOString(),
		endsAt: new Date(Date.now() - 3600 * 1000).toISOString(),
	})

	await noticeListed(
		request,
		'Saturday from 22:00 to 02:00 you cannot submit requests.',
	)
	const site = await request.get(`${APP}/api/content/site?portal=${ENABLED}`)
	const messages = ((await site.json()).notices ?? []).map(
		(n: { message: string }) => n.message,
	)
	expect(messages).toContain(
		'Saturday from 22:00 to 02:00 you cannot submit requests.',
	)
	expect(messages).not.toContain('This notice has ended.')
	expect(messages).not.toContain('This notice is still a draft.')

	await page.goto(`${APP}/site?portal=${ENABLED}`)
	await expect(page.getByTestId('site-notices')).toContainText(
		'Saturday from 22:00 to 02:00',
	)
	await expect(page.getByTestId('site-notices')).not.toContainText(
		'This notice has ended.',
	)
	await expect(page.getByTestId('site-notices')).not.toContainText(
		'This notice is still a draft.',
	)

	// Above the content: the notice band sits higher on the page than the
	// page body, on the home page and on an inner page alike.
	for (const route of ['', '&route=/over-ons']) {
		await page.goto(`${APP}/site?portal=${ENABLED}${route}`)
		const notices = page.getByTestId('site-notices')
		const content = page.getByTestId('site-page')
		await expect(notices).toContainText('Saturday from 22:00 to 02:00')
		await expect(content).toBeVisible()
		const noticeBox = await notices.boundingBox()
		const contentBox = await content.boundingBox()
		expect(noticeBox).not.toBeNull()
		expect(contentBox).not.toBeNull()
		expect(noticeBox!.y + noticeBox!.height).toBeLessThanOrEqual(
			contentBox!.y + 1,
		)
	}

	// @e2e example-site::the-closure-notice-is-a-full-width-bar
	// One notice style: a bar across the full width, as the board's banner,
	// not a boxed alert card.
	const bar = page.getByTestId('site-notice').first()
	await expect(bar).not.toHaveClass(/utrecht-alert/)
	const barBox = await bar.boundingBox()
	const viewport = page.viewportSize()
	expect(barBox).not.toBeNull()
	expect(viewport).not.toBeNull()
	expect(barBox!.x).toBeLessThanOrEqual(1)
	expect(barBox!.width).toBeGreaterThanOrEqual(viewport!.width - 20)
})

// @e2e portal-notices::a-closed-notice-stays-closed-while-browsing
test('a closed notice stays closed while browsing, and a second one still shows', async ({
	page,
	request,
}) => {
	await writeNotice(request, {
		message: 'The phone line is closed on Monday.',
		level: 'info',
	})
	await noticeListed(request, 'The phone line is closed on Monday.')

	await page.goto(`${APP}/site?portal=${ENABLED}`)
	const first = page
		.getByTestId('site-notice')
		.filter({ hasText: 'Saturday from 22:00 to 02:00' })
	await first.getByRole('button').click()
	await expect(first).toHaveCount(0)

	await page.reload()
	await expect(page.getByTestId('site-notices')).not.toContainText(
		'Saturday from 22:00 to 02:00',
	)
	await expect(page.getByTestId('site-notices')).toContainText(
		'The phone line is closed on Monday.',
	)

	// Another page of the same site: the closed notice stays closed, the
	// second one still shows.
	await page.goto(`${APP}/site?portal=${ENABLED}&route=/over-ons`)
	await expect(page.getByTestId('site-notices')).toContainText(
		'The phone line is closed on Monday.',
	)
	await expect(page.getByTestId('site-notices')).not.toContainText(
		'Saturday from 22:00 to 02:00',
	)
})

test('an end before the start is refused', async ({ request }) => {
	const res = await request.post(`${OR_OBJECTS}/portalNotice`, {
		headers: ADMIN_HEADERS,
		data: {
			portal: ENABLED,
			message: 'Backwards',
			level: 'info',
			startsAt: new Date(Date.now() + 3600 * 1000).toISOString(),
			endsAt: new Date(Date.now()).toISOString(),
			surfaces: ['site'],
			status: 'draft',
		},
	})
	expect(res.ok()).toBeFalsy()
	expect(await res.text()).toContain('The end must be after the start.')
})
