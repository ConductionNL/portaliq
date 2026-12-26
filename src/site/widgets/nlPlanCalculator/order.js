// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// THE ORDER SUMMARY'S RULES (client-plan-order task 3, REQ-CPO-003).
//
// The order page starts from the current subscription's monthly sum and the
// sum after the change (the calculator's quote). The summary shows the sum
// now and after, the extra, the part of the extra on the first invoice
// (prorated by the days left in the start month, start day included), the
// start, the purchase number and the organisation. It mirrors
// lib/Service/PlanOrder.php, so the page and the ticket the server writes
// agree to the cent. Nothing is guessed: a sum that is not whole cents or a
// start that is not a real day gives no summary. Imports nothing but the
// calculator's money format, so tests run it in node.
//
// @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003

import { euros } from './calculator.js'

/**
 * The day a `YYYY-MM-DD` string names, or null when it is no real day.
 *
 * @param {string} value The day.
 * @return {{year: number, month: number, day: number}|null} The parts.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function dayOf(value) {
	const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value ?? ''))
	if (!match) {
		return null
	}
	const [year, month, day] = match.slice(1).map(Number)
	if (month < 1 || month > 12 || day < 1 || day > daysIn(year, month)) {
		return null
	}
	return { year, month, day }
}

/**
 * The number of days in a month.
 *
 * @param {number} year The year.
 * @param {number} month The month, 1 to 12.
 * @return {number} 28 to 31.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function daysIn(year, month) {
	return new Date(Date.UTC(year, month, 0)).getUTCDate()
}

/**
 * The extra monthly sum for the days left in the start month, start day included.
 * PHP rounds half away from zero; so does this, for a negative extra too.
 *
 * @param {number} extra The extra monthly sum in cents.
 * @param {{year: number, month: number, day: number}} start The start day.
 * @return {number} Whole cents.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function prorated(extra, start) {
	const days = daysIn(start.year, start.month)
	const share = (extra * (days - start.day + 1)) / days
	return Math.sign(share) * Math.round(Math.abs(share))
}

/**
 * The summary of a change, or null when the sums or the start are not usable.
 *
 * @param {{monthlyCents: number}} current The current subscription.
 * @param {{monthlyCents: number, start: string, purchaseNumber?: string, organisation?: string}} change The change.
 * @return {object|null} beforeCents, afterCents, extraCents, firstInvoice {month, cents}, start, purchaseNumber, organisation.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function orderSummary(current, change) {
	const before = current?.monthlyCents
	const after = change?.monthlyCents
	const start = dayOf(change?.start)
	if (!Number.isInteger(before) || !Number.isInteger(after) || start === null) {
		return null
	}
	const extra = after - before
	const month = `${start.year}-${String(start.month).padStart(2, '0')}`
	return {
		beforeCents: before,
		afterCents: after,
		extraCents: extra,
		firstInvoice: { month, cents: prorated(extra, start) },
		start: change.start,
		purchaseNumber: String(change.purchaseNumber ?? '').trim(),
		organisation: String(change.organisation ?? ''),
	}
}

const WORDS = {
	nl: {
		now: 'Nu per maand',
		after: 'Daarna per maand',
		extra: 'Erbij per maand',
		start: 'Gaat in op',
		firstInvoice: 'Op de factuur van {month}',
		purchaseNumber: 'Inkoopnummer',
		organisation: 'Organisatie',
		none: 'Geen',
	},
	en: {
		now: 'Now per month',
		after: 'After per month',
		extra: 'Extra per month',
		start: 'Starts on',
		firstInvoice: 'On the {month} invoice',
		purchaseNumber: 'Purchase number',
		organisation: 'Organisation',
		none: 'None',
	},
}

/**
 * The summary as label and value rows for the order page's aside, sums without VAT.
 *
 * @param {object} summary The summary of orderSummary().
 * @param {string} locale nl or en.
 * @return {Array<{label: string, value: string}>} The rows.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function summaryRows(summary, locale = 'nl') {
	const words = WORDS[locale] || WORDS.en
	const [year, month] = summary.firstInvoice.month.split('-').map(Number)
	const monthName = new Intl.DateTimeFormat(locale === 'en' ? 'en-GB' : locale, {
		month: 'long',
		year: 'numeric',
		timeZone: 'UTC',
	}).format(new Date(Date.UTC(year, month - 1, 1)))
	return [
		{ label: words.organisation, value: summary.organisation },
		{ label: words.now, value: euros(summary.beforeCents, locale) },
		{ label: words.after, value: euros(summary.afterCents, locale) },
		{ label: words.extra, value: euros(summary.extraCents, locale) },
		{ label: words.start, value: summary.start },
		{
			label: words.firstInvoice.replace('{month}', monthName),
			value: euros(summary.firstInvoice.cents, locale),
		},
		{ label: words.purchaseNumber, value: summary.purchaseNumber || words.none },
	]
}

/**
 * The current subscription from the client's pipelinq contract, the row the
 * contract card beside the invoices reads: its `valuePerInterval` is the
 * monthly sum in euros. Null when the contract carries no usable amount, so
 * the order page draws no sum rather than a guessed one.
 *
 * @param {object|null} contract The contract row.
 * @return {{monthlyCents: number}|null} The current subscription.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function currentOf(contract) {
	const value = contract?.valuePerInterval
	const text = typeof value === 'string' ? value.trim() : value
	if (
		text === ''
		|| text === null
		|| text === undefined
		|| typeof text === 'boolean'
	) {
		return null
	}
	const amount = Number(text)
	if (!Number.isFinite(amount) || amount < 0) {
		return null
	}
	return { monthlyCents: Math.round(amount * 100) }
}

/**
 * The ticket the order writes for the operator (category order, Q4): the same
 * title and body as PlanOrder::ticket() on the server, so what the page sends
 * and what the server would write read the same.
 *
 * @param {object} summary The summary of orderSummary().
 * @return {{category: string, title: string, body: string}} The ticket.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function ticketOf(summary) {
	const body = [
		`Organisation: ${summary.organisation}`,
		`Purchase number: ${summary.purchaseNumber}`,
		`Start: ${summary.start}`,
		`Monthly sum: ${summary.beforeCents} -> ${summary.afterCents} cents`,
		`First invoice (${summary.firstInvoice.month}): ${summary.firstInvoice.cents} cents`,
	]
	return {
		category: 'order',
		title: `Order ${summary.organisation}`,
		body: body.join('\n'),
	}
}

/**
 * The create action the order writes its ticket through, as the visitor's own
 * contributions declare it, or null when the visitor is not offered it. The
 * widget never posts to an action it did not find there, so the action's
 * whitelist and audience stay the server's.
 *
 * @param {Array<object>} contributions The contributions the shell holds.
 * @param {string} app The app, pipelinq.
 * @param {string} id The action, createRequest.
 * @return {object|null} The action.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function orderAction(contributions, app, id) {
	const contribution = (Array.isArray(contributions) ? contributions : []).find(
		(entry) => entry?.app === app,
	)
	return (
		(contribution?.actions || []).find(
			(entry) => entry?.id === id && entry?.type === 'create',
		) || null
	)
}

/**
 * The fields the ticket write sends: only those the action whitelists.
 *
 * @param {object} action The create action.
 * @param {{title: string, body: string}} ticket The ticket of ticketOf().
 * @param {string} category The category the page files it under.
 * @return {object} The whitelisted values.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function ticketFields(action, ticket, category) {
	const wanted = { title: ticket.title, description: ticket.body, category }
	const allowed = Array.isArray(action?.fields) ? action.fields : []
	return Object.fromEntries(
		Object.entries(wanted).filter(
			([field, value]) => allowed.includes(field) && value !== '',
		),
	)
}

const PAGE_WORDS = {
	nl: {
		noCurrent:
			'We kunnen je huidige pakket nu niet lezen. Zet je bestelling in een ticket.',
		missing:
			'Je kunt nu niet bestellen vanuit het portaal. Zet je bestelling in een ticket.',
		start: 'Vanaf',
		purchaseNumber: 'Inkoopnummer (als je dat hebt)',
		summary: 'Overzicht',
		confirm: 'Bestelling plaatsen',
		sending: 'Bezig…',
		sent: 'Je bestelling staat als ticket klaar. We voeren hem uit en je ziet het in dat ticket.',
		failed: 'Je bestelling is niet verstuurd. Probeer het opnieuw.',
		quote: 'Offerte aanvragen',
		quoteSent:
			'Je offerteaanvraag staat als ticket klaar. Je krijgt de offerte binnen één werkdag in dat ticket.',
	},
	en: {
		noCurrent:
			'We cannot read your current package right now. Put your order in a ticket.',
		missing:
			'You cannot order from the portal right now. Put your order in a ticket.',
		start: 'From',
		purchaseNumber: 'Purchase number (if you have one)',
		summary: 'Summary',
		confirm: 'Place the order',
		sending: 'Sending…',
		sent: 'Your order is a ticket now. We carry it out and you follow it in that ticket.',
		failed: 'Your order was not sent. Try again.',
		quote: 'Ask for a quote',
		quoteSent:
			'Your quote request is a ticket now. You get the quote within one working day in that ticket.',
	},
}

/**
 * One word of the order page in the page language.
 *
 * @param {string} locale nl or en.
 * @param {string} key The word.
 * @return {string} The word.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-an-administrator-orders-more-or-extends-from-the-portal-req-cpo-003
 */
export function orderWord(locale, key) {
	return (PAGE_WORDS[locale] || PAGE_WORDS.en)[key] || key
}

/**
 * The quote request the order page writes instead of an order (REQ-CPO-006):
 * the same facts as the order ticket plus each line of the choice, so the
 * operator can write the quote for the client's purchase file.
 *
 * @param {object} summary The summary of orderSummary().
 * @param {Array<{label: string, cents: number}>} lines The quote's lines.
 * @return {{title: string, body: string}} The ticket.
 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-client-asks-for-a-quote-instead-of-ordering-req-cpo-006
 */
export function quoteRequestOf(summary, lines) {
	const order = ticketOf(summary)
	const rows = (Array.isArray(lines) ? lines : []).map(
		(line) => `- ${line.label}: ${line.cents} cents`,
	)
	return {
		title: `Quote request ${summary.organisation}`.trim(),
		body: [
			'Quote requested, no order placed.',
			order.body,
			'Lines:',
			...rows,
		].join('\n'),
	}
}
