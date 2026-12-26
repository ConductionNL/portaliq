/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * A link click the site handles itself: a plain left click. A click with
 * Ctrl, Cmd or Shift, or with another button, stays the browser's (a new
 * tab or window).
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */

const MODIFIERS = ['ctrlKey', 'metaKey', 'shiftKey']

/**
 * Whether a click carries a modifier key or comes from another button.
 *
 * @param {MouseEvent|undefined} event The click.
 * @return {boolean}
 */
function isModified(event) {
	return MODIFIERS.some((key) => event?.[key]) || (event?.button ?? 0) !== 0
}

/**
 * Whether the site takes this click; when it does, the browser's own
 * navigation is stopped.
 *
 * @param {MouseEvent|undefined} event The click.
 * @return {boolean} True for a plain left click (now prevented).
 */
export function takePlainClick(event) {
	if (isModified(event)) {
		return false
	}
	event?.preventDefault?.()
	return true
}
