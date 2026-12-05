<?php

/**
 * A text block filled from the open record may say where the record stands
 * today and what comes next (board wilgenboom/Detail).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * The `status` and `next` keys of a template text block.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
 */
class TemplateTodayKeysTest extends TestCase {
	/**
	 * The child's status, as on the "Mijn kinderen" cards.
	 *
	 * @var array<string, mixed>
	 */
	private const STATUS = [
		'collection'     => 'parentExcuseRequests',
		'matchField'     => 'learnerRef',
		'fromField'      => 'dateFrom',
		'toField'        => 'dateTo',
		'label'          => 'is reported sick today',
		'tone'           => 'warning',
		'otherLabel'     => 'is at school today',
		'otherTone'      => 'positive',
		'schoolDaysOnly' => true,
	];

	/**
	 * The next lesson of the child's groups today.
	 *
	 * @var array<string, mixed>
	 */
	private const NEXT = [
		'collection'        => 'parentLessons',
		'startField'        => 'startsAt',
		'titleField'        => 'title',
		'recordGroupsField' => 'cohortId',
	];

	/**
	 * The text block after the real normaliser.
	 *
	 * @param array<string, mixed> $extra The block's keys beside the template.
	 *
	 * @return array<string, mixed>
	 */
	private function text(array $extra): array {
		$out = (new PortalManifestNormaliser())->normalise(
			[
				'collections' => [
					['id' => 'parentChildren', 'schema' => 'learner', 'fields' => ['givenName', 'groupLabel']],
					['id' => 'parentExcuseRequests', 'schema' => 'excuse-request', 'fields' => ['learnerRef', 'dateFrom', 'dateTo', 'lifecycle']],
					['id' => 'parentLessons', 'schema' => 'session', 'fields' => ['cohortId', 'title', 'startsAt']],
				],
				'actions'     => [],
				'pages'       => [
					[
						'id'     => 'kind',
						'label'  => 'Kind',
						'record' => ['collection' => 'parentChildren'],
						'blocks' => [
							['type' => 'richText', 'template' => '{givenName} {today}. At {nextTime} {givenName} has {nextTitle}.'] + $extra,
						],
					],
				],
			]
		);

		return $out['pages'][0]['blocks'][0];
	}//end text()

	/**
	 * Both keys survive whole on a template block.
	 *
	 * @return void
	 */
	public function testStatusAndNextSurvive(): void {
		$block = $this->text(extra: ['status' => self::STATUS, 'next' => self::NEXT]);

		$this->assertSame(expected: 'is at school today', actual: $block['status']['otherLabel']);
		$this->assertSame(expected: 'success', actual: $block['status']['otherTone']);
		$this->assertSame(expected: self::NEXT, actual: $block['next']);
	}//end testStatusAndNextSurvive()

	/**
	 * A `next` on another contribution's collection, on a field it does not
	 * project, or without a way to the record is dropped; so is either key on
	 * a markdown block.
	 *
	 * @return void
	 */
	public function testAHalfNextIsDropped(): void {
		$this->assertArrayNotHasKey(key: 'next', array: $this->text(extra: ['next' => ['collection' => 'elsewhere'] + self::NEXT]));
		$this->assertArrayNotHasKey(key: 'next', array: $this->text(extra: ['next' => ['startField' => 'secret'] + self::NEXT]));
		$this->assertArrayNotHasKey(key: 'next', array: $this->text(extra: ['next' => array_diff_key(self::NEXT, ['recordGroupsField' => true])]));

		$markdown = (new PortalManifestNormaliser())->normalise(
			[
				'collections' => [['id' => 'parentExcuseRequests', 'schema' => 'excuse-request', 'fields' => ['learnerRef', 'dateFrom', 'dateTo']]],
				'actions'     => [],
				'pages'       => [['id' => 'p', 'label' => 'P', 'blocks' => [['type' => 'richText', 'markdown' => 'Hallo', 'status' => self::STATUS, 'next' => self::NEXT]]]],
			]
		)['pages'][0]['blocks'][0];
		$this->assertSame(expected: ['type' => 'richText', 'markdown' => 'Hallo'], actual: $markdown);
	}//end testAHalfNextIsDropped()
}//end class
