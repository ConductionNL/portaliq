// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The house mark takes its shape from the portal's tokens: the hexagon is
// Conduction's mark, so no site component draws it fixed and only Conduction's
// portal sets it (board commonground/PtTickets 'Hoort bij' drew hexagons).
//
// @spec openspec/specs/site-look/spec.md#requirement-the-house-mark-takes-its-shape-from-the-set

import assert from 'node:assert/strict'
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const root = fileURLToPath(new URL('..', import.meta.url))
const read = (path) => readFileSync(join(root, path), 'utf8')
const HEXAGON =
	/polygon\(\s*50%\s+0,\s*100%\s+25%,\s*100%\s+75%,\s*50%\s+100%,\s*0\s+75%,\s*0\s+25%\s*\)/
const TOKEN = '--nldesign-website-house-mark-clip-path'

/**
 * Every .vue, .css and .js file under a directory.
 *
 * @param {string} dir A path under the repository.
 * @return {string[]}
 */
function sources(dir) {
	return readdirSync(join(root, dir)).flatMap((name) => {
		const path = join(dir, name)
		if (statSync(join(root, path)).isDirectory()) {
			return sources(path)
		}
		return /\.(vue|css|js)$/.test(name) ? [path] : []
	})
}

test('no site component draws a fixed hexagon', () => {
	const fixed = sources('src/site').filter((path) =>
		read(path)
			.split('\n')
			.some((line) => /clip-path\s*:/.test(line) && HEXAGON.test(line)),
	)
	assert.deepEqual(fixed, [])
})

test('the house marks read the token, a plain block without it', () => {
	for (const path of [
		'src/site/App.vue',
		'src/site/components/mijn/FiguresBlock.vue',
		'src/site/components/mijn/GreetingBlock.vue',
		'src/site/components/collections/LinkRowsValue.vue',
		'src/site/widgets/nlOwnTeam/NlOwnTeam.vue',
		'src/site/widgets/nlOwnAccount/NlOwnAccount.vue',
		'src/site/widgets/nlOwnMaintenance/NlOwnMaintenance.vue',
		'src/site/components/mijn/NextStepCard.vue',
		'src/site/widgets/nlOwnFacts/NlOwnFacts.vue',
	]) {
		assert.match(
			read(path),
			new RegExp(`clip-path: var\\(${TOKEN}, none\\)`),
			path,
		)
	}
})

test('Conduction sets the hexagon, commonground its diamond, no other portal a hexagon', () => {
	const tokensOf = (name) =>
		JSON.parse(read(`lib/Settings/sites/${name}.json`)).portal?.tokens ?? {}
	assert.match(tokensOf('mijn-conduction')[TOKEN], HEXAGON)
	assert.equal(
		tokensOf('mijn-commonground')[TOKEN],
		'polygon(50% 0, 100% 50%, 50% 100%, 0 50%)',
	)
	for (const file of readdirSync(join(root, 'lib/Settings/sites'))) {
		if (file === 'mijn-conduction.json' || !file.endsWith('.json')) {
			continue
		}
		const tokens = tokensOf(file.replace(/\.json$/, ''))
		const hex = Object.entries(tokens).filter(([, value]) =>
			HEXAGON.test(String(value)),
		)
		assert.deepEqual(hex, [], `${file} sets a hexagon`)
	}
})
