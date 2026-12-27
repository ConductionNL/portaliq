<?php

/**
 * Tests for reading a portal's client link from its configuration.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\ClientLinkConfigReader;
use PHPUnit\Framework\TestCase;

/**
 * ClientLinkConfigReader: every required name present and well-formed, the
 * optional names defaulted, anything else no link at all.
 */
class ClientLinkConfigReaderTest extends TestCase {

	/**
	 * The required names, as mijn-commonground declares them.
	 */
	private const REQUIRED = [
		'app'           => 'pipelinq',
		'register'      => 'pipelinq',
		'contactSchema' => 'contact',
		'emailField'    => 'email',
		'clientField'   => 'client',
	];

	/**
	 * A full link keeps every name, the optional ones included.
	 *
	 * @return void
	 */
	public function testAFullLinkKeepsEveryName(): void {
		$config = (new ClientLinkConfigReader())->read(
			portal: ['clientLink' => self::REQUIRED + ['clientSchema' => 'client', 'nameField' => 'title', 'sinceField' => 'since']]
		);

		$this->assertNotNull($config);
		$this->assertSame(
			expected: ['pipelinq', 'pipelinq', 'contact', 'email', 'client', 'client', 'title', 'since'],
			actual: [
				$config->app,
				$config->register,
				$config->contactSchema,
				$config->emailField,
				$config->clientField,
				$config->clientSchema,
				$config->nameField,
				$config->sinceField,
			]
		);
	}//end testAFullLinkKeepsEveryName()

	/**
	 * Without the optional names: no client schema, 'name' as the name field, no since field.
	 *
	 * @return void
	 */
	public function testOptionalNamesDefault(): void {
		$config = (new ClientLinkConfigReader())->read(
			portal: ['clientLink' => self::REQUIRED + ['clientSchema' => 'bad name', 'nameField' => 7]]
		);

		$this->assertNotNull($config);
		$this->assertSame(expected: ['', 'name', ''], actual: [$config->clientSchema, $config->nameField, $config->sinceField]);
	}//end testOptionalNamesDefault()

	/**
	 * No link, a link that is not an object, or any required name missing or ill-formed: no link.
	 *
	 * @return void
	 */
	public function testAMissingOrIllFormedLinkIsNoLink(): void {
		$reader = new ClientLinkConfigReader();
		$this->assertNull($reader->read(portal: []));
		$this->assertNull($reader->read(portal: ['clientLink' => 'pipelinq']));
		foreach (array_keys(self::REQUIRED) as $key) {
			$missing = self::REQUIRED;
			unset($missing[$key]);
			$this->assertNull($reader->read(portal: ['clientLink' => $missing]), $key.' missing');
			$this->assertNull($reader->read(portal: ['clientLink' => [$key => '9starts-with-digit'] + self::REQUIRED]), $key.' ill-formed');
		}

		$this->assertNull($reader->read(portal: ['clientLink' => ['app' => str_repeat('a', 65)] + self::REQUIRED]));
		$this->assertNotNull($reader->read(portal: ['clientLink' => ['app' => str_repeat('a', 64)] + self::REQUIRED]));
	}//end testAMissingOrIllFormedLinkIsNoLink()
}//end class
