<?php

/**
 * Tests for EndpointCollectionSource and SensitiveActionKeys
 * (keepiq portal-handover: a collection read through an endpoint action,
 * a value shown once).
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

use OCA\Portaliq\Contribution\EndpointCollectionSource;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Contribution\SensitiveActionKeys;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class EndpointCollectionSourceTest extends TestCase {

	private const LIST_ACTION = [
		'id'       => 'listCredentialHandovers',
		'type'     => 'endpoint-forward',
		'endpoint' => '/apps/keepiq/api/portal/handovers',
		'method'   => 'POST',
		'fields'   => ['environmentRef'],
	];

	private const REVEAL_ACTION = [
		'id'               => 'revealCredential',
		'type'             => 'endpoint-forward',
		'endpoint'         => '/apps/keepiq/api/portal/handovers/reveal',
		'method'           => 'POST',
		'fields'           => ['itemId'],
		'sensitive'        => true,
		'hideAfterSeconds' => 90,
	];

	public function testASourceNamingItsOwnEndpointActionIsKeptWithItsApp(): void {
		$collections = (new EndpointCollectionSource())->resolve(
			collections: [['id' => 'credentialHandovers', 'source' => ['action' => 'listCredentialHandovers']]],
			actions: [self::LIST_ACTION],
			app: 'keepiq'
		);

		$this->assertSame(expected: ['app' => 'keepiq', 'action' => 'listCredentialHandovers'], actual: $collections[0]['source']);
	}//end testASourceNamingItsOwnEndpointActionIsKeptWithItsApp()

	/**
	 * A source keeps its `idField` and a log read through a declared,
	 * readable action; a malformed field, an unknown action and a sensitive
	 * one are left out (credential-done-step).
	 *
	 * @return void
	 */
	public function testASourceKeepsItsIdFieldAndItsLogRead(): void {
		$log         = [...self::LIST_ACTION, 'id' => 'credentialLog', 'endpoint' => '/apps/keepiq/api/portal/handovers/log', 'fields' => ['itemId']];
		$resolver    = new EndpointCollectionSource();
		$collections = $resolver->resolve(
			collections: [
				[
					'id'     => 'credentialHandovers',
					'source' => [
						'action'  => 'listCredentialHandovers',
						'idField' => 'itemId',
						'log'     => ['action' => 'credentialLog', 'rowField' => 'itemId'],
					],
				],
			],
			actions: [self::LIST_ACTION, $log],
			app: 'keepiq'
		);
		$this->assertSame(
			expected: [
				'app'     => 'keepiq',
				'action'  => 'listCredentialHandovers',
				'idField' => 'itemId',
				'log'     => ['action' => 'credentialLog', 'rowField' => 'itemId'],
			],
			actual: $collections[0]['source']
		);

		$dropped = $resolver->resolve(
			collections: [
				[
					'id'     => 'credentialHandovers',
					'source' => ['action' => 'listCredentialHandovers', 'idField' => 'not a field', 'log' => ['action' => 'revealCredential']],
				],
				['id' => 'other', 'source' => ['action' => 'listCredentialHandovers', 'log' => ['action' => 'missing']]],
			],
			actions: [self::LIST_ACTION, self::REVEAL_ACTION],
			app: 'keepiq'
		);
		$this->assertSame(expected: ['app' => 'keepiq', 'action' => 'listCredentialHandovers'], actual: $dropped[0]['source']);
		$this->assertSame(expected: ['app' => 'keepiq', 'action' => 'listCredentialHandovers'], actual: $dropped[1]['source']);
	}//end testASourceKeepsItsIdFieldAndItsLogRead()

	/**
	 * @dataProvider unreadableSources
	 *
	 * @param mixed                            $source  The declared source.
	 * @param array<int, array<string, mixed>> $actions The contribution's actions.
	 */
	#[DataProvider('unreadableSources')]
	public function testASourceThatDoesNotResolveIsDropped(mixed $source, array $actions): void {
		$collections = (new EndpointCollectionSource())->resolve(
			collections: [['id' => 'credentialHandovers', 'source' => $source]],
			actions: $actions,
			app: 'keepiq'
		);

		$this->assertArrayNotHasKey(key: 'source', array: $collections[0]);
		$this->assertSame(expected: 'credentialHandovers', actual: $collections[0]['id']);
	}//end testASourceThatDoesNotResolveIsDropped()

	/**
	 * @return array<string, array{0: mixed, 1: array<int, array<string, mixed>>}>
	 */
	public static function unreadableSources(): array {
		$remote             = self::LIST_ACTION;
		$remote['endpoint'] = 'https://elsewhere.example/handovers';

		return [
			'not an object'     => ['listCredentialHandovers', [self::LIST_ACTION]],
			'no such action'    => [['action' => 'other'], [self::LIST_ACTION]],
			'a remote endpoint' => [['action' => 'listCredentialHandovers'], [$remote]],
			'a sensitive one'   => [['action' => 'revealCredential'], [self::REVEAL_ACTION]],
		];
	}//end unreadableSources()

	public function testASensitiveActionKeepsItsTimerAndIsNeverAnonymous(): void {
		$keys = new SensitiveActionKeys();

		$kept = $keys->apply(action: self::REVEAL_ACTION + ['anonymous' => true]);
		$this->assertTrue(condition: $kept['sensitive']);
		$this->assertSame(expected: 90, actual: $kept['hideAfterSeconds']);
		$this->assertArrayNotHasKey(key: 'anonymous', array: $kept);

		$outOfRange                     = self::REVEAL_ACTION;
		$outOfRange['hideAfterSeconds'] = 5;
		$this->assertSame(expected: SensitiveActionKeys::DEFAULT_SECONDS, actual: $keys->apply(action: $outOfRange)['hideAfterSeconds']);
	}//end testASensitiveActionKeepsItsTimerAndIsNeverAnonymous()

	public function testOnlyTrueOnALocalEndpointMarksAnActionSensitive(): void {
		$keys = new SensitiveActionKeys();

		$truthy              = self::REVEAL_ACTION;
		$truthy['sensitive'] = 'yes';
		$this->assertArrayNotHasKey(key: 'sensitive', array: $keys->apply(action: $truthy));

		$remote             = self::REVEAL_ACTION;
		$remote['endpoint'] = '//elsewhere.example/reveal';
		$dropped            = $keys->apply(action: $remote);
		$this->assertArrayNotHasKey(key: 'sensitive', array: $dropped);
		$this->assertArrayNotHasKey(key: 'hideAfterSeconds', array: $dropped);
	}//end testOnlyTrueOnALocalEndpointMarksAnActionSensitive()

	public function testTheManifestNormaliserResolvesBoth(): void {
		$normalised = (new PortalManifestNormaliser())->normalise(contribution: [
			'app'         => 'keepiq',
			'collections' => [['id' => 'credentialHandovers', 'label' => 'Toegangsgegevens', 'source' => ['action' => 'listCredentialHandovers']]],
			'actions'     => [self::LIST_ACTION, self::REVEAL_ACTION],
		]);

		$this->assertSame(expected: ['app' => 'keepiq', 'action' => 'listCredentialHandovers'], actual: $normalised['collections'][0]['source']);
		$reveal = array_values(array_filter($normalised['actions'], static fn (array $action): bool => $action['id'] === 'revealCredential'));
		$this->assertTrue(condition: $reveal[0]['sensitive']);
		$this->assertSame(expected: 90, actual: $reveal[0]['hideAfterSeconds']);
	}//end testTheManifestNormaliserResolvesBoth()
}//end class
