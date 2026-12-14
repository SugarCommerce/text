<?php
/**
 * People's names.
 *
 * @package   SugarCommerce\Text
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.1.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Text;

/**
 * A person's first name, for anything shown to other people.
 *
 * "Sarah in Ireland bought Vocal Pack" is friendly; "Sarah Smith" or
 * "sarah.smith@example.com" is somebody's identity on a stranger's screen.
 * The rule here is the one a recent-sale notice or a public testimonial
 * needs: the given name or nothing, and never any part of the surname --
 * when it cannot tell which word is which, it gives nothing.
 *
 * @since 1.1.0
 */
final class Names {

	/**
	 * Titles said before a name, lower case and without a full stop.
	 *
	 * @since 1.1.0
	 *
	 * @var list<string>
	 */
	private const array TITLES = array( 'mr', 'mrs', 'ms', 'miss', 'mx', 'dr', 'prof', 'sir', 'dame', 'lady', 'lord', 'rev', 'fr' );

	/**
	 * Words that begin a surname, lower case: a name that starts with one
	 * has no given name in front of it. "Al" is left out: it is far more
	 * often Al Green than al-Rashid. A given name that is also on the list
	 * ("Van Morrison") gives nothing, which is the safe way to be wrong.
	 *
	 * @since 1.1.0
	 *
	 * @var list<string>
	 */
	private const array PARTICLES = array( 'van', 'von', 'de', 'der', 'den', 'del', 'della', 'di', 'da', 'du', 'dos', 'das', 'la', 'le', 'el', 'bin', 'ibn', 'ter', 'ten', 'st' );

	/**
	 * The first given name in a full name: "Sarah" from "Sarah Jane Smith".
	 *
	 * - The first word only, so a surname never comes along. "Mary-Jane
	 *   Watson" is "Mary-Jane"; "Jan van der Berg" is "Jan".
	 * - "Smith, Sarah" -- surname first, with a comma -- is "Sarah".
	 * - A title in front is passed over when a given name and a surname
	 *   follow it: "Dr Sarah Smith" is "Sarah", "Mr Smith" is ''.
	 * - An initial gives nothing ("J. Smith", "J.R. Smith"), and so does a
	 *   name that starts with a surname particle ("de la Cruz"): the next
	 *   word could be the surname.
	 * - Anything with an `@` gives nothing: some customers type their email
	 *   address as their name.
	 * - A single word is taken as the given name -- it is all the person
	 *   chose to give.
	 * - Characters other than letters, a hyphen or an apostrophe are
	 *   dropped ("Sarah," is "Sarah"); the case is kept as typed.
	 *
	 * Names written family name first without a comma (as is usual in
	 * Chinese, Japanese, Korean and Hungarian) cannot be told apart from given name
	 * first; their first word is the family name. Where that matters, ask
	 * the customer for a first name rather than deriving one.
	 *
	 * @since 1.1.0
	 *
	 * @param string $full_name The name as stored.
	 *
	 * @return string Empty when there is no first name that is safe to show.
	 */
	public static function first( string $full_name ): string {
		if ( str_contains( $full_name, '@' ) ) {
			return '';
		}

		// "Smith, Sarah": one word, then a comma, is surname first. Anything
		// longer before the comma ("Sarah Smith, Jr.") is the name itself.
		$comma = explode( ',', $full_name, 2 );

		if ( 2 === count( $comma ) && 1 === count( Strings::words( $comma[0] ) ) && array() !== Strings::words( $comma[1] ) ) {
			$words = Strings::words( $comma[1] );
		} else {
			$words = Strings::words( $comma[0] );
		}

		if ( array() !== $words && in_array( self::bare( $words[0] ), self::TITLES, true ) ) {
			// After a title there has to be a surname as well as the given
			// name, or the one word left is the surname.
			$words = count( $words ) >= 3 ? array_slice( $words, 1 ) : array();
		}

		if ( array() === $words ) {
			return '';
		}

		$word = $words[0];

		if ( self::is_initial( $word ) || in_array( self::bare( $word ), self::PARTICLES, true ) ) {
			return '';
		}

		$first = trim( (string) preg_replace( '/[^\p{L}\p{M}\'\x{2019}-]/u', '', $word ), "-'\u{2019}" );

		// What is left has to be a name: two letters at least, so a stray
		// initial written without a full stop is not shown either.
		return mb_strlen( (string) preg_replace( '/[^\p{L}]/u', '', $first ) ) >= 2 ? $first : '';
	}

	/**
	 * Whether a word is an initial: "J", "J.", "J.R." or "J.-P.".
	 *
	 * @since 1.1.0
	 *
	 * @param string $word One word.
	 *
	 * @return bool
	 */
	private static function is_initial( string $word ): bool {
		// Single letters, each apart from the next by a full stop or hyphen.
		return 1 === preg_match( '/^\p{L}\p{M}*(?:[.\-]+\p{L}\p{M}*)*[.,]*$/u', $word );
	}

	/**
	 * A word lower case, with full stops and commas off, to compare with a list.
	 *
	 * @since 1.1.0
	 *
	 * @param string $word One word.
	 *
	 * @return string
	 */
	private static function bare( string $word ): string {
		return mb_strtolower( trim( $word, '.,' ) );
	}
}
