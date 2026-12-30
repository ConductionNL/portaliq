/*!
 * SPDX-License-Identifier: EUPL-1.2
 * Copyright (C) 2026 Conduction B.V.
 */

import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'

/**
 * The transport a settings widget hands its api: GET and PUT through
 * Nextcloud's axios, and urls under the app's own routes.
 *
 * @return {{get: (url: string) => Promise<{data: object}>, put: (url: string, body: object) => Promise<{data: object}>, url: (path: string, params: object) => string}} The transport.
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
export function appHttpTransport() {
	return {
		get: (url) => axios.get(url),
		put: (url, body) => axios.put(url, body),
		url: (path, params) => generateUrl('/apps/portaliq' + path, params),
	}
}
