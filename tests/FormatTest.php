<?php
/**
 * Display formatting.
 *
 * @package   SugarCommerce\Text
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Text\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use SugarCommerce\Text\Bytes;
use SugarCommerce\Text\Duration;
use SugarCommerce\Text\Numbers;
use SugarCommerce\Text\Text;

#[CoversClass( Bytes::class )]
#[CoversClass( Duration::class )]
#[CoversClass( Text::class )]
#[CoversClass( Numbers::class )]
final class FormatTest extends TestCase {

	/* ─── Bytes ─────────────────────────────────────────────────────── */

	#[DataProvider( 'byte_sizes' )]
	public function test_bytes_format( int $bytes, string $expected ): void {
		$this->assertSame( $expected, Bytes::format( $bytes ) );
	}

	/**
	 * @return array<string, array{0: int, 1: string}>
	 */
	public static function byte_sizes(): array {
		return array(
			'zero'          => array( 0, '0 B' ),
			'bytes'         => array( 42, '42 B' ),
			'just under KB' => array( 1023, '1023 B' ),
			'one KB'        => array( 1024, '1 KB' ),
			'kilobytes'     => array( 2560, '2.5 KB' ),
			'clean KB'      => array( 10240, '10 KB' ),
			'one MB'        => array( 1048576, '1 MB' ),
			// The reason for the 5% rounding window: nobody wants "100.0 MB".
			'clean MB'      => array( 104857600, '100 MB' ),
			'ragged MB'     => array( 1572864, '1.5 MB' ),
			'one GB'        => array( 1073741824, '1 GB' ),
			'ragged GB'     => array( 1610612736, '1.5 GB' ),
			'terabytes'     => array( 1099511627776, '1 TB' ),
			'negative'      => array( -2048, '-2 KB' ),
		);
	}

	/**
	 * The same size, written the language's way; English is format() exactly.
	 */
	#[RequiresPhpExtension( 'intl' )]
	public function test_bytes_in_another_language(): void {
		$this->assertSame( '1,5 MB', Bytes::format_localized( 1572864, 'de' ) );
		$this->assertSame( '100 MB', Bytes::format_localized( 104857600, 'pt-BR' ) );
		$this->assertSame( Bytes::format( 1572864 ), Bytes::format_localized( 1572864, 'en-GB' ) );
		$this->assertSame( '1,5 kB', Bytes::format_localized( 1500, 'de', decimal: true ) );
		// A thousand and more of a unit: the grouping is the language's too,
		// not a comma turned into a decimal separator.
		$this->assertSame( '1.000,5 KB', Bytes::format_localized( 1024 * 1000 + 512, 'de' ) );
	}

	public function test_decimal_units_differ_from_binary(): void {
		$this->assertSame( '1000 B', Bytes::format( 1000 ) );
		$this->assertSame( '1 kB', Bytes::format( 1000, decimal: true ) );
		$this->assertSame( '1 KB', Bytes::format( 1024 ) );
	}

	/**
	 * The "why is my 500 GB drive 465 GB?" gap, in one assertion.
	 */
	public function test_the_two_conventions_disagree_as_expected(): void {
		$fiveHundredGb = 500 * ( 1000 ** 3 );

		$this->assertSame( '500 GB', Bytes::format( $fiveHundredGb, decimal: true ) );
		$this->assertSame( '465.7 GB', Bytes::format( $fiveHundredGb ) );
	}

	#[DataProvider( 'parsable_sizes' )]
	public function test_bytes_parse( string $input, ?int $expected ): void {
		$this->assertSame( $expected, Bytes::parse( $input ) );
	}

	/**
	 * @return array<string, array{0: string, 1: int|null}>
	 */
	public static function parsable_sizes(): array {
		return array(
			'plain'        => array( '1024', 1024 ),
			'no space'     => array( '2MB', 2097152 ),
			'spaced'       => array( '2 MB', 2097152 ),
			'lowercase'    => array( '2 mb', 2097152 ),
			'binary form'  => array( '2 MiB', 2097152 ),
			'single letter' => array( '512K', 524288 ),
			'fractional'   => array( '1.5 GB', 1610612736 ),
			'thousands'    => array( '1,024 KB', 1048576 ),
			'nonsense'     => array( 'big', null ),
			'bad unit'     => array( '5 QB', null ),
			'empty'        => array( '', null ),
		);
	}

	public function test_sizes_survive_a_round_trip(): void {
		foreach ( array( 1024, 2097152, 1610612736 ) as $bytes ) {
			$this->assertSame( $bytes, Bytes::parse( Bytes::format( $bytes ) ) );
		}
	}

	public function test_transfer_rate(): void {
		$this->assertSame( '1 MB/s', Bytes::rate( 1000000, 1.0 ) );
		$this->assertSame( '500 kB/s', Bytes::rate( 1000000, 2.0 ) );
		$this->assertSame( '—', Bytes::rate( 100, 0.0 ) );
	}

	/* ─── Duration ──────────────────────────────────────────────────── */

	#[DataProvider( 'clock_times' )]
	public function test_duration_clock( int $seconds, string $expected ): void {
		$this->assertSame( $expected, Duration::clock( $seconds ) );
	}

	/**
	 * @return array<string, array{0: int, 1: string}>
	 */
	public static function clock_times(): array {
		return array(
			'zero'        => array( 0, '0:00' ),
			'seconds'     => array( 43, '0:43' ),
			'minutes'     => array( 243, '4:03' ),
			'ten minutes' => array( 600, '10:00' ),
			// Below an hour the hour component is noise on a track listing.
			'hour'        => array( 3723, '1:02:03' ),
			'long'        => array( 36000, '10:00:00' ),
			'negative'    => array( -90, '-1:30' ),
		);
	}

	#[DataProvider( 'compact_durations' )]
	public function test_duration_compact( int $seconds, string $expected ): void {
		$this->assertSame( $expected, Duration::compact( $seconds ) );
	}

	/**
	 * @return array<string, array{0: int, 1: string}>
	 */
	public static function compact_durations(): array {
		return array(
			'zero'      => array( 0, '0s' ),
			'seconds'   => array( 45, '45s' ),
			'minutes'   => array( 90, '1m 30s' ),
			'hours'     => array( 7500, '2h 5m' ),
			'days'      => array( 273600, '3d 4h' ),
			'exact hour' => array( 3600, '1h' ),
		);
	}

	public function test_compact_can_show_one_unit(): void {
		$this->assertSame( '2h', Duration::compact( 7500, parts: 1 ) );
	}

	#[DataProvider( 'spoken_durations' )]
	public function test_duration_words( int $seconds, string $expected ): void {
		$this->assertSame( $expected, Duration::words( $seconds ) );
	}

	/**
	 * @return array<string, array{0: int, 1: string}>
	 */
	public static function spoken_durations(): array {
		return array(
			'instant' => array( 2, 'a moment' ),
			'seconds' => array( 30, '30 seconds' ),
			'minute'  => array( 60, 'about a minute' ),
			'minutes' => array( 600, 'about 10 minutes' ),
			'hour'    => array( 3600, 'about an hour' ),
			'hours'   => array( 18000, 'about 5 hours' ),
			'day'     => array( 90000, 'about a day' ),
			'days'    => array( 604800, 'about 7 days' ),
		);
	}

	#[DataProvider( 'parsable_durations' )]
	public function test_duration_parse( string $input, ?int $expected ): void {
		$this->assertSame( $expected, Duration::parse( $input ) );
	}

	/**
	 * @return array<string, array{0: string, 1: int|null}>
	 */
	public static function parsable_durations(): array {
		return array(
			'clock mm:ss'   => array( '4:03', 243 ),
			'clock h:mm:ss' => array( '1:02:03', 3723 ),
			'seconds'       => array( '90s', 90 ),
			'minutes'       => array( '5m', 300 ),
			'combined'      => array( '2h 5m', 7500 ),
			'full'          => array( '1d 2h 3m 4s', 93784 ),
			'nonsense'      => array( 'ages', null ),
			'empty'         => array( '', null ),
		);
	}

	public function test_durations_survive_a_round_trip(): void {
		foreach ( array( 243, 3723, 90 ) as $seconds ) {
			$this->assertSame( $seconds, Duration::parse( Duration::clock( $seconds ) ) );
		}
	}

	/* ─── Text ──────────────────────────────────────────────────────── */

	public function test_short_text_is_left_alone(): void {
		$this->assertSame( 'Short', Text::truncate( 'Short', 20 ) );
	}

	/**
	 * A "20 character" label that renders 21 breaks a table column.
	 */
	public function test_truncation_includes_the_ellipsis_in_the_budget(): void {
		$result = Text::truncate( 'The quick brown fox jumps over the lazy dog', 20 );

		$this->assertLessThanOrEqual( 20, mb_strlen( $result ) );
		$this->assertStringEndsWith( '…', $result );
	}

	public function test_truncation_does_not_split_a_word(): void {
		$this->assertSame( 'The quick brown…', Text::truncate( 'The quick brown fox jumps', 18 ) );
	}

	/**
	 * Word-boundary breaking must not collapse an unbroken string to
	 * almost nothing.
	 */
	public function test_an_unbroken_string_is_cut_where_needed(): void {
		$result = Text::truncate( 'a ' . str_repeat( 'x', 40 ), 20 );

		$this->assertGreaterThan( 10, mb_strlen( $result ) );
	}

	public function test_truncation_counts_characters_not_bytes(): void {
		$this->assertSame( '日本語のタイトル', Text::truncate( '日本語のタイトル', 20 ) );
	}

	public function test_excerpt_collapses_whitespace(): void {
		$this->assertSame( 'One two three', Text::excerpt( "One\n\n  two\t three", 100 ) );
	}

	public function test_every_line_break_starts_a_paragraph(): void {
		$this->assertSame( array( 'One', 'Two lines', 'Three' ), Text::paragraphs( "One\r\n\r\n  Two \t lines \nThree\n" ) );
	}

	public function test_blank_text_has_no_paragraphs(): void {
		$this->assertSame( array(), Text::paragraphs( " \n\n\t" ) );
	}

	public function test_paragraphs_are_not_interpreted(): void {
		$this->assertSame( array( '<b>bold</b> & **not**' ), Text::paragraphs( '<b>bold</b> & **not**' ) );
	}

	#[DataProvider( 'name_cased' )]
	public function test_name_case( string $name, string $expected ): void {
		$this->assertSame( $expected, Text::name_case( $name ) );
	}

	public static function name_cased(): array {
		return array(
			'lower'              => array( 'george hill', 'George Hill' ),
			'upper'              => array( 'GEORGE HILL', 'George Hill' ),
			'mixed'              => array( 'george Hill', 'George Hill' ),
			'apostrophe'         => array( "o'brien", "O'brien" ),
			'capitals inside'    => array( 'McDonald', 'Mcdonald' ),
			'hyphen'             => array( 'anne-marie smith', 'Anne-marie Smith' ),
			'trimmed'            => array( "  \tdavid sherlock\n ", 'David Sherlock' ),
			'inner whitespace'   => array( "david\tsherlock", "David\tSherlock" ),
			'accent lowered'     => array( 'ZOË ÉLODIE', 'Zoë élodie' ),
			'empty'              => array( '', '' ),
			'only whitespace'    => array( "  \t ", '' ),
		);
	}

	public function test_name_case_is_ucwords_of_the_utf8_lower_case(): void {
		foreach ( array( 'GEORGE hill', 'ÅSA LARSSON', "d'arcy o'NEILL", '  x  ' ) as $name ) {
			$this->assertSame( ucwords( mb_strtolower( trim( $name ), 'UTF-8' ) ), Text::name_case( $name ) );
		}
	}

	#[DataProvider( 'humanized' )]
	public function test_humanize( string $key, string $expected ): void {
		$this->assertSame( $expected, Text::humanize( $key ) );
	}

	public static function humanized(): array {
		return array(
			array( 'genre', 'Genre' ),
			array( 'sample_rate', 'Sample rate' ),
			array( 'bit-depth', 'Bit depth' ),
			array( 'bitDepth', 'Bit depth' ),
			array( 'BPM', 'BPM' ),
			array( 'original_BPM', 'Original BPM' ),
			array( 'key.signature', 'Key signature' ),
			array( '  __ ', '' ),
			array( 'énergie_niveau', 'Énergie niveau' ),
		);
	}

	#[DataProvider( 'initial_cases' )]
	public function test_initials( string $input, string $expected ): void {
		$this->assertSame( $expected, Text::initials( $input ) );
	}

	/**
	 * The two cases genuinely disagree: a surname identifies a person, but
	 * the trailing word of a title is usually a volume number.
	 */
	public function test_titles_take_their_initials_from_the_start(): void {
		$this->assertSame( 'T1', Text::initials( 'Trance Essentials Vol 1' ) );
		$this->assertSame( 'TE', Text::initials( 'Trance Essentials Vol 1', from_start: true ) );

		$this->assertSame( 'DS', Text::initials( 'Dave Michael Sherlock' ) );
		$this->assertSame( 'DM', Text::initials( 'Dave Michael Sherlock', from_start: true ) );
	}

	public function test_a_single_word_is_unaffected_by_the_mode(): void {
		$this->assertSame( 'D', Text::initials( 'Dave' ) );
		$this->assertSame( 'D', Text::initials( 'Dave', from_start: true ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function initial_cases(): array {
		return array(
			'two words'  => array( 'Dave Sherlock', 'DS' ),
			'one word'   => array( 'Dave', 'D' ),
			'three words' => array( 'Trance Essentials Vol', 'TV' ), // first and last
			'hyphenated' => array( 'Jean-Luc', 'JL' ),
			'lowercase'  => array( 'dave sherlock', 'DS' ),
			'empty'      => array( '', '?' ),
			'whitespace' => array( '   ', '?' ),
		);
	}

	#[DataProvider( 'list_cases' )]
	public function test_list( array $items, string $expected ): void {
		$this->assertSame( $expected, Text::list( $items ) );
	}

	/**
	 * @return array<string, array{0: string[], 1: string}>
	 */
	public static function list_cases(): array {
		return array(
			'empty' => array( array(), '' ),
			'one'   => array( array( 'a' ), 'a' ),
			'two'   => array( array( 'a', 'b' ), 'a and b' ),
			'three' => array( array( 'a', 'b', 'c' ), 'a, b and c' ),
			'blanks dropped' => array( array( 'a', '', 'b' ), 'a and b' ),
		);
	}

	public function test_a_long_list_is_capped(): void {
		$this->assertSame( 'a, b and 2 more', Text::list( array( 'a', 'b', 'c', 'd' ), limit: 2 ) );
	}

	#[DataProvider( 'plural_cases' )]
	public function test_plural( int $count, string $singular, string $expected ): void {
		$this->assertSame( $expected, Text::plural( $count, $singular ) );
	}

	/**
	 * @return array<string, array{0: int, 1: string, 2: string}>
	 */
	public static function plural_cases(): array {
		return array(
			'one'        => array( 1, 'file', '1 file' ),
			'many'       => array( 3, 'file', '3 files' ),
			'zero'       => array( 0, 'file', '0 files' ),
			'consonant y' => array( 2, 'entry', '2 entries' ),
			'vowel y'    => array( 2, 'day', '2 days' ),
			'sibilant'   => array( 2, 'box', '2 boxes' ),
			'ch'         => array( 2, 'batch', '2 batches' ),
		);
	}

	public function test_an_irregular_plural_can_be_given(): void {
		$this->assertSame( '2 people', Text::plural( 2, 'person', 'people' ) );
	}

	#[DataProvider( 'ordinal_cases' )]
	public function test_ordinal( int $number, string $expected ): void {
		$this->assertSame( $expected, Text::ordinal( $number ) );
	}

	/**
	 * @return array<string, array{0: int, 1: string}>
	 */
	public static function ordinal_cases(): array {
		return array(
			'first'   => array( 1, '1st' ),
			'second'  => array( 2, '2nd' ),
			'third'   => array( 3, '3rd' ),
			'fourth'  => array( 4, '4th' ),
			// The teens are the trap: 11th, not 11st.
			'eleventh' => array( 11, '11th' ),
			'twelfth' => array( 12, '12th' ),
			'thirteenth' => array( 13, '13th' ),
			'twenty-first' => array( 21, '21st' ),
			'hundred and eleventh' => array( 111, '111th' ),
			'hundred and twenty-first' => array( 121, '121st' ),
		);
	}

	/* ─── Numbers ───────────────────────────────────────────────────── */

	#[DataProvider( 'compact_numbers' )]
	public function test_compact_numbers( int|float $value, string $expected ): void {
		$this->assertSame( $expected, Numbers::compact( $value ) );
	}

	/**
	 * @return array<string, array{0: int|float, 1: string}>
	 */
	public static function compact_numbers(): array {
		return array(
			'small'    => array( 847, '847' ),
			'exact k'  => array( 1000, '1k' ),
			'ragged k' => array( 1200, '1.2k' ),
			'million'  => array( 3400000, '3.4M' ),
			'billion'  => array( 1100000000, '1.1B' ),
			'negative' => array( -1200, '-1.2k' ),
			'zero'     => array( 0, '0' ),
		);
	}

	public function test_percent(): void {
		$this->assertSame( '42%', Numbers::percent( 42.4 ) );
		$this->assertSame( '42.4%', Numbers::percent( 42.4, 1 ) );
	}

	/**
	 * A count written the language's way; English is number_format() exactly.
	 */
	#[RequiresPhpExtension( 'intl' )]
	public function test_a_number_in_another_language(): void {
		$this->assertSame( '5.000', Numbers::format_localized( 5000, 'de' ) );
		// French groups with a narrow no-break space; which one depends on the
		// ICU build, so only that it is a space and not a mark.
		$this->assertMatchesRegularExpression( '/^5\p{Zs}000$/u', Numbers::format_localized( 5000, 'fr' ) );
		$this->assertSame( '1.234,57', Numbers::format_localized( 1234.5678, 'de_DE', 2 ) );
		$this->assertSame( '1.234,50', Numbers::format_localized( 1234.5, 'pt-BR', 2 ), 'Decimals are always shown.' );
		$this->assertSame( '9.223.372.036.854.775.807', Numbers::format_localized( PHP_INT_MAX, 'de' ), 'An int is not squeezed through a float.' );
	}

	public function test_a_number_in_english_is_number_format(): void {
		$this->assertSame( number_format( 5000 ), Numbers::format_localized( 5000, 'en' ) );
		$this->assertSame( number_format( 1234.5678, 2 ), Numbers::format_localized( 1234.5678, 'en-GB', 2 ) );
		$this->assertSame( '5,000', Numbers::format_localized( 5000, '' ) );
		$this->assertSame( '5', Numbers::format_localized( 5, 'en', -2 ), 'Negative decimals are none.' );
	}

	/**
	 * ICU rounds a half to the even neighbour by default; number_format()
	 * away from zero. The two paths must agree about the number.
	 */
	#[RequiresPhpExtension( 'intl' )]
	public function test_both_paths_round_a_half_the_same_way(): void {
		$this->assertSame( '3', Numbers::format_localized( 2.5, 'de' ) );
		$this->assertSame( '-3', Numbers::format_localized( -2.5, 'de' ) );
		$this->assertSame( '3', Numbers::format_localized( 2.5, 'en' ) );
		$this->assertSame( "1\u{00A0}%", Numbers::percent_localized( 0.5, 'de' ) );
	}

	#[RequiresPhpExtension( 'intl' )]
	public function test_nothing_rounds_to_minus_zero(): void {
		$this->assertSame( '0', Numbers::format_localized( -0.4, 'de' ) );
		$this->assertSame( '0,00', Numbers::format_localized( -0.004, 'de', 2 ) );
		$this->assertSame( "0\u{00A0}%", Numbers::percent_localized( -0.4, 'de' ) );
		$this->assertSame( '0%', Numbers::percent_localized( -0.4, 'en' ) );
	}

	/**
	 * The language decides the sign's place and spacing, not only the mark.
	 */
	#[RequiresPhpExtension( 'intl' )]
	public function test_a_percentage_in_another_language(): void {
		$this->assertSame( "42\u{00A0}%", Numbers::percent_localized( 42.4, 'de' ) );
		$this->assertMatchesRegularExpression( '/^42,4\p{Zs}%$/u', Numbers::percent_localized( 42.4, 'fr', 1 ) );
		$this->assertSame( "10,00\u{00A0}%", Numbers::percent_localized( 10, 'de', 2 ) );
		$this->assertSame( '42%', Numbers::percent_localized( 42.4, 'ja' ) );
	}

	public function test_a_percentage_in_english_is_percent(): void {
		$this->assertSame( Numbers::percent( 42.4 ), Numbers::percent_localized( 42.4, 'en' ) );
		$this->assertSame( Numbers::percent( 42.44, 1 ), Numbers::percent_localized( 42.44, 'en-US', 1 ) );
		$this->assertSame( '10.00%', Numbers::percent_localized( 10, 'en', 2 ) );
	}

	/**
	 * A price list writes `10%` and `3.9%` in the same column.
	 */
	public function test_trailing_zeros_can_be_trimmed(): void {
		$this->assertSame( '10%', Numbers::percent_localized( 10, 'en', 2, trim: true ) );
		$this->assertSame( '3.9%', Numbers::percent_localized( 3.9, 'en', 2, trim: true ) );
		$this->assertSame( '3.95%', Numbers::percent_localized( 3.949, 'en', 2, trim: true ) );
		$this->assertSame( '100%', Numbers::percent_localized( 100, 'en', 0, trim: true ), 'Only zeros after the mark go.' );
		$this->assertSame( '1,200%', Numbers::percent_localized( 1200, 'en', 2, trim: true ) );
	}

	#[RequiresPhpExtension( 'intl' )]
	public function test_trailing_zeros_are_trimmed_in_another_language_too(): void {
		$this->assertSame( "10\u{00A0}%", Numbers::percent_localized( 10, 'de', 2, trim: true ) );
		$this->assertSame( "3,9\u{00A0}%", Numbers::percent_localized( 3.9, 'de', 2, trim: true ) );
	}

	/**
	 * A tag read from a request cannot throw.
	 */
	#[RequiresPhpExtension( 'intl' )]
	public function test_a_locale_intl_refuses_falls_back_to_english_for_numbers(): void {
		$this->assertSame( '5,000', Numbers::format_localized( 5000, '..' ) );
		$this->assertSame( '5,000', Numbers::format_localized( 5000, str_repeat( 'x', 200 ) ) );
		$this->assertSame( '3.9%', Numbers::percent_localized( 3.9, 'xx_YY', 2, trim: true ) );
	}

	public function test_share(): void {
		$this->assertSame( '25%', Numbers::share( 25, 100 ) );
		$this->assertSame( '—', Numbers::share( 5, 0 ), 'A share of nothing is undefined, not zero.' );
	}

	public function test_change(): void {
		$this->assertSame( '+20%', Numbers::change( 120, 100 ) );
		$this->assertSame( '-20%', Numbers::change( 80, 100 ) );
		$this->assertSame( 'new', Numbers::change( 50, 0 ) );
		$this->assertSame( '—', Numbers::change( 0, 0 ) );
	}

	/* ─── Out of range ────────────────────────────────────────────── */

	public function test_a_size_too_large_for_an_int_is_not_parsed(): void {
		$this->assertNull( Bytes::parse( '20000 PB' ) );
		$this->assertNull( Bytes::parse( '99999999999999999999' ) );
		$this->assertSame( 8 * 1125899906842624, Bytes::parse( '8 PB' ) );
	}

	public function test_a_rate_over_no_time_at_all_does_not_overflow(): void {
		$this->assertStringEndsWith( 'PB/s', Bytes::rate( 1, 1e-300 ) );
	}

	#[RequiresPhpExtension( 'intl' )]
	public function test_a_locale_intl_refuses_falls_back_to_english(): void {
		$this->assertSame( Bytes::format( 1572864 ), Bytes::format_localized( 1572864, '..' ) );
		$this->assertSame( Bytes::format( 1572864 ), Bytes::format_localized( 1572864, str_repeat( 'x', 200 ) ) );
	}

	public function test_a_duration_too_long_for_an_int_is_not_parsed(): void {
		$this->assertNull( Duration::parse( '99999999999999999999:00' ) );
		$this->assertNull( Duration::parse( str_repeat( '9', 400 ) . 'd' ) );
		$this->assertSame( 3723, Duration::parse( '1:02:03' ) );
	}

	public function test_numbers_too_large_for_an_int_still_format(): void {
		$this->assertSame( '1' . str_repeat( '0', 18 ) . 'T', Numbers::compact( 1e30 ) );
		$this->assertSame( '1' . str_repeat( '0', 20 ) . '%', Numbers::percent( 1e20 ) );
		$this->assertSame( '0%', Numbers::percent( -0.4 ) );
	}

	/* ─── A newline on the end ────────────────────────────────────── */

	public function test_a_size_ending_in_a_newline_is_not_parsed(): void {
		$this->assertNull( Bytes::parse( "10 MB\n," ) );
		$this->assertSame( 10485760, Bytes::parse( '10 MB,' ) );
	}

	/* ─── Text::middle (1.6.0) ──────────────────────────────────────── */

	public function test_middle_keeps_both_ends(): void {
		$hash = 'a1b2c3d4e5f60718293a4b5c6d7e8f9a0b1c2d3e4f5a6b7c8d9e0f1a2b3c4d5e';

		$this->assertSame( 'a1b2c3d4e5…a2b3c4d5e', Text::middle( $hash, 10, 9 ) );
		$this->assertSame( 'a1b2c3d4e5…', Text::middle( $hash, 10, 0 ) );
		$this->assertSame( '…c4d5e', Text::middle( $hash, 0, 5 ) );
	}

	public function test_middle_leaves_what_would_not_get_shorter(): void {
		$this->assertSame( 'abcdefghij', Text::middle( 'abcdefghij', 5, 4 ) );
		$this->assertSame( 'abcdefghijk', Text::middle( 'abcdefghijk', 5, 5 ) );
		$this->assertSame( 'abcdefghijkl', Text::middle( 'abcdefghijkl', 5, 6 ), 'same length after shortening' );
		$this->assertSame( 'abcde…hijklm', Text::middle( 'abcdefghijklm', 5, 6 ) );
	}

	public function test_middle_counts_characters(): void {
		$this->assertSame( 'éééé…üü', Text::middle( 'éééééééééüü', 4, 2 ) );
		$this->assertTrue( mb_check_encoding( Text::middle( str_repeat( '漢', 50 ), 3, 3 ), 'UTF-8' ) );
	}

	/* ─── Short names ────────────────────────────────────────────────── */

	public function test_short_name(): void {
		$this->assertSame( 'Pat B.', Text::short_name( 'Pat Buyer' ) );
		$this->assertSame( 'Ana É.', Text::short_name( '  Ana   María  Éclair ' ) );
		$this->assertSame( 'Cher', Text::short_name( 'Cher' ) );
		$this->assertSame( 'sam', Text::short_name( '', 'sam@example.com' ) );
		$this->assertSame( '', Text::short_name( '', 'not-an-address' ) );
		$this->assertSame( 'Jo', Text::short_name( 'Jo (!!)' ) );
		$this->assertSame( 'Abc D.', Text::short_name( 'Abcdef Doe', '', 3 ) );

		// An address given as the name is not a name to put on a public page.
		$this->assertSame( 'sam', Text::short_name( 'sam@example.com' ) );
		$this->assertSame( 'sam T.', Text::short_name( 'sam@example.com Taylor' ) );
		$this->assertSame( '@sam', Text::short_name( '@sam' ) );
	}
}
