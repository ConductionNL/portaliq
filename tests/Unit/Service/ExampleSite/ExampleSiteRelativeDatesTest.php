<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\ExampleSite;

use OCA\Portaliq\Service\ExampleSite\ExampleSiteCatalogue;
use OCA\Portaliq\Service\ExampleSite\ExampleSiteRelativeDates;
use PHPUnit\Framework\TestCase;

/**
 * The example site's news is dated relative to the day it is read.
 *
 * @spec openspec/changes/relative-demo-dates/specs/example-site/spec.md
 */
class ExampleSiteRelativeDatesTest extends TestCase {

	/**
	 * A day and a moment count back and forward from the given day, in Amsterdam time.
	 *
	 * @return void
	 */
	public function testDaysAndMomentsCountFromTheGivenDay(): void {
		$dates = new ExampleSiteRelativeDates();
		$today = $dates->today(date: '2026-12-28');

		$this->assertSame('2026-12-25', $dates->resolve(value: '{{date:-3}}', today: $today));
		$this->assertSame('2027-01-04', $dates->resolve(value: '{{date:+7}}', today: $today));
		$this->assertSame('2026-12-28', $dates->resolve(value: '{{date:0}}', today: $today));
		$this->assertSame('2026-12-07T09:00:00+01:00', $dates->resolve(value: '{{datetime:-21 09:00}}', today: $today));
		$this->assertSame('2026-07-01T09:00:00+02:00', $dates->resolve(value: '{{datetime:-180 09:00}}', today: $dates->today(date: '2026-12-28')));

	}//end testDaysAndMomentsCountFromTheGivenDay()

	/**
	 * Placeholders are found at any depth; text that is not exactly a placeholder stays.
	 *
	 * @return void
	 */
	public function testOnlyExactPlaceholdersAreReplacedAtAnyDepth(): void {
		$dates  = new ExampleSiteRelativeDates();
		$result = $dates->resolve(
			value: [['publishedAt' => '{{date:-1}}', 'body' => 'On {{date:-1}} we met', 'bad' => '{{datetime:-1}}', 'n' => 4]],
			today: $dates->today(date: '2026-12-28')
		);

		$this->assertSame('2026-12-27', $result[0]['publishedAt']);
		$this->assertSame('On {{date:-1}} we met', $result[0]['body'], 'text around a placeholder is not a placeholder');
		$this->assertSame('{{datetime:-1}}', $result[0]['bad'], 'a moment without a time is kept as written');
		$this->assertSame(4, $result[0]['n']);

	}//end testOnlyExactPlaceholdersAreReplacedAtAnyDepth()

	/**
	 * Zuiddrecht's news is dated three weeks back to three days back, whatever the day.
	 *
	 * @return void
	 */
	public function testZuiddrechtNewsIsDatedRelativeToTheDay(): void {
		foreach (['2026-12-28', '2027-06-15'] as $day) {
			$site  = (new ExampleSiteCatalogue(directory: null, apps: null, today: $day))->byId(id: 'zuiddrecht');
			$dates = array_map(static fn (array $item): string => substr((string)$item['publishedAt'], 0, 10), $site['news']);
			sort($dates);

			$this->assertSame(
				[
					(new \DateTimeImmutable($day))->modify('-21 days')->format('Y-m-d'),
					(new \DateTimeImmutable($day))->modify('-14 days')->format('Y-m-d'),
					(new \DateTimeImmutable($day))->modify('-7 days')->format('Y-m-d'),
					(new \DateTimeImmutable($day))->modify('-3 days')->format('Y-m-d'),
				],
				$dates
			);
			$this->assertStringNotContainsString('{{', (string)json_encode($site['news']));
		}

	}//end testZuiddrechtNewsIsDatedRelativeToTheDay()
}//end class
