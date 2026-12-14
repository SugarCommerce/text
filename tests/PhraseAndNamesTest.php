<?php
/**
 * Duration::phrase() and Names::first() tests.
 *
 * @package SugarCommerce\Text
 */

declare( strict_types=1 );

namespace SugarCommerce\Text\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SugarCommerce\Text\Duration;
use SugarCommerce\Text\Names;

/**
 * An exact length of time in words, and a first name safe to show.
 */
#[CoversClass( Duration::class )]
#[CoversClass( Names::class )]
final class PhraseAndNamesTest extends TestCase {

	/**
	 * Forget a locale a test set.
	 */
	protected function tearDown(): void {
		unset( $GLOBALS['text_number_format'] );
	}

	/**
	 * A phrase says each unit in full, the joins in words.
	 *
	 * @param int    $seconds  Seconds.
	 * @param int    $parts    Units at most.
	 * @param string $expected The phrase.
	 */
	#[DataProvider( 'phrases' )]
	public function test_phrase( int $seconds, int $parts, string $expected ): void {
		$this->assertSame( $expected, Duration::phrase( $seconds, $parts ) );
	}

	/**
	 * @return array<string, array{0: int, 1: int, 2: string}>
	 */
	public static function phrases(): array {
		return array(
			'zero'                 => array( 0, 2, '0 seconds' ),
			'one second'           => array( 1, 2, '1 second' ),
			'seconds'              => array( 45, 2, '45 seconds' ),
			'one minute'           => array( 60, 2, '1 minute' ),
			'minute and seconds'   => array( 90, 2, '1 minute and 30 seconds' ),
			'one hour'             => array( 3600, 2, '1 hour' ),
			'days and hours'       => array( 273600, 2, '3 days and 4 hours' ),
			'one day one hour'     => array( 90000, 2, '1 day and 1 hour' ),
			// The empty unit is skipped, as compact() skips it.
			'days and minutes'     => array( 259500, 2, '3 days and 5 minutes' ),
			// What is past the last unit is dropped, never rounded up.
			'cut, not rounded'     => array( 273600 + 3599, 2, '3 days and 4 hours' ),
			'one part'             => array( 273600, 1, '3 days' ),
			'below one is one'     => array( 273600, 0, '3 days' ),
			'three parts'          => array( 273600 + 300 + 7, 3, '3 days, 4 hours and 5 minutes' ),
			'four parts'           => array( 273600 + 300 + 7, 4, '3 days, 4 hours, 5 minutes and 7 seconds' ),
			'more parts than units' => array( 61, 9, '1 minute and 1 second' ),
			'negative'             => array( -90, 2, '1 minute and 30 seconds' ),
		);
	}

	/**
	 * The smallest int does not overflow abs().
	 */
	public function test_phrase_of_the_smallest_int(): void {
		$this->assertStringEndsWith( 'days and 15 hours', Duration::phrase( PHP_INT_MIN ) );
	}

	/**
	 * The count is written the site's way.
	 */
	public function test_phrase_numbers_are_localised(): void {
		$GLOBALS['text_number_format'] = array( ',', '.' );

		$this->assertSame( '1.200 days', Duration::phrase( 1200 * 86400 ) );
	}

	/**
	 * The given name, or nothing.
	 *
	 * @param string $name     The name as stored.
	 * @param string $expected What may be shown.
	 */
	#[DataProvider( 'names' )]
	public function test_first_name( string $name, string $expected ): void {
		$this->assertSame( $expected, Names::first( $name ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function names(): array {
		return array(
			'empty'                   => array( '', '' ),
			'spaces'                  => array( "   \t ", '' ),
			'one word'                => array( 'Madonna', 'Madonna' ),
			'two words'               => array( 'Sarah Smith', 'Sarah' ),
			'middle name'             => array( 'Sarah Jane Smith', 'Sarah' ),
			'extra spaces'            => array( "  Sarah \u{00A0}  Smith ", 'Sarah' ),
			'hyphenated'              => array( 'Mary-Jane Watson', 'Mary-Jane' ),
			'apostrophe'              => array( "D'Arcy O'Neil", "D'Arcy" ),
			'accents'                 => array( 'Zoë Saldaña', 'Zoë' ),
			'case as typed'           => array( 'sarah smith', 'sarah' ),
			'trailing comma'          => array( 'Sarah, ', 'Sarah' ),
			'particle surname'        => array( 'Jan van der Berg', 'Jan' ),
			'starts with a particle'  => array( 'de la Cruz', '' ),
			'starts with Van'         => array( 'Van Morrison', '' ),
			'surname first'           => array( 'Smith, Sarah Jane', 'Sarah' ),
			'suffix after a comma'    => array( 'Sarah Smith, Jr.', 'Sarah' ),
			'comma and nothing'       => array( 'Smith,', 'Smith' ),
			'title'                   => array( 'Dr. Sarah Smith', 'Sarah' ),
			'title and surname only'  => array( 'Mr Smith', '' ),
			'title alone'             => array( 'Mrs', '' ),
			'initial'                 => array( 'J. Smith', '' ),
			'initial no stop'         => array( 'J Smith', '' ),
			'initials'                => array( 'J.R.R. Tolkien', '' ),
			'hyphenated initials'     => array( 'J.-P. Sartre', '' ),
			'email'                   => array( 'sarah.smith@example.com', '' ),
			'email after a name'      => array( 'Sarah <sarah@example.com>', '' ),
			'digits only'             => array( '12345', '' ),
			'punctuation only'        => array( '--- ...', '' ),
			'digits dropped'          => array( 'Sarah2 Smith', 'Sarah' ),
			'two-letter name'         => array( 'Al Green', 'Al' ),
			'greek'                   => array( 'Νίκος Παπαδόπουλος', 'Νίκος' ),
		);
	}
}
