<?php

/**
 * Portaliq Choice Card Keys Test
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ChoiceCardKeys;
use OCA\Portaliq\Contribution\FieldWidgetNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * A choice-card field: the subset of options a form entry may show and the
 * check of that subset against the provider's static options.
 *
 * @covers \OCA\Portaliq\Contribution\ChoiceCardKeys
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */
class ChoiceCardKeysTest extends TestCase {

	public function testApplyAlwaysSetsTheChoicesWidget(): void {
		$entry = (new ChoiceCardKeys())->apply(['key' => 'a'], ['choiceOptions' => 'x']);

		$this->assertSame(['key' => 'a', 'widget' => FieldWidgetNormaliser::CHOICES], $entry);
	}//end testApplyAlwaysSetsTheChoicesWidget()

	public function testApplyKeepsAUniqueBoundedSubsetOfTextAndIntegerValues(): void {
		$source = ['choiceOptions' => ['a', 'a', '', 5, 1.5, ['x'], null, str_repeat('v', 101), str_repeat('v', 100)]];

		$entry = (new ChoiceCardKeys())->apply([], $source);

		$this->assertSame(['a', '5', str_repeat('v', 100)], $entry['choiceOptions']);
	}//end testApplyKeepsAUniqueBoundedSubsetOfTextAndIntegerValues()

	public function testApplyCapsTheSubsetAtTwentyOptions(): void {
		$values = array_map(static fn (int $n): string => 'o' . $n, range(1, 30));

		$entry = (new ChoiceCardKeys())->apply([], ['choiceOptions' => $values]);

		$this->assertCount(20, $entry['choiceOptions']);
		$this->assertSame('o20', $entry['choiceOptions'][19]);
	}//end testApplyCapsTheSubsetAtTwentyOptions()

	public function testTheOtherLabelNeedsASubsetAndIsBounded(): void {
		$keys = new ChoiceCardKeys();

		$this->assertSame('Anders', $keys->apply([], ['choiceOptions' => ['a'], 'otherLabel' => 'Anders'])['otherLabel']);
		$this->assertArrayNotHasKey('otherLabel', $keys->apply([], ['choiceOptions' => ['a'], 'otherLabel' => '  ']));
		$this->assertArrayNotHasKey('otherLabel', $keys->apply([], ['choiceOptions' => ['a'], 'otherLabel' => str_repeat('x', 201)]));
		$this->assertArrayNotHasKey('otherLabel', $keys->apply([], ['choiceOptions' => ['a'], 'otherLabel' => 5]));
		$this->assertArrayHasKey('otherLabel', $keys->apply([], ['choiceOptions' => ['a'], 'otherLabel' => str_repeat('x', 200)]));
		$this->assertArrayNotHasKey('otherLabel', $keys->apply([], ['choiceOptions' => [], 'otherLabel' => 'Anders']));
	}//end testTheOtherLabelNeedsASubsetAndIsBounded()

	public function testAFieldWithoutAProviderLosesItsChoiceKeys(): void {
		$config = ['widget' => 'choices', 'choiceOptions' => ['a'], 'otherLabel' => 'x', 'label' => 'L'];

		$this->assertSame(['label' => 'L'], (new ChoiceCardKeys())->fit($config, null));
	}//end testAFieldWithoutAProviderLosesItsChoiceKeys()

	public function testFitLeavesAConfigAloneUnlessTheProviderIsStaticAndHasASubset(): void {
		$keys = new ChoiceCardKeys();
		$config = ['widget' => 'choices', 'choiceOptions' => ['a']];

		$this->assertSame($config, $keys->fit($config, ['type' => 'register']));
		$this->assertSame(['widget' => 'choices'], $keys->fit(['widget' => 'choices'], ['type' => 'static', 'options' => [['value' => 'a']]]));
	}//end testFitLeavesAConfigAloneUnlessTheProviderIsStaticAndHasASubset()

	public function testFitKeepsOnlyTheValuesTheStaticProviderKnows(): void {
		$provider = ['type' => 'static', 'options' => [['value' => 'a'], ['value' => 3], 'junk', ['label' => 'no value']]];
		$config   = ['choiceOptions' => ['3', 'zzz', 'a'], 'otherLabel' => 'Anders'];

		$this->assertSame(['choiceOptions' => ['3', 'a'], 'otherLabel' => 'Anders'], (new ChoiceCardKeys())->fit($config, $provider));
	}//end testFitKeepsOnlyTheValuesTheStaticProviderKnows()

	public function testFitDropsTheSubsetAndItsOtherLabelWhenNothingIsKnown(): void {
		$provider = ['type' => 'static', 'options' => [['value' => 'a']]];
		$config   = ['widget' => 'choices', 'choiceOptions' => ['zzz'], 'otherLabel' => 'Anders'];

		$this->assertSame(['widget' => 'choices'], (new ChoiceCardKeys())->fit($config, $provider));
	}//end testFitDropsTheSubsetAndItsOtherLabelWhenNothingIsKnown()
}//end class
