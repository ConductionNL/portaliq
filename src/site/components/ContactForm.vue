<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A resident asks a question that is not about a case (contact-page-question-
	form-and-not-found REQ-SCN-001). The block is bound to a contribution
	create action and writes through the contribution create path, so the
	resident's identity and the action's whitelist apply. The Onderwerp choice
	comes from the action's own enum field.

	Signed out, the block posts nothing: it says to sign in and offers the
	portal's sign-in routes.
-->
<template>
	<div class="pq-contact-form" data-testid="contact-form">
		<p v-if="intro" class="utrecht-paragraph">
			{{ intro }}
		</p>

		<div v-if="!signedIn && !sampleAction" data-testid="contact-form-signed-out">
			<p class="utrecht-paragraph">
				{{ words.signIn }}
			</p>
			<ul v-if="ways.length > 0">
				<li v-for="way in ways" :key="way.id">
					<a
						class="utrecht-link pq-contact-form__sign-in"
						:href="way.href"
						>{{ way.label }}</a
					>
				</li>
			</ul>
		</div>

		<p
			v-else-if="state === 'loading'"
			class="utrecht-paragraph"
			role="status"
			data-testid="contact-form-loading">
			{{ words.loading }}
		</p>

		<p
			v-else-if="state === 'missing'"
			class="utrecht-paragraph"
			role="alert"
			data-testid="contact-form-missing">
			{{ words.missing }}
		</p>

		<div
			v-else-if="state === 'sent'"
			role="status"
			data-testid="contact-form-sent">
			<p class="utrecht-paragraph">
				{{ words.sent }}
			</p>
			<a :href="questionsHref" data-testid="contact-form-questions">{{
				words.questions
			}}</a>
		</div>

		<SchemaForm
			v-else-if="state === 'ready'"
			:action="resolved"
			:api="api"
			:t="translate"
			:preset="preset"
			:initial="startFrom"
			:cancellable="cancelRoute !== ''"
			:stepper="progress === 'stepper'"
			@cancel="leave"
			@submitted="state = 'sent'" />
	</div>
</template>

<script>
import SchemaForm from './c/SchemaForm.vue'
import { createPortalApi } from '../../shared/portalApi.js'
import {
	adoptSessionToken,
	authBaseFrom,
	storeSessionToken,
} from '../lib/authApi.js'
import { resolveApiBase, runtimeConfig } from '../lib/contentApi.js'
import { prefillText } from '../lib/rowPrefill.js'
import { blockLinkAddress } from '../lib/siteLink.js'
import formStrings from '../pages/c/strings.js'
import { pageLocale, withBundles } from '../pages/inbox/translate.js'
import { ownCollection, ownRows } from '../widgets/ownData.js'

import '@utrecht/paragraph-css/dist/index.css'

/**
 * Whether a `prefill` wish names the field it writes.
 *
 * @param {object|null|undefined} wish The `prefill` prop.
 * @return {boolean} True when it has a field name.
 */
function namesField(wish) {
	return typeof wish?.field === 'string' && wish.field !== ''
}

const STRINGS = {
	nl: {
		signIn: 'Log in om een vraag te stellen.',
		loading: 'Laden…',
		missing: 'U kunt nu geen vraag stellen. Probeer het later opnieuw.',
		sent: 'Wij hebben uw vraag ontvangen. U vindt hem terug bij Mijn vragen.',
		questions: 'Naar Mijn vragen',
	},
	en: {
		signIn: 'Log in to ask a question.',
		loading: 'Loading…',
		missing: 'You cannot ask a question right now. Try again later.',
		sent: 'We have received your question. You find it back under My questions.',
		questions: 'Go to My questions',
	},
}

/**
 * The portal api a sample form runs on: it reads no options and writes nothing.
 */
const SAMPLE_API = Object.freeze({
	fetchOptions: async () => [],
	createObject: async () => ({ ok: false }),
})

/**
 * @spec openspec/changes/archive/2026-11-25-contact-page-question-form-and-not-found/tasks.md#t01
 */
export default {
	name: 'ContactForm',

	components: { SchemaForm },

	props: {
		/** The contributing app whose create action takes the question. */
		app: { type: String, default: '' },
		/** The id of the contribution's create action for questions. */
		action: { type: String, default: '' },
		/** The action's enum field shown as Onderwerp. */
		topicField: { type: String, default: '' },
		/** A line above the form. */
		intro: { type: String, default: '' },
		/** The route of the page that lists the resident's questions. */
		questionsRoute: { type: String, default: '/mijn' },
		/** The serving portal's slug, supplied by the host. */
		portal: { type: String, default: '' },
		/** Whether the visitor holds a portal session, supplied by the host. */
		signedIn: { type: Boolean, default: false },
		/** The portal's sign-in routes, supplied by the host. */
		ways: { type: Array, default: () => [] },
		/**
		 * The block's own lines in place of the question wording, by key
		 * (signIn, loading, missing, sent, questions): an order page that
		 * writes a ticket says so in its own words (client-plan-order).
		 * A key that is no text keeps the default line.
		 */
		wording: { type: Object, default: () => ({}) },
		/**
		 * Values the form sends and does not ask, by field: an order page
		 * files its ticket under one category. The action's whitelist on the
		 * server still decides what is kept.
		 */
		preset: { type: Object, default: () => ({}) },
		/**
		 * Where Annuleer leads, and where the form goes after "save for
		 * later": a page route. Empty, the form offers no Annuleer.
		 */
		cancelRoute: { type: String, default: '' },
		/**
		 * How a form in steps shows its progress: `stepper` draws the steps
		 * alone, without the "Stap 1 van 3" line; empty keeps the progress list.
		 */
		progress: { type: String, default: '' },
		/** Values the form starts from and the reader may change, by field. */
		initial: { type: Object, default: () => ({}) },
		/**
		 * Writes one field from the visitor's own row of a collection:
		 * `{app, collection, field, text, texts}`, `text` (or `texts.<lang>`)
		 * holding one line per `\n` with `{field}` places. A line whose field
		 * the row lacks is left out; the reader may change what is written.
		 */
		prefill: { type: Object, default: null },
		/** The shell's signed-in data, handed down by the grid when `prefill` is set. */
		mijn: { type: Object, default: null },
		/** The reader's locale; the page language when empty. */
		locale: { type: String, default: '' },
		/** The portal api (test seam); built from the page's session otherwise. */
		apiOverride: { type: Object, default: null },
		/**
		 * A question action to draw in place of finding one, shaped as a
		 * contribution's create action. A gallery miniature hands one in:
		 * nothing is read or sent.
		 */
		sampleAction: { type: Object, default: null },
	},

	data() {
		return {
			state: this.sampleAction ? 'ready' : 'idle',
			resolved: this.sampleAction || null,
			written: {},
		}
	},

	computed: {
		/**
		 * @spec openspec/changes/archive/2026-11-25-contact-page-question-form-and-not-found/tasks.md#t01
		 */
		words() {
			const base = STRINGS[pageLocale(this.locale)] || STRINGS.en
			const own =
				this.wording && typeof this.wording === 'object' ? this.wording : {}
			const words = { ...base }
			for (const key of Object.keys(base)) {
				if (typeof own[key] === 'string' && own[key].trim() !== '') {
					words[key] = own[key]
				}
			}
			return words
		},

		/**
		 * The form's translator: the schema form's own words in the page's
		 * language, as the account pages hand it.
		 *
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-forms/spec.md#requirement-the-contact-question-form-reads-in-the-pages-language
		 */
		translate() {
			return withBundles(formStrings, null, this.locale)
		},

		/**
		 * @spec openspec/changes/archive/2026-11-25-contact-page-question-form-and-not-found/tasks.md#t01
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
		 */
		api() {
			if (this.sampleAction) {
				return SAMPLE_API
			}
			if (this.apiOverride) {
				return this.apiOverride
			}
			return createPortalApi(
				{
					apiBase: authBaseFrom(resolveApiBase()),
					organisationSlug: this.portal,
					audience: runtimeConfig().signin?.audience || '',
					language: pageLocale(this.locale),
				},
				{
					getToken: () => adoptSessionToken() || null,
					setToken: storeSessionToken,
				},
			)
		},

		/**
		 * The values the form starts from: `initial`, with the field `prefill`
		 * names written from the visitor's own row once it is read.
		 *
		 * @return {object} The values by field.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		startFrom() {
			return { ...this.initial, ...this.written }
		},

		/**
		 * The "Naar Mijn vragen" link in the site's own addressing: under the
		 * app path a bare `/mijn` leaves the site, so an in-site route gets the
		 * portal and route the site is served with. Another link stays as it is.
		 *
		 * @return {string} The href.
		 *
		 * @spec openspec/specs/site-contact/spec.md#requirement-the-example-contact-page-follows-the-contact-board-req-scn-003
		 */
		questionsHref() {
			return blockLinkAddress(this.questionsRoute)
		},
	},

	watch: {
		/**
		 * The shell answers the contributions after the session: a form that
		 * opened before they came writes its prefill once they are there.
		 *
		 * @return {void}
		 */
		'mijn.contributions': function () {
			if (this.state === 'ready' && !this.sampleAction) {
				this.writePrefill()
			}
		},
	},

	/**
	 * @spec openspec/changes/archive/2026-11-25-contact-page-question-form-and-not-found/tasks.md#t01
	 */
	mounted() {
		if (this.signedIn && !this.sampleAction) {
			this.load()
		}
	},

	methods: {
		/**
		 * Leave the form for the cancel route: on Annuleer, and once a draft
		 * is saved for later.
		 *
		 * @spec openspec/changes/ticket-new-board/specs/site-forms/spec.md#requirement-a-ticket-form-may-be-left-with-annuleer
		 */
		leave() {
			if (this.cancelRoute === '' || typeof window === 'undefined') {
				return
			}
			window.location.assign(blockLinkAddress(this.cancelRoute))
		},

		/**
		 * Find the question action among the resident's contributions. The
		 * block never posts to an action it could not find there, so the
		 * action's whitelist and audience are the server's.
		 *
		 * @return {Promise<void>} Resolves when found or missing.
		 * @spec openspec/changes/archive/2026-11-25-contact-page-question-form-and-not-found/tasks.md#t01
		 */
		async load() {
			this.state = 'loading'
			this.resolved = await this.findAction()
			if (this.resolved && this.prefill) {
				await this.writePrefill()
			}
			this.state = this.resolved ? 'ready' : 'missing'
		},

		/**
		 * The create action this form posts to among the contributions, or
		 * null when it is not there or the contributions cannot be read.
		 *
		 * @return {Promise<object|null>} The action.
		 * @spec openspec/changes/archive/2026-11-25-contact-page-question-form-and-not-found/tasks.md#t01
		 */
		async findAction() {
			try {
				const answer = await this.api.getContributions()
				const contribution = (answer?.contributions || []).find(
					(entry) => !this.app || entry?.app === this.app,
				)
				const found = (contribution?.actions || []).find(
					(entry) => entry?.id === this.action && entry?.type === 'create',
				)
				return found || null
			} catch {
				return null
			}
		},

		/**
		 * Write the prefill field from the visitor's own row. A row that
		 * cannot be read leaves the field as `initial` has it: the form still
		 * opens.
		 *
		 * @return {Promise<void>} Resolves when written or skipped.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		async writePrefill() {
			const wish = this.prefill
			if (!namesField(wish)) {
				return
			}
			const rows = await this.prefillRows(wish)
			const text = prefillText(this.prefillTemplate(wish), rows[0] || null)
			if (text !== '') {
				this.written = { [wish.field]: text }
			}
		},

		/**
		 * The prefill template in the page language, else its default text.
		 *
		 * @param {object} wish The `prefill` prop.
		 * @return {string} The template.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		prefillTemplate(wish) {
			const text = wish.texts?.[pageLocale(this.locale)]
			return typeof text === 'string' ? text : wish.text
		},

		/**
		 * The visitor's own rows of the collection the prefill names, none when
		 * they cannot be read.
		 *
		 * @param {object} wish The `prefill` prop.
		 * @return {Promise<Array<object>>} The rows.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		async prefillRows(wish) {
			const collection = ownCollection(this.mijn, wish.app, wish.collection)
			const rows = collection ? await ownRows(this.mijn, collection) : null
			return Array.isArray(rows) ? rows : []
		},
	},
}
</script>

<style scoped>
/*
 * A sign-in way (DigiD, eHerkenning, ...) is a 24px target. The bare list
 * links were 19px high with less than 24px between them, and WCAG 2.2 SC
 * 2.5.8 asks 24 by 24 CSS pixels or that much space; axe flagged them on the
 * Zuiddrecht /contact/vraag page (the only finding left in a 55-page sweep).
 * @spec openspec/changes/archive/2026-11-25-public-site-meets-wcag-aa/tasks.md#t05
 *
 * `utrecht-link` gives the link the set's link colour. Without it the links
 * kept the browser's default #0000ee, the one text on the public pages that
 * read no token: with the dark layer applied it measured 1.85:1 against the
 * darkened page (nldesign-theme-integration 2.6, 30 Nov 2026).
 * @spec openspec/changes/archive/2026-12-02-nldesign-theme-integration/tasks.md#2-generation--dark-variants-and-fonts
 */
.pq-contact-form__sign-in {
	display: inline-flex;
	align-items: center;
	min-block-size: 24px;
}
</style>
