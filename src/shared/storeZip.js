// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// One zip from several files, in the browser and without a library: every
// file is stored as it is (the papers a client downloads, PDF and UBL, are
// compressed or small already). It backs "download all invoices of a year"
// (client-support-contract REQ-CSP-007).
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download

const CRC_TABLE = (() => {
	const table = new Uint32Array(256)
	for (let n = 0; n < 256; n++) {
		let c = n
		for (let k = 0; k < 8; k++) {
			c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1
		}
		table[n] = c >>> 0
	}
	return table
})()

/**
 * @param {Uint8Array} bytes The data.
 * @return {number} Its CRC-32.
 */
export function crc32(bytes) {
	let crc = 0xffffffff
	for (let i = 0; i < bytes.length; i++) {
		crc = CRC_TABLE[(crc ^ bytes[i]) & 0xff] ^ (crc >>> 8)
	}
	return (crc ^ 0xffffffff) >>> 0
}

/**
 * The file name as it is stored in the zip: no folders, no path tricks.
 *
 * @param {unknown} name The wanted name.
 * @param {number} index The file's place, for a file without a usable name.
 * @return {string} A plain name.
 */
export function zipEntryName(name, index) {
	const plain = String(name ?? '')
		.split(/[\\/]/)
		.pop()
		.split('')
		.filter((char) => char.charCodeAt(0) > 31)
		.join('')
		.trim()
	return plain === '' || plain === '.' || plain === '..'
		? `file-${index + 1}`
		: plain
}

/**
 * Names that do not repeat: a second `a.pdf` becomes `a (2).pdf`.
 *
 * @param {string[]} names The names.
 * @return {string[]} The same names, made unique.
 */
export function uniqueNames(names) {
	const seen = new Map()
	return names.map((name) => {
		const count = (seen.get(name) ?? 0) + 1
		seen.set(name, count)
		if (count === 1) {
			return name
		}
		const dot = name.lastIndexOf('.')
		return dot > 0
			? `${name.slice(0, dot)} (${count})${name.slice(dot)}`
			: `${name} (${count})`
	})
}

const ENCODER = new TextEncoder()

/**
 * @param {{name: Uint8Array, data: Uint8Array}} entry One file, its name encoded.
 * @return {Uint8Array} The local header, the name and the data.
 */
function localPart(entry) {
	const head = new DataView(new ArrayBuffer(30))
	head.setUint32(0, 0x04034b50, true)
	head.setUint16(4, 20, true)
	head.setUint16(6, 0x0800, true)
	head.setUint32(14, crc32(entry.data), true)
	head.setUint32(18, entry.data.length, true)
	head.setUint32(22, entry.data.length, true)
	head.setUint16(26, entry.name.length, true)
	return joinParts([new Uint8Array(head.buffer), entry.name, entry.data])
}

/**
 * @param {{name: Uint8Array, data: Uint8Array}} entry One file, its name encoded.
 * @param {number} offset Where its local part starts in the zip.
 * @return {Uint8Array} The central directory record and the name.
 */
function centralPart(entry, offset) {
	const record = new DataView(new ArrayBuffer(46))
	record.setUint32(0, 0x02014b50, true)
	record.setUint16(4, 20, true)
	record.setUint16(6, 20, true)
	record.setUint16(8, 0x0800, true)
	record.setUint32(16, crc32(entry.data), true)
	record.setUint32(20, entry.data.length, true)
	record.setUint32(24, entry.data.length, true)
	record.setUint16(28, entry.name.length, true)
	record.setUint32(42, offset, true)
	return joinParts([new Uint8Array(record.buffer), entry.name])
}

/**
 * @param {number} count How many files.
 * @param {{size: number, offset: number}} where The central directory's size and start.
 * @return {Uint8Array} The end of central directory record.
 */
function endPart(count, where) {
	const end = new DataView(new ArrayBuffer(22))
	end.setUint32(0, 0x06054b50, true)
	end.setUint16(8, count, true)
	end.setUint16(10, count, true)
	end.setUint32(12, where.size, true)
	end.setUint32(16, where.offset, true)
	return new Uint8Array(end.buffer)
}

/**
 * @param {Uint8Array[]} parts The pieces.
 * @return {Uint8Array} Them one after the other.
 */
function joinParts(parts) {
	const joined = new Uint8Array(parts.reduce((sum, part) => sum + part.length, 0))
	let at = 0
	for (const part of parts) {
		joined.set(part, at)
		at += part.length
	}
	return joined
}

/**
 * @param {Array<{name: string, data: Uint8Array}>} files The files to put in.
 * @return {Uint8Array} A zip holding the files, stored without compression.
 */
export function buildZip(files) {
	const names = uniqueNames(
		files.map((file, index) => zipEntryName(file.name, index)),
	)
	const entries = files.map((file, index) => ({
		name: ENCODER.encode(names[index]),
		data: file.data,
	}))
	const locals = entries.map(localPart)
	const offsets = []
	let offset = 0
	for (const local of locals) {
		offsets.push(offset)
		offset += local.length
	}
	const central = joinParts(
		entries.map((entry, i) => centralPart(entry, offsets[i])),
	)
	return joinParts([
		...locals,
		central,
		endPart(files.length, { size: central.length, offset }),
	])
}
