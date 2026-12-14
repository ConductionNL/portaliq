<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"Antwoorden" under an inbox message that its app lets the resident answer
	(inbox-reply-with-attachments). The form opens in place, not in a modal: the
	subject (prefilled), the text, the action's file fields, "Versturen" and
	"Annuleren". The server builds the reply from the message; the files go in
	afterwards, and one that fails is named while the reply stays.

	On the message's own page (`inline`) the form stands open on the page as
	board MessageDetail draws it: "Reageren op dit bericht", who the reply
	reaches, the questions, the files and "Reactie versturen", no cancel.
-->
<template>
	<component
		:is="inline ? 'section' : 'div'"
		:id="inline ? base : undefined"
		class="pq-inbox-reply"
		:class="{
			'pq-inbox-reply--page': inline,
			'pq-inbox-reply--compact': compact,
		}"
		:aria-labelledby="inline ? `${base}-heading` : undefined"
		data-testid="inbox-reply">
		<button
			v-if="!open && !inline"
			type="button"
			class="utrecht-button utrecht-button--secondary-action"
			data-testid="inbox-reply-open"
			@click="show">
			{{ words.reply }}
		</button>
		<form v-else class="pq-inbox-reply__form" novalidate @submit.prevent="send">
			<h2
				v-if="inline"
				:id="`${base}-heading`"
				ref="heading"
				:class="compact ? 'sr-only' : 'utrecht-heading-2'"
				tabindex="-1">
				{{ words.replyOnPage }}
			</h2>
			<h4
				v-else
				:id="`${base}-heading`"
				ref="heading"
				class="utrecht-heading-4"
				tabindex="-1">
				{{ words.replyTo.split('{subject}').join(message.subject || '') }}
			</h4>
			<p
				v-if="inline && !compact"
				class="utrecht-paragraph pq-inbox-reply__reaches"
				data-testid="inbox-reply-reaches">
				{{ reaches }}
			</p>
			<div
				v-for="question in shownQuestions"
				:key="question.name"
				class="pq-inbox-reply__question">
				<label
					class="utrecht-form-label"
					:for="`${base}-${question.name}`"
					>{{
						compact && question.long ? words.yourAnswer : question.label
					}}</label
				>
				<textarea
					v-if="question.long"
					:id="`${base}-${question.name}`"
					v-model="values[question.name]"
					class="utrecht-textarea"
					rows="5"
					:aria-invalid="errors[question.name] ? 'true' : 'false'" />
				<input
					v-else
					:id="`${base}-${question.name}`"
					v-model="values[question.name]"
					class="utrecht-textbox"
					type="text"
					:aria-invalid="errors[question.name] ? 'true' : 'false'" />
				<p
					v-if="errors[question.name]"
					class="utrecht-form-field-error-message"
					role="alert">
					{{ errors[question.name] }}
				</p>
			</div>
			<div
				v-for="field in fileFieldsOf"
				:key="field.name"
				class="pq-inbox-reply__question">
				<p
					:id="`${base}-${field.name}-label`"
					:class="compact ? 'sr-only' : 'utrecht-form-label'">
					{{ field.label }}
				</p>
				<FileUpload
					:id="`${base}-${field.name}`"
					:files="files[field.name] || []"
					:multiple="field.multiple"
					:accept="field.accept"
					:labelledBy="`${base}-${field.name}-label`"
					:buttonLabel="compact ? words.addDocument : words.chooseFile"
					:limitText="limitText(field)"
					:disabled="sending"
					@pick="files = { ...files, [field.name]: $event }" />
			</div>
			<p
				v-if="failed"
				class="utrecht-paragraph"
				role="alert"
				data-testid="inbox-reply-failed">
				{{ words.couldNot }}
			</p>
			<div class="pq-inbox-reply__actions">
				<button
					type="submit"
					class="utrecht-button utrecht-button--primary-action"
					:disabled="sending"
					data-testid="inbox-reply-send">
					{{
						compact
							? words.sendAnswer
							: inline
								? words.sendReply
								: words.send
					}}
				</button>
				<button
					v-if="!inline"
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					:disabled="sending"
					data-testid="inbox-reply-cancel"
					@click="open = false">
					{{ words.cancel }}
				</button>
			</div>
		</form>
		<p
			v-if="notice"
			class="utrecht-paragraph"
			role="status"
			data-testid="inbox-reply-notice">
			{{ notice }}
		</p>
	</component>
</template>

<script>
import FileUpload from '../forms/FileUpload.vue'
import { readsEnglish } from '../../../shared/readingLanguage.js'
import {
	replyFileFields,
	replyQuestions,
	replyStart,
	sendReply,
	sentMessage,
} from '../../pages/inbox/reply.js'

// This component loads on demand, so its words are its own rather than part of the
// site's shared bundle, which has a size budget.
const STRINGS = {
	nl: {
		reply: 'Antwoorden',
		replyTo: 'Antwoord op: {subject}',
		replyOnPage: 'Reageren op dit bericht',
		reachesCase: 'Uw reactie komt bij de behandelaar van zaak {number}.',
		reachesSender: 'Uw reactie komt bij de afzender van dit bericht.',
		sendReply: 'Reactie versturen',
		yourAnswer: 'Uw antwoord',
		sendAnswer: 'Verstuur antwoord',
		addDocument: 'Document toevoegen',
		chooseFile: 'Bestand kiezen',
		largest: 'Grootste bestand: {size} MB',
		couldNot: 'Uw antwoord kon niet worden verstuurd. Probeer het opnieuw.',
		send: 'Versturen',
		cancel: 'Annuleren',
		sent: 'Uw antwoord is verstuurd.',
		partial:
			'Uw antwoord is verstuurd, maar {name} kon niet worden toegevoegd. Voeg het opnieuw toe bij de zaak.',
	},
	en: {
		reply: 'Reply',
		replyTo: 'Reply to: {subject}',
		replyOnPage: 'Reply to this message',
		reachesCase: 'Your reply reaches the handler of case {number}.',
		reachesSender: 'Your reply reaches the sender of this message.',
		sendReply: 'Send reply',
		yourAnswer: 'Your answer',
		sendAnswer: 'Send answer',
		addDocument: 'Add a document',
		chooseFile: 'Choose a file',
		largest: 'Largest file: {size} MB',
		couldNot: 'Your reply could not be sent. Try again.',
		send: 'Send',
		cancel: 'Cancel',
		sent: 'Your reply has been sent.',
		partial:
			'Your reply has been sent, but {name} could not be added. Add it again from the case.',
	},
}

/**
 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
 */
export default {
	name: 'InboxReply',
	components: { FileUpload },
	props: {
		/** The message being answered, with its `_source`. */
		message: { type: Object, required: true },
		/** The reply declaration from `message._source.reply`. */
		reply: { type: Object, required: true },
		/** The portal api (`replyToMessage`, `uploadFieldFile`). */
		api: { type: Object, required: true },
		/** The language, `nl` or `en`. */
		locale: { type: String, default: 'nl' },
		/** A stable id for the form's elements. */
		idBase: { type: String, default: 'pq-inbox-reply' },
		/** The form stands open on the message's own page (board MessageDetail). */
		inline: { type: Boolean, default: false },
		/**
		 * With `inline`: the form inside an open message (board
		 * frankendesk/PtMessages): only the answer text, labelled "Uw
		 * antwoord", the subject kept from the message, no line on who it
		 * reaches, "Document toevoegen" and "Verstuur antwoord".
		 */
		compact: { type: Boolean, default: false },
		/** The number of the case the message is about, '' for none. */
		caseNumber: { type: String, default: '' },
	},

	data() {
		return {
			open: false,
			sending: false,
			failed: false,
			notice: '',
			values: {},
			files: {},
			errors: {},
		}
	},

	computed: {
		/**
		 * @return {string} The id prefix.
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
		 */
		base() {
			return this.idBase
		},

		/**
		 * @return {Array<object>} The questions.
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
		 */
		questions() {
			return replyQuestions(this.reply)
		},

		/**
		 * @return {Array<object>} The questions the form shows: in the compact form only the text itself.
		 * @spec openspec/changes/archive/2026-12-10-inbox-split-record-filters/tasks.md#t3
		 */
		shownQuestions() {
			if (!this.compact) {
				return this.questions
			}
			const long = this.questions.filter((question) => question.long)
			return long.length > 0 ? long.slice(0, 1) : this.questions
		},

		/**
		 * @return {object} The words in the page language.
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
		 */
		words() {
			return STRINGS[readsEnglish(this.locale) ? 'en' : 'nl']
		},

		/**
		 * @return {Array<object>} The file fields.
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
		 */
		fileFieldsOf() {
			return replyFileFields(this.reply)
		},

		/**
		 * @return {string} Who an answer on the page reaches: the case's handler, else the sender.
		 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T11
		 */
		reaches() {
			return this.caseNumber
				? this.words.reachesCase.split('{number}').join(this.caseNumber)
				: this.words.reachesSender
		},
	},

	created() {
		if (this.inline) {
			this.prepare()
		}
	},

	methods: {
		/**
		 * Open the form with the subject filled in and put focus on its heading.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
		 */
		show() {
			this.prepare()
			this.open = true
			this.focusForm()
		},

		/**
		 * Fill the form in afresh: the subject from the message, no files, no errors.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T11
		 */
		prepare() {
			this.values = replyStart(this.message, this.reply)
			this.files = {}
			this.errors = {}
			this.failed = false
			this.notice = ''
		},

		/**
		 * Put focus on the form's heading, so a screen reader starts there.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/tasks.md#T11
		 */
		focusForm() {
			this.$nextTick(() => {
				if (this.$refs.heading) {
					this.$refs.heading.focus()
				}
			})
		},

		/**
		 * The size limit of a file field as a sentence.
		 *
		 * @param {{maxSizeMb: number}} field The file field.
		 * @return {string} The sentence, or ''.
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t05
		 */
		limitText(field) {
			return field.maxSizeMb > 0
				? this.words.largest.split('{size}').join(String(field.maxSizeMb))
				: ''
		},

		/**
		 * Send the reply and its files; close with a confirmation, or say which
		 * file was not added while keeping the reply.
		 *
		 * @return {Promise<void>} Resolves when sent or refused.
		 * @spec openspec/changes/archive/2026-10-09-inbox-reply-with-attachments/tasks.md#t06
		 */
		async send() {
			this.sending = true
			this.failed = false
			this.errors = {}
			const result = await sendReply(this.api, {
				message: this.message,
				reply: this.reply,
				values: this.values,
				filesByField: this.files,
			})
			this.sending = false
			if (!result.ok) {
				this.errors = result.errors
				this.failed = Object.keys(result.errors).length === 0
				return
			}
			this.open = false
			const notice = sentMessage(result.failed, {
				sent: this.words.sent,
				partial: this.words.partial,
			})
			if (this.inline) {
				this.prepare()
			}
			this.notice = notice
		},
	},
}
</script>

<style scoped>
/* On the message's own page: the questions one under the other, the text
   box as wide as the column allows, the buttons on one line. */
.pq-inbox-reply--page .pq-inbox-reply__form {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
}

.pq-inbox-reply--page .pq-inbox-reply__question {
	display: flex;
	flex-direction: column;
	gap: 0.5rem;
}

.pq-inbox-reply--page .utrecht-textarea {
	box-sizing: border-box;
	inline-size: 100%;
	max-inline-size: 40rem;
}

.pq-inbox-reply--page .pq-inbox-reply__reaches {
	margin: 0;
}

.pq-inbox-reply--page .pq-inbox-reply__actions {
	display: flex;
	flex-wrap: wrap;
	gap: 0.75rem;
}
</style>
