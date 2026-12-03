// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

/** Side codes 1 to 6 read in pairs; the later ones split where letters and digits meet. */
const PAIRED_PLATES = ['LLDDDD', 'DDDDLL', 'DDLLDD', 'LLDDLL', 'LLLLDD', 'DDLLLL']

/**
 * A Dutch licence plate as it is written, with its dashes (GZ482K as GZ-482-K).
 *
 * @param {string} value The plate, stored without dashes.
 * @return {string} The plate with dashes, or the value as it was when it is no plate.
 */
export function plateWithDashes(value) {
	const code = value.replace(/[\s-]+/g, '').toUpperCase()
	if (!/^[A-Z0-9]{6}$/.test(code)) {
		return value
	}
	const shape = code.replace(/[A-Z]/g, 'L').replace(/\d/g, 'D')
	if (PAIRED_PLATES.includes(shape)) {
		return code.match(/.{2}/g).join('-')
	}
	const runs = code.match(/[A-Z]+|\d+/g)
	return runs.length === 3 ? runs.join('-') : value
}
