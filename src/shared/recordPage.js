// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// THE RECORD PAGE, WITHOUT VUE (contribution-record-page).
//
// A page that declares `record: {collection}` opens on the rows of that
// collection; picking one opens the record, and the page's other blocks show
// only what belongs to it. Everything here is presentation: the server already
// scoped every row to the subject, so narrowing to a record can only ever
// leave rows out, never add one.
//
// Also the parts of the kpi, calendar and news blocks that decide something:
// which row a kpi card reads, which items a calendar shows on which day, and
// which news items belong to the open record.
//
// Imports nothing, so tests/record-page.spec.mjs runs it as node.
//
// @spec openspec/changes/archive/2026-10-07-contribution-record-page/tasks.md#T2

/**
 * The id of a row, wherever the envelope keeps it.
 *
 * @param {object} row The row.
 * @return {string}
 */
function idOf(row) {
	if (!isObject(row)) {
		return ''
	}
	return String(firstId(row))
}

/**
 * Whether a value is an object (and not null).
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * The first id a row carries: its own, its uuid, then its envelope's.
 *
 * @param {object} row The row.
 * @return {string|number}
 */
function firstId(row) {
	return row.id || row.uuid || row['@self']?.id || ''
}

/**
 * Whether a value is missing: null or undefined.
 *
 * @param {unknown} value The value.
 * @return {boolean}
 */
function isMissing(value) {
	return value === null || value === undefined
}

/**
 * Whether a record field names the record's id.
 *
 * @param {string} [key] The record field.
 * @return {boolean}
 */
function isIdKey(key) {
	return !key || key === 'id'
}

/**
 * The value of a record a block narrows on: its `recordKey` field, its id by default.
 *
 * @param {object|null} record The open record.
 * @param {string} [key] The record field, `id` by default.
 * @return {string}
 */
export function recordValue(record, key = 'id') {
	if (!record) {
		return ''
	}
	if (isIdKey(key)) {
		return idOf(record)
	}
	const value = record[key]
	return isMissing(value) ? '' : String(value)
}

/**
 * Whether a row belongs to the open record: its `recordField` equals the
 * record's value, or holds it when the field is a list.
 *
 * @param {object} row The row.
 * @param {{field: string, value: string}} match The row's record field and the record's value.
 * @return {boolean}
 */
function belongs(row, match) {
	const { field, value } = match
	const own = row ? row[field] : undefined
	if (Array.isArray(own)) {
		return own.map(String).includes(value)
	}
	return own !== null && own !== undefined && String(own) === value
}

/**
 * Whether a row bound to groups is for one of these groups. A row that names
 * no group (a school-wide event) is for everyone.
 *
 * @param {object} row The row.
 * @param {{field: string, groups: Set<string>}} match The row's group field and the groups that count.
 * @return {boolean}
 */
function inGroups(row, match) {
	const { field, groups } = match
	const own = row ? row[field] : undefined
	const list = (Array.isArray(own) ? own : [own]).filter(
		(value) => value !== null && value !== undefined && value !== '',
	)
	return list.length === 0 || list.some((value) => groups.has(String(value)))
}

/**
 * The rows of a block narrowed to the open record. Without a record or a
 * `recordField` the rows come back as they are; with a record whose value is
 * empty nothing belongs to it, so nothing comes back. A block that names a
 * `recordGroupsField` also keeps only the rows for the given groups (the
 * record's, or every child's without a record).
 *
 * @param {Array<object>} rows The scoped rows.
 * @param {{recordField?: string, recordKey?: string, recordGroupsField?: string}|null} scope The block or source.
 * @param {object|null} record The open record.
 * @param {Array<string>|null} [groups] The groups that count, null to skip.
 * @return {Array<object>}
 */
export function narrowToRecord(rows, scope, record, groups = null) {
	const list = narrowToGroups(Array.isArray(rows) ? rows : [], { scope, groups })
	if (!hasRecordScope(record, scope)) {
		return list
	}
	const value = recordValue(record, scope.recordKey)
	if (value === '') {
		return []
	}
	return list.filter((row) => belongs(row, { field: scope.recordField, value }))
}

/**
 * @param {object|null} record The open record.
 * @param {object|null} scope The block or source.
 * @return {boolean} Whether rows are to be narrowed to the record.
 */
function hasRecordScope(record, scope) {
	return Boolean(record && scope && scope.recordField)
}

/**
 * The rows whose group is one of the groups that count, when the scope says
 * which field holds it.
 *
 * @param {Array<object>} list The rows.
 * @param {{scope: object|null, groups: Array<string>|null}} narrow The block or source, and the groups that count (null to skip).
 * @return {Array<object>}
 */
function narrowToGroups(list, narrow) {
	const { scope, groups } = narrow
	if (!scope || !scope.recordGroupsField || !Array.isArray(groups)) {
		return list
	}
	const match = { field: scope.recordGroupsField, groups: new Set(groups) }
	return list.filter((row) => inGroups(row, match))
}

/**
 * The rows with each lookup's value written under its `as` name: the
 * `valueField` of the row in the lookup collection whose `matchField` holds
 * this row's id, narrowed to the record like a block, labelled through
 * `values`, else `fallback`.
 *
 * @param {Array<object>} rows The rows.
 * @param {Array<object>|undefined} lookups The block's lookups.
 * @param {object} store Loaded rows.
 * @param {object|null} record The open record.
 * @return {Array<object>}
 */
export function withLookups(rows, lookups, store, record) {
	if (!Array.isArray(lookups) || lookups.length === 0) {
		return rows
	}
	const indexes = lookups.map((lookup) => lookupIndex(lookup, { store, record }))
	return rows.map((row) => {
		const out = { ...row }
		lookups.forEach((lookup, i) => {
			out[lookup.as] = lookedUp(lookup, { index: indexes[i], row })
		})
		return out
	})
}

/**
 * The value of each lookup row, by the key its `matchField` holds.
 *
 * @param {object} lookup The lookup.
 * @param {{store: object, record: object|null}} from Loaded rows and the open record.
 * @return {Map<string, unknown>} The values by key.
 */
function lookupIndex(lookup, from) {
	const { store, record } = from
	const index = new Map()
	for (const row of narrowToRecord(
		store?.[lookup.collection]?.objects,
		lookup,
		record,
	)) {
		// `matchField: "id"` is the row's id, wherever the envelope keeps
		// it (lookup-by-row-field).
		const key = String(
			(lookup.matchField === 'id' ? idOf(row) : row?.[lookup.matchField])
				?? '',
		)
		if (key !== '' && !index.has(key)) {
			index.set(key, row[lookup.valueField])
		}
	}
	return index
}

/**
 * One lookup's value for a row: labelled through `values`, else raw, else
 * the fallback.
 *
 * @param {object} lookup The lookup.
 * @param {{index: Map<string, unknown>, row: object}} of Its values by key and the row.
 * @return {unknown} The value.
 */
function lookedUp(lookup, of) {
	const { index, row } = of
	const key = lookupKey(lookup, row)
	const raw = key === '' ? undefined : index.get(key)
	return labelOf(lookup, raw) ?? raw ?? lookup.fallback ?? ''
}

/**
 * The key a row is looked up by: its id, or one of its fields
 * (lookup-by-row-field).
 *
 * @param {object} lookup The lookup.
 * @param {object} row The row.
 * @return {string} The key, '' when there is none.
 */
function lookupKey(lookup, row) {
	return lookup.rowField ? String(row?.[lookup.rowField] ?? '') : idOf(row)
}

/**
 * @param {object} lookup The lookup.
 * @param {unknown} raw The raw value.
 * @return {unknown} The value's label through `values`, undefined without one.
 */
function labelOf(lookup, raw) {
	return raw !== undefined && raw !== null && lookup.values
		? lookup.values[String(raw)]
		: undefined
}

/**
 * The record's title: its title fields joined, else a name it carries.
 *
 * @param {object|null} record The record.
 * @param {Array<string>} [titleFields] The fields to join.
 * @return {string}
 */
export function recordTitle(record, titleFields) {
	if (!record) {
		return ''
	}
	const fields =
		Array.isArray(titleFields) && titleFields.length > 0
			? titleFields
			: ['name', 'title', 'givenName']
	return fields
		.map((field) => record[field])
		.filter((value) => typeof value === 'string' && value.trim() !== '')
		.join(' ')
}

/**
 * The row a kpi block reads: the one with the highest (or lowest) value of
 * `pick.field`, the first row without `pick`, null without rows.
 *
 * @param {Array<object>} rows The narrowed rows.
 * @param {{field: string, direction?: string}|null} [pick] The pick rule.
 * @return {object|null}
 */
export function pickRow(rows, pick) {
	const list = Array.isArray(rows) ? rows.filter(Boolean) : []
	if (list.length === 0) {
		return null
	}
	if (!pick || !pick.field) {
		return list[0]
	}
	return [...list].sort(byPick(pick))[0]
}

/**
 * The sort order of a pick: by `pick.field`, highest first unless the
 * direction is `asc`, rows without the field last either way.
 *
 * @param {{field: string, direction?: string}} pick The pick rule.
 * @return {(a: object, b: object) => number} The comparator.
 */
function byPick(pick) {
	const sign = pick.direction === 'asc' ? 1 : -1
	return (a, b) => {
		const x = a[pick.field]
		const y = b[pick.field]
		if (x === y) {
			return 0
		}
		const missing = missingLast(x, y)
		return missing !== 0 ? missing : (x < y ? -1 : 1) * sign
	}
}

/**
 * The order of two values when one of them is missing: the missing one
 * last; 0 when both are present.
 *
 * @param {unknown} x The first value.
 * @param {unknown} y The second value.
 * @return {number}
 */
function missingLast(x, y) {
	if (isMissing(x)) {
		return 1
	}
	if (isMissing(y)) {
		return -1
	}
	return 0
}

/**
 * A card's figure as a person reads it: a number in the page's language, a
 * dash when the row holds none.
 *
 * @param {object|null} row The row.
 * @param {string} field The field.
 * @param {string} locale The language.
 * @return {string}
 */
export function figure(row, field, locale) {
	const value = row ? row[field] : undefined
	if (isBlank(value)) {
		return '–'
	}
	const number = Number(value)
	return Number.isFinite(number) ? localeNumber(number, locale) : String(value)
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is null, undefined or ''.
 */
function isBlank(value) {
	return value === null || value === undefined || value === ''
}

/**
 * @param {number} number The number.
 * @param {string} locale The language.
 * @return {string} The number in that language, plain when it has none.
 */
function localeNumber(number, locale) {
	try {
		return number.toLocaleString(locale || 'nl')
	} catch {
		return String(number)
	}
}

/**
 * The word beside a figure: a plain string as it is, or from `{one, other}`
 * the singular for exactly 1 and the plural for any other figure (also for
 * none), the rule Nextcloud's own plural forms follow for Dutch and English.
 * Half a pair, or anything else, reads as nothing.
 *
 * @param {string|{one: string, other: string}|undefined} word The declared word.
 * @param {unknown} value The figure the word follows.
 * @return {string}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-figure-cards-unit-may-name-its-singular-and-plural
 */
export function countedWord(word, value) {
	if (typeof word === 'string') {
		return word
	}
	if (!isWordPair(word)) {
		return ''
	}
	return isOne(value) ? word.one : word.other
}

/**
 * Whether a declared word names both its singular and its plural.
 *
 * @param {unknown} word The declared word.
 * @return {boolean}
 */
function isWordPair(word) {
	return (
		Boolean(word)
		&& typeof word.one === 'string'
		&& typeof word.other === 'string'
	)
}

/**
 * Whether a figure is exactly one (none and an empty figure are not).
 *
 * @param {unknown} value The figure.
 * @return {boolean}
 */
function isOne(value) {
	return value !== null && value !== '' && Number(value) === 1
}

const DATE_ONLY = /^\d{4}-\d{2}-\d{2}$/

/**
 * A date or moment as a Date, or null when it reads as neither. A bare date
 * is the start of that day in the reader's time zone, not UTC midnight.
 *
 * @param {unknown} value The value.
 * @return {Date|null}
 */
export function toDate(value) {
	if (typeof value !== 'string' || value === '') {
		return null
	}
	if (DATE_ONLY.test(value)) {
		const [y, m, d] = value.split('-').map(Number)
		return new Date(y, m - 1, d)
	}
	const date = new Date(value)
	return Number.isNaN(date.getTime()) ? null : date
}

/**
 * The day a moment falls on, as `YYYY-MM-DD` in the reader's time zone.
 *
 * @param {Date} date The moment.
 * @return {string}
 */
export function dayKey(date) {
	const pad = (n) => String(n).padStart(2, '0')
	return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

/**
 * @param {unknown} data A row or an element of a row's list.
 * @return {boolean} Whether it is an object to read fields from.
 */
function isFieldBag(data) {
	return Boolean(data) && typeof data === 'object'
}

/**
 * @param {object} data The row or element.
 * @param {object} fields `titleField` and the fallback `title`.
 * @return {string} The row's own title, else the declared one, or ''.
 */
function itemTitle(data, fields) {
	const own = fields.titleField ? data[fields.titleField] : ''
	return typeof own === 'string' && own.trim() !== '' ? own : fields.title || ''
}

/**
 * @param {object} data The row or element.
 * @param {object} fields `endField`.
 * @return {Date|null} The declared end, or null.
 */
function declaredEndOf(data, fields) {
	return fields.endField ? toDate(data[fields.endField]) : null
}

/**
 * @param {Date|null} declaredEnd The declared end.
 * @param {Date} start The start.
 * @return {Date} The declared end, or the start when there is none or it lies before it.
 */
function itemEnd(declaredEnd, start) {
	return declaredEnd && declaredEnd >= start ? declaredEnd : start
}

/**
 * The line under the title in a tiles display (site-school-blocks).
 *
 * @param {object} data The row or element.
 * @param {object} fields `metaField`.
 * @return {string} The line, or ''.
 */
function itemMeta(data, fields) {
	const meta = fields.metaField ? data[fields.metaField] : ''
	return typeof meta === 'string' ? meta.trim() : ''
}

/**
 * One calendar item from a row (or an element of a row's list).
 *
 * @param {object} data The row or element.
 * @param {{fields: object, kind: string, key: string}} spot The fields to read (`startField`, `endField`, `titleField`, `title`), the kind label and a stable key.
 * @return {object|null}
 */
function itemOf(data, spot) {
	if (!isFieldBag(data)) {
		return null
	}
	const start = toDate(data[spot.fields.startField])
	const title = itemTitle(data, spot.fields)
	if (!start || title.trim() === '') {
		return null
	}
	return calendarItem(data, { ...spot, start, title: title.trim() })
}

/**
 * The calendar item of a row with a start and a title.
 *
 * @param {object} data The row or element.
 * @param {{fields: object, kind: string, key: string, start: Date, title: string}} found The fields to read, the kind label, the key, the start and the title.
 * @return {object} The item.
 */
function calendarItem(data, found) {
	const { fields, start } = found
	return {
		key: found.key,
		start,
		end: itemEnd(declaredEndOf(data, fields), start),
		title: found.title,
		meta: itemMeta(data, fields),
		kind: found.kind || '',
		allDay: DATE_ONLY.test(String(data[fields.startField])),
		...timetableParts(data, fields),
	}
}

/**
 * The parts a timetable draws (calendar-timetable-display): a third line, the
 * word of a change (the source's `statusLabels`, from the collection's value
 * labels: a value without a word draws no pill) and whether the row is
 * cancelled (`cancelledWhen`).
 *
 * @param {object} data The row or element.
 * @param {object} fields The source.
 * @return {{note: string, status: string, cancelled: boolean}}
 * @spec openspec/changes/archive/2026-11-29-calendar-timetable-display/specs/portal-contribution-contract/spec.md#requirement-a-calendar-block-may-draw-a-day-as-a-timetable
 */
export function timetableParts(data, fields) {
	const note = fields.noteField ? data[fields.noteField] : ''
	const value = fields.statusField ? data[fields.statusField] : null
	const word = statusWord(value, fields.statusLabels)
	return {
		note: typeof note === 'string' ? note.trim() : '',
		status: typeof word === 'string' ? word.trim() : '',
		cancelled: isCancelled(fields.cancelledWhen, data),
	}
}

/**
 * @param {unknown} value A row's status value.
 * @param {object|undefined} labels The words of the status values.
 * @return {unknown} The value's word, or '' for a value without one.
 */
function statusWord(value, labels) {
	return isLabelled(value, labels) ? labels[String(value)] : ''
}

/**
 * @param {unknown} value A row's status value.
 * @param {object|undefined} labels The words of the status values.
 * @return {boolean} Whether the value is text or a number with a word.
 */
function isLabelled(value, labels) {
	return (
		(typeof value === 'string' || typeof value === 'number')
		&& isFieldBag(labels)
		&& Object.hasOwn(labels, String(value))
	)
}

/**
 * @param {{field: string, in: Array<string>}|undefined} rule The source's `cancelledWhen`.
 * @param {object} data The row or element.
 * @return {boolean} Whether the rule calls the row cancelled.
 */
function isCancelled(rule, data) {
	return Boolean(
		rule
		&& Array.isArray(rule.in)
		&& rule.in.includes(String(data[rule.field] ?? '')),
	)
}

/**
 * The items of a calendar block: every source's rows, narrowed to the open
 * record, each row (or each element of its `expand` list) one item, in
 * date order.
 *
 * @param {object} block The calendar block.
 * @param {object} store Loaded rows, `{[collectionId]: {objects}}`.
 * @param {object|null} record The open record.
 * @param {Array<string>|null} [groups] The groups that count, null to skip.
 * @return {Array<object>}
 */
export function calendarItems(block, store, record, groups = null) {
	const items = []
	;(block?.sources || []).forEach((source, s) => {
		const rows = narrowToRecord(
			store?.[source.collection]?.objects,
			source,
			record,
			groups,
		)
		rows.forEach((row, r) => {
			const base = `${s}:${idOf(row) || r}`
			items.push(...sourceRowItems(source, { row, base }))
		})
	})
	return onceEach(
		items.sort((a, b) => a.start - b.start || a.title.localeCompare(b.title)),
	)
}

/**
 * The items one row of a source makes: none when the source's `only` leaves
 * the row out, one per element of its `expand` list, or the row itself.
 *
 * @param {object} source The calendar source.
 * @param {{row: object, base: string}} entry The row and its key.
 * @return {Array<object>} The items.
 */
function sourceRowItems(source, entry) {
	const { row, base } = entry
	const only = source.only
	if (only && !only.in.includes(String(row?.[only.field] ?? ''))) {
		return []
	}
	if (source.expand) {
		return expandedItems(source, entry)
	}
	const item = itemOf(row, { fields: source, kind: source.kind, key: base })
	return item ? [item] : []
}

/**
 * One item per element of a row's `expand` list.
 *
 * @param {object} source The calendar source.
 * @param {{row: object, base: string}} entry The row and its key.
 * @return {Array<object>} The items.
 */
function expandedItems(source, entry) {
	const value = entry.row?.[source.expand.field]
	const list = Array.isArray(value) ? value : []
	return list
		.map((element, e) =>
			itemOf(element, {
				fields: source.expand,
				kind: source.kind,
				key: `${entry.base}:${e}`,
			}),
		)
		.filter((item) => item)
}

/**
 * The items without repeats: the same holiday held on two report periods is
 * one item.
 *
 * @param {Array<object>} items The items in order.
 * @return {Array<object>} The first of each.
 */
function onceEach(items) {
	const seen = new Set()
	return items.filter((item) => {
		const same = `${dayKey(item.start)}|${dayKey(item.end)}|${item.title}|${item.kind}`
		if (seen.has(same)) {
			return false
		}
		seen.add(same)
		return true
	})
}

/**
 * The items that end today or later.
 *
 * @param {Array<object>} items The items.
 * @param {Date} today Today.
 * @return {Array<object>}
 */
export function upcomingItems(items, today) {
	const from = new Date(today.getFullYear(), today.getMonth(), today.getDate())
	return (items || []).filter((item) => item.end >= from)
}

/**
 * The items on one day: those that start on or before it and end on or after it.
 *
 * @param {Array<object>} items The items.
 * @param {Date} day The day.
 * @return {Array<object>}
 */
export function itemsOnDay(items, day) {
	const key = dayKey(day)
	return (items || []).filter(
		(item) => dayKey(item.start) <= key && dayKey(item.end) >= key,
	)
}

/**
 * The weeks of a month, Monday first: each week seven days, a day outside
 * the month is null.
 *
 * @param {number} year The year.
 * @param {number} month The month, 0 for January.
 * @return {Array<Array<Date|null>>}
 */
export function monthWeeks(year, month) {
	const first = new Date(year, month, 1)
	const offset = (first.getDay() + 6) % 7
	const days = new Date(year, month + 1, 0).getDate()
	const cells = []
	for (let i = 0; i < offset; i++) {
		cells.push(null)
	}
	for (let d = 1; d <= days; d++) {
		cells.push(new Date(year, month, d))
	}
	while (cells.length % 7 !== 0) {
		cells.push(null)
	}
	const weeks = []
	for (let i = 0; i < cells.length; i += 7) {
		weeks.push(cells.slice(i, i + 7))
	}
	return weeks
}

/**
 * Items grouped per month, in order: `[{key: 'YYYY-MM', date, items}]`.
 *
 * @param {Array<object>} items The items, in date order.
 * @return {Array<{key: string, date: Date, items: Array<object>}>}
 */
export function itemsByMonth(items) {
	const groups = []
	for (const item of items || []) {
		const key = dayKey(item.start).slice(0, 7)
		let group = groups[groups.length - 1]
		if (!group || group.key !== key) {
			group = {
				key,
				date: new Date(item.start.getFullYear(), item.start.getMonth(), 1),
				items: [],
			}
			groups.push(group)
		}
		group.items.push(item)
	}
	return groups
}

/**
 * The group ids of the open record, from the contribution's
 * `guardianAudience.groups` collection: the rows that link to the record
 * through that collection's `groupByField`.
 *
 * @param {object|null} contribution The contribution.
 * @param {object} store Loaded rows.
 * @param {object|null} record The open record.
 * @return {Array<string>}
 */
export function recordGroups(contribution, store, record) {
	const groups = contribution?.guardianAudience?.groups
	if (!record || !hasGroupSource(groups)) {
		return []
	}
	const link = groupLinkField(contribution, groups)
	const id = idOf(record)
	return (store?.[groups.collection]?.objects || [])
		.filter((row) => String(row?.[link] ?? '') === id)
		.map((row) => String(row[groups.field] ?? ''))
		.filter((value) => value !== '')
}

/**
 * @param {object|undefined} groups The contribution's `guardianAudience.groups`.
 * @return {boolean} Whether it names a collection and a field.
 */
function hasGroupSource(groups) {
	return Boolean(groups && groups.collection && groups.field)
}

/**
 * The field of the groups collection that holds the child's id.
 *
 * @param {object} contribution The contribution.
 * @param {{collection: string}} groups The groups source.
 * @return {string} The field, `learnerRef` unless the collection names one.
 */
function groupLinkField(contribution, groups) {
	const collection = (contribution.collections || []).find(
		(c) => c && c.id === groups.collection,
	)
	return collection?.groupByField || 'learnerRef'
}

/**
 * The groups of every child: each row of the contribution's
 * `guardianAudience.groups` collection, for a page without an open record.
 *
 * @param {object|null} contribution The contribution.
 * @param {object} store Loaded rows.
 * @return {Array<string>}
 */
export function allGroups(contribution, store) {
	const groups = contribution?.guardianAudience?.groups
	if (!hasGroupSource(groups)) {
		return []
	}
	return [
		...new Set(
			(store?.[groups.collection]?.objects || [])
				.map((row) => String(row?.[groups.field] ?? ''))
				.filter((value) => value !== ''),
		),
	]
}

/**
 * When a news item was published, for sorting: its own `publishedAt`
 * (stamped when staff publish it), else OpenRegister's `@self.published`,
 * else `@self.created`; -Infinity when undated.
 *
 * @param {object} item A news item.
 * @return {number} Milliseconds since the epoch, or -Infinity.
 */
function publishedMoment(item) {
	const self = item?.['@self'] || {}
	for (const value of [item?.publishedAt, self.published, self.created]) {
		const time = Date.parse(value || '')
		if (!Number.isNaN(time)) {
			return time
		}
	}
	return -Infinity
}

/**
 * The news newest first, without changing the list it was given. The server
 * answers in this order already; the block sorts again so a feed from
 * anywhere else (a server render, a test) still shows the latest.
 *
 * @param {Array<object>} items The news items.
 * @return {Array<object>} A newest-first copy; undated items last, ties keep their order.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-news-block-must-show-the-subjects-latest-news
 */
export function newestNewsFirst(items) {
	return (Array.isArray(items) ? items : [])
		.map((item, index) => ({ item, index, at: publishedMoment(item) }))
		.sort((a, b) => (b.at === a.at ? a.index - b.index : b.at > a.at ? 1 : -1))
		.map(({ item }) => item)
}

/**
 * The news items that belong to the open record: an item whose target names
 * the record's school, one of its groups, or the record itself. An item that
 * carries no target is the subject's own feed and stays. Without a record
 * every item stays.
 *
 * @param {Array<object>} feed The subject's news feed.
 * @param {object|null} record The open record.
 * @param {object|null} contribution The contribution (its `guardianAudience`).
 * @param {Array<string>} groups The record's group ids.
 * @return {Array<object>}
 */
export function newsForRecord(feed, record, contribution, groups) {
	const items = Array.isArray(feed) ? feed : []
	if (!record) {
		return items
	}
	const school = schoolOf(record, contribution)
	const id = idOf(record)
	const groupSet = new Set(groups || [])
	return items.filter((item) =>
		reachesRecord(item?.target, { school, id, groupSet }),
	)
}

/**
 * @param {object} record The open record.
 * @param {object|null} contribution The contribution.
 * @return {string} The record's school, '' when the contribution names no field.
 */
function schoolOf(record, contribution) {
	const schoolField = contribution?.guardianAudience?.schoolField || ''
	return schoolField ? String(record[schoolField] ?? '') : ''
}

/**
 * Whether a news item's target includes the open record: no target is
 * everyone, else the record's school, child or one of its groups.
 *
 * @param {object|undefined} target The item's target.
 * @param {{school: string, id: string, groupSet: Set<string>}} who The record's school, id and groups.
 * @return {boolean}
 */
function reachesRecord(target, who) {
	if (!target || typeof target !== 'object') {
		return true
	}
	return (
		reachesSchool(target, who.school)
		|| reachesChild(target, who.id)
		|| reachesGroup(target, who.groupSet)
	)
}

/**
 * @param {object} target The target.
 * @param {string} school The record's school.
 * @return {boolean} Whether the target names that school.
 */
function reachesSchool(target, school) {
	return school !== '' && String(target.schoolRef ?? '') === school
}

/**
 * @param {object} target The target.
 * @param {string} id The record's id.
 * @return {boolean} Whether the target names that child.
 */
function reachesChild(target, id) {
	return Array.isArray(target.childRefs) && target.childRefs.includes(id)
}

/**
 * @param {object} target The target.
 * @param {Set<string>} groupSet The record's groups.
 * @return {boolean} Whether the target names one of those groups.
 */
function reachesGroup(target, groupSet) {
	return (
		Array.isArray(target.groupRefs)
		&& target.groupRefs.some((group) => groupSet.has(group))
	)
}
