<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\DestinationMapping;
use PHPUnit\Framework\TestCase;

/**
 * submit-creates-the-case-directly REQ-PIFO-004/007: a binding's mapping onto
 * its destination, built against the real dossiq `case` schema (PR #3655).
 *
 * @covers \OCA\Portaliq\Service\Intake\DestinationMapping
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md
 */
class DestinationMappingTest extends TestCase {

	public function testTheBindingsDestinationIsReadAndTheOldPairStillCounts(): void {
		$mapping = new DestinationMapping();

		$this->assertSame(
			['register' => 'dossiq', 'schema' => 'case'],
			$mapping->destinationOf(binding: ['destination' => ['register' => 'dossiq', 'schema' => 'case'], 'caseRegister' => 'x', 'caseSchema' => 'y'])
		);
		$this->assertSame(['register' => 'dossiq', 'schema' => 'case'], $mapping->destinationOf(binding: ['caseRegister' => 'dossiq', 'caseSchema' => 'case']));
		$this->assertNull($mapping->destinationOf(binding: ['deliverTo' => 'wooRequest']));
		$this->assertNull($mapping->destinationOf(binding: ['destination' => ['register' => 'dossiq']]));
	}//end testTheBindingsDestinationIsReadAndTheOldPairStillCounts()

	public function testEveryFieldWritesItsPropertyAndABindingMayRenameOne(): void {
		$built = (new DestinationMapping())->mappingFor(
			binding: ['destination' => ['register' => 'dossiq', 'schema' => 'case', 'fields' => ['onderwerp' => 'title']]],
			fields: [
				['name' => 'onderwerp', 'type' => 'text', 'maxLength' => 200],
				['name' => 'description', 'type' => 'textarea'],
				['name' => 'ignored-without-name-is-skipped', 'type' => 'text', 'property' => 'contestedCase'],
				['type' => 'paragraph'],
			],
			schema: $this->caseSchema()
		);

		$this->assertSame(['onderwerp', 'description', 'ignored-without-name-is-skipped'], array_column($built['fields'], 'field'));
		$this->assertSame(['title', 'description', 'contestedCase'], array_column($built['fields'], 'property'));
		$this->assertSame(200, $built['fields'][0]['maxLength']);
	}//end testEveryFieldWritesItsPropertyAndABindingMayRenameOne()

	public function testTheServerSetsTheTypeTheSubjectAndOnlyTheValuesTheDestinationDeclares(): void {
		$built = (new DestinationMapping())->mappingFor(
			binding: [
				'typeSchema' => 'caseType',
				'typeId' => '0b5c1e9e-4f3a-4b8e-9c7d-2a1f0e6d5c4b',
				'destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject', 'fixed' => ['channel' => 'web']],
			],
			fields: [['name' => 'title', 'type' => 'text']],
			schema: $this->caseSchema(),
			subjectRef: 'sub-123',
			server: ['externalReference' => 'AANVRAAG-ABC12345', 'statements' => [['key' => 'truth']], 'portal' => 'gemeente-x', 'origin' => '']
		);

		$this->assertSame('0b5c1e9e-4f3a-4b8e-9c7d-2a1f0e6d5c4b', $built['fixed']['caseType']);
		$this->assertSame('sub-123', $built['fixed']['portalSubject']);
		$this->assertSame('AANVRAAG-ABC12345', $built['fixed']['externalReference']);
		$this->assertSame('web', $built['fixed']['channel']);
		// The dossiq case declares neither `statements` nor `portal`: they are not written.
		$this->assertArrayNotHasKey('statements', $built['fixed']);
		$this->assertArrayNotHasKey('portal', $built['fixed']);
	}//end testTheServerSetsTheTypeTheSubjectAndOnlyTheValuesTheDestinationDeclares()

	/**
	 * binding-stamps-the-sessions-party: a binding that names `partyField`
	 * gets the session's party there; without it, or without a party, the
	 * server value is written nowhere, not even on a property of its own name.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-binding-may-name-the-field-that-holds-the-sessions-party
	 *
	 * @return void
	 */
	public function testABindingMayNameTheFieldThatHoldsTheSessionsParty(): void {
		$schema = $this->caseSchema();
		$schema['properties']['portalParty']  = ['type' => 'string'];
		$schema['properties']['sessionParty'] = ['type' => 'string'];
		$build  = fn (array $destination, array $server): array => (new DestinationMapping())->mappingFor(
			binding: ['destination' => ['register' => 'dossiq', 'schema' => 'case'] + $destination],
			fields: [['name' => 'title', 'type' => 'text']],
			schema: $schema,
			subjectRef: 'sub-123',
			server: $server
		)['fixed'];

		$named = $build(['partyField' => 'portalParty'], ['sessionParty' => 'kvk:12345678']);
		$this->assertSame('kvk:12345678', $named['portalParty']);
		$this->assertArrayNotHasKey('sessionParty', $named);

		$this->assertSame([], $build([], ['sessionParty' => 'kvk:12345678']));
		$this->assertSame([], $build(['partyField' => 'portalParty'], []));
	}//end testABindingMayNameTheFieldThatHoldsTheSessionsParty()

	/**
	 * A landing-page form's campaign fields reach only a destination that declares
	 * them, and the fixed values stay the server's (site-organisation-registration-form).
	 *
	 * @return void
	 */
	public function testCampaignFieldsGoOnlyWhereTheDestinationDeclaresThem(): void {
		$binding = ['destination' => ['register' => 'stackiq', 'schema' => 'organization', 'fixed' => ['registrationStatus' => 'pending']]];
		$fields = [['name' => 'name'], ['name' => 'utmFirstTouch'], ['name' => 'referrer'], ['name' => 'nonsense']];

		$organisation = (new DestinationMapping())->mappingFor(binding: $binding, fields: $fields, schema: ['properties' => ['name' => [], 'registrationStatus' => []]]);
		$lead = (new DestinationMapping())->mappingFor(binding: $binding, fields: $fields, schema: ['properties' => ['name' => [], 'referrer' => []]]);

		$this->assertSame(['name', 'nonsense'], array_column($organisation['fields'], 'property'));
		$this->assertSame(['name', 'referrer', 'nonsense'], array_column($lead['fields'], 'property'));
		$this->assertSame('pending', $organisation['fixed']['registrationStatus']);
	}//end testCampaignFieldsGoOnlyWhereTheDestinationDeclaresThem()

	public function testAnAnonymousSubmitStampsNoSubject(): void {
		$built = (new DestinationMapping())->mappingFor(
			binding: ['destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject']],
			fields: [],
			schema: $this->caseSchema()
		);

		$this->assertArrayNotHasKey('portalSubject', $built['fixed']);
	}//end testAnAnonymousSubmitStampsNoSubject()

	public function testAFieldTheClientNamesCannotOverrideTheSubject(): void {
		$built = (new DestinationMapping())->mappingFor(
			binding: ['destination' => ['register' => 'dossiq', 'schema' => 'case', 'subjectField' => 'portalSubject']],
			fields: [['name' => 'portalSubject', 'type' => 'text']],
			schema: $this->caseSchema(),
			subjectRef: 'sub-123'
		);

		// OpenRegister applies `fixed` after the mapped fields, so the server's value wins.
		$this->assertSame('sub-123', $built['fixed']['portalSubject']);
	}//end testAFieldTheClientNamesCannotOverrideTheSubject()

	public function testEachFindingLandsOnTheFieldThatWritesItsProperty(): void {
		$mapping = (new DestinationMapping())->mappingFor(
			binding: ['destination' => ['register' => 'dossiq', 'schema' => 'case', 'fields' => ['onderwerp' => 'title']]],
			fields: [['name' => 'onderwerp', 'type' => 'text']],
			schema: $this->caseSchema()
		);

		$errors = (new DestinationMapping())->fieldErrors(
			findings: [
				['property' => 'title', 'code' => 'type-mismatch', 'message' => 'Too long.'],
				['property' => 'title', 'code' => 'other', 'message' => 'Second message on the same field is dropped.'],
				['property' => 'caseType', 'code' => 'required-unmapped', 'message' => 'No case type.'],
				['field' => 'explicit', 'property' => 'x', 'code' => 'c', 'message' => 'Named field.'],
			],
			mapping: $mapping
		);

		$this->assertSame(['onderwerp' => 'Too long.', DestinationMapping::FORM_LEVEL => 'No case type.', 'explicit' => 'Named field.'], $errors);
	}//end testEachFindingLandsOnTheFieldThatWritesItsProperty()

	/**
	 * The real dossiq `case` schema of PR #3655.
	 *
	 * @return array<string, mixed>
	 */
	private function caseSchema(): array {
		return json_decode((string)file_get_contents(__DIR__ . '/../../../Fixtures/dossiq-case-schema-d179.json'), true)['schema'];
	}//end caseSchema()
	/**
	 * Half a destination does not fall back to the old pair; values are trimmed.
	 *
	 * @return void
	 */
	public function testHalfADestinationIsNoDestination(): void {
		$mapping = new DestinationMapping();

		$this->assertNull($mapping->destinationOf(binding: ['destination' => ['register' => 'dossiq'], 'caseRegister' => 'x', 'caseSchema' => 'y']));
		$this->assertSame(['register' => 'x', 'schema' => 'y'], $mapping->destinationOf(binding: ['destination' => 'odd', 'caseRegister' => ' x ', 'caseSchema' => 'y']));
		$this->assertSame(['register' => 'a', 'schema' => 'b'], $mapping->destinationOf(binding: ['destination' => ['register' => ' a', 'schema' => 'b ']]));
	}//end testHalfADestinationIsNoDestination()

	/**
	 * The type id goes to the first property whose `$ref` ends in the type
	 * schema; without a type id or a matching property none is set; empty
	 * server values are left out.
	 *
	 * @return void
	 */
	public function testTheTypePropertyAndEmptyServerValues(): void {
		$schema = ['properties' => ['plain' => 'x', 'other' => ['$ref' => 'caseTypes'], 'kind' => ['$ref' => '#/components/schemas/caseType'], 'again' => ['$ref' => 'caseType'], 'a' => [], 'b' => [], 'c' => [], 'd' => []]];
		$typed  = (new DestinationMapping())->mappingFor(
			binding: ['typeSchema' => 'caseType', 'typeId' => 't1'],
			fields: [],
			schema: $schema,
			server: ['a' => null, 'b' => [], 'c' => '', 'd' => 0, 'e' => 'undeclared']
		);
		$this->assertSame(['d' => 0, 'kind' => 't1'], $typed['fixed']);

		$untyped = (new DestinationMapping())->mappingFor(binding: ['typeSchema' => 'caseType', 'typeId' => ' '], fields: [], schema: $schema);
		$this->assertSame([], $untyped['fixed']);

		$unmatched = (new DestinationMapping())->mappingFor(binding: ['typeSchema' => 'zaak', 'typeId' => 't1'], fields: [], schema: $schema);
		$this->assertSame([], $unmatched['fixed']);
	}//end testTheTypePropertyAndEmptyServerValues()

	/**
	 * A finding without a message files an empty one; a mapping field that is
	 * not an array is skipped.
	 *
	 * @return void
	 */
	public function testAFindingWithoutAMessage(): void {
		$errors = (new DestinationMapping())->fieldErrors(
			findings: [['property' => 'p']],
			mapping: ['fields' => ['junk', ['field' => 'f', 'property' => 'p']]]
		);

		$this->assertSame(['f' => ''], $errors);
	}//end testAFindingWithoutAMessage()
	/**
	 * The form's markers: the type id on the referencing property, and the
	 * scalar fixed values; nothing for a binding without either.
	 *
	 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-form-opens-and-closes-on-set-dates-and-after-a-set-number-of-submissions-req-fgv-001
	 *
	 * @return void
	 */
	public function testFormMarkersAreTheTypeIdAndTheFixedScalars(): void {
		$mapping    = new DestinationMapping();
		$properties = ['zaaktype' => ['$ref' => 'caseType'], 'title' => ['type' => 'string']];

		$this->assertSame(
			expected: ['zaaktype' => 'parkeervergunning', 'channel' => 'portal'],
			actual: $mapping->formMarkers(
				binding: [
					'typeSchema' => 'caseType',
					'typeId' => ' parkeervergunning ',
					'destination' => ['fixed' => ['channel' => 'portal', 'labels' => ['x']]],
				],
				properties: $properties
			)
		);
		// A type schema no property references marks nothing.
		$this->assertSame(expected: [], actual: $mapping->formMarkers(binding: ['typeSchema' => 'productType', 'typeId' => 'p1'], properties: $properties));
		$this->assertSame(expected: [], actual: $mapping->formMarkers(binding: [], properties: []));
	}//end testFormMarkersAreTheTypeIdAndTheFixedScalars()

	/**
	 * With `answersAt` the form's answers travel as one object at that property; the tracking fields stay flat.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-public-form-takes-a-submit-without-a-session-req-pfs-001
	 */
	public function testAnswersAtGathersTheAnswersIntoOneObject(): void {
		$binding  = ['destination' => ['register' => 'dossiq', 'schema' => 'case', 'answersAt' => 'intakeAnswers']];
		$fields   = [['name' => 'onderwerp'], ['name' => 'periode'], ['name' => 'referrer']];
		$gathered = (new DestinationMapping())->gathered(
			binding: $binding,
			fields: $fields,
			answers: ['onderwerp' => 'Fietspad', 'periode' => '2025', 'referrer' => 'https://zuiddrecht.example']
		);

		$this->assertSame(expected: ['referrer', 'intakeAnswers'], actual: array_column($gathered['fields'], 'name'));
		$this->assertSame(
			expected: ['referrer' => 'https://zuiddrecht.example', 'intakeAnswers' => ['onderwerp' => 'Fietspad', 'periode' => '2025']],
			actual: $gathered['answers']
		);
	}//end testAnswersAtGathersTheAnswersIntoOneObject()

	/**
	 * Without `answersAt` the fields and answers stay as they are.
	 *
	 * @return void
	 */
	public function testWithoutAnswersAtNothingIsGathered(): void {
		$gathered = (new DestinationMapping())->gathered(binding: ['destination' => []], fields: [['name' => 'a']], answers: ['a' => 1]);

		$this->assertSame(expected: ['fields' => [['name' => 'a']], 'answers' => ['a' => 1]], actual: $gathered);
	}//end testWithoutAnswersAtNothingIsGathered()
}//end class
