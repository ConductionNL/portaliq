<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		v-if="confirmed !== null"
		class="pq-schema-form__confirmation"
		data-testid="schema-form-confirmation">
		<h2
			ref="confirmationHeading"
			class="utrecht-heading-2"
			tabindex="-1"
			data-testid="schema-form-confirmation-heading">
			{{ action.confirmation.title }}
		</h2>
		<p
			v-if="confirmed.body !== ''"
			class="utrecht-paragraph"
			role="status"
			data-testid="schema-form-confirmation-body">
			{{ confirmed.body }}
		</p>
		<div
			v-if="confirmed.summary"
			class="pq-schema-form__summary"
			data-testid="schema-form-confirmation-summary">
			<p
				v-if="action.answerSummary.label"
				class="pq-schema-form__summary-label">
				{{ action.answerSummary.label }}
			</p>
			<p class="utrecht-paragraph pq-schema-form__summary-text">
				{{ confirmed.summary }}
			</p>
		</div>
		<p
			v-if="confirmed.next !== ''"
			class="utrecht-paragraph"
			data-testid="schema-form-confirmation-next">
			{{ confirmed.next }}
		</p>
	</section>
	<form
		v-else
		class="pq-schema-form"
		:aria-label="action.label || action.id"
		data-testid="schema-form"
		novalidate
		@submit.prevent="onSubmit">
		<!-- "Hulp nodig?": the portal's help, merged with the action's own;
		     it opens a dialog and leaves the answers alone. -->
		<FormHelp
			v-if="portalHelp || action.help"
			class="pq-schema-form__help"
			:portalHelp="portalHelp"
			:formHelp="isPlainObject(action.help) ? action.help : null"
			:title="action.label || ''" />
		<p
			v-if="draftId !== ''"
			class="utrecht-paragraph pq-schema-form__draft-status"
			data-testid="schema-form-draft-status">
			<span class="utrecht-badge-status">{{ translate('Provisional') }}</span>
			{{ translate('Not sent yet. It counts once you send it.') }}
		</p>
		<template v-if="hasSteps">
			<FormProgress
				:steps="flow"
				:current="stepIndex"
				:idBase="`f-${action.id}-progress`"
				:label="translate('Progress')"
				:shortPattern="translate('Step {n} of {m}: {title}')"
				:showLabel="translate('Show all steps')"
				:hideLabel="translate('Hide the steps')"
				:doneLabel="translate('Done')"
				:currentLabel="translate('Current step')"
				:todoLabel="translate('To do')"
				:stepper="stepper" />
			<h2
				ref="stepHeading"
				class="utrecht-heading-2 pq-schema-form__step-heading"
				:class="{ 'pq-schema-form__step-heading--hidden': stepper }"
				tabindex="-1"
				data-testid="schema-form-step-heading">
				{{ stepHeadingText }}
			</h2>
			<p
				v-if="currentStep.description"
				class="utrecht-paragraph"
				data-testid="schema-form-step-description">
				{{ currentStep.description }}
			</p>
		</template>

		<p
			v-if="explainOptional"
			class="utrecht-paragraph pq-schema-form__intro"
			data-testid="schema-form-optional-note">
			{{ translate('A field without "optional" must be filled in.') }}
		</p>

		<div
			v-if="showsPrefill"
			class="utrecht-alert utrecht-alert--info pq-schema-form__prefilled"
			data-testid="schema-form-prefilled">
			<div class="utrecht-alert__content">
				<p class="utrecht-paragraph pq-schema-form__prefilled-title">
					{{ translate('We filled in some things for you') }}
				</p>
				<p class="utrecht-paragraph">
					{{
						translate(
							'This comes from your account. Is something wrong? Change it here for this request.',
						)
					}}
				</p>
			</div>
		</div>

		<ErrorSummary
			ref="summary"
			:entries="summary"
			:idBase="`f-${action.id}-summary`"
			:heading="translate('Something is still missing')"
			:intro="translate('Fill this in. Then you can continue.')"
			:titlePrefix="translate('Error: ')" />

		<p
			v-if="error !== ''"
			class="utrecht-paragraph pq-schema-form__error"
			role="alert"
			data-testid="schema-form-error">
			{{ error }}
		</p>

		<!-- The answer did not come in time, but the request may still be
		     made: say so and point to Mijn zaken instead of "Opslaan is niet
		     gelukt", so the resident looks before sending again
		     (action-forward-survives-a-slow-answer). -->
		<p
			v-if="stillProcessing"
			class="utrecht-paragraph pq-schema-form__error"
			role="status"
			data-testid="schema-form-still-processing">
			{{
				translate(
					'Your request may still be processing. Check My cases in a few minutes before you send it again.',
				)
			}}
			<a :href="myCasesHref" class="utrecht-link">{{
				translate('Go to My cases')
			}}</a>
		</p>

		<ReviewList
			v-if="onReview"
			:sections="reviewSections"
			:editLabel="translate('Change')"
			:editPattern="translate('Change step {n}')"
			:emptyLabel="translate('Not answered')"
			@edit="editStep" />

		<template v-else>
			<!-- One page (PtForm "Eén pagina"): every step at once, each a
			     numbered block, one submit at the bottom. -->
			<template v-if="presentationMode === 'one-page'">
				<NumberedFieldset
					v-for="block in pageBlocks"
					:key="`block-${block.number}`"
					:number="block.number"
					:legend="block.legend"
					:numberText="translate('Part {n}:', { n: block.number })">
					<ActionFields
						:action="action"
						:fields="block.fields"
						:values="values"
						:options="options"
						:files="files"
						:fileKey="fileKey"
						:errors="errors"
						:idBase="`f-${action.id}`"
						:t="t"
						@update="(field, value) => (values[field] = value)"
						@pick="pick" />
				</NumberedFieldset>
			</template>
			<!-- Compact (PtForm "Compact"): the required questions, the rest
			     behind one disclosure. -->
			<template v-else-if="presentationMode === 'compact'">
				<ActionFields
					:action="action"
					:fields="compactParts.required"
					:values="values"
					:options="options"
					:files="files"
					:fileKey="fileKey"
					:errors="errors"
					:idBase="`f-${action.id}`"
					:t="t"
					@update="(field, value) => (values[field] = value)"
					@pick="pick" />
				<details
					v-if="compactParts.optional.length > 0"
					ref="moreDetails"
					class="pq-schema-form__more"
					data-testid="schema-form-more-details">
					<summary class="pq-schema-form__more-summary">
						{{ translate('More details, optional') }}
					</summary>
					<ActionFields
						:action="action"
						:fields="compactParts.optional"
						:values="values"
						:options="options"
						:files="files"
						:fileKey="fileKey"
						:errors="errors"
						:idBase="`f-${action.id}`"
						:t="t"
						@update="(field, value) => (values[field] = value)"
						@pick="pick" />
				</details>
			</template>
			<ActionFields
				v-else
				:action="action"
				:fields="shownFields"
				:values="values"
				:options="options"
				:files="files"
				:fileKey="fileKey"
				:errors="errors"
				:idBase="`f-${action.id}`"
				:t="t"
				@update="(field, value) => (values[field] = value)"
				@pick="pick" />
			<!-- The files an endpoint form lets the resident add, on a
			     one-page form (an-endpoint-form-may-carry-files). -->
			<SchemaField
				v-if="fileSlot && !hasSteps"
				:id="`f-${action.id}-${fileSlot.field}`"
				:field="fileSlot.field"
				:label="fileSlot.label || translate('Add files')"
				input="file"
				:config="fileSlotConfig"
				:files="files[fileSlot.field] || []"
				:fileKey="fileKey"
				:t="t"
				@pick="(picked) => pick(fileSlot.field, picked)" />
			<!-- What the resident may want to know before going on, after
			     the step's questions (the step's `note`). -->
			<div
				v-if="hasSteps && currentStep.note"
				class="utrecht-alert utrecht-alert--info pq-schema-form__note"
				data-testid="schema-form-step-note">
				<div class="utrecht-alert__content">
					<p
						v-if="currentStep.note.title !== ''"
						class="utrecht-paragraph pq-schema-form__note-title">
						{{ currentStep.note.title }}
					</p>
					<p v-if="currentStep.note.text !== ''" class="utrecht-paragraph">
						{{ currentStep.note.text }}
					</p>
					<ol
						v-if="
							currentStep.note.items && currentStep.note.items.length
						"
						class="pq-schema-form__note-items"
						data-testid="schema-form-step-note-items">
						<li v-for="item in currentStep.note.items" :key="item">
							{{ item }}
						</li>
					</ol>
				</div>
			</div>
		</template>

		<!-- The answers in one sentence, as they are given
		     (action-summary-sentence). Polite: it changes while the resident
		     answers, and must not interrupt them. -->
		<div
			v-if="showsSummary"
			class="pq-schema-form__summary"
			aria-live="polite"
			data-testid="schema-form-summary">
			<p
				v-if="action.answerSummary.label"
				class="pq-schema-form__summary-label">
				{{ action.answerSummary.label }}
			</p>
			<p class="utrecht-paragraph pq-schema-form__summary-text">
				{{ summaryText }}
			</p>
		</div>

		<div
			class="pq-schema-form__buttons"
			:class="{ 'pq-schema-form__buttons--steps': hasSteps }">
			<button
				v-if="hasSteps && stepIndex > 0"
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				:disabled="submitting"
				data-testid="schema-form-previous"
				@click="previousStep">
				<svg
					class="pq-schema-form__chevron"
					viewBox="0 0 16 16"
					aria-hidden="true"
					focusable="false">
					<path
						d="M10 3L5 8l5 5"
						fill="none"
						stroke="currentColor"
						stroke-width="2" />
				</svg>
				{{ translate('Previous step') }}
			</button>
			<button
				v-else-if="cancellable"
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				:disabled="submitting"
				data-testid="schema-form-cancel"
				@click="$emit('cancel')">
				{{ cancelLabel !== '' ? cancelLabel : translate('Cancel') }}
			</button>
			<button
				v-if="canSaveDraft"
				type="button"
				class="utrecht-button utrecht-button--subtle"
				:disabled="submitting"
				data-testid="schema-form-save-draft"
				@click="askingToSave = true">
				{{ draftLabel }}
			</button>
			<button
				v-if="hasSteps && !onReview"
				type="submit"
				class="utrecht-button utrecht-button--primary-action pq-schema-form__forward"
				data-testid="schema-form-next">
				{{ nextStepLabel }}
				<svg
					class="pq-schema-form__chevron"
					viewBox="0 0 16 16"
					aria-hidden="true"
					focusable="false">
					<path
						d="M6 3l5 5-5 5"
						fill="none"
						stroke="currentColor"
						stroke-width="2" />
				</svg>
			</button>
			<button
				v-else
				type="submit"
				class="utrecht-button utrecht-button--primary-action pq-schema-form__forward"
				:disabled="submitting"
				data-testid="schema-form-submit">
				{{ submitting ? translate('Please wait…') : submitLabel }}
			</button>
			<button
				v-if="offersSkip"
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				:disabled="submitting"
				data-testid="schema-form-skip-follow-up"
				@click="saveOnly">
				{{ followUp.skipLabel }}
			</button>
			<button
				v-if="pending !== null"
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				:disabled="submitting"
				data-testid="schema-form-retry"
				@click="retryFailed">
				{{ translate('Try these files again') }}
			</button>
		</div>

		<p
			v-if="offersSkip && followUp.note"
			class="utrecht-paragraph pq-schema-form__follow-up-note"
			data-testid="schema-form-follow-up-note">
			{{ followUp.note }}
		</p>

		<p
			class="utrecht-paragraph pq-schema-form__done"
			role="status"
			data-testid="schema-form-done">
			{{ done }}
		</p>

		<SaveDraftModal
			v-if="askingToSave"
			:t="translate"
			:formTitle="action.label || ''"
			:days="draftDays"
			:until="keptUntil"
			:busy="submitting"
			@continue="askingToSave = false"
			@leave="leaveForm"
			@save="saveAndStop" />
		<ResumeDraftModal
			v-if="pendingDraft"
			:t="translate"
			:formTitle="action.label || ''"
			:savedAt="pendingDraftMoment"
			:busy="submitting"
			@resume="continueDraft"
			@restart="startAgain" />
	</form>
</template>

<script>
import ResumeDraftModal from '../../modals/forms/ResumeDraftModal.vue'
import SaveDraftModal from '../../modals/forms/SaveDraftModal.vue'
import FormHelp from '../FormHelp.vue'
import ErrorSummary from '../forms/ErrorSummary.vue'
import FormProgress from '../forms/FormProgress.vue'
import NumberedFieldset from '../forms/NumberedFieldset.vue'
import ReviewList from '../forms/ReviewList.vue'
import ActionFields from './ActionFields.vue'
import SchemaField from './SchemaField.vue'
import { followUpOf, runFollowUp } from '../../../shared/createFollowUp.js'
import {
	oversizedFiles,
	submitWithFiles,
	uploadFiles,
} from '../../../shared/fileFieldSubmit.js'
import {
	mayStillBeProcessing,
	newSubmissionKey,
} from '../../../shared/submissionKey.js'
import { myCasesAddress } from '../../lib/myCasesAddress.js'
import { dayInWords, isRangeEnd, rangeAnswer } from '../forms/dateRange.js'
import {
	chosenTimeWords,
	explainsOptional,
	summaryEntries,
} from '../forms/fields.js'
import {
	formPresentation,
	numberedBlocks,
	splitOptional,
} from '../forms/presentation.js'
import { filledFields, prefillFields, withProfile } from '../forms/profilePrefill.js'
import stepFlow from '../forms/stepFlow.js'
import {
	confirmationText,
	landingStep,
	retentionDate,
	stepHeading,
} from '../forms/steps.js'
import { summarySentence } from '../forms/summary.js'
import { momentInWords } from '../mijn/documents.js'
import { mijnTranslator } from '../mijn/translator.js'
import {
	collectionProviders,
	endpointFileSlot,
	fieldConfig,
	fieldErrors,
	fieldInput,
	fieldLabel,
	fileSlotRefusal,
	formBody,
	formFields,
	invalidFieldErrors,
	labelVariant,
	refusalKey,
	servedOptions,
	serverFieldErrors,
	staticOptions,
	translatorOr,
	withSingleOptions,
} from './forms.js'

import '@utrecht/alert-css/dist/index.css'

/**
 * The page language, for the words of an extra option.
 *
 * @return {string} Such as 'nl' or 'en'.
 */
function pageLanguage() {
	return (
		(typeof document !== 'undefined' && document.documentElement?.lang)
		|| 'nl'
	).slice(0, 2)
}

/**
 * The document's full language tag, for a date in words; Dutch outside a browser.
 *
 * @return {string} Such as 'nl' or 'en-GB'.
 */
function documentLanguage() {
	return typeof document !== 'undefined' && document.documentElement
		? document.documentElement.lang || 'nl'
		: 'nl'
}

/**
 * A manifest-driven form (the Vue port of SchemaForm.jsx, which also replaces
 * ActionFieldsForm.jsx). It renders exactly the action's whitelisted `fields`,
 * shaped by `fieldConfigs` and `optionsProviders`: a static list, or a
 * collection fetched through the subject-scoped api, so a dropdown only offers
 * what the resident may already read. A file field is never in the create
 * body: the record is created first, then each file is uploaded into it.
 *
 * A failed check shows the error summary above the fields: its heading takes
 * focus and each line links to its field. A form that mixes required and
 * optional fields says first that a field without "niet verplicht" must be
 * filled in.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
 */
export default {
	name: 'SchemaForm',

	components: {
		ErrorSummary,
		FormHelp,
		FormProgress,
		ResumeDraftModal,
		ReviewList,
		SaveDraftModal,
		ActionFields,
		NumberedFieldset,
		SchemaField,
	},

	mixins: [stepFlow],

	props: {
		/** The normalised manifest action (`create`, `update`, or an endpoint action with `fields`). */
		action: { type: Object, required: true },
		/** The portal api: `createObject`, `uploadFieldFile`, `fetchOptions`. */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, default: null },
		/**
		 * The app that contributes the action (`contribution.app`). A
		 * normalised action carries no `appId`, and an endpoint action no
		 * `register`, so this is what keys its draft
		 * (endpoint-forward-draft-schema T5).
		 */
		app: { type: String, default: '' },
		/**
		 * Sends the body instead of creating a record, for an endpoint action
		 * (an attached action): `(body) => Promise<{ok, object, errors?}>`.
		 */
		send: { type: Function, default: null },
		/**
		 * Values the page gives and the resident is not asked for, by field:
		 * the open record a call to action carries into the action's
		 * `recordField` (case-actions-on-the-case-page).
		 */
		preset: { type: Object, default: () => ({}) },
		/**
		 * Values the form starts from and the resident may change, by field:
		 * the row's own values on an update (site-action-forms).
		 */
		initial: { type: Object, default: () => ({}) },
		/**
		 * Offer "Annuleren" where there is no step to go back to; the form
		 * emits `cancel` and its host decides where that leads.
		 */
		cancellable: { type: Boolean, default: false },
		/** The cancel button's own words; empty reads the shared "Cancel". */
		cancelLabel: { type: String, default: '' },
		/**
		 * Show the steps as the stepper alone: no "Stap 1 van 3" line and the
		 * step heading for screen readers only, where it still takes focus at
		 * a step change (board conduction/PtTicketNew).
		 */
		stepper: { type: Boolean, default: false },
		/** The portal's help details (`help` on the site), for "Hulp nodig?". */
		portalHelp: { type: Object, default: null },
		/**
		 * How the form is laid out: `steps` (default, the action's own steps),
		 * `one-page` (every step at once as numbered blocks) or `compact`
		 * (required questions, the rest behind "More details, optional").
		 * The Dutch `stappen` and `een-pagina` are read too.
		 */
		presentation: { type: String, default: 'steps' },
	},

	emits: ['submitted', 'cancel'],

	data() {
		const options = this.startOptions()
		return {
			values: withSingleOptions(this.action, this.emptyValues(), options),
			options,
			// nextcloud-vue's local condition check, loaded only when a field
			// declares a `visibleWhen`; until then such a field stays hidden.
			visibleWhenCheck: null,
			files: {},
			fileKey: 0,
			errors: {},
			error: '',
			done: '',
			submitting: false,
			pending: null,
			confirmed: null,
			draftId: '',
			askingToSave: false,
			pendingDraft: null,
			prefilled: [],
			// One key per opened form; every send of these answers carries it,
			// so a repeated send gets the first one's case (REQ-AFS-001).
			submissionKey: newSubmissionKey(),
			stillProcessing: false,
		}
	},

	computed: {
		/**
		 * The action's summary sentence from the answers so far, '' while an
		 * answer it names is missing (action-summary-sentence).
		 *
		 * @return {string}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-sum-up-the-answers-in-one-sentence
		 */
		summaryText() {
			// A date answer reads in the page's language ("vandaag",
			// "maandag 12 oktober").
			const locale =
				(typeof document !== 'undefined' && document.documentElement?.lang)
				|| 'nl'
			return summarySentence(
				this.action?.answerSummary || null,
				this.values,
				this.options,
				{ locale },
			)
		},

		/**
		 * Whether the sentence shows: on a one-page form, or on the review of
		 * a stepped one, once it is whole.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-sum-up-the-answers-in-one-sentence
		 */
		showsSummary() {
			return this.summaryText !== '' && (!this.hasSteps || this.onReview)
		},

		/**
		 * The retention the action declares for a saved draft, or 0 for none.
		 *
		 * @return {number} Days.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
		 */
		draftDays() {
			const days = this.action.draft && this.action.draft.retentionDays
			return Number.isInteger(days) && days > 0 ? days : 0
		},

		/**
		 * Whether "Opslaan en later verdergaan" shows: the action declares a
		 * draft, the form runs in steps and the api can keep one.
		 *
		 * @return {boolean} True to show the button.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
		 * @spec openspec/changes/archive/2026-11-29-resident-pages-live-round-3/specs/site-forms/spec.md#requirement-a-form-asks-for-a-draft-only-when-its-action-can-keep-one-req-rr3-005
		 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T4
		 */
		canSaveDraft() {
			// The server keeps a draft only of a create action that names its
			// register and schema; an endpoint action that declares `draft`
			// asked for one on every open and got a 404 (live round 3).
			// An endpoint action that declares `draftSchema` keeps its draft
			// there (endpoint-forward-draft-schema).
			const elsewhere = this.action.draftSchema || {}
			const draftable =
				(this.action.type === 'create'
					&& Boolean(this.action.register)
					&& Boolean(this.action.schema))
				|| (this.action.type !== 'create'
					&& Boolean(this.action.endpoint)
					&& Boolean(elsewhere.register)
					&& Boolean(elsewhere.schema))
			return (
				draftable
				&& this.draftDays > 0
				&& this.hasSteps
				&& !this.confirmed
				&& typeof this.api.saveDraft === 'function'
			)
		},

		/**
		 * The app part of the draft's key: the action's app, else the app that
		 * contributes it, else its register. The server finds the action
		 * under its contribution's app, so an endpoint action (no register)
		 * keyed 'portal' was never found and its draft never kept.
		 *
		 * @return {string} The app.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
		 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T5
		 */
		draftApp() {
			return String(
				this.action.appId || this.app || this.action.register || 'portal',
			)
		},

		translate() {
			return translatorOr(this.t)
		},

		/**
		 * The address of Mijn zaken, in this page's portal and addressing.
		 *
		 * @return {string} The href.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-forward-that-times-out-says-the-request-may-still-be-processing-req-afs-002
		 */
		/**
		 * The day a draft saved now is kept until, in words (REQ-FSR-001).
		 *
		 * @return {string}
		 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-saving-a-form-first-says-what-saving-does-req-fsr-001
		 */
		keptUntil() {
			const until = new Date(Date.now() + this.draftDays * 86400000)
			return retentionDate(until.toISOString(), this.pageLocale())
		},

		/**
		 * When the draft waiting to be resumed was last saved, in words.
		 *
		 * @return {string}
		 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-reopening-a-form-asks-before-it-continues-req-fsr-002
		 */
		pendingDraftMoment() {
			const at = this.pendingDraft && this.pendingDraft.updatedAt
			// The mijn words fill what the site catalogue lacks ("{date} at
			// {time}"), so the Dutch dialog reads "om 06.57 uur", not "at".
			const locale = this.pageLocale()
			return at
				? momentInWords(at, mijnTranslator(this.translate, locale), locale)
				: ''
		},

		/**
		 * The address of "Mijn zaken", for the still-processing notice.
		 *
		 * @return {string} The address.
		 *
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-and-mail-follow-the-forms-settings-req-fci-003
		 */
		myCasesHref() {
			return myCasesAddress()
		},

		fields() {
			return formFields(this.action)
		},

		/**
		 * The file input of an endpoint form, sent beside its fields; null
		 * for any other form, which uploads its file fields after the create.
		 *
		 * @return {object|null} The `files` declaration.
		 *
		 * @spec openspec/changes/an-endpoint-form-may-carry-files/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-form-may-carry-the-files-the-resident-adds
		 */
		fileSlot() {
			return this.send ? endpointFileSlot(this.action) : null
		},

		/**
		 * The file input's config: several files when the slot allows more
		 * than one, and its size limit in MB.
		 *
		 * @return {object} The config.
		 *
		 * @spec openspec/changes/an-endpoint-form-may-carry-files/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-form-may-carry-the-files-the-resident-adds
		 */
		fileSlotConfig() {
			const slot = this.fileSlot || {}
			return {
				multiple: (slot.max || 1) > 1,
				maxSizeMb: Math.round((slot.maxBytes || 10485760) / 1048576),
			}
		},

		/**
		 * Whether the form explains "(niet verplicht)": only when it mixes
		 * required and optional fields.
		 *
		 * @return {boolean} True to show the sentence.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-site-form-must-mark-the-fields-that-are-not-required-req-smf-001
		 */
		/**
		 * Whether the fields on screen hold something the resident's own
		 * account filled in, so the form says so and invites a correction.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-start-from-the-signed-in-residents-name-or-e-mail-address
		 */
		showsPrefill() {
			return (
				!this.onReview
				&& this.prefilled.some((field) => this.shownFields.includes(field))
			)
		},

		explainOptional() {
			return (
				!this.onReview
				&& explainsOptional(
					this.shownFields.map(
						(field) => this.configOf(field).required === true,
					),
				)
			)
		},

		/**
		 * The fields on screen: the step's shown fields, or every field of a
		 * one-page form.
		 *
		 * @return {string[]} The fields.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		shownFields() {
			if (!this.hasSteps) {
				// A field the action hides, or one the page already gave
				// (`preset`), is not asked; the step branch below does the same.
				return this.fields.filter(
					(field) => this.isShownField(field) && !(field in this.preset),
				)
			}
			return this.onReview
				? []
				: this.currentStep.fields.filter(
						(field) =>
							this.isShownField(field) && !(field in this.preset),
					)
		},

		/**
		 * The forward button's words: the current step's own `nextLabel`
		 * ("Verder naar bijlagen"), else "Next step".
		 *
		 * @return {string} The words.
		 *
		 * @spec openspec/changes/ticket-new-board/specs/site-forms/spec.md#requirement-a-step-may-name-its-forward-button
		 */
		nextStepLabel() {
			const own = this.currentStep && this.currentStep.nextLabel
			return typeof own === 'string' && own.trim() !== ''
				? own.trim()
				: this.translate('Next step')
		},

		/**
		 * The steps the server sent with the action.
		 *
		 * @return {Array<object>|undefined} The steps.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
		 */
		rawSteps() {
			// Only the steps presentation walks the steps; the other two draw
			// every question on one page.
			return this.presentationMode === 'steps' ? this.action.steps : undefined
		},

		/**
		 * @return {'steps'|'one-page'|'compact'} The presentation in use.
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
		 */
		presentationMode() {
			return formPresentation(this.presentation)
		},

		/**
		 * @return {Array<{number: number, legend: string, fields: string[]}>} The numbered blocks of a one-page form.
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
		 */
		pageBlocks() {
			return numberedBlocks({
				steps: this.action.steps,
				fields: this.shownFields,
				otherTitle: this.translate('Other questions'),
			})
		},

		/**
		 * @return {{required: string[], optional: string[]}} The fields of a compact form, in two parts.
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
		 */
		compactParts() {
			return splitOptional(
				this.shownFields,
				(field) => this.configOf(field).required === true,
			)
		},

		/**
		 * @return {boolean} Whether an optional field holds an error, so the disclosure opens on it.
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
		 */
		optionalHasError() {
			return this.compactParts.optional.some(
				(field) => (this.errors[field] || '') !== '',
			)
		},

		/**
		 * The titles of the loose step and of an undeclared review.
		 *
		 * @return {{other: string, review: string}} The titles.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
		 */
		stepTitles() {
			return {
				other: this.translate('Other questions'),
				review: this.translate('Check and send'),
			}
		},

		/**
		 * "Stap 2 van 4: periode en documenten".
		 *
		 * @return {string} The heading.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		stepHeadingText() {
			return stepHeading(
				this.translate('Step {n} of {m}: {title}'),
				this.stepIndex + 1,
				this.flow.length,
				this.currentStep.title,
			)
		},

		/**
		 * The review: per step with shown fields, each answer under its question.
		 *
		 * @return {Array<object>} The sections.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
		 */
		reviewSections() {
			return this.flow
				.map((step, index) => ({
					index,
					title: step.title,
					rows: step.fields
						.filter((field) => this.isShownField(field))
						.map((field) => ({
							field,
							label: this.labelOf(field),
							value: this.answerText(field),
						})),
				}))
				.filter((section) => section.rows.length > 0)
		},

		/**
		 * The error summary's lines, in field order, each linked to its input.
		 *
		 * @return {Array<{field: string, target: string, message: string}>} The lines.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
		 */
		summary() {
			return summaryEntries(this.fields, this.errors, (field) =>
				this.inputId(field),
			)
		},

		/**
		 * The row action this create runs on the record it wrote, or null
		 * (create-action-follow-up).
		 *
		 * @return {object|null}
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-whose-create-has-a-follow-up-offers-a-second-button-that-only-saves
		 */
		followUp() {
			return this.send ? null : followUpOf(this.action)
		},

		/**
		 * Whether the second button, which saves without the follow-up, shows:
		 * where the form sends, so on a one-page form or on the review.
		 *
		 * @return {boolean}
		 */
		offersSkip() {
			return this.followUp !== null && (!this.hasSteps || this.onReview)
		},

		/**
		 * The "save for later" button's words: the action's own `draftLabel`
		 * (already in the reader's language), else portaliq's.
		 *
		 * @return {string} The words.
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-name-its-save-for-later-button
		 */
		draftLabel() {
			const own =
				typeof this.action.draftLabel === 'string'
					? this.action.draftLabel.trim()
					: ''
			return own || this.translate('Save and continue later')
		},

		submitLabel() {
			const chosen = this.chosenTime
			if (chosen !== '' && typeof this.action.choiceSubmitLabel === 'string') {
				return this.action.choiceSubmitLabel.split('{choice}').join(chosen)
			}
			return (
				this.action.submitLabel
				|| this.action.label
				|| this.translate('Save')
			)
		},

		/**
		 * The time chosen in the form's time question, in words ("Dinsdag
		 * 16:30 uur"); '' while none is chosen.
		 *
		 * @return {string}
		 * @spec openspec/changes/archive/2026-12-04-the-chosen-time-names-the-button/tasks.md#t1
		 */
		chosenTime() {
			const field = this.fields.find(
				(f) => this.configOf(f).widget === 'timeChoices',
			)
			if (!field || !this.values[field]) {
				return ''
			}
			const locale =
				(typeof document !== 'undefined' && document.documentElement?.lang)
				|| 'nl'
			return chosenTimeWords(this.options[field], this.values[field], locale)
		},
	},

	watch: {
		/**
		 * Open the compact form's disclosure when one of its fields gets an
		 * error; never close it, so clearing an error leaves it as the reader has it.
		 *
		 * @param {boolean} hasError Whether an optional field holds an error.
		 * @return {void}
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-site-form-may-be-presented-in-steps-on-one-page-or-compact
		 */
		optionalHasError(hasError) {
			const details = this.$refs.moreDetails
			if (hasError && details) {
				details.open = true
			}
		},

		/**
		 * A field that takes its options from the row another field chose
		 * follows that choice; an answer the new row does not offer is cleared.
		 *
		 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
		 */
		values: {
			deep: true,
			/**
			 * Re-read the dependent fields' options after any answer changes.
			 *
			 * @return {void}
			 *
			 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
			 */
			handler() {
				this.followChosenRows()
			},
		},

		'action.id': function () {
			this.options = this.startOptions()
			this.values = this.startValues()
			this.loadOptions()
			this.prefillFromProfile()
		},
	},

	/**
	 * Load the options, then open a saved draft when the action keeps one.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-save-and-resume-must-sit-in-the-step-navigation-req-smf-012
	 */
	mounted() {
		this.loadVisibleWhenCheck()
		this.loadOptions()
		// After the draft, so a saved answer is never replaced.
		this.resumeDraft().then(() => this.prefillFromProfile())
	},

	methods: {
		/**
		 * Whether a value is a plain object, such as an action's `help`.
		 *
		 * @param {unknown} value The value.
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-11-25-help-texts-and-form-help/specs/site-help-texts/spec.md#requirement-a-form-offers-help-without-losing-the-answers-req-htf-001
		 */
		isPlainObject(value) {
			return (
				Boolean(value) && typeof value === 'object' && !Array.isArray(value)
			)
		},

		/**
		 * The options a form starts with: the action's own, then those the
		 * server filled in from a collection the subject reads.
		 *
		 * @return {Record<string, Array<{value: string, label: string}>>} Options per field.
		 *
		 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
		 */
		startOptions() {
			return {
				...staticOptions(this.action),
				...servedOptions(this.action, { language: pageLanguage() }),
			}
		},

		/**
		 * One empty string per whitelisted field, or the value the page gives
		 * for it (`preset`), or the value the form starts from (`initial`).
		 *
		 * @return {Record<string, string>} The values.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
		 * @spec openspec/specs/site-forms/spec.md#requirement-an-update-row-action-that-needs-input-must-open-its-form-on-the-row
		 */
		emptyValues() {
			const values = {}
			for (const field of formFields(this.action)) {
				values[field] =
					field in this.preset ? String(this.preset[field]) : ''
				const start = this.initial[field]
				if (
					!(field in this.preset)
					&& start !== undefined
					&& start !== null
					&& typeof start !== 'object'
				) {
					values[field] = String(start)
				}
			}
			return values
		},

		/**
		 * The values a fresh form starts from: empty, except a required select
		 * with exactly one option, which starts on that option.
		 *
		 * @return {Record<string, string>} The values.
		 */
		startValues() {
			return withSingleOptions(this.action, this.emptyValues(), this.options)
		},

		/**
		 * Fetch every `collection` provider's options.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-schema-form-must-render-only-whitelisted-fields-req-srp-022
		 */
		async loadOptions() {
			const actionId = this.action.id
			await Promise.all(
				collectionProviders(this.action).map(async ([field, provider]) => {
					const fetched = await this.api.fetchOptions(provider)
					if (this.action.id === actionId) {
						this.options = {
							...this.options,
							[field]: Array.isArray(fetched) ? fetched : [],
						}
						this.values = withSingleOptions(
							this.action,
							this.values,
							this.options,
						)
					}
				}),
			)
		},

		inputId(field) {
			return `f-${this.action.id}-${field}`
		},

		/**
		 * The label a field shows: its `labelWhen` label while the answers meet
		 * that condition, else its own.
		 *
		 * @param {string} field The field.
		 * @return {string} The label.
		 *
		 * @spec openspec/changes/action-field-label-when/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-another-label-while-another-answer-holds
		 */
		labelOf(field) {
			return (
				labelVariant(this.configOf(field).labelWhen, this.values)
				?? fieldLabel(this.action, field)
			)
		},

		configOf(field) {
			return fieldConfig(this.action, field)
		},

		inputOf(field) {
			return fieldInput(this.action, field, this.options[field])
		},

		/**
		 * Keep the files picked for one file field.
		 *
		 * @param {string} field The file field.
		 * @param {FileList|null} picked The picked files.
		 */
		pick(field, picked) {
			this.files = { ...this.files, [field]: Array.from(picked || []) }
		},

		/**
		 * Whether a field shows: not declared `visible: false`, and not the
		 * last day of a range question.
		 *
		 * @param {string} field The field.
		 * @return {boolean} True when it shows.
		 *
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
		 */
		isShownField(field) {
			// A range's last day is asked in its first day's question (REQ-SDR-001).
			// A field with a `visibleWhen` shows once the other answers meet it.
			const config = this.configOf(field)
			return (
				config.visible !== false
				&& !isRangeEnd(this.action, field)
				&& (!config.visibleWhen
					|| (this.visibleWhenCheck !== null
						&& this.visibleWhenCheck(config.visibleWhen, this.values)))
			)
		},

		/**
		 * Give each field that `dependsOn` another the options of the chosen
		 * row, and clear its answer when that row does not offer it.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
		 */
		followChosenRows() {
			const served = servedOptions(this.action, {
				values: this.values,
				language: pageLanguage(),
			})
			for (const [field, list] of Object.entries(served)) {
				if (!this.configOf(field).optionsByRow) {
					continue
				}
				if (JSON.stringify(this.options[field]) !== JSON.stringify(list)) {
					this.options = { ...this.options, [field]: list }
				}
				const answer = this.values[field]
				if (answer && !list.some((option) => option.value === answer)) {
					this.values = { ...this.values, [field]: '' }
				}
			}
		},

		/**
		 * Load the condition check when a field of the action declares a
		 * `visibleWhen`, so a form without one never pulls it in.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-show-only-when-another-answer-holds
		 */
		async loadVisibleWhenCheck() {
			const configs = Object.values(
				(this.action && this.action.fieldConfigs) || {},
			)
			if (!configs.some((config) => config && config.visibleWhen)) {
				return
			}
			const { evaluateVisibleWhenLocal } =
				await import('@conduction/nextcloud-vue/src/utils/visibleWhen.js')
			this.visibleWhenCheck = evaluateVisibleWhenLocal
		},

		/**
		 * The answers without those of fields a `visibleWhen` hides, so a
		 * question the resident no longer sees is not sent.
		 *
		 * @return {object} The answers to send.
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-show-only-when-another-answer-holds
		 */
		shownValues() {
			const values = { ...this.values }
			for (const field of Object.keys(values)) {
				if (this.configOf(field).visibleWhen && !this.isShownField(field)) {
					delete values[field]
				}
			}
			return values
		},

		/**
		 * The errors of some fields, for one step's check.
		 *
		 * @param {string[]} fields The fields.
		 * @return {Record<string, string>} The errors.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		checkFields(fields) {
			const all = fieldErrors(this.action, this.values, this.files, this.t)
			return Object.fromEntries(
				Object.entries(all).filter(([field]) => fields.includes(field)),
			)
		},

		/**
		 * An answer as the review shows it: the option's label, the file
		 * names, a date in words, or the text.
		 *
		 * @param {string} field The field.
		 * @return {string} The answer.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
		 */
		answerText(field) {
			// A range question reads its first and its last day (REQ-SDR-001).
			return rangeAnswer(this.configOf(field), this.values, {
				first: field,
				textOf: (one) => this.oneAnswerText(one),
				until: this.translate('until'),
			})
		},

		/**
		 * One field's answer as the review shows it.
		 *
		 * @param {string} field The field.
		 * @return {string} The answer.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
		 */
		oneAnswerText(field) {
			const input = this.inputOf(field)
			if (input === 'file') {
				return (this.files[field] || []).map((file) => file.name).join(', ')
			}
			const value = String(this.values[field] ?? '')
			if (input === 'select') {
				const option = (this.options[field] || []).find(
					(entry) => String(entry.value) === value,
				)
				return option ? String(option.label) : value
			}
			if (input === 'date') {
				return dayInWords(value, documentLanguage()) ?? value
			}
			return value
		},

		/**
		 * The form's submit: "Volgende stap" on a step, sending on the review
		 * or on a one-page form.
		 *
		 * @return {Promise<void>|void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		onSubmit() {
			if (this.hasSteps && !this.onReview) {
				return this.nextStep()
			}
			return this.submit()
		},

		/**
		 * The second button: save the record without its follow-up
		 * (create-action-follow-up).
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-whose-create-has-a-follow-up-offers-a-second-button-that-only-saves
		 */
		saveOnly() {
			return this.submit({ followUp: false })
		},

		/**
		 * The page's language, for dates.
		 *
		 * @return {string} The language code.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
		 */
		pageLocale() {
			return (
				(typeof document !== 'undefined' && document.documentElement?.lang)
				|| 'nl'
			)
		},

		/**
		 * Keep the answers so far as a draft of the record itself: the
		 * destination object in status draft, which the app does not treat
		 * as received until it is sent (decision 180). A missing required
		 * answer is fine; a wrong value is refused on its field. Picked files
		 * are uploaded into the draft, so they are kept too.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
		 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
		 */
		async saveDraft() {
			this.error = ''
			this.done = ''
			const kept = await this.api.saveDraft(this.draftApp, this.action.id, {
				answers: { ...this.values },
				step: this.currentStep ? this.currentStep.id : '',
			})
			if (!kept || kept.saved === false) {
				const refused = serverFieldErrors(
					this.action,
					kept && kept.errors,
					this.t,
				)
				if (Object.keys(refused).length > 0) {
					this.showErrors(refused)
					return
				}
				this.error = this.translate('Your answers could not be saved.')
				return
			}
			this.errors = {}
			this.draftId = String(kept.id || '')
			if (this.draftId !== '' && Object.keys(this.files).length > 0) {
				this.submitting = true
				const { failed } = await uploadFiles(
					this.api,
					this.action,
					this.draftId,
					this.files,
				)
				this.submitting = false
				// An attached file lives on the draft now; only a failed one is picked again.
				this.files = {}
				this.fileKey++
				if (failed.length > 0) {
					this.reportFailed(this.draftId, failed)
					return
				}
			}
			this.done = this.translate(
				'Your answers are saved until {date}. You can continue later.',
				{
					date: retentionDate(kept.expiresAt, this.pageLocale()),
				},
			)
		},

		/**
		 * Open a saved draft: its answers back in the fields, on the first step
		 * with a missing required answer, else on the review.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-save-and-resume-must-sit-in-the-step-navigation-req-smf-012
		 */
		/**
		 * Start the fields that declare `prefill` from the signed-in
		 * resident's own name or e-mail address; a field that has a value
		 * keeps it. Without a session, or without the call, nothing changes.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-start-from-the-signed-in-residents-name-or-e-mail-address
		 */
		async prefillFromProfile() {
			if (
				prefillFields(this.action).length === 0
				|| typeof this.api.getDetails !== 'function'
			) {
				return
			}
			const actionId = this.action.id
			const profile = await this.api.getDetails().catch(() => null)
			if (this.action.id === actionId) {
				const before = this.values
				this.values = withProfile(before, this.action, profile)
				this.prefilled = filledFields(before, this.values, this.action)
			}
		},

		async resumeDraft() {
			if (!this.canSaveDraft || typeof this.api.getDraft !== 'function') {
				return
			}
			const draft = await this.api.getDraft(this.draftApp, this.action.id)
			if (!draft || typeof draft.answers !== 'object') {
				return
			}
			this.pendingDraft = draft
		},

		/**
		 * Continue with the saved answers: they go back in the fields, on the
		 * first step with a missing required answer, else on the review.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-reopening-a-form-asks-before-it-continues-req-fsr-002
		 */
		continueDraft() {
			const draft = this.pendingDraft
			this.pendingDraft = null
			if (!draft) {
				return
			}
			this.draftId = String(draft.id || '')
			const values = { ...this.values }
			for (const field of this.fields) {
				if (field in draft.answers && !(field in this.preset)) {
					values[field] = draft.answers[field]
				}
			}
			this.values = values
			this.stepIndex = landingStep(
				this.flow,
				(fields) => this.checkFields(fields),
				(field) => this.isShownField(field),
			)
			this.done = this.translate(
				'Your answers are saved until {date}. You can continue later.',
				{ date: retentionDate(draft.expiresAt, this.pageLocale()) },
			)
		},

		/**
		 * Start again: discard the saved draft and keep the fields empty.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-reopening-a-form-asks-before-it-continues-req-fsr-002
		 */
		async startAgain() {
			this.submitting = true
			if (typeof this.api.discardDraft === 'function') {
				await this.api.discardDraft(this.draftApp, this.action.id)
			}
			this.submitting = false
			this.pendingDraft = null
			this.draftId = ''
		},

		/**
		 * "Opslaan en stoppen": save the draft, then leave the form the way
		 * cancelling does; Mijn zaken lists it as an unfinished form. A refused
		 * save keeps the resident here with the refusal shown.
		 *
		 * @return {Promise<void>}
		 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-saving-a-form-first-says-what-saving-does-req-fsr-001
		 */
		async saveAndStop() {
			await this.saveDraft()
			this.askingToSave = false
			if (this.error === '' && Object.keys(this.errors).length === 0) {
				this.$emit('cancel')
			}
		},

		/**
		 * "Stoppen zonder opslaan": leave the form the way cancelling does,
		 * keeping nothing new.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-24-form-save-and-resume-dialogs/specs/site-forms/spec.md#requirement-saving-a-form-first-says-what-saving-does-req-fsr-001
		 */
		leaveForm() {
			this.askingToSave = false
			this.$emit('cancel')
		},

		/**
		 * Move focus to the error summary's heading.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
		 */
		focusSummary() {
			if (this.$refs.summary) {
				this.$refs.summary.focus()
			}
		},

		/**
		 * Report files that did not attach, or clear the report.
		 *
		 * @param {string} id The saved record's id.
		 * @param {Array<{field: string, file: File}>} failed The files that did not attach.
		 */
		reportFailed(id, failed) {
			if (failed.length === 0) {
				this.pending = null
				return
			}
			this.pending = { id, failed }
			this.error = this.translate(
				'Saved, but these files were not attached: {files}',
				{ files: failed.map((f) => f.file.name).join(', ') },
			)
		},

		/**
		 * Try the files that did not attach again, against the same record.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-file-field-must-upload-after-the-record-exists-req-srp-023
		 */
		async retryFailed() {
			if (this.pending === null) {
				return
			}
			const byField = {}
			for (const { field, file } of this.pending.failed) {
				byField[field] = [...(byField[field] || []), file]
			}
			this.error = ''
			this.submitting = true
			const { failed } = await uploadFiles(
				this.api,
				this.action,
				this.pending.id,
				byField,
			)
			this.submitting = false
			this.reportFailed(this.pending.id, failed)
			if (failed.length === 0) {
				this.done = this.translate('All files are attached.')
			}
		},

		/**
		 * Check, create the record, then upload its files and run the
		 * create's follow-up (create-action-follow-up).
		 *
		 * @param {object} [options] How to send.
		 * @param {boolean} [options.followUp] Run the create's follow-up; false for the second button.
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-file-field-must-upload-after-the-record-exists-req-srp-023
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-forward-that-times-out-says-the-request-may-still-be-processing-req-afs-002
		 */
		async submit({ followUp = true } = {}) {
			this.error = ''
			this.done = ''
			this.stillProcessing = false
			const wrong = this.checkFields(
				this.fields.filter((field) => this.isShownField(field)),
			)
			if (Object.keys(wrong).length > 0) {
				this.showErrors(wrong)
				return
			}
			this.errors = {}
			const slotRefused = this.fileSlot
				? fileSlotRefusal(this.fileSlot, this.files[this.fileSlot.field])
				: null
			if (slotRefused) {
				this.error = this.translate(slotRefused.key, slotRefused.vars)
				return
			}
			const tooLarge = oversizedFiles(this.action, this.files)
			if (tooLarge.length > 0) {
				this.error = this.translate('These files are too large: {files}', {
					files: tooLarge.join(', '),
				})
				return
			}

			this.submitting = true
			const body = formBody(this.action, this.shownValues(), this.options)
			const result = this.send
				? await this.sendBody(body)
				: await submitWithFiles(this.api, this.action, body, this.files)
			this.submitting = false
			if (!result.ok) {
				// A refusal that names fields (a required field left empty)
				// lands in the summary, on its step; anything else in words.
				// A value the server refused (`invalid`, site-action-forms) gets
				// plain words on its field too.
				const refused = {
					...invalidFieldErrors(this.action, result.invalid, this.t),
					...serverFieldErrors(this.action, result.errors, this.t),
				}
				if (Object.keys(refused).length > 0) {
					this.showErrors(refused)
					return
				}
				// Too slow is not failed: the request may still be made.
				if (mayStillBeProcessing(result)) {
					this.stillProcessing = true
					return
				}
				this.error = this.translate(refusalKey(result.status || 0))
				return
			}

			// Sent: the next answers on this form are a new submission.
			this.submissionKey = newSubmissionKey()

			// The sentence as it stood when sent, read before the answers are
			// cleared: read after, the confirmation lost it.
			const sentence = this.summaryText

			// A saved draft was the record itself: the server sent it, so there is nothing left to delete.
			this.draftId = ''
			this.values = this.startValues()
			this.files = {}
			this.fileKey++
			this.stepIndex = 0
			this.reportFailed(result.id, result.failed)
			// The submit button runs the create's follow-up on the new record;
			// the second button left it out (create-action-follow-up).
			const followed =
				followUp && this.followUp !== null && result.failed.length === 0
					? await this.followUpOn(result.id)
					: true
			this.$emit('submitted', result.object, this.action)
			if (!followed) {
				return
			}
			if (this.action.confirmation && result.failed.length === 0) {
				this.confirm(result.object, sentence)
				return
			}
			if (result.failed.length === 0) {
				this.done = this.action.successMessage || this.translate('Saved.')
			}
		},

		/**
		 * Run the follow-up on the record just written. When it does not go
		 * through, the record stays as the create wrote it and the form says
		 * so (create-action-follow-up).
		 *
		 * @param {string} id The new record's id.
		 * @return {Promise<boolean>} Whether it went through.
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-form-whose-create-has-a-follow-up-runs-it-on-the-record-it-wrote
		 */
		async followUpOn(id) {
			this.submitting = true
			const outcome = await runFollowUp(this.api, this.action, id)
			this.submitting = false
			if (!outcome.ok) {
				this.error = this.translate(
					'Saved, but the next step did not go through. You can take it from the list.',
				)
			}
			return outcome.ok
		},

		/**
		 * Send the body through the endpoint sender, in the same result shape
		 * as a create.
		 *
		 * @param {object} body The body.
		 * @return {Promise<{ok: boolean, status: number, object: object|null, id: string, failed: Array, errors: object, invalid: object}>} The result.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
		 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-repeated-submission-carries-the-same-key-req-afs-001
		 */
		async sendBody(body) {
			const options = { submissionKey: this.submissionKey }
			// The picked files of an endpoint form go beside its fields
			// (an-endpoint-form-may-carry-files).
			const picked = this.fileSlot ? this.files[this.fileSlot.field] || [] : []
			if (picked.length > 0) {
				options.upload = { field: this.fileSlot.field, files: picked }
			}
			const answer = (await this.send(body, options)) || {}
			return {
				ok: answer.ok === true,
				status: answer.status || 0,
				object: answer.object || null,
				id: '',
				failed: [],
				errors: answer.errors || {},
				invalid: answer.invalid || {},
			}
		},

		/**
		 * Replace the form with the action's confirmation, its placeholders
		 * filled from the answer, and put focus on its heading.
		 *
		 * @param {object|null} answer What the app answered.
		 * @param {string} sentence The answers in one sentence as sent.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-word-its-own-confirmation-req-smf-022
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-sum-up-the-answers-in-one-sentence
		 */
		confirm(answer, sentence = this.summaryText) {
			this.confirmed = {
				// The sentence as it stood when the resident sent it.
				summary: sentence,
				body: confirmationText(this.action.confirmation.body, answer),
				next: confirmationText(this.action.confirmation.next, answer),
			}
			this.$nextTick(() => {
				if (this.$refs.confirmationHeading) {
					this.$refs.confirmationHeading.focus()
				}
			})
		},
	},
}
</script>

<style scoped>
.pq-schema-form__step-heading--hidden {
	block-size: 1px;
	clip-path: inset(50%);
	inline-size: 1px;
	overflow: hidden;
	position: absolute;
	white-space: nowrap;
}

.pq-schema-form {
	display: block;
	margin-block: var(--utrecht-space-block-md, 1rem);
}

/* "Hulp nodig?" at the end of the line above the form. */
.pq-schema-form__help {
	display: flex;
	justify-content: flex-end;
	margin-block-end: var(--utrecht-space-block-sm, 0.75rem);
}

.pq-schema-form__buttons {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	margin-block-start: var(--utrecht-space-block-md, 1rem);
}

/* A form in steps ends on a rule: the way back (or out) at the start, the
   way forward at the end. */
.pq-schema-form__buttons--steps {
	border-block-start: 1px solid
		var(--nldesign-color-border, var(--utrecht-color-grey-80, currentcolor));
	margin-block-start: var(--utrecht-space-block-xl, 2rem);
	padding-block-start: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-schema-form__follow-up-note {
	margin-block-start: var(--utrecht-space-block-sm, 0.5rem);
}

.pq-schema-form__buttons--steps .pq-schema-form__forward {
	margin-inline-start: auto;
}

.pq-schema-form__chevron {
	block-size: 1em;
	flex: none;
	inline-size: 1em;
}

.pq-schema-form__prefilled {
	border: var(--nldesign-website-notice-border-width, 1px) solid
		var(--nldesign-website-notice-border-color, #b9cbe2);
	border-radius: var(--nldesign-website-border-radius, 4px);
	margin-block-end: var(--utrecht-space-block-md, 1rem);
}

.pq-schema-form__prefilled-title {
	font-weight: var(--utrecht-typography-weight-scale-bold, 600);
}

/* PtForm compact: the optional questions behind one disclosure. */
.pq-schema-form__more {
	margin-block: var(--utrecht-space-block-md, 16px);
}

.pq-schema-form__more-summary {
	cursor: pointer;
	min-block-size: 24px;
	color: var(--utrecht-link-color, LinkText);
}

.pq-schema-form__note {
	border: var(--nldesign-website-notice-border-width, 1px) solid
		var(--nldesign-website-notice-border-color, #b9cbe2);
	border-radius: var(--nldesign-website-border-radius, 4px);
	margin-block-start: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-schema-form__note-title {
	font-weight: var(--utrecht-typography-weight-scale-bold, 600);
}

.pq-schema-form__note-items {
	margin-block: 0;
	padding-inline-start: var(--utrecht-space-inline-lg, 1.5rem);
}

.pq-schema-form__intro {
	margin-block-end: var(--utrecht-space-block-md, 1rem);
}

.pq-schema-form__error {
	color: var(--utrecht-form-field-error-message-color, inherit);
	font-weight: var(--utrecht-typography-weight-scale-bold, bold);
}

.pq-schema-form__summary {
	margin-block-start: var(--utrecht-space-block-md, 1rem);
	padding: 1rem 1.25rem;
	border: 1px solid
		var(--nldesign-color-border, var(--utrecht-color-grey-80, currentcolor));
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
	background: var(--nldesign-color-primary-light, transparent);
}

.pq-schema-form__summary-label {
	margin: 0 0 0.25rem;
	color: var(
		--nldesign-color-primary-hover,
		var(--utrecht-document-color, CanvasText)
	);
	font-size: 0.8125rem;
	font-weight: 700;
	letter-spacing: 0.06em;
	text-transform: uppercase;
}

.pq-schema-form__summary-text {
	margin: 0;
}

.pq-schema-form__done:empty {
	display: none;
}
</style>
