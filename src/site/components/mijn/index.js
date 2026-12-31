// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The mijn omgeving blocks a contribution page renders, by block type. Every
// loader is lazy: a block, its action rows and their Den Haag CSS download
// only when a page holds one, so the site's entry stays inside its budget
// (site-mijn-omgeving-components design D1).
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-mijn-omgeving-components-must-use-the-den-haag-css-on-our-own-markup-and-load-on-demand-req-smo-001

/**
 * The block components, by block type.
 *
 * @type {Record<string, () => Promise<object>>}
 */
export const blocks = {
	tasks: () => import('./TasksBlock.vue'),
	inbox: () => import('./InboxBlock.vue'),
	cases: () => import('./CasesBlock.vue'),
	steps: () => import('./StepsBlock.vue'),
	recordSwitcher: () => import('./RecordSwitcher.vue'),
	quickTiles: () => import('./QuickTiles.vue'),
	progressCards: () => import('./ProgressCards.vue'),
	documents: () => import('./DocumentsBlock.vue'),
	timeline: () => import('./TimelineBlock.vue'),
	// capability-rows-said-and-planned T07
	messages: () => import('./MessagesBlock.vue'),
	// case-appointments-in-the-side-column
	appointments: () => import('./AppointmentsBlock.vue'),
	// client-support-contract REQ-CSP-004
	serviceLevels: () => import('./ServiceLevelsBlock.vue'),
	// site-school-blocks
	dateRows: () => import('./DateRows.vue'),
	nextStep: () => import('./NextStepCard.vue'),
	bars: () => import('./GradeBars.vue'),
	// Day rows as availability over a period (board conduction/PtEnvironment).
	availability: () => import('./AvailabilityDays.vue'),
	chips: () => import('./MarkChips.vue'),
	// A row as label and value pairs (collection-row-pairs).
	rowPairs: () => import('./RowPairs.vue'),
	segments: () => import('./SegmentedFigure.vue'),
	greeting: () => import('./GreetingBlock.vue'),
	calendarTiles: () => import('./CalendarTiles.vue'),
	// calendar-timetable-display
	timetable: () => import('./TimetableDay.vue'),
	// The portal's own note under a contributed block.
	blockNote: () => import('./BlockNote.vue'),
}
