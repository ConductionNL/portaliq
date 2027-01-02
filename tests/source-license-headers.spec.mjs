#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// source-license-headers.spec.mjs: every PHP file under lib/ carries the
// EUPL-1.2 header in its top docblock, the two files the spec names
// included.
//
// @spec openspec/specs/source-license-headers/spec.md#requirement-every-lib-php-file-carries-the-eupl-12-spdx-header
//
// Usage:
//   node --test tests/source-license-headers.spec.mjs

import assert from 'node:assert/strict'
import { readdirSync, readFileSync } from 'node:fs'
import { join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const LIB = join(fileURLToPath(new URL('../', import.meta.url)), 'lib')

/**
 * @param {string} dir The folder to walk.
 * @return {string[]} Every PHP file under it.
 */
function phpFiles(dir) {
	return readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
		const path = join(dir, entry.name)
		if (entry.isDirectory()) {
			return phpFiles(path)
		}
		return entry.name.endsWith('.php') ? [path] : []
	})
}

/**
 * @param {string} path The PHP file.
 * @return {string} Its top docblock.
 */
function header(path) {
	const source = readFileSync(path, 'utf8')
	return source.slice(0, source.indexOf('*/') + 2)
}

// The patterns below name SPDX tags; REUSE must not read them as this file's own licence.
// REUSE-IgnoreStart
test('the two files the spec names declare their licence', () => {
	for (const name of ['Repair/InitializeActions.php', 'Service/ActionAuthService.php']) {
		const docblock = header(join(LIB, name))
		assert.match(docblock, /@license\s+EUPL-1\.2/, name)
		assert.match(docblock, /@copyright/, name)
		assert.match(docblock, /SPDX-License-Identifier: EUPL-1\.2/, name)
	}
})

test('every PHP file under lib/ carries the SPDX header', () => {
	const files = phpFiles(LIB)
	assert.ok(files.length > 0, 'lib/ holds PHP files')
	const missing = files.filter((file) => {
		const docblock = header(file)
		return !/SPDX-License-Identifier: EUPL-1\.2/.test(docblock)
			|| !/SPDX-FileCopyrightText: .*Conduction B\.V\./.test(docblock)
			|| !/@license\s+EUPL-1\.2/.test(docblock)
			|| !/@copyright/.test(docblock)
	})
	assert.deepEqual(missing.map((file) => file.slice(LIB.length + 1)), [])
})
// REUSE-IgnoreEnd
