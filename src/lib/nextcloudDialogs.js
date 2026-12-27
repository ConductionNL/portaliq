/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * `@nextcloud/dialogs` as the one chunk that `lazyDialogs.js` loads on first
 * use. Since version 8 the package imports its own stylesheets, so there is no
 * `style.css` entry to import here any more.
 */

export * from '@nextcloud/dialogs'
