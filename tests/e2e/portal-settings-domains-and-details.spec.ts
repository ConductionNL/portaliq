/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portal-settings-domains-and-details: a beheerder adds a domain on a portal's
 * Settings tab and sees it wait for its TXT record, is refused a host name
 * with a scheme, and is refused an embed origin without one.
 *
 * @spec openspec/specs/portal-settings/spec.md#requirement-a-beheerder-sees-and-adds-a-portals-domains-with-their-state-req-pde-001
 * @e2e openspec/specs/portal-settings/spec.md
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { openDetailTab } from './detail-tab.ts'

/**
 * Sign in as admin and open the Settings tab of the first portal.
 *
 * @param page The page.
 * @return nothing
 */
async function openPortalSettings(page: Page): Promise<void> {
	await page.goto('/login')
	await page.fill('#user', 'admin')
	await page.fill('#password', 'admin')
	await page.click('button[type=submit]')
	await page.goto('/apps/portaliq/portals')
	const firstRow = page.locator('tbody tr').first()
	await expect(firstRow).toBeVisible({ timeout: 60_000 })
	await firstRow.click()
	await expect(page).toHaveURL(/\/portals\/[^/]+/)
	await page.waitForLoadState('domcontentloaded')
	await openDetailTab(page, /Settings|Instellingen/)
	await expect(page.getByRole('heading', { name: 'Domains' })).toBeVisible({
		timeout: 60_000,
	})
}

test.describe('portal-settings-domains-and-details', () => {
	test.setTimeout(180_000)

	// @e2e portal-settings::a-hostname-with-a-scheme-is-refused
	test('A hostname with a scheme is refused and nothing is added', async ({
		page,
	}) => {
		await openPortalSettings(page)
		const waiting = page.getByText('Waiting for verification')
		const before = await waiting.count()
		await page
			.getByLabel('Domain', { exact: true })
			.fill('https://nieuw.zuiddrecht.nl/')
		await page.getByRole('button', { name: 'Add domain' }).click()
		await expect(
			page.getByText(
				'Use a plain host name, such as portal.example.nl, without https:// or a path.',
			),
		).toBeVisible()
		await expect(
			page.getByText('_portaliq-verify.nieuw.zuiddrecht.nl'),
		).toHaveCount(0)
		await expect(waiting).toHaveCount(before)
	})

	// @e2e portal-settings::a-new-domain-waits-for-its-record
	test('A new domain waits for its record, showing the TXT name', async ({
		page,
	}) => {
		await openPortalSettings(page)
		await page.getByLabel('Domain', { exact: true }).fill('nieuw.zuiddrecht.nl')
		await page.getByRole('button', { name: 'Add domain' }).click()
		const row = page
			.locator('li, tr, .cn-field-list__row')
			.filter({ hasText: 'nieuw.zuiddrecht.nl' })
			.first()
		await expect(row).toBeVisible({ timeout: 30_000 })
		await expect(row).toContainText('Waiting for verification')
		await expect(row).toContainText('_portaliq-verify.nieuw.zuiddrecht.nl')
		await row.getByRole('button', { name: 'Remove' }).click()
		await expect(page.getByText('nieuw.zuiddrecht.nl')).toHaveCount(0, {
			timeout: 30_000,
		})
	})

	// @e2e portal-settings::an-embed-origin-is-checked
	test('An embed origin without a scheme is refused with the expected shape', async ({
		page,
	}) => {
		await openPortalSettings(page)
		const group = page
			.getByText('May be embedded on', { exact: true })
			.locator('xpath=ancestor::*[.//button][1]')
		await group.getByRole('button', { name: /Add$/ }).first().click()
		await group
			.getByPlaceholder('https://www.example.nl', { exact: true })
			.fill('www.example.nl')
		await group.getByRole('button', { name: 'Add', exact: true }).click()
		await expect(
			page.getByText('An address looks like https://www.example.nl.'),
		).toBeVisible()
	})

	// @e2e portal-settings::an-empty-name-is-refused
	test('An empty name is refused and nothing is saved', async ({ page }) => {
		await openPortalSettings(page)
		const name = page.getByLabel('Name', { exact: true }).first()
		await expect(name).toBeVisible()
		const kept = await name.inputValue()
		const writes: string[] = []
		page.on('request', (request) => {
			if (
				['PUT', 'PATCH', 'POST'].includes(request.method())
				&& request.url().includes('/openregister/')
			) {
				writes.push(request.url())
			}
		})
		await name.fill('')
		await page.getByRole('button', { name: 'Save', exact: true }).first().click()
		await expect(page.getByText('The portal is saved.')).toHaveCount(0)
		await expect(page.getByText('Fill this in.')).toBeVisible()
		expect(writes).toEqual([])
		await page.reload()
		await page.waitForLoadState('domcontentloaded')
		await openDetailTab(page, /Settings|Instellingen/)
		await expect(page.getByLabel('Name', { exact: true }).first()).toHaveValue(
			kept,
		)
	})

	// @e2e portal-settings::the-list-is-shown
	test('A listed chief editor and editor are shown with their role', async ({
		page,
	}) => {
		await openPortalSettings(page)
		const card = page
			.getByRole('heading', { name: 'Administrators' })
			.locator('xpath=ancestor::*[.//button[normalize-space()="Add"]][1]')
		await card.getByRole('button', { name: /Add$/ }).first().click()
		await page
			.getByTestId('cn-field-list-input-userId')
			.getByRole('textbox')
			.fill('pieter.jansen')
		await page
			.getByTestId('cn-field-list-input-displayName')
			.getByRole('textbox')
			.fill('Pieter Jansen')
		await page
			.getByTestId('cn-field-list-input-role')
			.getByRole('combobox')
			.click()
		await page.getByRole('option', { name: 'Chief editor' }).click()
		await card.getByRole('button', { name: 'Add', exact: true }).click()
		const pieter = page
			.locator('li, tr, .cn-field-list__row')
			.filter({ hasText: 'Pieter Jansen' })
			.first()
		await expect(pieter).toBeVisible({ timeout: 30_000 })
		await expect(pieter).toContainText('Chief editor')
		await card.getByRole('button', { name: /Add$/ }).first().click()
		await page
			.getByTestId('cn-field-list-input-userId')
			.getByRole('textbox')
			.fill('anouk.bakker')
		await page
			.getByTestId('cn-field-list-input-displayName')
			.getByRole('textbox')
			.fill('Anouk Bakker')
		await page
			.getByTestId('cn-field-list-input-role')
			.getByRole('combobox')
			.click()
		await page.getByRole('option', { name: 'Editor', exact: true }).click()
		await card.getByRole('button', { name: 'Add', exact: true }).click()
		const anouk = page
			.locator('li, tr, .cn-field-list__row')
			.filter({ hasText: 'Anouk Bakker' })
			.first()
		await expect(anouk).toBeVisible({ timeout: 30_000 })
		await expect(anouk).toContainText('Editor')
		await expect(anouk).not.toContainText('Chief editor')
		await anouk.getByRole('button', { name: 'Remove' }).click()
		await expect(page.getByText('Anouk Bakker')).toHaveCount(0, {
			timeout: 30_000,
		})
		await pieter.getByRole('button', { name: 'Remove' }).click()
		await expect(page.getByText('Pieter Jansen')).toHaveCount(0, {
			timeout: 30_000,
		})
	})
})
