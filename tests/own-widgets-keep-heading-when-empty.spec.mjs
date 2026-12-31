// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtStart: "Opslag en gebruikers" and "Contract en facturen"
// keep their heading when they have nothing to show yet or their read failed.
//
// @spec openspec/changes/own-widgets-keep-heading-when-empty/specs/client-environment-status/spec.md#requirement-the-usage-and-facts-blocks-keep-their-heading-when-they-have-nothing-to-show

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

function template(source) {
	return source.slice(source.indexOf('<template>'), source.indexOf('<script>'))
}

for (const [name, path, prefix] of [
	['usage', 'src/site/widgets/nlOwnUsage/NlOwnUsage.vue', 'nl-own-usage'],
	['facts', 'src/site/widgets/nlOwnFacts/NlOwnFacts.vue', 'nl-own-facts'],
]) {
	test(`the ${name} block draws its heading before the empty and failed lines`, () => {
		const markup = template(read(path))
		const signedIn = markup.indexOf('<template v-else>')
		const heading = markup.indexOf('<WidgetHeading')
		const failed = markup.indexOf(`data-testid="${prefix}-failed"`)
		const none = markup.indexOf(`data-testid="${prefix}-none"`)
		const close = markup.lastIndexOf('</template>', markup.lastIndexOf('</div>'))
		assert.ok(signedIn > 0, 'the signed-in branch has no condition of its own')
		assert.ok(heading > signedIn, 'the heading sits in the signed-in branch')
		assert.ok(
			failed > heading && none > heading,
			'the empty and failed lines come after the heading',
		)
		assert.ok(
			failed < close && none < close,
			'the empty and failed lines sit inside the signed-in branch',
		)
	})

	test(`the ${name} block still shows only the sign-in prompt when signed out`, () => {
		const markup = template(read(path))
		const prompt = markup.indexOf('<SignInPrompt v-if="!signedIn"')
		assert.ok(prompt > 0 && prompt < markup.indexOf('<WidgetHeading'))
	})
}

test('mijn-commonground names its contract card in English too', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const facts = site.portal.overview.find(
		(block) => block.widget?.widgetKey === 'nlOwnFacts',
	)
	assert.equal(facts.widget.props.label, 'Contract en facturen')
	assert.deepEqual(facts.widget.props.labels, { en: 'Contract and invoices' })
})
