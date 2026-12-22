<?php

/**
 * The curated tool descriptors of the portaliq MCP provider.
 *
 * One method per curated tool: id, input schema, scope, reach and hints.
 *
 * @category Mcp
 * @package  OCA\Portaliq\Mcp
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-every-staff-write-action-is-a-curated-tool-governed-by-scope-and-reach
 */

declare(strict_types=1);

namespace OCA\Portaliq\Mcp;

use OCA\Portaliq\Controller\TrafficReportController;

/**
 * The curated tool descriptors of the portaliq MCP provider, one method per tool.
 *
 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-every-staff-write-action-is-a-curated-tool-governed-by-scope-and-reach
 */
class PortaliqToolCatalogue {

	/**
	 * The tool catalogue, without the approval flag getTools() adds.
	 *
	 * @return list<array<string, mixed>> Descriptors.
	 *
	 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-every-staff-write-action-is-a-curated-tool-governed-by-scope-and-reach
	 */
	public function catalogue(): array {
		return [
			$this->trafficSummary(),
			$this->updatePortalContent(),
			$this->updatePageRegions(),
			$this->applyTheme(),
			$this->publishPortalPage(),
			$this->sendPortalMessage(),
			$this->revokeOrganisationSessions(),
		];
	}//end catalogue()

	/**
	 * The `portaliq.trafficSummary` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function trafficSummary(): array {
		$text = ['type' => 'string'];
		return [
			'id' => 'portaliq.trafficSummary',
			'name' => 'Traffic summary',
			'description' => 'Page views, sessions, visitors and engaged sessions of one portal over the last 7, 30, 90 or 365 days. Administrators only.',
			'inputSchema' => [
				'type' => 'object',
				'properties' => [
					'portal' => $text,
					'days' => ['type' => 'string', 'enum' => TrafficReportController::SUMMARY_DAYS],
				],
				'required' => ['portal'],
			],
			'scope' => 'read',
			'reach' => 'instance',
			'readOnlyHint' => true,
			'codePath' => 'TrafficReportController::summary',
		];
	}//end trafficSummary()

	/**
	 * The `portaliq.updatePortalContent` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function updatePortalContent(): array {
		$text = ['type' => 'string'];
		return [
			'id' => 'portaliq.updatePortalContent',
			'name' => 'Update portal content',
			'description' => "Change a page's unpublished draft, a menu or a glossary term. A page draft is not visible on the "
				. "portal until it is published. Content editors only.",
			'inputSchema' => [
				'type' => 'object',
				'properties' => [
					'schema' => ['type' => 'string', 'enum' => array_keys(PortaliqToolProvider::CONTENT_FIELDS)],
					'id' => $text,
					'fields' => ['type' => 'object'],
				],
				'required' => ['schema', 'id', 'fields'],
			],
			'scope' => 'update',
			'reach' => 'instance',
			'idempotentHint' => true,
			'codePath' => 'OpenRegister objects API as used by the page editor',
		];
	}//end updatePortalContent()

	/**
	 * The `portaliq.updatePageRegions` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function updatePageRegions(): array {
		$text = ['type' => 'string'];
		return [
			'id' => 'portaliq.updatePageRegions',
			'name' => 'Update page regions',
			'description' => "Set which widgets a portal shows in each region (header, footer and the others). Unknown regions are"
				. " dropped. Content editors only.",
			'inputSchema' => [
				'type' => 'object',
				'properties' => [
					'portal' => $text,
					'regions' => ['type' => 'object'],
				],
				'required' => ['portal', 'regions'],
			],
			'scope' => 'update',
			'reach' => 'instance',
			'idempotentHint' => true,
			'codePath' => 'PortalRegionResolver::ordered over the portal object',
		];
	}//end updatePageRegions()

	/**
	 * The `portaliq.applyTheme` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function applyTheme(): array {
		$text = ['type' => 'string'];
		return [
			'id' => 'portaliq.applyTheme',
			'name' => 'Apply theme',
			'description' => 'Choose the theme of a portal. A theme with contrast findings is refused unless acceptFindings is true. Administrators only.',
			'inputSchema' => [
				'type' => 'object',
				'properties' => [
					'portal' => $text,
					'theme' => $text,
					'acceptFindings' => ['type' => 'boolean'],
				],
				'required' => ['portal', 'theme'],
			],
			'scope' => 'update',
			'reach' => 'instance',
			'idempotentHint' => true,
			'codePath' => 'PortalThemeController::update',
		];
	}//end applyTheme()

	/**
	 * The `portaliq.publishPortalPage` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function publishPortalPage(): array {
		$text = ['type' => 'string'];
		return [
			'id' => 'portaliq.publishPortalPage',
			'name' => 'Publish portal page',
			'description' => 'Publish a page: its draft becomes the live content and the page is served on the portal. Content '
				. 'editors only, after a person approves.',
			'inputSchema' => ['type' => 'object', 'properties' => ['id' => $text], 'required' => ['id']],
			'scope' => 'update',
			'reach' => 'instance',
			'codePath' => 'page editor publish (draftBody to body, status published)',
		];
	}//end publishPortalPage()

	/**
	 * The `portaliq.sendPortalMessage` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function sendPortalMessage(): array {
		$text = ['type' => 'string'];
		return [
			'id' => 'portaliq.sendPortalMessage',
			'name' => 'Send portal message',
			'description' => "Put a message in one resident's or supplier's portal inbox. Administrators only, after a person approves.",
			'inputSchema' => [
				'type' => 'object',
				'properties' => [
					'subjectRef' => $text,
					'organisation' => $text,
					'subject' => $text,
					'body' => $text,
				],
				'required' => ['subjectRef', 'organisation', 'subject', 'body'],
			],
			'scope' => 'create',
			'reach' => 'external',
			'codePath' => 'portalMessage create through the OpenRegister objects API',
		];
	}//end sendPortalMessage()

	/**
	 * The `portaliq.revokeOrganisationSessions` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function revokeOrganisationSessions(): array {
		$text = ['type' => 'string'];
		return [
			'id' => 'portaliq.revokeOrganisationSessions',
			'name' => 'Revoke organisation sessions',
			'description' => "Sign out every portal user of one organisation, for example after a stolen device. Answers how many "
				. "sessions were revoked. Administrators only, after a person approves.",
			'inputSchema' => ['type' => 'object', 'properties' => ['organisation' => $text], 'required' => ['organisation']],
			'scope' => 'delete',
			'reach' => 'instance',
			'destructiveHint' => true,
			'codePath' => 'SessionAdminController::revokeOrganisation',
		];
	}//end revokeOrganisationSessions()
}//end class
