/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Open a tab of a detail page. Since @conduction/nextcloud-vue 2.312 a detail
 * page keeps as many tabs in its strip as fit and lists the rest under "More"
 * as menu items, so the same tab is a `tab` on a wide strip and a `menuitem`
 * on a narrower one, depending on the width and on how many tabs a record
 * shows. A spec asks for the tab by name and does not care which.
 */

import type { Page } from '@playwright/test'

import { expect } from '@playwright/test'

/**
 * Open the named tab of the detail page, from the strip or from "More".
 * Retried until one opens: a tab with a `visibleWhen` appears only once its
 * condition has answered.
 *
 * @param page The page on the record.
 * @param name The tab's name, as text or pattern.
 * @return nothing
 */
export async function openDetailTab(
	page: Page,
	name: string | RegExp,
): Promise<void> {
	const tab = page.getByRole('tab', { name })
	const more = page.getByRole('tab', { name: /^\s*(More|Meer)\s*$/ })
	await expect
		.poll(
			async () => {
				if (await tab.isVisible()) {
					await tab.click()
					return true
				}
				if (await more.isVisible()) {
					await more.click()
					const item = page.getByRole('menuitem', { name })
					if (await item.isVisible()) {
						await item.click()
						return true
					}
					await page.keyboard.press('Escape')
				}
				return false
			},
			{
				message: `the detail page lists ${String(name)} as a tab or under More`,
				timeout: 30_000,
			},
		)
		.toBe(true)
}
