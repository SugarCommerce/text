<?php
/**
 * Rendering a boolean for a person to read.
 *
 * @package   SugarCommerce\Text
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Text;

/**
 * Class Booleans
 *
 * A settings screen shows "Yes", a status column shows "Enabled", a debug
 * panel shows "true". All three are the same value and none of them is
 * `var_export()`.
 *
 * These go through the translation functions, which is the reason they are
 * here rather than inline: "Yes" is a word, and a site in French wants "Oui".
 *
 * @since 1.0.0
 */
final readonly class Booleans {

	/**
	 * The words for yes, read with the case and the space round them gone.
	 *
	 * The same list sugarcommerce/support's Cast reads an imported Yes/No
	 * column with, so a yes means one thing everywhere.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	public const array YES = array( '1', 'true', 'yes', 'y', 'on', 't' );

	/**
	 * The words for no, and the empty string an unticked box leaves.
	 *
	 * @since 1.0.0
	 * @var string[]
	 */
	public const array NO = array( '0', 'false', 'no', 'n', 'off', 'f', '' );

	/**
	 * Yes or no.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value What to read as a boolean.
	 *
	 * @return string
	 */
	public static function yes_no( mixed $value ): string {
		return self::truthy( $value )
			? __( 'Yes', 'sugarcommerce' )
			: __( 'No', 'sugarcommerce' );
	}

	/**
	 * Enabled or disabled.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value What to read as a boolean.
	 *
	 * @return string
	 */
	public static function enabled( mixed $value ): string {
		return self::truthy( $value )
			? __( 'Enabled', 'sugarcommerce' )
			: __( 'Disabled', 'sugarcommerce' );
	}

	/**
	 * On or off.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value What to read as a boolean.
	 *
	 * @return string
	 */
	public static function on_off( mixed $value ): string {
		return self::truthy( $value )
			? __( 'On', 'sugarcommerce' )
			: __( 'Off', 'sugarcommerce' );
	}

	/**
	 * Active or inactive.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value What to read as a boolean.
	 *
	 * @return string
	 */
	public static function active( mixed $value ): string {
		return self::truthy( $value )
			? __( 'Active', 'sugarcommerce' )
			: __( 'Inactive', 'sugarcommerce' );
	}

	/**
	 * What counts as true: only a clear yes.
	 *
	 * true, 1, or one of {@see self::YES} -- "1", "true", "yes", "y", "on",
	 * "t" -- in any case, with space round it. Everything else is false:
	 * "false", "0", an empty box, and also "banana", 2 or an array.
	 *
	 * The values arriving here have been through a database and a form.
	 * Meta comes back as the string "0", a checkbox posts "on", and a
	 * settings array that has been JSON encoded and decoded carries "false"
	 * -- which PHP's cast reads as true, being a non-empty string. Calling
	 * every other non-empty string a yes had the same flaw one step along:
	 * a stored value nobody meant as yes switched the setting on.
	 *
	 * The one reading of a yes for the SugarCommerce packages: Input::bool(),
	 * fields' Value::is_on() and support's Cast::bool() give the same answer.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	public static function truthy( mixed $value ): bool {
		return true === self::read( $value );
	}

	/**
	 * A clear yes, a clear no, or neither.
	 *
	 * For a caller that treats "neither" differently from no -- a typo in a
	 * setting falling back to its default, say. A number is read as the
	 * digits it is written with, so 1 and 1.0 are yes and 2 is neither.
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool|null Null when it is neither.
	 */
	public static function read( mixed $value ): ?bool {
		if ( is_bool( $value ) ) {
			return $value;
		}

		if ( is_int( $value ) || is_float( $value ) ) {
			$value = (string) $value;
		}

		if ( ! is_string( $value ) ) {
			return null;
		}

		$word = strtolower( trim( $value ) );

		if ( in_array( $word, self::YES, true ) ) {
			return true;
		}

		return in_array( $word, self::NO, true ) ? false : null;
	}
}
