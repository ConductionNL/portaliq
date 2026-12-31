<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The apps installed in one of the visitor's own environments, on a CMS
	page (client-environment-status task 2, REQ-CES-005): per app its name,
	installed version, the newest version in the app store and a state in a
	data badge whose text says it. The rows are the visitor's own
	`clientEnvironments` (stackiq), so another organisation's environment
	never shows (REQ-CES-001). A failed read says "Not available right now."
	(REQ-CES-011). Signed out the widget shows a sign-in prompt and reads
	nothing (REQ-SNW-012).
-->
<template>
	<div
		class="nl-own-apps"
		:class="{
			'nl-own-apps--card': display === 'card',
			'nl-own-apps--grid': display === 'grid',
			'nl-own-apps--table': display === 'table',
		}"
		data-testid="nl-own-apps">
		<SignInPrompt v-if="!signedIn" v-bind="promptProps" />
		<template
			v-else-if="
				display === 'card' || display === 'grid' || display === 'table'
			">
			<!-- Board conduction/PtHome "Je omgeving": the heading with the
			     environment's line under it and one link beside it, then per
			     app a mark, its name and use, its version and its state. -->
			<div class="pq-apps__head">
				<div>
					<h2 v-if="cardLabel" class="utrecht-heading-3 pq-apps__label">
						{{ cardLabel }}
					</h2>
					<p
						v-if="ledeText && display !== 'grid'"
						class="pq-apps__lede"
						data-testid="nl-own-apps-lede">
						{{ ledeText }}
					</p>
				</div>
				<a
					v-if="headLink"
					class="utrecht-link pq-apps__link"
					:href="headLink.href"
					data-testid="nl-own-apps-link"
					@click="follow($event, headLink)"
					>{{ headLink.label }}</a
				>
			</div>
			<!-- Board conduction/PtEnvironment "Apps": a table with per app
			     its mark and name, version, what is available, state, use and
			     the action authored for its state. -->
			<div
				v-if="display === 'table' && items.length > 0"
				class="pq-apps__scroll">
				<table class="pq-apps-table" data-testid="nl-own-apps-table">
					<thead>
						<tr>
							<th scope="col">{{ tr('App') }}</th>
							<th scope="col">{{ tr('Version') }}</th>
							<th scope="col">{{ tr('Available') }}</th>
							<th scope="col">{{ tr('State') }}</th>
							<th scope="col">{{ tr('Use') }}</th>
							<th
								v-if="hasActions"
								scope="col"
								class="pq-apps-table__action">
								{{ tr('Action') }}
							</th>
						</tr>
					</thead>
					<tbody>
						<tr
							v-for="item in items"
							:key="item.key"
							data-testid="nl-own-apps-row">
							<td>
								<span class="pq-apps-table__app">
									<span class="pq-apps__mark" aria-hidden="true">{{
										markOf(item.name)
									}}</span>
									<span class="pq-apps__name">{{
										item.name
									}}</span>
								</span>
							</td>
							<td class="pq-apps-table__version">
								{{ item.installed }}
							</td>
							<td class="pq-apps-table__version">
								{{ item.available }}
							</td>
							<td class="pq-apps-table__state">
								<DataBadge
									v-if="item.state"
									:text="item.state"
									:state="item.tone" />
							</td>
							<td class="pq-apps-table__usage">{{ item.usage }}</td>
							<td v-if="hasActions" class="pq-apps-table__action">
								<a
									v-if="actionOf(item)"
									class="utrecht-link"
									:href="actionOf(item).href"
									data-testid="nl-own-apps-action"
									@click="follow($event, actionOf(item))"
									>{{ actionOf(item).label }}</a
								>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
			<!-- Board commonground/PtStart "Apps": the apps as tiles, a mark
			     over each name, four in a row, the line under them. -->
			<ul
				v-else-if="display !== 'table' && items.length > 0"
				class="pq-apps"
				:class="display === 'grid' ? 'pq-apps--grid' : 'pq-apps--card'">
				<li
					v-for="item in items"
					:key="item.key"
					class="pq-apps__row"
					data-testid="nl-own-apps-row">
					<span class="pq-apps__mark" aria-hidden="true">{{
						markOf(item.name)
					}}</span>
					<span v-if="display === 'grid'" class="pq-apps__name">{{
						item.name
					}}</span>
					<template v-else>
						<span class="pq-apps__words">
							<span class="pq-apps__name">{{ item.name }}</span>
							<span v-if="item.usage" class="pq-apps__use">{{
								item.usage
							}}</span>
						</span>
						<span v-if="item.installed" class="pq-apps__installed">{{
							`v${item.installed}`
						}}</span>
						<DataBadge
							v-if="item.state"
							:text="item.state"
							:state="item.tone" />
						<!-- A self-hosted client updates in their own app store
						     (board conduction/PtHomeMkb): the newer release links its notes. -->
						<a
							v-if="item.releaseNotes"
							class="utrecht-link pq-apps__notes"
							data-testid="nl-own-apps-release-notes"
							:href="item.releaseNotes"
							target="_blank"
							rel="noopener noreferrer"
							>{{ tr('Release notes') }}</a
						>
					</template>
				</li>
			</ul>
			<!-- The card keeps its frame and heading without apps and says
			     why in a calm sentence. -->
			<p
				v-else-if="!loading"
				class="utrecht-paragraph pq-apps__empty"
				data-testid="nl-own-apps-none">
				{{
					failed
						? tr('Not available right now.')
						: emptyText || tr('There is nothing to show here yet.')
				}}
			</p>
			<p
				v-if="ledeText && display === 'grid' && items.length > 0"
				class="pq-apps__lede pq-apps__lede--under"
				data-testid="nl-own-apps-lede">
				{{ ledeText }}
			</p>
		</template>
		<template v-else-if="items.length > 0">
			<WidgetHeading
				:label="label"
				:labels="labels"
				:link="link"
				:language="language"
				@navigate="$emit('navigate', $event)" />
			<ul class="pq-apps">
				<li
					v-for="item in items"
					:key="item.key"
					class="pq-apps__row"
					data-testid="nl-own-apps-row">
					<span class="pq-apps__name">{{ item.name }}</span>
					<span v-if="item.installed" class="pq-apps__version">{{
						tr('Installed {version}', { version: item.installed })
					}}</span>
					<span v-if="item.available" class="pq-apps__version">{{
						tr('Available {version}', { version: item.available })
					}}</span>
					<DataBadge
						v-if="item.state"
						:text="item.state"
						:state="item.tone" />
					<span v-if="item.usage" class="pq-apps__usage">{{
						item.usage
					}}</span>
					<a
						v-if="item.releaseNotes"
						class="utrecht-link pq-apps__notes"
						data-testid="nl-own-apps-release-notes"
						:href="item.releaseNotes"
						target="_blank"
						rel="noopener noreferrer"
						>{{ tr('Release notes') }}</a
					>
				</li>
			</ul>
		</template>
		<p
			v-else-if="failed"
			class="utrecht-paragraph"
			data-testid="nl-own-apps-failed">
			{{ tr('Not available right now.') }}
		</p>
		<p
			v-else-if="!loading"
			class="utrecht-paragraph"
			data-testid="nl-own-apps-none">
			{{ tr('There is nothing to show here yet.') }}
		</p>
	</div>
</template>

<script>
import DataBadge from '../../components/mijn/DataBadge.vue'
import SignInPrompt from '../../components/mijn/SignInPrompt.vue'
import WidgetHeading from '../WidgetHeading.vue'
import { textLanguage } from '../../../shared/readingLanguage.js'
import { longDate } from '../../components/mijn/dates.js'
import { MIJN_LANGUAGES } from '../../components/mijn/languages.js'
import { staysInSite } from '../../components/mijn/links.js'
import { mijnTranslator } from '../../components/mijn/translator.js'
import ownRows from '../ownRowsMixin.js'
import {
	appItems,
	appMark,
	cardLink,
	environmentLede,
	installedApps,
	localText,
	rowAction,
} from './apps.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-each-app-with-its-version-and-what-is-next-req-ces-005
 */
export default {
	name: 'NlOwnApps',

	components: { DataBadge, SignInPrompt, WidgetHeading },

	mixins: [ownRows],

	props: {
		/** The row field that lists the installed apps. */
		appsField: { type: String, default: 'apps' },
		/** `card` draws the block as board conduction/PtHome "Je omgeving", `grid` as tiles (board commonground/PtStart "Apps"), `table` as the table of board conduction/PtEnvironment; '' as a plain list. */
		display: { type: String, default: '' },
		/** The line under the heading, `{field}` from the environment row: one text or `{nl, en}`. */
		lede: { type: [String, Object], default: '' },
		/** The link beside the heading: `{label, labels?, href}`, a path in the site. */
		link: { type: Object, default: null },
		/** The table's row actions, one per state kind (`planned`, `trial`, `update`, `current`, `default`): `[{kind, label, labels?, href}]`, a path in the site. */
		actions: { type: Array, default: null },
		/** What the card says without apps: one text or `{nl, en}`. */
		empty: { type: [String, Object], default: '' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {string} The card's heading in the page language (`labels`), else the plain `label`.
		 * @spec openspec/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-widget-may-draw-a-link-beside-its-heading
		 */
		cardLabel() {
			return localText(this.labels, this.language) || this.label
		},

		/**
		 * @return {Array<object>} The installed apps as rows.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-each-app-with-its-version-and-what-is-next-req-ces-005
		 */
		items() {
			const locale = this.mijn?.locale || this.locale
			return appItems(
				installedApps(this.rows, this.routeParam, this.appsField),
				this.tr,
				(value) => longDate(value, locale),
			)
		},

		/**
		 * @return {string} The page language the authored texts are read in.
		 */
		language() {
			return textLanguage(this.mijn?.locale || this.locale, MIJN_LANGUAGES)
		},

		/**
		 * @return {string} The line under the card's heading, or ''.
		 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
		 */
		ledeText() {
			return environmentLede(this.rows, {
				lede: this.lede,
				routeParam: this.routeParam,
				language: this.language,
			})
		},

		/**
		 * @return {string} What the card says without apps, in the page language, or ''.
		 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
		 */
		emptyText() {
			return localText(this.empty, this.language)
		},

		/**
		 * @return {{label: string, href: string, route: string}|null} The link beside the card's heading.
		 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
		 */
		headLink() {
			return cardLink(this.link, this.language)
		},

		/**
		 * @return {boolean} Whether the table draws an action column.
		 * @spec openspec/changes/environment-apps-table/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-table-with-an-action-per-app
		 */
		hasActions() {
			return this.items.some((item) => this.actionOf(item) !== null)
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portaliq-cms/spec.md#requirement-a-mijn-omgeving-widget-must-show-only-the-visitors-own-data-req-snw-012
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},

	methods: {
		/**
		 * The mark of an app in the card.
		 *
		 * @param {string} name The app's name.
		 * @return {string} The mark.
		 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
		 */
		markOf(name) {
			return appMark(name)
		},

		/**
		 * The table's action for one row, by the row's state kind.
		 *
		 * @param {{kind: string}} item The row.
		 * @return {{label: string, href: string, route: string}|null} The action.
		 * @spec openspec/changes/environment-apps-table/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-table-with-an-action-per-app
		 */
		actionOf(item) {
			return rowAction(this.actions, {
				kind: item.kind,
				language: this.language,
			})
		},

		/**
		 * Follow the card's link inside the site; a modified click opens it as the browser would.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{route: string}} link The link.
		 * @return {void}
		 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
		 */
		follow(event, link) {
			if (staysInSite(event, link)) {
				event.preventDefault()
				this.$emit('navigate', link.route)
			}
		},
	},
}
</script>

<style scoped>
.pq-apps {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-apps__row {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.75rem;
	padding-block: 0.5rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-apps__name {
	flex: 1 1 10rem;
	font-weight: 600;
}

.pq-apps__version,
.pq-apps__usage {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}

.pq-apps__usage {
	flex-basis: 100%;
}

/* The card of board conduction/PtHome "Je omgeving". The mark's shape is
   the set's (`--nldesign-website-own-apps-mark-clip-path`): a hexagon for
   Conduction, a plain square elsewhere. */
.pq-apps__head {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-start;
	justify-content: space-between;
	gap: 0.5rem 1rem;
	padding-block-end: var(
		--nldesign-website-own-apps-head-padding-block-end,
		0.75rem
	);
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
}

.pq-apps__label {
	margin: 0;
}

.pq-apps__lede {
	margin: 0.125rem 0 0;
	color: var(--utrecht-document-muted-color, inherit);
	font-family: var(--nldesign-website-own-apps-lede-font-family, inherit);
	font-size: var(--nldesign-website-own-apps-lede-font-size, 0.75rem);
}

/* The table's line under its title reads in body text (board
   conduction/PtEnvironment), where the card draws its host line in mono
   (board conduction/PtHome); a theme may set it with its own tokens. */
.nl-own-apps--table .pq-apps__lede {
	font-family: var(--nldesign-website-own-apps-table-lede-font-family, inherit);
	font-size: var(--nldesign-website-own-apps-table-lede-font-size, 0.875rem);
}

/* The release notes link of an app with an update waiting. */
.pq-apps__notes {
	font-size: var(--nldesign-website-head-link-font-size, 0.875rem);
}

/* The head link takes the shared head-link tokens, like WidgetHeading. */
.pq-apps__link {
	font-size: var(--nldesign-website-head-link-font-size, 0.875rem);
	font-weight: var(--nldesign-website-head-link-font-weight, inherit);
	text-decoration-line: var(
		--nldesign-website-head-link-text-decoration,
		var(
			--_utrecht-link-state-text-decoration,
			var(--utrecht-link-text-decoration, underline)
		)
	);
}

.pq-apps__link:is(:hover, :focus-visible) {
	text-decoration-line: underline;
}

.pq-apps--card .pq-apps__row {
	flex-wrap: nowrap;
	gap: 0.75rem;
	padding-block: var(--nldesign-website-own-apps-row-padding-block, 0.75rem);
}

/* On a phone a card row wraps, so a long state ("Gepland 31 december 2026")
   moves under the app's name rather than past the screen's edge. */
@media (max-width: 30rem) {
	.pq-apps--card .pq-apps__row {
		flex-wrap: wrap;
	}
}

.pq-apps__mark {
	display: inline-flex;
	flex: 0 0 auto;
	align-items: center;
	justify-content: center;
	inline-size: var(--nldesign-website-own-apps-mark-size, 2.25rem);
	block-size: var(--nldesign-website-own-apps-mark-block-size, 2.25rem);
	clip-path: var(--nldesign-website-own-apps-mark-clip-path, none);
	border-radius: var(--nldesign-website-own-apps-mark-border-radius, 4px);
	background-color: var(
		--nldesign-website-own-apps-mark-background-color,
		var(--utrecht-button-primary-action-background-color, CanvasText)
	);
	color: var(
		--nldesign-website-own-apps-mark-color,
		var(--utrecht-button-primary-action-color, Canvas)
	);
	font-size: 0.75rem;
	font-weight: 700;
}

.pq-apps__words {
	display: flex;
	flex: 1 1 auto;
	flex-direction: column;
	min-inline-size: 0;
}

.pq-apps__words > .pq-apps__name {
	flex: none;
}

.pq-apps__use {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.8125rem;
}

.pq-apps__empty {
	margin-block: 0.75rem 0;
}

/* On a phone the name and use keep the row's width; the version and the
   state move to a second line, under the name. */
@media (max-width: 480px) {
	.pq-apps--card .pq-apps__row {
		flex-wrap: wrap;
		row-gap: 0.25rem;
	}

	.pq-apps--card .pq-apps__words {
		flex-basis: calc(
			100% - var(--nldesign-website-own-apps-mark-size, 2.25rem) - 0.75rem
		);
	}

	.pq-apps--card .pq-apps__installed {
		margin-inline-start: calc(
			var(--nldesign-website-own-apps-mark-size, 2.25rem) + 0.75rem
		);
	}
}

.pq-apps--grid {
	display: grid;
	grid-template-columns: repeat(
		var(--nldesign-website-own-apps-grid-columns, 4),
		minmax(0, 1fr)
	);
	row-gap: var(--nldesign-website-own-apps-grid-row-gap, 0.75rem);
	column-gap: var(--nldesign-website-own-apps-grid-column-gap, 0.5rem);
	padding-block-start: 0.75rem;
}

.pq-apps--grid .pq-apps__row {
	flex-direction: column;
	flex-wrap: nowrap;
	gap: 0.375rem;
	padding-block: 0;
	border-block-end: 0;
	text-align: center;
}

.pq-apps--grid .pq-apps__name {
	flex: none;
	font-size: var(--nldesign-website-own-apps-grid-name-font-size, 0.75rem);
	font-weight: 400;
	overflow-wrap: anywhere;
}

.nl-own-apps--grid .pq-apps__head {
	padding-block-end: 0;
	border-block-end: 0;
}

.pq-apps__lede--under {
	margin-block-start: 0.75rem;
}

.pq-apps__installed {
	color: var(--utrecht-document-muted-color, inherit);
	font-family: var(--nldesign-website-own-apps-lede-font-family, inherit);
	font-size: 0.75rem;
}
/* The table of board conduction/PtEnvironment "Apps". On a narrow screen
   the table scrolls inside its card, so the page never does. */
.pq-apps__scroll {
	overflow-x: auto;
	/* The wide table scrolls in here and never widens the page. */
	contain: inline-size;
}

/* As a grid item the widget would grow to the table's width and push the
   page wider than the screen; it keeps the width it is given instead. */
.nl-own-apps--table {
	min-inline-size: 0;
	/* The card comes from the theme (board conduction/PtEnvironment); unthemed it stays plain. */
	padding: var(--nldesign-website-collection-card-padding, 0);
	border: var(--nldesign-website-collection-card-border-width, 0) solid
		var(--nldesign-website-collection-card-border-color, transparent);
	border-radius: var(--nldesign-website-collection-card-border-radius, 0);
	background: var(--nldesign-website-collection-card-background, transparent);
}

.pq-apps-table {
	inline-size: 100%;
	/* The site's reset fixes every table's layout, which gives each column
	   the same width so a long name or state runs into the next column.
	   This table sizes its columns to their content and scrolls instead. */
	table-layout: auto;
	border-collapse: collapse;
}

.pq-apps-table .pq-apps__name {
	flex: 0 1 auto;
}

.pq-apps-table__usage {
	min-inline-size: 9rem;
}

.pq-apps-table th,
.pq-apps-table td {
	padding: 0.75rem;
	border-block-end: 1px solid
		var(--nldesign-website-record-pairs-rule-color, currentcolor);
	text-align: start;
	vertical-align: middle;
}

.pq-apps-table th {
	font-size: 0.875rem;
	font-weight: 600;
}

.pq-apps-table__app {
	display: flex;
	align-items: center;
	gap: 0.75rem;
}

.pq-apps-table__version {
	font-variant-numeric: tabular-nums;
	white-space: nowrap;
}

/* A name and a state keep their own column: the table grows and scrolls
   inside its card instead of letting them run over the next column. */
.pq-apps-table .pq-apps__name {
	flex: 0 1 auto;
	white-space: nowrap;
}

.pq-apps-table__state {
	white-space: nowrap;
}

.pq-apps-table .pq-apps-table__action {
	text-align: end;
	white-space: nowrap;
}
</style>
