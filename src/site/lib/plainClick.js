/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A link click the site handles itself: a plain left click. A click with
 * Ctrl, Cmd or Shift, or with another button, stays the browser's (a new
 * tab or window).
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-inbox-must-merge-every-apps-messages-req-srp-030
 */

/**
 * Whether the site takes this click; when it does, the browser's own
 * navigation is stopped.
 *
 * @param {MouseEvent|undefined} event The click.
 * @return {boolean} True for a plain left click (now prevented).
 */
export function takePlainClick(event) {
	if (
		event?.ctrlKey
		|| event?.metaKey
		|| event?.shiftKey
		|| (event?.button ?? 0) !== 0
	) {
		return false
	}
	event?.preventDefault?.()
	return true
}
