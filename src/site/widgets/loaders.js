/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * THE LOADERS, AND NOTHING ELSE (site-nlds-widget-palette REQ-SNW-011).
 *
 * The site's renderer needs to know which keys it may mount and how to fetch
 * each one; that map IS the public gate (ADR-084 §5), so it belongs in the
 * site entry. Everything else about a widget does not: a label, a group, the
 * fields an author may edit and the words they may search for are the
 * editor's business, and shipping forty widgets' worth of that text to every
 * visitor of a public page is exactly the weight the budget in
 * `webpack.site.js` exists to refuse.
 *
 * So this file holds the imports and `index.js` holds the descriptions. The
 * entry then carries one small module of arrow functions, and
 * `tests/widget-registry.spec.mjs` asserts that no component, no meta and no
 * stylesheet of a widget reaches it.
 */

/**
 * The widget components, each loaded on demand, in its own chunk with its own
 * CSS package.
 *
 * @type {Record<string, () => Promise<object>>}
 */
export const loaders = {
	nlHeading: () => import('./nlHeading/NlHeading.vue'),
	nlParagraph: () => import('./nlParagraph/NlParagraph.vue'),
	nlSearchField: () => import('./nlSearchField/NlSearchField.vue'),
	nlLink: () => import('./nlLink/NlLink.vue'),
	nlLinkList: () => import('./nlLinkList/NlLinkList.vue'),
	nlLocationMap: () => import('./nlLocationMap/NlLocationMap.vue'),
	nlList: () => import('./nlList/NlList.vue'),
	nlQuote: () => import('./nlQuote/NlQuote.vue'),
	nlButtonLink: () => import('./nlButtonLink/NlButtonLink.vue'),
	nlActionGroup: () => import('./nlActionGroup/NlActionGroup.vue'),
	nlDescriptionList: () => import('./nlDescriptionList/NlDescriptionList.vue'),
	nlImage: () => import('./nlImage/NlImage.vue'),
	nlTable: () => import('./nlTable/NlTable.vue'),
	nlSeparator: () => import('./nlSeparator/NlSeparator.vue'),
	nlCodeBlock: () => import('./nlCodeBlock/NlCodeBlock.vue'),
	nlAccordion: () => import('./nlAccordion/NlAccordion.vue'),
	nlVideo: () => import('./nlVideo/NlVideo.vue'),
	nlYouTube: () => import('./nlYouTube/NlYouTube.vue'),
	nlAlert: () => import('./nlAlert/NlAlert.vue'),
	nlNote: () => import('./nlNote/NlNote.vue'),
	nlBanner: () => import('./nlBanner/NlBanner.vue'),
	nlDialog: () => import('./nlDialog/NlDialog.vue'),
	nlDrawer: () => import('./nlDrawer/NlDrawer.vue'),
	nlProgressBar: () => import('./nlProgressBar/NlProgressBar.vue'),
	nlProgressCircle: () => import('./nlProgressCircle/NlProgressCircle.vue'),
	nlToggletip: () => import('./nlToggletip/NlToggletip.vue'),
	nlLanguageNav: () => import('./nlLanguageNav/NlLanguageNav.vue'),
	nlSignIn: () => import('./nlSignIn/NlSignIn.vue'),
	nlTaskNav: () => import('./nlTaskNav/NlTaskNav.vue'),
	nlTabs: () => import('./nlTabs/NlTabs.vue'),
	nlQuickTasks: () => import('./nlQuickTasks/NlQuickTasks.vue'),
	nlNewsList: () => import('./nlNewsList/NlNewsList.vue'),
	nlNewsArticle: () => import('./nlNewsArticle/NlNewsArticle.vue'),
	nlEventList: () => import('./nlEventList/NlEventList.vue'),
	nlLinkColumns: () => import('./nlLinkColumns/NlLinkColumns.vue'),
	nlLookupForm: () => import('./nlLookupForm/NlLookupForm.vue'),
	nlLookupAnswer: () => import('./nlLookupAnswer/NlLookupAnswer.vue'),
	nlCatalogue: () => import('./nlCatalogue/NlCatalogue.vue'),
	nlPublicTable: () => import('./nlPublicTable/NlPublicTable.vue'),
	nlPlanCalculator: () => import('./nlPlanCalculator/NlPlanCalculator.vue'),
	nlPublicDetail: () => import('./nlPublicDetail/NlPublicDetail.vue'),
	nlFaqList: () => import('./nlFaqList/NlFaqList.vue'),
	nlProductFinder: () => import('./nlProductFinder/NlProductFinder.vue'),
	nlFeaturedSubjects: () => import('./nlFeaturedSubjects/NlFeaturedSubjects.vue'),
	nlPortalCounts: () => import('./nlPortalCounts/NlPortalCounts.vue'),
	nlSubjectLanding: () => import('./nlSubjectLanding/NlSubjectLanding.vue'),
	nlStartTiles: () => import('./nlStartTiles/NlStartTiles.vue'),
	// site-nlds-widget-palette T9: the Mijn omgeving widgets and two content ones.
	nlCases: () => import('./nlCases/NlCases.vue'),
	nlTasks: () => import('./nlTasks/NlTasks.vue'),
	nlInbox: () => import('./nlInbox/NlInbox.vue'),
	nlTimeline: () => import('./nlTimeline/NlTimeline.vue'),
	nlFigures: () => import('./nlFigures/NlFigures.vue'),
	nlCalendar: () => import('./nlCalendar/NlCalendar.vue'),
	nlRecordSwitcher: () => import('./nlRecordSwitcher/NlRecordSwitcher.vue'),
	nlOwnFacts: () => import('./nlOwnFacts/NlOwnFacts.vue'),
	nlOwnHealth: () => import('./nlOwnHealth/NlOwnHealth.vue'),
	nlOwnAvailability: () => import('./nlOwnAvailability/NlOwnAvailability.vue'),
	nlOwnChanges: () => import('./nlOwnChanges/NlOwnChanges.vue'),
	nlOwnMaintenance: () => import('./nlOwnMaintenance/NlOwnMaintenance.vue'),
	nlOwnApps: () => import('./nlOwnApps/NlOwnApps.vue'),
	nlOwnBackups: () => import('./nlOwnBackups/NlOwnBackups.vue'),
	nlOwnHandovers: () => import('./nlOwnHandovers/NlOwnHandovers.vue'),
	nlOwnUsage: () => import('./nlOwnUsage/NlOwnUsage.vue'),
	nlOwnMonthBars: () => import('./nlOwnMonthBars/NlOwnMonthBars.vue'),
	nlOwnPrepaidHours: () => import('./nlOwnPrepaidHours/NlOwnPrepaidHours.vue'),
	nlOwnBalance: () => import('./nlOwnBalance/NlOwnBalance.vue'),
	nlOwnTiles: () => import('./nlOwnTiles/NlOwnTiles.vue'),
	nlOwnTeam: () => import('./nlOwnTeam/NlOwnTeam.vue'),
	nlOwnSignIn: () => import('./nlOwnSignIn/NlOwnSignIn.vue'),
	nlOwnPeople: () => import('./nlOwnPeople/NlOwnPeople.vue'),
	nlOwnDomain: () => import('./nlOwnDomain/NlOwnDomain.vue'),
	nlOwnRecordList: () => import('./nlOwnRecordList/NlOwnRecordList.vue'),
	nlOwnPapers: () => import('./nlOwnPapers/NlOwnPapers.vue'),
	nlOwnNotices: () => import('./nlOwnNotices/NlOwnNotices.vue'),
	nlOwnSecurity: () => import('./nlOwnSecurity/NlOwnSecurity.vue'),
	nlOwnAccount: () => import('./nlOwnAccount/NlOwnAccount.vue'),
	nlSteps: () => import('./nlSteps/NlSteps.vue'),
	nlFileList: () => import('./nlFileList/NlFileList.vue'),
}

/**
 * The widgets that show the signed-in visitor's own data (REQ-SNW-012). The
 * grid hands each the shell's signed-in data after its authored props, so a
 * placement cannot supply data of its own; signed out it hands down none and
 * the widget shows a sign-in prompt. `tests/mijn-widgets.spec.mjs` holds this
 * list to the metas whose scope is `signedIn`.
 *
 * @type {Array<string>}
 */
export const SIGNED_IN_WIDGETS = [
	'nlCases',
	'nlTasks',
	'nlInbox',
	'nlTimeline',
	'nlFigures',
	'nlCalendar',
	'nlRecordSwitcher',
	'nlOwnFacts',
	'nlOwnHealth',
	'nlOwnAvailability',
	'nlOwnChanges',
	'nlOwnMaintenance',
	'nlOwnMonthBars',
	'nlOwnApps',
	'nlOwnBackups',
	'nlOwnHandovers',
	'nlOwnUsage',
	'nlOwnPrepaidHours',
	'nlOwnBalance',
	'nlOwnTiles',
	'nlOwnTeam',
	'nlOwnSignIn',
	'nlOwnPeople',
	'nlOwnDomain',
	'nlOwnRecordList',
	'nlOwnPapers',
	'nlOwnNotices',
	'nlOwnSecurity',
	'nlOwnAccount',
]
