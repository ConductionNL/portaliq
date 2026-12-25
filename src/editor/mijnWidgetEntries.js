/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * What portaliq tells the shared widget registry about every block type a
 * contribution page may hold, as plain data (mijn-pages-on-grid REQ-MPG-001,
 * design D2). Each type is one `mijn<Type>` widget on the `portal-mijn`
 * surface. Its props name the block (`block`: app, page, type, collection,
 * and optionally blockDisplay and blockTogether) and carry the presentation a
 * `blockLayout` entry may carry for that type. The form offers that
 * presentation only; `block` is never one of its fields.
 *
 * `mijnWidgetRegistration.js` adds the renderer and the form. This module
 * imports no component, so a plain node test reads every entry.
 */

import { DISPLAYS } from '../site/lib/blockLayout.js'

/** The surface of the Mijn omgeving pages. */
export const PORTAL_MIJN_SURFACE = 'portal-mijn'

/** The block types of the `portalPage` schema, in its order. */
export const MIJN_BLOCK_TYPES = [
	'collection',
	'action',
	'detail',
	'richText',
	'cta',
	'citizenCase',
	'kpi',
	'calendar',
	'news',
	'tasks',
	'inbox',
	'cases',
	'steps',
	'documents',
	'timeline',
	'messages',
	'greeting',
]

/** The props of a block widget that a `blockLayout` entry may carry. */
export const PRESENTATION_PROPS = [
	'display',
	'label',
	'labels',
	'line',
	'lines',
	'open',
	'drafts',
	'opensRow',
	'rows',
	'reached',
	'count',
	'counts',
	'upload',
]

/** The Dutch name of each display a block may take. */
const DISPLAY_LABELS = {
	list: 'Lijst',
	bars: 'Balken',
	highlight: 'Uitgelicht',
	folder: 'Map',
	compact: 'Compact',
	row: 'Rij',
	pairs: 'Paren',
	checklist: 'Afvinklijst',
}

/**
 * Per block type: the gallery card, the sample a miniature draws, the first
 * size and the presentation fields beyond `display`, `label` and `line`.
 *
 * @type {Record<string, {displayName: string, description: string, synonyms: Array<string>, sample: Array<string>, size: {gridWidth: number, gridHeight: number}, fields?: Array<object>}>}
 */
const BLOCKS = {
	collection: {
		displayName: 'Lijst uit een app',
		description: 'De rijen die een app voor je bewaart, als tabel of lijst.',
		synonyms: ['lijst', 'tabel', 'overzicht', 'rijen'],
		sample: ['Factuur 2026-014', 'Factuur 2026-009', 'Factuur 2025-187'],
		size: { gridWidth: 8, gridHeight: 4 },
	},
	action: {
		displayName: 'Actie',
		description: 'Een knop waarmee de inwoner iets regelt bij een app.',
		synonyms: ['actie', 'knop', 'aanvragen', 'regelen'],
		sample: ['Verhuizing doorgeven'],
		size: { gridWidth: 4, gridHeight: 2 },
	},
	detail: {
		displayName: 'Gegevens',
		description: 'De gegevens van één rij, als paren van label en waarde.',
		synonyms: ['gegevens', 'details', 'kaart'],
		sample: [
			'Naam: Sanne de Vries',
			'Adres: Dorpsstraat 12',
			'Sinds: 3 maart 2024',
		],
		size: { gridWidth: 6, gridHeight: 3 },
	},
	richText: {
		displayName: 'Tekst van de app',
		description: 'Een stuk tekst dat de app op de pagina zet.',
		synonyms: ['tekst', 'uitleg', 'alinea'],
		sample: ['Hier lees je hoe het verder gaat met je aanvraag.'],
		size: { gridWidth: 8, gridHeight: 2 },
	},
	cta: {
		displayName: 'Oproep',
		description:
			'Een opvallende knop die de inwoner naar de volgende stap brengt.',
		synonyms: ['oproep', 'knop', 'volgende stap'],
		sample: ['Rond je aanvraag af'],
		size: { gridWidth: 4, gridHeight: 2 },
	},
	citizenCase: {
		displayName: 'Je zaak',
		description: 'De kop van één zaak, met de stand en de volgende stap.',
		synonyms: ['zaak', 'aanvraag', 'stand'],
		sample: ['Omgevingsvergunning', 'In behandeling'],
		size: { gridWidth: 8, gridHeight: 3 },
	},
	kpi: {
		displayName: 'Cijfers',
		description: 'Een paar getallen in kaarten naast elkaar.',
		synonyms: ['cijfers', 'getallen', 'kpi', 'kaarten'],
		sample: ['3 lopende zaken', '1 open taak', '2 nieuwe berichten'],
		size: { gridWidth: 12, gridHeight: 2 },
	},
	calendar: {
		displayName: 'Agenda',
		description: 'Afspraken en data van vandaag, deze week of deze maand.',
		synonyms: ['agenda', 'afspraken', 'kalender', 'data'],
		sample: ['Di 9:30 Afspraak balie', 'Do 14:00 Huisbezoek'],
		size: { gridWidth: 4, gridHeight: 3 },
	},
	news: {
		displayName: 'Nieuws van de app',
		description: 'Het laatste nieuws dat een app voor de inwoner heeft.',
		synonyms: ['nieuws', 'berichten', 'actueel'],
		sample: ['Nieuwe openingstijden', 'Afvalkalender 2027'],
		size: { gridWidth: 4, gridHeight: 3 },
	},
	tasks: {
		displayName: 'Taken',
		description: 'Wat de inwoner nu kan doen, met de uiterste datum.',
		synonyms: ['taken', 'te doen', 'afvinken', 'checklist'],
		sample: ['Stuur je loonstrook op', 'Teken het besluit'],
		size: { gridWidth: 4, gridHeight: 3 },
		fields: [
			{
				name: 'drafts',
				kind: 'boolean',
				label: 'Ook onafgemaakte formulieren',
			},
		],
	},
	inbox: {
		displayName: 'Postvak',
		description: 'De berichten die de inwoner kreeg, de nieuwste eerst.',
		synonyms: ['postvak', 'berichten', 'inbox', 'post'],
		sample: ['Besluit op je aanvraag', 'Ontvangstbevestiging'],
		size: { gridWidth: 6, gridHeight: 3 },
	},
	cases: {
		displayName: 'Zaken',
		description: 'De zaken van de inwoner, als map, compact of in een rij.',
		synonyms: ['zaken', 'lopende zaken', 'aanvragen'],
		sample: ['Parkeervergunning', 'Bijzondere bijstand'],
		size: { gridWidth: 8, gridHeight: 3 },
		fields: [{ name: 'open', kind: 'boolean', label: 'Alleen lopende zaken' }],
	},
	steps: {
		displayName: 'Stappen',
		description: 'De stappen van een zaak, met waar de inwoner nu staat.',
		synonyms: ['stappen', 'voortgang', 'status', 'stand'],
		sample: ['Ontvangen', 'In behandeling', 'Besluit'],
		size: { gridWidth: 8, gridHeight: 2 },
		fields: [
			{
				name: 'reached',
				kind: 'boolean',
				label: 'Alleen de bereikte stappen',
			},
			{
				name: 'count',
				kind: 'string',
				label: 'Telling naast de kop, met {done} en {total}',
			},
		],
	},
	documents: {
		displayName: 'Documenten',
		description: 'De documenten bij een zaak, om te openen of toe te voegen.',
		synonyms: ['documenten', 'bestanden', 'bijlagen'],
		sample: ['Besluit.pdf', 'Aanvraag.pdf'],
		size: { gridWidth: 4, gridHeight: 3 },
	},
	timeline: {
		displayName: 'Tijdlijn',
		description: 'Wat er met een zaak gebeurde, op volgorde van datum.',
		synonyms: ['tijdlijn', 'geschiedenis', 'verloop'],
		sample: ['12 nov Aanvraag ontvangen', '18 nov Behandelaar toegewezen'],
		size: { gridWidth: 6, gridHeight: 3 },
	},
	messages: {
		displayName: 'Berichten bij een zaak',
		description:
			'Het gesprek tussen de inwoner en de behandelaar over een zaak.',
		synonyms: ['berichten', 'gesprek', 'vraag'],
		sample: ['Behandelaar: we missen nog één document.'],
		size: { gridWidth: 6, gridHeight: 3 },
	},
	greeting: {
		displayName: 'Begroeting',
		description:
			'Een welkom met de naam van de inwoner en wat er voor de inwoner klaarstaat.',
		synonyms: ['begroeting', 'welkom', 'hallo'],
		sample: ['Goedemiddag Sanne', 'Je hebt 1 taak en 2 nieuwe berichten.'],
		size: { gridWidth: 12, gridHeight: 2 },
	},
}

/**
 * The registry key of a block type: `mijn` and the type with a capital.
 *
 * @param {string} type The block type.
 * @return {string} The key, such as `mijnSteps`.
 */
export function mijnWidgetType(type) {
	const name = String(type || '')
	return `mijn${name.charAt(0).toUpperCase()}${name.slice(1)}`
}

/**
 * The presentation fields the form of a block type offers: its displays (when
 * it has more than none), its heading, its line under each item, and the
 * type's own switches. Never `block`.
 *
 * @param {string} type The block type.
 * @return {Array<object>} The FieldListForm fields.
 */
export function presentationFields(type) {
	const fields = []
	const displays = DISPLAYS[type] || []
	if (displays.length > 0) {
		fields.push({
			name: 'display',
			kind: 'choice',
			label: 'Weergave',
			options: displays.map((value) => ({
				value,
				label: DISPLAY_LABELS[value] || value,
			})),
		})
	}
	fields.push({ name: 'label', kind: 'string', label: 'Kop' })
	fields.push({ name: 'line', kind: 'string', label: 'Regel onder elk item' })
	return [...fields, ...((BLOCKS[type] && BLOCKS[type].fields) || [])]
}

/**
 * The gallery entry of one block type.
 *
 * @param {string} type The block type.
 * @return {object|null} The entry, or null for a type nobody described.
 */
export function mijnWidgetEntry(type) {
	const block = BLOCKS[type]
	if (!block) {
		return null
	}
	return {
		type: mijnWidgetType(type),
		blockType: type,
		kind: 'mijn',
		displayName: block.displayName,
		description: block.description,
		synonyms: [...block.synonyms],
		defaultSize: { ...block.size },
		sampleContent: {
			block: { app: 'voorbeeld', page: 'mijn', type, collection: '' },
			label: block.displayName,
			sample: [...block.sample],
		},
		fields: presentationFields(type),
		icon: 'AccountCircleOutline',
	}
}

/**
 * The entries of every block type, and the types nobody described.
 *
 * @param {Array<string>} [types] The block types, the schema's by default.
 * @return {{entries: Array<object>, undescribed: Array<string>}} The entries in type order, and the types left out.
 */
export function mijnWidgetEntries(types = MIJN_BLOCK_TYPES) {
	const entries = []
	const undescribed = []
	for (const type of types) {
		const entry = mijnWidgetEntry(type)
		if (entry) {
			entries.push(entry)
		} else {
			undescribed.push(type)
		}
	}
	return { entries, undescribed }
}
