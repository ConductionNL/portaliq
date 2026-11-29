<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
  NewsItemDialog: write or change one news item and choose who it is for.

  Its own file per ADR-004's modal-isolation rule. Spawned by the News page's
  `New news item` and `Change` handlers (src/lib/newsAuthoring.js,
  createNewsHandlers). It saves through `submit`, closes with the success
  sentence, and shows a refusal where staff can correct it; cancelled, it
  closes with nothing.

  The school and group choices come from the school app (GET
  /api/news/audiences). When the school app offers no choices, the screen
  asks for the school's or groups' reference instead.

  @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
-->
<template>
	<CnDialog
		:look="look"
		:name="
			item ? t('portaliq', 'Change news item') : t('portaliq', 'New news item')
		"
		:eyebrow="eyebrow"
		size="normal"
		data-testid="news-item-dialog"
		@closing="$emit('close', null)">
		<div class="news-item">
			<NcTextField
				v-model="form.title"
				:label="t('portaliq', 'Title')"
				data-testid="news-item-title" />
			<NcTextArea
				v-model="form.body"
				:label="t('portaliq', 'Text')"
				:helperText="t('portaliq', 'Readers see this text on the portal.')"
				resize="vertical"
				data-testid="news-item-body" />

			<fieldset
				v-if="form.audience !== 'children'"
				class="news-item__audience">
				<legend>{{ t('portaliq', 'Who is this news for?') }}</legend>
				<NcCheckboxRadioSwitch
					v-model="form.audience"
					type="radio"
					value="school"
					name="news-item-audience"
					data-testid="news-item-audience-school">
					{{ t('portaliq', 'Everyone on the portal') }}
				</NcCheckboxRadioSwitch>
				<NcCheckboxRadioSwitch
					v-model="form.audience"
					type="radio"
					value="groups"
					name="news-item-audience"
					data-testid="news-item-audience-groups">
					{{ t('portaliq', 'One or more groups') }}
				</NcCheckboxRadioSwitch>
			</fieldset>
			<NcNoteCard v-else type="info">
				{{
					t(
						'portaliq',
						'This news item is for specific people. You can change the text, not who it is for.',
					)
				}}
			</NcNoteCard>

			<template v-if="form.audience === 'school'">
				<NcSelect
					v-if="options.schools.length > 0"
					v-model="school"
					:options="options.schools"
					label="label"
					:inputLabel="t('portaliq', 'Portal')"
					:clearable="false"
					data-testid="news-item-school" />
				<NcTextField
					v-else
					v-model="form.schoolRef"
					:label="t('portaliq', 'Portal reference')"
					:helperText="
						t(
							'portaliq',
							'There is no list of portals to choose from. Enter the portal\'s reference.',
						)
					"
					data-testid="news-item-school-ref" />
			</template>
			<NcSelect
				v-else-if="form.audience === 'groups'"
				v-model="groups"
				:options="options.groups"
				label="label"
				multiple
				:taggable="options.groups.length === 0"
				:inputLabel="t('portaliq', 'Groups')"
				:placeholder="
					options.groups.length === 0
						? t('portaliq', 'Enter a group reference')
						: ''
				"
				data-testid="news-item-groups" />

			<NcSelect
				v-if="events.length > 0"
				v-model="event"
				:options="events"
				label="label"
				:inputLabel="t('portaliq', 'Event to sign up for')"
				:placeholder="t('portaliq', 'No event')"
				data-testid="news-item-event" />

			<p class="news-item__hint">
				{{
					t(
						'portaliq',
						'Save keeps the item as a draft. You publish it in the list, with Publish in the row menu.',
					)
				}}
			</p>
			<ul v-if="missing.length > 0" class="news-item__missing" role="alert">
				<li v-for="sentence in missing" :key="sentence">
					{{ t('portaliq', sentence) }}
				</li>
			</ul>
			<p v-if="refusal" class="news-item__missing" role="alert">
				{{ refusal }}
			</p>
		</div>

		<template #actions>
			<NcButton @click="$emit('close', null)">
				{{ t('portaliq', 'Cancel') }}
			</NcButton>
			<NcButton
				variant="primary"
				:disabled="busy"
				data-testid="news-item-save"
				@click="confirm">
				{{ t('portaliq', 'Save') }}
			</NcButton>
		</template>
	</CnDialog>
</template>

<script>
import { CnDialog } from '@conduction/nextcloud-vue'
import { translate as t } from '@nextcloud/l10n'
import {
	NcButton,
	NcCheckboxRadioSwitch,
	NcNoteCard,
	NcSelect,
	NcTextArea,
	NcTextField,
} from '@nextcloud/vue'
import { emptyForm, formFromItem, missingFields } from '../lib/newsAuthoring.js'
import { closeOrRefuse } from './submitDialog.js'

export default {
	name: 'NewsItemDialog',

	components: {
		NcButton,
		NcCheckboxRadioSwitch,
		CnDialog,
		NcNoteCard,
		NcSelect,
		NcTextArea,
		NcTextField,
	},

	props: {
		/** The look to draw in; a spawned dialog gets the app's (src/lib/dialogLook.js). */
		look: {
			type: String,
			default: undefined,
		},

		/** The news item to change, or null for a new one. */
		item: {
			type: Object,
			default: null,
		},

		/** The school and group choices, `{schools, groups}` of `{id, label}`. */
		options: {
			type: Object,
			default: () => ({ schools: [], groups: [] }),
		},

		/**
		 * The events the item may carry the sign-up of, `{id, label}`; none
		 * hides the choice (event-sign-up-by-a-pupil-with-seats task 4).
		 */
		events: {
			type: Array,
			default: () => [],
		},

		/** Saves the form; answers `{ok, message}`. */
		submit: {
			type: Function,
			required: true,
		},
	},

	emits: ['close'],

	data() {
		return {
			form: this.item ? formFromItem(this.item) : emptyForm(),
			missing: [],
			refusal: '',
			busy: false,
		}
	},

	computed: {
		/**
		 * The line above the title: the list, and for an item that exists its
		 * state (PtNieuwsbericht "Nieuws, concept").
		 *
		 * @return {string}
		 * @spec openspec/specs/staff-news/spec.md#requirement-the-news-dialog-names-the-list-and-the-items-state-above-its-title
		 */
		eyebrow() {
			if (!this.item) {
				return t('portaliq', 'News')
			}
			return this.item.status === 'published'
				? t('portaliq', 'News, published')
				: t('portaliq', 'News, draft')
		},

		/** The chosen school as an option, read and written through the form. */
		school: {
			/**
			 * @return {object|null}
			 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
			 */
			get() {
				return this.optionFor(this.options.schools, this.form.schoolRef)
			},

			/**
			 * @param {object|null} option The chosen school.
			 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
			 */
			set(option) {
				this.form.schoolRef = option?.id || ''
			},
		},

		/** The chosen event as an option, read and written through the form. */
		event: {
			/**
			 * @return {object|null}
			 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/tasks.md#task-4
			 */
			get() {
				return this.optionFor(this.events, this.form.eventRef)
			},

			/**
			 * @param {object|null} option The chosen event; null clears it.
			 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/tasks.md#task-4
			 */
			set(option) {
				this.form.eventRef = option?.id || ''
			},
		},

		/** The chosen groups as options, read and written through the form. */
		groups: {
			/**
			 * @return {Array<object>}
			 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
			 */
			get() {
				return this.form.groupRefs.map((ref) =>
					this.optionFor(this.options.groups, ref),
				)
			},

			/**
			 * @param {Array} selected The chosen groups.
			 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
			 */
			set(selected) {
				this.form.groupRefs = (selected || [])
					.map((option) =>
						typeof option === 'string'
							? option
							: option?.id || option?.label || '',
					)
					.filter((ref) => ref !== '')
			},
		},
	},

	/**
	 * A single school needs no choosing.
	 *
	 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
	 */
	created() {
		if (!this.item && this.options.schools.length === 1) {
			this.form.schoolRef = this.options.schools[0].id
		}
	},

	methods: {
		t,

		/**
		 * The option for a reference, or one showing the reference itself.
		 *
		 * @param {Array} list The options.
		 * @param {string} ref The reference.
		 * @return {object|null}
		 *
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
		 */
		optionFor(list, ref) {
			if (!ref) {
				return null
			}
			return (
				list.find((option) => option.id === ref) || { id: ref, label: ref }
			)
		},

		/**
		 * Save, then close on success; else say what is missing or refused.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-10-07-staff-news-screen/tasks.md#T4
		 */
		async confirm() {
			this.missing = missingFields(this.form)
			this.refusal = ''
			if (this.missing.length > 0) {
				return
			}
			this.busy = true
			const outcome = await this.submit({ ...this.form })
			closeOrRefuse(this, outcome)
		},
	},
}
</script>

<style scoped>
.news-item {
	display: flex;
	flex-direction: column;
	gap: calc(var(--default-grid-baseline) * 3);
}

.news-item__audience {
	border: none;
	margin: 0;
	padding: 0;
}

.news-item__audience legend {
	font-weight: bold;
	margin-bottom: var(--default-grid-baseline);
}

.news-item__hint {
	color: var(--color-text-maxcontrast);
	margin: 0;
}

.news-item__missing {
	color: var(--color-error-text);
	margin: 0;
	padding-inline-start: calc(var(--default-grid-baseline) * 4);
}
</style>
