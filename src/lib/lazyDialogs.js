/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The toasts and the confirmation dialog of `@nextcloud/dialogs`, loaded on
 * first use. The package is one ~290 KB module (its file picker comes with
 * it), and the admin entry only ever needs it after a click, so every admin
 * page paid for parsing it at boot (speed budget, tests/performance).
 *
 * Each function takes the arguments of its namesake and answers a promise of
 * what that returns; the action handlers that receive them ignore a toast's
 * return value and await the confirmation.
 *
 * @spec openspec/specs/build-guards/spec.md#requirement-the-admin-entry-loads-what-one-page-draws-when-that-page-draws-it
 */

/** @type {Promise<object>|null} */
let loading = null

/**
 * The dialogs module with its stylesheet (`nextcloudDialogs.js`), imported once.
 *
 * @param {() => Promise<object>} [importer] Imports the module; a test passes its own.
 * @return {Promise<object>} The module namespace.
 * @spec openspec/specs/build-guards/spec.md#requirement-the-admin-entry-loads-what-one-page-draws-when-that-page-draws-it
 */
export function loadDialogs(
	importer = () =>
		import(/* webpackChunkName: "nextcloud-dialogs" */ './nextcloudDialogs.js'),
) {
	if (!loading) {
		loading = importer().catch((error) => {
			loading = null
			throw error
		})
	}
	return loading
}

/**
 * A function that calls `name` of the dialogs module once it has loaded.
 *
 * @param {string} name The export to call.
 * @return {(...args: Array<unknown>) => Promise<unknown>} The deferred call.
 * @spec openspec/specs/build-guards/spec.md#requirement-the-admin-entry-loads-what-one-page-draws-when-that-page-draws-it
 */
function deferred(name) {
	return (...args) => loadDialogs().then((dialogs) => dialogs[name](...args))
}

export const showConfirmation = deferred('showConfirmation')
export const showError = deferred('showError')
export const showInfo = deferred('showInfo')
export const showSuccess = deferred('showSuccess')
export const showWarning = deferred('showWarning')
