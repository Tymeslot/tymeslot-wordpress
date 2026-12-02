<?php
/**
 * Plugin settings: storage, defaults, sanitisation, and the constant
 * lookup tables (themes, locales, layouts) mirrored from Tymeslot Core.
 *
 * @package Tymeslot
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings store backed by a single option array.
 */
class Tymeslot_Settings {

	const OPTION = 'tymeslot_settings';
	const GROUP  = 'tymeslot_settings_group';

	/**
	 * Default cloud instance. Self-hosters override this in Setup.
	 */
	const DEFAULT_INSTANCE = 'https://tymeslot.app';

	/**
	 * Inclusive pixel bounds for height/width inputs (matches Core).
	 */
	const MIN_DIMENSION = 200;
	const MAX_DIMENSION = 2000;

	/**
	 * Booking themes, mirrored from `lib/tymeslot/themes/catalog.ex`.
	 *
	 * @return array<string,string> Map of theme id => label.
	 */
	public static function themes() {
		return array(
			'1' => __( 'Quill: dark glassmorphism card', 'tymeslot' ),
			'2' => __( 'Rhythm: immersive video background', 'tymeslot' ),
			'3' => __( 'Paper: one calm card in your palette, light or dark', 'tymeslot' ),
			'4' => __( 'Folio: introduces you with a cover, portrait and bio', 'tymeslot' ),
		);
	}

	/**
	 * Booking languages, mirrored from Core `config :tymeslot, :locales`
	 * (`Locales.supported(:booking)`), in Core's order. `nl` is booking-only
	 * in Core: a booking page offers it only once its host adds it.
	 *
	 * @return array<string,string> Map of locale code => native name.
	 */
	public static function locales() {
		return array(
			'cs' => 'Čeština',
			'de' => 'Deutsch',
			'en' => 'English',
			'es' => 'Español',
			'fr' => 'Français',
			'it' => 'Italiano',
			'pl' => 'Polski',
			'pt' => 'Português (Brasil)',
			'uk' => 'Українська',
			'nl' => 'Nederlands',
		);
	}

	/**
	 * Layout options, mirrored from Core `themes/core/context.ex`.
	 *
	 * @return array<string,string> Map of layout value => label.
	 */
	public static function layouts() {
		return array(
			'column'  => __( 'Column — adapts to any container width', 'tymeslot' ),
			'default' => __( 'Default — centred, self-contained card', 'tymeslot' ),
		);
	}

	/**
	 * Embed modes offered to the user.
	 *
	 * @return array<string,string> Map of mode => label.
	 */
	public static function modes() {
		return array(
			'inline'   => __( 'Inline', 'tymeslot' ),
			'popup'    => __( 'Popup', 'tymeslot' ),
			'floating' => __( 'Floating button', 'tymeslot' ),
			'link'     => __( 'Direct link', 'tymeslot' ),
		);
	}

	/**
	 * Factory defaults for the option array.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'instance_url'   => self::DEFAULT_INSTANCE,
			'username'       => '',
			'theme'          => '',
			'locale'         => '',
			'primary_color'  => '',
			'layout'         => 'column',
			'initial_height' => 700,
			'max_width'      => 1000,
		);
	}

	/**
	 * Merge stored settings over defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return wp_parse_args( $stored, self::defaults() );
	}

	/**
	 * Read a single setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Returned if the key is unset.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * The configured instance base URL, trailing slash stripped.
	 *
	 * @return string
	 */
	public static function instance_url() {
		$url = self::get( 'instance_url', self::DEFAULT_INSTANCE );

		return untrailingslashit( $url );
	}

	/**
	 * Persist defaults on first activation without clobbering existing values.
	 *
	 * @return void
	 */
	public static function seed_defaults() {
		if ( false === get_option( self::OPTION, false ) ) {
			add_option( self::OPTION, self::defaults() );
		}
	}

	/**
	 * Register the setting with the Settings API.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitise the whole option array on save.
	 *
	 * Validation mirrors the Core sanitizers in
	 * `lib/tymeslot_web/live/dashboard/embed_settings/helpers.ex` so the
	 * plugin can never persist a value the booking page would reject.
	 *
	 * @param mixed $input Raw posted values.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$out      = array();

		// Instance URL: must be a valid http(s) URL, else fall back to cloud.
		$url                 = isset( $input['instance_url'] ) ? esc_url_raw( trim( (string) $input['instance_url'] ) ) : '';
		$out['instance_url'] = '' !== $url ? untrailingslashit( $url ) : self::DEFAULT_INSTANCE;

		$out['username'] = self::sanitize_username( isset( $input['username'] ) ? $input['username'] : '' );
		$out['theme']    = self::sanitize_theme( isset( $input['theme'] ) ? $input['theme'] : '' );
		$out['locale']   = self::sanitize_locale( isset( $input['locale'] ) ? $input['locale'] : '' );
		$out['layout']   = self::sanitize_layout( isset( $input['layout'] ) ? $input['layout'] : 'column' );

		$out['primary_color'] = self::sanitize_primary_color( isset( $input['primary_color'] ) ? $input['primary_color'] : '' );

		$out['initial_height'] = self::sanitize_int_in_range( isset( $input['initial_height'] ) ? $input['initial_height'] : '', self::MIN_DIMENSION, self::MAX_DIMENSION, $defaults['initial_height'] );
		$out['max_width']      = self::sanitize_int_in_range( isset( $input['max_width'] ) ? $input['max_width'] : '', self::MIN_DIMENSION, self::MAX_DIMENSION, $defaults['max_width'] );

		return $out;
	}

	/**
	 * Sanitise a Tymeslot username: lowercase letters, digits, hyphen and
	 * underscore, starting with a letter or digit, 3 to 30 characters, as
	 * Core's `UsernameValidator` accepts.
	 *
	 * SECURITY: the result is interpolated raw into inline JavaScript by the
	 * snippet engine (popup/floating). Never loosen this to accept a quote,
	 * backslash, angle bracket or `/`; a booking page or meeting type is a
	 * separate segment, validated by sanitize_slug().
	 *
	 * @param mixed $value Raw username.
	 * @return string Empty string if invalid.
	 */
	public static function sanitize_username( $value ) {
		$value = strtolower( trim( (string) $value ) );
		$value = ltrim( $value, '@' );

		return preg_match( '/^[a-z0-9][a-z0-9_-]{2,29}$/', $value ) ? $value : '';
	}

	/**
	 * Sanitise one slug segment of a booking address: a booking page's slug or
	 * a meeting type's. Same characters as a username, 1 to 80 long, as Core's
	 * snippet generator accepts. One segment only: no `/`.
	 *
	 * SECURITY: as with sanitize_username(), the result reaches inline
	 * JavaScript raw, so the character set must stay this narrow.
	 *
	 * @param mixed $value Raw slug.
	 * @return string Empty string if invalid.
	 */
	public static function sanitize_slug( $value ) {
		$value = strtolower( trim( (string) $value ) );

		return preg_match( '/^[a-z0-9][a-z0-9_-]{0,79}$/', $value ) ? $value : '';
	}

	/**
	 * Accent colour as Core reads it (`Colour.cast_hex/1`): `#rgb` or
	 * `#rrggbb`, returned as lowercase `#rrggbb`.
	 *
	 * @param mixed $value Raw colour.
	 * @return string Empty string if invalid.
	 */
	public static function sanitize_primary_color( $value ) {
		$value = strtolower( trim( (string) $value ) );

		if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $m ) ) {
			return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
		}

		return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : '';
	}

	/**
	 * Theme id — digits only (matches Core).
	 *
	 * @param mixed $value Raw theme.
	 * @return string Empty string if invalid.
	 */
	public static function sanitize_theme( $value ) {
		$value = trim( (string) $value );

		return preg_match( '/^\d+$/', $value ) ? $value : '';
	}

	/**
	 * Locale code (matches Core's permissive IETF check).
	 *
	 * @param mixed $value Raw locale.
	 * @return string Empty string if invalid.
	 */
	public static function sanitize_locale( $value ) {
		$value = trim( (string) $value );

		return preg_match( '/^[a-z]{2}(-[a-zA-Z0-9]+)?$/', $value ) ? $value : '';
	}

	/**
	 * Layout value — strict allowlist (matches Core).
	 *
	 * @param mixed $value Raw layout.
	 * @return string `column` or `default`.
	 */
	public static function sanitize_layout( $value ) {
		$value = trim( (string) $value );

		return array_key_exists( $value, self::layouts() ) ? $value : 'column';
	}

	/**
	 * Mode value — strict allowlist.
	 *
	 * @param mixed $value Raw mode.
	 * @return string A valid mode, defaulting to `inline`.
	 */
	public static function sanitize_mode( $value ) {
		$value = trim( (string) $value );

		return array_key_exists( $value, self::modes() ) ? $value : 'inline';
	}

	/**
	 * Integer clamped to an inclusive range (matches Core: out-of-range or
	 * non-numeric is treated as unset rather than clamped).
	 *
	 * @param mixed    $value    Raw value.
	 * @param int      $min      Minimum.
	 * @param int      $max      Maximum.
	 * @param int|null $fallback Returned when value is unset/invalid.
	 * @return int|null
	 */
	public static function sanitize_int_in_range( $value, $min, $max, $fallback = null ) {
		if ( '' === $value || null === $value ) {
			return $fallback;
		}

		if ( ! preg_match( '/^-?\d+$/', (string) $value ) ) {
			return $fallback;
		}

		$n = (int) $value;

		return ( $n >= $min && $n <= $max ) ? $n : $fallback;
	}
}
