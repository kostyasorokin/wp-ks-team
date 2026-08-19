<?php
/**
 * Test bootstrap.
 *
 * Unit tests only: no WordPress, no database. The core functions the covered
 * classes touch are stubbed below as pass-throughs.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

/**
 * Not autoload-dev: vendor/ is committed and is what ships, so test classes
 * must stay out of the dumped autoloader.
 */
spl_autoload_register(
    static function ( string $className ): void {
        $prefix = 'KonstantinSorokin\\Team\\Tests\\';

        if ( ! str_starts_with( $className, $prefix ) ) {
            return;
        }

        $file = __DIR__ . '/' . str_replace( '\\', '/', substr( $className, strlen( $prefix ) ) ) . '.php';

        if ( is_readable( $file ) ) {
            require_once $file;
        }
    }
);

// The plugin's files all guard on this.
defined( 'ABSPATH' ) || define( 'ABSPATH', dirname( __DIR__ ) . '/' );

defined( 'KS_TEAM_FILE' ) || define( 'KS_TEAM_FILE', dirname( __DIR__ ) . '/ks-team.php' );
defined( 'KS_TEAM_PATH' ) || define( 'KS_TEAM_PATH', dirname( __DIR__ ) . '/' );
defined( 'KS_TEAM_URL' ) || define( 'KS_TEAM_URL', 'https://example.com/wp-content/plugins/ks-team/' );
defined( 'KS_TEAM_POST_TYPE' ) || define( 'KS_TEAM_POST_TYPE', 'team' );
defined( 'KS_TEAM_TAXONOMY' ) || define( 'KS_TEAM_TAXONOMY', 'team_department' );

// KS_TEAM_META_* left undefined on purpose: MetaKeyTest defines its own.

if ( ! function_exists( '__' ) ) {
    function __( string $text, string $domain = 'default' ): string { // phpcs:ignore
        return $text;
    }
}

if ( ! function_exists( 'esc_html' ) ) {
    function esc_html( string $text ): string { // phpcs:ignore
        return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
    }
}

if ( ! function_exists( 'esc_attr' ) ) {
    function esc_attr( string $text ): string { // phpcs:ignore
        return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
    }
}

/**
 * Every value the sanitiser stubs below were handed, as [function, value] pairs.
 *
 * The stubs pass their input through: reimplementing an escaper would only test
 * this file. What the log is for is the one thing the plugin decides rather than
 * WordPress — which of the two functions reaches which column of a links row.
 *
 * @var array<int, array{0: string, 1: string}> $GLOBALS['ksTeamTestSanitized']
 */
$GLOBALS['ksTeamTestSanitized'] = [];

if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( string $text ): string { // phpcs:ignore
        $GLOBALS['ksTeamTestSanitized'][] = [ 'sanitize_text_field', $text ];

        return $text;
    }
}

if ( ! function_exists( 'esc_url_raw' ) ) {
    function esc_url_raw( string $url ): string { // phpcs:ignore
        $GLOBALS['ksTeamTestSanitized'][] = [ 'esc_url_raw', $url ];

        return $url;
    }
}

if ( ! function_exists( 'wp_parse_url' ) ) {
    function wp_parse_url( string $url, int $component = -1 ): mixed { // phpcs:ignore
        return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- this stub is what core's wrapper calls.
    }
}

if ( ! function_exists( 'wp_kses_post' ) ) {
    function wp_kses_post( string $text ): string { // phpcs:ignore
        return $text;
    }
}

if ( ! function_exists( 'absint' ) ) {
    function absint( mixed $value ): int { // phpcs:ignore
        return abs( (int) $value );
    }
}

/**
 * Stand-in options table and one listener per filter. Tests fill these in and
 * empty them again in tearDown.
 *
 * @var array<string, mixed>    $GLOBALS['ksTeamTestOptions']
 * @var array<string, callable> $GLOBALS['ksTeamTestFilters']
 */
$GLOBALS['ksTeamTestOptions'] = [];
$GLOBALS['ksTeamTestFilters'] = [];

/**
 * Stand-in post meta table: post id => key => stored value.
 *
 * @var array<int, array<string, mixed>> $GLOBALS['ksTeamTestPostMeta']
 */
$GLOBALS['ksTeamTestPostMeta'] = [];

if ( ! function_exists( 'get_post_meta' ) ) {
    function get_post_meta( int $postId, string $key = '', bool $single = false ): mixed { // phpcs:ignore
        // An unset row reads as '' single and [] otherwise, exactly as WordPress does.
        $value = $GLOBALS['ksTeamTestPostMeta'][ $postId ][ $key ] ?? null;

        if ( null === $value ) {
            return $single ? '' : [];
        }

        return $single ? $value : [ $value ];
    }
}

if ( ! function_exists( 'get_option' ) ) {
    function get_option( string $option, mixed $default = false ): mixed { // phpcs:ignore
        return $GLOBALS['ksTeamTestOptions'][ $option ] ?? $default;
    }
}

if ( ! function_exists( 'apply_filters' ) ) {
    function apply_filters( string $hookName, mixed $value, mixed ...$args ): mixed { // phpcs:ignore
        $listener = $GLOBALS['ksTeamTestFilters'][ $hookName ] ?? null;

        return is_callable( $listener ) ? $listener( $value, ...$args ) : $value;
    }
}

if ( ! function_exists( 'update_post_meta' ) ) {
    function update_post_meta( int $postId, string $key, mixed $value, mixed $previous = '' ): bool { // phpcs:ignore
        $GLOBALS['ksTeamTestPostMeta'][ $postId ][ $key ] = $value;

        return true;
    }
}

if ( ! function_exists( 'delete_post_meta' ) ) {
    function delete_post_meta( int $postId, string $key, mixed $value = '' ): bool { // phpcs:ignore
        unset( $GLOBALS['ksTeamTestPostMeta'][ $postId ][ $key ] );

        return true;
    }
}

if ( ! function_exists( 'wp_slash' ) ) {
    function wp_slash( mixed $value ): mixed { // phpcs:ignore
        return $value;
    }
}

/**
 * Stand-in post types and current user. A capability is listed as 'cap' or, for a
 * meta capability, as 'cap:objectId'. Titles and attachment URLs are answered by the
 * post stubs further down.
 *
 * @var array<int, string> $GLOBALS['ksTeamTestPostTypes'] Post id => post type.
 * @var array<int, string> $GLOBALS['ksTeamTestCaps']      What the current user may do.
 */
$GLOBALS['ksTeamTestPostTypes'] = [];
$GLOBALS['ksTeamTestCaps']      = [];

if ( ! function_exists( 'get_post_type' ) ) {
    function get_post_type( mixed $post = null ): string|false { // phpcs:ignore
        return $GLOBALS['ksTeamTestPostTypes'][ (int) $post ] ?? false;
    }
}

if ( ! function_exists( 'current_user_can' ) ) {
    function current_user_can( string $capability, mixed ...$args ): bool { // phpcs:ignore
        $asked = [] === $args ? $capability : $capability . ':' . (string) $args[0];

        return in_array( $asked, $GLOBALS['ksTeamTestCaps'], true );
    }
}

/**
 * Every notice the settings screen files, as [setting, code, message].
 *
 * @var array<int, array{0: string, 1: string, 2: string}> $GLOBALS['ksTeamTestSettingsErrors']
 */
$GLOBALS['ksTeamTestSettingsErrors'] = [];

if ( ! function_exists( 'add_settings_error' ) ) {
    function add_settings_error( string $setting, string $code, string $message, string $type = 'error' ): void { // phpcs:ignore
        $GLOBALS['ksTeamTestSettingsErrors'][] = [ $setting, $code, $message ];
    }
}

if ( ! function_exists( 'esc_html__' ) ) {
    function esc_html__( string $text, string $domain = 'default' ): string { // phpcs:ignore
        return esc_html( $text );
    }
}

if ( ! function_exists( 'esc_html_e' ) ) {
    function esc_html_e( string $text, string $domain = 'default' ): void { // phpcs:ignore
        echo esc_html( $text ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }
}

if ( ! function_exists( 'esc_url' ) ) {
    function esc_url( string $url ): string { // phpcs:ignore
        return $url;
    }
}

if ( ! function_exists( 'wp_unslash' ) ) {
    function wp_unslash( mixed $value ): mixed { // phpcs:ignore
        return is_string( $value ) ? stripslashes( $value ) : $value;
    }
}

if ( ! class_exists( 'WP_Post' ) ) {
    /** Only what the metaboxes read off it. */
    class WP_Post { // phpcs:ignore

        public function __construct( public int $ID ) { // phpcs:ignore
        }
    }
}

/**
 * Stand-in posts table. 'password' drives post_password_required(), and the rest is
 * what the title, the address, the excerpt and the photo answer with.
 *
 * @var array<int, array{title?: string, url?: string, excerpt?: string, photo?: string, password?: string}> $GLOBALS['ksTeamTestPosts']
 */
$GLOBALS['ksTeamTestPosts'] = [];

/**
 * The listeners add_filter() has taken, by hook, in the order they arrived.
 *
 * @var array<string, array<int, callable>> $GLOBALS['ksTeamTestHooks']
 */
$GLOBALS['ksTeamTestHooks'] = [];

if ( ! function_exists( 'add_filter' ) ) {
    function add_filter( string $hookName, callable $callback, int $priority = 10, int $acceptedArgs = 1 ): bool { // phpcs:ignore
        $GLOBALS['ksTeamTestHooks'][ $hookName ][] = $callback;

        return true;
    }
}

if ( ! function_exists( 'remove_filter' ) ) {
    function remove_filter( string $hookName, callable $callback, int $priority = 10 ): bool { // phpcs:ignore
        $listeners = $GLOBALS['ksTeamTestHooks'][ $hookName ] ?? [];

        $GLOBALS['ksTeamTestHooks'][ $hookName ] = array_values(
            array_filter( $listeners, static fn( callable $listener ): bool => $listener !== $callback )
        );

        return true;
    }
}

if ( ! function_exists( 'post_password_required' ) ) {
    function post_password_required( mixed $post = null ): bool { // phpcs:ignore
        $postId   = is_object( $post ) ? (int) $post->ID : (int) $post;
        $required = '' !== ( $GLOBALS['ksTeamTestPosts'][ $postId ]['password'] ?? '' );

        // The filter is the only lever that lifts the gate, in core and here alike.
        foreach ( $GLOBALS['ksTeamTestHooks']['post_password_required'] ?? [] as $listener ) {
            $required = (bool) $listener( $required, $postId );
        }

        return $required;
    }
}

if ( ! function_exists( 'get_the_title' ) ) {
    function get_the_title( int $postId = 0 ): string { // phpcs:ignore
        $title = $GLOBALS['ksTeamTestPosts'][ $postId ]['title'] ?? '';

        // Core's own prefix, so a card test reads what a visitor would.
        return post_password_required( $postId ) ? 'Protected: ' . $title : $title;
    }
}

if ( ! function_exists( 'get_permalink' ) ) {
    function get_permalink( int $postId = 0 ): string { // phpcs:ignore
        return $GLOBALS['ksTeamTestPosts'][ $postId ]['url'] ?? '';
    }
}

if ( ! function_exists( 'get_the_excerpt' ) ) {
    function get_the_excerpt( int $postId = 0 ): string { // phpcs:ignore
        // Core answers a protected post with this sentence and never reads the stored one.
        return post_password_required( $postId )
            ? 'There is no excerpt because this is a protected post.'
            : ( $GLOBALS['ksTeamTestPosts'][ $postId ]['excerpt'] ?? '' );
    }
}

if ( ! function_exists( 'get_the_post_thumbnail_url' ) ) {
    /** Core prints a protected post's featured image too, so this one ignores the password. */
    function get_the_post_thumbnail_url( int $postId = 0, string $size = 'post-thumbnail' ): string|false { // phpcs:ignore
        return $GLOBALS['ksTeamTestPosts'][ $postId ]['photo'] ?? false;
    }
}

if ( ! function_exists( 'wp_get_attachment_url' ) ) {
    function wp_get_attachment_url( int $attachmentId ): string|false { // phpcs:ignore
        return $attachmentId > 0 ? 'https://example.com/files/' . $attachmentId . '.pdf' : false;
    }
}
