<?php
/**
 * The marks a social profile is shown by.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Icons;

use DOMComment;
use DOMDocument;
use DOMElement;

defined( 'ABSPATH' ) || exit;

final class SocialIcons {

    public const CSS_CLASS = 'ks-team-social__icon';

    /** Fallback for a symbol that declares none. */
    private const VIEWBOX = '0 0 24 24';

    /** Default px size; the shipped stylesheet repeats this number. */
    private const SIZE = 20;

    /** @var array<string, array{viewBox: string, body: string}>|null Parsed once per request. */
    private static ?array $catalogue = null;

    /** @var array<string, array<string, bool>>|null The wp_kses() list, built once per request. */
    private static ?array $allowedTags = null;

    /**
     * Sprite files to read. A repeated id resolves to the last file, so a site replaces
     * a shipped mark by declaring a symbol under the same id.
     *
     * @return list<string>
     */
    public static function sprites(): array {
        $paths = apply_filters( 'ksTeamSocialSprites', [ KS_TEAM_PATH . 'assets/icons/social.svg' ] );

        if ( ! is_array( $paths ) ) {
            return [];
        }

        $readable = [];

        foreach ( $paths as $path ) {
            if ( is_string( $path ) && '' !== $path && is_readable( $path ) ) {
                $readable[] = $path;
            }
        }

        return $readable;
    }

    /**
     * Every id the sprites carry. Unused inside the plugin — a network names its own icon
     * in Meta\Social::networks() — so this is for a site shipping sprites of its own.
     *
     * @return list<string>
     */
    public static function symbols(): array {
        return array_map( strval( ... ), array_keys( self::catalogue() ) );
    }

    /**
     * One mark, as inline SVG. Not `<use>`: it resolves against the document origin, so a
     * CDN empties every icon. Sized in the markup — a viewBox with no size is 300x150.
     */
    // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.classFound -- the argument is a CSS class.
    public static function render( string $icon, string $class = self::CSS_CLASS, ?int $size = null ): string {
        $pixels = self::size( $size );
        $html   = self::exact( $icon, $class, $pixels );

        // An id no sprite carries still has to render as something clickable.
        if ( '' === $html ) {
            $html = self::exact( self::fallbackIcon(), $class, $pixels );
        }

        /**
         * Filters the finished markup of one social icon.
         *
         * @param string $html  The <svg>, or '' when neither the icon nor the fallback resolved.
         * @param string $icon  Symbol id asked for.
         * @param string $class The class attribute it was drawn with.
         */
        return (string) apply_filters( 'ksTeamSocialIconHtml', $html, $icon, $class );
    }

    /**
     * What wp_kses() has to allow for a rendered mark to survive it.
     *
     * @return array<string, array<string, bool>>
     */
    public static function allowedTags(): array {
        if ( null !== self::$allowedTags ) {
            return self::$allowedTags;
        }

        $attributes = array_fill_keys(
            [
                'class',
                'viewbox',
                'aria-hidden',
                'focusable',
                'fill',
                'fill-rule',
                'fill-opacity',
                'stroke',
                'stroke-width',
                'stroke-linecap',
                'stroke-linejoin',
                'stroke-dasharray',
                'stroke-opacity',
                'opacity',
                'transform',
                'd',
                'points',
                'x',
                'y',
                'x1',
                'x2',
                'y1',
                'y2',
                'cx',
                'cy',
                'r',
                'rx',
                'ry',
                'width',
                'height',
            ],
            true
        );

        self::$allowedTags = array_fill_keys(
            [ 'svg', 'g', 'path', 'circle', 'ellipse', 'rect', 'line', 'polyline', 'polygon' ],
            $attributes
        );

        return self::$allowedTags;
    }

    /** The drawing this id actually names, or '' — no fallback, so render() can tell. */
    // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.classFound -- the argument is a CSS class.
    private static function exact( string $icon, string $class, int $pixels ): string {
        $symbol = self::catalogue()[ $icon ] ?? null;

        return null === $symbol
            ? ''
            : sprintf(
                // SVG from a local file — the same trust as a template; no escaper leaves it intact.
                '<svg class="%s" viewBox="%s" width="%d" height="%d" aria-hidden="true" focusable="false">%s</svg>',
                esc_attr( $class ),
                esc_attr( $symbol['viewBox'] ),
                $pixels,
                $pixels,
                $symbol['body']
            );
    }

    private static function fallbackIcon(): string {
        $icon = apply_filters( 'ksTeamSocialFallbackIcon', 'website' );

        return is_string( $icon ) ? $icon : '';
    }

    /**
     * The px size to write into the markup: the caller's, else `ksTeamSocialIconSize`,
     * else SIZE. Anything below 1 falls back too — `width="0"` on every card otherwise.
     */
    private static function size( ?int $size ): int {
        if ( null === $size ) {
            $filtered = apply_filters( 'ksTeamSocialIconSize', self::SIZE );
            $size     = is_numeric( $filtered ) ? (int) $filtered : self::SIZE;
        }

        return $size > 0 ? $size : self::SIZE;
    }

    /** @return array<string, array{viewBox: string, body: string}> */
    private static function catalogue(): array {
        if ( null !== self::$catalogue ) {
            return self::$catalogue;
        }

        $symbols = [];

        foreach ( self::sprites() as $path ) {
            foreach ( self::parse( $path ) as $id => $symbol ) {
                $symbols[ (string) $id ] = $symbol;
            }
        }

        self::$catalogue = $symbols;

        return $symbols;
    }

    /**
     * Read one sprite. XML rather than a regular expression: the shapes inside a symbol
     * are arbitrary markup. A sprite that does not parse yields nothing.
     *
     * @return array<string, array{viewBox: string, body: string}>
     */
    private static function parse( string $path ): array {
        $markup = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file, not HTTP.

        if ( false === $markup || '' === trim( $markup ) ) {
            return [];
        }

        $document = new DOMDocument();

        // Malformed markup is reported by the return value, not by warnings mid-page.
        // LIBXML_NONET so a DOCTYPE naming a URL cannot turn this into a fetch.
        $quiet  = libxml_use_internal_errors( true );
        $loaded = $document->loadXML( $markup, LIBXML_NONET );
        libxml_clear_errors();
        libxml_use_internal_errors( $quiet );

        if ( ! $loaded ) {
            return [];
        }

        $symbols = [];

        foreach ( $document->getElementsByTagName( 'symbol' ) as $symbol ) {
            $id = trim( $symbol->getAttribute( 'id' ) );

            if ( '' === $id ) {
                continue;
            }

            $viewBox = trim( $symbol->getAttribute( 'viewBox' ) );
            $body    = '';

            foreach ( $symbol->childNodes as $child ) {
                if ( $child instanceof DOMComment ) {
                    continue;
                }

                // <title> dropped: the marks render aria-hidden and the link already names the network.
                if ( $child instanceof DOMElement && 'title' === $child->localName ) {
                    continue;
                }

                $body .= (string) $document->saveXML( $child );
            }

            $symbols[ $id ] = [
                'viewBox' => '' !== $viewBox ? $viewBox : self::VIEWBOX,
                'body'    => trim( $body ),
            ];
        }

        return $symbols;
    }
}
