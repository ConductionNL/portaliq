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

import { ownShell } from './ownData.js'
import { ownSignedIn } from './ownSignedIn.js'

export default {
	// The props, `signedIn`, `promptProps` and `tr` are the shared ones.
	mixins: [ownSignedIn],

	emits: ['navigate'],

	computed: {
		/**
		 * @return {object|null} The signed-in shell, or null signed out.
		 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
		 */
		shell() {
			return ownShell(this.mijn)
		},
	},
}
