// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// (20 December 2026 is a Sunday; the board draws "za" from an older calendar.)
// The next planned maintenance in one line (board commonground/PtTickets
// "Storingen en onderhoud": "Gepland: zo 20 dec 02.00 uur, update naar
// 33.0.2, 10 minuten.").
//
// @spec openspec/changes/archive/2026-12-26-aside-note-planned-maintenance/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-the-next-planned-maintenance

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const {
	cardActions,
	maintenanceCard,
	windowSpanCard,
	withFieldHrefs,
	nextWindow,
	plannedLine,
	windowChanges,
	windowRange,
} = await import('../src/site/widgets/nlOwnMaintenance/maintenance.js')
const { default: strings } = await import('../src/site/components/mijn/strings.js')

/**
 * A translator over the mijn strings, as mijnTranslator does without a site catalogue.
 *
 * @param {string} lang The language.
 * @return {(key: string, vars?: object) => string} The translator.
 */
function trIn(lang) {
	return (key, vars) => {
		let text = strings[lang][key] ?? key
		for (const [name, value] of Object.entries(vars || {})) {
			text = text.split(`{${name}}`).join(String(value))
		}
		return text
	}
}

// Local time, so the line reads the same in every time zone the test runs in.
const at = (y, m, d, h, min) => new Date(y, m - 1, d, h, min).toISOString()
const now = new Date(2026, 11, 15, 9, 0)

const window = {
	environment: 'env-1',
	title: 'Maandelijkse update',
	startsAt: at(2026, 12, 20, 2, 0),
	endsAt: at(2026, 12, 20, 2, 10),
	changes: [
		{ target: 'opencatalogi', fromVersion: '2.3.0', toVersion: '2.4.0' },
		{ target: 'nextcloud', fromVersion: '33.0.1', toVersion: '33.0.2' },
	],
	downtimeMinutes: 10,
	status: 'planned',
}

test('the line reads as the board in Dutch and English', () => {
	assert.equal(
		plannedLine(window, trIn('nl'), 'nl'),
		'Gepland: zo 20 dec 02.00 uur, update naar 33.0.2, 10 minuten.',
	)
	assert.equal(
		plannedLine(window, trIn('en'), 'en'),
		'Planned: Sun 20 Dec 02:00, update to 33.0.2, 10 minutes.',
	)
})

test('without a Nextcloud update the title says what; downtime words', () => {
	const own = { ...window, changes: [], downtimeMinutes: 0 }
	assert.equal(
		plannedLine(own, trIn('nl'), 'nl'),
		'Gepland: zo 20 dec 02.00 uur, maandelijkse update, zonder onderbreking.',
	)
	assert.equal(
		plannedLine({ ...own, downtimeMinutes: 1 }, trIn('nl'), 'nl'),
		'Gepland: zo 20 dec 02.00 uur, maandelijkse update, 1 minuut.',
	)
	assert.equal(
		plannedLine({ ...own, downtimeMinutes: null }, trIn('nl'), 'nl'),
		'Gepland: zo 20 dec 02.00 uur, maandelijkse update.',
	)
})

test('no window says nothing is planned', () => {
	assert.equal(plannedLine(null, trIn('nl'), 'nl'), 'Geen onderhoud gepland.')
	assert.equal(plannedLine(null, trIn('en'), 'en'), 'No maintenance planned.')
})

test('the next window is the earliest planned one not yet over', () => {
	const rows = [
		{
			...window,
			startsAt: at(2026, 12, 27, 2, 0),
			endsAt: at(2026, 12, 27, 3, 0),
			title: 'later',
		},
		{ ...window, title: 'next' },
		{
			...window,
			startsAt: at(2026, 12, 10, 2, 0),
			endsAt: at(2026, 12, 10, 3, 0),
			title: 'over',
		},
		{
			...window,
			startsAt: at(2026, 12, 16, 2, 0),
			status: 'cancelled',
			title: 'cancelled',
		},
		{
			...window,
			startsAt: at(2026, 12, 15, 8, 0),
			endsAt: at(2026, 12, 15, 10, 0),
			status: 'completed',
			title: 'done',
		},
		{ ...window, startsAt: 'no date', title: 'broken' },
		null,
	]
	assert.equal(nextWindow(rows, '', now).title, 'next')
	// Running now and still planned: it is the next one.
	const running = {
		...window,
		startsAt: at(2026, 12, 15, 8, 30),
		endsAt: at(2026, 12, 15, 9, 30),
		title: 'running',
	}
	assert.equal(nextWindow([...rows, running], '', now).title, 'running')
	// The route names an environment: only its windows.
	assert.equal(nextWindow(rows, 'env-2', now), null)
	assert.equal(
		nextWindow(
			[{ ...window, environment: 'env-2', title: 'other' }, ...rows],
			'env-2',
			now,
		).title,
		'other',
	)
	assert.equal(nextWindow(null, '', now), null)
})

test('every word the line uses is in all four languages, without em-dashes', () => {
	const keys = [
		'Planned: {what}.',
		'No maintenance planned.',
		'{day} {time}',
		'{hours}:{minutes}',
		'update to {version}',
		'{count} minutes',
		'1 minute',
		'without downtime',
	]
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		for (const key of keys) {
			assert.ok(key in strings[lang], `${lang} lacks "${key}"`)
			assert.ok(
				!strings[lang][key].includes('—'),
				`${lang} "${key}" has an em-dash`,
			)
		}
	}
})

test('the widget is a public site widget with a loader and a label', () => {
	const loaders = readFileSync(
		new URL('../src/site/widgets/loaders.js', import.meta.url),
		'utf8',
	)
	assert.match(
		loaders,
		/nlOwnMaintenance: \(\) => import\('\.\/nlOwnMaintenance\/NlOwnMaintenance\.vue'\)/,
	)
	const labels = readFileSync(
		new URL('../src/lib/widgetLabels.js', import.meta.url),
		'utf8',
	)
	assert.match(labels, /nlOwnMaintenance: 'Gepland onderhoud van je omgeving'/)
})

// @spec openspec/changes/maintenance-card/specs/portal-contribution-contract/spec.md#requirement-the-next-maintenance-may-draw-as-a-card-with-what-it-means-and-what-to-do
test('the card display names the update and its moment, then what it means (board commonground/PtStart)', () => {
	const card = maintenanceCard(
		{
			startsAt: at(2026, 12, 19, 2, 0),
			changes: [{ target: 'nextcloud', toVersion: '33.0.2' }],
			downtimeMinutes: 10,
			testedOnTestEnvironmentAt: at(2026, 12, 12, 10, 0),
		},
		trIn('nl'),
		'nl',
		now,
	)
	assert.equal(card.title, 'Nextcloud 33.0.2, zaterdag 19 december, 02.00 uur')
	assert.equal(
		card.text,
		'Je omgeving is 10 minuten niet bereikbaar. Je testomgeving kreeg de update al: kijk of je koppelingen nog werken.',
	)
	const en = maintenanceCard(
		{
			startsAt: at(2026, 12, 19, 2, 0),
			title: 'Monthly update',
			downtimeMinutes: 0,
		},
		trIn('en'),
		'en',
		now,
	)
	assert.equal(en.title, 'Monthly update, Saturday 19 December, 02:00')
	assert.equal(en.text, 'Your environment stays reachable.')
	assert.equal(maintenanceCard(null, trIn('nl'), 'nl', now), null)
})

test('a test run still to come says nothing about the test environment', () => {
	const card = maintenanceCard(
		{
			startsAt: at(2026, 12, 19, 2, 0),
			title: 'Update',
			testedOnTestEnvironmentAt: at(2026, 12, 18, 2, 0),
		},
		trIn('nl'),
		'nl',
		now,
	)
	assert.equal(card.text, '')
})

test('the card links keep their words in the page language and only a safe address', () => {
	const links = cardActions(
		[
			{
				label: 'Wat verandert er',
				labels: { en: 'What changes' },
				href: '/mijn/stackiq/clientEnvironments',
			},
			{ label: 'Verplaatsen', href: 'javascript:alert(1)' },
			{ label: 'Elders', href: '//evil.example' },
			{ label: '', href: '/x' },
		],
		'en',
	)
	assert.deepEqual(
		links.map((link) => [link.label, link.href]),
		[['What changes', '/mijn/stackiq/clientEnvironments']],
	)
})

test('mijn-commonground draws its next update as the dark card with two links', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const props = site.portal.overview.find(
		(entry) => entry.widget?.widgetKey === 'nlOwnMaintenance',
	).widget.props
	assert.equal(props.display, 'card')
	assert.deepEqual(
		props.actions.map((action) => action.href),
		['/mijn/stackiq/clientEnvironments', '/onderhoud-verplaatsen'],
	)
	assert.equal(site.portal.texts.en['Volgende update'], 'Next update')
	assert.equal(
		site.portal.tokens['--nldesign-website-own-maintenance-card-background'],
		'#143462',
	)
	for (const lang of ['nl', 'en', 'fr', 'de']) {
		for (const key of [
			'{day}, {time}',
			'Nextcloud {version}',
			'Your environment is unreachable for {count} minutes.',
			'Your environment stays reachable.',
			'Your test environment already had this update: check that your connections still work.',
		]) {
			assert.equal(typeof strings[lang][key], 'string', `${lang}: ${key}`)
		}
	}
})

test('mijn-conduction draws Volgende stap as the light card with the hexagon and one text link', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const entry = site.portal.overview.find(
		(item) => item.widget?.widgetKey === 'nlOwnMaintenance',
	)
	assert.equal(entry.place, 'aside')
	const props = entry.widget.props
	assert.equal(props.label, 'Volgende stap')
	assert.equal(props.display, 'card')
	assert.equal(props.mark, 'hex')
	assert.equal(props.linkStyle, 'link')
	assert.deepEqual(
		props.actions.map((action) => [action.label, action.href]),
		[['Bekijk het plan', '/mijn/stackiq/clientEnvironments']],
	)
	assert.equal(site.portal.texts.en['Volgende stap'], 'Next step')
	assert.equal(
		site.portal.tokens[
			'--nldesign-website-own-maintenance-card-mark-background'
		],
		'#0a172f',
	)
	assert.equal(
		site.portal.overview.some(
			(item) =>
				item.type === 'collection'
				&& item.collection === 'clientMaintenance',
		),
		false,
	)
})

test('the hexagon is opt-in: mijn-commonground keeps its card without one', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	for (const entry of site.portal.overview) {
		assert.notEqual(entry.widget?.props?.mark, 'hex')
	}
	const vue = readFileSync(
		new URL(
			'../src/site/widgets/nlOwnMaintenance/NlOwnMaintenance.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(vue, /v-if="hexMark"/)
	assert.match(vue, /mark: \{ type: String, default: '' \}/)
	assert.match(vue, /v-if="links.length > 0 && textLinks"/)
	assert.match(vue, /pq-maintenance__action--link/)
})

// @spec openspec/changes/maintenance-card-window-range/specs/portal-contribution-contract/spec.md#requirement-the-maintenance-card-may-title-the-window-as-its-time-span
test('a window-shaped card titles the time span and names the new versions (board conduction/PtEnvironment)', () => {
	const window = {
		startsAt: at(2026, 12, 18, 20, 0),
		endsAt: at(2026, 12, 18, 22, 0),
		changes: [
			{ target: 'nextcloud', fromVersion: '31.0.4', toVersion: '32.0.0' },
			{ target: 'dossiq', toVersion: '2.5.0' },
			{ target: 'openregister', toVersion: '3.2.0' },
		],
		downtimeMinutes: 15,
	}
	const nl = windowSpanCard(window, { tr: trIn('nl'), locale: 'nl', now })
	assert.equal(nl.title, 'Vrijdag 18 december, 20.00 tot 22.00')
	assert.equal(
		nl.text,
		'Nextcloud 32, Dossiq 2.5 en OpenRegister 3.2. Je omgeving is 15 minuten niet bereikbaar.',
	)
	const en = windowSpanCard(window, { tr: trIn('en'), locale: 'en', now })
	assert.equal(en.title, 'Friday 18 December, 20:00 to 22:00')
	assert.equal(
		en.text,
		'Nextcloud 32, Dossiq 2.5 and OpenRegister 3.2. Your environment is unreachable for 15 minutes.',
	)
	// Without the shape the card keeps its update-and-moment title.
	assert.match(
		maintenanceCard(window, trIn('nl'), 'nl', now).title,
		/^Nextcloud 32\.0\.0, vrijdag 18 december/,
	)
})

test('a window without an end on the same day keeps the update-and-moment title', () => {
	const noEnd = { startsAt: at(2026, 12, 18, 20, 0), title: 'Update' }
	assert.equal(windowRange(noEnd, { tr: trIn('nl'), locale: 'nl' }), '')
	assert.equal(windowSpanCard(noEnd, { tr: trIn('nl'), locale: 'nl', now }), null)
	assert.equal(windowSpanCard(null, { tr: trIn('nl'), locale: 'nl' }), null)
	const overnight = {
		startsAt: at(2026, 12, 18, 23, 0),
		endsAt: at(2026, 12, 19, 1, 0),
	}
	assert.equal(windowRange(overnight, { tr: trIn('nl'), locale: 'nl' }), '')
	assert.equal(windowChanges({ changes: [{ target: 'x' }, null] }, 'nl'), '')
	assert.equal(
		windowChanges(
			{ changes: [{ target: 'opencatalogi', toVersion: '2.4.1' }] },
			'nl',
		),
		'OpenCatalogi 2.4.1.',
	)
})

test('a card link may take its address from a field of the window, else its own href', () => {
	const actions = [
		{
			label: 'Lees het draaiboek',
			field: 'runbookUrl',
			href: '/mijn/stackiq/clientMaintenance',
		},
	]
	assert.equal(
		cardActions(
			withFieldHrefs(actions, { runbookUrl: 'https://docs.example/runbook' }),
			'nl',
		)[0].href,
		'https://docs.example/runbook',
	)
	assert.equal(
		cardActions(
			withFieldHrefs(actions, { runbookUrl: 'javascript:alert(1)' }),
			'nl',
		).length,
		0,
	)
	assert.equal(
		cardActions(withFieldHrefs(actions, {}), 'nl')[0].href,
		'/mijn/stackiq/clientMaintenance',
	)
	assert.equal(
		cardActions(actions, 'nl')[0].href,
		'/mijn/stackiq/clientMaintenance',
	)
})
