// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The support block of the signed-in area: when support answers and whom to
// call during an outage, both read from the site's configuration (`support`).
// Plain functions without Vue, so node tests them.

/**
 * What the block shows, or null when the site configures neither part.
 *
 * @param {object|null|undefined} support The public site's `support`.
 * @param {boolean} signedIn Whether a client is signed in.
 * @return {{hours: string, outage: {text: string, href: string}|null}|null} The block.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
export function supportBlockOf(support, signedIn) {
	if (!signedIn || !support || typeof support !== 'object') {
		return null
	}
	const hours = typeof support.hours === 'string' ? support.hours.trim() : ''
	const line = support.outage && typeof support.outage === 'object' ? support.outage : null
	const text = line && typeof line.text === 'string' ? line.text.trim() : ''
	const outage = text
		? { text, href: typeof line.href === 'string' ? line.href : '' }
		: null
	if (!hours && !outage) {
		return null
	}
	return { hours, outage }
}
