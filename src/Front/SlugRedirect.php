<?php
/**
 * 301s from the addresses members used to have.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Front;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Settings\Settings;
use KonstantinSorokin\Team\Settings\Slug;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class SlugRedirect {

    /** Slugs the member permastruct used to carry, comma separated, newest first. */
    public const OPTION = 'ksTeamPreviousMemberSlugs';

    public const HISTORY = 5;

    /**
     * One path segment as a stored post_name may spell it: the characters
     * sanitize_title() leaves behind, plus the percent-encoded octets it writes
     * a non-latin name as. Anything else is not an address this plugin ever made.
     */
    private const string SEGMENT_PATTERN = '/^(?:[A-Za-z0-9._~-]|%[0-9A-Fa-f]{2})+$/';

    public function __construct( private readonly Settings $settings ) {
    }

    /**
     * The history after a slug change. Unchanged when nothing moved, so the caller
     * writes only on a real change.
     *
     * @param mixed $stored  The option as it reads now.
     * @param mixed $old     The slug being replaced.
     * @param mixed $current The slug replacing it.
     */
    public static function pushed( mixed $stored, mixed $old, mixed $current ): string {
        $history = self::slugs( $stored );
        $left    = self::slug( $old );
        $taken   = self::slug( $current );

        // An option row written around the settings screen can hold anything.
        if ( '' === $left || '' === $taken || $left === $taken ) {
            return implode( ',', $history );
        }

        array_unshift( $history, $left );

        // array_unique keeps the first occurrence, so a returning slug moves, not repeats.
        return implode( ',', array_slice( array_values( array_unique( $history ) ), 0, self::HISTORY ) );
    }

    /**
     * A stored comma list as slugs.
     *
     * @return array<int, string>
     */
    public static function slugs( mixed $stored ): array {
        if ( ! is_string( $stored ) ) {
            return [];
        }

        $slugs = [];

        foreach ( explode( ',', $stored ) as $part ) {
            $slug = self::slug( $part );

            if ( '' !== $slug ) {
                $slugs[] = $slug;
            }
        }

        return array_slice( array_values( array_unique( $slugs ) ), 0, self::HISTORY );
    }

    /**
     * The request path as its segments, less query string, fragment and install directory.
     * Not decoded: a non-latin post_name is stored percent-encoded, as the request carries it.
     *
     * @param mixed  $requestUri Raw $_SERVER['REQUEST_URI'].
     * @param string $base       The path the install lives under, '' at the site root.
     *
     * @return array<int, string>
     */
    public static function segments( mixed $requestUri, string $base = '' ): array {
        if ( ! is_string( $requestUri ) ) {
            return [];
        }

        $path = wp_parse_url( $requestUri, PHP_URL_PATH );

        if ( ! is_string( $path ) ) {
            return [];
        }

        $path = trim( $path, '/' );
        $base = trim( $base, '/' );

        // The trailing slash on both sides is what stops /blogroll/ matching /blog/.
        if ( '' !== $base && str_starts_with( $path . '/', $base . '/' ) ) {
            $path = ltrim( substr( $path, strlen( $base ) ), '/' );
        }

        return '' === $path
            ? []
            : array_values( array_filter( explode( '/', $path ), static fn( string $segment ): bool => '' !== $segment ) );
    }

    /**
     * The requested path as segments, or [] the moment one of them holds something no
     * post_name can. The check is here rather than sanitize_text_field(), which deletes
     * percent-encoded octets outright and so ends every non-latin address at its slug.
     *
     * @param mixed  $requestUri Raw $_SERVER['REQUEST_URI'].
     * @param string $base       The path the install lives under, '' at the site root.
     *
     * @return array<int, string>
     */
    public static function requestSegments( mixed $requestUri, string $base = '' ): array {
        $segments = self::segments( $requestUri, $base );

        foreach ( $segments as $segment ) {
            if ( 1 !== preg_match( self::SEGMENT_PATTERN, $segment ) ) {
                return [];
            }
        }

        return $segments;
    }

    /**
     * The member name in a path that used to be a member address, or '' for one of
     * somebody else's. Matched segment by segment and exactly: a member slug may itself
     * be a nested path, so /about/team/jane-doe/ is an address too.
     *
     * @param array<int, string> $segments Request path segments.
     * @param array<int, string> $slugs    Remembered slugs, newest first.
     */
    public static function memberName( array $segments, array $slugs ): string {
        foreach ( $slugs as $slug ) {
            $parts = explode( '/', $slug );
            $depth = count( $parts );

            if ( count( $segments ) === $depth + 1 && array_slice( $segments, 0, $depth ) === $parts ) {
                return $segments[ $depth ];
            }
        }

        return '';
    }

    #[Hook( 'update_option_ksTeamMemberSlug', 10, 2 )]
    public function rememberPrevious( mixed $old, mixed $current ): void {
        if ( ! $this->enabled() ) {
            return;
        }

        $stored = $this->settings->previousMemberSlugs;
        $pushed = self::pushed( $stored, $old, $current );

        if ( $pushed === $stored ) {
            return;
        }

        update_option( self::OPTION, $pushed );
    }

    /**
     * First save writes a row where there was none, so the addresses left behind are the default's.
     *
     * @param mixed $option The option name, which core passes first on this hook.
     */
    #[Hook( 'add_option_ksTeamMemberSlug', 10, 2 )]
    public function rememberDefault( mixed $option, mixed $value ): void {
        $this->rememberPrevious( Settings::DEFAULTS['ksTeamMemberSlug'], $value );
    }

    /** Unaffected by the per-member link checkbox: that governs links, not the address. */
    #[Hook( 'template_redirect' )]
    public function redirect(): void {
        if ( ! is_404() || ! $this->enabled() ) {
            return;
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- requestSegments() validates the path; sanitize_text_field() would strip the octets a non-latin slug is spelled in.
        $requested = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';

        $name = self::memberName( self::requestSegments( $requested, self::installPath() ), $this->remembered() );

        if ( '' === $name ) {
            return;
        }

        $member = get_page_by_path( $name, OBJECT, KS_TEAM_POST_TYPE );

        if ( ! $member instanceof WP_Post || 'publish' !== $member->post_status ) {
            return;
        }

        $url = get_permalink( $member );

        // An empty permalink would land on the site root, which is worse than the 404.
        if ( '' === $url ) {
            return;
        }

        wp_safe_redirect( $url, 301 );

        exit;
    }

    /**
     * The remembered slugs, less the live one: the rewrite flush is deferred by one
     * request, and a slug both current and remembered would redirect it to itself.
     *
     * @return array<int, string>
     */
    private function remembered(): array {
        $current = $this->settings->memberSlug->value;

        return array_values(
            array_filter(
                self::slugs( $this->settings->previousMemberSlugs ),
                static fn( string $slug ): bool => $slug !== $current
            )
        );
    }

    /** Nothing to redirect to, or to record, while member pages are switched off. */
    private function enabled(): bool {
        return is_post_type_viewable( KS_TEAM_POST_TYPE );
    }

    /** The directory WordPress is installed under, '' at the site root. */
    private static function installPath(): string {
        $path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );

        return is_string( $path ) ? trim( $path, '/' ) : '';
    }

    private static function slug( mixed $raw ): string {
        return is_string( $raw ) ? Slug::clean( $raw ) : '';
    }
}
