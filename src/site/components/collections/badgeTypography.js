// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * The custom properties that carry a badge column's type, each read from the
 * set's `--nldesign-website-table-badge-<field>-...` token with the old look as
 * its fallback.
 *
 * @param {string} field The badge column's modifier.
 * @return {Record<string, string>} The custom properties.
 */
export function badgeTypography(field) {
	const token = (name, fallback) =>
		`var(--nldesign-website-table-badge-${field}-${name}, ${fallback})`
	return {
		'--pq-badge-font-family': token('font-family', 'inherit'),
		'--pq-badge-font-size': token('font-size', 'inherit'),
		'--pq-badge-font-weight': token('font-weight', 'inherit'),
		'--pq-badge-letter-spacing': token('letter-spacing', 'normal'),
		'--pq-badge-text-transform': token('text-transform', 'none'),
	}
}
