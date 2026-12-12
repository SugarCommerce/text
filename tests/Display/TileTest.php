<?php
/**
 * The square an icon or a monogram sits on.
 *
 * @package SugarCommerce\Text
 */

declare( strict_types=1 );

namespace SugarCommerce\Text\Tests\Display;

use SugarCommerce\Text\Display\Avatar;
use SugarCommerce\Text\Display\Palette;
use SugarCommerce\Text\Display\Tile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( Tile::class )]
final class TileTest extends TestCase {

	/**
	 * A chosen colour is the tile, and what reads on it goes on top.
	 */
	public function test_a_chosen_colour_is_the_tile_with_what_reads_on_it(): void {
		$this->assertSame(
			array(
				'background' => '#6d28d9',
				'color'      => '#ffffff',
			),
			Tile::colour( '#6d28d9' )
		);

		$this->assertSame(
			array(
				'background' => '#fff3b5',
				'color'      => '#000000',
			),
			Tile::colour( '#fff3b5' )
		);
	}

	/**
	 * The colour goes through as given: the tile is what was chosen, not a
	 * respelling of it.
	 */
	public function test_the_colour_is_used_as_given(): void {
		$this->assertSame( '#ABC', Tile::colour( '#ABC' )['background'] );
		$this->assertSame( 'red', Tile::colour( 'red' )['background'] );
		$this->assertSame( '#000000', Tile::colour( 'red' )['color'], 'Black on what is not a colour, as Color::contrast() says.' );
	}

	/**
	 * No colour is the grey of nobody.
	 */
	public function test_no_colour_is_the_grey_of_nobody(): void {
		$this->assertSame(
			array(
				'background' => Palette::NEUTRAL['tint'],
				'color'      => Palette::NEUTRAL['shade'],
			),
			Tile::colour( '' )
		);
	}

	/**
	 * A pair is the tint behind and the shade on top.
	 */
	public function test_a_pair_is_its_tint_behind_its_shade(): void {
		$sky = Palette::sweet()['sky'];

		$this->assertSame(
			array(
				'background' => $sky['tint'],
				'color'      => $sky['shade'],
			),
			Tile::pair( $sky )
		);
	}

	/**
	 * A person's own colour, as their monogram has it.
	 */
	public function test_a_swatch_is_a_pair(): void {
		$swatch = Avatar::swatch( 'ada@example.com', 'Ada Lovelace' );

		$this->assertSame(
			array(
				'background' => $swatch['tint'],
				'color'      => $swatch['shade'],
			),
			Tile::pair( $swatch )
		);
	}

	/**
	 * Half a pair is nobody's: never one colour's tint under another's shade.
	 */
	public function test_half_a_pair_is_the_grey_of_nobody(): void {
		$grey = array(
			'background' => Palette::NEUTRAL['tint'],
			'color'      => Palette::NEUTRAL['shade'],
		);

		$this->assertSame( $grey, Tile::pair( array( 'tint' => '#ffdde1' ) ) );
		$this->assertSame( $grey, Tile::pair( array( 'shade' => '#a6283d' ) ) );
		$this->assertSame( $grey, Tile::pair( array(
			'tint' => '#ffdde1',
			'shade' => '',
		) ) );
		$this->assertSame( $grey, Tile::pair( array(
			'tint' => array( '#ffdde1' ),
			'shade' => '#a6283d',
		) ) );
		$this->assertSame( $grey, Tile::pair( array() ) );
	}

	/**
	 * A monogram is the initials first, then the tile, in that order: a
	 * shape some callers add their own keys after.
	 */
	public function test_a_monogram_is_initials_on_the_tile(): void {
		$this->assertSame(
			array(
				'initials'   => 'TE',
				'background' => '#6d28d9',
				'color'      => '#ffffff',
			),
			Tile::monogram( 'Trance Essentials Vol 1', '#6d28d9', from_start: true )
		);
	}

	/**
	 * A person is their first and last word; a title its first two.
	 */
	public function test_a_monogram_takes_the_letters_text_takes(): void {
		$this->assertSame( 'T1', Tile::monogram( 'Trance Essentials Vol 1', '#6d28d9' )['initials'] );
		$this->assertSame( 'TE', Tile::monogram( 'Trance Essentials Vol 1', '#6d28d9', true )['initials'] );
	}

	/**
	 * A monogram with no colour is on the grey.
	 */
	public function test_a_monogram_with_no_colour_is_on_the_grey(): void {
		$tile = Tile::monogram( 'Loops' );

		$this->assertSame( 'L', $tile['initials'] );
		$this->assertSame( Palette::NEUTRAL['tint'], $tile['background'] );
		$this->assertSame( Palette::NEUTRAL['shade'], $tile['color'] );
	}
}
