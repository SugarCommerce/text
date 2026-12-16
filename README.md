# Text

Turn raw values into something a person can read, and turn what a person typed into something safe to keep.

## What it does

Every admin screen ends up with the same formatters written inline -- a title cut to fit a column, `1.2k`, `2.4 MB`,
"red, green and blue", `Licence activations` from `licence_activations` -- and every form handler with the same
clean-up: a name with a zero-width space in it, `?per=100000`, `(bool) "false"`. They are each small, which is exactly
why they get rewritten per screen and drift apart. This is one copy of each.

## Features

- Shorten text to fit -- at a word, at an exact width, to a number of words, or keeping both ends of a hash
- Turn a machine key into a label, and convert between camelCase, snake_case, Title Case and sentence case
- Join a list into "red, green and blue", pluralise against a count, write 1st, 2nd, 3rd
- Write counts, percentages and changes the way the site -- or the customer's language -- writes numbers
- Format bytes and durations, and parse `512M` and `2h 5m` back
- Say a length of time exactly and translated: "3 days and 4 hours"
- Take a first name safe to show strangers from a full name -- never any of the surname
- Give an incoming value its shape: a capped line of text with nothing invisible in it, a clamped number, a strict switch, one of an allowed set, a URL, a pasted order number
- Find "licence" in "License Agreement.pdf": every word typed, any order, one typo forgiven, accents ignored
- Page a list and draw its controls, write CSV a spreadsheet will not run as formulas, and read a big one in batches

## Installation

```bash
composer require sugarcommerce/text
```

## Quick start

```php
use SugarCommerce\Text\Input;
use SugarCommerce\Text\Numbers;
use SugarCommerce\Text\Text;

// An order list row.
Text::truncate( $product_title, 40 );          // "Midnight Drive - Extended Master…"
Text::plural( $count, 'item' );                 // "1 item" / "4 items"
Numbers::percent_i18n( Numbers::rate( 3, 40 ) );// "7.5%" -- "7,5%" on a German site
Text::humanize( 'licence_activations' );        // "Licence activations"

// The form that edits it.
$note  = Input::multiline( $_POST['note'] ?? '', 2000, 50 );
$limit = Input::limit( $_GET['per_page'] ?? null, 20, 100 );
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

## Bytes, durations and files

```php
use SugarCommerce\Text\Bytes;
use SugarCommerce\Text\Duration;
use SugarCommerce\Text\FileType;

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

FileType::label( 'Mix.WAV' );              // "WAV audio"
FileType::kind_of_mime( 'application/pdf' );   // "document"
FileType::mime( 'cover.png' );             // "image/png"
FileType::inline( 'stem.aiff' );           // "" -- not every browser plays it
FileType::pretty( 'https://example.com/' );// "example.com"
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

## Input

A value arrives from a form, a query string or a webhook, and what it is going to be is known before it gets there.
These make it that, and answer rubbish with the empty value for its kind -- `''`, `0`, `false` -- never an exception.
They take `mixed`, because `(string) $array` is the word "Array" and a warning.

```php
use SugarCommerce\Text\Input;

Input::visible( "invoice\u{202E}txt.exe" );    // "invoicetxt.exe" -- bidi, zero-width, tag block out
Input::text( $name, 60 );                       // one line, nothing invisible, 60 characters at most
Input::multiline( $note, 2000, 50 );            // lines kept, blank runs one blank line
Input::plain( $review, 5000 );                  // multiline() with the tags (and <script>) taken out
Input::truncate( $html, 20000 );                // trimmed and capped, inside untouched
Input::key( $status );                          // sanitize_key() without WordPress
Input::digits( '+44 (0)20 7946' );              // "440207946"
Input::bool( $setting );                        // strict: "false" is false, "maybe" the default
Input::flag( $setting );                        // the same switch as the 1 or 0 a tinyint(1) column keeps
Input::int( $page, 1, 500, 1 );                 // clamped; 1e30 is 500, not a wrapped number
Input::int_or_null( $expiry_days, 1, 3650 );    // null for unset, 0 or ''
Input::limit( $_GET['per_page'] ?? null );      // 1 to 100, 30 by default
Input::one_of( $_GET['orderby'] ?? '', array( 'date', 'total' ), 'date' );
Input::one_of_int( $_GET['days'] ?? null, array( 7, 30, 90 ), 30 );
Input::url( $link, https_only: true );          // http(s) only; javascript: and data: are ''
Input::origin( 'https://Shop.example.com/x' );  // "https://shop.example.com"
Input::pasted_code( '“Order ID: 9AB 12”', 64, array( 'Order ID' ) ); // "9AB12"
Input::prefixed_id( $stripe_price, 'price' );   // "price_1A2b", or ''
Input::hex( $token, 64 );                       // a sha256, lower-cased, or ''
Input::base64url( $key, 1400 );                 // URL-safe base64 as it was, or '' -- never trimmed to fit
Input::json( $payload );                        // JSON kept byte for byte, or ''
Input::list( "a, b\nc" );                       // ['a', 'b', 'c'], duplicates gone
Input::key_list( [ 'internal', 'Hybrid' ], 100 ); // 'internal,hybrid', no key cut in half
Input::id_list( '3, 0, 7, 3' );                  // [3, 7], above zero, each once
Input::lines( $textarea );                      // one entry per line, commas kept
Input::number_list( $peaks, 0.0, 1.0, 4000, 2 );// clamped floats, or null
```

What is safe to print is WordPress's business (`esc_html()`, `wp_kses_post()`); this is about shape. An email address
is `sugarcommerce/network`'s.

Three go through WordPress's own form-field functions and then keep to a column's length, counting characters -- the
shape a value is given on its way into a database row (they need WordPress loaded):

```php
Input::text_field( $title, 255 );    // sanitize_text_field(), trimmed, 255 characters at most
Input::textarea_field( $note, 0 );   // sanitize_textarea_field(): the line breaks kept
Input::html( $message );             // wp_kses_post(): the markup a post may carry
```

## Search

```php
use SugarCommerce\Text\Search;

Search::matches( 'Licence Agreement.pdf', 'license' );   // true -- one letter out
Search::matches( 'Midnight Drive - Master.wav', 'drive midnigth' ); // true -- any order, a swap is one typo
Search::filter( $files, $_GET['s'] ?? '', 'name' );        // the rows that match, in order
```

Every word typed has to be found -- the first sixteen different ones; a word of four letters or more may be one edit
out; accents are ignored where intl is installed. In PHP rather than SQL because `LIKE` can do the first and not the second.

## Pagination

```php
use SugarCommerce\Text\Models\Pagination;

$page = Pagination::of( $total, $_GET, 50 );   // reads ?page=, clamps it to the pages there are
$rows = $wpdb->get_results( $wpdb->prepare( "SELECT … LIMIT 50 OFFSET %d", $page->offset() ) );

$page->window();          // [1, 2, null, 8, 9, 10, 11, 12, null, 19, 20] -- null is a gap
$page->page_link( 3 );    // "?page=3&s=alf" -- every other parameter kept
$page->next_link();       // or null on the last page
$page->sort_link( 'total' );  // flips direction on the current column, drops the page
$page->from(); $page->to();   // "showing 51–100 of 940"
$page->meta();            // ['total' => 940, 'page' => 2, 'pages' => 19, 'per_page' => 50]

$page = Pagination::slice( $rows_in_memory, $_GET );   // rows narrowed in PHP, ?per= allow-listed
```

It runs no query: count and fetch with whatever the list already uses, and take the arithmetic and links from here.

## CSV a spreadsheet will not run

Excel, Numbers and Sheets run a cell that starts with `=` as a formula, and an export is full of what customers typed.
`Csv` puts an apostrophe in front of a cell that starts with `=`, `+`, `-`, `@`, `|`, a tab or a carriage return (also
after leading whitespace), and leaves numbers alone -- `-12.50` is a refund and must still sum.

```php
use SugarCommerce\Text\Csv;
use SugarCommerce\Text\MissingColumns;

$csv = Csv::build( array( 'Name', 'Email', 'Total' ), $rows );   // with a BOM, so Excel reads UTF-8

Csv::write( $handle, $batch );                                     // an export too big for memory
Csv::cell( '=HYPERLINK("https://evil.test")' );                    // "'=HYPERLINK(…)"

try {
    foreach ( Csv::read( $path, array( 'Email', 'Date' ) ) as $line => $row ) {
        $row['Email'];                                             // by header, so column order does not matter
    }
} catch ( MissingColumns $e ) {
    echo 'Missing: ' . implode( ', ', $e->missing );
}
```

A file too big to read in one request is read a batch at a time with
`CsvReader`, which remembers the byte each batch ended at so the next one
seeks straight there (a hundred-thousand-row file is read once, not once per
batch). It drops Excel's byte order mark from the first header, refuses a
file with two columns of one name or no header row (a `WP_Error`), skips
blank lines, and keys every row by header -- a short row padded, a long one
trimmed, both listed as `malformed`:

```php
use SugarCommerce\Text\CsvReader;

$reader = new CsvReader( $path, ';' );           // separator and enclosure optional
$reader->headers();                              // [ 'sku', 'name' ] or a WP_Error
$reader->count();                                // rows, read rather than newlines counted
$batch  = $reader->batch( 200, 100 );            // { rows, malformed, offset, count, has_more }
CsvReader::forget( $path );                      // when the file is deleted
```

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
`Input::bool()` and fields' `Value::is_on()` all read it here; support's
`Cast::bool()` keeps a copy of the same rule, because support does not depend
on this package. `Input::bool( $value, $default )` is the one place a value
that is neither (`Booleans::read()` gives null) can mean something other than
no.

## Pictures: avatars, palettes and sparklines

These draw rather than write, and live under their own namespace, `SugarCommerce\Text\Display`, for now -- they may
move to a package of their own later.

```php
use SugarCommerce\Text\Display\Avatar;
use SugarCommerce\Text\Display\Palette;
use SugarCommerce\Text\Display\Sparkline;

// A person as an inline monogram: the same colour on every screen, no request to anybody.
echo Avatar::monogram( 'Ada Lovelace', 'ada@example.com', 32, array( 'class' => 'myplugin-avatar' ) );
Avatar::svg( 'Trance Essentials', 200, from_start: true );   // a data: URI placeholder for an <img>

// The same monogram as a file of its own: an SVG that swaps its two colours on a dark screen,
// or a PNG (light only) for somewhere that takes no SVG -- an email, Gravatar's d= fallback.
$letters = Avatar::initials( 'Ada Lovelace', 'ada@example.com' );
$colour  = Avatar::swatch( 'ada@example.com', 'Ada Lovelace' );
file_put_contents( $svg_path, Avatar::monogram_document( $letters, $colour ) );
file_put_contents( $png_path, Avatar::monogram_png( $letters, $colour, 256, $ttf_font ) ); // '' without GD or a font

$palette = Palette::clean( apply_filters( 'myplugin_palette', Palette::sweet() ), Palette::sweet() );

// A line with a fading fill, as inline SVG: no script, no canvas.
echo Sparkline::svg( $weekly_sales, array( 'label' => 'Up 12% on the four weeks before', 'emphasise_last' => true ) );
```

### Colour

`Color` is the one hex-colour helper of the SugarCommerce packages: fields, emails, flyouts and pdf use it rather than
keeping their own. It reads a colour leniently and writes it one way, so two rows holding the same colour hold the same
string, and anything that is not a colour -- a name, `rgb()`, `red;background:url(…)` -- is the fallback, never a guess.
Contrast is WCAG's relative luminance everywhere (not YIQ brightness, which calls `#767676` light for the wrong reason).
Core's `sanitize_hex_color()` keeps whatever spelling it was given and knows nothing of contrast, which is why this exists.

```php
use SugarCommerce\Text\Display\Color;

Color::hex( '#E8A5C4' );                  // "#e8a5c4" -- also from "e8a5c4"; "#abc" is "#aabbcc"
Color::hex( 'red', '#2271b1' );           // "#2271b1", the fallback
Color::rgb( '#abc' );                     // [170, 187, 204], or null
Color::rgba( '#2271b1', 0.1 );            // "rgba(34, 113, 177, 0.1)", or ''
Color::contrast( $brand );                // "#000000" or "#ffffff", whichever reads on it
Color::is_light( $brand );                // true when that is black
Color::ratio( '#d0ecfb', '#0d5e8c' );     // 5.7 -- null when either is not a colour
Color::readable( $text, $background );    // WCAG AA: 4.5, or 3 with large: true
```

### Tiles

An icon or a set of initials sits on a tile, and every screen that draws one has to agree on its two colours. `Tile`
answers with them, keyed as CSS keys them; the drawing is the caller's.

```php
use SugarCommerce\Text\Display\Tile;

Tile::colour( $term->color );             // the chosen colour and black or white on it; the neutral grey for ''
Tile::pair( Avatar::swatch( $email ) );   // a palette pair: the tint behind, the shade on top
Tile::monogram( 'Trance Essentials Vol 1', '#6d28d9', from_start: true );
// array( 'initials' => 'TE', 'background' => '#6d28d9', 'color' => '#ffffff' )
```

## Layout

* `src/`: one class a job, all static (`Text`, `Strings`, `Numbers`, `Bytes`,
  `Duration`, `FileType`, `Input`, `Names`, `Search`, `Csv`, `CsvReader`, `Slug`, `Booleans`); `Text` and
  `Input` keep one trait per job in `src/Traits/<Class>/`.
* `src/Display/`: pictures drawn from data, `Avatar`, `Color`, `Palette`,
  `Sparkline` and `Tile`.
* `src/Models/`: data shapes. `Pagination.php` is the result of a paged query,
  with everything a view needs to draw its controls.

## Security

* A spreadsheet never runs an exported cell: one that starts with `=`, `+`, `-`, `@`, `|`, a tab or a carriage return,
  after leading whitespace too, gets an apostrophe, and a cell with a `;` in it is quoted so Excel in Europe cannot split
  a formula out of it
* Text that displays as something else is cleaned: `Input::visible()` and everything built on it take out control
  characters, bidirectional overrides and isolates, zero-width characters and the tag block, and refuse invalid UTF-8;
  `FileType::pretty()` takes the reordering marks out of a filename
* `Input::url()` refuses every scheme but http(s), so `javascript:` and `data:` never reach an href; `Input::origin()`
  refuses a URL with credentials in it and any host that is not plain letters, digits, dots and hyphens
* A number from a request cannot run past its bounds: `Input::int()` clamps (`1e30` is the maximum, not a wrapped
  number), `Input::limit()` and `Pagination::slice()` cap a page size, and `Input::one_of()` is the allow-list for a
  column name that has to reach SQL
* Unclosed `<script>` tags in `Text::strip_tags()` and `Text::excerpt()` cost what reading them costs, not its square
* A search query pasted in with thousands of words costs what reading it costs: each word is looked for once, and only
  the first sixteen different ones
* `Text::mask()` and `Text::redact()` mark the secret `#[\SensitiveParameter]`, so it is not in a stack trace
* `Avatar` and `Sparkline` escape every attribute and piece of text they write (Sparkline's `inside` is documented as
  markup); `FileType::inline()` never offers an SVG to show in place

## Requirements

* PHP 8.3 or later
* WordPress 7.2 or later

## License

GPL-2.0-or-later
