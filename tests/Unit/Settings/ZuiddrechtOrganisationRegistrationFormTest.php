<?php

/**
 * The Zuiddrecht site's organisation registration form posts to stackiq's
 * intake on this instance: its destination is an endpoint the form action
 * keeps, and the form schema declares the keys it uses.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T4
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use OCA\Portaliq\Portal\FormSubmitActions;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The organisation-registration form of zuiddrecht.json.
 *
 * @covers \OCA\Portaliq\Portal\FormSubmitActions
 * @uses   \OCA\Portaliq\Kernel\LocalEndpoint
 * @uses   \OCA\Portaliq\Contribution\FileFieldConfigNormaliser
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T4
 */
class ZuiddrechtOrganisationRegistrationFormTest extends TestCase {
	/**
	 * The form posts to stackiq's intake under `organisation`, pending, and
	 * the form action keeps that destination without a warning.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T4
	 */
	public function testTheFormPostsToStackiqsIntakeAndIsSubmittable(): void {
		$form = $this->form();

		$this->assertSame(
			expected: [
				'endpoint' => '/index.php/apps/stackiq/api/intake/register',
				'bodyKey' => 'organisation',
				'fixed' => ['registrationStatus' => 'pending'],
			],
			actual: $form['destination']
		);

		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$logger->expects($this->never())->method('warning');
		$action = (new FormSubmitActions(random: $this->createMock(originalClassName: ISecureRandom::class), logger: $logger))
			->action(row: $form, formId: 'f-organisation-registration');

		$this->assertNotNull(actual: $action);
		$this->assertSame(expected: $form['destination'], actual: $action['destination']);
		$this->assertSame(
			expected: [
				'name',
				'type',
				'registrationNumber',
				'registrationContactName',
				'registrationContactEmail',
				'website',
				'utmFirstTouch',
				'utmLastTouch',
				'referrer',
			],
			actual: $action['fields']
		);
	}//end testTheFormPostsToStackiqsIntakeAndIsSubmittable()

	/**
	 * The form schema declares every destination key the form uses.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T4
	 */
	public function testTheFormSchemaDeclaresTheDestinationKeysTheFormUses(): void {
		$register   = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/portaliq_register.json'), true);
		$properties = $register['components']['schemas']['form']['properties']['destination']['properties'];

		foreach (array_keys($this->form()['destination']) as $key) {
			$this->assertArrayHasKey(key: $key, array: $properties, message: 'the form schema declares destination.' . $key);
		}
	}//end testTheFormSchemaDeclaresTheDestinationKeysTheFormUses()

	/**
	 * The organisation-registration form of the Zuiddrecht site.
	 *
	 * @return array<string, mixed>
	 */
	private function form(): array {
		$site = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/sites/zuiddrecht.json'), true);
		foreach ($site['forms'] as $form) {
			if (($form['externalReference'] ?? null) === 'organisation-registration') {
				return $form;
			}
		}

		$this->fail(message: 'zuiddrecht.json has no organisation-registration form');
	}//end form()
}//end class
