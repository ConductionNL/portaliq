<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="pq-detail"
		:data-testid="
			part === 'details'
				? 'publication-all-details-block'
				: 'publication-detail'
		">
		<!-- A placement of the "All details" card only (`part: details`):
		     the card once the publication is read, nothing else. -->
		<template v-if="part === 'details'">
			<PublicationAllDetails
				v-if="publication && details.length > 0"
				:rows="details"
				:t="t" />
		</template>

		<p
			v-else-if="loading"
			class="utrecht-paragraph"
			role="status"
			data-testid="publication-detail-loading">
			{{ t('Loading…') }}
		</p>

		<!-- A withdrawn publication, on a portal that shows withheld notices
		     (publication-error-reports-and-withheld-notices REQ-PER-004): the
		     date, the public reason and the title only when the answer carries
		     one. Nothing else of the record. -->
		<div
			v-else-if="withdrawal"
			class="pq-detail__withdrawn"
			data-testid="publication-withdrawn">
			<h1 class="utrecht-heading-1">{{ withdrawn.heading }}</h1>
			<p
				class="utrecht-paragraph"
				data-testid="publication-withdrawn-sentence">
				{{ withdrawn.sentence }}
			</p>
			<dl class="pq-detail__fields">
				<div
					v-if="withdrawn.title"
					class="pq-detail__field"
					data-testid="publication-withdrawn-title">
					<dt class="pq-detail__label">
						<strong>{{ withdrawn.titleLabel }}:</strong>
					</dt>
					<dd class="pq-detail__value">{{ withdrawn.title }}</dd>
				</div>
				<div
					v-if="withdrawn.reason"
					class="pq-detail__field"
					data-testid="publication-withdrawn-reason">
					<dt class="pq-detail__label">
						<strong>{{ withdrawn.reasonLabel }}:</strong>
					</dt>
					<dd class="pq-detail__value">{{ withdrawn.reason }}</dd>
				</div>
			</dl>
		</div>

		<!-- A link the page marks as sign-in, opened without a session
		     (opencatalogi publications-for-signed-in-readers REQ-PSR-003):
		     ask the visitor to log in instead of saying it does not exist. -->
		<div
			v-else-if="signInNeeded"
			class="pq-detail__sign-in"
			data-testid="publication-sign-in">
			<h1 class="utrecht-heading-1">
				{{ t('Log in to read this publication') }}
			</h1>
			<p class="utrecht-paragraph">
				{{
					t(
						'This publication is for readers who log in with DigiD or eHerkenning.',
					)
				}}
			</p>
			<a
				class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
				:href="signInHref"
				data-testid="publication-sign-in-link">
				{{ t('Log in') }}
			</a>
		</div>

		<div v-else-if="error" role="alert" data-testid="publication-detail-error">
			<h1 class="utrecht-heading-1">{{ t('Publication not found') }}</h1>
			<p class="utrecht-paragraph">
				{{
					t(
						'This publication does not exist (any more), or is not public.',
					)
				}}
			</p>
		</div>

		<article
			v-else-if="publication"
			class="pq-detail__body"
			:class="{ 'pq-detail__body--cards': cards }">
			<!-- The cards variant (board Publicatie) names the category as a
			     pill above the title; the plain variant keeps it in the list. -->
			<span
				v-if="cards && categoryName"
				class="pq-detail__pill"
				data-testid="publication-detail-pill">
				{{ categoryName }}
			</span>
			<h1 class="utrecht-heading-1" data-testid="publication-detail-title">
				{{ title }}
			</h1>

			<!-- "Bewaar in mijn dossier" (woo-journey-entry-points, REQ-WJE-002). -->
			<SaveToDossier
				v-if="signedIn"
				:publication="subjectId"
				:subject="title" />

			<p
				v-if="summary"
				class="utrecht-paragraph pq-detail__summary"
				data-testid="publication-detail-summary">
				{{ summary }}
			</p>

			<!--
				WHAT A VISITOR NEEDS, IN WORDS (resident-sees-words-not-codes):
				the date, the information category by name and the themes by
				name. The archive's bookkeeping (Plooi, retention, the
				organisation id, the status) stays out of this worded part;
				it shows only in the "All details" table at the end.
			-->
			<dl
				v-if="fields.length > 0"
				class="pq-detail__fields"
				:class="{ 'pq-detail__fields--boxed': cards }"
				data-testid="publication-detail-fields">
				<div
					v-for="field in fields"
					:key="field.name"
					class="pq-detail__field">
					<!-- The cards variant sets the labels in a column of their
					     own, without the colon (board Publicatie). -->
					<dt class="pq-detail__label">
						<strong>{{
							cards ? field.label : `${field.label}:`
						}}</strong>
					</dt>
					<dd class="pq-detail__value">
						<ul v-if="field.kind === 'list'" class="pq-detail__list">
							<li v-for="(item, index) in field.value" :key="index">
								{{ item }}
							</li>
						</ul>
						<span v-else>{{ field.value }}</span>
					</dd>
				</div>
			</dl>

			<!--
				THE REACTION PERIOD (REQ-PDC-005): the state opencatalogi
				reports, never one computed here. The form only while open.
			-->
			<p
				v-if="period"
				class="utrecht-paragraph pq-detail__period"
				:data-state="period.state"
				data-testid="publication-comment-period">
				{{ period.text }}
				<a
					v-if="period.formUrl"
					class="utrecht-link pq-detail__period-form"
					:href="period.formUrl"
					data-testid="publication-comment-period-form">
					{{ t('Go to the reaction form') }}
				</a>
			</p>

			<!--
				THE DOCUMENTS (woo-search-and-detail, REQ-WSD-005). Rendered
				once the attachment call answered; a failed call leaves the
				section out rather than putting an error over a publication
				that loaded fine.
			-->
			<section
				v-if="documents !== null"
				class="pq-detail__documents"
				data-testid="publication-documents">
				<h2 class="utrecht-heading-2">{{ t('Documents') }}</h2>
				<!-- One archive of every document (REQ-PDC-003). -->
				<a
					v-if="downloadAll"
					class="utrecht-link pq-detail__download-all"
					:href="downloadAll.href"
					download
					data-testid="publication-download-all">
					{{
						downloadAll.count === 1
							? t('Download all (1 document)')
							: t('Download all ({count} documents)', {
									count: downloadAll.count,
								})
					}}
				</a>
				<p
					v-if="documents.length === 0"
					class="utrecht-paragraph"
					data-testid="publication-documents-empty">
					{{ t('This publication has no documents.') }}
				</p>
				<!-- The cards variant draws each document as a card: a file
				     mark, the name with its type and size under it, and a
				     "Download" button that names the file for assistive tech. -->
				<ul v-else-if="cards" class="pq-detail__document-cards">
					<li
						v-for="document in documents"
						:key="document.id || document.title"
						class="pq-detail__document-card"
						data-testid="publication-document">
						<span class="pq-detail__document-head">
							<svg
								class="pq-detail__document-mark"
								viewBox="0 0 24 24"
								aria-hidden="true"
								focusable="false">
								<path d="M6 3h9l4 4v14H6zM14 3v5h5" />
							</svg>
							<span class="pq-detail__document-words">
								<span class="pq-detail__document-name">{{
									document.title
								}}</span>
								<span
									v-if="document.type || document.size"
									class="pq-detail__document-meta">
									{{
										[document.type, document.size]
											.filter(Boolean)
											.join(', ')
									}}
								</span>
							</span>
						</span>
						<a
							v-if="document.href"
							class="utrecht-button utrecht-button--secondary-action pq-detail__download"
							:href="document.href"
							download
							rel="noopener noreferrer">
							<svg
								viewBox="0 0 24 24"
								aria-hidden="true"
								focusable="false">
								<path d="M12 4v11M7 10l5 5 5-5M5 20h14" />
							</svg>
							{{ t('Download')
							}}<span class="sr-only">{{ ` ${document.title}` }}</span>
						</a>
						<span
							v-if="
								documentPage(document)
								|| document.view
								|| document.metadataUrl
								|| document.diwooUrl
							"
							class="pq-detail__document-links">
							<!-- The document's own page (REQ-PDC-002). -->
							<a
								v-if="documentPage(document)"
								class="utrecht-link"
								:href="documentHref(document)"
								data-testid="publication-document-page"
								@click.prevent="
									$emit('navigate', documentPage(document))
								">
								{{ t('Details')
								}}<span class="sr-only">{{
									` ${document.title}`
								}}</span>
							</a>
							<!-- Opens in the browser's viewer (REQ-PDC-001). -->
							<a
								v-if="document.view"
								class="utrecht-link"
								:href="document.view"
								target="_blank"
								rel="noopener noreferrer"
								data-testid="publication-document-view">
								{{ t('View')
								}}<span class="sr-only">{{
									` ${document.title}, ${t('opens in a new tab')}`
								}}</span>
							</a>
							<!-- Only the metadata links the read carries (REQ-PDC-004). -->
							<a
								v-if="document.metadataUrl"
								class="utrecht-link"
								:href="document.metadataUrl"
								:aria-label="
									t('Metadata of {title} as JSON', {
										title: document.title,
									})
								"
								data-testid="publication-document-metadata">
								{{ t('Metadata (JSON)') }}
							</a>
							<a
								v-if="document.diwooUrl"
								class="utrecht-link"
								:href="document.diwooUrl"
								:aria-label="
									t('Metadata of {title} as DiWoo XML', {
										title: document.title,
									})
								"
								data-testid="publication-document-diwoo">
								{{ t('Metadata (DiWoo XML)') }}
							</a>
						</span>
						<SaveToDossier
							v-if="signedIn && document.id"
							:publication="subjectId"
							:attachment="document.id"
							:subject="document.title" />
					</li>
				</ul>
				<ul v-else class="pq-detail__document-list">
					<li
						v-for="document in documents"
						:key="document.id || document.title"
						data-testid="publication-document">
						<a
							v-if="document.href"
							class="utrecht-link"
							:href="document.href"
							download
							rel="noopener noreferrer">
							{{ document.title }}
						</a>
						<span v-else>{{ document.title }}</span>
						<span
							v-if="document.type || document.size"
							class="pq-detail__document-meta">
							({{
								[document.type, document.size]
									.filter(Boolean)
									.join(', ')
							}})
						</span>
						<span
							v-if="
								documentPage(document)
								|| document.view
								|| document.metadataUrl
								|| document.diwooUrl
							"
							class="pq-detail__document-links">
							<!-- The document's own page (REQ-PDC-002). -->
							<a
								v-if="documentPage(document)"
								class="utrecht-link"
								:href="documentHref(document)"
								data-testid="publication-document-page"
								@click.prevent="
									$emit('navigate', documentPage(document))
								">
								{{ t('Details')
								}}<span class="sr-only">{{
									` ${document.title}`
								}}</span>
							</a>
							<!-- Opens in the browser's viewer (REQ-PDC-001). -->
							<a
								v-if="document.view"
								class="utrecht-link"
								:href="document.view"
								target="_blank"
								rel="noopener noreferrer"
								data-testid="publication-document-view">
								{{ t('View')
								}}<span class="sr-only">{{
									` ${document.title}, ${t('opens in a new tab')}`
								}}</span>
							</a>
							<!-- Only the metadata links the read carries (REQ-PDC-004). -->
							<a
								v-if="document.metadataUrl"
								class="utrecht-link"
								:href="document.metadataUrl"
								:aria-label="
									t('Metadata of {title} as JSON', {
										title: document.title,
									})
								"
								data-testid="publication-document-metadata">
								{{ t('Metadata (JSON)') }}
							</a>
							<a
								v-if="document.diwooUrl"
								class="utrecht-link"
								:href="document.diwooUrl"
								:aria-label="
									t('Metadata of {title} as DiWoo XML', {
										title: document.title,
									})
								"
								data-testid="publication-document-diwoo">
								{{ t('Metadata (DiWoo XML)') }}
							</a>
						</span>
						<SaveToDossier
							v-if="signedIn && document.id"
							:publication="subjectId"
							:attachment="document.id"
							:subject="document.title" />
					</li>
				</ul>
			</section>

			<!--
				DATASET VIEWS (dataset-views-on-the-public-page, REQ-DSV-003):
				each published table's views under its title. A chart or map
				always offers the same data as a table.
			-->
			<PublicationDatasetViews
				v-if="hasDatasetViews"
				:publication="publication"
				:t="t"
				:locale="locale" />

			<!-- ALL DETAILS (publication-page-all-details): here unless the page
			     places them as their own block across the grid (`part`). -->
			<PublicationAllDetails
				v-if="part === '' && details.length > 0"
				:rows="details"
				:t="t" />
			<!-- WHAT WAS HELD BACK (publication-error-reports-and-withheld-notices
			     REQ-PER-005): only while the portal shows withheld notices, and
			     only what the public read carries. -->
			<section
				v-if="withheld.length > 0"
				class="pq-detail__withheld"
				data-testid="publication-withheld">
				<h2 class="utrecht-heading-2">
					{{ withdrawnWords.withheldHeading }}
				</h2>
				<ul class="pq-detail__list">
					<li
						v-for="document in withheld"
						:key="document.reference"
						data-testid="publication-withheld-document">
						<strong>{{ document.reference }}</strong>
						<ul
							v-if="document.grounds.length > 0"
							class="pq-detail__list">
							<li
								v-for="ground in document.grounds"
								:key="ground.code">
								{{
									ground.label
										? `${ground.code}: ${ground.label}`
										: ground.code
								}}
							</li>
						</ul>
					</li>
				</ul>
			</section>

			<!-- "Fout melden", only while the portal has error reports on
			     (publication-error-reports-and-withheld-notices REQ-PER-002). -->
			<PublicationReport
				v-if="publications && publications.errorReports === true"
				:publications="publications"
				:portal="portal"
				:publication="subjectId"
				:documents="documentNames" />
		</article>
	</section>
</template>

<script>
import { defineAsyncComponent } from 'vue'
import PublicationAllDetails from './PublicationAllDetails.vue'
import { createTranslator } from '../../shared/i18n/index.js'
import { readsEnglish } from '../../shared/readingLanguage.js'
import { adoptSessionToken } from '../lib/authApi.js'
import { resolveApiBase, runtimeConfig } from '../lib/contentApi.js'
import { documentPageRoute } from '../lib/documentRoute.js'
import { pageLocale } from '../lib/facetLabels.js'
import {
	allDetailRows,
	commentPeriodLine,
	downloadAllLink,
	publicationSummary,
	themeIdsOf,
	toDocuments,
	visitorRows,
	withdrawalFrom,
	withdrawalLines,
	withheldDocumentsOf,
} from '../lib/publicationDetail.js'
import { asksToSignIn, readForSignedInReader } from '../lib/signedInPublication.js'
import { addressOfRoute } from '../lib/siteAddress.js'

import '@utrecht/button-link-css/dist/index.css'

/**
 * Whether the pinned `@conduction/nextcloud-vue` offers a public file preview
 * for data files (its `files-preview-in-place` change). 2.180.0 does not: its
 * `CnFilePreview` is an admin dialog outside the `./public` entry. Until it
 * does, CSV, TSV, JSON and XML stay downloads (REQ-PDC-001).
 */
const PUBLIC_PREVIEW = false

/**
 * One publication, as a visitor reads it: title, summary, date, category and
 * theme names, documents.
 *
 * WHAT IT READS
 * -------------
 * The same `@PublicPage` OpenCatalogi endpoint the search block uses, filtered
 * to one id. Portaliq holds no visibility logic here either: if OpenRegister's
 * RBAC does not return the row to an anonymous caller, this page says "not
 * found", which is the same answer an unpublished publication gets. Those two
 * are deliberately indistinguishable — telling a visitor that a publication
 * exists but is hidden from them is itself a disclosure.
 *
 * WHY THE ID COMES FROM A PROP
 * ----------------------------
 * `/publicatie/<id>` is one page and thousands of subjects. The host renderer
 * resolves the route to the `/publicatie` page and hands the trailing segment
 * down as `subjectId`, so this block never parses the URL itself — a block
 * that read `window.location` would work only at the one route an author
 * happened to place it on.
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
 */
export default {
	name: 'PublicationDetailBlock',

	components: {
		PublicationAllDetails,
		SaveToDossier: defineAsyncComponent(() => import('./SaveToDossier.vue')),
		PublicationReport: defineAsyncComponent(
			() => import('./PublicationReport.vue'),
		),

		PublicationDatasetViews: defineAsyncComponent(
			() => import('./PublicationDatasetViews.vue'),
		),
	},

	props: {
		/**
		 * The publication id, taken from the route by the host renderer.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		subjectId: {
			type: String,
			default: '',
		},

		/**
		 * Whether the page shell holds a portal session. Set by the host
		 * after the authored props, never by page configuration.
		 */
		/**
		 * `plain` (title, rows, a list of documents) or `cards`: the category
		 * as a pill above the title, the rows in a tinted box, each document
		 * as a card with a download button (site-matches-the-zuiddrecht-boards,
		 * board Publicatie).
		 */
		variant: {
			type: String,
			default: 'plain',
		},

		signedIn: {
			type: Boolean,
			default: false,
		},

		/**
		 * The site record's `publications`, `{errorReports, withheldNotices}`.
		 * Set by the host after the authored props, never by page
		 * configuration (publication-error-reports-and-withheld-notices).
		 */
		publications: {
			type: Object,
			default: null,
		},

		/** The serving portal's slug, set by the host. */
		portal: {
			type: String,
			default: '',
		},

		/**
		 * The endpoint to read. Relative by default, so a portal served from
		 * the same Nextcloud finds OpenCatalogi without configuration.
		 */
		endpoint: {
			type: String,
			default: '/index.php/apps/opencatalogi/api/federation/publications',
		},

		/**
		 * Where a theme's name is read, by id. Public on opencatalogi.
		 */
		themesEndpoint: {
			type: String,
			default: '/index.php/apps/opencatalogi/api/themes',
		},

		/**
		 * The catalogue's slug, for opencatalogi's catalogue ZIP route. Empty
		 * links the ZIP route beside the publication read instead.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-downloads-as-one-archive-req-pdc-003
		 */
		catalogSlug: {
			type: String,
			default: '',
		},

		/**
		 * Which part of the page this placement draws: '' the whole
		 * publication, `article` all but the "All details" card, `details`
		 * that card alone, so a page can place it across the full grid below
		 * the article and its aside (board Publication).
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-end-with-an-all-details-table-of-every-stored-property
		 */
		part: {
			type: String,
			default: '',
			validator: (value) => ['', 'article', 'details'].includes(value),
		},

		/**
		 * Organisation id to name, for the organisation's row of "All
		 * details". Set by the host from the site's own organisation.
		 */
		organisationNames: {
			type: Object,
			default: () => ({}),
		},

		/**
		 * The page marks this link as one for signed-in readers: a visitor
		 * without a session who gets "not found" is asked to log in instead.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-signed-in-reader-opens-a-publication-for-signed-in-readers-req-psr-003
		 */
		signIn: {
			type: Boolean,
			default: false,
		},

		/** Where the login prompt sends the visitor. */
		signInHref: {
			type: String,
			default: '/mijn',
		},

		/**
		 * A publication to draw in place of reading one. A gallery miniature
		 * hands one in: nothing is read and no subject is told to the page.
		 */
		samplePublication: {
			type: Object,
			default: null,
		},
	},

	emits: ['navigate', 'subject'],

	data() {
		return {
			publication: null,
			themeNames: {},
			documents: null,
			loading: true,
			error: false,
			withdrawal: null,
			signInNeeded: false,
		}
	},

	computed: {
		/**
		 * @return {string} The page's language.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-show-what-a-visitor-needs-in-words
		 */
		locale() {
			return pageLocale()
		},

		/**
		 * @return {(key: string) => string} The translator for the page's language.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-show-what-a-visitor-needs-in-words
		 */
		t() {
			return createTranslator(this.locale)
		},

		/**
		 * @return {string} The summary under the title, or ''.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-show-what-a-visitor-needs-in-words
		 */
		summary() {
			return publicationSummary(this.publication)
		},

		/**
		 * @return {string} The publication's title.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		title() {
			const row = this.publication || {}
			const self = row['@self'] || {}

			return row.title || row.name || self.name || this.t('Untitled')
		},

		/**
		 * @return {Array<object>} The rendered field rows.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-show-what-a-visitor-needs-in-words
		 */
		/**
		 * @return {boolean} Whether the cards variant is drawn.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-publication-page-may-draw-the-boards-cards
		 */
		cards() {
			return this.variant === 'cards'
		},

		/**
		 * @return {string} The information category's name, for the pill.
		 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-publication-page-may-draw-the-boards-cards
		 */
		categoryName() {
			const row = this.fields.find((field) => field.name === 'wooCategory')
			return row ? String(row.value) : ''
		},

		/**
		 * @return {{href: string, count: number}|null} The "download all" link.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-downloads-as-one-archive-req-pdc-003
		 */
		downloadAll() {
			return downloadAllLink({
				id: this.subjectId,
				count: Array.isArray(this.documents) ? this.documents.length : 0,
				catalogSlug: this.catalogSlug,
				endpoint: this.endpoint,
			})
		},

		/**
		 * @return {{state: string, text: string, formUrl: string}|null} The reaction period line.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-page-states-the-reaction-period-req-pdc-005
		 */
		period() {
			return commentPeriodLine(this.publication, this.t)
		},

		/**
		 * @return {Array<object>} The rows of the "All details" table, labelled in the reader's language, the organisation and themes by name.
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-end-with-an-all-details-table-of-every-stored-property
		 */
		details() {
			return allDetailRows(this.publication, {
				t: this.t,
				names: {
					organization: this.organisationNames,
					themes: this.themeNames,
				},
			})
		},

		/**
		 * @return {object} The words of the withdrawal page.
		 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/specs/portal-federated-search/spec.md#requirement-a-withdrawn-link-says-it-was-withdrawn-and-why-req-per-004
		 */
		withdrawn() {
			return withdrawalLines(this.withdrawal, this.locale)
		},

		/**
		 * @return {Array<object>} The documents held back, with their grounds.
		 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/specs/portal-federated-search/spec.md#requirement-a-publication-lists-what-was-held-back-with-the-ground-req-per-005
		 */
		withheld() {
			return withheldDocumentsOf(
				this.publication,
				this.publications,
				this.locale,
			)
		},

		/**
		 * @return {{withheldHeading: string}} The words of the withheld list.
		 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/specs/portal-federated-search/spec.md#requirement-a-publication-lists-what-was-held-back-with-the-ground-req-per-005
		 */
		withdrawnWords() {
			return {
				withheldHeading: readsEnglish(this.locale)
					? 'Not made public'
					: 'Niet openbaar gemaakt',
			}
		},

		/**
		 * @return {Array<string>} The documents' names, to say which one a report is about.
		 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/specs/portal-federated-search/spec.md#requirement-a-report-reaches-the-named-owner-req-per-002
		 */
		documentNames() {
			return (this.documents || [])
				.map((document) => String(document?.title || ''))
				.filter((name) => name !== '')
		},

		/**
		 * Whether a published table carries a view. The views and their
		 * drawing load on demand, only then (REQ-DSV-003 of the
		 * dataset-views-on-the-public-page change, which lives outside this repo).
		 *
		 * @return {boolean} Whether the data section is drawn.
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-show-what-a-visitor-needs-in-words
		 */
		hasDatasetViews() {
			const tables = this.publication?.tables
			return (
				Array.isArray(tables)
				&& tables.some(
					(table) => Array.isArray(table?.views) && table.views.length > 0,
				)
			)
		},

		fields() {
			return visitorRows(this.publication, {
				t: this.t,
				locale: this.locale,
				themeNames: this.themeNames,
			})
		},
	},

	watch: {
		/**
		 * Reload when the route moves to another publication.
		 *
		 * A visitor moving from one publication to another does not remount
		 * this component — the route changes and the prop with it. Without
		 * this the second publication would show the first one's fields.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-federated-publications
		 */
		subjectId() {
			this.load()
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Fetch the publication behind `subjectId`.
		 *
		 * @return {Promise<void>} Resolves once state is updated.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-malformed-federated-row-must-not-blank-the-list
		 */
		async load() {
			if (this.samplePublication) {
				this.publication = this.samplePublication
				this.loading = false
				this.error = false
				return
			}
			if (!this.subjectId) {
				this.loading = false
				this.error = true
				return
			}

			this.loading = true
			this.error = false
			this.withdrawal = null
			this.signInNeeded = false

			try {
				// THE BY-ID ROUTE, not `?_id=`.
				//
				// `/api/federation/publications?_id=<uuid>` is accepted and
				// IGNORED: measured 2026-08-20, it answered `total: 11` and
				// returned a different publication first. With `_limit=1` that
				// is one wrong row — the same shape as the directory filter on
				// this API, which also accepts its parameter and filters
				// nothing.
				//
				// `/api/federation/publications/<uuid>` returns the single
				// object, and still through the AGGREGATED endpoint, so a
				// publication that lives on a federated peer opens from its
				// search result.
				const base = this.endpoint.replace(/\/+$/, '')
				const url = new URL(
					`${base}/${encodeURIComponent(this.subjectId)}`,
					window.location.origin,
				)

				const response = await fetch(url.toString(), {
					headers: { Accept: 'application/json' },
				})

				if (response.status === 410) {
					// Withdrawn: shown only while the portal shows withheld
					// notices; otherwise the same not found as any other miss.
					const answer = await response.json().catch(() => null)
					const withdrawal = withdrawalFrom(410, answer, this.publications)
					if (withdrawal !== null) {
						this.withdrawal = withdrawal
						this.publication = null
						return
					}
				}

				let body
				if (response.ok === false) {
					// A sign-in publication answers 404 anonymously; a resident
					// with a session is read for through portaliq's own route.
					const token = adoptSessionToken()
					const trusted =
						response.status === 404
							? await readForSignedInReader(this.subjectId, {
									apiBase: resolveApiBase(),
									token,
								})
							: null
					if (trusted === null) {
						this.signInNeeded = asksToSignIn(response.status, {
							signIn: this.signIn,
							hasSession: token !== '',
						})
						throw new Error(`HTTP ${response.status}`)
					}
					body = trusted
				} else {
					body = await response.json()
				}
				// The by-id route answers with the object itself; a list shape
				// would mean the route fell through to the collection, which is
				// exactly the confusion `matchesId` exists to refuse.
				const candidate = Array.isArray(body.results)
					? (body.results[0] ?? null)
					: body

				if (candidate === null || this.matchesId(candidate) === false) {
					this.error = true
					this.publication = null
				} else {
					this.publication = candidate
					if (this.part !== 'details') {
						this.loadDocuments(url.toString())
					}
					this.loadThemeNames()
				}
			} catch {
				// The reason is not surfaced: this runs at a public origin and
				// a raw fetch message would leak the backend's shape.
				this.error = true
				this.publication = null
			} finally {
				this.loading = false
			}
			if (this.part !== 'details') {
				this.tellSubject()
			}
		},

		/**
		 * Tell the page what it shows: the publication's title ends the
		 * breadcrumb instead of the page's own title, which read
		 * "Publicatie › Publicatie" (live round 3, 14 Oct). Nothing found
		 * tells nothing, so the trail keeps the page's words.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-29-resident-pages-live-round-3/specs/site-navigation/spec.md#requirement-a-publication-ends-the-breadcrumb-with-its-own-title-req-rr3-004
		 */
		tellSubject() {
			this.$emit(
				'subject',
				this.error === false && this.publication
					? { title: String(this.title) }
					: null,
			)
		},

		/**
		 * Read the publication's documents (woo-search-and-detail D4).
		 *
		 * Separate from the publication on purpose: the documents are a list
		 * of their own on opencatalogi's side, and a failure here must not
		 * take the publication down with it. `null` keeps the section out.
		 *
		 * @param {string} publicationUrl The publication's own URL.
		 * @return {Promise<void>} Resolves once `documents` is set.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-list-and-offer-every-document-for-download-req-wsd-005
		 */
		async loadDocuments(publicationUrl) {
			const asked = this.subjectId
			this.documents = null

			try {
				const response = await fetch(`${publicationUrl}/attachments`, {
					headers: { Accept: 'application/json' },
				})
				if (response.ok === false) {
					return
				}

				const body = await response.json()
				if (asked === this.subjectId) {
					this.documents = toDocuments(body, { preview: PUBLIC_PREVIEW })
				}
			} catch {
				// Left out: see above.
			}
		},

		/**
		 * The in-site route of a document's own page, or '' without an id.
		 *
		 * @param {object} document One row of `documents`.
		 * @return {string} The route.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		documentPage(document) {
			return documentPageRoute(this.subjectId, (document || {}).id)
		},

		/**
		 * The href of a document's own page, in the addressing of this host.
		 *
		 * @param {object} document One row of `documents`.
		 * @return {string} The href.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-every-public-document-has-a-page-of-its-own-req-pdc-002
		 */
		documentHref(document) {
			const route = this.documentPage(document)
			if (typeof window === 'undefined') {
				return route
			}

			return addressOfRoute(
				route,
				window.location.href,
				runtimeConfig(),
			).toString()
		},

		/**
		 * Whether a returned row is the one that was asked for.
		 *
		 * CHECKED RATHER THAN ASSUMED. `_id` is not a filter every backend
		 * honours — the sibling directory filter on this same API accepts its
		 * parameter and returns everything — and a page that renders row one of
		 * whatever came back would show a DIFFERENT publication than the URL
		 * names, confidently and with no error anywhere.
		 *
		 * @param {object} row One API result.
		 * @return {boolean} True when the row's id matches the route.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-malformed-federated-row-must-not-blank-the-list
		 */
		matchesId(row) {
			const self = (row || {})['@self'] || {}

			return self.id === this.subjectId || (row || {}).id === this.subjectId
		},

		/**
		 * Read the name of every theme the publication carries. A theme whose
		 * name cannot be read is left off the page rather than shown as its
		 * id; a failure never takes the publication down.
		 *
		 * @return {Promise<void>} Resolves once `themeNames` is set.
		 *
		 * @spec openspec/specs/portal-federated-search/spec.md#requirement-the-publication-page-must-show-what-a-visitor-needs-in-words
		 */
		async loadThemeNames() {
			const asked = this.subjectId
			this.themeNames = {}
			const base = this.themesEndpoint.replace(/\/+$/, '')
			const names = {}
			await Promise.all(
				themeIdsOf(this.publication).map(async (id) => {
					try {
						const response = await fetch(
							new URL(
								`${base}/${encodeURIComponent(id)}`,
								window.location.origin,
							).toString(),
							{ headers: { Accept: 'application/json' } },
						)
						if (response.ok === false) {
							return
						}
						const theme = await response.json()
						const name = theme?.title || theme?.name
						if (typeof name === 'string' && name.trim() !== '') {
							names[id] = name.trim()
						}
					} catch {
						// Left off: see above.
					}
				}),
			)
			if (asked === this.subjectId) {
				this.themeNames = names
			}
		},
	},
}
</script>

<style scoped>
.pq-detail__summary {
	margin-block-end: 16px;
}

.pq-detail__fields {
	margin: 0;
}

.pq-detail__field {
	margin-block-end: 8px;
}

.pq-detail__label {
	display: inline;
}

.pq-detail__value {
	display: inline;
	margin-inline-start: 4px;
}

.pq-detail__list {
	display: inline-block;
	margin: 0;
	padding-inline-start: 20px;
	vertical-align: top;
}

.pq-detail__documents {
	margin-block-start: 24px;
}

.pq-detail__period {
	margin-block-start: 16px;
}

.pq-detail__period-form {
	margin-inline-start: 4px;
}

.pq-detail__download-all {
	display: inline-block;
	margin-block-end: 8px;
}

.pq-detail__document-links {
	display: inline-flex;
	flex-wrap: wrap;
	gap: 0.25rem 0.75rem;
	margin-inline-start: 8px;
}

.pq-detail__document-list {
	margin: 0;
	padding-inline-start: 20px;
}

.pq-detail__document-meta {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, #65757b)
	);
	margin-inline-start: 4px;
}

/* The cards variant (board Publicatie). Tokens only. */
.pq-detail__body--cards {
	display: flex;
	flex-direction: column;
	gap: 1.75rem;
}

.pq-detail__body--cards h1 {
	margin: 0;
}

/* The pill sits 12px over the title, the summary 20px under it. */
.pq-detail__body--cards .pq-detail__pill + h1 {
	margin-block-start: -1rem;
}

.pq-detail__body--cards h1 + .pq-detail__summary {
	margin-block-start: -0.5rem;
}

.pq-detail__pill {
	align-self: flex-start;
	padding: 0.25rem 0.75rem;
	border-radius: 0.875rem;
	background: var(--nldesign-color-primary-light, transparent);
	color: var(--nldesign-color-primary-hover, currentcolor);
	font-size: 0.9375rem;
	font-weight: 600;
}

.pq-detail__body--cards .pq-detail__summary {
	margin: 0;
	font-size: 1.25rem;
	line-height: 1.5;
}

.pq-detail__fields--boxed {
	display: grid;
	grid-template-columns: max-content 1fr;
	gap: 0.625rem 1.5rem;
	padding: 1.25rem 1.5rem;
	border-radius: var(--nldesign-website-border-radius-large, 0);
	background: var(
		--nldesign-color-surface,
		var(--nldesign-component-content-surface-background-color, transparent)
	);
}

.pq-detail__fields--boxed .pq-detail__field {
	display: contents;
}

.pq-detail__fields--boxed .pq-detail__label,
.pq-detail__fields--boxed .pq-detail__value {
	display: block;
	margin: 0;
}

.pq-detail__body--cards .pq-detail__documents {
	display: flex;
	flex-direction: column;
	gap: 0.875rem;
	margin: 0;
}

.pq-detail__body--cards .pq-detail__documents h2 {
	margin: 0;
	font-size: 1.75rem;
	line-height: 1.2;
}

.pq-detail__document-cards {
	display: flex;
	flex-direction: column;
	gap: 0.625rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-detail__document-card {
	display: flex;
	flex-wrap: wrap;
	gap: 0.75rem 1.25rem;
	align-items: center;
	justify-content: space-between;
	padding: 1rem 1.25rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border-dark, currentcolor)
		);
	border-radius: var(--nldesign-website-border-radius-large, 0);
}

.pq-detail__document-head {
	display: flex;
	gap: 0.875rem;
	align-items: center;
}

.pq-detail__document-mark {
	flex: none;
	inline-size: 1.75rem;
	block-size: 1.75rem;
	fill: none;
	stroke: var(--nldesign-color-accent, currentcolor);
	stroke-width: 1.8;
	stroke-linecap: round;
	stroke-linejoin: round;
}

.pq-detail__document-words {
	display: flex;
	flex-direction: column;
	gap: 0.125rem;
}

.pq-detail__document-name {
	font-size: 1.125rem;
	font-weight: 600;
}

.pq-detail__document-card .pq-detail__document-meta {
	margin: 0;
	font-size: 0.9375rem;
}

.pq-detail__document-card .utrecht-button.pq-detail__download {
	display: inline-flex;
	align-items: center;
	gap: 0.5rem;
	min-block-size: 2.75rem;
	padding-inline: 1rem;
	border: 2px solid var(--nldesign-color-primary, currentcolor);
	border-radius: var(--nldesign-website-border-radius, 0);
	color: var(--nldesign-color-primary, currentcolor);
	font-weight: 600;
	text-decoration: none;
}

.pq-detail__download svg {
	inline-size: 1.125rem;
	block-size: 1.125rem;
	fill: none;
	stroke: currentcolor;
	stroke-width: 2.2;
	stroke-linecap: round;
}
</style>
