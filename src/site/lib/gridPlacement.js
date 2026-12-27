/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

import { cellOf } from '../../editor/geometry.js'

/**
 * Where a page's widgets land: the two pure functions behind `WidgetGrid`.
 *
 * Outside the SFC so a plain node test can reach them. The placement is the
 * part that was wrong: a band pulled out of the grid left a 320px void above
 * the run below it on the reference branch (46d7e9f).
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-hero-must-cap-its-calls-to-action-and-keep-one-outline-entry-req-ptb-006
 */

/**
 * Split a widget list into alternating full-bleed bands and runs of cells.
 *
 * Order is kept as authored. Each run carries a `rowOffset`, its first
 * authored row: `gridY` is absolute over the whole page, so without it a run
 * below a band opens with empty rows reserved for the band.
 *
 * @param {Array}                    widgets The placements, in order.
 * @param {(key: string, widget: object) => boolean} isBand  Whether a widget is a band.
 * @param {Array<{from: number, to: number, tone: string}>} rowBands The page's row bands (`rowBandsOf`), or none.
 * @return {Array} `{band: true, widget}` and `{band: false, widgets, rowOffset, tone?}` entries.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-hero-must-cap-its-calls-to-action-and-keep-one-outline-entry-req-ptb-006
 */
export function runsFor(widgets, isBand, rowBands = []) {
	const out = []

	for (const widget of widgets || []) {
		if (isBand(widget.widgetKey, widget) === true) {
			out.push({ band: true, widget })
		} else {
			// A widget on rows the page paints as a band (`bands`) starts a run
			// of its own tone, so the band can reach the viewport edge.
			addToRuns(out, widget, toneOfRow(rowBands, widget.gridY))
		}
	}

	out.filter((run) => run.band === false).forEach((run) => {
		run.rowOffset = firstRowOf(run.widgets)
	})

	return out
}

/**
 * The first authored row of a run's widgets.
 *
 * @param {Array<object>} widgets The run's placements.
 * @return {number} The lowest `gridY`, at least 0.
 */
function firstRowOf(widgets) {
	return Math.min(...widgets.map((w) => Math.max(0, Number(w.gridY) || 0)))
}

/**
 * Whether a run is a run of widgets (no band) of the given tone.
 *
 * @param {object|undefined} run The run.
 * @param {string} tone The tone.
 * @return {boolean}
 */
function continuesRun(run, tone) {
	return Boolean(run) && run.band === false && (run.tone || '') === tone
}

/**
 * Put a widget in the last run when that is a run of its tone, else in a new one.
 *
 * @param {Array<object>} out The runs so far.
 * @param {object} widget The placement.
 * @param {string} tone The tone of the rows the widget stands on.
 */
function addToRuns(out, widget, tone) {
	const last = out[out.length - 1]
	if (continuesRun(last, tone)) {
		last.widgets.push(widget)
		return
	}
	const run = { band: false, widgets: [widget], rowOffset: 0 }
	out.push(tone === '' ? run : { ...run, tone })
}

/**
 * Place one widget on the 12-column grid, re-based onto its run.
 *
 * `gridX + gridWidth > 12` is clamped rather than thrown on: on a public page
 * clamping shows the content and a throw shows nothing.
 *
 * @param {object} widget    The placement.
 * @param {number} rowOffset The run's first authored row; 0 for absolute rows.
 * @return {object} `{gridColumn, gridRow}` style bindings.
 *
 * @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/specs/portaliq-cms/spec.md#requirement-the-hero-must-cap-its-calls-to-action-and-keep-one-outline-entry-req-ptb-006
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-editor-and-the-public-page-must-place-widgets-identically-req-pie-008
 */
export function cellStyle(widget, rowOffset = 0) {
	// The column, width and height come from the SAME function the editor
	// stores its geometry with (portal-in-place-editing REQ-PIE-008), so the
	// editor and the public page cannot place a widget differently. Only the
	// row is re-based onto the run.
	const cell = cellOf(widget)
	const row = Math.max(0, cell.gridY - (Number(rowOffset) || 0))

	return {
		gridColumn: `${cell.gridX + 1} / span ${cell.gridWidth}`,
		gridRow: `${row + 1} / span ${cell.gridHeight}`,
	}
}

/**
 * This app's own bands, beside the library's: a widget that paints edge to
 * edge and brings its own container. `nlLinkColumns` always; `nlBanner` when
 * its placement asks for it (`band: true`), so every banner placed before
 * this stays in its grid cell (site-matches-the-zuiddrecht-boards).
 *
 * @param {string} key    The widget key.
 * @param {object} widget The placement.
 * @return {boolean} True when it must not be wrapped in a grid cell.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-banner-may-carry-a-lead-and-a-link
 */
export function ownBand(key, widget) {
	if (key === 'nlLinkColumns') {
		return true
	}
	return key === 'nlBanner' && widget?.props?.band === true
}

/**
 * The page's aside column, when its body asks for one (`aside: {width, gap}`,
 * in pixels): the right-hand column of a run is then that wide and the left
 * one takes the rest, as the Zuiddrecht Home board draws its "Mijn
 * Zuiddrecht" card beside the news. A width outside 160 to 640 is ignored.
 *
 * @param {object|null} body The page body.
 * @return {{width: number, gap: number}|null} The aside, or null.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
 */
export function asideOf(body) {
	const aside = body && typeof body === 'object' ? body.aside : null
	const width = Number(aside?.width)
	if (!inRange(width, 160, 640)) {
		return null
	}
	const gap = Number(aside.gap)
	return { width, gap: inRange(gap, 0, 160) ? gap : 48 }
}

/**
 * Whether a number is finite and between a minimum and a maximum.
 *
 * @param {number} value The number.
 * @param {number} min The least it may be.
 * @param {number} max The most it may be.
 * @return {boolean}
 */
function inRange(value, min, max) {
	return Number.isFinite(value) && value >= min && value <= max
}

/**
 * The room between a grid page's columns, when its body declares one
 * (`columnGap`, 0 to 160 pixels; board rijkshuisstijl/PtStart: 40 between
 * the organisations panel and the contact column). Rows keep the set's gap.
 *
 * @param {object|null} body The page body.
 * @return {number|null} The gap in pixels, or null for the set's own gap.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-name-the-room-between-its-columns
 */
export function columnGapOf(body) {
	const raw = body && typeof body === 'object' ? body.columnGap : undefined
	if ([undefined, null, ''].includes(raw)) {
		return null
	}
	const gap = Number(raw)
	return inRange(gap, 0, 160) ? gap : null
}

/**
 * Whether a run is a main column beside an aside: something starts at the
 * left edge narrower than the page, something ends at the right edge
 * starting further in, and every other widget is full width.
 *
 * @param {Array<object>} widgets The run's placements.
 * @return {boolean}
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
 */
export function isAsideRun(widgets) {
	const cells = (widgets || []).map((widget) => cellOf(widget))
	const mainWidth = Math.max(
		0,
		...cells
			.filter((cell) => cell.gridX === 0 && cell.gridWidth < 12)
			.map((cell) => cell.gridWidth),
	)
	// The aside is narrower than the main column: two equal halves are a row
	// of two, not a main column beside an aside.
	const side = cells.some(
		(cell) =>
			cell.gridX > 0
			&& cell.gridX + cell.gridWidth === 12
			&& cell.gridWidth < mainWidth,
	)
	return mainWidth > 0 && side && cells.every(isFullOrEdge)
}

/**
 * Whether a cell is full width or touches the left or right edge.
 *
 * @param {{gridX: number, gridWidth: number}} cell The cell.
 * @return {boolean}
 */
function isFullOrEdge(cell) {
	return (
		cell.gridWidth >= 12
		|| cell.gridX === 0
		|| cell.gridX + cell.gridWidth === 12
	)
}

/**
 * Whether a set of placements is one row of equal halves: at least two
 * widgets, each six columns wide at column 0 or 6 (board Zuiddrecht Home,
 * "Online melden" beside "Liever bellen?").
 *
 * @param {Array<object>} widgets The placements.
 * @return {boolean}
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-melding-may-be-an-amber-notice-and-two-meldingen-may-stand-as-halves
 */
export function isHalvesRow(widgets) {
	const cells = (widgets || []).map((widget) => cellOf(widget))
	return (
		cells.length >= 2
		&& cells.every(
			(cell) => cell.gridWidth === 6 && (cell.gridX === 0 || cell.gridX === 6),
		)
	)
}

/**
 * On a page with an aside, lift each row of equal halves out of its run into
 * a run of its own, so the two stand as halves across the page instead of the
 * right one being drawn in the aside column. A row is lifted only where no
 * other widget of the run crosses its rows; everything else stays as authored.
 *
 * @param {Array} runs The entries `runsFor` returns.
 * @return {Array} The same entries, a run split around each row of halves.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-melding-may-be-an-amber-notice-and-two-meldingen-may-stand-as-halves
 */
export function liftHalvesRows(runs) {
	return (runs || []).flatMap((run) => {
		const segments = run.band ? [] : segmentsOf(run)
		if (!segments.some((segment) => segment.halves)) {
			return [run]
		}
		return mergedSegments(segments).map((segment) => liftedRun(segment, run))
	})
}

/**
 * One slice of a run as a run of its own, keeping the run's tone.
 *
 * @param {{widgets: Array<object>}} segment The slice.
 * @param {{tone?: string}} run The run it came from.
 * @return {object} The new run.
 */
function liftedRun(segment, run) {
	return {
		band: false,
		widgets: segment.widgets,
		rowOffset: Math.min(...segment.widgets.map((w) => cellOf(w).gridY)),
		...(run.tone ? { tone: run.tone } : {}),
	}
}

/**
 * The y positions of a run where no widget crosses from above to below.
 *
 * @param {Array<{widget: object, cell: object}>} cells The run's widgets with their cells.
 * @return {Array<number>} The free cuts, ascending.
 */
function freeCuts(cells) {
	return [
		...new Set(
			cells.flatMap(({ cell }) => [cell.gridY, cell.gridY + cell.gridHeight]),
		),
	]
		.sort((a, b) => a - b)
		.filter(
			(y) =>
				!cells.some(
					({ cell }) => cell.gridY < y && cell.gridY + cell.gridHeight > y,
				),
		)
}

/**
 * The slices of a run between its free cuts, each marked when it is a row of halves.
 *
 * @param {{widgets: Array<object>}} run The run.
 * @return {Array<{widgets: Array<object>, halves: boolean}>} The slices.
 */
function segmentsOf(run) {
	const cells = run.widgets.map((widget) => ({ widget, cell: cellOf(widget) }))
	const cuts = freeCuts(cells)
	const segments = []
	for (let index = 0; index < cuts.length - 1; index++) {
		const widgets = cells
			.filter(
				({ cell }) =>
					cell.gridY >= cuts[index] && cell.gridY < cuts[index + 1],
			)
			.map(({ widget }) => widget)
		if (widgets.length > 0) {
			segments.push({ widgets, halves: isHalvesRow(widgets) })
		}
	}
	return segments
}

/**
 * The slices with neighbouring slices that are not halves joined.
 *
 * @param {Array<{widgets: Array<object>, halves: boolean}>} segments The slices.
 * @return {Array<{widgets: Array<object>, halves: boolean}>} The joined slices.
 */
function mergedSegments(segments) {
	const merged = []
	for (const segment of segments) {
		const last = merged[merged.length - 1]
		if (last && !last.halves && !segment.halves) {
			last.widgets.push(...segment.widgets)
		} else {
			merged.push({ widgets: [...segment.widgets], halves: segment.halves })
		}
	}
	return merged
}

/**
 * Place one widget in a run laid out as main column and aside: a full-width
 * widget spans both, one at the left edge takes the main column, the rest
 * the aside. Rows are placed as `cellStyle` places them.
 *
 * @param {object} widget    The placement.
 * @param {number} rowOffset The run's first authored row.
 * @return {object} `{gridColumn, gridRow}` style bindings.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
 */
export function asideCellStyle(widget, rowOffset = 0) {
	const cell = cellOf(widget)
	const { gridRow } = cellStyle(widget, rowOffset)
	let gridColumn = '2'
	if (cell.gridWidth >= 12) {
		gridColumn = '1 / -1'
	} else if (cell.gridX === 0) {
		gridColumn = '1'
	}
	return { gridColumn, gridRow }
}

/**
 * A main-and-aside run as stacks: each column of a stretch between two
 * full-width rows stands as one stack, so a tall card in one column opens no
 * gap in the other (board Zuiddrecht Home: "Uitgelichte onderwerpen" sits
 * right under "Nieuws" while the aside goes on). A full-width widget keeps
 * its own row.
 *
 * @param {Array} widgets The run's placements.
 * @return {Array<{gridColumn: string, gridRow: string, widgets: Array}>} The pieces, top to bottom, main before aside.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-beside-an-aside-each-column-stacks-on-its-own
 */
export function asideStacks(widgets) {
	const ordered = orderedCells(widgets)
	const stack = { pieces: [], main: null, aside: null, row: 0 }
	for (const { widget, cell } of ordered) {
		if (cell.gridWidth >= 12) {
			closeStack(stack)
			stack.row += 1
			stack.pieces.push({
				gridColumn: '1 / -1',
				gridRow: `${stack.row} / span 1`,
				widgets: [widget],
			})
		} else {
			const side = cell.gridX === 0 ? 'main' : 'aside'
			stack[side] = [...(stack[side] || []), widget]
		}
	}
	closeStack(stack)

	return stack.pieces
}

/**
 * The placements with their cells, top to bottom, left to right, then as authored.
 *
 * @param {Array|undefined} widgets The run's placements.
 * @return {Array<{widget: object, cell: object, index: number}>}
 */
function orderedCells(widgets) {
	return (widgets || [])
		.map((widget, index) => ({ widget, cell: cellOf(widget), index }))
		.sort(
			(a, b) =>
				a.cell.gridY - b.cell.gridY
				|| a.cell.gridX - b.cell.gridX
				|| a.index - b.index,
		)
}

/**
 * Close the open row of the main and aside columns into pieces.
 *
 * @param {{pieces: Array<object>, main: Array|null, aside: Array|null, row: number}} stack The state, changed in place.
 */
function closeStack(stack) {
	if (stack.main === null && stack.aside === null) {
		return
	}
	stack.row += 1
	for (const [column, list] of [
		['1', stack.main],
		['2', stack.aside],
	]) {
		if (list !== null) {
			stack.pieces.push({
				gridColumn: column,
				gridRow: `${stack.row} / span 1`,
				widgets: list,
			})
		}
	}
	stack.main = null
	stack.aside = null
}

/**
 * The tones a row band may take, each a ground the theme's set defines:
 * `primary-light` paints `--nldesign-color-primary-light`, the tint a
 * company start page draws behind its welcome and sign-in card; `split`
 * paints the window's left half on `--nldesign-website-band-split-start` and
 * its right half on `--nldesign-website-band-split-end` (board
 * commonground/PtSignIn: yellow behind the dark card, blue behind the
 * sign-in card), each falling back to the light tint.
 *
 * @type {string[]}
 */
export const ROW_BAND_TONES = ['primary-light', 'split', 'surface']

/**
 * The rows a page paints edge to edge on a tone of the theme
 * (`bands: [{from, to, tone}]` on the page body): `from` is the first row,
 * `to` the row after the last. A band with rows that make no range, or a tone
 * the site does not know, is left out, so a typo paints nothing.
 *
 * @param {object|null} body The page body.
 * @return {Array<{from: number, to: number, tone: string}>} The bands, in order.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
 */
export function rowBandsOf(body) {
	const bands = Array.isArray(body?.bands) ? body.bands : []
	return bands
		.map((band) => ({
			from: Number(band?.from),
			to: Number(band?.to),
			tone: typeof band?.tone === 'string' ? band.tone : '',
		}))
		.filter(isValidBand)
}

/**
 * Whether a band has whole rows that make a range and a known tone.
 *
 * @param {{from: number, to: number, tone: string}} band The band.
 * @return {boolean}
 */
function isValidBand(band) {
	return (
		Number.isInteger(band.from)
		&& Number.isInteger(band.to)
		&& band.from >= 0
		&& band.to > band.from
		&& ROW_BAND_TONES.includes(band.tone)
	)
}

/**
 * The tone of the band a row lies on, or '' when it lies on none.
 *
 * @param {Array<{from: number, to: number, tone: string}>} rowBands The page's row bands.
 * @param {number} gridY The row.
 * @return {string}
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
 */
export function toneOfRow(rowBands, gridY) {
	const row = Math.max(0, Number(gridY) || 0)
	const band = (rowBands || []).find(
		(candidate) => row >= candidate.from && row < candidate.to,
	)
	return band ? band.tone : ''
}
