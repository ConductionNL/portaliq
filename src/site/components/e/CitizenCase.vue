<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The citizen's own case (what-the-citizen-may-write-on-their-own-case,
	cases-documents-on-the-case, case-actions-withdraw-screen), ported from
	the React portal's CitizenCase.jsx. Also the `citizenCase` block inside
	slice b's contribution page: import it from src/site/components/e/index.js.

	Nothing on this screen decides what may be changed. The server answers with
	a writable set resolved from the case type, and this renders it: an open
	field is an input, a closed field is text with the sentence that says why.
	Documents are grouped decision first, then the organisation's documents,
	then what the citizen sent; each opens through the case route. A case
	listed under a mandate is read under that mandate.
-->
<template>
	<!-- With `display: outcome` this block is the ended case's outcome and
	     nothing else, so a contributed case page can place it above its own
	     steps block as board CaseCompleted draws it (case-outcome-block).
	     A running case shows here only what it still needs from the
	     resident; a case still loading or one that is not the resident's
	     renders nothing here: the page's other blocks say it. -->
	<template v-if="outcomeOnly">
		<!-- On a page that splits the case into blocks, this block sits above
		     the steps, where board Zaak draws what the case still needs from
		     the resident (case-page-tasks-decision-dates-and-next-step T08). -->
		<CaseTasksBanner
			v-if="data"
			:text="bannerText"
			:tasks="openTasks"
			:failed="tasksFailed"
			:failedText="t('Your tasks could not be loaded.')"
			:hrefOf="taskHref"
			@open="openTask" />
		<!-- The step's button (portalStatusActions): a page split into blocks
		     draws its steps from the steps provider, which knows no buttons,
		     so the button stands here with what the case needs from the
		     resident (case-page-tasks-decision-dates-and-next-step T08). -->
		<p
			v-if="data && !outcome && nextStep.button && !stepsOnPage"
			class="utrecht-paragraph pq-case-next-action-row">
			<button
				type="button"
				class="utrecht-button utrecht-button--primary-action pq-case-next-action"
				data-testid="case-next-action"
				@click="onNextAction(nextStep.button)">
				{{ nextStep.button.label }}
			</button>
		</p>
		<div
			v-if="outcome"
			class="pq-case-outcome pq-case-outcome--block"
			data-testid="case-outcome">
			<h3 class="utrecht-heading-3">
				{{ t('Outcome') }}
			</h3>
			<p
				class="utrecht-paragraph pq-case-outcome-label"
				data-testid="case-outcome-label">
				<strong>{{ outcome.label }}</strong>
			</p>
			<p
				v-if="outcome.description"
				class="utrecht-paragraph"
				data-testid="case-outcome-description">
				{{ outcome.description }}
			</p>
		</div>
	</template>
	<template v-else-if="!caseId">
		<!-- Under a detail card on the same collection, the card says it. -->
		<p v-if="!quietWhenEmpty" class="utrecht-paragraph pq-empty">
			<em>{{ t('Select a case.') }}</em>
		</p>
	</template>
	<p
		v-else-if="loading"
		class="utrecht-paragraph"
		role="status"
		data-testid="case-loading">
		{{ t('Loading…') }}
	</p>
	<p
		v-else-if="!data"
		class="utrecht-paragraph pq-e-error"
		role="alert"
		data-testid="case-unavailable">
		{{ t('This case is not yours.') }}
	</p>
	<section
		v-else
		class="pq-citizen-case"
		:class="{ 'pq-citizen-case--actions': actionsOnly }"
		data-testid="citizen-case">
		<!-- With `display: actions` the status and the documents are other
		     blocks' (zuiddrecht-resident-pages-match-the-boards): this screen
		     keeps the closed window sentence as a notice, the fields, save
		     and withdraw. -->
		<!-- The questions the case app asks on this case, each answered
		     here through the row forward (woo-dossier-in-my-cases REQ-WDM-001).
		     The portal keeps no term state and never says the term runs again. -->
		<!-- A page split into blocks keeps them in the case screen at the
		     bottom (`display: actions`): answering is something the resident
		     does (case-page-tasks-decision-dates-and-next-step T08). -->
		<p
			v-if="questionNotice"
			class="utrecht-paragraph pq-case-question__notice"
			role="status"
			data-testid="case-question-notice">
			{{ questionNotice }}
		</p>
		<template v-if="questions.length > 0">
			<div
				v-for="question in questions"
				:key="question.id"
				class="utrecht-alert utrecht-alert--warning pq-case-question"
				:data-question-id="question.id"
				tabindex="-1"
				data-testid="case-question">
				<p class="utrecht-paragraph pq-case-question__summary">
					{{ question.summary }}
				</p>
				<p
					v-if="question.hersteltermijn"
					class="utrecht-paragraph pq-case-question__term"
					data-testid="case-question-term">
					{{
						t('Please answer before {date}', {
							date: questionTerm(question),
						})
					}}
				</p>
				<p
					v-if="questionStates[question.id] === 'sent'"
					class="utrecht-paragraph"
					role="status"
					data-testid="case-question-sent">
					{{ t('We have your answer. The handler is looking at it.') }}
				</p>
				<form
					v-else
					class="pq-case-question__form"
					data-testid="case-question-form"
					@submit.prevent="sendAnswer(question)">
					<div
						v-for="field in questionFieldsOf(question)"
						:key="field.name"
						class="utrecht-form-field">
						<label
							class="utrecht-form-label"
							:for="questionInputId(question, field)"
							>{{ field.label }}</label
						>
						<textarea
							:id="questionInputId(question, field)"
							class="utrecht-textarea"
							:name="field.name"
							:maxlength="field.maxLength || undefined"
							:required="field.required"
							:value="questionValue(question, field)"
							:data-testid="`case-question-input-${field.name}`"
							@input="
								setQuestionValue(
									question,
									field,
									$event.target.value,
								)
							" />
					</div>
					<div
						v-if="question.action.files && question.action.files.field"
						class="utrecht-form-field">
						<label
							class="utrecht-form-label"
							:for="questionInputId(question, { name: 'files' })"
							>{{ t('Add documents') }}</label
						>
						<input
							:id="questionInputId(question, { name: 'files' })"
							type="file"
							multiple
							data-testid="case-question-files"
							@change="
								setQuestionFiles(question, $event.target.files)
							" />
					</div>
					<p
						v-if="questionStates[question.id] === 'failed'"
						class="utrecht-paragraph pq-case-question__error"
						role="alert"
						data-testid="case-question-failed">
						{{ t('Your answer could not be sent. Please try again.') }}
					</p>
					<button
						type="submit"
						class="utrecht-button utrecht-button--primary-action"
						:disabled="questionBusy === question.id"
						data-testid="case-question-send">
						{{ question.action.submitLabel || t('Send answer') }}
					</button>
				</form>
			</div>
		</template>
		<!-- What the case still needs from the resident
		     (case-page-tasks-decision-dates-and-next-step). A failed read says
		     so; it never reads as "nothing to do". -->
		<CaseTasksBanner
			v-if="!actionsOnly"
			:text="bannerText"
			:tasks="openTasks"
			:failed="tasksFailed"
			:failedText="t('Your tasks could not be loaded.')"
			:hrefOf="taskHref"
			@open="openTask" />

		<div
			v-if="!actionsOnly && outcome"
			class="pq-case-outcome"
			data-testid="case-outcome">
			<h3 class="utrecht-heading-3">
				{{ t('Outcome') }}
			</h3>
			<p
				class="utrecht-paragraph pq-case-outcome-label"
				data-testid="case-outcome-label">
				<strong>{{ outcome.label }}</strong>
			</p>
			<p
				v-if="outcome.description"
				class="utrecht-paragraph"
				data-testid="case-outcome-description">
				{{ outcome.description }}
			</p>
		</div>

		<div
			v-if="!actionsOnly && writableSet.status && writableSet.status.label"
			class="pq-case-status"
			data-testid="case-status">
			<h3 class="utrecht-heading-3">
				{{ writableSet.status.label }}
			</h3>
			<p v-if="writableSet.status.description" class="utrecht-paragraph">
				{{ writableSet.status.description }}
			</p>
			<button
				v-if="nextStep.button"
				type="button"
				class="utrecht-button utrecht-button--primary-action pq-case-next-action"
				data-testid="case-next-action"
				@click="onNextAction(nextStep.button)">
				{{ nextStep.button.label }}
			</button>
			<p
				v-if="nextStep.next"
				class="utrecht-paragraph pq-case-next-step"
				data-testid="case-next-step">
				{{ t('Next step: {step}', { step: nextStep.next }) }}
			</p>
		</div>

		<p
			v-if="!actionsOnly && resultLink"
			class="utrecht-paragraph pq-case-result"
			data-testid="case-result-link">
			<a
				class="utrecht-link"
				:href="resultLink.url"
				rel="noopener noreferrer"
				>{{ resultLink.label }}</a
			>
		</p>

		<dl
			v-if="!actionsOnly && dateRows.length > 0"
			class="pq-case-dates"
			data-testid="case-dates">
			<div
				v-for="dateRow in dateRows"
				:key="dateRow.key"
				:data-testid="`case-date-${dateRow.key}`">
				<dt>{{ dateRow.label }}</dt>
				<dd>{{ dateRow.value }}</dd>
			</div>
		</dl>

		<div
			v-if="actionsOnly && !windowOpen && !ended && windowReason"
			class="utrecht-alert utrecht-alert--ok pq-case-ok"
			role="status"
			data-testid="case-window-closed">
			<svg
				class="pq-case-ok__icon"
				viewBox="0 0 24 24"
				aria-hidden="true"
				focusable="false">
				<path
					d="M5 12.5l4.5 4.5L19 7"
					fill="none"
					stroke="currentColor"
					stroke-width="2.4"
					stroke-linecap="round"
					stroke-linejoin="round" />
			</svg>
			<p class="utrecht-paragraph pq-case-ok__text">{{ windowReason }}</p>
		</div>
		<p
			v-else-if="!windowOpen && !ended"
			class="utrecht-paragraph pq-case-closed"
			data-testid="case-window-closed">
			{{ windowReason }}
		</p>

		<!-- The create actions a contribution places on this case, before the
		     change proposal and the withdrawal: an open one a button that opens
		     its form here, a closed one its sentence. The server decides which
		     (case-page-objection-and-complaint REQ-COC-002). -->
		<div
			v-if="caseActions.length > 0"
			class="pq-case-actions"
			role="group"
			:aria-label="t('More actions for this case')"
			data-testid="case-actions">
			<template v-for="entry in caseActions" :key="entry.key">
				<button
					v-if="entry.open"
					type="button"
					class="utrecht-button utrecht-button--secondary-action pq-case-action"
					:aria-expanded="String(openCaseAction === entry.key)"
					:data-testid="`case-action-${entry.key}`"
					@click="toggleCaseAction(entry.key)">
					{{ entry.label }}
				</button>
				<p
					v-else
					class="utrecht-paragraph pq-case-reason"
					:data-testid="`case-action-closed-${entry.key}`">
					{{
						entry.closedText
						|| t('You can no longer do this on this case.')
					}}
				</p>
			</template>
		</div>
		<CaseActionForm
			v-if="openCaseActionEntry"
			:key="openCaseActionEntry.key"
			:form="openCaseActionEntry.form"
			:label="openCaseActionEntry.label"
			:target="caseActionTarget"
			:api="api"
			:t="t"
			@cancel="openCaseAction = ''" />

		<div class="pq-case-fields">
			<CaseField
				v-for="field in fields"
				:key="field"
				:field="field"
				:state="fieldStates[field] || null"
				:value="draft[field] !== undefined ? draft[field] : caseRow[field]"
				:format="fieldStates[field]?.format || ''"
				:personal="fieldStates[field]?.personal === true"
				:quiet="ended"
				:t="t"
				@change="onFieldChange" />
		</div>

		<button
			v-if="windowOpen && hasWritableField"
			type="button"
			class="utrecht-button utrecht-button--primary-action pq-case-save"
			data-testid="case-save"
			:disabled="busy || Object.keys(draft).length === 0"
			@click="onSave">
			{{ t('Save my change') }}
		</button>

		<div
			v-if="!actionsOnly"
			class="pq-case-documents"
			data-testid="case-documents">
			<h4 class="utrecht-heading-4">
				{{ data.documentsLabel || t('Documents') }}
			</h4>
			<p
				v-if="groups.empty"
				class="utrecht-paragraph pq-empty"
				data-testid="case-documents-empty">
				{{ t('There are no documents on this case yet.') }}
			</p>
			<div
				v-for="group in documentGroups"
				:key="group.key"
				:class="`pq-case-documents-${group.key}`">
				<h5 class="utrecht-heading-5">
					{{ group.heading }}
				</h5>
				<!-- Each document a Den Haag file item (site-mijn-omgeving-components
				     REQ-SMO-005): its name, then who added it, when, type and size. -->
				<ul class="pq-case-documents__list">
					<FileItem
						v-for="entry in group.entries"
						:key="entry.id"
						data-testid="case-document"
						:name="entry.title || entry.id"
						:line="fileLineOf(entry)"
						@open="onOpenDocument(entry)" />
				</ul>
			</div>
			<div v-if="documentsOpen" class="utrecht-form-field">
				<label for="pq-case-add-document" class="utrecht-form-label">{{
					t('Add a document')
				}}</label>
				<input
					id="pq-case-add-document"
					type="file"
					class="pq-case-add-document"
					data-testid="case-add-document"
					:disabled="busy"
					@change="onAddDocument" />
			</div>
			<p
				v-else-if="!ended"
				class="utrecht-paragraph pq-case-reason"
				data-testid="case-documents-closed">
				{{ (writableSet.documents && writableSet.documents.reason) || '' }}
			</p>
		</div>

		<div
			v-if="withdrawal.kind === 'withdrawn'"
			class="pq-case-withdrawn"
			data-testid="case-withdrawn">
			<p class="utrecht-paragraph">
				{{
					t('Withdrawn on {date}.', {
						date: dateOf(withdrawal.withdrawnAt),
					})
				}}
			</p>
			<p v-if="withdrawal.reason" class="utrecht-paragraph">
				{{ t('Your reason: {reason}', { reason: withdrawal.reason }) }}
			</p>
		</div>

		<p
			v-if="withdrawal.kind === 'closed' && !ended"
			class="utrecht-paragraph pq-case-reason"
			data-testid="case-withdraw-closed">
			{{ withdrawal.reason }}
		</p>

		<button
			v-if="withdrawal.kind === 'button'"
			ref="withdrawButton"
			type="button"
			class="utrecht-button utrecht-button--secondary-action utrecht-button--danger pq-case-withdraw"
			data-testid="case-withdraw"
			:disabled="busy"
			@click="openWithdraw">
			{{ t('Withdraw request') }}
		</button>

		<WithdrawCaseConfirm
			v-if="withdrawalOffer.kind === 'button' && confirming"
			:t="t"
			:confirmText="withdrawalOffer.confirmText"
			:busy="busy"
			@confirm="onWithdraw"
			@cancel="closeWithdraw" />

		<p
			v-if="notice"
			class="utrecht-paragraph pq-case-notice"
			data-testid="case-notice"
			role="status">
			{{ notice }}
		</p>
	</section>
</template>

<script>
import WithdrawCaseConfirm from '../../modals/e/WithdrawCaseConfirm.vue'
import FileItem from '../mijn/FileItem.vue'
import CaseActionForm from './CaseActionForm.vue'
import CaseField from './CaseField.vue'
import CaseTasksBanner from './CaseTasksBanner.vue'
import { groupDocuments } from '../../../shared/caseDocuments.js'
import { caseOutcome } from '../../../shared/caseOutcome.js'
import {
	bannerSentence,
	decisionDateRows,
	nextStepView,
	resultLinkOf,
	tasksOfCase,
} from '../../../shared/casePage.js'
import {
	answerQuestion,
	caseQuestions,
	QUESTION_CLOSED,
	questionComplete,
	questionFields,
} from '../../../shared/caseQuestions.js'
import {
	caseFieldNames,
	caseHasEnded,
	withdrawalView,
} from '../../../shared/withdrawal.js'
import { readerLocale, shortDate } from '../../pages/e/format.js'
import {
	keepRecordToOpen,
	recordRoute,
	sessionStore,
} from '../../pages/inbox/inbox.js'
import { fileLine } from '../mijn/documents.js'
import { siteHref } from '../mijn/siteHref.js'
import { mijnTranslator } from '../mijn/translator.js'
import { caseActionsView, onCaseTarget } from './caseActions.js'

export default {
	name: 'CitizenCase',

	components: {
		CaseActionForm,
		CaseField,
		CaseTasksBanner,
		FileItem,
		WithdrawCaseConfirm,
	},

	// The portal's organisation type label, from the site shell (App.vue);
	// none reads "de organisatie" (portal-identity-from-the-admin REQ-PIA-003).
	inject: {
		siteOrganisationType: { default: () => () => '' },
		// The portal's case refresh in seconds; 0 reads the case once.
		siteCaseRefreshSeconds: { default: () => () => 0 },
	},

	props: {
		/** The manifest collection the case lives in (`{id, register, schema, ...}`). */
		collection: { type: Object, required: true },
		/** The page block (`display: actions` keeps only the actions). */
		block: { type: Object, default: null },
		/** The case row selected in the table; `_mandate.id` reads it under that mandate. */
		row: { type: Object, default: null },
		/** Say nothing until a case is chosen: a detail card on the page already asks. */
		quietWhenEmpty: { type: Boolean, default: false },
		/** The page draws a steps block: the step's button goes there (`stepAction`), not here. */
		stepsOnPage: { type: Boolean, default: false },
		/** The portal API adapter (`createPortalApi` shape). */
		api: { type: Object, required: true },
		/** The translator `t(key, vars)`. */
		t: { type: Function, required: true },
		/** The reader's locale; the page's `<html lang>` when empty. */
		locale: { type: String, default: '' },
		/** The server's case answer to show without fetching (test seam). */
		initialData: { type: Object, default: null },
		/** Open on the withdraw confirmation (test seam). */
		initialConfirming: { type: Boolean, default: false },
		/** The contribution's collections that declare `caseField`: where the case's tasks live. */
		taskCollections: { type: Array, default: () => [] },
		/** The portal navigation, for the route of a task's page. */
		nav: { type: Array, default: null },
		/** The app of the contribution the case belongs to. */
		app: { type: String, default: '' },
		/** The tasks already read (test seam): `[{collection, rows}]`. */
		initialTaskReads: { type: Array, default: null },
		/** Show the task read as failed (test seam). */
		initialTasksFailed: { type: Boolean, default: false },
		/** The state of each question by id, `sent` or `failed` (test seam). */
		initialQuestionStates: { type: Object, default: null },
	},

	emits: ['navigate', 'stepAction', 'offers'],

	data() {
		return {
			loading: this.initialData === null,
			data: this.initialData,
			draft: {},
			notice: '',
			busy: false,
			confirming: this.initialConfirming,
			taskReads: this.initialTaskReads || [],
			tasksFailed: this.initialTasksFailed,
			questionStates: { ...(this.initialQuestionStates || {}) },
			questionValues: {},
			questionBusy: '',
			questionNotice: '',
			questionFiles: {},
			openCaseAction: '',
		}
	},

	computed: {
		/**
		 * The create actions the server places on this case (REQ-COC-002).
		 *
		 * @return {Array<object>}
		 *
		 * @spec openspec/changes/archive/2026-11-24-case-page-objection-and-complaint/specs/citizen-case-objection-and-complaint/spec.md#requirement-the-case-page-offers-the-actions-the-server-lists-req-coc-002
		 */
		caseActions() {
			return caseActionsView(this.data)
		},

		/**
		 * The open case action whose form is shown, or null.
		 *
		 * @return {object|null}
		 */
		openCaseActionEntry() {
			return (
				this.caseActions.find(
					(entry) => entry.open && entry.key === this.openCaseAction,
				) || null
			)
		},

		/**
		 * The case a case action's submit names (REQ-COC-004).
		 *
		 * @return {string}
		 */
		caseActionTarget() {
			return onCaseTarget(this.collection, this.caseId)
		},

		caseId() {
			return (this.row && (this.row.id || this.row['@self']?.id)) || ''
		},

		mandateId() {
			return this.row?._mandate?.id || ''
		},

		writableSet() {
			return this.data?.writableSet || {}
		},

		caseRow() {
			return this.data?.case || {}
		},

		fieldStates() {
			return this.writableSet.fields || {}
		},

		windowOpen() {
			return this.writableSet.window?.open === true
		},

		/**
		 * @return {string} Why the window is shut, in the server's words.
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		windowReason() {
			return (this.writableSet.window && this.writableSet.window.reason) || ''
		},

		/**
		 * Whether this screen keeps only the actions: the status and the
		 * documents are other blocks' on the page.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		actionsOnly() {
			return this.block?.display === 'actions'
		},

		/**
		 * Whether this block shows only the ended case's outcome, so the
		 * page can place it above its steps (board CaseCompleted).
		 *
		 * @return {boolean}
		 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-page-may-place-the-outcome-as-its-own-block-req-coc-003
		 */
		outcomeOnly() {
			return this.block?.display === 'outcome'
		},

		/**
		 * The button at the current step for the page's steps block, as
		 * `{label, run}`; null when this block holds none.
		 *
		 * @return {{label: string, run: () => void}|null}
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t08
		 */
		pageStepAction() {
			const button =
				this.outcomeOnly && this.data && !this.outcome
					? this.nextStep.button
					: null
			if (!button) {
				return null
			}

			return { label: button.label, run: () => this.onNextAction(button) }
		},

		documentsOpen() {
			return this.writableSet.documents?.open === true
		},

		fields() {
			return caseFieldNames(this.caseRow, this.writableSet)
		},

		/**
		 * Whether any field on screen may be changed: without one there is
		 * nothing to save, so the save button stays away.
		 *
		 * @return {boolean}
		 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contribution-may-declare-the-board-displays
		 */
		hasWritableField() {
			return this.fields.some(
				(field) => this.fieldStates[field]?.writable === true,
			)
		},

		/** Whether and how the case may be withdrawn, whatever this screen draws for it. */
		withdrawalOffer() {
			return withdrawalView(this.data?.withdrawal, this.caseRow)
		},

		withdrawal() {
			// A portal that words the right to withdraw elsewhere draws no
			// button here (blockLayout `withdraw: false`); the state stays,
			// and the page's own words may still open the confirmation.
			const view = this.withdrawalOffer
			return view.kind === 'button' && this.block?.withdraw === false
				? { ...view, kind: 'none' }
				: view
		},

		/** The open tasks whose `caseField` names this case. */
		/**
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		openTasks() {
			return tasksOfCase(this.taskReads, [
				this.caseRow.reference,
				this.caseRow.identifier,
				this.caseId,
			])
		},

		/**
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		bannerText() {
			return bannerSentence(
				this.openTasks,
				this.caseRow.legalDecisionDate,
				this.t,
				readerLocale(this.locale),
			)
		},

		/**
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		dateRows() {
			return decisionDateRows(this.caseRow, this.t, readerLocale(this.locale))
		},

		/**
		 * @return {{label: string, url: string}|null} Where the case's result is public.
		 * @spec openspec/changes/archive/2026-11-24-woo-dossier-in-my-cases/specs/citizen-writes-on-their-own-case/spec.md#requirement-the-case-links-to-where-its-result-is-public-req-wdm-003
		 */
		questions() {
			return caseQuestions(this.data)
		},

		resultLink() {
			return resultLinkOf(this.caseRow, this.t)
		},

		/**
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		nextStep() {
			return nextStepView(this.writableSet.status, this.openTasks, (id) =>
				this.actionOffered(id),
			)
		},

		/** Withdrawn or closed: the screen shows the state, not why a window shut. */
		ended() {
			return caseHasEnded(this.writableSet, this.withdrawal)
		},

		/** The ended case's outcome label and explanation, or null (REQ-COC-001). */
		outcome() {
			return caseOutcome(this.caseRow, this.data?.outcome, this.ended)
		},

		groups() {
			return groupDocuments(this.data?.documents)
		},

		documentGroups() {
			return [
				{ key: 'decisions', heading: this.t('Decision') },
				{ key: 'documents', heading: this.t('Documents') },
				{ key: 'yours', heading: this.t('Sent by you') },
			]
				.map((group) => ({ ...group, entries: this.groups[group.key] }))
				.filter((group) => group.entries.length > 0)
		},
	},

	watch: {
		caseId() {
			this.load()
		},

		pageStepAction: {
			immediate: true,
			handler(action) {
				this.$emit('stepAction', action)
			},
		},

		// What the page's own words may open on this case: withdrawing, while
		// the case may be withdrawn, also without the button (`withdraw: false`,
		// board rijkshuisstijl/PtCase links "intrekken" inside "Uw rechten").
		'withdrawalOffer.kind': {
			immediate: true,
			handler(kind) {
				this.$emit(
					'offers',
					kind === 'button' ? { withdraw: () => this.openWithdraw() } : {},
				)
			},
		},

		mandateId() {
			this.load()
		},
	},

	mounted() {
		if (this.initialData === null) {
			this.load()
		}
		this.startFollowing()
	},

	beforeUnmount() {
		this.stopFollowing()
		this.$emit('offers', {})
	},

	methods: {
		/**
		 * Open a case action's form, or close it when it is open.
		 *
		 * @param {string} key The entry's key.
		 */
		toggleCaseAction(key) {
			this.openCaseAction = this.openCaseAction === key ? '' : key
		},

		/**
		 * The fields of a question's answer form.
		 *
		 * @param {object} question The question.
		 * @return {Array<object>} The fields.
		 */
		questionFieldsOf(question) {
			return questionFields(question.action, this.t)
		},

		/**
		 * The term the case app gave, as a short date.
		 *
		 * @param {object} question The question.
		 * @return {string} The date.
		 */
		questionTerm(question) {
			return shortDate(question.hersteltermijn, readerLocale(this.locale))
		},

		/**
		 * A stable id for one input of one question's form.
		 *
		 * @param {object} question The question.
		 * @param {{name: string}} field The field.
		 * @return {string} The id.
		 */
		questionInputId(question, field) {
			return `pq-question-${question.id}-${field.name}`
		},

		/**
		 * @param {object} question The question.
		 * @param {{name: string}} field The field.
		 * @return {string} What the resident typed.
		 */
		questionValue(question, field) {
			return this.questionValues[question.id]?.[field.name] || ''
		},

		/**
		 * @param {object} question The question.
		 * @param {{name: string}} field The field.
		 * @param {string} value What the resident typed.
		 */
		setQuestionValue(question, field, value) {
			this.questionValues = {
				...this.questionValues,
				[question.id]: {
					...(this.questionValues[question.id] || {}),
					[field.name]: value,
				},
			}
		},

		/**
		 * @param {object} question The question.
		 * @param {FileList|null} files The chosen files.
		 */
		setQuestionFiles(question, files) {
			this.questionFiles = {
				...this.questionFiles,
				[question.id]: Array.from(files || []),
			}
		},

		/**
		 * Send the answer to one question. A sent question reads the sentence
		 * and offers no second form; a question the handler closed in the
		 * meantime says so and the case is read again.
		 *
		 * @param {object} question The question.
		 * @return {Promise<void>} Resolves when answered.
		 *
		 * @spec openspec/changes/archive/2026-11-24-woo-dossier-in-my-cases/specs/citizen-writes-on-their-own-case/spec.md#requirement-the-open-question-is-answered-on-the-case-page-req-wdm-001
		 */
		async sendAnswer(question) {
			const values = this.questionValues[question.id] || {}
			if (
				this.questionBusy !== ''
				|| !questionComplete(question.action, values)
			) {
				return
			}
			this.questionBusy = question.id
			this.questionNotice = ''
			const files = this.questionFiles[question.id] || []
			const state = await answerQuestion(this.api, question, values, files)
			this.questionBusy = ''
			if (state === QUESTION_CLOSED) {
				this.questionNotice = this.t(
					'This question has already been dealt with.',
				)
				await this.load()
				return
			}
			this.questionStates = { ...this.questionStates, [question.id]: state }
		},

		/**
		 * Read the case again every few seconds when the portal asks for it,
		 * so a status the handler sets shows without a reload.
		 *
		 * @spec openspec/changes/archive/2026-12-03-case-page-follows-the-status/specs/site-portal-parity/spec.md
		 */
		startFollowing() {
			const seconds = Number(this.siteCaseRefreshSeconds()) || 0
			if (seconds <= 0 || this.initialData !== null) {
				return
			}
			this.followTimer = setInterval(
				() => this.refresh(),
				Math.max(5, seconds) * 1000,
			)
		},

		/** Stop reading the case again. */
		stopFollowing() {
			if (this.followTimer) {
				clearInterval(this.followTimer)
				this.followTimer = null
			}
		},

		/**
		 * Read the case again in place: no loading state, and skipped while the
		 * tab is hidden or the resident is typing, sending or confirming.
		 *
		 * @return {Promise<void>} Resolves when read.
		 *
		 * @spec openspec/changes/archive/2026-12-03-case-page-follows-the-status/specs/site-portal-parity/spec.md
		 */
		async refresh() {
			if (
				!this.caseId
				|| this.loading
				|| this.busy
				|| this.confirming
				|| this.questionBusy !== ''
				|| this.openCaseAction !== ''
				|| Object.keys(this.draft).length > 0
				|| (typeof document !== 'undefined' && document.hidden)
			) {
				return
			}
			const id = this.caseId
			const data = await this.api.fetchCitizenCase(
				this.collection,
				id,
				this.mandateId,
			)
			if (
				id !== this.caseId
				|| !data
				|| this.loading
				|| Object.keys(this.draft).length > 0
			) {
				return
			}
			this.data = data
		},

		/**
		 * Read the case, its writable set, documents and withdrawal.
		 *
		 * @return {Promise<void>} Resolves when read.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-work-on-their-own-case-req-srp-042
		 */
		async load() {
			if (!this.caseId) {
				return
			}
			this.loading = true
			this.data = null
			const id = this.caseId
			const data = await this.api.fetchCitizenCase(
				this.collection,
				id,
				this.mandateId,
			)
			if (id !== this.caseId) {
				return
			}
			this.data = data
			this.loading = false
			this.draft = {}
			this.loadTasks()
		},

		/**
		 * Read every tasks collection that names a case field. One failed read
		 * marks the list as failed, so the page never claims there is nothing to do.
		 *
		 * @return {Promise<void>} Resolves when read.
		 *
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		async loadTasks() {
			if (this.initialTaskReads !== null) {
				return
			}
			const id = this.caseId
			const reads = []
			let failed = false
			for (const collection of this.taskCollections) {
				if (!collection?.caseField) {
					continue
				}
				const rows = await this.api.fetchCollection(collection, {
					orNull: true,
				})
				if (rows === null) {
					failed = true
				} else {
					reads.push({ collection, rows })
				}
			}
			if (id !== this.caseId) {
				return
			}
			this.taskReads = reads
			this.tasksFailed = failed
		},

		/**
		 * @param {object} task An open task of the case.
		 * @return {string} The route of its task page, or ''.
		 *
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		taskRoute(task) {
			if (!task.id) {
				return ''
			}
			return (
				recordRoute(this.nav, {
					app: this.app,
					collection: task.collection.id,
					id: task.id,
				}) || ''
			)
		},

		/**
		 * @param {object} task An open task of the case.
		 * @return {string} A real address for its link.
		 *
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		taskHref(task) {
			return siteHref(this.taskRoute(task)) || '#'
		},

		/**
		 * Go to a task's page, keeping the task so that page selects it.
		 *
		 * @param {object} task An open task of the case.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t03
		 */
		openTask(task) {
			const route = this.taskRoute(task)
			if (!route) {
				this.toQuestion(task)
				return
			}
			keepRecordToOpen(sessionStore(), {
				app: this.app,
				collection: task.collection.id,
				id: task.id,
			})
			this.$emit('navigate', route)
		},

		/**
		 * Without a page that shows the task, go to the question on this case
		 * that answers it: the case screen lists each open question with its
		 * form, also in a page split into blocks.
		 *
		 * @param {object} task An open task of the case.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t08
		 */
		toQuestion(task) {
			const id = String(task?.id || '')
			const target = id
				? globalThis.document?.querySelector?.(
						`[data-question-id="${globalThis.CSS?.escape ? CSS.escape(id) : id}"]`,
					)
				: null
			if (!target) {
				return
			}
			target.scrollIntoView?.({ block: 'start' })
			target.focus?.({ preventScroll: true })
		},

		/**
		 * Whether this screen offers a named case action right now: the
		 * withdraw button, or the corrections while the window is open.
		 *
		 * @param {string} id The action id the case type names.
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t04
		 */
		actionOffered(id) {
			if (id === 'withdraw') {
				return this.withdrawal.kind === 'button'
			}
			return this.windowOpen
		},

		/**
		 * Follow the button on the current step: a task page, a route, or the
		 * case's own actions on this screen.
		 *
		 * @param {object} button The button from `nextStepView`.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-12-02-case-page-tasks-decision-dates-and-next-step/tasks.md#t04
		 */
		onNextAction(button) {
			if (button.kind === 'task') {
				this.openTask(button.task)
			} else if (button.kind === 'page') {
				this.$emit('navigate', button.route)
			} else if (button.id === 'withdraw') {
				this.openWithdraw()
			} else {
				this.$el.querySelector?.('.pq-case-fields')?.scrollIntoView?.()
			}
		},

		/**
		 * The line under a document's name: who added it, when, its type and size.
		 *
		 * @param {object} entry The listed document.
		 * @return {string} The line.
		 *
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-cases-documents-and-history-must-render-as-file-items-and-a-contact-timeline-req-smo-005
		 */
		fileLineOf(entry) {
			return fileLine(
				entry,
				mijnTranslator(this.t, readerLocale(this.locale)),
				readerLocale(this.locale),
				this.siteOrganisationType(),
			)
		},

		/**
		 * A date in the reader's language.
		 *
		 * @param {string} value An ISO date.
		 * @return {string} The date.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-work-on-their-own-case-req-srp-042
		 */
		dateOf(value) {
			return shortDate(value, readerLocale(this.locale))
		},

		/**
		 * Open one listed document; a failure says so.
		 *
		 * @param {object} entry The listed entry.
		 * @return {Promise<void>} Resolves when answered.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-work-on-their-own-case-req-srp-042
		 */
		async onOpenDocument(entry) {
			const result = await this.api.downloadCitizenDocument(
				this.collection,
				this.caseId,
				entry,
			)
			if (!result.ok) {
				this.notice = this.t(
					'The document could not be opened. Try again later.',
				)
			}
		},

		/**
		 * Hold one corrected answer until the citizen saves.
		 *
		 * @param {string} field The field name.
		 * @param {string} value The new answer.
		 * @return {void}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-work-on-their-own-case-req-srp-042
		 */
		onFieldChange(field, value) {
			this.draft = { ...this.draft, [field]: value }
		},

		/**
		 * Send the corrections. A refusal shows the sentence the server gave.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-work-on-their-own-case-req-srp-042
		 */
		async onSave() {
			if (Object.keys(this.draft).length === 0) {
				return
			}
			this.busy = true
			const result = await this.api.amendCitizenCase(
				this.collection,
				this.caseId,
				this.draft,
			)
			this.busy = false
			this.notice = result.ok
				? this.t('Your change has been saved.')
				: result.message
					|| this.t('The change could not be saved. Please try again.')
			if (result.ok) {
				this.load()
			}
		},

		/**
		 * Add a document to the case.
		 *
		 * @param {Event} event The file input's change event.
		 * @return {Promise<void>} Resolves when answered.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-work-on-their-own-case-req-srp-042
		 */
		async onAddDocument(event) {
			const file = event.target.files && event.target.files[0]
			if (!file) {
				return
			}
			this.busy = true
			const result = await this.api.addCitizenDocument(
				this.collection,
				this.caseId,
				file,
			)
			this.busy = false
			event.target.value = ''
			this.notice = result.ok
				? this.t('{name} has been added to your case.', {
						name: result.document?.name || file.name,
					})
				: result.message
					|| this.t('The document could not be added. Please try again.')
			if (result.ok) {
				this.load()
			}
		},

		/**
		 * Open the withdraw confirmation.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-be-able-to-withdraw-a-request-req-srp-043
		 */
		openWithdraw() {
			this.notice = ''
			// Opened from the page's own words, not the button: focus goes back there.
			this.withdrawOpener = globalThis.document?.activeElement || null
			this.confirming = true
		},

		/**
		 * Close the confirmation without sending, focus back on the withdraw button.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-be-able-to-withdraw-a-request-req-srp-043
		 */
		closeWithdraw() {
			this.confirming = false
			this.$nextTick(() =>
				(this.$refs.withdrawButton || this.withdrawOpener)?.focus?.(),
			)
		},

		/**
		 * Withdraw the request, once the resident confirmed. A refusal is the
		 * server's sentence, as for a save.
		 *
		 * @param {string} reason Why, or ''.
		 * @return {Promise<void>} Resolves when answered.
		 *
		 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-citizen-must-be-able-to-withdraw-a-request-req-srp-043
		 */
		async onWithdraw(reason) {
			this.busy = true
			const result = await this.api.withdrawCitizenCase(
				this.collection,
				this.caseId,
				reason,
			)
			this.busy = false
			this.confirming = false
			this.notice = result.ok
				? this.t('Your request has been withdrawn.')
				: result.message
					|| this.t('The change could not be saved. Please try again.')
			if (result.ok) {
				this.load()
			}
		},
	},
}
</script>

<style scoped>
.pq-case-question {
	/* utrecht-alert lays its children out in a row; the question, its day
	   and the answer form read top to bottom, as board Zaak draws them. */
	display: flex;
	flex-direction: column;
	align-items: stretch;
	gap: var(--utrecht-space-block-sm, 0.5rem);
	margin-block-end: var(--utrecht-space-block-md, 1rem);
}

.pq-case-question .utrecht-textarea {
	inline-size: 100%;
	box-sizing: border-box;
}

.pq-case-question__form {
	display: grid;
	gap: var(--utrecht-space-block-sm, 0.5rem);
}

.pq-case-question__error {
	color: var(
		--utrecht-feedback-danger-color,
		var(--color-error-text, var(--color-error))
	);
}

.pq-case-next-step {
	color: var(--utrecht-color-grey-600, #5f6368);
}

.pq-case-dates {
	display: grid;
	gap: 0.25rem;
	margin-block: var(--utrecht-space-block-md, 1rem);
}

.pq-case-dates dt {
	font-weight: 600;
}

.pq-case-dates dd {
	margin: 0;
}

.pq-citizen-case > * + * {
	margin-block-start: var(--utrecht-space-block-md, 1rem);
}

.pq-case-reason,
.pq-case-closed {
	font-style: italic;
}

.pq-e-error {
	color: var(
		--utrecht-feedback-danger-color,
		var(--nldesign-color-error, currentcolor)
	);
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

/* The closed window as a notice in the ok tone: a tick and one sentence. */
.pq-case-ok {
	display: flex;
	align-items: center;
	gap: 0.75rem;
	padding: 1rem 1.25rem;
	border: 1px solid
		var(
			--utrecht-alert-ok-border-color,
			var(--nldesign-color-success, currentcolor)
		);
	border-radius: var(--utrecht-alert-border-radius, 0.25rem);
	background-color: var(
		--utrecht-alert-ok-background-color,
		var(
			--nldesign-component-status-badge-success-background-color,
			rgba(var(--nldesign-color-success-rgb, 57, 135, 12), 0.12)
		)
	);
	color: var(--utrecht-alert-ok-color, inherit);
}

.pq-case-ok__icon {
	flex: none;
	inline-size: 1.375rem;
	block-size: 1.375rem;
	color: var(
		--utrecht-alert-icon-ok-color,
		var(--nldesign-color-success, currentcolor)
	);
}

.pq-case-ok__text {
	margin: 0;
	font-size: 1.125rem;
}
</style>
