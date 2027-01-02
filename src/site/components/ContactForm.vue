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
			:app="app"
			:send="endpoint ? sendForward : null"
			:preset="sentValues"
			:initial="startValues"
			:presentation="shownPresentation"
			:cancellable="cancelRoute !== ''"
			:cancelLabel="words.cancel"
			:stepper="progress === 'stepper'"
			@cancel="leave"
			@submitted="state = 'sent'" />
	</div>
</template>

<script>
import SchemaForm from './c/SchemaForm.vue'
import { createPortalApi } from '../../shared/portalApi.js'
import { redirectTarget } from '../../shared/rowAction.js'
import { actionFormIn, withActionForm } from '../lib/actionForm.js'
import {
	attachedRow,
	attachedText,
	authoredAttachment,
	withAttached,
} from '../lib/attachedFields.js'
import {
	adoptSessionToken,
	authBaseFrom,
	storeSessionToken,
} from '../lib/authApi.js'
import { resolveApiBase, runtimeConfig } from '../lib/contentApi.js'
import { findFormAction, valuesFromQuery } from '../lib/formAction.js'
import { installedValues, withInstalledDisabled } from '../lib/installedOptions.js'
import { blockLinkAddress } from '../lib/siteLink.js'
import formStrings from '../pages/c/strings.js'
import { pageLocale, withBundles } from '../pages/inbox/translate.js'
import { ownCollection, ownRows } from '../widgets/ownData.js'
import { forwardResult, isEndpointAction } from './c/forms.js'
import { chosenPresentation } from './forms/presentation.js'

import '@utrecht/paragraph-css/dist/index.css'

const STRINGS = {
	nl: {
		signIn: 'Log in om een vraag te stellen.',
		loading: 'Laden…',
		missing: 'U kunt nu geen vraag stellen. Probeer het later opnieuw.',
		sent: 'Wij hebben uw vraag ontvangen. U vindt hem terug bij Mijn vragen.',
		questions: 'Naar Mijn vragen',
		cancel: 'Annuleren',
	},
	en: {
		signIn: 'Log in to ask a question.',
		loading: 'Loading…',
		missing: 'You cannot ask a question right now. Try again later.',
		sent: 'We have received your question. You find it back under My questions.',
		questions: 'Go to My questions',
		cancel: 'Cancel',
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
 * The named action among the contributions, with the block's own form words.
 *
 * @param {{app: string, action: string, form: object|null, locale: string}} block The block's props.
 * @param {Array<object>} contributions The resident's contributions.
 * @return {object|null} The action, or null when it is not offered.
 */
function shapeAction(block, contributions) {
	const target = { app: block.app, action: block.action }
	const found = findFormAction(contributions, target)
	const words = actionFormIn(block.form, pageLocale(block.locale))
	return withActionForm(found || null, words)
}

/**
 * @spec openspec/changes/archive/2026-11-25-contact-page-question-form-and-not-found/tasks.md#t01
 */
export default {
	name: 'ContactForm',

	components: { SchemaForm },

	inject: {
		// The portal's own words for the site's strings (src/site/lib/portalTexts.js).
		sitePortalWords: { default: () => () => ({}) },
		// The portal's formPresentation (PtForm), provided by the site shell.
		siteFormPresentation: { default: () => () => '' },
	},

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
		 * The portal's own words and choice cards for the action's fields, as a
		 * block layout's `form` (`fields` with label, help and options). It only
		 * shapes what the action declares; the server checks the same answers.
		 */
		form: { type: Object, default: null },
		/**
		 * Fields filled from the page address, as { queryParameter: field }:
		 * a step that opens for one item reads which one from the link.
		 * They are sent and not asked, like `preset`.
		 */
		fromQuery: { type: Object, default: () => ({}) },
		/**
		 * How the form is laid out (PtForm): `steps` (default), `one-page`
		 * (every step at once as numbered blocks) or `compact` (required
		 * questions, the rest behind "More details, optional"). Empty takes
		 * the portal's `formPresentation`.
		 */
		presentation: { type: String, default: '' },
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
		/**
		 * Fields of the visitor's own record the form starts with, so the
		 * ticket carries them: `{app, collection, fields, heading, headings,
		 * into}`, each field a name or `{field, label, labels}`. A
		 * settings-change page attaches the settings as they are now.
		 */
		attach: { type: Object, default: null },
		/**
		 * Options the client already has, disabled in the form:
		 * `{app, collection, field, option}` reads `field` of the client's own
		 * `collection` rows and disables the `option` field's choices with those
		 * values (an app request form disables the apps already installed).
		 */
		installed: { type: Object, default: null },
		/** The shell's signed-in data, supplied by the host for `attach`. */
		mijn: { type: Object, default: null },
	},

	data() {
		return {
			state: this.sampleAction ? 'ready' : 'idle',
			resolved: this.sampleAction || null,
			attached: '',
		}
	},

	computed: {
		/**
		 * The values the page address hands over, under the preset values: a link
		 * never overrides what the site itself configured.
		 *
		 * @return {object}
		 * @spec openspec/changes/credential-rotate-page/specs/portal-contribution-contract/spec.md
		 */
		sentValues() {
			const search =
				typeof window === 'undefined' ? '' : window.location.search
			return { ...valuesFromQuery(search, this.fromQuery), ...this.preset }
		},

		/**
		 * Whether the action is an endpoint action: its answers go to the
		 * contributing app through the portal's forward, not to a create path.
		 *
		 * @return {boolean}
		 * @spec openspec/changes/credential-rotate-page/specs/portal-contribution-contract/spec.md
		 */
		endpoint() {
			return this.resolved !== null && isEndpointAction(this.resolved)
		},

		/**
		 * The block's own presentation, else the portal's (PtForm).
		 *
		 * @return {string} The presentation handed to the form.
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
		 */
		shownPresentation() {
			return chosenPresentation(this.presentation, this.siteFormPresentation())
		},

		/**
		 * The values the form starts from: `initial`, with the attached
		 * fields of the visitor's own record.
		 *
		 * @return {object} The start values.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		startValues() {
			if (!this.attachment) {
				return this.initial
			}
			const into = this.attachment.into
			return withAttached(this.initial, { text: this.attached, into })
		},

		/**
		 * The fields of the visitor's own record this form attaches, or null.
		 *
		 * @return {object|null} What `authoredAttachment` kept.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		attachment() {
			return authoredAttachment(this.attach, pageLocale(this.locale))
		},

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
			const base = withBundles(formStrings, null, this.locale)
			const own =
				(typeof this.sitePortalWords === 'function'
					&& this.sitePortalWords())
				|| {}
			if (Object.keys(own).length === 0) {
				return base
			}
			// A je-portal words the form's strings itself (portal `texts`), as the other site pages do.
			const translate = (key, vars) => {
				if (typeof own[key] !== 'string' || own[key] === '') {
					return base(key, vars)
				}
				return Object.entries(vars || {}).reduce(
					(text, [name, value]) =>
						text.split(`{${name}}`).join(String(value)),
					own[key],
				)
			}
			translate.portalWords = own
			return translate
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
			try {
				const answer = await this.api.getContributions()
				this.resolved = shapeAction(this, answer?.contributions)
			} catch {
				this.resolved = null
			}
			await this.loadAttached()
			await this.disableInstalled()
			this.state = this.resolved ? 'ready' : 'missing'
		},

		/**
		 * Send an endpoint action's answers to the contributing app through the
		 * portal, and follow a checked redirect the app answers with.
		 *
		 * @param {object} body The typed answers.
		 * @param {{submissionKey?: string}} [options] The form's submission key.
		 * @return {Promise<object>} The result in the form's send shape.
		 * @spec openspec/changes/credential-rotate-page/specs/portal-contribution-contract/spec.md
		 */
		async sendForward(body, options = {}) {
			const result = await this.api.forwardAction(
				this.resolved.app || this.app,
				this.resolved.id,
				body,
				options,
			)
			const redirect = redirectTarget(result)
			if (redirect) {
				window.location.assign(redirect)
			}
			return forwardResult(result)
		},

		/**
		 * Disable the options the client already has, read from their own rows.
		 * A read that fails disables nothing and the form still opens.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-client-asks-for-an-app-an-extra-environment-or-more-room-req-cpo-007
		 */
		async disableInstalled() {
			const source = this.installed
			if (!this.resolved || !source || !this.mijn || !source.option) {
				return
			}
			const rows = await ownRows(
				this.mijn,
				ownCollection(this.mijn, source.app, source.collection),
			)
			this.resolved = withInstalledDisabled(this.resolved, {
				field: source.option,
				installed: installedValues(rows, source.field),
			})
		},

		/**
		 * Read the attached fields from the visitor's own record, through the
		 * shell's subject-scoped read. A record that cannot be read attaches
		 * nothing and the form still opens.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-domain-and-sign-in-settings-and-asks-to-change-them-req-ces-010
		 */
		async loadAttached() {
			const attachment = this.attachment
			if (!this.resolved || !attachment || !this.mijn) {
				return
			}
			const { app, collection } = attachment
			const source = ownCollection(this.mijn, app, collection)
			const rows = await ownRows(this.mijn, source)
			this.attached = attachedText(attachedRow(rows, attachment), attachment)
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
