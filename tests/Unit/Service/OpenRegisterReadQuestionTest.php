<?php

/**
 * OpenRegisterReadQuestion test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\OpenRegisterReadQuestion;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The read question takes the shape the handler takes.
 *
 * @covers \OCA\Portaliq\Service\OpenRegisterReadQuestion
 */
class OpenRegisterReadQuestionTest extends TestCase {


	/**
	 * A handler with named arguments gets the read, the account, the owner, RBAC and the object by name.
	 *
	 * @return void
	 */
	public function testANamedArgumentHandlerIsAskedByName(): void {
		$handler = new class {

			/**
			 * What was asked.
			 *
			 * @var array<string, mixed>
			 */
			public array $asked = [];

			/**
			 * As an older PermissionHandler::hasPermission.
			 *
			 * @param object      $schema      The schema.
			 * @param string      $action      The action.
			 * @param string|null $userId      The account.
			 * @param string|null $objectOwner The owner.
			 * @param boolean     $_rbac       RBAC.
			 * @param object|null $object      The object.
			 *
			 * @return boolean
			 */
			public function hasPermission(
				object $schema,
				string $action,
				?string $userId=null,
				?string $objectOwner=null,
				bool $_rbac=true,
				?object $object=null
			): bool {
				$this->asked = [
					'schema'      => $schema,
					'action'      => $action,
					'userId'      => $userId,
					'objectOwner' => $objectOwner,
					'rbac'        => $_rbac,
					'object'      => $object,
				];
				return true;
			}//end hasPermission()
		};
		$schema = new stdClass();
		$object = new class {

			/**
			 * @return string
			 */
			public function getOwner(): string {
				return 'school';
			}//end getOwner()
		};

		$this->assertTrue(condition: (new OpenRegisterReadQuestion())->ask(handler: $handler, schema: $schema, uid: 'fatima', object: $object));
		$this->assertSame(
			expected: ['schema' => $schema, 'action' => 'read', 'userId' => 'fatima', 'objectOwner' => 'school', 'rbac' => true, 'object' => $object],
			actual: $handler->asked
		);
	}//end testANamedArgumentHandlerIsAskedByName()


	/**
	 * An object without a string owner is asked about with no owner, so no owner bypass applies.
	 *
	 * @return void
	 */
	public function testAnObjectWithoutAStringOwnerHasNone(): void {
		$handler = new class {

			/**
			 * The owner asked with.
			 *
			 * @var string|null
			 */
			public ?string $owner = 'unset';

			/**
			 * @param object      $schema      The schema.
			 * @param string      $action      The action.
			 * @param string|null $userId      The account.
			 * @param string|null $objectOwner The owner.
			 * @param boolean     $_rbac       RBAC.
			 * @param object|null $object      The object.
			 *
			 * @return boolean
			 */
			public function hasPermission(
				object $schema,
				string $action,
				?string $userId=null,
				?string $objectOwner=null,
				bool $_rbac=true,
				?object $object=null
			): bool {
				$this->owner = $objectOwner;
				return false;
			}//end hasPermission()
		};
		$numeric = new class {

			/**
			 * @return integer
			 */
			public function getOwner(): int {
				return 7;
			}//end getOwner()
		};

		foreach ([new stdClass(), $numeric] as $object) {
			$handler->owner = 'unset';
			$this->assertFalse(condition: (new OpenRegisterReadQuestion())->ask(handler: $handler, schema: new stdClass(), uid: 'fatima', object: $object));
			$this->assertNull(actual: $handler->owner);
		}
	}//end testAnObjectWithoutAStringOwnerHasNone()
}//end class
