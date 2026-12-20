<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"My details" on the site (identity-registered-details T05-T07), ported from
	the React portal's RegisteredDetailsPage.jsx. What the base registrations
	hold about the signed-in person: the BRP record for a resident, the KvK
	record for a business user. Read when the screen opens, never stored. Each
	empty state says why. The request links appear only when the portal bound a
	published form to them.
-->
<template>
	<p
		v-if="details === null"
		class="utrecht-paragraph"
		role="status"
		data-testid="details-loading">
		{{ t('Loading…') }}
	</p>
	<section
		v-else-if="!recordView"
		class="pq-details"
		aria-labelledby="pq-details-title"
		data-testid="registered-details">
		<!-- A page that leads the details (detailsLead): a muted line right
		     above the heading, "Klant sinds juni 2024 · klantnummer ..."
		     (board zuidwaard/PtAccount). -->
		<div
			v-for="entry in detailsSections.lead"
			:key="entry.key"
			class="pq-details__lead"
			:data-page="entry.page.id"
			data-testid="details-lead">
			<ContributionPage
				:entry="entry"
				:session="session"
				:portal="portal"
				v-bind="pageContext"
				@navigate="navigate" />
		</div>
		<!-- The page title: the shell leaves its own h1 out for this page
		     (OWNS_HEADING in pages/registry.js). -->
		<div class="pq-details__head">
			<div class="pq-details__heading">
				<h1 id="pq-details-title" class="utrecht-heading-2">
					{{ t('My details') }}
				</h1>
				<!-- The portal's own sentence under the heading (detailsIntro, board
				     zuidwaard/PtAccount: "Zo kennen wij je. ..."). -->
				<p
					v-if="intro"
					class="utrecht-paragraph pq-details__intro"
					data-testid="details-intro">
					{{ intro }}
				</p>
			</div>
			<!-- One button beside the heading that opens the first card's
			     'Change' (board zuidwaard/PtAccount, 'Gegevens wijzigen'); only
			     while a card on the page offers one. -->
			<div
				v-if="offersExport || edits.offers.length > 0"
				class="pq-details__actions">
				<!-- 'Alles downloaden' (board zuidwaard/PtAccount): while a card's
				     row offers the export (download-everything-we-hold). -->
				<button
					v-if="offersExport"
					type="button"
					class="utrecht-button utrecht-button--secondary-action pq-details__change"
					data-testid="details-export"
					:disabled="exportState === 'asking'"
					@click="askExport">
					{{ t('Download everything') }}
				</button>
				<button
					v-if="edits.offers.length > 0"
					type="button"
					class="utrecht-button utrecht-button--primary-action pq-details__change"
					data-testid="details-change"
					@click="openFirstEdit">
					{{ t('Change details') }}
				</button>
			</div>
		</div>
		<p
			v-if="exportLine"
			class="utrecht-paragraph pq-details__export-status"
			role="status"
			data-testid="details-export-status">
			{{ exportLine }}
		</p>
		<p
			v-if="showsReason"
			class="utrecht-paragraph"
			role="status"
			data-testid="details-unavailable">
			{{ t(reason) }}
		</p>

		<template v-if="details.available === true && details.kind === 'person'">
			<p class="utrecht-paragraph">
				{{
					t(
						'These are the details the Personal Records Database (BRP) holds about you.',
					)
				}}
			</p>
			<dl class="pq-details__list">
				<div
					v-for="row in personRows"
					:key="row.label"
					class="pq-details__row">
					<dt>{{ row.label }}</dt>
					<dd>{{ row.value }}</dd>
				</div>
			</dl>
			<h3 class="utrecht-heading-3">
				{{ t('Address') }}
			</h3>
			<p class="utrecht-paragraph" data-testid="details-address">
				{{ address[0] }}<br />{{ address[1] }}
			</p>
			<p class="utrecht-paragraph">
				{{ residentsLine }}
			</p>
			<p v-if="links.addressInvestigation" class="utrecht-paragraph">
				<a class="utrecht-link" :href="links.addressInvestigation">{{
					t('Something wrong at this address?')
				}}</a>
			</p>
		</template>

		<template v-if="details.available === true && details.kind === 'company'">
			<p class="utrecht-paragraph">
				{{
					t(
						'These are the details the Chamber of Commerce (KvK) holds about your company.',
					)
				}}
			</p>
			<dl class="pq-details__list">
				<div
					v-for="row in companyRows"
					:key="row.label"
					class="pq-details__row">
					<dt>{{ row.label }}</dt>
					<dd>{{ row.value }}</dd>
				</div>
			</dl>
			<h3 class="utrecht-heading-3">
				{{ t('Branches') }}
			</h3>
			<p v-if="branches.length === 0" class="utrecht-paragraph">
				{{ t('The KvK lists no branches for this company.') }}
			</p>
			<ul v-else class="utrecht-unordered-list pq-details__branches">
				<li
					v-for="branch in branches"
					:key="branch.number"
					class="utrecht-unordered-list__item">
					<strong>{{ branch.name }}</strong>
					<template v-if="branch.main">
						({{ t('Main branch') }})
					</template>
					<br />{{
						t('Branch number {number}', { number: branch.number })
					}}
					<template v-if="branch.address">
						<br />{{ branch.address }}
					</template>
				</li>
			</ul>
		</template>

		<p
			v-if="details.available === true && links.correction"
			class="utrecht-paragraph">
			<a class="utrecht-link" :href="links.correction">{{
				t('Report an error in these details')
			}}</a>
		</p>

		<!-- Another app's part of the details page (detailsSection): its
		     blocks, no app heading (board zuidwaard/PtAccount). -->
		<section
			v-for="entry in detailsSections.rest"
			:key="entry.key"
			class="pq-details__section"
			:data-page="entry.page.id"
			data-testid="details-section">
			<ContributionPage
				:entry="entry"
				:session="session"
				:portal="portal"
				v-bind="pageContext"
				@navigate="navigate" />
		</section>

		<!-- Where the resident is signed in (board zuidwaard/PtAccount). -->
		<SignInSecurity
			v-if="session"
			class="pq-details__section"
			:api="api"
			:t="t"
			:locale="locale"
			@removed="$emit('removed')" />

		<!-- The resident's notice choices in one line (detailsNotices, board
		     zuidwaard/PtAccount: "Berichten en meldingen"). -->
		<section
			v-if="noticeLines.length"
			class="pq-details__section pq-details-card"
			aria-labelledby="pq-details-notices"
			data-testid="details-notices">
			<div class="pq-details-card__head">
				<h2 id="pq-details-notices" class="utrecht-heading-3">
					{{ t('Messages and notifications') }}
				</h2>
				<a
					class="utrecht-link"
					:href="hrefOf(inboxRoute)"
					data-testid="details-notices-link"
					@click.prevent="navigate(inboxRoute)"
					>{{ t('Messages') }}</a
				>
			</div>
			<p
				class="utrecht-paragraph pq-details-notices__text"
				data-testid="details-notices-text">
				{{ noticeLines.join(' ') }}
			</p>
		</section>

		<!-- The portal's own cards at the end (detailsCards, board
		     zuidwaard/PtAccount: "Je gegevens en privacy"). -->
		<section
			v-for="(card, index) in cards"
			:key="'card-' + index"
			class="pq-details__section pq-details-card"
			:aria-labelledby="'pq-details-card-' + index"
			data-testid="details-card">
			<h2 :id="'pq-details-card-' + index" class="utrecht-heading-3">
				{{ card.title }}
			</h2>
			<ul v-if="card.rows.length" class="pq-details-card__rows">
				<li
					v-for="(row, at) in card.rows"
					:key="at"
					data-testid="details-card-row">
					<a
						v-if="row.route"
						class="pq-details-card__row"
						:href="hrefOf(row.route)"
						@click.prevent="navigate(row.route)">
						<span class="pq-details-card__text">
							<strong>{{ row.title }}</strong>
							<span v-if="row.meta" class="pq-details-card__meta">{{
								row.meta
							}}</span>
						</span>
						<svg
							class="pq-details-card__chevron"
							width="18"
							height="18"
							viewBox="0 0 24 24"
							aria-hidden="true">
							<path
								d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" />
						</svg>
					</a>
					<button
						v-else-if="row.action === 'exportAll'"
						type="button"
						class="pq-details-card__row pq-details-card__row--action"
						data-testid="details-export-row"
						:disabled="exportState === 'asking'"
						@click="askExport">
						<span class="pq-details-card__text">
							<strong>{{ row.title }}</strong>
							<span class="pq-details-card__meta">{{
								exportLine || row.meta
							}}</span>
						</span>
						<svg
							class="pq-details-card__chevron"
							width="18"
							height="18"
							viewBox="0 0 24 24"
							aria-hidden="true">
							<path
								d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" />
						</svg>
					</button>
					<span v-else class="pq-details-card__row">
						<span class="pq-details-card__text">
							<strong>{{ row.title }}</strong>
							<span v-if="row.meta" class="pq-details-card__meta">{{
								row.meta
							}}</span>
						</span>
					</span>
				</li>
			</ul>
			<p
				v-if="card.before || card.link || card.after"
				class="utrecht-paragraph pq-details-card__meta"
				data-testid="details-card-text">
				{{ card.before
				}}<a
					v-if="card.link"
					class="utrecht-link"
					:href="hrefOf(card.link.route)"
					@click.prevent="navigate(card.link.route)"
					>{{ card.link.label }}</a
				>{{ card.after }}
			</p>
		</section>
	</section>
	<!-- The details drawn from the record the account is linked to
	     (details-from-linked-record, board kvk/PtCompany): the portal's
	     `detailsRecord` names the sections, rows, lists and notes. -->
	<section
		v-else
		class="pq-details pq-record-details"
		aria-labelledby="pq-details-title"
		data-testid="record-details">
		<div class="pq-record-details__head">
			<div class="pq-record-details__heading">
				<span
					v-if="recordView.meta"
					class="pq-record-details__meta"
					data-testid="record-details-meta"
					>{{ recordView.meta }}</span
				>
				<!-- The same id as the person/company page, so the set's title line applies. -->
				<h1 id="pq-details-title" class="utrecht-heading-2" translate="no">
					{{ recordView.title || t('My details') }}
				</h1>
				<p
					v-if="recordView.intro"
					class="utrecht-paragraph pq-record-details__intro">
					{{ recordView.intro }}
				</p>
				<button
					v-if="recordOrganisation"
					type="button"
					class="pq-record-details__organisation"
					data-testid="record-details-organisation"
					@click="navigate(recordOrganisation.route)">
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path
							d="M12,18H6V14H12M21,14V12L20,7H4L3,12V14H4V20H14V14H18V20H20V14M20,4H4V6H20V4Z" />
					</svg>
					<span translate="no">{{ recordOrganisation.label }}</span>
					<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
						<path
							d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" />
					</svg>
				</button>
			</div>
			<div v-if="recordView.actions.length" class="pq-record-details__actions">
				<template
					v-for="(action, index) in recordView.actions"
					:key="'action-' + index">
					<!-- 'Exporteren als bestand' (board frankendesk/PtMyData):
					     asks for everything as one file, as the export row does. -->
					<button
						v-if="action.do === 'exportAll'"
						type="button"
						class="utrecht-button pq-record-details__button"
						:class="buttonClasses(action)"
						data-testid="record-details-export"
						:disabled="exportState === 'asking'"
						@click="askExport">
						<svg
							v-if="action.icon === 'download'"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path
								d="M5,20H19V18H5M19,9H15V3H9V9H5L12,16L19,9Z" /></svg
						>{{ action.label }}
					</button>
					<a
						v-else
						class="utrecht-button pq-record-details__button"
						:class="buttonClasses(action)"
						:href="action.href || hrefOf(action.route)"
						data-testid="record-details-action"
						@click="follow($event, action)">
						<svg
							v-if="action.icon === 'download'"
							viewBox="0 0 24 24"
							aria-hidden="true"
							focusable="false">
							<path
								d="M5,20H19V18H5M19,9H15V3H9V9H5L12,16L19,9Z" /></svg
						>{{ action.label }}</a
					>
				</template>
			</div>
		</div>
		<p
			v-if="exportLine"
			class="utrecht-paragraph pq-details__export-status"
			role="status"
			data-testid="record-details-export-status">
			{{ exportLine }}
		</p>
		<div
			class="pq-record-details__columns"
			:class="{
				'pq-record-details__columns--even': recordView.columns === 'even',
			}">
			<div
				v-for="column in ['main', 'aside']"
				:key="column"
				class="pq-record-details__column"
				:class="['pq-record-details__column--' + column]">
				<section
					v-for="(section, index) in recordView[column]"
					:key="column + index"
					class="pq-record-card"
					:class="[section.tone ? 'pq-record-card--' + section.tone : '']"
					:aria-labelledby="'pq-record-' + column + index"
					data-testid="record-details-card">
					<div class="pq-record-card__head">
						<h2
							:id="'pq-record-' + column + index"
							class="utrecht-heading-3">
							{{ section.title }}
						</h2>
						<a
							v-if="section.action"
							class="pq-record-card__action"
							:href="
								section.action.href || hrefOf(section.action.route)
							"
							@click="follow($event, section.action)">
							<svg
								v-if="section.action.icon === 'edit'"
								viewBox="0 0 24 24"
								aria-hidden="true"
								focusable="false">
								<path
									d="M20.71,7.04C21.1,6.65 21.1,6 20.71,5.63L18.37,3.29C18,2.9 17.35,2.9 16.96,3.29L15.12,5.12L18.87,8.87M3,17.25V21H6.75L17.81,9.93L14.06,6.18L3,17.25Z" /></svg
							>{{ section.action.label }}</a
						>
					</div>
					<p v-if="section.lead" class="pq-record-card__lead">
						<strong>{{ section.lead }}</strong>
						<span
							v-if="section.leadMeta"
							class="pq-record-details__meta"
							>{{ section.leadMeta }}</span
						>
					</p>
					<p v-if="section.text" class="pq-record-card__text">
						{{ section.text }}
					</p>
					<dl
						v-if="section.rows.length"
						class="pq-record-card__rows"
						:class="{ 'pq-record-card__rows--ends': section.rowEnds }"
						:style="
							section.labelWidth
								? { '--_pq-record-label': section.labelWidth + 'px' }
								: null
						">
						<div
							v-for="(row, at) in section.rows"
							:key="at"
							class="pq-record-card__row">
							<dt>{{ row.label }}</dt>
							<dd>{{ row.value }}</dd>
							<!-- Where the value comes from, or its 'wijzig' (board
							     frankendesk/PtMyData). -->
							<dd
								v-if="section.rowEnds"
								class="pq-record-card__row-end"
								data-testid="record-details-row-end">
								<span
									v-if="row.meta"
									class="pq-record-details__meta"
									>{{ row.meta }}</span
								>
								<a
									v-if="row.link"
									class="pq-record-card__row-link"
									:href="row.link.href || hrefOf(row.link.route)"
									@click="follow($event, row.link)"
									>{{ row.link.label }}</a
								>
							</dd>
						</div>
					</dl>
					<div
						v-if="section.notice"
						class="pq-record-card__notice"
						data-testid="record-details-notice">
						<span class="pq-record-card__notice-text">
							<strong>{{ section.notice.title }}</strong>
							<span
								v-if="section.notice.text"
								class="pq-record-details__meta"
								>{{ section.notice.text }}</span
							>
						</span>
						<span class="pq-record-card__notice-end">
							<span
								v-if="section.notice.badge"
								class="pq-record-badge pq-record-badge--waiting"
								>{{ section.notice.badge }}</span
							>
							<a
								v-if="section.notice.link"
								:href="
									section.notice.link.href
									|| hrefOf(section.notice.link.route)
								"
								@click="follow($event, section.notice.link)"
								>{{ section.notice.link.label }}</a
							>
						</span>
					</div>
					<ul v-if="section.items.length" class="pq-record-card__items">
						<li
							v-for="(item, at) in section.items"
							:key="at"
							class="pq-record-card__item">
							<span class="pq-record-card__code">{{ item.code }}</span>
							<span class="pq-record-card__item-text">
								<span class="pq-record-card__item-title">{{
									item.title
								}}</span>
								<span
									v-if="item.text"
									class="pq-record-details__meta"
									>{{ item.text }}</span
								>
							</span>
							<span
								v-if="item.badge"
								class="pq-record-badge"
								:class="['pq-record-badge--' + item.tone]"
								>{{ item.badge }}</span
							>
						</li>
					</ul>
					<ul v-if="section.people.length" class="pq-record-card__people">
						<li
							v-for="(entry, at) in section.people"
							:key="at"
							class="pq-record-card__person">
							<span class="pq-record-card__mark" aria-hidden="true">{{
								entry.mark
							}}</span>
							<span class="pq-record-card__item-text">
								<strong translate="no">{{ entry.title }}</strong>
								<span
									v-if="entry.text"
									class="pq-record-details__meta"
									>{{ entry.text }}</span
								>
							</span>
							<span
								v-if="entry.badge"
								class="pq-record-badge"
								:class="['pq-record-badge--' + entry.tone]"
								>{{ entry.badge }}</span
							>
						</li>
					</ul>
					<div
						v-for="(note, at) in section.notes"
						:key="'note-' + at"
						class="pq-record-card__note">
						<strong v-if="note.title">{{ note.title }}</strong>
						<span
							>{{ note.text }}
							<a
								v-if="note.link"
								:href="note.link.href || hrefOf(note.link.route)"
								@click="follow($event, note.link)"
								>{{ note.link.label }}</a
							></span
						>
					</div>
					<p v-if="section.note" class="pq-record-card__note-line">
						{{ section.note }}
					</p>
					<a
						v-if="section.link"
						class="pq-record-card__link"
						:href="section.link.href || hrefOf(section.link.route)"
						@click="follow($event, section.link)"
						>{{ section.link.label }}</a
					>
				</section>
			</div>
		</div>
		<SignInSecurity
			v-if="session && recordView.signIns"
			class="pq-details__section"
			:api="api"
			:t="t"
			:locale="locale"
			@removed="$emit('removed')" />
	</section>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import { tabStorage, takeDownloadToken } from '../../../shared/downloadLink.js'
import { offersNews } from '../../../shared/newsChoice.js'
import { routeForNav } from '../../../shared/portalNav.js'
import {
	greetingOrganisationFor,
	portalTextIn,
} from '../../components/mijn/greeting.js'
import {
	detailsLeadsAndRest,
	detailsSectionsOf,
} from '../../components/mijn/home.js'
import { siteHref } from '../../components/mijn/siteHref.js'
import { createDetailsEdits, firstEdit } from './detailsEdits.js'
import { EXPORT_LINES, exportStateOf } from './detailsExport.js'
import { calendarDate, readerLocale } from './format.js'
import { noticeSentences } from './noticeSummary.js'
import { recordPage } from './recordDetails.js'
import {
	addressLines,
	detailsCardsIn,
	reasonText,
	showsUnavailable,
} from './registeredDetails.js'

/** Where the resident changes their notice choices. */
const INBOX_ROUTE = routeForNav({ special: 'inbox' })

export default {
	name: 'RegisteredDetailsPage',

	components: {
		// On demand: only a page another app adds loads it.
		ContributionPage: defineAsyncComponent(
			() => import('../collections/ContributionPage.vue'),
		),

		SignInSecurity: defineAsyncComponent(() => import('./SignInSecurity.vue')),
	},

	provide() {
		// The cards register their 'Change' here (DetailCard).
		return { pqDetailsEdits: this.edits }
	},

	props: {
		/** The session as `/portal/api/session` returns it. */
		session: { type: Object, default: null },
		/** The portal record. */
		portal: { type: Object, default: null },
		/** The portal API adapter (`createPortalApi` shape). */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, required: true },
		/** The shell's `navigate(key, params)`. */
		navigate: { type: Function, default: () => {} },
		/** The reader's locale; the page's `<html lang>` when empty. */
		locale: { type: String, default: '' },
		/** An answer to show without fetching (test seam). */
		initialDetails: { type: Object, default: null },
		/** The signed-in navigation: the pages another app adds here (`detailsSection`). */
		nav: { type: Array, default: () => [] },
		/** The resident's contributions, for those pages' blocks. */
		contributions: { type: Object, default: null },
		/** Notice choices to show without fetching (test seam). */
		initialNotices: { type: Object, default: null },
	},

	emits: ['removed'],

	data() {
		return {
			details: this.initialDetails,
			notices: this.initialNotices,
			live: true,
			edits: createDetailsEdits(),
			exportState: '',
			inboxRoute: INBOX_ROUTE,
		}
	},

	computed: {
		/**
		 * What every contribution page on this page shares: the api, the
		 * contributions, the menu, the translator and the language.
		 *
		 * @return {object}
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
		 */
		pageContext() {
			return {
				api: this.api,
				contributions: this.contributions,
				nav: this.nav,
				t: this.t,
				locale: this.locale,
			}
		},

		/**
		 * The page drawn from the linked record, or null: only when the server
		 * answered with the record and the portal sets `detailsRecord`.
		 *
		 * @return {object|null}
		 * @spec openspec/changes/details-from-linked-record/specs/registered-details/spec.md
		 */
		recordView() {
			if (this.details?.available !== true) {
				return null
			}
			if (this.details.kind === 'record') {
				return recordPage(
					this.portal?.detailsRecord,
					this.details.record,
					readerLocale(this.locale),
				)
			}
			// A resident's own BRP record in the same cards, when the portal
			// says so (`detailsRecord.person`, board frankendesk/PtMyData).
			if (
				this.details.kind === 'person'
				&& this.portal?.detailsRecord?.person === true
			) {
				return recordPage(
					this.portal.detailsRecord,
					this.details.person,
					readerLocale(this.locale),
				)
			}
			return null
		},

		/**
		 * The organisation button under the heading (`detailsRecord.organisation`
		 * true): the overview's `greetingOrganisation`, filled from the session.
		 *
		 * @return {{label: string, route: string}|null}
		 */
		recordOrganisation() {
			if (this.portal?.detailsRecord?.organisation !== true) {
				return null
			}
			return greetingOrganisationFor(
				this.portal?.greetingOrganisation,
				this.session,
				readerLocale(this.locale),
			)
		},

		/**
		 * The pages another app adds to the details page: those that lead it,
		 * and the rest.
		 *
		 * @return {{lead: Array<object>, rest: Array<object>}}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-add-its-blocks-to-the-details-page
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-details-section-may-lead-the-details-page
		 */
		detailsSections() {
			return detailsLeadsAndRest(detailsSectionsOf(this.nav))
		},

		/**
		 * The portal's sentence under the heading, in the page's language, or ''.
		 *
		 * @return {string}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-a-sentence-under-my-details
		 */
		intro() {
			return portalTextIn(
				this.portal?.detailsIntro,
				this.portal?.detailsIntros,
				readerLocale(this.locale),
			)
		},

		/**
		 * The portal's own cards at the end of the page, in the page's language.
		 *
		 * @return {Array<object>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-its-own-cards-at-the-end-of-my-details
		 */
		cards() {
			return detailsCardsIn(
				this.portal?.detailsCards,
				readerLocale(this.locale),
			)
		},

		/**
		 * The kinds the portal sums up on this page.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
		 */
		noticeKinds() {
			return Array.isArray(this.portal?.detailsNotices)
				? this.portal.detailsNotices
				: []
		},

		/**
		 * The resident's notice choices said in the page's language, closed by
		 * where they change them; empty shows no card.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
		 */
		noticeLines() {
			const keys = noticeSentences(
				this.noticeKinds,
				this.notices,
				offersNews(this.contributions),
			)
			return keys.length
				? [...keys, 'You change this under Messages.'].map((key) =>
						this.t(key),
					)
				: []
		},

		links() {
			return this.details?.links || {}
		},

		reason() {
			return reasonText(this.details?.reason)
		},

		/**
		 * Whether the page says why it shows no registered record: not when
		 * the way in carries no identifier and other apps fill the page.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/registered-details/spec.md#requirement-an-unavailable-source-says-so-req-ird-003
		 */
		showsReason() {
			const sections =
				this.detailsSections.lead.length + this.detailsSections.rest.length
			return showsUnavailable(this.details, sections)
		},

		person() {
			return this.details?.person || {}
		},

		personRows() {
			return [
				{ label: this.t('Name'), value: this.person.name },
				{
					label: this.t('Date of birth'),
					value: calendarDate(
						this.person.birthDate,
						readerLocale(this.locale),
					),
				},
			].filter((row) => row.value)
		},

		address() {
			return addressLines(this.person.address)
		},

		residentsLine() {
			const count = this.person.residentsAtAddress
			if (!Number.isInteger(count)) {
				return this.t(
					'The number of residents at this address is not available.',
				)
			}
			return count === 1
				? this.t('1 person is registered at this address.')
				: this.t('{count} people are registered at this address.', { count })
		},

		company() {
			return this.details?.company || {}
		},

		companyRows() {
			return [
				{ label: this.t('Trade name'), value: this.company.tradeName },
				{ label: this.t('KvK number'), value: this.company.kvkNumber },
				{ label: this.t('Legal form'), value: this.company.legalForm },
			].filter((row) => row.value)
		},

		branches() {
			return Array.isArray(this.company.branches) ? this.company.branches : []
		},

		/**
		 * Whether a card's row offers the export (download-everything-we-hold).
		 *
		 * @return {boolean}
		 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#3
		 */
		offersExport() {
			return this.cards.some((card) =>
				card.rows.some((row) => row.action === 'exportAll'),
			)
		},

		/**
		 * What the export did, in the page language; '' before anything.
		 *
		 * @return {string}
		 */
		exportLine() {
			const key = EXPORT_LINES[this.exportState]
			return key ? this.t(key) : ''
		},
	},

	watch: {
		// The portal may arrive after the page; read the choices once it names kinds.
		noticeKinds: {
			handler() {
				this.readNotices()
			},

			immediate: true,
		},
	},

	/**
	 * Read the details when the screen opens.
	 *
	 * @return {Promise<void>} Resolves when read.
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-see-their-registered-details-req-srp-038
	 */
	async mounted() {
		this.saveMailedExport()
		if (this.initialDetails !== null) {
			return
		}
		const answer = await this.api.fetchRegisteredDetails()
		if (this.live) {
			this.details = answer || { available: false, reason: 'unavailable' }
		}
	},

	beforeUnmount() {
		this.live = false
	},

	methods: {
		/**
		 * Read the resident's notice choices when the portal sums them up here.
		 *
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
		 */
		async readNotices() {
			if (
				this.notices !== null
				|| this.noticeKinds.length === 0
				|| !this.api.fetchNotificationPreferences
			) {
				return
			}
			const answer = await this.api.fetchNotificationPreferences()
			if (this.live) {
				this.notices = answer
			}
		},

		/**
		 * Open the first card's edit form on the page.
		 *
		 * @return {void}
		 * @spec openspec/specs/site-forms/spec.md#requirement-my-details-offers-one-change-details-button
		 */
		openFirstEdit() {
			firstEdit(this.edits)?.open()
		},

		/**
		 * Ask for everything as one zip; the link comes by e-mail.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#3
		 */
		async askExport() {
			if (this.exportState === 'asking') {
				return
			}
			this.exportState = 'asking'
			const answer = await this.api.requestExport()
			if (this.live) {
				this.exportState = exportStateOf(answer)
			}
		},

		/**
		 * Save the zip a mailed link named, once (`#download=`, kept through
		 * the sign-in by the shell).
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#3
		 */
		async saveMailedExport() {
			const token = takeDownloadToken(tabStorage(globalThis))
			if (!token || typeof this.api.saveExport !== 'function') {
				return
			}
			this.exportState = 'saving'
			const saved = await this.api.saveExport(token)
			if (this.live) {
				this.exportState = saved?.ok ? 'saved' : 'gone'
			}
		},

		/**
		 * Follow a link of the record page: an in-site route opens in the shell,
		 * an href as a plain link.
		 *
		 * @param {Event} event The click.
		 * @param {{route: string, href: string}} link The link.
		 * @return {void}
		 */
		follow(event, link) {
			if (link?.route && !link.href) {
				event.preventDefault()
				this.navigate(link.route)
			}
		},

		/**
		 * @param {string} route An in-site route.
		 * @return {string} Its real address.
		 */
		hrefOf(route) {
			return siteHref(route)
		},

		/**
		 * The classes of a head button by its tone: primary, secondary, or
		 * danger (outlined in the danger colour, board frankendesk/PtMyData).
		 *
		 * @param {{tone: string}} action The button.
		 * @return {Array<string>}
		 */
		buttonClasses(action) {
			if (action.tone === 'danger') {
				return ['utrecht-button--secondary-action', 'utrecht-button--danger']
			}
			return [
				action.tone === 'secondary'
					? 'utrecht-button--secondary-action'
					: 'utrecht-button--primary-action',
			]
		},
	},
}
</script>

<style scoped>
.pq-details > * + * {
	margin-block-start: var(--utrecht-space-block-md, 1rem);
}

/* The title and its sentence at the left, the change button at the right
   (board zuidwaard/PtAccount); the button drops under them on a phone. */
.pq-details__head {
	display: flex;
	flex-wrap: wrap;
	align-items: flex-end;
	justify-content: space-between;
	gap: var(--utrecht-space-block-md, 1rem);
}

.pq-details__heading {
	flex: 1 1 24rem;
	min-width: 0;
}

.pq-details__heading > * + * {
	margin-block-start: var(--utrecht-space-block-md, 1rem);
}

.pq-details__change {
	flex: none;
}

.pq-details__actions {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
}

/* The export row reads as the rows beside it, as a button. */
.pq-details-card__row--action {
	width: 100%;
	padding-inline: 0;
	border: 0;
	background: none;
	color: inherit;
	font: inherit;
	text-align: start;
	cursor: pointer;
}

.pq-details-card__row--action:hover strong,
.pq-details-card__row--action:focus-visible strong {
	text-decoration: underline;
}

/* The lead reads as the board's eyebrow over the title. */
.pq-details__lead :deep(.utrecht-paragraph) {
	margin: 0;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 0.875rem;
}

.pq-details > .pq-details__lead + .pq-details__lead,
.pq-details > .pq-details__lead + .pq-details__head {
	margin-block-start: 0.375rem;
}

.pq-details__row {
	display: grid;
	grid-template-columns: minmax(8rem, 1fr) 2fr;
	gap: var(--utrecht-space-inline-md, 1rem);
}

.pq-details__row dt {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-details__row dd {
	margin: 0;
}

.pq-details-card__head {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	justify-content: space-between;
	gap: 0.5rem 1rem;
}

.pq-details-card__head .utrecht-heading-3 {
	margin: 0;
}

.pq-details-notices__text {
	margin-block: 0.5rem 0;
}

.pq-details-card__rows {
	list-style: none;
	margin: 0;
	padding: 0;
}

.pq-details-card__rows > li + li {
	border-block-start: 1px solid
		var(--thematiq-website-border, var(--nldesign-color-border, #d8dbe0));
}

.pq-details-card__row {
	display: flex;
	align-items: flex-start;
	gap: 0.75rem;
	padding-block: 0.75rem;
	color: inherit;
	text-decoration: none;
}

a.pq-details-card__row:hover strong,
a.pq-details-card__row:focus-visible strong {
	text-decoration: underline;
}

.pq-details-card__text {
	display: flex;
	flex: 1;
	flex-direction: column;
	gap: 2px;
}

/* The card's closing line reads as one sentence with its link inline: the
   vendored Utrecht link draws itself as a flex box, which puts a link in a
   sentence on a line of its own (board zuidwaard/PtAccount). */
p.pq-details-card__meta .utrecht-link {
	display: inline;
}

.pq-details-card__meta {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 0.875rem;
}

.pq-details-card__chevron {
	flex: none;
	fill: currentColor;
}
</style>
