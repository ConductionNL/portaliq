<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Event;

use OCA\Portaliq\Event\LandingPageRequestedEvent;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Event\LandingPageRequestedEvent
 */
class LandingPageRequestedEventTest extends TestCase {
	public function testTheRequestCarriesWhatTheAppSent(): void {
		$event = new LandingPageRequestedEvent(
			sourceApp: 'pipelinq',
			portal: 'zuid',
			route: '/actie',
			title: 'Actie',
			locale: 'nl',
			article: ['body' => 'x'],
			form: ['fields' => []],
			utm: ['source' => 'mail'],
			externalReference: 'camp-1',
			correlationId: 'corr-9'
		);

		$this->assertSame('pipelinq', $event->getSourceApp());
		$this->assertSame('/actie', $event->getRoute());
		$this->assertSame(['source' => 'mail'], $event->getUtm());
		$this->assertSame('camp-1', $event->getExternalReference());
		$this->assertSame('corr-9', $event->getCorrelationId());
	}

	public function testTheCorrelationIdDefaultsToEmpty(): void {
		$event = new LandingPageRequestedEvent('a', 'p', '/r', 't', 'en', [], []);

		$this->assertSame('', $event->getCorrelationId());
		$this->assertSame([], $event->getUtm());
	}
}
