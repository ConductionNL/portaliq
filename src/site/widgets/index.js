/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * THE NL DESIGN SYSTEM WIDGETS, AS TWO READABLE HALVES
 * (site-nlds-widget-palette design D3).
 *
 * `loaders` is what the SITE needs: a key to a dynamic import, so each widget
 * and its CSS package arrive in their own chunk and the site entry carries
 * none of them (REQ-SNW-011). It lives in `loaders.js`, because that is the
 * one half the site entry may hold, and is re-exported here so a reader finds
 * both halves in one place.
 *
 * `metas` is what the EDITOR needs: the label, the group, the editable fields
 * and the default size, as plain data with no imports. Today the designer
 * introspects a component's `props` to find its fields, and five components
 * are imported eagerly into the editor bundle just to be introspected. That
 * does not scale to forty widgets, and it answers the wrong question anyway:
 * a prop list is what a component accepts, not what an author should be asked.
 *
 * So a widget is a directory with two files:
 *
 *     src/site/widgets/<key>/<Name>.vue   the component, importing its own CSS
 *     src/site/widgets/<key>/meta.js      `{ key, group, label, nlds,
 *                                           synonyms, fields, defaultSize,
 *                                           scope }`, and no imports
 *
 * and both halves are registered here, in one place, so a widget cannot exist
 * for the site without being describable to the editor or the other way round.
 *
 * 🔑 A KEY MUST NOT COLLIDE WITH THE SHARED DASHBOARD REGISTRY. That registry
 * already has `table`, `cases` and more, and a widget renders at a public
 * origin if and only if it is in `PUBLIC_WIDGETS` (ADR-084 §5). A new widget
 * that reused a dashboard key would quietly take over what that key renders
 * publicly, which is why every key here is prefixed `nl` and why
 * `tests/widget-registry.spec.mjs` fails on a collision.
 */

import { PALETTE_GROUPS } from '../../lib/widgetPalette.js'
import { loaders } from './loaders.js'
import { metaOf as accordionMeta } from './nlAccordion/meta.js'
import { metaOf as actionGroupMeta } from './nlActionGroup/meta.js'
import { metaOf as alertMeta } from './nlAlert/meta.js'
import { metaOf as bannerMeta } from './nlBanner/meta.js'
import { metaOf as buttonLinkMeta } from './nlButtonLink/meta.js'
import { metaOf as calendarMeta } from './nlCalendar/meta.js'
import { metaOf as casesMeta } from './nlCases/meta.js'
import { metaOf as catalogueMeta } from './nlCatalogue/meta.js'
import { metaOf as codeBlockMeta } from './nlCodeBlock/meta.js'
import { metaOf as descriptionListMeta } from './nlDescriptionList/meta.js'
import { metaOf as dialogMeta } from './nlDialog/meta.js'
import { metaOf as drawerMeta } from './nlDrawer/meta.js'
import { metaOf as eventListMeta } from './nlEventList/meta.js'
import { metaOf as faqListMeta } from './nlFaqList/meta.js'
import { metaOf as featuredSubjectsMeta } from './nlFeaturedSubjects/meta.js'
import { metaOf as figuresMeta } from './nlFigures/meta.js'
import { metaOf as fileListMeta } from './nlFileList/meta.js'
import { metaOf as headingMeta } from './nlHeading/meta.js'
import { metaOf as imageMeta } from './nlImage/meta.js'
import { metaOf as inboxMeta } from './nlInbox/meta.js'
import { metaOf as languageNavMeta } from './nlLanguageNav/meta.js'
import { metaOf as linkMeta } from './nlLink/meta.js'
import { metaOf as linkColumnsMeta } from './nlLinkColumns/meta.js'
import { metaOf as linkListMeta } from './nlLinkList/meta.js'
import { metaOf as listMeta } from './nlList/meta.js'
import { metaOf as locationMapMeta } from './nlLocationMap/meta.js'
import { metaOf as lookupAnswerMeta } from './nlLookupAnswer/meta.js'
import { metaOf as lookupFormMeta } from './nlLookupForm/meta.js'
import { metaOf as newsArticleMeta } from './nlNewsArticle/meta.js'
import { metaOf as newsListMeta } from './nlNewsList/meta.js'
import { metaOf as noteMeta } from './nlNote/meta.js'
import { metaOf as ownAccountMeta } from './nlOwnAccount/meta.js'
import { metaOf as ownAppsMeta } from './nlOwnApps/meta.js'
import { metaOf as ownAvailabilityMeta } from './nlOwnAvailability/meta.js'
import { metaOf as ownBackupsMeta } from './nlOwnBackups/meta.js'
import { metaOf as ownBalanceMeta } from './nlOwnBalance/meta.js'
import { metaOf as ownChangesMeta } from './nlOwnChanges/meta.js'
import { metaOf as ownDomainMeta } from './nlOwnDomain/meta.js'
import { metaOf as ownFactsMeta } from './nlOwnFacts/meta.js'
import { metaOf as ownHandoversMeta } from './nlOwnHandovers/meta.js'
import { metaOf as ownHealthMeta } from './nlOwnHealth/meta.js'
import { metaOf as ownMaintenanceMeta } from './nlOwnMaintenance/meta.js'
import { metaOf as ownMonthBarsMeta } from './nlOwnMonthBars/meta.js'
import { metaOf as ownNoticesMeta } from './nlOwnNotices/meta.js'
import { metaOf as ownPapersMeta } from './nlOwnPapers/meta.js'
import { metaOf as ownPeopleMeta } from './nlOwnPeople/meta.js'
import { metaOf as ownPrepaidHoursMeta } from './nlOwnPrepaidHours/meta.js'
import { metaOf as ownRecordListMeta } from './nlOwnRecordList/meta.js'
import { metaOf as ownSecurityMeta } from './nlOwnSecurity/meta.js'
import { metaOf as ownSignInMeta } from './nlOwnSignIn/meta.js'
import { metaOf as ownTeamMeta } from './nlOwnTeam/meta.js'
import { metaOf as ownTilesMeta } from './nlOwnTiles/meta.js'
import { metaOf as ownUsageMeta } from './nlOwnUsage/meta.js'
import { metaOf as paragraphMeta } from './nlParagraph/meta.js'
import { metaOf as planCalculatorMeta } from './nlPlanCalculator/meta.js'
import { metaOf as portalCountsMeta } from './nlPortalCounts/meta.js'
import { metaOf as productFinderMeta } from './nlProductFinder/meta.js'
import { metaOf as progressBarMeta } from './nlProgressBar/meta.js'
import { metaOf as progressCircleMeta } from './nlProgressCircle/meta.js'
import { metaOf as publicDetailMeta } from './nlPublicDetail/meta.js'
import { metaOf as publicTableMeta } from './nlPublicTable/meta.js'
import { metaOf as quickTasksMeta } from './nlQuickTasks/meta.js'
import { metaOf as quoteMeta } from './nlQuote/meta.js'
import { metaOf as recordSwitcherMeta } from './nlRecordSwitcher/meta.js'
import { metaOf as searchFieldMeta } from './nlSearchField/meta.js'
import { metaOf as separatorMeta } from './nlSeparator/meta.js'
import { metaOf as signInMeta } from './nlSignIn/meta.js'
import { metaOf as startTilesMeta } from './nlStartTiles/meta.js'
import { metaOf as stepsMeta } from './nlSteps/meta.js'
import { metaOf as subjectLandingMeta } from './nlSubjectLanding/meta.js'
import { metaOf as tableMeta } from './nlTable/meta.js'
import { metaOf as tabsMeta } from './nlTabs/meta.js'
import { metaOf as taskNavMeta } from './nlTaskNav/meta.js'
import { metaOf as tasksMeta } from './nlTasks/meta.js'
import { metaOf as timelineMeta } from './nlTimeline/meta.js'
import { metaOf as toggletipMeta } from './nlToggletip/meta.js'
import { metaOf as videoMeta } from './nlVideo/meta.js'
import { metaOf as youTubeMeta } from './nlYouTube/meta.js'

export { loaders, SIGNED_IN_WIDGETS } from './loaders.js'

/**
 * One widget's description, as the editor reads it.
 *
 * @typedef {object} SiteWidgetMeta
 * @property {string} key The widget key, unique and not a dashboard key.
 * @property {('content'|'nav'|'forms'|'feedback'|'mijn'|'layout')} group The palette group.
 * @property {string} label The Dutch label an editor reads.
 * @property {string} nlds The component's name on nldesignsystem.nl.
 * @property {Array<string>} synonyms Other words an editor may search for.
 * @property {string} description One line in the gallery that says what the widget does.
 * @property {object} sampleContent The props a gallery miniature renders, keyed by field name.
 * @property {Array<{name: string, kind: string, label: string, required?: boolean, picker?: ('source'|'columns')}>} fields What the author may edit; `picker` adds the choices an app declares for its public index (editor-blocks-read-public-app-data).
 * @property {{gridWidth: number, gridHeight: number}} defaultSize Its first geometry.
 * @property {('public'|'signedIn')} scope Whether it needs a signed-in visitor.
 */

/**
 * The same widgets as data, for the editor.
 *
 * @type {Record<string, SiteWidgetMeta>}
 */
export const metas = {
	nlHeading: headingMeta,
	nlParagraph: paragraphMeta,
	nlSearchField: searchFieldMeta,
	nlLink: linkMeta,
	nlLinkList: linkListMeta,
	nlLocationMap: locationMapMeta,
	nlLinkColumns: linkColumnsMeta,
	nlLookupForm: lookupFormMeta,
	nlLookupAnswer: lookupAnswerMeta,
	nlList: listMeta,
	nlQuote: quoteMeta,
	nlButtonLink: buttonLinkMeta,
	nlActionGroup: actionGroupMeta,
	nlDescriptionList: descriptionListMeta,
	nlImage: imageMeta,
	nlTable: tableMeta,
	nlSeparator: separatorMeta,
	nlCodeBlock: codeBlockMeta,
	nlAccordion: accordionMeta,
	nlVideo: videoMeta,
	nlYouTube: youTubeMeta,
	nlAlert: alertMeta,
	nlNote: noteMeta,
	nlBanner: bannerMeta,
	nlDialog: dialogMeta,
	nlDrawer: drawerMeta,
	nlProgressBar: progressBarMeta,
	nlProgressCircle: progressCircleMeta,
	nlToggletip: toggletipMeta,
	nlLanguageNav: languageNavMeta,
	nlSignIn: signInMeta,
	nlTaskNav: taskNavMeta,
	nlTabs: tabsMeta,
	nlQuickTasks: quickTasksMeta,
	nlNewsList: newsListMeta,
	nlNewsArticle: newsArticleMeta,
	nlEventList: eventListMeta,
	nlCatalogue: catalogueMeta,
	nlPublicTable: publicTableMeta,
	nlPlanCalculator: planCalculatorMeta,
	nlPublicDetail: publicDetailMeta,
	nlFaqList: faqListMeta,
	nlProductFinder: productFinderMeta,
	nlFeaturedSubjects: featuredSubjectsMeta,
	nlPortalCounts: portalCountsMeta,
	nlSubjectLanding: subjectLandingMeta,
	nlStartTiles: startTilesMeta,
	nlCases: casesMeta,
	nlTasks: tasksMeta,
	nlInbox: inboxMeta,
	nlTimeline: timelineMeta,
	nlFigures: figuresMeta,
	nlCalendar: calendarMeta,
	nlRecordSwitcher: recordSwitcherMeta,
	nlOwnFacts: ownFactsMeta,
	nlOwnHealth: ownHealthMeta,
	nlOwnAvailability: ownAvailabilityMeta,
	nlOwnChanges: ownChangesMeta,
	nlOwnMaintenance: ownMaintenanceMeta,
	nlOwnApps: ownAppsMeta,
	nlOwnBackups: ownBackupsMeta,
	nlOwnHandovers: ownHandoversMeta,
	nlOwnUsage: ownUsageMeta,
	nlOwnMonthBars: ownMonthBarsMeta,
	nlOwnPrepaidHours: ownPrepaidHoursMeta,
	nlOwnBalance: ownBalanceMeta,
	nlOwnTiles: ownTilesMeta,
	nlOwnTeam: ownTeamMeta,
	nlOwnSignIn: ownSignInMeta,
	nlOwnPeople: ownPeopleMeta,
	nlOwnDomain: ownDomainMeta,
	nlOwnRecordList: ownRecordListMeta,
	nlOwnPapers: ownPapersMeta,
	nlOwnNotices: ownNoticesMeta,
	nlOwnSecurity: ownSecurityMeta,
	nlOwnAccount: ownAccountMeta,
	nlSteps: stepsMeta,
	nlFileList: fileListMeta,
}

/**
 * The groups the palette shows, in the order REQ-SNW-001 fixes, with the
 * heading an editor reads above each one. The list itself lives in
 * src/lib/widgetPalette.js, which the palette reads before any widget of a
 * group is registered.
 *
 * @type {Array<{group: string, label: string}>}
 */
export const WIDGET_GROUPS = PALETTE_GROUPS

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} A problem when its key is not the registered one.
 */
function keyProblems(meta, key) {
	return meta.key === key
		? []
		: [`${key}: meta.key is ${JSON.stringify(meta.key)}`]
}

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} A problem when its group is not one of the palette's.
 */
function groupProblems(meta, key) {
	return WIDGET_GROUPS.some((entry) => entry.group === meta.group)
		? []
		: [`${key}: group ${JSON.stringify(meta.group)} is not one of the six`]
}

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} A problem for its label and its NL Design System name, each when empty.
 */
function textProblems(meta, key) {
	return ['label', 'nlds']
		.filter(
			(field) => typeof meta[field] !== 'string' || meta[field].trim() === '',
		)
		.map((field) => `${key}: ${field} is empty`)
}

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} A problem for its synonyms and its fields, each when not a list.
 */
function listProblems(meta, key) {
	return ['synonyms', 'fields']
		.filter((field) => !Array.isArray(meta[field]))
		.map((field) => `${key}: ${field} is not a list`)
}

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} A problem when its default size is not two whole numbers.
 */
function sizeProblems(meta, key) {
	const size = meta.defaultSize
	const whole =
		Boolean(size)
		&& Number.isInteger(size.gridWidth)
		&& Number.isInteger(size.gridHeight)
	return whole ? [] : [`${key}: defaultSize is not two whole numbers`]
}

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} A problem when its scope is neither public nor signed in.
 */
function scopeProblems(meta, key) {
	return ['public', 'signedIn'].includes(meta.scope)
		? []
		: [
				`${key}: scope ${JSON.stringify(meta.scope)} is neither public nor signedIn`,
			]
}

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} A problem for an empty gallery line, and for sample content that is not an object of the meta's own fields and `sample…` props.
 */
function galleryProblems(meta, key) {
	const problems = []
	if (typeof meta.description !== 'string' || meta.description.trim() === '') {
		problems.push(`${key}: description is empty`)
	}

	const sample = meta.sampleContent
	if (!isPlainObject(sample)) {
		problems.push(`${key}: sampleContent is not an object`)
		return problems
	}

	return problems.concat(sampleProblems(meta, key, sample))
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is an object that is not an array.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @param {object} sample Its sample content.
 * @return {Array<string>} A problem for each sample name that is not a field or a `sample…` prop.
 */
function sampleProblems(meta, key, sample) {
	const names = new Set((meta.fields || []).map((field) => field.name))
	return Object.keys(sample)
		.filter((name) => !names.has(name) && !/^sample[A-Z]/.test(name))
		.map((name) => `${key}: sampleContent.${name} is not one of its fields`)
}

/** The checks of a meta, in the order their problems are reported. */
const META_CHECKS = [
	keyProblems,
	groupProblems,
	textProblems,
	listProblems,
	sizeProblems,
	scopeProblems,
	galleryProblems,
]

/**
 * Whether a value is a sound widget meta.
 *
 * Checked rather than trusted, because a meta is the only description the
 * editor has: a missing label would render a key to an author, and a missing
 * group would drop the widget out of every heading in the palette and so out
 * of the palette itself.
 *
 * @param {object} meta The candidate.
 * @param {string} key The key it is registered under.
 * @return {Array<string>} What is wrong with it, empty when nothing is.
 */
export function metaProblems(meta, key) {
	if (!meta || typeof meta !== 'object') {
		return [`${key}: no meta`]
	}

	return META_CHECKS.flatMap((check) => check(meta, key))
}

/**
 * Every meta's problems, so one test can report them all at once.
 *
 * @return {Array<string>} The problems across the registry.
 */
export function registryProblems() {
	const problems = []
	for (const key of Object.keys(metas)) {
		problems.push(...metaProblems(metas[key], key))
	}

	for (const key of Object.keys(loaders)) {
		if (!Object.hasOwn(metas, key)) {
			problems.push(
				`${key}: a loader with no meta, so the editor cannot offer it`,
			)
		}
	}

	for (const key of Object.keys(metas)) {
		if (!Object.hasOwn(loaders, key)) {
			problems.push(
				`${key}: a meta with no loader, so the site cannot render it`,
			)
		}
	}

	return problems
}
