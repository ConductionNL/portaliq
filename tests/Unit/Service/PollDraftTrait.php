<?php

/**
 * Builds a PollDraft from named fields for the poll tests.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PollDraft;

trait PollDraftTrait {

	/**
	 * A draft with the given fields set.
	 *
	 * @param array<string, mixed> $fields Property name to value.
	 *
	 * @return PollDraft
	 */
	private function draft(array $fields): PollDraft {
		$draft = new PollDraft();
		foreach ($fields as $name => $value) {
			$draft->$name = $value;
		}

		return $draft;
	}//end draft()
}//end trait
