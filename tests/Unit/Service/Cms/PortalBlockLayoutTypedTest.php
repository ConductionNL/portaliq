<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PortalBlockLayoutTyped;
use PHPUnit\Framework\TestCase;

/**
 * The per-type fields of a blockLayout entry keep only what is well formed.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-leave-fields-out-of-a-detail-block
 */
class PortalBlockLayoutTypedTest extends TestCase {

	private function typed(): PortalBlockLayoutTyped {
		return new PortalBlockLayoutTyped(
			text: static fn (mixed $value): string => is_string($value) === true ? trim($value) : '',
			labels: static fn (mixed $value): array => is_array($value) === true ? array_filter($value, 'is_string') : []
		);
	}//end typed()

	public function testACasesBlockKeepsOnlyABooleanOpen(): void {
		$this->assertSame(['open' => false], $this->typed()->forEntry(entry: ['open' => false], type: 'cases'));
		$this->assertSame([], $this->typed()->forEntry(entry: ['open' => 'no'], type: 'cases'));
	}//end testACasesBlockKeepsOnlyABooleanOpen()

	public function testATasksBlockKeepsDraftsTheSecondaryButtonAndWhenATaskIsDone(): void {
		$entry = ['drafts' => true, 'button' => 'secondary', 'doneWhen' => ['field' => 'status', 'in' => ['done', 2, true, ['x']]]];

		$this->assertSame(
			['drafts' => true, 'button' => 'secondary', 'doneWhen' => ['field' => 'status', 'in' => ['done', 2, true]]],
			$this->typed()->forEntry(entry: $entry, type: 'tasks')
		);
		$this->assertSame([], $this->typed()->forEntry(entry: ['drafts' => 'yes', 'button' => 'primary', 'doneWhen' => ['field' => '1st', 'in' => ['x']]], type: 'tasks'));
	}//end testATasksBlockKeepsDraftsTheSecondaryButtonAndWhenATaskIsDone()

	public function testAButtonIsSwitchedOffOnlyWithFalse(): void {
		$this->assertSame(['upload' => false], $this->typed()->forEntry(entry: ['upload' => false], type: 'documents'));
		$this->assertSame(['withdraw' => false], $this->typed()->forEntry(entry: ['withdraw' => false], type: 'citizenCase'));
		$this->assertSame([], $this->typed()->forEntry(entry: ['upload' => 0], type: 'documents'));
	}//end testAButtonIsSwitchedOffOnlyWithFalse()

	public function testAStepsBlockKeepsReachedAndItsCountWording(): void {
		$this->assertSame(
			['reached' => true, 'count' => 'Stap {n} van {total}', 'counts' => ['en' => 'Step {n} of {total}']],
			$this->typed()->forEntry(entry: ['reached' => true, 'count' => ' Stap {n} van {total} ', 'counts' => ['en' => 'Step {n} of {total}', 'de' => 3]], type: 'steps')
		);
		$this->assertSame([], $this->typed()->forEntry(entry: ['reached' => 1], type: 'steps'));
	}//end testAStepsBlockKeepsReachedAndItsCountWording()

	public function testADetailBlockKeepsItsOpeningRowItsLinkInTheSiteAndWhatItLeavesOut(): void {
		$out = $this->typed()->forEntry(
			entry: [
				'opensRow' => ['field' => 'status', 'in' => ['open']],
				'link'     => ['route' => '/mijn/zaken', 'label' => 'Alle zaken', 'labels' => ['en' => 'All cases']],
				'omit'     => ['title', 'title', '@self.updated', '@self.owner', 'bad field', 7],
			],
			type: 'detail'
		);

		$this->assertSame(['field' => 'status', 'in' => ['open']], $out['opensRow']);
		$this->assertSame(['label' => 'Alle zaken', 'route' => '/mijn/zaken', 'labels' => ['en' => 'All cases']], $out['link']);
		$this->assertSame(['title', '@self.updated'], $out['omit']);
	}//end testADetailBlockKeepsItsOpeningRowItsLinkInTheSiteAndWhatItLeavesOut()

	public function testADetailLinkOutsideTheSiteOrWithoutALabelIsDropped(): void {
		foreach ([
			['route' => '//elsewhere.example/x', 'label' => 'Weg'],
			['route' => 'https://elsewhere.example', 'label' => 'Weg'],
			['route' => '/mijn', 'label' => ' '],
			'not a link',
		] as $link) {
			$this->assertArrayNotHasKey('link', $this->typed()->forEntry(entry: ['link' => $link], type: 'detail'));
		}

		$this->assertSame(['label' => 'Terug', 'route' => '/mijn'], $this->typed()->forEntry(entry: ['link' => ['route' => '/mijn', 'label' => 'Terug']], type: 'detail')['link']);
	}//end testADetailLinkOutsideTheSiteOrWithoutALabelIsDropped()

	public function testAnOpeningRowWithoutValuesOrWithTooManyIsDropped(): void {
		foreach ([
			['field' => 'status', 'in' => []],
			['field' => 'status', 'in' => range(1, 21)],
			['field' => 'status', 'in' => 'open'],
			['field' => 'sta tus', 'in' => ['open']],
		] as $when) {
			$this->assertArrayNotHasKey('opensRow', $this->typed()->forEntry(entry: ['opensRow' => $when], type: 'detail'));
		}

		$this->assertCount(20, $this->typed()->forEntry(entry: ['opensRow' => ['field' => 'n', 'in' => range(1, 20)]], type: 'detail')['opensRow']['in']);
	}//end testAnOpeningRowWithoutValuesOrWithTooManyIsDropped()

	public function testOmittedNamesStopAtTwenty(): void {
		$names = array_map(static fn (int $i): string => 'f'.$i, range(1, 25));

		$this->assertSame(array_slice($names, 0, 20), $this->typed()->forEntry(entry: ['omit' => $names], type: 'detail')['omit']);
	}//end testOmittedNamesStopAtTwenty()

	public function testADetailCopyKeepsAgainItsOnlyFieldsAndQuietWhenNoFacts(): void {
		$out = $this->typed()->forEntry(
			entry: ['again' => true, 'only' => ['appName', 'appName', 'bad field', 'relations'], 'quietWhenNoFacts' => true],
			type: 'detail'
		);

		$this->assertTrue($out['again']);
		$this->assertTrue($out['quietWhenNoFacts']);
		$this->assertSame(['appName', 'relations'], $out['only']);
	}//end testADetailCopyKeepsAgainItsOnlyFieldsAndQuietWhenNoFacts()

	public function testTheCopyFlagsAreKeptOnlyAsTrue(): void {
		$out = $this->typed()->forEntry(entry: ['again' => 'yes', 'quietWhenNoFacts' => 1, 'only' => 'appName'], type: 'detail');

		$this->assertArrayNotHasKey('again', $out);
		$this->assertArrayNotHasKey('quietWhenNoFacts', $out);
		$this->assertArrayNotHasKey('only', $out);
		$this->assertArrayNotHasKey('again', $this->typed()->forEntry(entry: ['again' => true], type: 'cases'));
	}//end testTheCopyFlagsAreKeptOnlyAsTrue()

	public function testACollectionKeepsItsPickedColumns(): void {
		$out = $this->typed()->forEntry(entry: ['columns' => ['title', 'bad field', 'status']], type: 'collection');

		$this->assertSame(['title', 'status'], $out['columns']);
		$this->assertArrayNotHasKey('columns', $this->typed()->forEntry(entry: ['columns' => ['bad field']], type: 'collection'));
	}//end testACollectionKeepsItsPickedColumns()

	public function testAnActionBehindAButtonSaysSo(): void {
		$this->assertTrue($this->typed()->forEntry(entry: ['behindButton' => true], type: 'action')['behindButton']);
		$this->assertArrayNotHasKey('behindButton', $this->typed()->forEntry(entry: ['behindButton' => 'yes'], type: 'action'));
	}//end testAnActionBehindAButtonSaysSo()

	public function testAnUnknownTypeKeepsNothing(): void {
		$this->assertSame([], $this->typed()->forEntry(entry: ['open' => true, 'columns' => ['title']], type: 'news'));
	}//end testAnUnknownTypeKeepsNothing()
}//end class
