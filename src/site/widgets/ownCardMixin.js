// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a signed-in card of the Mijn omgeving group shares that reads no
// collection (the account page's cards): the props a placement names, the
// shell's data the grid hands down after them, the signed-out prompt's props
// and the translator. The card registers SignInPrompt itself: a .js mixin
// cannot import a .vue file the node spec loader reads. Signed out the
// shell hands down nothing, so `signedIn` is false.
//
// @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007

import { mijnTranslator } from '../components/mijn/translator.js'
import { ownShell } from './ownData.js'

export default {
	props: {
		/** The card's heading. */
		label: { type: String, default: '' },
		/** The signed-in shell's data, handed down after the authored props. */
		mijn: { type: Object, default: null },
		/** The ways in a signed-out visitor is offered. */
		signInRoutes: { type: Array, default: () => [] },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

	computed: {
		/**
		 * @return {object|null} The signed-in shell, or null signed out.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		shell() {
			return ownShell(this.mijn)
		},

		/**
		 * @return {boolean} Whether the visitor is signed in.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		signedIn() {
			return this.shell !== null
		},

		/**
		 * @return {object} The sign-in prompt's props.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		promptProps() {
			return {
				label: this.label,
				signInRoutes: this.signInRoutes,
				locale: this.locale,
			}
		},

		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		tr() {
			return mijnTranslator(
				this.mijn?.t || null,
				this.mijn?.locale || this.locale,
			)
		},
	},
}
