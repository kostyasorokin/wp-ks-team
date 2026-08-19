<?php
/**
 * The networks a member can be found on: one meta key each, from one list.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Meta;

defined( 'ABSPATH' ) || exit;

final class Social {

    /** What a network's meta key starts with: ks_team_telegram. Not MetaKey's legacy team_* spelling. */
    public const string PREFIX = 'ks_team_';

    /** A slug becomes a meta key and a form field name, so anything else is dropped. */
    private const string SLUG_PATTERN = '/^[a-z0-9_-]+$/';

    /**
     * Every network, keyed by slug. The one list: the registrar declares a key per
     * entry, the metabox draws an input per entry, the templates walk the same order.
     *
     * @return array<string, array{label: string, placeholder: string, icon: string}>
     */
    public static function networks(): array {
        $networks = [
            'telegram'  => [
                'label'       => 'Telegram',
                'placeholder' => 'https://t.me/username',
                'icon'        => 'telegram',
            ],
            'instagram' => [
                'label'       => 'Instagram',
                'placeholder' => 'https://instagram.com/username',
                'icon'        => 'instagram',
            ],
            'x'         => [
                'label'       => 'X (Twitter)',
                'placeholder' => 'https://x.com/username',
                'icon'        => 'x',
            ],
            'facebook'  => [
                'label'       => 'Facebook',
                'placeholder' => 'https://facebook.com/username',
                'icon'        => 'facebook',
            ],
            'linkedin'  => [
                'label'       => 'LinkedIn',
                'placeholder' => 'https://linkedin.com/in/username',
                'icon'        => 'linkedin',
            ],
            'youtube'   => [
                'label'       => 'YouTube',
                'placeholder' => 'https://youtube.com/@channel',
                'icon'        => 'youtube',
            ],
            'website'   => [
                'label'       => __( 'Website', 'ks-team' ),
                'placeholder' => 'https://example.com',
                'icon'        => 'website',
            ],
        ];

        /**
         * Filters the network list, keyed by slug. Hardened afterwards: an entry whose
         * slug is unusable as a meta key, or whose key is one MetaKey already owns
         * (`details`, `file`), is dropped rather than repaired.
         *
         * @param array<string, array{label: string, placeholder: string, icon: string}> $networks
         */
        return self::harden( apply_filters( 'ksTeamSocialNetworks', $networks ) );
    }

    public static function key( string $network ): string {
        return self::PREFIX . $network;
    }

    public static function url( int $postId, string $network ): string {
        $stored = get_post_meta( $postId, self::key( $network ), true );

        return is_scalar( $stored ) ? trim( (string) $stored ) : '';
    }

    /**
     * The profiles this member has an address for, in the list's order, so a template
     * walking this never has to test for an empty one.
     *
     * @return list<array{network: string, label: string, icon: string, url: string}>
     */
    public static function all( int $postId ): array {
        $profiles = [];

        foreach ( self::networks() as $network => $definition ) {
            $url = self::url( $postId, $network );

            if ( '' === $url ) {
                continue;
            }

            $profiles[] = [
                'network' => $network,
                'label'   => $definition['label'],
                'icon'    => $definition['icon'],
                'url'     => $url,
            ];
        }

        return $profiles;
    }

    /**
     * Reduce whatever the filter returned to the documented shape: every value here
     * reaches a meta key or an input name. An unusable slug is dropped; a missing
     * label or icon falls back to the slug.
     *
     * @return array<string, array{label: string, placeholder: string, icon: string}>
     */
    private static function harden( mixed $networks ): array {
        if ( ! is_array( $networks ) ) {
            return [];
        }

        $hardened = [];
        $reserved = array_map( static fn( MetaKey $key ): string => $key->key(), MetaKey::cases() );

        foreach ( $networks as $key => $definition ) {
            // Array keys are int|string: a slug spelled '404' arrives here as an int.
            $slug = trim( (string) $key );

            if ( 1 !== preg_match( self::SLUG_PATTERN, $slug ) ) {
                continue;
            }

            // ks_team_ is shared with MetaKey, and register_post_meta() adds a second
            // sanitiser to a key rather than replacing the first: a network slugged
            // `details` or `file` would run both over one row and lose both fields.
            if ( in_array( self::key( $slug ), $reserved, true ) ) {
                continue;
            }

            $definition = is_array( $definition ) ? $definition : [];

            $label = self::text( $definition['label'] ?? '' );
            $icon  = self::text( $definition['icon'] ?? '' );

            $hardened[ $slug ] = [
                'label'       => '' !== $label ? $label : $slug,
                'placeholder' => self::text( $definition['placeholder'] ?? '' ),
                'icon'        => '' !== $icon ? $icon : $slug,
            ];
        }

        return $hardened;
    }

    private static function text( mixed $value ): string {
        return is_scalar( $value ) ? trim( (string) $value ) : '';
    }
}
