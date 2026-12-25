// SPDX-License-Identifier: EUPL-1.2
//
// What the export row and "Download everything" say after a press
// (download-everything-we-hold). Imports nothing, so
// tests/download-link.spec.mjs runs it as a plain node script.
//
// @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#3

/** The line per state, as a translation key. */
export const EXPORT_LINES = {
	asking: 'Asking for your data…',
	sent: 'We are making one zip of your data. Within the hour you get an e-mail with a link to download it.',
	too_soon:
		'You asked for your data less than an hour ago. The link is in your e-mail.',
	no_address: 'We have no e-mail address to send the link to. Add one first.',
	failed: 'Your data could not be requested. Try again later.',
	saving: 'Your data is being downloaded…',
	saved: 'Your data has been downloaded.',
	gone: 'This download link no longer works. Ask for your data again.',
}

/**
 * The state an answer to the request leaves.
 *
 * @param {{ok: boolean, status: number}|null} answer The api's answer.
 * @return {string}
 */
export function exportStateOf(answer) {
	if (answer?.ok) {
		return 'sent'
	}
	if (answer?.status === 429) {
		return 'too_soon'
	}
	if (answer?.status === 409) {
		return 'no_address'
	}
	return 'failed'
}
