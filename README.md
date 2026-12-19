# Text

Turn raw values into something a person can read.

## What it does

Every admin screen ends up with the same formatters written inline -- a title cut to fit a column, `1.2k`, `2.4 MB`,
"red, green and blue", `Licence activations` from `licence_activations`. They are each small, which is exactly why
they get rewritten per screen and drift apart. This is one copy of each. Shaping what a person typed is
`sugarcommerce/sanitize`; CSV is `sugarcommerce/csv`.

## Features

- Shorten text to fit -- at a word, at an exact width, to a number of words, or keeping both ends of a hash
- Turn a machine key into a label, and convert between camelCase, snake_case, Title Case and sentence case
- Join a list into "red, green and blue", pluralise against a count, write 1st, 2nd, 3rd
- Write counts, percentages and changes the way the site -- or the customer's language -- writes numbers
- Format bytes and durations, and parse `512M` and `2h 5m` back
- Say a length of time exactly and translated: "3 days and 4 hours"
- Take a first name safe to show strangers from a full name -- never any of the surname
- Make a slug from any alphabet, and read a yes or a no the one way every package does

## Installation

```bash
composer require sugarcommerce/text
```

## Quick start

```php
use SugarCommerce\Text\Numbers;
use SugarCommerce\Text\Text;

// An order list row.
Text::truncate( $product_title, 40 );          // "Midnight Drive - Extended Master…"
Text::plural( $count, 'item' );                 // "1 item" / "4 items"
Numbers::percent_i18n( Numbers::rate( 3, 40 ) );// "7.5%" -- "7,5%" on a German site
Text::humanize( 'licence_activations' );        // "Licence activations"
```

Everything returns plain text and escapes nothing. Escape where it is printed.

## Text for display

```php
use SugarCommerce\Text\Text;

Text::truncate( $title, 40 );                 // at a word, the ellipsis inside the 40
Text::cut( $sku_list, 20 );                    // exactly 20, wherever that falls: "SKU-1, SKU-2, SKU-..."
Text::truncate_words( $description, 20 );      // twenty words and "..."
Text::middle( $hash, 10, 8 );                  // "a1b2c3d4e5…c3d4e5f6" -- both ends kept
Text::excerpt( $post_content, 160, strip_tags: true );
Text::paragraphs( $note );                     // every line break a paragraph, blanks dropped

Text::list( array( 'red', 'green', 'blue' ) ); // "red, green and blue"
Text::list( $names, 'and', 3 );                // "Ada, Bob, Cy and 4 more"
Text::plural( 3, 'entry' );                    // "3 entries"
Text::ordinal( 22 );                           // "22nd"
Text::dash( $maybe_empty );                    // the value, or an em dash -- 0 is a value

Text::initials( 'Dave Michael Sherlock' );     // "DS" -- first and last, for a person
Text::initials( 'Trance Vol 1', from_start: true ); // "TV" -- first two, for a title
Text::acronym( 'Acme Trading Co' );            // "ATC" -- one from every word
Text::short_name( 'Pat Buyer' );                // "Pat B." -- a name shown to strangers
```

## Case

```php
Text::humanize( 'track_BPM' );     // "Track BPM" -- sentence case, capitals kept
Text::name_case( 'GEORGE HILL' );  // "George Hill"
Text::title( 'élan vital' );       // "Élan Vital"
Text::sentence( 'HELLO THERE' );   // "Hello there"
Text::upper_first( 'élan VITAL' ); // "Élan VITAL" -- ucfirst() for any script; PHP 8.3 has no mb_ucfirst()
Text::lower_first( 'Checked' );    // "checked" -- for a phrase put after other words
Text::camel( 'order_total' );      // "orderTotal"
Text::snake( 'HTMLParser' );       // "html_parser"
Text::latin( 'Élan Привет' );      // "Elan Privet" -- plain letters, for a slug or a card statement
```

## Masking

```php
Text::mask( $licence_key );        // "AB12********3A9F" -- the length kept, for its owner
Text::redact( $access_key );       // "AKIA…WXYZ" -- nothing about the length, for a list
Text::mask_email( $email );         // "s…@example.com" -- which address, not one to write to
```

## Inside strings

```php
use SugarCommerce\Text\Strings;

Strings::contains_any( $filename, 'invoice', 'receipt' );
Strings::starts_with( $path, array( '/wp-admin', '/wp-login' ) );
Strings::matches_any( $email_domain, $blocked, wildcard: true );   // "mail.*" matches "mail.ru"
Strings::replace_last( '-', ' – ', $title );
Strings::between( '[', ']', 'Order [ABC-12] paid' );               // "ABC-12"
Strings::split( 'a, b,,c' );                                        // ['a', 'b', '', 'c']
Strings::from( $anything );                                         // JSON for an array, never "Array"
Strings::reduce_whitespace( "Deep\u{00A0}House \n" );               // "Deep House" -- Unicode spaces too
Strings::words( "Ada\u{00A0}Lovelace" );                             // ['Ada', 'Lovelace']
```

## Numbers

```php
use SugarCommerce\Text\Numbers;

Numbers::compact( 12400 );                 // "12.4k"
Numbers::share( 3, 40, 1 );                // "7.5%", or "—" of nothing
Numbers::change( 120, 100 );               // "+20%", "new" when there was nothing before
Numbers::trend( 80, 100 );                 // Numbers::TREND_DOWN

// On a WordPress screen: the site's separators, a real minus sign, "New" translated.
Numbers::percent_i18n( 1234.5 );           // "1,234.5%" -- "1.234,5%" on a German site
Numbers::percent_brief( 33.3 );            // "33%" (4.5% keeps its decimal)
Numbers::change_text( Numbers::TREND_DOWN, 8.0 ); // "−8.0%"

// In the customer's language, through intl -- a receipt, an email.
Numbers::format_localized( 1234.5, 'de', 1 );     // "1.234,5"
Numbers::percent_localized( 3.9, 'fr', 1 );       // "3,9 %"
```

Money is not here: it is integer minor units with its own rules, in `sugarcommerce/money`.

## Bytes and durations

```php
use SugarCommerce\Text\Bytes;
use SugarCommerce\Text\Duration;

Bytes::format( 104857600 );                // "100 MB", not "100.0 MB"
Bytes::format( 1000, decimal: true );      // "1 kB"
Bytes::format_localized( 1572864, 'de' );  // "1,5 MB"
Bytes::parse( '512M' );                    // 536870912, null for nonsense or too big

Duration::clock( 4530 );                   // "1:15:30"
Duration::compact( 7500 );                 // "2h 5m"
Duration::words( 7500 );                   // "about 2 hours", English only
Duration::phrase( 273600 );                // "3 days and 4 hours", translated
Duration::phrase( 273907, parts: 3 );      // "3 days, 4 hours and 5 minutes"
Duration::parse( '2h 5m' );                // 7500
```

`phrase()` is exact to the units it shows: the rest is dropped, never rounded up, and a unit with nothing in it is left
out. Every unit and join goes through `_n()`, `__()` or `_x()` in the `sugarcommerce` domain.

## First names

```php
use SugarCommerce\Text\Names;

Names::first( 'Sarah Jane Smith' );          // "Sarah"
Names::first( 'Smith, Sarah' );              // "Sarah"
Names::first( 'Dr Sarah Smith' );            // "Sarah"
Names::first( 'Mr Smith' );                  // ""
Names::first( 'J. Smith' );                  // "" -- an initial, and the next word could be the surname
Names::first( 'sarah.smith@example.com' );   // ""
```

For a recent-sale notice, a testimonial, a public order feed: the given name or nothing. When it cannot tell the given
name from the surname -- a title then one word, an initial, a name that starts with a particle like "de la" -- it gives
nothing rather than guess. A single word is taken as the given name. Names written family name first without a comma
(Chinese, Japanese, Korean, Hungarian) cannot be told apart; ask for a first name where that matters.

## Slugs

```php
use SugarCommerce\Text\Slug;

Slug::make( 'Naïve Café' );                                  // naive-cafe; 日本語のファイル is ri-ben-yunofairu
Slug::unique( $title, fn( $slug ) => my_slug_taken( $slug ) ); // hello-world-2, hello-world-3, …
Slug::is_valid( 'hello-world' );                             // lower case, single separators
Slug::clean( $typed, 3, 30, [ 'admin' ] );                   // a handle as typed, or '' -- never fixed up
```

`make()` transliterates rather than strips (ext-intl, then core's
`remove_accents()`, then iconv), cuts at a word boundary, and is never
empty. `unique()` stops after a thousand tries and falls back to a random
suffix, so a broken callback cannot spin forever.

## Yes and no

```php
use SugarCommerce\Text\Booleans;

Booleans::yes_no( get_post_meta( $id, '_featured', true ) );   // "Yes" / "No", translated
Booleans::enabled( $setting );                                  // "Enabled" / "Disabled"
Booleans::truthy( 'false' );                                    // false, unlike (bool)
Booleans::read( 'banana' );                                     // null: neither a yes nor a no
```

One rule decides what is a yes, for every package that reads a setting or a
form value: true, 1, or `"1"`, `"true"`, `"yes"`, `"y"`, `"on"` or `"t"` in any
case, with space round it (`Booleans::YES`). Anything else is no -- `"false"`,
`"0"`, an unticked box, and also `"banana"`, `2` or an array. `truthy()`,
sanitize's `Input::bool()` and `Cast::bool()`, and fields' `Value::is_on()` all
read it here. `Input::bool( $value, $default )` is the one place a value that is
neither (`Booleans::read()` gives null) can mean something other than no.

## Layout

* `src/`: one class a job, all static (`Text`, `Strings`, `Numbers`, `Bytes`, `Duration`, `Names`, `Slug`,
  `Booleans`); `Text` keeps one trait per job in `src/Traits/Text/`.

## Security

* Unclosed `<script>` tags in `Text::strip_tags()` and `Text::excerpt()` cost what reading them costs, not its square
* `Text::mask()` and `Text::redact()` mark the secret `#[\SensitiveParameter]`, so it is not in a stack trace

## Requirements

* PHP 8.3 or later
* WordPress 7.2 or later

## License

GPL-2.0-or-later
