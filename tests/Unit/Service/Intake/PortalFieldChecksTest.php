<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\DutchFormats;
use OCA\Portaliq\Service\Intake\LocationAnswer;
use OCA\Portaliq\Service\Intake\PortalFieldChecks;
use OCA\Portaliq\Service\Intake\PortalFieldLimits;
use OCA\Portaliq\Service\Intake\TimeAndAmount;
use OCP\IL10N;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Per-field answer validation: type, format, pattern, options and length.
 */
#[CoversClass(PortalFieldChecks::class)]
#[CoversClass(PortalFieldLimits::class)]
#[UsesClass(DutchFormats::class)]
#[UsesClass(TimeAndAmount::class)]
#[CoversClass(LocationAnswer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Intake\FileAnswer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Intake\TickAnswer::class)]
class PortalFieldChecksTest extends TestCase {
	private PortalFieldChecks $checks;

	/**
	 * Build the checks with a pass-through translator.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);
		$this->checks = new PortalFieldChecks($l10n, new DutchFormats());
	}//end setUp()

	/**
	 * Numbers and emails are type-checked.
	 *
	 * @return void
	 */
	public function testNumberAndEmail(): void {
		$this->assertNotNull($this->checks->checkValue(['type' => 'number'], 'abc'));
		$this->assertNull($this->checks->checkValue(['type' => 'number'], '12.5'));
		$this->assertNotNull($this->checks->checkValue(['type' => 'email'], 'nope'));
		$this->assertNull($this->checks->checkValue(['type' => 'email'], 'a@b.nl'));
		$this->assertNull($this->checks->checkValue([], 'plain'));
	}//end testNumberAndEmail()

	/**
	 * A time and an amount are refused when they are none and stored in one shape.
	 *
	 * @return void
	 */
	public function testATimeAndAnAmountAreCheckedAndStoredInOneShape(): void {
		$time   = ['type' => 'time'];
		$amount = ['type' => 'amount'];

		$this->assertNull($this->checks->checkValue($time, '9.05'));
		$this->assertNotNull($this->checks->checkValue($time, '25:00'));
		$this->assertSame('09:05', $this->checks->stored($time, '9.05'));

		$this->assertNull($this->checks->checkValue($amount, '1.250,50'));
		$this->assertNotNull($this->checks->checkValue($amount, 'veel'));
		$this->assertSame('1250.50', $this->checks->stored($amount, '1.250,50'));
	}//end testATimeAndAnAmountAreCheckedAndStoredInOneShape()

	/**
	 * A file answer is a list of at most five files, each a name and a base64
	 * data address of at most 2 MiB; it is stored with only those keys.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
	 */
	public function testAFileAnswerIsCheckedAndStoredInOneShape(): void {
		$field = ['type' => 'file'];
		$plan  = ['name' => 'plattegrond.pdf', 'type' => 'application/pdf', 'size' => 4, 'data' => 'data:application/pdf;base64,' . base64_encode('%PDF'), 'extra' => 'x'];

		$this->assertNull($this->checks->checkValue($field, [$plan]));
		$this->assertSame(
			[['name' => 'plattegrond.pdf', 'type' => 'application/pdf', 'size' => 4, 'data' => $plan['data']]],
			$this->checks->stored($field, [$plan])
		);

		$this->assertNotNull($this->checks->checkValue($field, 'plattegrond.pdf'), 'a name alone is no file');
		$this->assertNotNull($this->checks->checkValue($field, ['a' => $plan]), 'a list, not a map');
		$this->assertNotNull($this->checks->checkValue($field, array_fill(0, 6, $plan)), 'at most five');
		$this->assertNotNull($this->checks->checkValue($field, [['name' => '', 'data' => $plan['data']]]));
		$this->assertNotNull($this->checks->checkValue($field, [['name' => 'x', 'data' => 'https://example.org/x.pdf']]));
		$this->assertNotNull($this->checks->checkValue($field, [['name' => 'x', 'data' => 'data:text/plain;base64,@@@']]));
		$large = ['name' => 'groot.jpg', 'data' => 'data:image/jpeg;base64,' . base64_encode(str_repeat('a', 2097153))];
		$this->assertSame('The file %s is larger than 2 MB. Choose a smaller file.', $this->checks->checkValue($field, [$large]), 'the size refusal, not the shape one');
	}//end testAFileAnswerIsCheckedAndStoredInOneShape()

	/**
	 * A place is an address and a point on the sketch, or none, kept in one shape.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
	 */
	public function testAPlaceAnswerIsCheckedAndStoredInOneShape(): void {
		$field = ['type' => 'location', 'maxLength' => 5];
		$place = ['address' => ' Lindelaan 12, Zuiddrecht ', 'point' => ['x' => 0.123456, 'y' => 1], 'lat' => 52.1];

		$this->assertNull($this->checks->checkValue($field, $place), 'no text rules after the place check');
		$this->assertSame(
			['address' => 'Lindelaan 12, Zuiddrecht', 'point' => ['x' => 0.1235, 'y' => 1.0]],
			$this->checks->stored($field, $place)
		);
		$this->assertSame(
			['address' => 'Speelveld achter de school', 'point' => null],
			$this->checks->stored($field, ['address' => 'Speelveld achter de school'])
		);

		$this->assertNotNull($this->checks->checkValue($field, 'Lindelaan 12'), 'a text alone is no place');
		$this->assertNotNull($this->checks->checkValue($field, ['Lindelaan 12']), 'a map, not a list');
		$this->assertNotNull($this->checks->checkValue($field, ['address' => ' ', 'point' => ['x' => 0.5, 'y' => 0.5]]), 'a point needs an address');
		$this->assertNotNull($this->checks->checkValue($field, ['address' => str_repeat('a', 301)]));
		$this->assertSame('Put the marker on the map again.', $this->checks->checkValue($field, ['address' => 'Lindelaan', 'point' => ['x' => 1.5, 'y' => 0.5]]));
		$this->assertNotNull($this->checks->checkValue($field, ['address' => 'Lindelaan', 'point' => ['x' => '0.5', 'y' => 0.5]]));
	}//end testAPlaceAnswerIsCheckedAndStoredInOneShape()

	/**
	 * A family-members answer is a list of partner-/child- references.
	 *
	 * @return void
	 */
	public function testFamilyMembers(): void {
		$field = ['type' => 'familyMembers'];
		$ref   = 'child-' . str_repeat('a1', 10);

		$this->assertNull($this->checks->checkValue($field, [$ref]));
		$this->assertNotNull($this->checks->checkValue($field, 'child'));
		$this->assertNotNull($this->checks->checkValue($field, ['k' => $ref]));
		$this->assertNotNull($this->checks->checkValue($field, ['child-xyz']));
		$this->assertNotNull($this->checks->checkValue($field, [5]));
	}//end testFamilyMembers()

	/**
	 * An address block must be complete.
	 *
	 * @return void
	 */
	public function testAddress(): void {
		$field = ['type' => 'addressNL'];
		$good  = ['postcode' => '1234 AB', 'number' => '12', 'street' => 'Dam', 'town' => 'Amsterdam'];

		$this->assertNull($this->checks->checkValue($field, $good));
		$this->assertNotNull($this->checks->checkValue($field, 'text'));
		$this->assertNotNull($this->checks->checkValue($field, ['street' => ' '] + $good));
		$this->assertNotNull($this->checks->checkValue($field, ['number' => '0'] + $good));
		$this->assertNotNull($this->checks->checkValue($field, ['postcode' => 'zzz'] + $good));
	}//end testAddress()

	/**
	 * A signature is a small PNG data URL.
	 *
	 * @return void
	 */
	public function testSignature(): void {
		$field = ['type' => 'signature'];
		$png   = "\x89PNG\r\n\x1a\n" . 'data';

		$this->assertNull($this->checks->checkValue($field, 'data:image/png;base64,' . base64_encode($png)));
		$this->assertNotNull($this->checks->checkValue($field, 12));
		$this->assertNotNull($this->checks->checkValue($field, 'data:image/png;base64,!!!'));
		$this->assertNotNull($this->checks->checkValue($field, 'data:image/png;base64,' . base64_encode('GIF89a')));
		$big = "\x89PNG\r\n\x1a\n" . str_repeat('x', 200001);
		$this->assertStringContainsString('too large', (string)$this->checks->checkValue($field, 'data:image/png;base64,' . base64_encode($big)));
	}//end testSignature()

	/**
	 * A tick takes any value and is stored as true or false (board zuidwaard/PtQuote).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
	 */
	public function testATickIsStoredAsABoolean(): void {
		$field = ['type' => 'checkbox', 'maxLength' => 2, 'pattern' => '^x$'];

		foreach ([true, false, 'true', 'on', 1, 0, '', null] as $value) {
			$this->assertNull($this->checks->checkValue($field, $value));
		}

		$this->assertTrue($this->checks->stored($field, true));
		$this->assertTrue($this->checks->stored($field, 'true'));
		$this->assertTrue($this->checks->stored($field, 'on'));
		$this->assertFalse($this->checks->stored($field, false));
		$this->assertFalse($this->checks->stored($field, ''));
		$this->assertFalse($this->checks->stored($field, 'nonsense'));
	}//end testATickIsStoredAsABoolean()

	/**
	 * Known formats validate, report their own message, and are stored normalised.
	 *
	 * @return void
	 */
	public function testFormats(): void {
		$this->assertNull($this->checks->checkValue(['format' => 'postcode'], '1234ab'));
		$this->assertStringContainsString('postcode', (string)$this->checks->checkValue(['format' => 'postcode'], 'bad'));
		$this->assertNotNull($this->checks->checkValue(['format' => 'postcode'], 1234));
		$this->assertNull($this->checks->checkValue(['format' => 'unknown-format'], 'whatever'));

		$this->assertSame('1234 AB', $this->checks->stored(['format' => 'postcode'], '1234ab'));
		$this->assertSame('bad', $this->checks->stored(['format' => 'postcode'], 'bad'));
		$this->assertSame('x', $this->checks->stored([], 'x'));
		$this->assertSame(5, $this->checks->stored(['format' => 'postcode'], 5));
	}//end testFormats()

	/**
	 * Pattern, options and length limits.
	 *
	 * @return void
	 */
	public function testLimits(): void {
		$this->assertNotNull($this->checks->checkValue(['pattern' => '^a/b$'], 'ab'));
		$this->assertNull($this->checks->checkValue(['pattern' => '^a/b$'], 'a/b'));
		$this->assertNull($this->checks->checkValue(['pattern' => '^a$'], 5));

		$options = ['options' => [['value' => 'x'], 'y']];
		$this->assertNull($this->checks->checkValue($options, 'x'));
		$this->assertNull($this->checks->checkValue($options, 'y'));
		$this->assertNotNull($this->checks->checkValue($options, 'z'));
		$this->assertNotNull($this->checks->checkValue(['referenceListEmpty' => true], 'x'));
		$this->assertNull($this->checks->checkValue(['options' => []], 'x'));

		$this->assertNotNull($this->checks->checkValue(['maxLength' => 3], 'abcd'));
		$this->assertNull($this->checks->checkValue(['maxLength' => 3], 'abc'));
		$this->assertNull($this->checks->checkValue(['maxLength' => 0], 'abcdef'));
	}//end testLimits()
}//end class
