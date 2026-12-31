<?php

/**
 * Tests for EndpointFormSubmit with a remote destination
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Service\Intake\EndpointFormSubmit;
use OCA\Portaliq\Service\Intake\RemoteFormDestinations;
use OCA\Portaliq\Service\Intake\RemoteFormPost;
use OCP\Http\Client\IResponse;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

/**
 * A site form may post to an allowed remote endpoint, server side (REQ-LFE-004).
 */
class EndpointFormSubmitRemoteTest extends TestCase {

	private const ENDPOINT = '/index.php/apps/pipelinq/api/web-forms/demo-access/submit';

	private const DESTINATION = ['remote' => 'conduction', 'endpoint' => self::ENDPOINT, 'fixed' => ['source' => 'zuiddrecht']];

	public function testAnAllowedRemoteIsPostedServerSideAndItsAnswerIsTheVisitors(): void {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(201);
		$post = $this->createMock(RemoteFormPost::class);
		$post->expects($this->once())->method('post')->with(
			'https://cloud.conduction.nl'.self::ENDPOINT,
			['name' => 'Sanne', 'source' => 'zuiddrecht']
		)->willReturn($response);
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->expects($this->never())->method('forward');
		$forwarder->method('decodeBody')->willReturn(['id' => 'lead-1']);

		$result = $this->submit(forwarder: $forwarder, post: $post)->submit(action: ['destination' => self::DESTINATION], answers: ['name' => 'Sanne']);

		$this->assertSame(200, $result->getStatus());
		$this->assertSame(['object' => ['id' => 'lead-1']], $result->getData());
	}//end testAnAllowedRemoteIsPostedServerSideAndItsAnswerIsTheVisitors()

	public function testARemoteThatIsNotAllowedIsRefusedAndNothingIsPosted(): void {
		$post = $this->createMock(RemoteFormPost::class);
		$post->expects($this->never())->method('post');
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->expects($this->never())->method('forward');

		$result = $this->submit(forwarder: $forwarder, post: $post)->submit(
			action: ['destination' => ['remote' => 'elsewhere', 'endpoint' => self::ENDPOINT]],
			answers: ['name' => 'Sanne']
		);

		$this->assertSame(422, $result->getStatus());
		$this->assertSame('destination_not_allowed', $result->getData()['error']);
		$this->assertStringContainsString('elsewhere', $result->getData()['errors']['_form']);
	}//end testARemoteThatIsNotAllowedIsRefusedAndNothingIsPosted()

	public function testWithoutTheAllowlistARemoteIsRefusedNotPostedLocally(): void {
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->expects($this->never())->method('forward');

		$result = (new EndpointFormSubmit(forwarder: $forwarder))->submit(action: ['destination' => self::DESTINATION], answers: []);

		$this->assertSame(422, $result->getStatus());
	}//end testWithoutTheAllowlistARemoteIsRefusedNotPostedLocally()

	public function testARemoteThatIsDownSaysTryAgainLater(): void {
		$post = $this->createMock(RemoteFormPost::class);
		$post->method('post')->willReturn(null);

		$result = $this->submit(forwarder: $this->createMock(PortalActionForwarderInterface::class), post: $post)
			->submit(action: ['destination' => self::DESTINATION], answers: ['name' => 'Sanne']);

		$this->assertSame(503, $result->getStatus());
		$this->assertSame(['error' => 'try_again_later'], $result->getData());
	}//end testARemoteThatIsDownSaysTryAgainLater()

	public function testARemoteServerErrorSaysTryAgainLater(): void {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn(500);
		$post = $this->createMock(RemoteFormPost::class);
		$post->method('post')->willReturn($response);
		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->method('decodeBody')->willReturn([]);

		$result = $this->submit(forwarder: $forwarder, post: $post)->submit(action: ['destination' => self::DESTINATION], answers: []);

		$this->assertSame(503, $result->getStatus());
	}//end testARemoteServerErrorSaysTryAgainLater()

	/**
	 * A submit with the allowlist `conduction` => https://cloud.conduction.nl.
	 *
	 * @param PortalActionForwarderInterface $forwarder The local forwarder.
	 * @param RemoteFormPost                 $post      The remote post.
	 *
	 * @return EndpointFormSubmit
	 */
	private function submit(PortalActionForwarderInterface $forwarder, RemoteFormPost $post): EndpointFormSubmit {
		$config = $this->createMock(IAppConfig::class);
		$config->method('getValueString')->willReturn('{"conduction":"https://cloud.conduction.nl"}');

		return new EndpointFormSubmit(
			forwarder: $forwarder,
			remotes: new RemoteFormDestinations(appConfig: $config),
			remote: $post
		);
	}//end submit()
}//end class
