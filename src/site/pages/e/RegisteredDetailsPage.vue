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
		v-else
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
				:api="api"
				:contributions="contributions"
				:nav="nav"
				:t="t"
				:locale="locale"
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
			<div v-if="offersExport || edits.offers.length > 0" class="pq-details__actions">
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
				:api="api"
				:contributions="contributions"
				:nav="nav"
				:t="t"
				:locale="locale"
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
					@click.prevent="navigate(inboxRoute)">{{ t('Messages') }}</a>
			</div>
			<p class="utrecht-paragraph pq-details-notices__text" data-testid="details-notices-text">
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
				<li v-for="(row, at) in card.rows" :key="at" data-testid="details-card-row">
					<a
						v-if="row.route"
						class="pq-details-card__row"
						:href="hrefOf(row.route)"
						@click.prevent="navigate(row.route)">
						<span class="pq-details-card__text">
							<strong>{{ row.title }}</strong>
							<span v-if="row.meta" class="pq-details-card__meta">{{ row.meta }}</span>
						</span>
						<svg
							class="pq-details-card__chevron"
							width="18"
							height="18"
							viewBox="0 0 24 24"
							aria-hidden="true">
							<path d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" />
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
							<span class="pq-details-card__meta">{{ exportLine || row.meta }}</span>
						</span>
						<svg
							class="pq-details-card__chevron"
							width="18"
							height="18"
							viewBox="0 0 24 24"
							aria-hidden="true">
							<path d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" />
						</svg>
					</button>
					<span v-else class="pq-details-card__row">
						<span class="pq-details-card__text">
							<strong>{{ row.title }}</strong>
							<span v-if="row.meta" class="pq-details-card__meta">{{ row.meta }}</span>
						</span>
					</span>
				</li>
			</ul>
			<p
				v-if="card.before || card.link || card.after"
				class="utrecht-paragraph pq-details-card__meta"
				data-testid="details-card-text">
				{{ card.before }}<a
					v-if="card.link"
					class="utrecht-link"
					:href="hrefOf(card.link.route)"
					@click.prevent="navigate(card.link.route)">{{ card.link.label }}</a>{{ card.after }}
			</p>
		</section>
	</section>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import { tabStorage, takeDownloadToken } from '../../../shared/downloadLink.js'
import { offersNews } from '../../../shared/newsChoice.js'
import { routeForNav } from '../../../shared/portalNav.js'
import { portalTextIn } from '../../components/mijn/greeting.js'
import { detailsLeadsAndRest, detailsSectionsOf } from '../../components/mijn/home.js'
import { siteHref } from '../../components/mijn/rows.js'
import { createDetailsEdits, firstEdit } from './detailsEdits.js'
import { EXPORT_LINES, exportStateOf } from './detailsExport.js'
import { calendarDate, readerLocale } from './format.js'
import { noticeSentences } from './noticeSummary.js'
import { addressLines, detailsCardsIn, reasonText, showsUnavailable } from './registeredDetails.js'

/** Where the resident changes their notice choices. */
const INBOX_ROUTE = routeForNav({ special: 'inbox' })

export default {
	name: 'RegisteredDetailsPage',

	components: {
		// On demand: only a page another app adds loads it.
		ContributionPage: defineAsyncComponent(() => import('../collections/ContributionPage.vue')),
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
			return detailsCardsIn(this.portal?.detailsCards, readerLocale(this.locale))
		},

		/**
		 * The kinds the portal sums up on this page.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
		 */
		noticeKinds() {
			return Array.isArray(this.portal?.detailsNotices) ? this.portal.detailsNotices : []
		},

		/**
		 * The resident's notice choices said in the page's language, closed by
		 * where they change them; empty shows no card.
		 *
		 * @return {Array<string>}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
		 */
		noticeLines() {
			const keys = noticeSentences(this.noticeKinds, this.notices, offersNews(this.contributions))
			return keys.length ? [...keys, 'You change this under Messages.'].map((key) => this.t(key)) : []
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
			const sections = this.detailsSections.lead.length + this.detailsSections.rest.length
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
			return Number.isInteger(count)
				? this.t('{count} people are registered at this address.', { count })
				: this.t('The number of residents at this address is not available.')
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
			return this.cards.some((card) => card.rows.some((row) => row.action === 'exportAll'))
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
			if (this.notices !== null || this.noticeKinds.length === 0 || !this.api.fetchNotificationPreferences) {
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
		 * @param {string} route An in-site route.
		 * @return {string} Its real address.
		 */
		hrefOf(route) {
			return siteHref(route)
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
	border-block-start: 1px solid var(--thematiq-website-border, var(--nldesign-color-border, #d8dbe0));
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
