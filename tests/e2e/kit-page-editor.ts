// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The kit page editor's widget menu, as the designer and the portal edit mode
// draw it since page-grid-on-the-shared-page-editor (REQ-PIE-013): each
// placed widget has a "…" menu with Configure, Duplicate and Remove.

import type { Page } from '@playwright/test'

import { expect } from '@playwright/test'

/**
 * Choose an item from a placed widget's menu.
 *
 * @param page the page
 * @param id the placement id
 * @param item configure, duplicate or remove
 */
export async function widgetMenu(
	page: Page,
	id: string,
	item: 'configure' | 'duplicate' | 'remove',
): Promise<void> {
	const menu = page.getByTestId(`cn-page-editor-menu-${id}`)
	await expect(menu).toBeVisible()
	await menu.getByRole('button').first().click()
	await page.getByTestId(`cn-page-editor-${item}-${id}`).click()
}

/**
 * Open the settings of a placed widget through its menu.
 *
 * @param page the page
 * @param id the placement id
 */
export async function configureWidget(page: Page, id: string): Promise<void> {
	await widgetMenu(page, id, 'configure')
}
