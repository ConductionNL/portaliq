// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Boards conduction/PtHeader and commonground/PtHeader: signed in, the header
// draws a bell with the unread count, a help button and a person chip that
// opens a menu (own area, sign out) instead of a separate "Uitloggen" link.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { headerToolsOf } from '../src/site/components/chrome/headerActions.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('a portal without headerTools keeps the plain chip and sign-out link', () => {
	assert.deepEqual(headerToolsOf(null, { unread: 3 }), { accountMenu: false, actions: [] })
	assert.deepEqual(headerToolsOf({}, { unread: 3 }), { accountMenu: false, actions: [] })
})

test('the bell carries the unread count in its badge and its name', () => {
	const tools = headerToolsOf({ notifications: '/mijn/inbox', help: '/hulp', accountMenu: true }, { unread: 2 })
	assert.equal(tools.accountMenu, true)
	assert.deepEqual(tools.actions.map((a) => a.kind), ['notifications', 'help'])
	assert.equal(tools.actions[0].count, '2')
	assert.equal(tools.actions[0].label, 'Notifications, 2 new')
	assert.equal(tools.actions[0].route, '/mijn/inbox')
	assert.equal(tools.actions[1].route, '/hulp')
})

test('no unread messages draws the bell without a badge', () => {
	const [bell] = headerToolsOf({ notifications: '/mijn/inbox' }, { unread: 0 }).actions
	assert.equal(bell.count, '')
	assert.equal(bell.label, 'Notifications')
})

test('only routes become buttons; anything else is ignored', () => {
	const tools = headerToolsOf({ notifications: 'https://example.org', help: 7, accountMenu: 'yes' }, { unread: 1 })
	assert.deepEqual(tools, { accountMenu: false, actions: [] })
})

test('the account menu replaces the separate sign-out button in HeaderTools', () => {
	const vue = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(vue, /v-if="!accountMenu"[\s\S]*data-testid="site-signout"/)
	assert.match(vue, /data-testid="site-account-menu"/)
	assert.match(vue, /aria-haspopup="menu"/)
	assert.match(vue, /data-testid="site-header-action"/)
})

for (const site of ['mijn-conduction', 'mijn-commonground']) {
	// No help button yet: neither site has a help page to open (its help
	// lives in the footer and beside every form).
	test(`${site} declares the bell on the inbox and the account menu`, () => {
		const portal = JSON.parse(read(`lib/Settings/sites/${site}.json`)).portal
		const tools = headerToolsOf(portal.headerTools, { unread: 2 })
		assert.equal(tools.accountMenu, true)
		assert.deepEqual(tools.actions.map((a) => [a.kind, a.route]), [['notifications', '/mijn/inbox']])
	})
}

// Board commonground/PtHeader: a building, the client's name and a chevron
// left of NL/EN, opening the organisation's details.
test('a signed-in organisation becomes a chip on the declared route', () => {
	const tools = headerToolsOf({ organisation: '/mijn/details' }, { session: { organisationName: ' Gemeente Voorbeeld ' } })
	assert.deepEqual(tools.organisation, {
		route: '/mijn/details',
		name: 'Gemeente Voorbeeld',
		label: 'Gemeente Voorbeeld, your organisation',
	})
})

test('no route, no session or no organisation name draws no chip', () => {
	const session = { organisationName: 'Gemeente Voorbeeld' }
	assert.equal(headerToolsOf({}, { session }).organisation, undefined)
	assert.equal(headerToolsOf({ organisation: 'https://example.org' }, { session }).organisation, undefined)
	assert.equal(headerToolsOf({ organisation: '/mijn/details' }, {}).organisation, undefined)
	assert.equal(headerToolsOf({ organisation: '/mijn/details' }, { session: { displayName: 'An' } }).organisation, undefined)
})

test('mijn-commonground opens its details from the organisation chip', () => {
	const portal = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	const tools = headerToolsOf(portal.headerTools, { session: { organisationName: 'Gemeente Voorbeeld' } })
	assert.equal(tools.organisation.route, '/mijn/details')
})

test('the chip sits left of the languages in both designed header rows', () => {
	const vue = read('src/site/components/BrandHeader.vue')
	const chips = [...vue.matchAll(/<OrganisationChip[\s\S]*?\/>\s*<NlLanguageNav/g)]
	assert.equal(chips.length, 2)
	const chip = read('src/site/components/chrome/OrganisationChip.vue')
	assert.match(chip, /:aria-label="organisation.label"/)
	assert.match(chip, /data-testid="site-header-organisation"/)
})

// At 390 px the person's hexagon dropped under the logo: the tools box is
// display: contents on a phone, so the bell and the account menu were grid
// items without an area. They now share one box in the logo row's end cell.
test('on a phone the bell and the account menu share the logo row', () => {
	const vue = read('src/site/components/chrome/HeaderTools.vue')
	const box = vue.match(/<div v-if="session" class="pq-header-tools__session">([\s\S]*?)\n\t\t<\/div>\n\t\t<a\n\t\t\tv-else-if="accountLabel"/)
	assert.ok(box, 'the signed-in controls sit in one pq-header-tools__session box')
	assert.match(box[1], /data-testid="site-header-action"/)
	assert.match(box[1], /data-testid="site-account-menu"/)
	assert.match(box[1], /data-testid="site-signout"/)

	const css = read('css/site-theme.css')
	assert.match(css, /\.pq-header-tools__session \{\s*display: contents;/)
	const phone = css.slice(css.indexOf("THE PHONE HEADER'S SIGNED-IN ROW"))
	assert.match(phone, /\.pq-header-tools__session \{[^}]*grid-area: account;/)
})

// Board commonground/PtHeader: signed out, the way in is the plain word
// "Inloggen", so "Omgeving aanvragen" stays the one filled button.
test('a portal may name the signed-out way in, per language', () => {
	const tools = headerToolsOf({ signIn: { nl: 'Inloggen', en: 'Log in' } }, { locale: 'en' })
	assert.equal(tools.signIn, 'Log in')
	assert.equal(headerToolsOf({ signIn: { nl: 'Inloggen' } }, { locale: 'en' }).signIn, 'Inloggen')
	assert.equal('signIn' in headerToolsOf({ signIn: ' ' }, {}), false)
	const vue = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(vue, /v-else-if="accountLabel"[^>]*:class="\s*signIn\s*\? 'pq-header-tools__sign-in'/)
	assert.match(read('css/site-theme.css'), /\.pq-header-tools__sign-in \{[^}]*background: none;/)
	assert.match(vue, /<svg\s+v-if="!signIn"/)
	assert.match(vue, /\{\{ signIn \|\| accountLabel \}\}/)
	const header = read('src/site/components/BrandHeader.vue')
	assert.equal((header.match(/<HeaderTools\n\t+v-bind="\{ \.\.\.headerToolsAccount, \.\.\.headerToolsMenu \}"/g) || []).length, 2)
	assert.match(header, /headerToolsAccount\(\) \{[\s\S]*?signIn: this\.headerTools\.signIn \|\| '',/)
	assert.match(read('src/site/App.vue'), /unread: this\.unreadCount,\s*locale: this\.locale,/)
})

test('mijn-commonground signs in with the word Inloggen', () => {
	const portal = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	assert.equal(headerToolsOf(portal.headerTools, { locale: 'nl' }).signIn, 'Inloggen')
	assert.equal(headerToolsOf(portal.headerTools, { locale: 'en' }).signIn, 'Log in')
})

// Board commonground/PtHeader: "Je gegevens" sits in the person's menu, not as a tab.
test('the account menu lists the portal entries in the page language', () => {
	const tools = headerToolsOf(
		{ accountMenu: true, menuItems: [{ route: '/mijn/details', label: { nl: 'Je gegevens', en: 'Your details' } }, { route: 'x', label: 'Kapot' }, { route: '/mijn/account' }] },
		{ locale: 'en' },
	)
	assert.deepEqual(tools.menuItems, [{ route: '/mijn/details', label: 'Your details' }])
	assert.equal(headerToolsOf({ accountMenu: true }, {}).menuItems, undefined)
})

test('mijn-commonground moves its details from the tabs into the account menu', () => {
	const portal = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	const tools = headerToolsOf(portal.headerTools, { locale: 'nl' })
	assert.deepEqual(tools.menuItems.map((i) => [i.route, i.label]), [['/mijn/details', 'Je gegevens'], ['/mijn/account', 'Je account']])
	assert.ok(portal.residentMenu.leaveOut.includes('details'))
	assert.ok(portal.residentMenu.leaveOut.includes('account'))
	assert.ok(!portal.residentMenu.groups.some((g) => g.title === 'Je gegevens'))
	const vue = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(vue, /v-for="entry in leadingEntries"[\s\S]*role="menuitem"/)
	assert.match(vue, /this\.menuItems\.map\(/)
})

// Board conduction/PtHeader: no language switch beside the bell; signed in,
// the account menu lists the other language instead.
test('languagesInMenu only holds with the account menu', () => {
	assert.equal(headerToolsOf({ accountMenu: true, languagesInMenu: true }, {}).languagesInMenu, true)
	assert.equal(headerToolsOf({ languagesInMenu: true }, {}).languagesInMenu, undefined)
	assert.equal(headerToolsOf({ accountMenu: true, languagesInMenu: 'yes' }, {}).languagesInMenu, undefined)
	assert.equal(headerToolsOf({ accountMenu: true }, {}).languagesInMenu, undefined)
})

// Board conduction/PtChrome (portaliq#4973) moved mijn-conduction's languages
// back into the header beside the bell, so neither site lists them in the menu.
test('mijn-conduction and mijn-commonground keep their language switch in the header', () => {
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	const commonground = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	assert.equal(headerToolsOf(conduction.headerTools, {}).languagesInMenu, undefined)
	assert.equal(conduction.languageSwitch, 'codes')
	assert.equal(headerToolsOf(commonground.headerTools, {}).languagesInMenu, undefined)
})

test('signed in with languagesInMenu, the header leaves the switch out and the menu lists the links', () => {
	const header = read('src/site/components/BrandHeader.vue')
	assert.equal((header.match(/v-if="headerShowsLanguages"/g) || []).length, 2)
	assert.doesNotMatch(header, /v-if="languageEntries\.length > 1"\s*class="pq-site__header-languages"/)
	assert.match(header, /languagesInMenu\(\) \{[\s\S]*?this\.session\s*&&\s*this\.headerTools\.accountMenu\s*&&\s*this\.headerTools\.languagesInMenu === true/)
	assert.match(header, /headerToolsSwitches\(\) \{[\s\S]*?languageLinks: this\.menuLanguageLinks,/)
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(tools, /v-for="link in languageLinks"[\s\S]*role="menuitem"[\s\S]*:hreflang="link\.locale"[\s\S]*:lang="link\.locale"/)
	assert.ok(tools.indexOf('v-for="link in languageLinks"') < tools.indexOf('data-testid="site-signout"'))
})

test('a set may hang the menu after the logo on a wide header (board conduction/PtHeader)', () => {
	const css = read('css/site-theme.css')
	assert.match(
		css,
		/@media \(min-width: 1024px\) \{\s*\.pq-site \.pq-site__header--designed \.pq-site__header-nav \{\s*margin-inline-start: var\(--nldesign-website-nav-margin-inline-start, 0\);\s*margin-inline-end: var\(--nldesign-website-nav-margin-inline-end, 0\);/,
	)
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal.tokens
	assert.equal(tokens['--nldesign-website-nav-margin-inline-end'], 'auto')
})

// Board conduction/PtChrome: the user menu reads Account, Team, Uitloggen.
test('accountEntryFirst only holds with the account menu, and the menu draws the own area first', () => {
	assert.equal(headerToolsOf({ accountMenu: true, accountEntryFirst: true }, {}).accountEntryFirst, true)
	assert.equal(headerToolsOf({ accountEntryFirst: true }, {}).accountEntryFirst, undefined)
	assert.equal(headerToolsOf({ accountMenu: true, accountEntryFirst: 'yes' }, {}).accountEntryFirst, undefined)
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	assert.equal(headerToolsOf(conduction.headerTools, {}).accountEntryFirst, true)
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(tools, /leadingEntries\(\) \{[\s\S]*?this\.accountLink && this\.accountEntryFirst[\s\S]*?return \[\.\.\.own, \.\.\.items\]/)
	assert.match(tools, /v-if="accountLink && !accountEntryFirst"/)
})

// Board conduction/PtChrome: Account in the user menu opens the account page.
test('accountEntryRoute only holds with the account menu as a route, and mijn-conduction points Account at /account', () => {
	assert.equal(headerToolsOf({ accountMenu: true, accountEntryRoute: '/account' }, {}).accountEntryRoute, '/account')
	assert.equal(headerToolsOf({ accountEntryRoute: '/account' }, {}).accountEntryRoute, undefined)
	assert.equal(headerToolsOf({ accountMenu: true, accountEntryRoute: 'account' }, {}).accountEntryRoute, undefined)
	assert.equal(headerToolsOf({ accountMenu: true, accountEntryRoute: '//evil.example' }, {}).accountEntryRoute, undefined)
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	assert.equal(headerToolsOf(conduction.headerTools, {}).accountEntryRoute, '/account')
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(tools, /this\.accountEntryRoute \|\| this\.accountLink\.route/)
	assert.match(tools, /this\.hrefFor\(this\.accountEntryRoute\)/)
})

// Board conduction/PtChrome: the language choice is one globe button beside the bell.
test('languageMenu only holds as true, and mijn-conduction asks for it', () => {
	assert.equal(headerToolsOf({ languageMenu: true }, {}).languageMenu, true)
	assert.equal(headerToolsOf({ languageMenu: 'yes' }, {}).languageMenu, undefined)
	assert.equal(headerToolsOf({ accountMenu: true }, {}).languageMenu, undefined)
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	const commonground = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	assert.equal(headerToolsOf(conduction.headerTools, {}).languageMenu, true)
	assert.equal(headerToolsOf(commonground.headerTools, {}).languageMenu, undefined)
})

test('with languageMenu the header draws the globe button beside the bell and no language links', () => {
	const header = read('src/site/components/BrandHeader.vue')
	assert.match(header, /headerShowsLanguages\(\) \{[\s\S]*?this\.headerTools\.languageMenu !== true/)
	assert.match(header, /headerToolsSwitches\(\) \{[\s\S]*?languageMenu: this\.languageMenuEntries,/)
	assert.equal((header.match(/v-bind="\{ \.\.\.headerToolsAccount, \.\.\.headerToolsMenu \}"/g) || []).length, 2)
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	const session = tools.indexOf('class="pq-header-tools__session"')
	const button = tools.indexOf('<LanguageMenu', session)
	const bell = tools.indexOf('v-for="action in actions"')
	assert.ok(session > 0 && button > session && button < bell)
	assert.match(tools, /v-if="!session && languageMenu\.length > 1"/)
	const menu = read('src/site/components/chrome/LanguageMenu.vue')
	assert.match(menu, /aria-haspopup="menu"[\s\S]*:aria-expanded="String\(open\)"[\s\S]*:aria-label="buttonLabel"/)
	assert.match(menu, /role="menuitemradio"[\s\S]*:aria-checked="String\(isCurrent\(entry\)\)"[\s\S]*:hreflang="entry\.locale"[\s\S]*:lang="entry\.locale"/)
	assert.match(menu, /@keydown\.esc="close"/)
})

// Board conduction/PtChrome: a person at several clients switches the organisation in the account menu.
test('organisationSwitch only holds with the account menu, and mijn-conduction asks for it', () => {
	assert.equal(headerToolsOf({ accountMenu: true, organisationSwitch: true }, {}).organisationSwitch, true)
	assert.equal(headerToolsOf({ organisationSwitch: true }, {}).organisationSwitch, undefined)
	assert.equal(headerToolsOf({ accountMenu: true, organisationSwitch: 'yes' }, {}).organisationSwitch, undefined)
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	assert.equal(headerToolsOf(conduction.headerTools, {}).organisationSwitch, true)
})

test('the account menu starts with the organisations as radio items, only with two or more', () => {
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	const group = tools.indexOf('v-if="organisations.length > 1"')
	const ownArea = tools.indexOf('v-for="entry in leadingEntries"')
	assert.ok(group > 0 && group < ownArea)
	assert.match(tools, /role="group"\s+:aria-label="organisationLabel"/)
	assert.match(tools, /role="menuitemradio"[\s\S]*?:aria-checked="\s*String\(organisation\.active === true\)\s*"/)
	assert.match(tools, /<li role="separator"/)
	assert.match(tools, /chooseOrganisation\(organisation\) \{[\s\S]*?if \(organisation\.active !== true\) \{\s*this\.\$emit\('chooseOrganisation', organisation\.clientId\)/)
	const header = read('src/site/components/BrandHeader.vue')
	assert.match(header, /headerToolsSwitches\(\) \{[\s\S]*?organisations: this\.switchOrganisations,/)
	assert.match(header, /chooseOrganisation: \(organisation\) => this\.\$emit\('chooseOrganisation', organisation\)/)
	assert.equal((header.match(/v-on="headerToolsListeners"/g) || []).length, 2)
	assert.match(header, /switchOrganisations\(\) \{\s*return this\.headerTools\.organisationSwitch === true/)
	const app = read('src/site/App.vue')
	assert.match(app, /@chooseOrganisation="chooseOrganisation"/)
	assert.match(app, /return chooseOrganisationAt\(this\.organisationApi, clientId\)/)
	const lib = read('src/site/lib/organisationSwitch.js')
	assert.match(lib, /if \(api && \(await api\.chooseOrganisation\(clientId\)\)\) \{\s*window\.location\.reload\(\)/)
})

test('the portal api reads and chooses organisations, an unreadable list draws nothing', async () => {
	const { createOrganisationApi } = await import('../src/shared/portalApi.js')
	const calls = []
	const realFetch = globalThis.fetch
	globalThis.fetch = async (url, init = {}) => {
		calls.push({ url: String(url), method: init.method || 'GET', body: init.body })
		if (String(url).endsWith('/organisations')) {
			return new Response(JSON.stringify({ organisations: [{ clientId: 'c1', organisationName: 'Conduction', active: true }, { clientId: 'c2', organisationName: 'Noorderwaard', active: false }] }), { status: 200, headers: { 'Content-Type': 'application/json' } })
		}
		return new Response('{}', { status: String(url).includes('/active') && JSON.parse(init.body).clientId === 'c2' ? 200 : 403 })
	}
	try {
		const api = createOrganisationApi({ apiBase: '/portal/api' })
		const list = await api.listOrganisations()
		assert.equal(list.length, 2)
		assert.equal(await api.chooseOrganisation('c2'), true)
		assert.equal(await api.chooseOrganisation('other'), false)
		const put = calls.find((c) => c.method === 'PUT')
		assert.match(put.url, /\/organisations\/active$/)
		assert.deepEqual(JSON.parse(put.body), { clientId: 'c2' })
		globalThis.fetch = async () => new Response('', { status: 500 })
		assert.deepEqual(await api.listOrganisations(), [])
	} finally {
		globalThis.fetch = realFetch
	}
})

// Board conduction/PtHomePhone: on a phone the menu is an icon on the logo row, beside the languages and the bell.
test('compactMenu only holds as true, and mijn-conduction asks for it', () => {
	assert.equal(headerToolsOf({ compactMenu: true }, {}).compactMenu, true)
	assert.equal(headerToolsOf({ compactMenu: 'yes' }, {}).compactMenu, undefined)
	assert.equal(headerToolsOf({ accountMenu: true }, {}).compactMenu, undefined)
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	const commonground = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	assert.equal(headerToolsOf(conduction.headerTools, {}).compactMenu, true)
	assert.equal(headerToolsOf(commonground.headerTools, {}).compactMenu, undefined)
})

test('with compactMenu the phone header puts an icon-only menu button on the logo row', () => {
	const header = read('src/site/components/BrandHeader.vue')
	assert.match(header, /compactMenu: this\.headerTools\.compactMenu === true,/)
	assert.equal((header.match(/v-bind="\{ \.\.\.headerToolsAccount, \.\.\.headerToolsMenu \}"/g) || []).length, 2)
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(tools, /'pq-header-tools--compact-menu': compactMenu,/)
	assert.match(tools, /<span class="pq-header-tools__menu-label">\{\{ menuLabel \}\}<\/span>/)
	const css = read('css/site-theme.css')
	const phone = css.slice(css.indexOf('THE COMPACT PHONE MENU'))
	assert.ok(phone.length > 0 && css.indexOf('THE COMPACT PHONE MENU') > 0)
	assert.match(phone, /'logo account menu'/)
	assert.match(phone, /\.pq-header-tools--compact-menu\s+\.pq-header-tools__menu-label \{[\s\S]*?clip-path: inset\(50%\)/)
})

test('phoneMenuHoldsAccount only holds as true with the account menu, and mijn-conduction asks for it', () => {
	assert.equal(headerToolsOf({ accountMenu: true, phoneMenuHoldsAccount: true }, {}).phoneMenuHoldsAccount, true)
	assert.equal(headerToolsOf({ phoneMenuHoldsAccount: true }, {}).phoneMenuHoldsAccount, undefined)
	assert.equal(headerToolsOf({ accountMenu: true, phoneMenuHoldsAccount: 'yes' }, {}).phoneMenuHoldsAccount, undefined)
	const conduction = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
	assert.equal(headerToolsOf(conduction.headerTools, {}).phoneMenuHoldsAccount, true)
	const commonground = JSON.parse(read('lib/Settings/sites/mijn-commonground.json')).portal
	assert.equal(headerToolsOf(commonground.headerTools, {}).phoneMenuHoldsAccount, undefined)
})

test('with phoneMenuHoldsAccount the open phone nav lists each menu\'s items under its title', () => {
	const header = read('src/site/components/BrandHeader.vue')
	assert.match(header, /this\.designed\s+&& this\.headerTools\.phoneMenuHoldsAccount === true\s+&& this\.showNavigation\s+&& this\.menus\.length > 0/)
	assert.equal((header.match(/'pq-site__nav--lists-items': listsItemsOnPhone,/g) || []).length, 2)
	const phone = header.slice(header.indexOf('@media (max-width: 767px)'))
	assert.match(phone, /\.pq-site__nav--open\.pq-site__nav--lists-items\s+:deep\(\.ac-c-navigation__dropdown\) \{\s+display: block;\s+position: static;/)
})

test('with phoneMenuHoldsAccount the open phone menu ends with the account part, phones only', () => {
	const header = read('src/site/components/BrandHeader.vue')
	assert.match(header, /phoneMenuHoldsAccount: this\.listsItemsOnPhone,/)
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	assert.match(tools, /v-if="session && phoneMenuHoldsAccount && menuOpen"/)
	assert.match(tools, /v-if="person\.email"/)
	assert.match(tools, /data-testid="site-phone-account-signout"/)
	const css = read('css/site-theme.css')
	const part = css.slice(css.indexOf('THE ONE PHONE MENU'))
	assert.ok(css.indexOf('THE ONE PHONE MENU') > 0)
	assert.match(part, /^\.pq-header-tools__phone-account \{\s+display: none;/m)
	assert.match(part, /'panel panel panel'/)
	assert.match(part, /\.pq-header-tools--phone-account\s+\.pq-header-tools__account-menu \{\s+display: none;/)
})

test('the one phone menu is one column that grows with its items and fits the screen', () => {
	const header = read('src/site/components/BrandHeader.vue')
	const phone = header.slice(header.indexOf('@media (max-width: 767px)'))
	assert.match(phone, /\.pq-site__nav--lists-items\s+:deep\(\.ac-c-navigation__ul\) \{\s+flex-direction: column;\s+flex-wrap: nowrap;\s+align-items: stretch;\s+max-block-size: none;/)
	assert.match(phone, /\.pq-site__nav--lists-items\s+:deep\(\.ac-c-navigation__li\) \{[^}]*inline-size: 100%;[^}]*max-inline-size: 100%;/)
})

test('the phone account part shows the name and address the chip keeps for screen readers', () => {
	const css = read('css/site-theme.css')
	const part = css.slice(css.indexOf('THE ONE PHONE MENU'))
	assert.match(part, /\.pq-header-tools__phone-account \.pq-header-tools__who \{[^}]*position: static;[^}]*clip-path: none;/)
})

test('the phone account part names its organisation list under a visible Organisatie label', () => {
	const tools = read('src/site/components/chrome/HeaderTools.vue')
	const part = tools.slice(tools.indexOf('data-testid="site-phone-account"'))
	assert.match(part, /<p\s+v-if="organisations\.length > 1"\s+id="pq-phone-account-organisations"[\s\S]*?\{\{ organisationLabel \}\}\s+<\/p>\s+<ul\s+v-if="organisations\.length > 1"\s+class="pq-header-tools__organisations"\s+aria-labelledby="pq-phone-account-organisations">/)
	assert.match(part, /:aria-pressed="String\(organisation\.active === true\)"/)
	assert.match(part, /@click="chooseOrganisation\(organisation\)"/)
})
