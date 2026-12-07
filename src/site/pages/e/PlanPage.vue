<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	One plan (shared-plans-with-a-caseworker, board Plan): the goal, the
	actions, the note, the participants and the end date, with the alert in the
	last 14 days. Every participant changes the goal, the actions and the note;
	the owner alone changes who takes part, the end date, finishes or deletes
	the plan. The server decides what each person may do and this page only
	offers it.
-->
<template>
	<article
		class="pq-plan"
		:aria-busy="plan === null && !missing ? 'true' : undefined"
		data-testid="plan-page">
		<button
			type="button"
			class="utrecht-link utrecht-link--button pq-plan__back"
			data-testid="plan-back"
			@click="$emit('back')">
			{{ words.back }}
		</button>
		<p
			v-if="missing"
			class="utrecht-paragraph"
			role="alert"
			data-testid="plan-missing">
			{{ words.failed }}
		</p>
		<p v-else-if="plan === null" class="utrecht-paragraph" role="status">
			{{ words.loading }}
		</p>
		<template v-else>
			<div class="pq-plan__head">
				<h1 class="utrecht-heading-2" data-testid="plan-title">
					{{ plan.title }}
				</h1>
				<span class="pq-plan__tag" :data-state="plan.state">{{
					words[plan.state]
				}}</span>
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					data-testid="plan-pdf"
					@click="pdf">
					{{ words.download }}
				</button>
				<button
					v-if="plan.isOwner && plan.canEdit && editing !== 'title'"
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					data-testid="plan-edit"
					@click="edit('title', plan.title)">
					{{ words.editPlan }}
				</button>
			</div>
			<p
				v-if="metaLine.length > 0"
				class="utrecht-paragraph pq-plan__meta"
				data-testid="plan-meta">
				<span
					v-for="(part, index) in metaLine"
					:key="index"
					class="pq-plan__meta-part"
					>{{ part }}</span
				>
			</p>
			<div
				v-if="editing === 'title'"
				class="pq-plan__add"
				data-testid="plan-title-form">
				<input
					v-model="draft"
					class="utrecht-textbox"
					type="text"
					maxlength="200"
					:aria-label="words.planTitle"
					data-testid="plan-title-input" />
				<button
					type="button"
					class="utrecht-button utrecht-button--primary-action"
					data-testid="plan-title-save"
					@click="saveField('title')">
					{{ words.save }}
				</button>
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					@click="editing = ''">
					{{ words.cancel }}
				</button>
			</div>
			<p
				v-if="notice !== ''"
				class="utrecht-paragraph"
				role="status"
				data-testid="plan-notice">
				{{ notice }}
			</p>
			<p
				v-if="problem !== ''"
				class="utrecht-paragraph pq-plan__error"
				role="alert"
				data-testid="plan-problem">
				{{ problem }}
			</p>
			<div
				v-if="plan.state === 'action'"
				class="utrecht-alert utrecht-alert--warning"
				role="status"
				data-testid="plan-alert">
				<strong>{{
					fill(words.alert, { days: plan.daysLeft, date: endText })
				}}</strong>
				<span>{{
					fill(words.alertDetail, { count: plan.openActions })
				}}</span>
			</div>

			<div class="pq-plan__body">
				<div class="pq-plan__main">
					<section aria-labelledby="pq-plan-goal">
						<h2 id="pq-plan-goal" class="utrecht-heading-3">
							{{ words.goal }}
						</h2>
						<template v-if="editing === 'goal'">
							<textarea
								v-model="draft"
								class="utrecht-textarea"
								:aria-label="words.goal"
								data-testid="plan-goal-input" />
							<button
								type="button"
								class="utrecht-button utrecht-button--primary-action"
								data-testid="plan-goal-save"
								@click="saveField('goal')">
								{{ words.save }}
							</button>
							<button
								type="button"
								class="utrecht-button utrecht-button--secondary-action"
								@click="editing = ''">
								{{ words.cancel }}
							</button>
						</template>
						<template v-else>
							<p class="utrecht-paragraph" data-testid="plan-goal">
								{{ plan.goal }}
							</p>
							<button
								v-if="plan.canEdit"
								type="button"
								class="utrecht-button utrecht-button--subtle"
								data-testid="plan-goal-edit"
								@click="edit('goal', plan.goal)">
								{{ words.editGoal }}
							</button>
						</template>
					</section>

					<section aria-labelledby="pq-plan-actions">
						<div class="pq-plan__section-head">
							<h2 id="pq-plan-actions" class="utrecht-heading-3">
								{{ words.actions }}
							</h2>
							<button
								v-if="plan.canEdit"
								type="button"
								class="utrecht-button utrecht-button--secondary-action"
								data-testid="plan-add-action"
								@click="openAction(null)">
								{{ words.addAction }}
							</button>
						</div>
						<p class="utrecht-paragraph">
							{{
								fill(words.actionsProgress, {
									done: plan.doneActions,
									total: plan.totalActions,
								})
							}}
							<template v-if="plan.canEdit">
								{{ words.pencilHint }}
							</template>
						</p>
						<table
							v-if="plan.actions.length > 0"
							class="utrecht-table pq-plan__actions"
							data-testid="plan-actions">
							<caption class="pq-plan__sr">
								{{
									fill(words.actionsCaption, { plan: plan.title })
								}}
							</caption>
							<thead>
								<tr>
									<th scope="col">{{ words.actionColumn }}</th>
									<th scope="col">{{ words.status }}</th>
									<th scope="col">{{ words.actionDate }}</th>
									<th scope="col">{{ words.actionWho }}</th>
									<th scope="col">
										<span class="pq-plan__sr">{{
											words.editAction
										}}</span>
									</th>
								</tr>
							</thead>
							<tbody>
								<tr
									v-for="action in plan.actions"
									:key="action.id"
									data-testid="plan-action">
									<td>
										<span
											class="pq-plan__action-title"
											:data-done="
												action.status === 'done'
													? 'true'
													: undefined
											">
											{{ action.title }}
										</span>
										<span class="pq-plan__action-sub">{{
											actionLine(action)
										}}</span>
									</td>
									<td>
										<span
											class="pq-plan__status"
											:data-status="action.status"
											data-testid="plan-action-status">
											{{ statusWord(action.status) }}
										</span>
									</td>
									<td>
										{{
											dayText(
												action.endDate,
												locale || pageLocale,
												false,
											)
										}}
									</td>
									<td>{{ whoName(action) }}</td>
									<td>
										<button
											v-if="plan.canEdit"
											type="button"
											class="utrecht-button utrecht-button--subtle"
											:aria-label="`${words.editAction}: ${action.title}`"
											data-testid="plan-action-edit"
											@click="openAction(action)">
											<span aria-hidden="true">✎</span>
										</button>
									</td>
								</tr>
							</tbody>
						</table>
						<ActionEditModal
							v-if="actionOpen !== null"
							:api="api"
							:action="actionOpen.action"
							:assignees="assignees"
							:planId="planId"
							:planTitle="plan.title"
							:viewer="viewer"
							:locale="locale"
							@saved="actionClosed"
							@deleted="actionClosed"
							@cancel="actionOpen = null" />
					</section>

					<section aria-labelledby="pq-plan-notes">
						<h2 id="pq-plan-notes" class="utrecht-heading-3">
							{{ words.notes }}
						</h2>
						<template v-if="editing === 'note'">
							<textarea
								v-model="draft"
								class="utrecht-textarea"
								:aria-label="words.notes"
								data-testid="plan-note-input" />
							<button
								type="button"
								class="utrecht-button utrecht-button--primary-action"
								data-testid="plan-note-save"
								@click="saveField('note')">
								{{ words.save }}
							</button>
							<button
								type="button"
								class="utrecht-button utrecht-button--secondary-action"
								@click="editing = ''">
								{{ words.cancel }}
							</button>
						</template>
						<template v-else>
							<div v-if="plan.note.text" class="pq-plan__note">
								<p class="utrecht-paragraph" data-testid="plan-note">
									{{ plan.note.text }}
								</p>
								<p
									v-if="noteMeta"
									class="pq-plan__note-meta"
									data-testid="plan-note-meta">
									{{ noteMeta }}
								</p>
							</div>
							<button
								v-if="plan.canEdit"
								type="button"
								class="utrecht-button utrecht-button--subtle"
								data-testid="plan-note-edit"
								@click="edit('note', plan.note.text)">
								{{ words.editNote }}
							</button>
						</template>
					</section>

					<section
						aria-labelledby="pq-plan-files"
						data-testid="plan-files">
						<h2 id="pq-plan-files" class="utrecht-heading-3">
							{{ words.files }}
						</h2>
						<p
							v-if="filesIntroLine !== ''"
							class="utrecht-paragraph pq-plan__panel-note"
							data-testid="plan-files-intro">
							{{ filesIntroLine }}
						</p>
						<input
							ref="fileInput"
							type="file"
							class="pq-plan__file-input"
							tabindex="-1"
							aria-hidden="true"
							data-testid="plan-file-input"
							@change="upload" />
						<p
							v-if="!plan.files || plan.files.length === 0"
							class="utrecht-paragraph"
							data-testid="plan-no-files">
							{{ words.noFiles }}
						</p>
						<ul v-else class="pq-plan__files">
							<li
								v-for="file in plan.files"
								:key="file.series"
								class="pq-plan__file"
								data-testid="plan-file">
								<svg
									class="pq-plan__file-icon"
									width="26"
									height="26"
									viewBox="0 0 24 24"
									aria-hidden="true"
									data-testid="plan-file-icon">
									<path :d="fileIcon(file.current.name)" />
								</svg>
								<button
									type="button"
									class="utrecht-link utrecht-link--button pq-plan__file-name"
									data-testid="plan-file-open"
									@click="openFile(file.current)">
									{{ file.current.name }}
								</button>
								<span class="pq-plan__version" data-newest="true">{{
									versionLine(file.current, true, words)
								}}</span>
								<span class="pq-plan__file-meta">{{
									addedLine(file.current)
								}}</span>
								<button
									v-if="plan.canEdit"
									type="button"
									class="utrecht-button utrecht-button--subtle"
									data-testid="plan-file-new-version"
									@click="chooseFile(file.current.id)">
									{{ words.newVersion }}
								</button>
								<details v-if="file.earlier.length > 0">
									<summary data-testid="plan-file-earlier">
										{{
											fill(words.earlier, {
												count: file.earlier.length,
											})
										}}
									</summary>
									<ul class="utrecht-unordered-list">
										<li
											v-for="older in file.earlier"
											:key="older.id">
											<button
												type="button"
												class="utrecht-link utrecht-link--button pq-plan__file-name"
												@click="openFile(older)">
												{{ older.name }}
											</button>
											<span class="pq-plan__version">{{
												versionLine(older, false, words)
											}}</span>
											<span class="pq-plan__file-meta">{{
												addedLine(older)
											}}</span>
										</li>
									</ul>
								</details>
							</li>
						</ul>
						<template v-if="plan.canEdit">
							<button
								type="button"
								class="utrecht-button utrecht-button--secondary-action"
								data-testid="plan-file-add"
								@click="chooseFile('')">
								{{ words.addFile }}
							</button>
							<p class="utrecht-paragraph">
								{{ words.versionNote }}
							</p>
						</template>
					</section>
				</div>
				<aside class="pq-plan__side">
					<section aria-labelledby="pq-plan-people" class="pq-plan__panel">
						<h2 id="pq-plan-people" class="utrecht-heading-3">
							{{ words.participants }}
						</h2>
						<ul class="utrecht-unordered-list pq-plan__people">
							<li
								v-for="person in plan.participants"
								:key="person.ref"
								class="pq-plan__person"
								data-testid="plan-person">
								<span class="pq-plan__initials" aria-hidden="true">{{
									initials(person.displayName)
								}}</span>
								<span class="pq-plan__who">
									<strong>{{ person.displayName }}</strong>
									<span
										v-if="personSubLine(person) !== ''"
										class="pq-plan__person-sub"
										data-testid="plan-person-sub"
										>{{ personSubLine(person) }}</span
									>
								</span>
								<button
									v-if="
										plan.isOwner
										&& plan.canEdit
										&& !person.isOwner
									"
									type="button"
									class="utrecht-button utrecht-button--subtle"
									data-testid="plan-person-remove"
									@click="removePerson(person)">
									{{ words.remove }}: {{ person.displayName }}
								</button>
							</li>
						</ul>
						<a
							v-if="
								plan.isOwner
								&& plan.canEdit
								&& addable.length === 0
								&& navigate
							"
							href="#"
							class="utrecht-link pq-plan__panel-link"
							data-testid="plan-add-person-contacts"
							@click.prevent="navigate('__contacts__')"
							>{{ words.addParticipant }}</a
						>
						<template v-if="t">
							<a
								v-for="person in messageable"
								:key="`message-${person.ref}`"
								href="#"
								class="utrecht-link pq-plan__panel-link"
								data-testid="plan-person-message"
								@click.prevent="openMessage(person)"
								>{{
									fill(words.messageTo, {
										name: firstName(person.displayName),
									})
								}}</a
							>
						</template>
						<div
							v-if="plan.isOwner && plan.canEdit && addable.length > 0"
							class="pq-plan__add">
							<label
								for="pq-plan-add-person"
								class="utrecht-form-label"
								>{{ words.addParticipant }}</label
							>
							<select
								id="pq-plan-add-person"
								v-model="newPerson"
								data-testid="plan-add-person">
								<option value="">-</option>
								<option
									v-for="contact in addable"
									:key="contact.id"
									:value="contact.id">
									{{ contact.displayName }}
								</option>
							</select>
							<button
								type="button"
								class="utrecht-button utrecht-button--secondary-action"
								data-testid="plan-add-person-submit"
								@click="addPerson">
								{{ words.addParticipant }}
							</button>
						</div>
					</section>

					<section aria-labelledby="pq-plan-end" class="pq-plan__panel">
						<h2 id="pq-plan-end" class="utrecht-heading-3">
							{{ words.endDate }}
						</h2>
						<p class="utrecht-paragraph" data-testid="plan-end">
							<strong class="pq-plan__end-date">{{ endText }}</strong>
							<span v-if="daysText" class="pq-plan__ending">{{
								daysText
							}}</span>
						</p>
						<p
							v-if="plan.canEdit && plan.endDate"
							class="utrecht-paragraph pq-plan__panel-note"
							data-testid="plan-end-notice">
							{{ words.endNotice }}
							<a
								v-if="navigate"
								href="#"
								class="utrecht-link"
								data-testid="plan-end-settings"
								@click.prevent="navigate('__account__')"
								>{{ words.noticeSettings }}</a
							>
						</p>
						<div
							v-if="plan.isOwner && plan.canEdit"
							class="pq-plan__add">
							<input
								v-model="endDraft"
								class="utrecht-textbox"
								type="date"
								:aria-label="words.endDate"
								data-testid="plan-end-input" />
							<button
								type="button"
								class="utrecht-button utrecht-button--secondary-action"
								data-testid="plan-end-save"
								@click="saveEnd">
								{{ words.save }}
							</button>
						</div>
					</section>

					<section aria-labelledby="pq-plan-keep" class="pq-plan__panel">
						<h2 id="pq-plan-keep" class="utrecht-heading-3">
							{{ words.keepTitle }}
						</h2>
						<p class="utrecht-paragraph pq-plan__panel-note">
							{{ words.keepText }}
						</p>
						<button
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							data-testid="plan-keep-pdf"
							@click="pdf">
							{{ words.download }}
						</button>
					</section>

					<section
						v-if="plan.isOwner && plan.canEdit"
						class="pq-plan__owner pq-plan__panel">
						<button
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							data-testid="plan-done"
							@click="finish">
							{{ words.markDone }}
						</button>
						<button
							v-if="!confirming"
							type="button"
							class="utrecht-button utrecht-button--subtle"
							data-testid="plan-delete"
							@click="confirming = true">
							{{ words.deletePlan }}
						</button>
						<template v-else>
							<span>{{ words.sure }}</span>
							<button
								type="button"
								class="utrecht-button utrecht-button--primary-action"
								data-testid="plan-delete-confirm"
								@click="destroy">
								{{ words.deletePlan }}
							</button>
							<button
								type="button"
								class="utrecht-button utrecht-button--secondary-action"
								@click="confirming = false">
								{{ words.cancel }}
							</button>
						</template>
					</section>
				</aside>
			</div>
			<ContactMessageModal
				v-if="writingTo !== null && t"
				:api="api"
				:t="t"
				:contact="writingTo"
				@cancel="writingTo = null"
				@sent="messageSent" />
		</template>
	</article>
</template>

<script>
import ActionEditModal from '../../modals/e/ActionEditModal.vue'
import ContactMessageModal from '../../modals/e/ContactMessageModal.vue'
import { plansApi } from '../../../shared/areaApi.js'
import { actionWords, daysLeftLine, dayText } from '../../lib/actions.js'
import {
	daysLine,
	endingSoon,
	filesIntro,
	fill,
	isPdf,
	metaParts,
	personSub,
	planWords,
	sizeText,
	versionLine,
} from '../../lib/plans.js'
import { initialsOf } from './contacts.js'
import { longDate, readerLocale } from './format.js'

/** Board Plan's PDF icon (24 px grid). */
const PDF_ICON =
	'M19 3H5C3.9 3 3 3.9 3 5V19C3 20.1 3.9 21 5 21H19C20.1 21 21 20.1 21 19V5C21 3.9 20.1 3 19 3M9.5 11.5C9.5 12.3 8.8 13 8 13H7V15H5.5V9H8C8.8 9 9.5 9.7 9.5 10.5V11.5M14.5 13.5C14.5 14.3 13.8 15 13 15H10.5V9H13C13.8 9 14.5 9.7 14.5 10.5V13.5M18.5 10.5H17V11.5H18.5V13H17V15H15.5V9H18.5V10.5M12 10.5H13V13.5H12V10.5M7 10.5H8V11.5H7V10.5Z'

/** A plain file icon for any other file (24 px grid). */
const FILE_ICON =
	'M14 2H6C4.9 2 4 2.9 4 4V20C4 21.1 4.9 22 6 22H18C19.1 22 20 21.1 20 20V8L14 2M16 18H8V16H16V18M16 14H8V12H16V14M13 9V3.5L18.5 9H13Z'

/**
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
 */
export default {
	name: 'PlanPage',

	components: { ActionEditModal, ContactMessageModal },

	props: {
		/** The plan to show. */
		planId: { type: String, required: true },
		/** The portal api. */
		api: { type: Object, required: true },
		/** The session, for the viewer's own reference. */
		session: { type: Object, default: null },
		/** The reader's locale; the page's `<html lang>` when empty. */
		locale: { type: String, default: '' },
		/**
		 * The shell's `navigate(target)`, for the links to My contacts and My
		 * account (board Plan); without it those links do not show.
		 */
		navigate: { type: Function, default: null },
		/**
		 * The site translator `t(key, vars)`, for the contact message dialog
		 * ("Stuur Mark een bericht", board Plan); without it that link does not show.
		 */
		t: { type: Function, default: null },
	},

	emits: ['back', 'changed'],

	data() {
		return {
			plan: null,
			missing: false,
			problem: '',
			notice: '',
			editing: '',
			draft: '',
			endDraft: '',
			actionOpen: null,
			newPerson: '',
			// The participant the message dialog writes to: `{id, displayName}` of the viewer's contact row, or null.
			writingTo: null,
			confirming: false,
			versionOf: '',
		}
	},

	computed: {
		/**
		 * @return {string} The page's language.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		pageLocale() {
			return globalThis.document?.documentElement?.lang || ''
		},

		/**
		 * @return {Record<string, string>} The action words in the reader's language.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		actionWords() {
			return actionWords(this.locale || this.pageLocale)
		},

		/**
		 * @return {string} The viewer's subject reference.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		viewer() {
			return String(this.session?.subjectRef || '')
		},

		/**
		 * @return {Array<{ref: string, displayName: string}>} The participants, who may be assigned an action.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		assignees() {
			return (this.plan?.participants || []).map((person) => ({
				ref: person.ref,
				displayName: person.displayName,
			}))
		},

		/**
		 * @return {Record<string, string>} The words in the reader's language.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		words() {
			return planWords(
				this.locale || globalThis.document?.documentElement?.lang || '',
			)
		},

		/**
		 * @return {string} How long the plan has left.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		daysText() {
			return this.plan.state === 'done' || !endingSoon(this.plan.daysLeft)
				? ''
				: daysLine(this.plan.daysLeft, this.words)
		},

		/**
		 * @return {string} Who changed the note last and when, as "Mark Jansen, 6 oktober 2026" (board Plan); '' without an editor.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		noteMeta() {
			const note = this.plan?.note || {}
			if (!note.editedBy) {
				return ''
			}
			const day = String(note.editedAt || '').slice(0, 10)
			const when = day
				? longDate(day, readerLocale(this.locale || this.pageLocale)) || day
				: ''
			return when ? `${note.editedBy}, ${when}` : note.editedBy
		},

		/**
		 * @return {string} The end date as "20 oktober 2026" in the reader's language.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		/**
		 * @return {string} Who shares the files, '' for a plan of one person.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		filesIntroLine() {
			return filesIntro(this.plan?.participants, this.viewer, this.words)
		},

		/**
		 * The line under the title (board Plan): made, shared and last changed.
		 *
		 * @return {Array<string>} The parts.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		metaLine() {
			const locale = readerLocale(this.locale || this.pageLocale)
			return metaParts(this.plan, this.viewer, this.words, (value) =>
				longDate(value, locale),
			)
		},

		endText() {
			return (
				longDate(
					this.plan.endDate,
					readerLocale(this.locale || this.pageLocale),
				)
				|| this.plan.endDate
				|| ''
			)
		},

		/**
		 * @return {Array<object>} The owner's approved contacts who are not in the plan yet.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		addable() {
			const inPlan = new Set(
				(this.plan?.participants || []).map((person) => person.ref),
			)
			return (this.plan?.contacts || []).filter(
				(contact) => !inPlan.has(contact.ref),
			)
		},

		/**
		 * @return {Array<object>} The other participants the viewer has an approved contact row for
		 *   (`contactId`), each offered "Stuur Mark een bericht" (board Plan).
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		messageable() {
			return (this.plan?.participants || []).filter(
				(person) =>
					person.ref !== this.viewer
					&& String(person.contactId || '') !== '',
			)
		},
	},

	/**
	 * Read the plan when it opens.
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
	 */
	async mounted() {
		await this.load()
	},

	methods: {
		fill,
		dayText,
		versionLine,

		/**
		 * @param {string} name The file name.
		 * @return {string} The icon path: the PDF icon Plan draws for a PDF, a plain file icon otherwise.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		fileIcon(name) {
			return isPdf(name) ? PDF_ICON : FILE_ICON
		},

		/**
		 * @param {{addedBy: string, addedAt: string, size?: number}} file A file version.
		 * @return {string} "6 oktober 2026, Mark Jansen, 184 kB", as Plan draws it; without the size when none was kept.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		addedLine(file) {
			const raw = String(file.addedAt || '')
			const locale = this.locale || this.pageLocale
			const date = longDate(raw, readerLocale(locale)) || raw.slice(0, 10)
			const line = fill(this.words.addedBy, { name: file.addedBy, date })
			const size = sizeText(file.size, locale)
			return size === '' ? line : `${line}, ${size}`
		},

		/**
		 * Open the file picker for a new file, or for a new version of one.
		 *
		 * @param {string} previousVersion The file the new one follows, or ''.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		chooseFile(previousVersion) {
			this.versionOf = previousVersion
			this.$refs.fileInput?.click()
		},

		/**
		 * Send the picked file, as a new file or a new version.
		 *
		 * @param {Event} event The picker's change.
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async upload(event) {
			const input = event?.target
			const file = input?.files?.[0]
			if (!file) {
				return
			}
			this.problem = ''
			this.notice = ''
			const answer = await plansApi(this.api).addPlanFile(
				this.planId,
				file,
				this.versionOf,
			)
			if (input) {
				input.value = ''
			}
			this.versionOf = ''
			if (!answer.ok) {
				this.problem = this.words.failed
				return
			}
			this.notice = this.words.saved
			this.$emit('changed')
			await this.load()
		},

		/**
		 * Save one version of a file.
		 *
		 * @param {{id: string, name: string}} file The version.
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async openFile(file) {
			this.problem = ''
			const answer = await plansApi(this.api).downloadPlanFile(
				this.planId,
				file,
			)
			if (!answer.ok) {
				this.problem = this.words.failed
			}
		},

		initials: initialsOf,

		/**
		 * @param {{displayName: string, isOwner: boolean, ref: string, role?: string, line?: string}} person A participant.
		 * @return {string} "U, maker van het plan", "Begeleider, Gemeente Zuiddrecht", or ''.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		personSubLine(person) {
			return personSub(person, this.viewer, this.words)
		},

		/**
		 * Read the plan again.
		 *
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async load() {
			const plan = await plansApi(this.api).fetchPlan(this.planId)
			if (plan === null) {
				this.missing = true
				return
			}
			this.plan = plan
			this.endDraft = plan.endDate
		},

		/**
		 * Do one thing to the plan, say how it went and read the plan again.
		 *
		 * @param {string} action What to do (`planAction`).
		 * @param {object} args Its arguments.
		 * @return {Promise<boolean>} Whether it worked.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async run(action, args) {
			this.problem = ''
			this.notice = ''
			const answer = await plansApi(this.api).planAction(action, {
				id: this.planId,
				...args,
			})
			if (!answer.ok) {
				this.problem = this.words.failed
				return false
			}
			this.notice = this.words.saved
			this.$emit('changed')
			await this.load()
			return true
		},

		/**
		 * @param {string} name A full name.
		 * @return {string} The first name, as the board writes "Stuur Mark een bericht".
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		firstName(name) {
			return (
				String(name || '')
					.trim()
					.split(/\s+/)[0] || ''
			)
		},

		/**
		 * Open the contact message dialog for a participant, through the viewer's own contact row.
		 *
		 * @param {{contactId: string, displayName: string}} person The participant.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		openMessage(person) {
			this.notice = ''
			this.problem = ''
			this.writingTo = {
				id: person.contactId,
				displayName: person.displayName,
			}
		},

		/**
		 * The message went: close the dialog and say where the conversation is.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t10
		 */
		messageSent() {
			this.writingTo = null
			this.notice = this.words.messageSent
		},

		/**
		 * Start editing the goal or the note.
		 *
		 * @param {string} field `goal`, `note` or, for the owner (Plan bewerken), `title`.
		 * @param {string} value Its current text.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		edit(field, value) {
			this.editing = field
			this.draft = value
		},

		/**
		 * Save the goal or the note.
		 *
		 * @param {string} field `goal` or `note`.
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async saveField(field) {
			if (await this.run('update', { data: { [field]: this.draft } })) {
				this.editing = ''
			}
		},

		/**
		 * Save the end date. Owner only; the server refuses anyone else.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t05
		 */
		async saveEnd() {
			await this.run('update', { data: { endDate: this.endDraft } })
		},

		/**
		 * Mark the plan done.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async finish() {
			await this.run('update', { data: { status: 'done' } })
		},

		/**
		 * Delete the plan, then go back to the list.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async destroy() {
			const answer = await plansApi(this.api).planAction('delete', {
				id: this.planId,
			})
			if (!answer.ok) {
				this.problem = this.words.failed
				return
			}
			this.$emit('back')
		},

		/**
		 * Open the action dialog for an action of the plan, or empty to add one.
		 *
		 * @param {object|null} action The action as the plan lists it.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		openAction(action) {
			this.notice = ''
			this.actionOpen = {
				action: action
					? {
							...action,
							plan: this.planId,
							planTitle: this.plan.title,
							role: 'member',
							mayDelete:
								this.plan.isOwner || action.owner === this.viewer,

							readOnly: !this.plan.canEdit,
							assignees: this.assignees,
						}
					: null,
			}
		},

		/**
		 * The dialog saved or deleted: say so and read the plan again.
		 *
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async actionClosed() {
			this.actionOpen = null
			this.notice = this.words.saved
			this.$emit('changed')
			await this.load()
		},

		/**
		 * "Eenmalig, nog 6 dagen": the kind and how long an open action has left.
		 *
		 * @param {{kind: string, endDate: string, status: string}} action The action.
		 * @return {string} The line.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		actionLine(action) {
			const kind = this.actionWords[action.kind] || action.kind
			const left = daysLeftLine(
				action,
				new Date().toISOString().slice(0, 10),
				this.actionWords,
			)
			return left ? `${kind}, ${left}` : kind
		},

		/**
		 * @param {string} status `todo`, `doing` or `done`.
		 * @return {string} The status in words.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		statusWord(status) {
			return this.actionWords[status] || status
		},

		/**
		 * @param {{assignee: string, assigneeName: string}} action The action.
		 * @return {string} "Sanne (u)" for the viewer, else the name.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		whoName(action) {
			return action.assignee === this.viewer
				? `${action.assigneeName} (${this.actionWords.you})`
				: action.assigneeName
		},

		/**
		 * Add the chosen contact to the plan.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async addPerson() {
			if (
				this.newPerson !== ''
				&& (await this.run('addParticipants', {
					data: { contactIds: [this.newPerson] },
				}))
			) {
				this.newPerson = ''
			}
		},

		/**
		 * Take a participant off the plan.
		 *
		 * @param {{ref: string}} person The participant.
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t04
		 */
		async removePerson(person) {
			await this.run('removeParticipant', { ref: person.ref })
		},

		/**
		 * Save the plan as a PDF.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t06
		 */
		async pdf() {
			this.problem = ''
			const answer = await plansApi(this.api).downloadPlanPdf(
				this.planId,
				this.plan.title,
			)
			if (!answer.ok) {
				this.problem =
					answer.status === 503
						? this.words.pdfUnavailable
						: this.words.failed
			}
		},
	},
}
</script>

<style scoped>
.pq-plan > * + *,
.pq-plan section > * + * {
	margin-block-start: var(--utrecht-space-block-md, 1rem);
}

.pq-plan__head,
.pq-plan__add,
.pq-plan__owner {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
}

.pq-plan__tag {
	padding: 0 var(--utrecht-space-inline-sm, 0.5rem);
	border: var(--utrecht-border-width-sm, 1px) solid
		var(--utrecht-color-grey-80, currentcolor);
	border-radius: 999px;
}

.pq-plan__back {
	background: none;
	border: 0;
	padding: 0;
	cursor: pointer;
	text-decoration: underline;
}

.pq-plan textarea {
	inline-size: 100%;
}

.pq-plan__section-head {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
}

.pq-plan__actions {
	inline-size: 100%;
}

.pq-plan__action-title {
	display: block;
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-plan__action-title[data-done] {
	text-decoration: line-through;
}

.pq-plan__action-sub {
	display: block;
	font-size: var(--utrecht-typography-scale-sm-font-size, 0.875rem);
}

.pq-plan__status {
	display: inline-block;
	padding: 0.125rem 0.5rem;
	border-radius: 999px;
	background: var(
		--nldesign-color-primary-light,
		var(--utrecht-color-grey-95, transparent)
	);
	font-size: 0.875em;
	white-space: nowrap;
}

.pq-plan__status[data-status='done'] {
	background: var(
		--utrecht-feedback-success-background-color,
		var(--nldesign-color-success-light, transparent)
	);
}

/*
 * Board Plan (shared-plans-with-a-caseworker T10): the plan in a main column
 * (goal, actions, notes, files) and a side column of panels (participants,
 * end date, the owner's actions); one column on a narrow screen.
 */
.pq-plan__body {
	display: grid;
	grid-template-columns: minmax(0, 1fr) minmax(14rem, 18rem);
	align-items: start;
	gap: var(--utrecht-space-block-lg, 1.5rem);
}

@media (max-width: 52rem) {
	.pq-plan__body {
		grid-template-columns: minmax(0, 1fr);
	}
}

.pq-plan__main > * + *,
.pq-plan__side > * + * {
	margin-block-start: var(--utrecht-space-block-lg, 1.5rem);
}

.pq-plan__panel {
	padding: var(--utrecht-space-block-md, 1rem);
	border: 1px solid
		var(
			--nldesign-color-border-light,
			var(
				--utrecht-color-grey-80,
				color-mix(in srgb, currentcolor 18%, transparent)
			)
		);
	border-radius: var(--utrecht-border-radius-md, 0.375rem);
}

.pq-plan__panel h2 {
	margin-block-start: 0;
	font-size: 1.125em;
}

.pq-plan__end-date {
	display: block;
	font-size: 1.25em;
}

.pq-plan__ending {
	display: inline-block;
	margin-block-start: 0.25rem;
	padding: 0.125rem 0.5rem;
	border-radius: 999px;
	background: var(
		--utrecht-feedback-danger-background-color,
		var(--nldesign-color-error-light, transparent)
	);
	color: var(--utrecht-feedback-danger-color, currentcolor);
	font-size: 0.875em;
}

.pq-plan__panel .pq-plan__add input {
	inline-size: 100%;
}

.pq-plan__sr {
	position: absolute;
	inline-size: 1px;
	block-size: 1px;
	overflow: hidden;
	clip-path: inset(50%);
}

.pq-plan__file-input {
	display: none;
}

.pq-plan__files {
	list-style: none;
	margin: 0;
	padding: 0;
}

.pq-plan__file {
	display: flex;
	flex-wrap: wrap;
	align-items: baseline;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	padding-block: var(--utrecht-space-block-sm, 0.5rem);
	border-block-end: var(--utrecht-border-width-sm, 1px) solid
		var(--utrecht-color-grey-80, currentcolor);
}

.pq-plan__file details {
	flex-basis: 100%;
}

/* Board Plan: the file's icon before its name, in the accent colour. */
.pq-plan__file-icon {
	flex: none;
	align-self: center;
	fill: var(--nldesign-color-accent, currentcolor);
}

.pq-plan__file-name {
	background: none;
	border: 0;
	padding: 0;
	cursor: pointer;
	text-decoration: underline;
}

.pq-plan__error {
	color: var(--utrecht-feedback-danger-color, currentcolor);
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

/* The note as the Plan board draws it: a muted card, its author and date under it. */
.pq-plan__note {
	padding: 0.75rem 1rem;
	border-radius: var(--nldesign-website-border-radius, 0.25rem);
	background: var(
		--thematiq-surface-color,
		var(--nldesign-color-background-hover, #f3f4f6)
	);
}

.pq-plan__meta {
	margin: 0 0 0.5rem;
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

.pq-plan__meta-part + .pq-plan__meta-part::before {
	content: ' · ';
}

.pq-plan__people {
	padding-inline-start: 0;
	list-style: none;
}

.pq-plan__person {
	display: flex;
	align-items: flex-start;
	gap: 0.5rem;
	margin-block-end: 0.5rem;
}

.pq-plan__initials {
	display: inline-grid;
	flex: none;
	place-items: center;
	inline-size: 2rem;
	block-size: 2rem;
	border-radius: 50%;
	background: var(
		--nldesign-color-primary-light,
		var(--utrecht-color-grey-90, Canvas)
	);
	font-size: 0.75em;
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-plan__who {
	display: flex;
	flex-direction: column;
}

.pq-plan__person-sub {
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

.pq-plan__version {
	display: inline-block;
	margin-inline: 0.5rem;
	padding: 0 0.5rem;
	border-radius: 999px;
	font-size: 0.75rem;
	background: var(
		--nldesign-color-primary-light,
		var(--utrecht-color-grey-90, Canvas)
	);
}

/* Board Plan: each link under a panel on its own line, in the panel's own weight. */
.pq-plan__panel-link {
	display: block;
	font-weight: 600;
}

.pq-plan__panel-note {
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}

.pq-plan__note-meta {
	margin: 0.5rem 0 0;
	font-size: 0.875rem;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
}
</style>
