<?php
/**
 * Elapsed time.
 *
 * @package   SugarCommerce\Text
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Text;

/**
 * A length of time, in four registers.
 *
 * `clock()` for media, where alignment matters and the reader is
 * scrubbing. `compact()` for tables. `words()` for prose, where "about
 * two hours" is more useful than "2h 3m". `phrase()` for a sentence that
 * has to be exact -- "the link works for 3 days and 4 hours" -- in the
 * site's language.
 *
 * @since 1.0.0
 */
final readonly class Duration {

	/**
	 * A media timestamp: `4:03`, `1:02:03`.
	 *
	 * The hour component is omitted below an hour, because `0:04:03` on a
	 * four-minute track is noise.
	 *
	 * @since 1.0.0
	 *
	 * @param int $seconds Duration in seconds.
	 *
	 * @return string
	 */
	public static function clock( int $seconds ): string {
		$sign    = $seconds < 0 ? '-' : '';
		$seconds = abs( $seconds );

		$hours   = intdiv( $seconds, 3600 );
		$minutes = intdiv( $seconds % 3600, 60 );
		$rest    = $seconds % 60;

		if ( $hours > 0 ) {
			return sprintf( '%s%d:%02d:%02d', $sign, $hours, $minutes, $rest );
		}

		return sprintf( '%s%d:%02d', $sign, $minutes, $rest );
	}

	/**
	 * A compact breakdown: `2h 5m`, `45s`, `3d 4h`.
	 *
	 * Shows at most two units, because the third never changes a decision.
	 *
	 * @since 1.0.0
	 *
	 * @param int $seconds Duration in seconds.
	 * @param int $parts   How many units to show.
	 *
	 * @return string
	 */
	public static function compact( int $seconds, int $parts = 2 ): string {
		$sign    = $seconds < 0 ? '-' : '';
		$seconds = abs( $seconds );

		if ( 0 === $seconds ) {
			return '0s';
		}

		$units = array(
			'd' => 86400,
			'h' => 3600,
			'm' => 60,
			's' => 1,
		);
		$out   = array();

		foreach ( $units as $suffix => $length ) {
			if ( count( $out ) >= max( 1, $parts ) ) {
				break;
			}

			$count = intdiv( $seconds, $length );

			if ( $count > 0 || array() !== $out ) {
				if ( $count > 0 ) {
					$out[] = $count . $suffix;
				}

				$seconds %= $length;
			}
		}

		return $sign . implode( ' ', $out );
	}

	/**
	 * A rounded phrase: `about 2 hours`, `just under a minute`.
	 *
	 * Deliberately imprecise. Where a duration is being read rather than
	 * measured, a rounded phrase carries the meaning and a precise one
	 * invites the reader to do arithmetic they did not want to do.
	 *
	 * @since 1.0.0
	 *
	 * @param int $seconds Duration in seconds.
	 *
	 * @return string
	 */
	public static function words( int $seconds ): string {
		$seconds = abs( $seconds );

		return match ( true ) {
			$seconds < 5      => 'a moment',
			$seconds < 45     => $seconds . ' seconds',
			$seconds < 90     => 'about a minute',
			$seconds < 3600   => 'about ' . (int) round( $seconds / 60 ) . ' minutes',
			$seconds < 5400   => 'about an hour',
			$seconds < 86400  => 'about ' . (int) round( $seconds / 3600 ) . ' hours',
			$seconds < 172800 => 'about a day',
			default           => 'about ' . (int) round( $seconds / 86400 ) . ' days',
		};
	}

	/**
	 * An exact phrase, translated: `3 days and 4 hours`, `1 minute`.
	 *
	 * The units are days, hours, minutes and seconds, the largest first,
	 * as compact() picks them: a unit with nothing in it is left out, so
	 * three days and five minutes is `3 days and 5 minutes`. What is past
	 * the last unit shown is dropped, not rounded -- a limit of `3 days and
	 * 4 hours` is never said as longer than it is.
	 *
	 * Every unit goes through `_n()` and the joins through `__()` and
	 * `_x()`, in the `sugarcommerce` domain, so the phrase reads right in
	 * the site's language. Use words() where an approximate answer is
	 * better; it is English only.
	 *
	 * @since 1.1.0
	 *
	 * @param int $seconds Duration in seconds. The sign is ignored.
	 * @param int $parts   How many units to say at most; below 1 is 1.
	 *
	 * @return string `0 seconds` for zero.
	 */
	public static function phrase( int $seconds, int $parts = 2 ): string {
		// abs() of PHP_INT_MIN is a float; one second less is the same phrase.
		$seconds = PHP_INT_MIN === $seconds ? PHP_INT_MAX : abs( $seconds );
		$parts   = max( 1, $parts );
		$out     = array();

		foreach ( array( 86400, 3600, 60, 1 ) as $length ) {
			if ( count( $out ) >= $parts ) {
				break;
			}

			$count    = intdiv( $seconds, $length );
			$seconds %= $length;

			if ( $count > 0 ) {
				$out[] = self::unit( $count, $length );
			}
		}

		if ( array() === $out ) {
			return self::unit( 0, 1 );
		}

		$last = array_pop( $out );

		if ( array() === $out ) {
			return $last;
		}

		return sprintf(
			/* translators: 1: the first lengths of time, e.g. "3 days" or "3 days, 4 hours", 2: the last, e.g. "5 minutes". */
			__( '%1$s and %2$s', 'sugarcommerce' ),
			implode( _x( ', ', 'between lengths of time in a list', 'sugarcommerce' ), $out ),
			$last
		);
	}

	/**
	 * One unit of a phrase, counted: `1 day`, `4 hours`.
	 *
	 * @since 1.1.0
	 *
	 * @param int $count  How many.
	 * @param int $length The unit's length in seconds: 86400, 3600, 60 or 1.
	 *
	 * @return string
	 */
	private static function unit( int $count, int $length ): string {
		$number = number_format_i18n( $count );

		return match ( $length ) {
			/* translators: %s: a number of days. */
			86400   => sprintf( _n( '%s day', '%s days', $count, 'sugarcommerce' ), $number ),
			/* translators: %s: a number of hours. */
			3600    => sprintf( _n( '%s hour', '%s hours', $count, 'sugarcommerce' ), $number ),
			/* translators: %s: a number of minutes. */
			60      => sprintf( _n( '%s minute', '%s minutes', $count, 'sugarcommerce' ), $number ),
			/* translators: %s: a number of seconds. */
			default => sprintf( _n( '%s second', '%s seconds', $count, 'sugarcommerce' ), $number ),
		};
	}

	/**
	 * Parse `1:02:03`, `4:03`, `90s`, `2h 5m` back to seconds.
	 *
	 * @since 1.0.0
	 *
	 * @param string $value Written duration.
	 *
	 * @return int|null Null when unparseable, or too long for an int.
	 */
	public static function parse( string $value ): ?int {
		$value = trim( strtolower( $value ) );

		if ( '' === $value ) {
			return null;
		}

		// Clock form.
		if ( 1 === preg_match( '/^(\d+):([0-5]?\d)(?::([0-5]?\d))?$/D', $value, $m ) ) {
			return self::whole(
				isset( $m[3] )
					? ( (float) $m[1] * 3600 ) + ( (float) $m[2] * 60 ) + (float) $m[3]
					: ( (float) $m[1] * 60 ) + (float) $m[2]
			);
		}

		// Suffixed form, possibly several parts.
		if ( ! preg_match_all( '/(\d+(?:\.\d+)?)\s*(d|h|m|s)/', $value, $matches, PREG_SET_ORDER ) ) {
			return null;
		}

		$units   = array(
			'd' => 86400,
			'h' => 3600,
			'm' => 60,
			's' => 1,
		);
		$seconds = 0.0;

		foreach ( $matches as $match ) {
			$seconds += (float) $match[1] * $units[ $match[2] ];
		}

		return self::whole( $seconds );
	}

	/**
	 * Seconds rounded to an int, or null when no int holds them.
	 *
	 * @param float $seconds Seconds.
	 *
	 * @return int|null
	 * @since 1.0.0
	 */
	private static function whole( float $seconds ): ?int {
		$rounded = round( $seconds );

		return $rounded >= (float) PHP_INT_MIN && $rounded < (float) PHP_INT_MAX ? (int) $rounded : null;
	}
}
