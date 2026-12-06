// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// What the public page grid hands a block: WidgetGrid's own propsFor(), run
// against a grid state the test names. Tests assert the props a block gets,
// not the shape of the code that builds them.

import { loadSfc } from './render-sfc.mjs'

// The library's public entry imports `.vue` files node cannot load; the grid
// only needs these names from it.
const LIBRARY_STUB = {
	'@conduction/nextcloud-vue/public': [
		'export const siteBlockIsBand = () => false',
		'export const siteBlockRegistry = {}',
		'export const CnSiteIcon = {}',
		'export const CnSiteSearch = {}',
		'export const CnSiteSection = {}',
	].join('\n'),
	'@conduction/nextcloud-vue': "export const cnRenderMarkdown = () => ''\n",
}

let grid = null

/**
 * The props the grid mounts a block with.
 *
 * @param {string} widgetKey The block's registry key.
 * @param {object} [props] The placement's authored props.
 * @param {object} [state] The grid's own state (portal, signedIn, signInRoutes, ...).
 * @return {Promise<object>} The props the block receives.
 */
export async function hostProps(widgetKey, props = {}, state = {}) {
	grid = grid || (await loadSfc('src/site/components/WidgetGrid.vue', LIBRARY_STUB))
	const vm = { signInRoutes: [], ...state }
	vm.hostContext = () => grid.methods.hostContext.call(vm)
	return grid.methods.propsFor.call(vm, { widgetKey, props })
}
