// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V.
//
// The Traffic page's shared state (portal-traffic-analytics): which portal
// is selected and the daily rollups for it. Five widgets read this one
// store so the selector on the first of them drives the other four, and
// the records are fetched once, not five times.
//
// Everything is read through OpenRegister's object API via the shared
// object store (ADR-022): the rollups are ordinary objects, so the
// reporting API and the export come for free and this app adds no
// endpoint.

import { useObjectStore } from '@conduction/nextcloud-vue'
import { generateUrl } from '@nextcloud/router'
import { defineStore } from 'pinia'
import {
	daysBetween,
	lastDays,
	rollupOf,
	segmentsOf,
	summarise,
} from '../lib/trafficSummary.js'

/**
 * The register every Portaliq schema lives in.
 */
const REGISTER = 'portaliq'

/**
 * The preset ranges, in days, and the one that is not a preset.
 */
export const RANGE_PRESETS = ['7', '30', '90']

/**
 * The preset the page opens on.
 */
const DEFAULT_PRESET = '30'

/**
 * The most recordings the page lists (portal-traffic-experiments).
 */
export const RECORDINGS_LIMIT = 100

/** The object types the page reads, each a schema of the same name. */
const OBJECT_TYPES = ['portal', 'portalTrafficDaily', 'portalTrafficRecording']

/**
 * Whether the shared object store already knows an object type.
 *
 * @param {object} store The shared object store.
 * @param {string} type The object type.
 * @return {boolean} True when registered.
 */
function isRegistered(store, type) {
	const registry = store.objectTypeRegistry
	return Boolean(registry && registry[type])
}

/**
 * A failed read in words: its message, else the thrown value itself.
 *
 * @param {Error|string} error What was thrown.
 * @return {string} The text.
 */
function errorText(error) {
	return String((error && error.message) || error)
}

/**
 * Whether a portal measures traffic.
 *
 * @param {object} portal The portal.
 * @return {boolean} True when its traffic is on.
 */
function measures(portal) {
	return Boolean(portal.traffic && portal.traffic.enabled === true)
}

/**
 * The portal the page opens on: a measured portal with visitors of its own
 * first; a roll-up (portal-traffic-reporting) only when nothing else
 * measures, because its figures are a sum; else the first portal.
 *
 * @param {Array<object>} portals The portals.
 * @return {object|undefined} The portal.
 */
function firstPortal(portals) {
	return (
		portals.find((p) => measures(p) && rollupOf(p).length === 0)
		|| portals.find(measures)
		|| portals[0]
	)
}

/**
 * @param {object|null} portal A portal row.
 * @return {boolean} Whether it has a slug.
 */
function hasSlug(portal) {
	return Boolean(portal) && typeof portal.slug === 'string'
}

/**
 * @param {Array<object>} portals The portals.
 * @return {string} The slug of the portal the page opens on, '' for none.
 */
function slugOfFirst(portals) {
	return (firstPortal(portals) || {}).slug || ''
}

/**
 * Whether a row is one day's record of the portal.
 *
 * @param {object|null} row The row.
 * @param {string} slug The portal's slug.
 * @return {boolean} True for a dated record of that portal.
 */
function isDayOf(row, slug) {
	return Boolean(row && row.portal === slug && typeof row.date === 'string')
}

/**
 * Recordings sorted newest first by when they started.
 *
 * @param {Array<object>} recordings The recordings.
 * @return {Array<object>} The same list, sorted.
 */
function newestFirst(recordings) {
	return recordings.sort((a, b) =>
		String(b.startedAt || '').localeCompare(String(a.startedAt || '')),
	)
}

export const useTrafficReportStore = defineStore('portaliq-traffic-report', {
	state: () => ({
		portals: [],
		portalSlug: '',
		records: [],
		loadingPortals: false,
		loadingRecords: false,
		error: '',
		// The range every widget reads (portal-traffic-visitors-and-geo):
		// a preset number of days ending today, or a custom start and end.
		rangePreset: DEFAULT_PRESET,
		customFrom: '',
		customTo: '',
		// The segment every widget reads (portal-traffic-reporting): the
		// id of one of the portal's saved segments, or '' for all visits.
		// The records hold every segment's rows; the summary folds the
		// selected one's.
		segment: '',
		// The selected portal's session recordings
		// (portal-traffic-experiments), newest first, loaded only for a
		// portal whose operator switched recording on. The overview's
		// warning counts them; the Recordings widget lists them.
		recordings: [],
		loadingRecordings: false,
	}),

	getters: {
		/**
		 * The selected portal object, or null.
		 *
		 * @param {object} state The state.
		 * @return {object|null} The portal.
		 */
		portal: (state) =>
			state.portals.find((p) => p && p.slug === state.portalSlug) || null,

		/**
		 * The dates the page covers, oldest first: the preset's last days,
		 * or the custom range when it is complete and in order. An
		 * incomplete custom range shows nothing rather than a guess.
		 *
		 * @param {object} state The state.
		 * @return {Array<string>} YYYY-MM-DD.
		 *
		 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-the-traffic-page-must-let-the-reader-choose-the-range
		 */
		dates: (state) => {
			if (state.rangePreset === 'custom') {
				return daysBetween(state.customFrom, state.customTo)
			}
			return lastDays(Number(state.rangePreset) || 30, new Date())
		},

		/**
		 * The portal's usable segments, `{id, name}` each.
		 *
		 * @return {Array<{id: string, name: string}>} The segments.
		 *
		 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-segment-must-be-a-saved-filter-over-sessions
		 */
		segments() {
			return segmentsOf(this.portal)
		},

		/**
		 * The loaded records of the selected segment only. A record
		 * written before segments existed has no `segment` and counts as
		 * all visits.
		 *
		 * @return {Array<object>} The records.
		 *
		 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-segment-must-be-a-saved-filter-over-sessions
		 */
		segmentRecords() {
			return this.records.filter(
				(r) => String(r.segment || '') === this.segment,
			)
		},

		/**
		 * The folded summary of the selected segment's records.
		 *
		 * @return {object} See `summarise`.
		 *
		 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
		 */
		summary() {
			return summarise(this.segmentRecords, this.dates)
		},

		/**
		 * Whether the selected portal records visits
		 * (portal-traffic-experiments): the switch literally true.
		 *
		 * @return {boolean} True when on.
		 *
		 * @spec openspec/specs/portal-traffic-experiments/spec.md#requirement-session-recording-must-be-off-by-default-consented-and-bounded
		 */
		recordingOn() {
			const portal = this.portal
			return Boolean(
				portal
				&& portal.traffic
				&& portal.traffic.sensitive
				&& portal.traffic.sensitive.sessionRecording === true,
			)
		},

		/**
		 * How long the selected portal keeps raw events and recordings,
		 * in days: its `retentionDays`, or the contract's ninety.
		 *
		 * @return {number} The days.
		 *
		 * @spec openspec/specs/portal-traffic-experiments/spec.md#requirement-session-recording-must-be-off-by-default-consented-and-bounded
		 */
		retentionDays() {
			const portal = this.portal
			const days = Number(
				portal && portal.traffic && portal.traffic.retentionDays,
			)
			return days > 0 ? Math.round(days) : 90
		},

		/**
		 * The export download for what the page shows: the portal, the
		 * range and the segment (portal-traffic-reporting).
		 *
		 * @return {string} The URL, or '' when there is nothing to export.
		 *
		 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-the-daily-records-must-be-exportable
		 */
		exportUrl() {
			const dates = this.dates
			if (!this.portalSlug || dates.length === 0) {
				return ''
			}
			const query = new URLSearchParams({
				portal: this.portalSlug,
				from: dates[0],
				to: dates[dates.length - 1],
				segment: this.segment,
				format: 'csv',
			})
			return (
				generateUrl('/apps/portaliq/api/traffic/export')
				+ '?'
				+ query.toString()
			)
		},
	},

	actions: {
		/**
		 * Point the shared object store at the two schemas, once.
		 *
		 * @return {object} The shared object store.
		 *
		 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
		 */
		objects() {
			const store = useObjectStore()
			OBJECT_TYPES.forEach((type) => {
				if (!isRegistered(store, type)) {
					store.registerObjectType(type, type, REGISTER)
				}
			})
			return store
		},

		/**
		 * Load the portals and select the first measured one (else the
		 * first), then its records.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
		 */
		async load() {
			this.loadingPortals = true
			this.error = ''
			try {
				const rows = await this.objects().fetchCollection('portal', {
					_limit: 200,
				})
				this.portals = (rows || []).filter(hasSlug)
				if (!this.portal) {
					this.portalSlug = slugOfFirst(this.portals)
				}
			} catch (error) {
				this.error = errorText(error)
			} finally {
				this.loadingPortals = false
			}
			await this.loadRecords()
		},

		/**
		 * Select a portal and load its records.
		 *
		 * @param {string} slug The portal slug.
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
		 */
		async select(slug) {
			if (slug === this.portalSlug) {
				return
			}
			this.portalSlug = slug
			this.segment = ''
			await this.loadRecords()
		},

		/**
		 * Choose a segment, or '' for all visits. No reload: the records
		 * of every segment are already here.
		 *
		 * @param {string} id The segment id.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-segment-must-be-a-saved-filter-over-sessions
		 */
		setSegment(id) {
			const value = String(id || '')
			if (value !== '' && !this.segments.some((s) => s.id === value)) {
				return
			}
			this.segment = value
		},

		/**
		 * Choose a preset range: 7, 30 or 90 days, or 'custom'.
		 *
		 * No reload: the records are the portal's, and the range only
		 * decides which of them the summary folds.
		 *
		 * @param {string} preset One of RANGE_PRESETS or 'custom'.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-the-traffic-page-must-let-the-reader-choose-the-range
		 */
		setRange(preset) {
			const value = String(preset)
			if (value !== 'custom' && !RANGE_PRESETS.includes(value)) {
				return
			}
			this.rangePreset = value
		},

		/**
		 * Set the custom start and end, as YYYY-MM-DD, and switch to it.
		 *
		 * @param {string} from The first day.
		 * @param {string} to   The last day.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-traffic-visitors-and-geo/spec.md#requirement-the-traffic-page-must-let-the-reader-choose-the-range
		 */
		setCustomRange(from, to) {
			this.customFrom = String(from || '')
			this.customTo = String(to || '')
			this.rangePreset = 'custom'
		},

		/**
		 * Load the selected portal's daily records.
		 *
		 * The filter is by portal only: the range and the segment are
		 * applied by the summary, so changing either costs no request, and
		 * the request needs no operator syntax the object API might spell
		 * differently across versions. A year of records is under four
		 * hundred rows per segment; the limit leaves room for a handful.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-11-04-portal-traffic-analytics/specs/portal-traffic-analytics/spec.md#requirement-daily-rollups-must-be-readable-through-the-ordinary-object-api
		 */
		async loadRecords() {
			this.records = []
			if (!this.portalSlug) {
				return
			}
			this.loadingRecords = true
			this.error = ''
			try {
				const rows = await this.objects().fetchCollection(
					'portalTrafficDaily',
					{
						portal: this.portalSlug,
						_limit: 2000,
					},
				)
				this.records = (rows || []).filter((r) =>
					isDayOf(r, this.portalSlug),
				)
			} catch (error) {
				this.error = errorText(error)
			} finally {
				this.loadingRecords = false
			}
			await this.loadRecordings()
		},

		/**
		 * Load the selected portal's session recordings, newest first, or
		 * clear them for a portal that does not record
		 * (portal-traffic-experiments). Bounded: the widget lists the
		 * newest hundred, and the overview says "100 or more".
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/portal-traffic-experiments/spec.md#requirement-session-recording-must-be-off-by-default-consented-and-bounded
		 */
		async loadRecordings() {
			this.recordings = []
			if (!this.portalSlug || !this.recordingOn) {
				return
			}
			this.loadingRecordings = true
			try {
				const rows = await this.objects().fetchCollection(
					'portalTrafficRecording',
					{
						portal: this.portalSlug,
						_limit: RECORDINGS_LIMIT,
						'_order[startedAt]': 'desc',
					},
				)
				this.recordings = newestFirst(
					(rows || []).filter((r) => r && r.portal === this.portalSlug),
				)
			} catch (error) {
				this.error = errorText(error)
			} finally {
				this.loadingRecordings = false
			}
		},
	},
})
