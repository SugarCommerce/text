<?php
/**
 * Monogram avatars and the palette they are drawn from.
 *
 * @package SugarCommerce\Text
 */

declare( strict_types=1 );

namespace SugarCommerce\Text\Tests\Display;

use SugarCommerce\Text\Display\Avatar;
use SugarCommerce\Text\Display\Color;
use SugarCommerce\Text\Numbers;
use SugarCommerce\Text\Display\Palette;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( Avatar::class )]
#[CoversClass( Palette::class )]
#[CoversClass( Numbers::class )]
final class MonogramTest extends TestCase {

	/**
	 * Names, addresses and the letters they make.
	 *
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public static function names(): array {
		return array(
			'first and last'       => array( 'Ada Lovelace', '', 'AL' ),
			'middle name skipped'  => array( 'Ada King Lovelace', '', 'AL' ),
			'one word'             => array( 'Ada', '', 'A' ),
			'small letters'        => array( 'ada lovelace', '', 'AL' ),
			'quoted'               => array( '"Ada" (Lovelace)', '', 'AL' ),
			'emoji word skipped'   => array( 'Ada 🎉 Lovelace 🎉', '', 'AL' ),
			'hyphen splits words'  => array( 'Mary Smith-Jones', '', 'MJ' ),
			'accented'             => array( 'élodie ørsted', '', 'ÉØ' ),
			'no capitals'          => array( '李 小龍', '', '李小' ),
			'digits count'         => array( '3M Company', '', '3C' ),
			'falls to the address' => array( '', 'ada.lovelace@example.test', 'A' ),
			'emoji only, address'  => array( '🎉', '_bob@example.test', 'B' ),
			'nothing'              => array( '', '', '' ),
			'nothing but an emoji' => array( '🎉', '', '' ),
			'address of symbols'   => array( '', '__@example.test', '' ),
		);
	}

	/**
	 * The first letter of the first and last word, or of the address.
	 *
	 * @param string $name     Name.
	 * @param string $email    Address.
	 * @param string $expected Letters.
	 */
	#[DataProvider( 'names' )]
	public function test_the_letters( string $name, string $email, string $expected ): void {
		$this->assertSame( $expected, Avatar::initials( $name, $email ) );
	}

	/**
	 * Twelve colours, in wheel order, and the letters of each can be read
	 * on its tile: WCAG AA for body text, 4.5 to 1.
	 */
	public function test_every_sweet_pair_can_be_read(): void {
		$palette = Palette::sweet();

		$this->assertSame(
			array( 'strawberry', 'cherry', 'peach', 'apricot', 'lemon', 'lime', 'mint', 'sky', 'blueberry', 'lavender', 'grape', 'bubblegum' ),
			array_keys( $palette )
		);

		foreach ( $palette as $key => $colour ) {
			$this->assertNotSame( '', $colour['name'], $key );
			$this->assertGreaterThanOrEqual( 4.5, Color::ratio( $colour['tint'], $colour['shade'] ), $key );
		}

		$this->assertGreaterThanOrEqual( 4.5, Color::ratio( Palette::NEUTRAL['tint'], Palette::NEUTRAL['shade'] ) );
		$this->assertSame( $palette, Palette::clean( $palette ), 'The sweet palette is clean as it is.' );
	}

	/**
	 * What is not a colour is left out; nothing usable is the fallback.
	 */
	public function test_clean(): void {
		$cleaned = Palette::clean(
			array(
				'liquorice' => array(
					'name'  => 'Liquorice',
					'tint'  => '#EEEEEE',
					'shade' => '#111',
				),
				'unnamed'   => array(
					'tint'  => '#eeeeee',
					'shade' => '#111111',
				),
				'broken'    => array(
					'tint'  => 'red',
					'shade' => '#111111',
				),
				'no shade'  => array( 'tint' => '#eeeeee' ),
				'too long'  => array(
					'tint'  => '#eeeeeee',
					'shade' => '#111111',
				),
				'nonsense'  => 'pink',
			),
			array( 'x' => Palette::NEUTRAL )
		);

		$this->assertSame( array( 'liquorice', 'unnamed' ), array_keys( $cleaned ) );
		$this->assertSame( '#eeeeee', $cleaned['liquorice']['tint'], 'Written the one way Color writes it.' );
		$this->assertSame( '#111111', $cleaned['liquorice']['shade'], 'The short form widened.' );
		$this->assertSame( 'unnamed', $cleaned['unnamed']['name'], 'The key names a colour with no name.' );

		$fallback = array( 'x' => Palette::NEUTRAL );

		$this->assertSame( $fallback, Palette::clean( array(), $fallback ) );
		$this->assertSame( $fallback, Palette::clean( 'nonsense', $fallback ) );
		$this->assertSame( array(), Palette::clean( null ) );
	}

	/**
	 * A thing keeps its colour, and every colour is somebody's.
	 */
	public function test_pick(): void {
		$palette = Palette::sweet();
		$keys    = array_keys( $palette );

		$this->assertSame( $keys[ crc32( 'ada@example.test' ) % 12 ], Palette::pick( $palette, 'ada@example.test' ) );
		$this->assertSame( '', Palette::pick( $palette, '' ) );
		$this->assertSame( '', Palette::pick( array(), 'ada' ) );

		$used = array();

		for ( $i = 0; $i < 200; $i++ ) {
			$used[ Palette::pick( $palette, "customer{$i}@example.test" ) ] = true;
		}

		$this->assertCount( 12, $used );
	}

	/**
	 * By address, whatever its capitals; by name without one; nobody is grey.
	 */
	public function test_a_person_keeps_their_colour(): void {
		$one = Avatar::swatch( 'Ada@Example.test', 'Ada Lovelace' );

		$this->assertSame( $one, Avatar::swatch( '  ada@example.TEST ', 'Somebody Else' ) );
		$this->assertArrayHasKey( $one['key'], Palette::sweet() );
		$this->assertSame( Palette::sweet()[ $one['key'] ]['tint'], $one['tint'] );

		$this->assertSame( Avatar::swatch( '', 'Ada Lovelace' ), Avatar::swatch( '', 'ada lovelace ' ) );
		$this->assertSame( Palette::pick( Palette::sweet(), 'ada lovelace' ), Avatar::swatch( '', 'Ada Lovelace' )['key'] );

		$nobody = Avatar::swatch( '', '' );

		$this->assertSame( '', $nobody['key'] );
		$this->assertSame( Palette::NEUTRAL['tint'], $nobody['tint'] );
		$this->assertSame( Palette::NEUTRAL['shade'], $nobody['shade'] );

		$own = array(
			'only' => array(
				'name'  => 'Only',
				'tint'  => '#eeeeee',
				'shade' => '#111111',
			),
		);

		$this->assertSame( 'only', Avatar::swatch( 'ada@example.test', '', $own )['key'] );
	}

	/**
	 * A monogram is an inline SVG of the size asked for, in the person's pair.
	 */
	public function test_a_monogram_is_drawn_inline(): void {
		$avatar = Avatar::monogram( 'Ada Lovelace', 'ada@example.test', 40, array( 'class' => 'shop-avatar' ) );
		$colour = Avatar::swatch( 'ada@example.test' );

		$this->assertStringStartsWith( '<svg class="shop-avatar avatar avatar-40" width="40" height="40" viewBox="0 0 40 40" role="img" aria-hidden="true" focusable="false"', $avatar );
		$this->assertStringContainsString( 'font-size="16"', $avatar, 'Two letters at two fifths.' );
		$this->assertStringContainsString( '>AL</text>', $avatar );
		$this->assertStringContainsString( '<rect width="40" height="40" fill="' . $colour['tint'] . '"/>', $avatar );
		$this->assertStringContainsString( 'fill="' . $colour['shade'] . '"', $avatar );
		$this->assertStringContainsString( 'style="border-radius:20%;overflow:hidden;vertical-align:middle"', $avatar );
		$this->assertStringEndsWith( '</svg>', $avatar );

		$one = Avatar::monogram( 'Ada', '', 40 );

		$this->assertStringContainsString( 'font-size="18.4"', $one, 'One letter a little larger.' );
		$this->assertStringStartsWith( '<svg class="avatar avatar-40"', $one );
	}

	/**
	 * Labelled when asked, styled, clamped, escaped; a figure for nobody.
	 */
	public function test_monogram_options(): void {
		$labelled = Avatar::monogram_svg( 'A"', Palette::NEUTRAL, 32, array(
			'label' => 'Ada & "Co"',
			'style' => 'margin:0',
		) );

		$this->assertStringContainsString( 'role="img" aria-label="Ada &amp; &quot;Co&quot;"', $labelled );
		$this->assertStringNotContainsString( 'aria-hidden', $labelled );
		$this->assertStringContainsString( '>A&quot;</text>', $labelled );
		$this->assertStringContainsString( 'style="border-radius:20%;overflow:hidden;vertical-align:middle;margin:0"', $labelled );

		$this->assertStringContainsString( 'width="12"', Avatar::monogram_svg( 'A', Palette::NEUTRAL, 1 ) );
		$this->assertStringContainsString( 'width="512"', Avatar::monogram_svg( 'A', Palette::NEUTRAL, 9999 ) );

		$figure = Avatar::monogram( '', '', 50 );

		$this->assertStringNotContainsString( '<text', $figure );
		$this->assertStringContainsString( '<g fill="' . Palette::NEUTRAL['shade'] . '"><circle cx="25" cy="19" r="8.5"/><path d="M10 50 a15 15 0 0 1 30 0 z"/></g>', $figure );
		$this->assertStringContainsString( 'fill="' . Palette::NEUTRAL['tint'] . '"', $figure );

		$own = Avatar::monogram(
			'Ada',
			'ada@example.test',
			32,
			array(
				'palette' => array(
					'only' => array(
						'name'  => 'Only',
						'tint'  => '#abcdef',
						'shade' => '#123456',
					),
				),
			)
		);

		$this->assertStringContainsString( 'fill="#abcdef"', $own );
		$this->assertStringContainsString( 'fill="#123456"', $own );
	}

	/**
	 * A monogram as a file: square, the pair swapped on a dark screen, escaped.
	 */
	public function test_a_monogram_document(): void {
		$colour   = Avatar::swatch( 'ada@example.test' );
		$document = Avatar::monogram_document( 'AL', $colour, 128 );

		$this->assertStringStartsWith( '<svg xmlns="http://www.w3.org/2000/svg" width="128" height="128" viewBox="0 0 100 100">', $document );
		$this->assertStringContainsString( '.t{fill:' . $colour['tint'] . '}.l{fill:' . $colour['shade'] . '}', $document );
		$this->assertStringContainsString( '@media (prefers-color-scheme:dark){.t{fill:' . $colour['shade'] . '}.l{fill:' . $colour['tint'] . '}}', $document );
		$this->assertStringContainsString( 'font-size="40" font-weight="600">AL</text>', $document );
		$this->assertStringNotContainsString( 'border-radius', $document );
		$this->assertStringEndsWith( '</svg>', $document );

		// It is a well-formed document on its own.
		$this->assertNotFalse( simplexml_load_string( $document ) );

		// One letter a little larger; nobody a figure; letters are text.
		$this->assertStringContainsString( 'font-size="46"', Avatar::monogram_document( 'A', $colour ) );
		$this->assertStringContainsString( '<circle', Avatar::monogram_document( '', $colour ) );
		$this->assertStringContainsString( '>&lt;b&gt;</text>', Avatar::monogram_document( '<b>', $colour ) );

		// What is not a colour is the neutral grey; the size is clamped.
		$broken = Avatar::monogram_document( 'A', array(
			'tint' => 'url(x)',
			'shade' => '";}',
		) );

		$this->assertStringContainsString( '.t{fill:' . Palette::NEUTRAL['tint'] . '}', $broken );
		$this->assertStringContainsString( 'width="1024"', Avatar::monogram_document( 'A', $colour, 5000 ) );
	}

	/**
	 * A monogram as a PNG: the size asked for, the tint behind, and nothing
	 * for letters it has no font to draw.
	 */
	public function test_a_monogram_png(): void {
		if ( ! function_exists( 'imagecreatefromstring' ) ) {
			$this->markTestSkipped( 'No GD.' );
		}

		$colour = Avatar::swatch( 'ada@example.test' );
		$figure = Avatar::monogram_png( '', $colour, 64 );
		$image  = imagecreatefromstring( $figure );

		$this->assertStringStartsWith( "\x89PNG", $figure );
		$this->assertNotFalse( $image );
		$this->assertSame( 64, imagesx( $image ) );
		$this->assertSame( 64, imagesy( $image ) );

		// The corner is the tint.
		$this->assertSame( $colour['tint'], sprintf( '#%06x', imagecolorat( $image, 1, 1 ) & 0xFFFFFF ) );

		// Letters need a font.
		$this->assertSame( '', Avatar::monogram_png( 'AL', $colour, 64 ) );
		$this->assertSame( '', Avatar::monogram_png( 'AL', $colour, 64, '/no/such/font.ttf' ) );

		$font = '/System/Library/Fonts/Supplemental/Arial.ttf';

		if ( function_exists( 'imagettftext' ) && is_readable( $font ) ) {
			$letters = imagecreatefromstring( Avatar::monogram_png( 'AL', $colour, 64, $font ) );

			$this->assertNotFalse( $letters );

			// Some of the shade where the letters are.
			$inked = 0;

			for ( $x = 8; $x < 56; $x++ ) {
				$inked += ( imagecolorat( $letters, $x, 32 ) & 0xFFFFFF ) !== ( imagecolorat( $letters, 1, 1 ) & 0xFFFFFF ) ? 1 : 0;
			}

			$this->assertGreaterThan( 4, $inked );
		}
	}

	/**
	 * Which way a figure went.
	 */
	public function test_trend(): void {
		$this->assertSame( Numbers::TREND_UP, Numbers::trend( 2, 1 ) );
		$this->assertSame( Numbers::TREND_DOWN, Numbers::trend( 1, 2 ) );
		$this->assertSame( Numbers::TREND_LEVEL, Numbers::trend( 2, 2 ) );
		$this->assertSame( Numbers::TREND_UP, Numbers::trend( 0.2, 0.1 ) );
		$this->assertSame( Numbers::TREND_DOWN, Numbers::trend( -0.5, 0 ) );
		$this->assertSame( Numbers::TREND_LEVEL, Numbers::trend( 3, 3.0 ) );
		$this->assertSame( Numbers::TREND_LEVEL, Numbers::trend( 0, 0 ) );
		$this->assertSame( Numbers::TREND_UP, Numbers::trend( 5, 0 ), 'From nought is still up.' );
	}
}
