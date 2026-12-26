/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The vocabulary the page designer offers, and the fields it edits.
 *
 * TWO CATALOGUES, ONE LIST. A portal page can carry any widget key the
 * manifest grid understands, but only the keys the PUBLIC renderer mounts will
 * actually appear on a published page — everything else degrades to an inert
 * placeholder there (see `src/site/components/WidgetGrid.vue`). Hiding the rest
 * would be a smaller list and a bigger lie: the app's own catalogue is real,
 * apps do place those widgets, and an author who cannot see them cannot tell
 * "not offered" from "not supported". So both are listed and the ones a public
 * page will not mount say so, in the entry itself.
 *
 * NEITHER LIST IS WRITTEN DOWN HERE. The public one is derived from the
 * renderer's own allow-list and the app one from the shared dashboard
 * registry, because a copy of either would drift the moment a widget was added
 * upstream — and it would drift silently, since a stale catalogue looks exactly
 * like a complete one.
 */

import {
	dashboardWidgetRegistry,
	registerBuiltinDashboardWidgets,
} from '@conduction/nextcloud-vue'
import AssistantBlock from '../site/components/AssistantBlock.vue'
import ContactForm from '../site/components/ContactForm.vue'
import FederatedSearchBlock from '../site/components/FederatedSearchBlock.vue'
import FormBlock from '../site/components/FormBlock.vue'
import IntakeCatalogueBlock from '../site/components/IntakeCatalogueBlock.vue'
import IntakeFormBlock from '../site/components/IntakeFormBlock.vue'
import IntakeStatusBlock from '../site/components/IntakeStatusBlock.vue'
import PublicationDetailBlock from '../site/components/PublicationDetailBlock.vue'
import PublicRecordsBlock from '../site/components/PublicRecordsBlock.vue'
import ReportBlock from '../site/components/ReportBlock.vue'
import ReportThreadBlock from '../site/components/ReportThreadBlock.vue'
import SharedBlock from '../site/components/SharedBlock.vue'
import { publicWidgetFor, publicWidgetKeys } from '../site/components/WidgetGrid.vue'
import { metas as siteWidgetMetas } from '../site/widgets/index.js'
import { humanise, widgetLabel } from './widgetLabels.js'

/**
 * FORCE THE SHARED CATALOGUE TO EXIST BEFORE IT IS READ.
 *
 * The library's widgets self-register at module load, and the barrel imports
 * the aggregator that pulls them in. Importing only `dashboardWidgetRegistry`
 * from that barrel gives a bundler every reason to keep the aggregator out —
 * and the failure is silent in the worst possible way: an EMPTY registry reads
 * exactly like a catalogue with nothing in it, so the palette showed eleven
 * public blocks and zero app widgets and looked entirely plausible.
 *
 * `registerBuiltinDashboardWidgets` is the library's own no-op for this: the
 * call does nothing, the IMPORT is the point.
 */
registerBuiltinDashboardWidgets()

/**
 * Sensible first geometry per key, on the shared 12-column grid.
 *
 * A band paints edge to edge on the site, so it is placed full width here too:
 * dropping a hero into four columns produces a layout the public page will not
 * reproduce, which makes the designer lie about its own result.
 *
 * @type {Record<string, {gridWidth: number, gridHeight: number}>}
 */
const DEFAULT_SIZES = {
	hero: { gridWidth: 12, gridHeight: 5 },
	section: { gridWidth: 12, gridHeight: 4 },
	search: { gridWidth: 12, gridHeight: 3 },
	cardGrid: { gridWidth: 12, gridHeight: 5 },
	glossary: { gridWidth: 12, gridHeight: 5 },
	federatedSearch: { gridWidth: 12, gridHeight: 6 },
	publicationDetail: { gridWidth: 12, gridHeight: 6 },
	contributions: { gridWidth: 12, gridHeight: 4 },
	intakeCatalogue: { gridWidth: 12, gridHeight: 5 },
	intakeForm: { gridWidth: 8, gridHeight: 6 },
	intakeStatus: { gridWidth: 6, gridHeight: 3 },
	contactForm: { gridWidth: 8, gridHeight: 6 },
	assistant: { gridWidth: 8, gridHeight: 6 },
	publicRecords: { gridWidth: 12, gridHeight: 6 },
	report: { gridWidth: 12, gridHeight: 8 },
	reportThread: { gridWidth: 12, gridHeight: 8 },
	sharedBlock: { gridWidth: 12, gridHeight: 3 },
	card: { gridWidth: 4, gridHeight: 3 },
	emptyState: { gridWidth: 6, gridHeight: 3 },
	markdown: { gridWidth: 6, gridHeight: 4 },
}

/**
 * Props a page must NOT author, because the host supplies them.
 *
 * The glossary's terms, the contributed surfaces and the publication a detail
 * block shows are DATA — fetched by the renderer over the public contract, or
 * taken from the route. Offering them as fields would let an author pin a
 * detail page to one publication regardless of its URL, and would let them
 * type a glossary that the real one immediately overwrites.
 *
 * @type {Record<string, Array<string>>}
 */
const HOST_SUPPLIED = {
	glossary: ['terms'],
	contributions: ['contributions'],
	publicationDetail: ['subjectId'],
	intakeCatalogue: ['portal'],
	intakeForm: ['portal', 'routeParam', 'portalHelp'],
	// The host names the portal; the help is the portal's (WidgetGrid.propsFor).
	form: ['portal', 'portalHelp'],
	intakeStatus: ['portal'],
	contactForm: ['portal', 'signedIn', 'ways', 'apiOverride', 'mijn'],
	assistant: ['portal', 'askOverride'],
	publicRecords: ['recordParam', 'apiOverride'],
	report: ['portal', 'apiOverride'],
	reportThread: ['portal', 'apiOverride'],
	// The content API fills these; an author chooses only which block.
	sharedBlock: ['widgets', 'unavailable', 'host'],
}

/**
 * Stored-prop overrides for keys whose renderer prop is not the stored one.
 *
 * `markdown` is the only case: the page stores `props.markdown` and the block
 * receives it as `source`, a mapping `WidgetGrid.propsFor()` performs. Deriving
 * this field from the component would therefore offer a `source` field that no
 * renderer ever reads back.
 *
 * @type {Record<string, Array<object>>}
 */
const FIELD_OVERRIDES = {
	// The one thing an author sets on a shared block placement is which block
	// (site-shared-page-blocks); the designer draws a picker for the kind.
	sharedBlock: [{ name: 'block', kind: 'block', label: 'Shared block' }],
	markdown: [
		{
			name: 'markdown',
			// Its own kind: the designer shows a toolbar over the textarea, so
			// an editor shapes the text without typing markdown, and the label
			// reads "Tekst" (MarkdownField.vue).
			kind: 'markdown',
			label: 'Text',
		},
	],
}

/**
 * Fields that keep their place among a widget's own props but get a picker
 * instead of a text input. `recordList` lists the public record lists the
 * installed apps contribute; choosing one sets both `list` and `app`
 * (site-member-voting-record-and-confidential-papers, design.md D2).
 *
 * @type {Record<string, Record<string, string>>}
 */
const KIND_OVERRIDES = {
	publicRecords: { list: 'recordList' },
	// The case types the apps take a report on (REQ-RWA-008).
	report: { caseType: 'reportCaseType' },
}

/**
 * Components the SITE loads lazily and this designer does not.
 *
 * A `defineAsyncComponent` wrapper carries no `props` until it resolves, so
 * introspecting the site's own reference yields nothing for these two. The
 * real component is imported here instead — the app bundle has no first-paint
 * budget to protect — which keeps the fields derived from the component rather
 * than from a copy of its prop list that would drift.
 *
 * @type {Record<string, object>}
 */
const LAZY_ON_THE_SITE = {
	federatedSearch: FederatedSearchBlock,
	// The form widget's field list is edited in the inspector (site-nlds-widget-palette D4).
	form: FormBlock,
	publicationDetail: PublicationDetailBlock,
	intakeCatalogue: IntakeCatalogueBlock,
	intakeForm: IntakeFormBlock,
	intakeStatus: IntakeStatusBlock,
	contactForm: ContactForm,
	assistant: AssistantBlock,
	publicRecords: PublicRecordsBlock,
	report: ReportBlock,
	reportThread: ReportThreadBlock,
	sharedBlock: SharedBlock,
}

/**
 * Props every Vue component has and no author should be offered.
 *
 * @type {Array<string>}
 */
const NEVER_EDITABLE = ['key', 'ref', 'class', 'style']

/**
 * A `sample…` prop (`sampleAnswer`, `sampleFields`) hands a gallery miniature
 * its sample data; no author sets one.
 *
 * @type {RegExp}
 */
const SAMPLE_PROP = /^sample[A-Z]/

/**
 * The component to read a key's editable fields from.
 *
 * @param {string} key The widget key.
 * @return {object|null} A component with declared props, or null.
 */
function introspectable(key) {
	const resolved = publicWidgetFor(key)
	if (resolved && resolved.props) {
		return resolved
	}

	return LAZY_ON_THE_SITE[key] || null
}

/**
 * The editing kind for one declared prop.
 *
 * @param {string} name The prop name.
 * @param {object} definition The prop definition.
 * @return {string} One of `text`, `string`, `number`, `boolean`, `json`.
 */
function kindFor(name, definition) {
	const typed = kindOfType(definition?.type)
	if (typed !== null) {
		return typed
	}

	// A long-form string gets a textarea. Judged by name because Vue's prop
	// declarations carry no such hint, and a one-line input for a paragraph is
	// the difference between a field an author uses and one they avoid.
	if (/description|subtitle|body|content|markdown|summary/i.test(name)) {
		return 'text'
	}

	return 'string'
}

/**
 * @param {Function|undefined} type A Vue prop type.
 * @return {string|null} The editor kind a Boolean, Number, Array or Object prop takes, else null.
 */
function kindOfType(type) {
	if (type === Boolean) {
		return 'boolean'
	}
	if (type === Number) {
		return 'number'
	}
	return type === Array || type === Object ? 'json' : null
}

/**
 * The full catalogue the palette offers.
 *
 * Public entries come first: they are the ones that will actually render on a
 * published page, and an author scanning a list should meet those before the
 * ones they cannot use there.
 *
 * @return {Array<object>} Entries of `{key, label, publicSafe, reason}`.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
 */
export function widgetCatalogue() {
	const entries = publicWidgetKeys().map((key) => {
		// A widget that describes itself is read from its own meta: the label
		// an editor sees, the group it sits under and the words they may search
		// for are the widget's to state, not this file's to guess
		// (site-nlds-widget-palette design D3).
		const meta = siteWidgetMetas[key]
		if (meta) {
			return {
				key,
				label: meta.label,
				publicSafe: true,
				reason: '',
				group: meta.group,
				nlds: meta.nlds,
				synonyms: meta.synonyms,
			}
		}

		return {
			key,
			label: widgetLabel(key, dashboardWidgetRegistry),
			publicSafe: true,
			reason: '',
			group: '',
			nlds: '',
			synonyms: [],
		}
	})

	const known = new Set(entries.map((entry) => entry.key))
	for (const key of Object.keys(dashboardWidgetRegistry)) {
		if (known.has(key)) {
			continue
		}

		entries.push({
			key,
			label: widgetLabel(key, dashboardWidgetRegistry),
			publicSafe: false,
			reason: 'Deze widget wordt niet getoond op een openbare pagina. Bezoekers zien een lege plek.',
			group: '',
			nlds: '',
			synonyms: [],
		})
	}

	return entries
}

/**
 * The editable fields for a widget key.
 *
 * @param {string} key The widget key.
 * @return {Array<object>} Entries of `{name, kind, label}`.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-pages-widget-grid-must-be-editable-by-direct-manipulation
 */
export function fieldsFor(key) {
	// A meta states its fields, so nothing is introspected for a widget that
	// describes itself. Introspection stays for the widgets that were here
	// first: it reads what a component ACCEPTS, which is not the same question
	// as what an author should be asked, and that is why new widgets answer it
	// themselves.
	if (siteWidgetMetas[key] || FIELD_OVERRIDES[key]) {
		return siteWidgetMetas[key]
			? siteWidgetMetas[key].fields
			: FIELD_OVERRIDES[key]
	}

	return introspectedFields(key)
}

/**
 * The fields an author is asked for, read from a component's props.
 *
 * @param {string} key The widget key.
 * @return {Array<{name: string, kind: string, label: string}>} The fields.
 */
function introspectedFields(key) {
	const props = introspectable(key)?.props
	if (!props) {
		// An app widget, or a key this build does not know. It is still
		// placeable — the geometry is the page's, not the widget's — and its
		// configuration is edited as JSON rather than not at all.
		return []
	}
	const hidden = HOST_SUPPLIED[key] || []

	return Object.keys(props)
		.filter(
			(name) =>
				!hidden.includes(name)
				&& !NEVER_EDITABLE.includes(name)
				&& !SAMPLE_PROP.test(name),
		)
		.map((name) => ({
			name,
			kind: KIND_OVERRIDES[key]?.[name] || kindFor(name, props[name]),
			label: humanise(name),
		}))
}

/**
 * The first geometry for a newly placed widget.
 *
 * @param {string} key The widget key.
 * @return {{gridWidth: number, gridHeight: number}} The size.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-pages-widget-grid-must-be-editable-by-direct-manipulation
 */
export function defaultSizeFor(key) {
	if (siteWidgetMetas[key]) {
		return siteWidgetMetas[key].defaultSize
	}

	return DEFAULT_SIZES[key] || { gridWidth: 6, gridHeight: 4 }
}

/**
 * Whether a key renders on a published page.
 *
 * @param {string} key The widget key.
 * @return {boolean} True when the public renderer mounts it.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
 */
export function isPublicWidget(key) {
	return publicWidgetKeys().includes(key)
}

/**
 * The component that previews a widget, or null when the public page would
 * show a placeholder for it.
 *
 * The designer previews with the SAME resolution the public renderer uses, so
 * a placeholder in the designer means a placeholder on the site. A preview
 * that rendered an app widget the site cannot mount would be a demonstration
 * of something that will not happen.
 *
 * @param {string} key The widget key.
 * @return {object|null} The component, or null.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-palette-must-mark-widgets-that-cannot-render-on-a-public-page
 */
export function previewComponentFor(key) {
	return publicWidgetFor(key)
}
