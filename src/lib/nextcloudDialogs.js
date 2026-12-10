/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * `@nextcloud/dialogs` with its stylesheet, as the one chunk that
 * `lazyDialogs.js` loads on first use. Without the stylesheet a toast is
 * drawn as bare text in the page's top left corner; the entry used to get it
 * only by way of ArticleEditModal.vue.
 */

import '@nextcloud/dialogs/style.css'

export * from '@nextcloud/dialogs'
