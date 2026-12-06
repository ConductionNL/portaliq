<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The page a form opens with (form-statements-intro-and-confirmation-mail
	REQ-FCI-001), drawn on the Zuiddrecht board FormStart: the lead, the
	"Voordat u begint" blocks as cards with an icon, and "Start", which opens
	step 1.
-->
<template>
	<div class="pq-form-intro" data-testid="form-intro">
		<div class="pq-form-intro__head">
			<h2 v-if="formName" class="utrecht-heading-2">
				{{ formName }}
			</h2>
			<p
				v-if="view.lead"
				class="utrecht-paragraph pq-form-intro__lead"
				data-testid="form-intro-lead">
				{{ view.lead }}
			</p>
		</div>
		<!-- "Voordat u begint" only above what to know: a form without blocks
		     has no empty heading (resident-identity-in-forms T09). -->
		<section
			v-if="view.blocks.length > 0"
			class="pq-form-intro__before"
			:aria-labelledby="beforeId">
			<h3 :id="beforeId" class="utrecht-heading-3">
				{{ words.before }}
			</h3>
			<section
				v-for="(block, index) in view.blocks"
				:key="index"
				class="pq-form-intro__block"
				data-testid="form-intro-block">
				<span class="pq-form-intro__icon" aria-hidden="true">
					<svg
						width="22"
						height="22"
						viewBox="0 0 24 24"
						fill="currentColor"
						focusable="false">
						<path :d="iconOf(index)" />
					</svg>
				</span>
				<div class="pq-form-intro__text">
					<h4 v-if="block.title" class="utrecht-heading-4">
						{{ block.title }}
					</h4>
					<p v-if="block.text" class="utrecht-paragraph">
						{{ block.text }}
					</p>
					<ul v-if="block.items.length > 0" class="pq-form-intro__items">
						<li v-for="item in block.items" :key="item">
							{{ item }}
						</li>
					</ul>
				</div>
			</section>
		</section>
		<!-- Board FormStart: a visitor who is not signed in chooses DigiD or goes on without. -->
		<fieldset
			v-if="signInWay"
			class="pq-form-intro__how"
			data-testid="form-intro-how">
			<legend class="pq-form-intro__how-title">
				{{ words.how }}
			</legend>
			<p class="utrecht-paragraph pq-form-intro__lead">
				{{ words.howHint }}
			</p>
			<label
				class="pq-form-intro__option"
				:class="{ 'pq-form-intro__option--chosen': choice === 'signIn' }"
				data-testid="form-intro-sign-in">
				<input
					v-model="choice"
					type="radio"
					:name="howName"
					value="signIn" />
				<span class="pq-form-intro__option-text">
					<strong>{{ words.signIn }}</strong>
					<span>{{ words.signInText }}</span>
				</span>
				<span class="pq-form-intro__badge" aria-hidden="true">DigiD</span>
			</label>
			<label
				class="pq-form-intro__option"
				:class="{ 'pq-form-intro__option--chosen': choice === 'guest' }"
				data-testid="form-intro-guest">
				<input v-model="choice" type="radio" :name="howName" value="guest" />
				<span class="pq-form-intro__option-text">
					<strong>{{ words.guest }}</strong>
					<span>{{ words.guestText }}</span>
				</span>
			</label>
		</fieldset>
		<p class="pq-form-intro__start">
			<button
				type="button"
				class="utrecht-button utrecht-button--primary-action"
				data-testid="form-intro-start"
				@click="start">
				{{ words.start }}
				<svg
					class="pq-form-intro__chevron"
					width="18"
					height="18"
					viewBox="0 0 24 24"
					fill="currentColor"
					aria-hidden="true"
					focusable="false">
					<path :d="chevron" />
				</svg>
			</button>
		</p>
		<p
			v-if="helpLine"
			class="utrecht-paragraph pq-form-intro__help"
			data-testid="form-intro-help">
			{{ helpLine }}
		</p>
	</div>
</template>

<script>
import { pageLocale } from '../../pages/inbox/translate.js'
import { introView, phoneHelpLine } from './confirmation.js'
import { ICON_PATHS, introIconPath } from './icons.js'

import '@utrecht/button-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'

/** Numbers the sections, so two forms on one page never share an id. */
let sequence = 0

const WORDS = {
	nl: {
		before: 'Voordat u begint',
		start: 'Start',
		how: 'Hoe wilt u verdergaan?',
		howHint:
			'Met DigiD is het korter en vindt u uw verzoek terug. Zonder DigiD kan ook.',
		signIn: 'Inloggen met DigiD',
		signInText:
			'Wij vullen uw naam en adres alvast in. Uw verzoek komt daarna in Mijn zaken, waar u ziet hoe het ervoor staat.',
		guest: 'Doorgaan zonder in te loggen',
		guestText:
			'U vult alles zelf in. Wij sturen alle berichten over uw verzoek naar uw e-mailadres.',
		help: 'Lukt het niet online? Bel {phone}. Wij helpen u verder.',
	},
	en: {
		before: 'Before you start',
		start: 'Start',
		how: 'How do you want to continue?',
		howHint:
			'With DigiD it is shorter and you can find your request again. Without DigiD is possible too.',
		signIn: 'Log in with DigiD',
		signInText:
			'We fill in your name and address for you. Your request then appears in My cases, where you see how it stands.',
		guest: 'Continue without logging in',
		guestText:
			'You fill in everything yourself. We send every message about your request to your e-mail address.',
		help: 'Not working online? Call {phone}. We will help you.',
	},
}

/**
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t02
 */
export default {
	name: 'FormIntro',

	inject: {
		/** The DigiD way in for a visitor who is not signed in, or null (App.vue). */
		siteFormSignInWay: { default: () => () => null },
	},

	props: {
		/** The binding's `intro`: `{lead, blocks: [{title, text, items}]}`. */
		intro: { type: Object, default: null },
		/** The form's name, shown as the heading. */
		formName: { type: String, default: '' },
		/** The reader's locale; the page language when empty. */
		locale: { type: String, default: '' },
		/** The portal's help phone (merged with the form's), for the line under "Start". */
		helpPhone: { type: String, default: '' },
	},

	emits: ['start'],

	data() {
		sequence += 1
		// DigiD is chosen first, as the board draws it.
		return { uid: sequence, choice: 'signIn' }
	},

	computed: {
		/**
		 * @return {object} The intro as a lead and blocks.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
		 */
		view() {
			return introView(this.intro) || { lead: '', blocks: [] }
		},

		/**
		 * @return {object} The words in the page language.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
		 */
		words() {
			return WORDS[pageLocale(this.locale)] || WORDS.en
		},

		/**
		 * @return {string} The id that names the "Voordat u begint" section.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		beforeId() {
			return `pq-form-intro-before-${this.uid}`
		},

		/**
		 * @return {string} The name that groups the two choices.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		howName() {
			return `pq-form-intro-how-${this.uid}`
		},

		/**
		 * @return {{href: string}|null} The DigiD way in, or null when the
		 *         visitor is signed in or the portal has no DigiD.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		signInWay() {
			const way = this.siteFormSignInWay()
			return way && way.href ? way : null
		},

		/**
		 * "Lukt het niet online? Bel ..." under "Start", as board FormStart
		 * draws it; left out when no help phone is known.
		 *
		 * @return {string} The sentence, or ''.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		helpLine() {
			return phoneHelpLine(this.words.help, this.helpPhone)
		},

		/**
		 * @return {string} The chevron after "Start", as board FormStart draws it.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		chevron() {
			return ICON_PATHS.chevron
		},
	},

	methods: {
		/**
		 * Start: to DigiD when chosen, which returns to this page; otherwise
		 * open step 1.
		 *
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		start() {
			if (this.signInWay && this.choice === 'signIn') {
				window.location.assign(this.signInWay.href)
				return
			}
			this.$emit('start')
		},

		/**
		 * The icon of a card, as board FormStart draws it.
		 *
		 * @param {number} index The card's position.
		 * @return {string} The icon's path.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		iconOf(index) {
			return introIconPath(index)
		},
	},
}
</script>

<style scoped>
/* Board FormStart: the lead under the title, then the cards. */
.pq-form-intro {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-xl, 2rem);
}

.pq-form-intro__head,
.pq-form-intro__text {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-sm, 0.5rem);
	min-width: 0;
}

.pq-form-intro__head > *,
.pq-form-intro__before > h3,
.pq-form-intro__text > *,
.pq-form-intro__start {
	margin: 0;
}

.pq-form-intro__lead {
	color: var(--nldesign-color-text-muted, inherit);
}

.pq-form-intro__before {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-lg, 1.25rem);
}

.pq-form-intro__block {
	display: flex;
	gap: var(--utrecht-space-inline-md, 1rem);
	align-items: flex-start;
	padding: 1.25rem 1.5rem;
	border-radius: 6px;
	background: var(
		--nldesign-color-background-dark,
		var(--utrecht-color-grey-90, Canvas)
	);
}

.pq-form-intro__icon {
	display: flex;
	flex: none;
	align-items: center;
	justify-content: center;
	width: 44px;
	height: 44px;
	border-radius: 50%;
	background: var(--nldesign-color-primary-light, transparent);
	color: var(--nldesign-color-primary, currentcolor);
}

.pq-form-intro__how {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-md, 0.75rem);
	margin: 0;
	padding: 0;
	border: 0;
}

.pq-form-intro__how-title {
	margin: 0 0 0.25rem;
	padding: 0;
	font-size: var(--utrecht-heading-3-font-size, 1.375rem);
	font-weight: var(--utrecht-heading-3-font-weight, 700);
}

.pq-form-intro__option {
	display: flex;
	gap: var(--utrecht-space-inline-md, 1rem);
	align-items: flex-start;
	padding: 1rem 1.25rem;
	border: 1px solid var(--nldesign-color-primary, currentcolor);
	border-radius: 4px;
	cursor: pointer;
}

.pq-form-intro__option--chosen {
	border-width: 2px;
	padding: calc(1rem - 1px) calc(1.25rem - 1px);
}

.pq-form-intro__option input {
	flex: none;
	margin: 0.2rem 0 0;
}

.pq-form-intro__option-text {
	display: flex;
	flex: 1;
	flex-direction: column;
	gap: 0.25rem;
	min-width: 0;
}

.pq-form-intro__option-text > span {
	color: var(--nldesign-color-text-muted, inherit);
}

.pq-form-intro__badge {
	display: flex;
	flex: none;
	align-items: center;
	justify-content: center;
	width: 36px;
	height: 36px;
	border-radius: 4px;
	background: #000;
	color: #fff;
	font-size: 0.625rem;
	font-weight: 700;
}

.pq-form-intro__start .utrecht-button {
	display: inline-flex;
	gap: 0.375rem;
	align-items: center;
}

.pq-form-intro__chevron {
	flex: none;
}

.pq-form-intro__help {
	margin: 0;
	color: var(--nldesign-color-text-muted, inherit);
}

.pq-form-intro__items {
	margin: 0.25rem 0 0;
	padding-inline-start: 1.375rem;
}
</style>
