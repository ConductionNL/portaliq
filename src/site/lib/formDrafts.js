/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The draft client lives in src/shared, so the embed frame's own bundle can
 * use it too; the site keeps importing it from here.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

export {
	dayInWords,
	followResumedCode,
	ownFormDraft,
	restoredValues,
	resumeFormDraft,
	saveDraftInto,
	saveFormDraft,
} from '../../shared/formDrafts.js'
