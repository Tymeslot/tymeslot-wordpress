<?php
/**
 * Snippet engine — the single source of truth for the embed markup.
 *
 * This is a faithful PHP port of the Tymeslot Core dashboard generator
 * `lib/tymeslot_web/live/dashboard/embed_settings/helpers.ex` (`embed_code/2`).
 * Output is byte-identical to the in-app generator for the default button
 * and link labels, so a snippet produced here behaves exactly like one
 * copied from the Tymeslot dashboard.
 *
 * @package Tymeslot
 */

defined( 'ABSPATH' ) || exit;

// This file's entire job is to produce copyable <script src="…/embed.js">
// snippet TEXT for users to paste — these are output strings, not scripts the
// plugin loads, so the enqueue sniff does not apply. The runtime itself is
// loaded via wp_enqueue_script() in class-tymeslot-assets.php.
// phpcs:disable WordPress.WP.EnqueuedResources.NonEnqueuedScript

/**
 * Generates inline / popup / floating / link embed snippets.
 */
class Tymeslot_Snippet {

	/**
	 * Default popup and link labels per booking locale, as Core's
	 * `SnippetLabel.label/3` writes them (the guest-facing `embed` gettext
	 * domain). "Auto" (no locale) and any code not listed use English, Core's
	 * default booking locale. Core shows the Dutch words only when the host's
	 * booking page offers Dutch; the plugin cannot see that, and an embed set
	 * to Dutch implies it, so it always uses them.
	 *
	 * @var array<string,array{popup:string,link:string}>
	 */
	const DEFAULT_LABELS = array(
		'en' => array(
			'popup' => 'Book a Meeting',
			'link'  => 'Schedule a meeting',
		),
		'cs' => array(
			'popup' => 'Zarezervovat schůzku',
			'link'  => 'Naplánovat schůzku',
		),
		'de' => array(
			'popup' => 'Termin buchen',
			'link'  => 'Termin vereinbaren',
		),
		'es' => array(
			'popup' => 'Reservar una reunión',
			'link'  => 'Reservar una reunión',
		),
		'fr' => array(
			'popup' => 'Réserver une réunion',
			'link'  => 'Planifier une réunion',
		),
		'it' => array(
			'popup' => 'Prenota una riunione',
			'link'  => 'Pianifica una riunione',
		),
		'pl' => array(
			'popup' => 'Zarezerwuj spotkanie',
			'link'  => 'Zarezerwuj spotkanie',
		),
		'pt' => array(
			'popup' => 'Agendar uma reunião',
			'link'  => 'Agende uma reunião',
		),
		'uk' => array(
			'popup' => 'Запланувати зустріч',
			'link'  => 'Запланувати зустріч',
		),
		'nl' => array(
			'popup' => 'Afspraak boeken',
			'link'  => 'Plan een afspraak',
		),
	);

	/**
	 * Render the full, copyable snippet for the given mode — the byte-identical
	 * generator output, including the bundled `<script src="…/embed.js">` tag.
	 *
	 * This is what the admin generator / REST preview shows for copy-paste. The
	 * live front end does NOT use this path: it renders through render_live(),
	 * which omits the bundled tag because the runtime is enqueued properly. Keep
	 * this output parity-locked to Core's `embed_code/2`.
	 *
	 * @param string              $mode One of inline|popup|floating|link.
	 * @param array<string,mixed> $args Raw attributes (username, theme, ...).
	 * @return string HTML snippet, or '' for an unknown/incomplete request.
	 */
	public static function render( $mode, array $args ) {
		$parts = self::build( $mode, $args );

		return ( null === $parts ) ? '' : $parts['snippet'];
	}

	/**
	 * Render the live front-end pieces for the given mode: the visible markup
	 * WITHOUT the bundled `<script src="…/embed.js">` tag, plus any inline init
	 * JS that the facade must attach via wp_add_inline_script().
	 *
	 * The runtime is loaded via wp_enqueue_script() on the live path (see
	 * class-tymeslot-assets.php), so echoing the tag here would both violate the
	 * enqueue guideline and load embed.js twice. The generator keeps emitting
	 * the full tag via render() — that output is copy-paste text, not a script
	 * the plugin loads.
	 *
	 * @param string              $mode One of inline|popup|floating|link.
	 * @param array<string,mixed> $args Raw attributes (username, theme, ...).
	 * @return array{markup:string,inline_js:string}|null Pieces, or null when
	 *                                                     the request is incomplete.
	 */
	public static function render_live( $mode, array $args ) {
		$parts = self::build( $mode, $args );

		if ( null === $parts ) {
			return null;
		}

		$markup = $parts['markup'];

		// Core's popup snippet is a plain link (so it still works without the
		// script). On a WordPress page, give it the theme's button styling via
		// the core `wp-element-button` class, as it was a <button> before Core
		// made it a link. The copyable snippet keeps Core's exact markup.
		if ( 'popup' === Tymeslot_Settings::sanitize_mode( $mode ) ) {
			$markup = str_replace( '<a href=', '<a class="wp-element-button tymeslot-popup-button" href=', $markup );
		}

		return array(
			'markup'    => $markup,
			'inline_js' => $parts['inline_js'],
		);
	}

	/**
	 * Build every rendering of a mode in one place so the generator snippet and
	 * the live markup can never drift.
	 *
	 * @param string              $mode One of inline|popup|floating|link.
	 * @param array<string,mixed> $args Raw attributes (username, theme, ...).
	 * @return array{snippet:string,markup:string,inline_js:string}|null
	 *         `snippet` is the full copyable output; `markup` is the live markup
	 *         without the bundled runtime tag; `inline_js` is any init JS to be
	 *         enqueued on the live path. Null when the request is incomplete.
	 */
	private static function build( $mode, array $args ) {
		$mode = Tymeslot_Settings::sanitize_mode( $mode );
		$opts = self::normalize( $args );

		if ( '' === $opts['username'] ) {
			return null;
		}

		switch ( $mode ) {
			case 'popup':
				return self::popup( $opts );
			case 'floating':
				return self::floating( $opts );
			case 'link':
				return self::link( $opts );
			case 'inline':
			default:
				return self::inline( $opts );
		}
	}

	/**
	 * Normalise raw args into the sanitised option set the builders expect.
	 *
	 * Pulls per-attribute defaults from saved settings so a bare shortcode
	 * or freshly inserted block inherits the site-wide appearance.
	 *
	 * @param array<string,mixed> $args Raw attributes.
	 * @return array<string,mixed>
	 */
	public static function normalize( array $args ) {
		$base     = Tymeslot_Settings::instance_url();
		$username = Tymeslot_Settings::sanitize_username(
			self::pick( $args, 'username', Tymeslot_Settings::get( 'username', '' ) )
		);

		// A booking page and a meeting type are per-embed only (never a site
		// default) and each is one validated segment. The address is joined
		// here, from validated segments and a literal `/` only, because it is
		// interpolated raw into inline JavaScript (see popup()).
		//
		// A segment that was given but fails validation voids the whole embed
		// rather than being dropped: dropping it would open a page the embed
		// was not for (Core emits an address that opens nothing instead).
		$page         = self::clean_slug( $args, 'page' );
		$meeting_type = self::clean_slug( $args, 'meeting_type' );
		$address      = '';
		$booking_url  = '';

		if ( '' !== $username && null !== $page && null !== $meeting_type ) {
			$address     = '' !== $page ? $username . '/' . $page : $username;
			$booking_url = $base . '/' . $address . ( '' !== $meeting_type ? '/' . $meeting_type : '' );
		} else {
			$meeting_type = '';
		}

		return array(
			'username'       => $address,
			'meeting_type'   => $meeting_type,
			'base_url'       => $base,
			'booking_url'    => $booking_url,
			'theme'          => Tymeslot_Settings::sanitize_theme( self::pick( $args, 'theme', Tymeslot_Settings::get( 'theme', '' ) ) ),
			'primary_color'  => Tymeslot_Settings::sanitize_primary_color( self::pick( $args, 'primary_color', Tymeslot_Settings::get( 'primary_color', '' ) ) ),
			'locale'         => Tymeslot_Settings::sanitize_locale( self::pick( $args, 'locale', Tymeslot_Settings::get( 'locale', '' ) ) ),
			'layout'         => self::clean_layout( self::pick( $args, 'layout', Tymeslot_Settings::get( 'layout', 'column' ) ) ),
			'initial_height' => Tymeslot_Settings::sanitize_int_in_range( self::pick( $args, 'initial_height', Tymeslot_Settings::get( 'initial_height', '' ) ), Tymeslot_Settings::MIN_DIMENSION, Tymeslot_Settings::MAX_DIMENSION ),
			'max_width'      => Tymeslot_Settings::sanitize_int_in_range( self::pick( $args, 'max_width', Tymeslot_Settings::get( 'max_width', '' ) ), Tymeslot_Settings::MIN_DIMENSION, Tymeslot_Settings::MAX_DIMENSION ),
			'label'          => self::sanitize_label( self::pick( $args, 'label', '' ) ),
		);
	}

	/**
	 * Inline `<div>` embed (mirrors Core `embed_code("inline", ...)`).
	 *
	 * @param array<string,mixed> $o Normalised options.
	 * @return array{snippet:string,markup:string,inline_js:string}
	 */
	private static function inline( $o ) {
		$attrs = implode(
			'',
			array(
				self::data_attr( 'meeting-type', $o['meeting_type'] ),
				self::data_attr( 'locale', $o['locale'] ),
				self::data_attr( 'theme', $o['theme'] ),
				self::data_attr( 'primary-color', $o['primary_color'] ),
				self::data_attr( 'layout', self::layout_override( $o['layout'] ) ),
				self::data_attr( 'initial-height', self::int_str( $o['initial_height'] ) ),
				self::data_attr( 'max-width', self::int_str( $o['max_width'] ) ),
			)
		);

		$markup = "<!-- Tymeslot Inline -->\n"
			. '<div id="tymeslot-booking" data-username="' . esc_attr( $o['username'] ) . '"' . $attrs . '></div>';

		return array(
			'snippet'   => $markup . "\n" . self::runtime_tag( $o ),
			'markup'    => $markup,
			'inline_js' => '',
		);
	}

	/**
	 * Popup button embed (mirrors Core `embed_code("popup", ...)`).
	 *
	 * @param array<string,mixed> $o Normalised options.
	 * @return array{snippet:string,markup:string,inline_js:string}
	 */
	private static function popup( $o ) {
		$js_options = self::build_js_options( $o );
		$label      = '' !== $o['label'] ? $o['label'] : self::default_label( 'popup', $o['locale'] );

		// SECURITY INVARIANT: $o['username'] (the address) is interpolated raw
		// into an inline JS string literal (no esc_js / quoting), kept
		// byte-identical to Core's generator. This is XSS-safe ONLY because it is
		// joined in normalize() from segments that passed
		// Settings::sanitize_username() / sanitize_slug() ([a-z0-9_-]) and a
		// literal `/`: no quote, angle bracket or backslash can reach here. If
		// either sanitiser is ever loosened, this becomes a stored-XSS vector and
		// the value must be wrapped in esc_js(). The same invariant guards the
		// options object and floating().
		//
		// A plain link to the booking page (Core's fallback): a visitor whose
		// embed.js never loaded still reaches the booking page in a new tab.
		$markup = "<!-- Tymeslot Popup -->\n"
			. '<a href="' . self::esc_src( $o['booking_url'] ) . esc_attr( self::link_query( $o ) ) . '" target="_blank" rel="noopener"'
			. ' onclick="if(window.TymeslotBooking){event.preventDefault();TymeslotBooking.open(\'' . $o['username'] . '\'' . $js_options . ')}">'
			. esc_html( $label ) . '</a>';

		return array(
			'snippet'   => $markup . "\n" . self::runtime_tag( $o ),
			'markup'    => $markup,
			'inline_js' => '',
		);
	}

	/**
	 * Floating-button embed (mirrors Core `embed_code("floating", ...)`).
	 *
	 * @param array<string,mixed> $o Normalised options.
	 * @return array{snippet:string,markup:string,inline_js:string}
	 */
	private static function floating( $o ) {
		$js_options = self::build_js_options( $o );

		// SECURITY INVARIANT: see popup() — $o['username'] is interpolated raw
		// into inline JS and is XSS-safe only while sanitize_username() forbids
		// quotes, angle brackets and backslashes. Wrap in esc_js() if that ever
		// changes.
		$inline_js = "  (function() {\n"
			. "    var init = function() {\n"
			. "      if (window.TymeslotBooking) {\n"
			. "        TymeslotBooking.initFloating('" . $o['username'] . "'" . $js_options . ");\n"
			. "      } else {\n"
			. "        setTimeout(init, 100);\n"
			. "      }\n"
			. "    };\n"
			. "    init();\n"
			. "  })();\n";

		// The live path emits only this comment as visible markup; the runtime is
		// enqueued and $inline_js is attached via wp_add_inline_script().
		$markup = '<!-- Tymeslot Floating Button -->';

		$snippet = $markup . "\n"
			. self::runtime_tag( $o ) . "\n"
			. "<script>\n" . $inline_js . '</script>';

		return array(
			'snippet'   => $snippet,
			'markup'    => $markup,
			'inline_js' => $inline_js,
		);
	}

	/**
	 * Direct-link embed (mirrors Core `embed_code("link", ...)`).
	 *
	 * @param array<string,mixed> $o Normalised options.
	 * @return array{snippet:string,markup:string,inline_js:string}
	 */
	private static function link( $o ) {
		$label = '' !== $o['label'] ? $o['label'] : self::default_label( 'link', $o['locale'] );

		// The query is built only from validated values (`column`, a locale
		// code), so it carries nothing to escape; Core leaves its `&` raw here.
		$markup = '<a href="' . self::esc_src( $o['booking_url'] ) . self::link_query( $o ) . '">' . esc_html( $label ) . '</a>';

		// A plain anchor needs no runtime, so every rendering is identical.
		return array(
			'snippet'   => $markup,
			'markup'    => $markup,
			'inline_js' => '',
		);
	}

	/**
	 * The bundled `<script src="…/embed.js" async></script>` tag used in the
	 * copyable generator snippet. The live path never emits this — it enqueues
	 * the runtime instead — so this string only ever reaches output as copy-paste
	 * text, where the enqueue guideline does not apply.
	 *
	 * @param array<string,mixed> $o Normalised options.
	 * @return string
	 */
	private static function runtime_tag( $o ) {
		return '<script src="' . self::esc_src( $o['base_url'] ) . '/embed.js" async></script>';
	}

	/**
	 * The query string a link (and the popup's fallback href) carries, as
	 * Core's `link_query/1`: `layout=column` when the layout is column, then
	 * `locale=` when a language is set. A link opens the booking page without
	 * embed.js, so both must ride on the URL.
	 *
	 * @param array<string,mixed> $o Normalised options.
	 * @return string `?…` or ''.
	 */
	private static function link_query( $o ) {
		$params = array();

		if ( 'column' === self::layout_override( $o['layout'] ) ) {
			$params[] = 'layout=column';
		}
		if ( '' !== $o['locale'] ) {
			$params[] = 'locale=' . $o['locale'];
		}

		return empty( $params ) ? '' : '?' . implode( '&', $params );
	}

	/**
	 * The default popup or link label in the embed's language (see
	 * DEFAULT_LABELS).
	 *
	 * @param string $kind   `popup` or `link`.
	 * @param string $locale Sanitised locale code, or '' for Auto.
	 * @return string
	 */
	private static function default_label( $kind, $locale ) {
		$labels = isset( self::DEFAULT_LABELS[ $locale ] ) ? self::DEFAULT_LABELS[ $locale ] : self::DEFAULT_LABELS['en'];

		return $labels[ $kind ];
	}

	/**
	 * Build the JS options object passed as the 2nd argument to
	 * `TymeslotBooking.open` / `initFloating`.
	 *
	 * Key order matches Core's keyword list in `build_js_options/1`
	 * (meetingType, layout, locale, maxWidth, primaryColor, theme). Empty
	 * values are dropped; `maxWidth` is numeric (unquoted), the rest are
	 * single-quoted strings. Returns '' when empty.
	 *
	 * @param array<string,mixed> $o Normalised options.
	 * @return string
	 */
	private static function build_js_options( $o ) {
		$pairs = array(
			'meetingType'  => self::quote_str( $o['meeting_type'] ),
			'layout'       => self::quote_str( self::layout_override( $o['layout'] ) ),
			'locale'       => self::quote_str( $o['locale'] ),
			'maxWidth'     => self::int_str( $o['max_width'] ),
			'primaryColor' => self::quote_str( $o['primary_color'] ),
			'theme'        => self::quote_str( $o['theme'] ),
		);

		$parts = array();
		foreach ( $pairs as $key => $value ) {
			if ( null === $value || '' === $value ) {
				continue;
			}
			$parts[] = $key . ': ' . $value;
		}

		if ( empty( $parts ) ) {
			return '';
		}

		return ', {' . implode( ', ', $parts ) . '}';
	}

	/**
	 * Emit ` data-name="value"` or '' for empty values.
	 *
	 * @param string      $name  Attribute name (without the `data-` prefix).
	 * @param string|null $value Attribute value.
	 * @return string
	 */
	private static function data_attr( $name, $value ) {
		if ( null === $value || '' === $value ) {
			return '';
		}

		// Values are already validated to a safe character set; esc_attr() is
		// belt-and-braces for the HTML-attribute context and a no-op for every
		// valid value, so it never changes the snippet a user copies.
		return ' data-' . $name . '="' . esc_attr( $value ) . '"';
	}

	/**
	 * Sanitise layout for the snippet emitter: returns `column`, `default`,
	 * or '' (absent). Unlike the settings sanitiser, an empty/invalid value
	 * stays empty here so an unset layout emits nothing — matching Core.
	 *
	 * @param mixed $value Raw layout.
	 * @return string
	 */
	private static function clean_layout( $value ) {
		$value = trim( (string) $value );

		if ( 'column' === $value || 'default' === $value ) {
			return $value;
		}

		return '';
	}

	/**
	 * Layout is only emitted when `column`; `default` matches the server
	 * default and produces no attribute/option (matches Core).
	 *
	 * @param string $value Sanitised layout.
	 * @return string|null `column` or null.
	 */
	private static function layout_override( $value ) {
		return ( 'column' === $value ) ? 'column' : null;
	}

	/**
	 * Wrap a non-empty string in single quotes for the JS options object.
	 *
	 * @param string|null $value Value.
	 * @return string|null Quoted value, or the original empty/null.
	 */
	private static function quote_str( $value ) {
		if ( null === $value || '' === $value ) {
			return $value;
		}

		return "'" . $value . "'";
	}

	/**
	 * Stringify an int option, or '' when unset.
	 *
	 * @param int|null $value Value.
	 * @return string
	 */
	private static function int_str( $value ) {
		return ( null === $value ) ? '' : (string) $value;
	}

	/**
	 * Escape a URL for an href/src context.
	 *
	 * @param string $url Raw URL.
	 * @return string
	 */
	private static function esc_src( $url ) {
		return esc_url( $url );
	}

	/**
	 * Read and validate one slug segment (booking page or meeting type). Not
	 * inherited from settings: these name one embed's target.
	 *
	 * @param array<string,mixed> $args Raw attributes.
	 * @param string              $key  `page` or `meeting_type`.
	 * @return string|null Validated slug, '' when none was given, or null when
	 *                     one was given but is invalid.
	 */
	private static function clean_slug( $args, $key ) {
		$raw = trim( (string) self::pick( $args, $key, '' ) );

		if ( '' === $raw ) {
			return '';
		}

		$slug = Tymeslot_Settings::sanitize_slug( $raw );

		return '' === $slug ? null : $slug;
	}

	/**
	 * Sanitise a custom button/link label: plain text, no markup.
	 *
	 * @param mixed $value Raw label.
	 * @return string
	 */
	private static function sanitize_label( $value ) {
		return trim( wp_strip_all_tags( (string) $value ) );
	}

	/**
	 * Read a key from args, treating empty string as "use the fallback".
	 *
	 * @param array<string,mixed> $args     Source array.
	 * @param string              $key      Key to read.
	 * @param mixed               $fallback Value when missing or blank.
	 * @return mixed
	 */
	private static function pick( $args, $key, $fallback ) {
		if ( ! array_key_exists( $key, $args ) ) {
			return $fallback;
		}

		$value = $args[ $key ];

		if ( null === $value || '' === $value ) {
			return $fallback;
		}

		return $value;
	}
}

// phpcs:enable WordPress.WP.EnqueuedResources.NonEnqueuedScript
