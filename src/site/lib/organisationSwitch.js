// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The organisations the signed-in person reads for, for the account menu's
// switch (headerTools.organisationSwitch, board conduction/PtChrome). Kept
// here rather than in the shell's data so the shell does not grow.

import { shallowRef } from 'vue'

export const organisations = shallowRef([])

/**
 * Read the person's organisations; none without the organisation calls.
 *
 * @param {{listOrganisations: () => Promise<Array<object>>}|null} api From createOrganisationApi(), or null when the switch is off.
 * @return {Promise<void>} Resolves when read.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
 */
export async function loadOrganisations(api) {
	organisations.value = api ? await api.listOrganisations() : []
}

/**
 * Forget the organisations, on signing out.
 *
 * @return {void}
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
 */
export function forgetOrganisations() {
	organisations.value = []
}

/**
 * Read for another organisation: the server checks and stores the choice,
 * then the page loads again so every read takes it.
 *
 * @param {{chooseOrganisation: (clientId: string) => Promise<boolean>}|null} api From createOrganisationApi().
 * @param {string} clientId The chosen organisation's client id.
 * @return {Promise<void>} Resolves when chosen.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-from-the-account-menu
 */
export async function chooseOrganisation(api, clientId) {
	if (api && (await api.chooseOrganisation(clientId))) {
		window.location.reload()
	}
}
