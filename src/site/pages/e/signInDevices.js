// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The lines of "Signing in and security" on My details (board
// zuidwaard/PtAccount): which device a session runs on and when it was last
// used. Imports only ./format.js, so the node specs run it as a plain script.
//
// @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015

import { dayInYear } from './format.js'

/** The way in of an e-mail link sign-in (EmailLinkSettingInterface::MODE). */
export const EMAIL_LINK = 'email-link'

/**
 * Whether this device signed in with an e-mail link, so the card says how
 * that works (board zuidwaard/PtAccount).
 *
 * @param {Array<object>|null} devices The devices list.
 * @return {boolean} True when the current one came in by an e-mail link.
 *
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
 */
export function signedInByEmailLink(devices) {
	return (
		Array.isArray(devices)
		&& devices.some((row) => row.current && row.way === EMAIL_LINK)
	)
}

/** The English source string of each device kind. */
const KINDS = {
	phone: 'Phone',
	tablet: 'Tablet',
	computer: 'Computer',
}

/**
 * A device's name: its kind and, for a phone its system, else its browser
 * ("Phone, Android", "Computer, Firefox"), as the board writes them.
 *
 * @param {object|null} device `{kind, system, browser}`.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {string} The name.
 *
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
 */
export function deviceTitle(device, t) {
	const kind = KINDS[device?.kind]
	const name = t(kind || 'Unknown device')
	const detail = deviceDetail(device)
	return detail ? `${name}, ${detail}` : name
}

/**
 * What a device calls itself besides its kind: the system for a phone, the
 * browser for anything else.
 *
 * @param {object|null} device `{kind, system, browser}`.
 * @return {string|undefined} The detail.
 */
function deviceDetail(device) {
	return device?.kind === 'phone'
		? device?.system || device?.browser
		: device?.browser || device?.system
}

/**
 * The time of day, in the ISO clock where the browser refuses the locale.
 *
 * @param {Date} date The moment.
 * @param {string} locale The reader's locale.
 * @return {string} The clock.
 */
function clockOf(date, locale) {
	try {
		return new Intl.DateTimeFormat(locale || 'nl', {
			hour: '2-digit',
			minute: '2-digit',
		}).format(date)
	} catch {
		return date.toISOString().slice(11, 16)
	}
}

/**
 * A moment as "today 07:58" or "28 November 20:12" in the reader's language.
 *
 * @param {string} value An ISO date-time.
 * @param {{locale: string, t: (key: string, vars?: object) => string, today: Date}} reader The reader's locale, the translator and today.
 * @return {string} The moment, or '' when it does not parse.
 */
function moment(value, { locale, t, today }) {
	const time = Date.parse(value || '')
	if (Number.isNaN(time)) {
		return ''
	}
	const date = new Date(time)
	const clock = clockOf(date, locale)
	const day =
		date.toDateString() === today.toDateString()
			? t('today')
			: dayInYear(value, locale, today)
	return `${day} ${clock}`
}

/**
 * Whether a device signed in with an e-mail link.
 *
 * @param {object|null} row The devices list row.
 * @return {boolean} True when it did.
 */
function isEmailLink(row) {
	return row?.way === EMAIL_LINK
}

/**
 * The line under a device: when it was last used and when it signed in.
 *
 * @param {object} row `{lastActive, signedIn}` from the devices list.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @param {string} locale The reader's locale.
 * @param {Date} [today] Today.
 * @return {string} The line.
 *
 * @spec openspec/changes/archive/2026-12-05-sign-out-on-a-device/specs/portal-ways-in/spec.md#requirement-a-resident-sees-where-they-are-signed-in-and-signs-a-device-out-req-iwi-015
 */
export function deviceMeta(row, t, locale, today = new Date()) {
	const when = moment(row?.lastActive, { locale, t, today })
	const date = dayInYear(row?.signedIn, locale, today)
	if (!when) {
		return ''
	}
	if (!date) {
		return t('Last active {when}', { when })
	}
	return isEmailLink(row)
		? t('Last active {when} · signed in with the link of {date}', { when, date })
		: t('Last active {when} · signed in on {date}', { when, date })
}
