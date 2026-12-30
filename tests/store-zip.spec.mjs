// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// "The year in one download" (client-support-contract, REQ-CSP-007): the zip
// the browser builds from the invoices holds each of them, readable by a
// standard unzip tool.
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download

import assert from 'node:assert/strict'
import { execFileSync } from 'node:child_process'
import { mkdtempSync, readFileSync, writeFileSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { test } from 'node:test'
import { buildZip, crc32, uniqueNames, zipEntryName } from '../src/shared/storeZip.js'

const bytes = (text) => new TextEncoder().encode(text)

test('the checksum is the standard one', () => {
	assert.equal(crc32(bytes('123456789')), 0xcbf43926)
	assert.equal(crc32(new Uint8Array()), 0)
})

test('a name loses its folders and control characters', () => {
	assert.equal(zipEntryName('../../etc/passwd', 0), 'passwd')
	assert.equal(zipEntryName('C:\\x\\2026-118.pdf', 0), '2026-118.pdf')
	assert.equal(zipEntryName('', 2), 'file-3')
	assert.equal(zipEntryName('..', 0), 'file-1')
})

test('a repeated name is made unique', () => {
	assert.deepEqual(uniqueNames(['a.pdf', 'a.pdf', 'b', 'b']), ['a.pdf', 'a (2).pdf', 'b', 'b (2)'])
})

test('seven invoices come out as one zip that holds all seven', () => {
	const files = Array.from({ length: 7 }, (_, i) => ({
		name: `factuur-2026-${110 + i}.pdf`,
		data: bytes(`invoice ${110 + i} ${'x'.repeat(i * 100)}`),
	}))
	const zip = buildZip(files)
	const dir = mkdtempSync(join(tmpdir(), 'zip-'))
	const path = join(dir, 'year.zip')
	writeFileSync(path, zip)
	let listing
	try {
		listing = execFileSync('unzip', ['-l', path], { encoding: 'utf8' })
	} catch (error) {
		if (error.code === 'ENOENT') {
			// No unzip here: read the central directory ourselves.
			const view = new DataView(zip.buffer, zip.byteOffset, zip.byteLength)
			assert.equal(view.getUint32(zip.length - 22, true), 0x06054b50)
			assert.equal(view.getUint16(zip.length - 22 + 10, true), 7)
			return
		}
		throw error
	}
	for (const file of files) {
		assert.ok(listing.includes(file.name), file.name)
	}
	assert.match(listing, /7 files/)
	const extracted = execFileSync('unzip', ['-p', path, 'factuur-2026-113.pdf'])
	assert.equal(extracted.toString(), new TextDecoder().decode(files[3].data))
	assert.equal(readFileSync(path).length, zip.length)
	execFileSync('unzip', ['-tq', path])
})
