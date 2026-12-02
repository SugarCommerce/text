<?php
/**
 * The square something small is drawn on: a background and the colour on it.
 *
 * @package   SugarCommerce\Text\Display
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Text\Display;

use SugarCommerce\Text\Text;

/**
 * Class Tile
 *
 * An icon or a monogram sits on a tile: a square of one colour with the
 * glyph or the letters in another. Every screen that draws one asks the
 * same two questions -- what is the tile, and what reads on it -- and the
 * answer has to be the same everywhere, or one thing looks like two things
 * on two screens. So it is answered here, as the two colours and nothing
 * else: how big the tile is, how round, and whether it is SVG, a `<span>`
 * or a panel's header is the drawing code's business.
 *
 * Two ways a tile gets its colours:
 *
 * - from a colour somebody chose, or did not ({@see self::colour()}). The
 *   tile is that colour and the glyph is black or white, whichever reads
 *   better by WCAG contrast ({@see Color::contrast()}) -- somebody chose
 *   the tile and nobody chose what goes on it. With no colour, the grey of
 *   nobody ({@see Palette::NEUTRAL}): a colour says "this one", and none
 *   was chosen.
 * - from a palette pair ({@see self::pair()}), a pale tint for the tile
 *   and a deep shade of the same hue for the glyph -- a person's own
 *   colour from {@see Avatar::swatch()}, say.
 *
 * The keys are CSS's: `background` and `color`.
 *
 * @since 1.0.0
 */
final readonly class Tile {

	/**
	 * The tile for a colour that may not have been chosen.
	 *
	 * ```php
	 * $tile = Tile::colour( (string) $term->color );
	 * // array( 'background' => '#6d28d9', 'color' => '#ffffff' )
	 * // array( 'background' => '#e9eaee', 'color' => '#5d6470' ) with no colour
	 * ```
	 *
	 * The colour is used as given -- run a stored value through
	 * {@see Color::hex()} first if it may not be one. Something that is not
	 * a colour still gets black on it, which is what `Color::contrast()`
	 * answers for one; only an empty string means "none chosen".
	 *
	 * @since 1.0.0
	 *
	 * @param string $colour The tile's colour, or '' when none was chosen.
	 *
	 * @return array{background: string, color: string}
	 */
	public static function colour( string $colour ): array {
		if ( '' === $colour ) {
			return self::pair( Palette::NEUTRAL );
		}

		return array(
			'background' => $colour,
			'color'      => Color::contrast( $colour ),
		);
	}

	/**
	 * A palette pair as a tile: the tint behind, the shade on top.
	 *
	 * ```php
	 * $tile = Tile::pair( Avatar::swatch( $email, $name, $palette ) );
	 * ```
	 *
	 * A pair missing either half is the grey of nobody, whole: half of one
	 * colour and half of another is a tile nobody chose, and the two halves
	 * of a pair are only known to read on each other together.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $pair `tint` and `shade`, as a {@see Palette} keeps them.
	 *
	 * @return array{background: string, color: string}
	 */
	public static function pair( array $pair ): array {
		$tint  = $pair['tint'] ?? '';
		$shade = $pair['shade'] ?? '';

		if ( ! is_string( $tint ) || ! is_string( $shade ) || '' === $tint || '' === $shade ) {
			$tint  = Palette::NEUTRAL['tint'];
			$shade = Palette::NEUTRAL['shade'];
		}

		return array(
			'background' => $tint,
			'color'      => $shade,
		);
	}

	/**
	 * A name's initials on the tile for a colour.
	 *
	 * ```php
	 * Tile::monogram( 'Trance Essentials Vol 1', '#6d28d9', from_start: true );
	 * // array( 'initials' => 'TE', 'background' => '#6d28d9', 'color' => '#ffffff' )
	 * ```
	 *
	 * The letters are {@see Text::initials()}: a person's first and last
	 * word, or with `$from_start` the first two -- a title is known by how
	 * it starts, so "Trance Essentials Vol 1" is TE, not T1. A person's
	 * monogram in their own palette colour is {@see Avatar}'s.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name       What the letters are taken from.
	 * @param string $colour     The tile's colour, or '' for none ({@see self::colour()}).
	 * @param bool   $from_start The first two words rather than the first and last.
	 *
	 * @return array{initials: string, background: string, color: string}
	 */
	public static function monogram( string $name, string $colour = '', bool $from_start = false ): array {
		return array( 'initials' => Text::initials( $name, $from_start ) ) + self::colour( $colour );
	}
}
