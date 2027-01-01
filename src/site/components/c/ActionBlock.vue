<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<div
		v-if="resolved"
		class="pq-action-block"
		:data-testid="`action-block-${resolved.id}`">
		<!-- An action block's form: a create or update action, or an endpoint
		     action that needs input, sent to the app's endpoint
		     (site-action-forms). -->
		<!-- A portal may keep the form behind a button with the block's label
		     (`behindButton`, board conduction/PtTickets 'Nieuw ticket'); its
		     cancel then closes it again instead of leaving the page. -->
		<template v-if="isForm || isEndpointForm">
			<!-- A head button that names the same action opens it instead: then
			     the block draws no button of its own, only the form once opened. -->
			<div
				v-if="block.behindButton && !block.headOpens"
				class="pq-action-button">
				<button
					ref="opener"
					type="button"
					v-bind="openerAttrs"
					@click="open = !open">
					{{ block.label || resolved.label || resolved.id }}
				</button>
			</div>
			<div
				v-if="!block.behindButton || open"
				:id="block.behindButton ? `pq-action-form-${resolved.id}` : null"
				ref="form"
				:class="{ 'pq-action-block__form': block.behindButton }">
				<h2 v-if="headed" class="utrecht-heading-2">
					{{ resolved.label || resolved.id }}
				</h2>
				<SchemaForm
					:key="`${opening ? opening.n : 0}-${cleared}`"
					:action="resolved"
					:api="api"
					:t="t"
					:app="(contribution && contribution.app) || ''"
					:preset="formPreset"
					:send="isForm ? null : sendForward"
					cancellable
					:portalHelp="portalHelp"
					@cancel="block.behindButton ? close() : leave()"
					@submitted="(object) => $emit('created', object, resolved)" />
			</div>
		</template>
		<!-- A call to action whose action needs input: a button that opens the
		     form instead of sending nothing (site-action-forms). One that
		     creates something about the open record (a bezwaar, a klacht on a
		     case page) carries the record in its `recordField`
		     (case-actions-on-the-case-page). -->
		<!-- A head button of the record page may open it instead: then the
		     block draws no button of its own, only the form once opened
		     (a-record-head-may-carry-buttons). A block that is `open` draws
		     its form from the start, without a button (board conduction/PtTicket:
		     the reply form under the conversation). -->
		<template v-else-if="isRecordForm || opensForm">
			<div v-if="!block.headOpens && !alwaysOpen" class="pq-action-button">
				<button
					ref="opener"
					type="button"
					v-bind="openerAttrs"
					@click="open = !open">
					{{ block.label || resolved.label || resolved.id }}
				</button>
			</div>
			<div
				v-if="open || alwaysOpen"
				:id="`pq-action-form-${resolved.id}`"
				ref="form"
				class="pq-action-block__form"
				:class="{ 'pq-action-block__form--open': alwaysOpen }">
				<!-- A form that is always open (a reply form under a
				     conversation) is named by its own field, without a heading
				     or a cancel button of its own (board conduction/PtTicket). -->
				<h2
					v-if="!alwaysOpen"
					ref="formHeading"
					class="utrecht-heading-3"
					tabindex="-1">
					{{ formHeading }}
				</h2>
				<SchemaForm
					:key="`${opening ? opening.n : 0}-${cleared}`"
					:action="resolved"
					:api="api"
					:t="t"
					:app="(contribution && contribution.app) || ''"
					:preset="formPreset"
					:send="endpoint ? sendForward : null"
					:cancellable="!alwaysOpen"
					@cancel="close()"
					@submitted="(object) => submittedOpen(object)" />
			</div>
		</template>
		<ActionButton
			v-else
			:action="resolved"
			:app="(contribution && contribution.app) || ''"
			:label="block.type === 'cta' ? block.label || '' : ''"
			:requireEndpoint="block.type === 'action'"
			:api="api"
			:t="t"
			:navigate="navigate" />
	</div>
</template>

<script>
import ActionButton from './ActionButton.vue'
import SchemaForm from './SchemaForm.vue'
import { redirectTarget } from '../../../shared/rowAction.js'
import { withActionForm } from '../../lib/actionForm.js'
import { forwardApi } from '../../lib/residentActions.js'
import { residentAuthBase, residentToken } from '../../lib/residentSession.js'
import { siteHref } from '../mijn/siteHref.js'
import {
	asksInput,
	forwardResult,
	isEndpointAction,
	recordFieldOf,
} from './forms.js'

/**
 * Sets `window.location` to a checked https URL.
 *
 * @param {string} url The URL.
 */
function goTo(url) {
	window.location.assign(url)
}

/**
 * One `action` or `cta` block of a contributed page (PageView.jsx): a
 * `create` or `update` action renders its schema form, and so does an
 * endpoint action with fields to fill in, which sends its answers to the
 * app's endpoint. A cta whose action needs input opens that form; every other
 * action is a button that forwards it. The block's action is looked up in the
 * contribution, so a block can only run an action that contribution declares.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-endpoint-action-must-show-its-answer-or-follow-its-redirect-req-srp-027
 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
 */
export default {
	name: 'ActionBlock',

	components: { ActionButton, SchemaForm },

	inheritAttrs: false,

	props: {
		/** The page block: `{type: 'action'|'cta', action, label?, pageTitle?}`. */
		block: { type: Object, required: true },
		/** The contribution the page belongs to (`app`, `actions`). */
		contribution: { type: Object, default: () => ({}) },
		/** The portal api. */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, default: null },
		/** The block's action when the page already resolved it. */
		action: { type: Object, default: null },
		/** Where a checked redirect goes; the browser by default. */
		navigate: { type: Function, default: goTo },
		/** The portal's help details, offered on a form with a page of its own. */
		portalHelp: { type: Object, default: null },
		/**
		 * A head button of the record page that opens this call to action:
		 * `{label, preset, n}`; `n` grows with every press.
		 */
		opening: { type: Object, default: null },
	},

	emits: ['created', 'closed'],

	data() {
		return { open: false, cleared: 0 }
	},

	computed: {
		/**
		 * Whether the call to action's form stands open from the start, with
		 * no button before it (`open`, a messages block's `askOpen`).
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-keep-its-reply-form-open-under-the-conversation
		 */
		alwaysOpen() {
			return this.block.type === 'cta' && this.block.open === true
		},

		/**
		 * Whether the form prints the action's label as its heading: not when
		 * the page it stands on already carries that title as its h1. A start
		 * point's page is titled after its action, so the label printed twice,
		 * one under the other (zuiddrecht live test, 14 October 2026).
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-on-a-page-of-its-own-does-not-repeat-the-page-title-req-eaf-004
		 */
		headed() {
			const title = String(this.block.pageTitle || '').trim()
			const label = String(
				(this.resolved && (this.resolved.label || this.resolved.id)) || '',
			).trim()
			return title === '' || title !== label
		},

		/**
		 * The block's action, with the portal's own steps and words laid over
		 * it when the block carries a `form` (board conduction/PtRequest).
		 *
		 * @return {object|null}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
		 */
		resolved() {
			return withActionForm(
				this.action
					|| ((this.contribution && this.contribution.actions) || []).find(
						(a) => a && a.id === this.block.action,
					)
					|| null,
				this.block.form,
			)
		},

		/**
		 * Whether the action goes to its app's own endpoint.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
		 */
		endpoint() {
			return isEndpointAction(this.resolved)
		},

		/**
		 * An `action` block on an endpoint action that needs input: its form.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
		 */
		isEndpointForm() {
			return (
				this.block.type === 'action'
				&& this.endpoint
				&& asksInput(this.resolved)
			)
		},

		/**
		 * A cta on a create or endpoint action that needs input: a button
		 * that opens its form. A create about a record (`recordField`) opens
		 * only with that record, above (isRecordForm).
		 *
		 * @return {boolean}
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
		 */
		opensForm() {
			return (
				this.block.type === 'cta'
				&& (this.endpoint
					|| (this.resolved.type === 'create'
						&& !this.resolved.recordField))
				&& asksInput(this.resolved)
			)
		},

		isForm() {
			return (
				this.block.type === 'action'
				&& (this.resolved.type === 'create'
					|| this.resolved.type === 'update')
			)
		},

		/**
		 * The attributes of the button that opens the form (behind a button,
		 * or a call to action that needs input): the same in both places.
		 *
		 * @return {object} The attributes.
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
		 */
		openerAttrs() {
			const id = this.resolved.id
			return {
				class: 'utrecht-button utrecht-button--primary-action',
				'aria-expanded': String(this.open),
				'aria-controls': `pq-action-form-${id}`,
				'data-testid': `action-open-${id}`,
			}
		},

		/**
		 * The heading over a call to action's open form: the block's label
		 * first on the open record's form, the action's label first otherwise.
		 *
		 * @return {string} The heading.
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
		 */
		formHeading() {
			if (this.opening?.label) {
				return this.opening.label
			}
			const labels = this.isRecordForm
				? [this.block.label, this.resolved.label]
				: [this.resolved.label, this.block.label]
			return labels.find(Boolean) || this.resolved.id
		},

		/**
		 * The form's preset: the head button's fields the action asks, and
		 * the open record in its field.
		 *
		 * @return {object|undefined} The preset, or undefined for the form's own default.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		formPreset() {
			const own =
				this.opening?.preset && typeof this.opening.preset === 'object'
					? this.opening.preset
					: null
			if (!own) {
				return this.recordPreset
			}
			// Only fields the action asks; the record's own field stays the record.
			const fields = this.resolved.fields || []
			const picked = Object.fromEntries(
				Object.entries(own).filter(([field]) => fields.includes(field)),
			)
			return { ...picked, ...(this.recordPreset || {}) }
		},

		/**
		 * The open record in its field, for the form on the open record; none otherwise.
		 *
		 * @return {object|undefined} The preset, or undefined for the form's own default.
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
		 */
		recordPreset() {
			return this.isRecordForm
				? Object.fromEntries([[this.recordFieldName, this.block.record]])
				: undefined
		},

		/**
		 * Whether this is a call to action that creates something about the
		 * open record: a `cta` with `withRecord`, on a record page (the page
		 * sets `record`), for a create action that names its `recordField`.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 */
		isRecordForm() {
			const field = this.recordFieldName
			return (
				this.block.type === 'cta'
				&& this.block.withRecord === true
				&& typeof this.block.record === 'string'
				&& this.block.record !== ''
				&& field !== ''
				&& (this.resolved.fields || []).includes(field)
			)
		},

		/**
		 * The field that carries the open record: a create action's
		 * `recordField`, an endpoint action's `rowField` (board
		 * commonground/PtTickets: the answer with files on the open ticket).
		 * '' when the action names none.
		 *
		 * @return {string} The field name.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-form-may-send-to-an-endpoint-action
		 */
		recordFieldName() {
			return recordFieldOf(this.resolved)
		},
	},

	watch: {
		/**
		 * A head button pressed: open the form and bring it into view.
		 *
		 * @param {object|null} next The head button's opening.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
		 */
		opening(next) {
			if (!next) {
				if (this.block.headOpens) {
					this.open = false
				}
				return
			}
			this.open = true
			this.$nextTick(() => {
				this.$refs.form?.scrollIntoView?.({
					block: 'start',
					behavior: 'smooth',
				})
				this.$refs.formHeading?.focus?.({ preventScroll: true })
			})
		},
	},

	methods: {
		/**
		 * Empties a form that stays open: a new, empty form in its place.
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-keep-its-reply-form-open-under-the-conversation
		 */
		clear() {
			this.cleared += 1
		},

		/**
		 * After the form sent: tell the page, and empty a form that stays
		 * open so the next reply starts blank.
		 *
		 * @param {object} object The object written.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-keep-its-reply-form-open-under-the-conversation
		 */
		submittedOpen(object) {
			this.$emit('created', object, this.resolved)
			if (this.alwaysOpen) {
				this.clear()
			}
		},

		/**
		 * Leave a form that has a page of its own: back to where the
		 * resident came from, or to the site's home when the form was the
		 * first page they opened.
		 *
		 * @spec exclude navigation of the form's cancel button, no requirement yet
		 */
		leave() {
			if (typeof window === 'undefined') {
				return
			}
			if (window.history.length > 1) {
				window.history.back()
				return
			}
			window.location.assign(siteHref('/'))
		},

		/**
		 * Close a form a button opened, and give the focus back to that
		 * button.
		 *
		 * @spec exclude navigation of the form's cancel button, no requirement yet
		 */
		close() {
			this.open = false
			if (this.block.headOpens) {
				// The head button that opened it takes the focus back.
				this.$emit('closed')
				return
			}
			this.$nextTick(() => this.$refs.opener?.focus?.())
		},

		/**
		 * Send the form's answers to the action's endpoint through the portal,
		 * and follow a checked redirect the app answers with.
		 *
		 * @param {object} body The typed answers.
		 * @param {{submissionKey?: string}} [options] The form's submission key (REQ-AFS-001).
		 * @return {Promise<object>} The result in the form's send shape.
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-that-needs-input-must-open-its-form-before-it-sends
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-repeated-submission-carries-the-same-key-req-afs-001
		 */
		async sendForward(body, options = {}) {
			const api =
				this.api && typeof this.api.forwardAction === 'function'
					? this.api
					: forwardApi(residentAuthBase(), residentToken)
			const app =
				this.resolved.app
				|| (this.contribution && this.contribution.app)
				|| ''
			const result = await api.forwardAction(
				app,
				this.resolved.id,
				body,
				options,
			)
			const redirect = redirectTarget(result)
			if (redirect) {
				this.navigate(redirect)
			}
			return forwardResult(result)
		},
	},
}
</script>

<style scoped>
/* A form that is always open (the reply under a conversation, board
   conduction/PtTicket 'Je antwoord') stands in a card with the detail card's
   tokens, its text field padded, its buttons at the end of the line. Unset
   tokens draw it flat, as before. */
.pq-action-block__form--open {
	padding: var(--nldesign-website-detail-card-padding, 0);
	border: var(--nldesign-website-detail-card-border-width, 0) solid
		var(--nldesign-website-detail-card-border-color, transparent);
	border-radius: var(--nldesign-website-detail-card-border-radius, 0);
	background: var(--nldesign-website-detail-card-background, transparent);
}

.pq-action-block__form--open :deep(.utrecht-textarea) {
	padding: var(--nldesign-website-reply-field-padding, 0.5rem);
	inline-size: 100%;
	box-sizing: border-box;
}

/* The file line and the send button share the last row: the file field
   on the left, the buttons at the end (board conduction/PtTicket). Every
   other child of the form keeps the full width. */
.pq-action-block__form--open :deep(.pq-schema-form) {
	display: grid;
	grid-template-columns: minmax(0, 1fr) auto;
	column-gap: var(--utrecht-space-inline-md, 1rem);
	align-items: center;
}

.pq-action-block__form--open :deep(.pq-schema-form > *) {
	grid-column: 1 / -1;
}

.pq-action-block__form--open
	:deep(.pq-schema-form > .pq-field:has(input[type='file'])) {
	grid-column: 1;
}

.pq-action-block__form--open :deep(.pq-schema-form > .pq-schema-form__buttons) {
	grid-column: 2;
	justify-content: flex-end;
	margin-block-start: 0;
}

/* On a phone (390 px) the file line and the send button stack, the button
   under the file field at the end of the line, as the board draws it. */
@media (max-width: 600px) {
	.pq-action-block__form--open :deep(.pq-schema-form) {
		grid-template-columns: minmax(0, 1fr);
	}

	.pq-action-block__form--open
		:deep(.pq-schema-form > .pq-field:has(input[type='file'])),
	.pq-action-block__form--open
		:deep(.pq-schema-form > .pq-schema-form__buttons) {
		grid-column: 1;
	}

	.pq-action-block__form--open
		:deep(.pq-schema-form > .pq-schema-form__buttons) {
		margin-block-start: var(--utrecht-space-block-md, 1rem);
	}
}
</style>
