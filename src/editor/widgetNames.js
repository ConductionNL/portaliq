/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The names and descriptions of the widget picker's cards in the editor's
 * language. The portal widgets describe themselves in English source strings
 * (portalWidgetEntries.js, the `nl*` metas); their translations sit in the
 * site catalogue's widget strings, `src/shared/i18n/widgets`. Only the editor
 * imports this module, so a visitor's entry never carries them.
 */

import { createTranslator, extendCatalogue } from '../shared/i18n/index.js'
import de from '../shared/i18n/widgets/de.json'
import fr from '../shared/i18n/widgets/fr.json'
import nl from '../shared/i18n/widgets/nl.json'
import { baseLanguage } from './editorLanguage.js'

extendCatalogue({ nl, fr, de })

/**
 * A translator for the picker's cards in a language; English for a language
 * the catalogue does not carry.
 *
 * @param {string} language A language tag, such as `nl` or `de_DE`.
 * @return {(key: string) => string} The translator.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-widget-pickers-cards-read-in-the-editors-language
 */
export function widgetWords(language) {
	return createTranslator(baseLanguage(language) || 'en')
}

