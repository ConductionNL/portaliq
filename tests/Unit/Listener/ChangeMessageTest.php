<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Portaliq\Listener\ChangeMessage;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Listener\ChangeMessage
 */
class ChangeMessageTest extends TestCase {
	public function testCarriesTitleLinkAndText(): void {
		$message = new ChangeMessage(
			title: 'Aanvraag parkeervergunning',
			recordLink: ['register' => 'zaken', 'schema' => 'zaak', 'id' => '1'],
			text: null
		);

		$this->assertSame('Aanvraag parkeervergunning', $message->title);
		$this->assertSame(['register' => 'zaken', 'schema' => 'zaak', 'id' => '1'], $message->recordLink);
		$this->assertNull($message->text);
	}
}
