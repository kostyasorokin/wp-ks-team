<?php
/**
 * Declares every meta key the plugin owns.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Meta;

use KonstantinSorokin\Team\Attribute\Hook;

defined( 'ABSPATH' ) || exit;

final class MetaRegistrar {

    /** What a member is, not how to reach them — a restored revision brings it back. */
    private const array REVISIONED = [ MetaKey::Role, MetaKey::Bio, MetaKey::Details, MetaKey::File, MetaKey::PageLink ];

    /** Priority 20: the post type and the taxonomy must already be registered. */
    #[Hook( 'init', 20 )]
    public function register(): void {
        $this->registerPostMeta();
        $this->registerTermMeta();
    }

    /**
     * Protected meta is not revisioned unless it opts in here.
     *
     * @param string[] $keys     Meta keys already being revisioned.
     * @param string   $postType Post type the revision is being saved for.
     *
     * @return string[]
     */
    #[Hook( 'wp_post_revision_meta_keys', 10, 2 )]
    public function reviseMeta( array $keys, string $postType ): array {
        if ( KS_TEAM_POST_TYPE !== $postType ) {
            return $keys;
        }

        return [
            ...$keys,
            ...array_map( static fn( MetaKey $key ): string => $key->key(), self::REVISIONED ),
            ...array_map( Social::key( ... ), array_keys( Social::networks() ) ),
        ];
    }

    /**
     * Reduce whatever was submitted to label/value pairs, as a list. Both halves are
     * text, never markup; a row blank on both sides is dropped.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public static function sanitizeDetails( mixed $value ): array {
        if ( ! is_array( $value ) ) {
            return [];
        }

        $rows = [];

        foreach ( $value as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }

            $label = sanitize_text_field( self::text( $row['label'] ?? '' ) );
            $text  = sanitize_text_field( self::text( $row['value'] ?? '' ) );

            if ( '' === trim( $label ) && '' === trim( $text ) ) {
                continue;
            }

            $rows[] = [
                'label' => $label,
                'value' => $text,
            ];
        }

        return $rows;
    }

    /** A stored checkbox as '1' or ''; '' and '0' are off, matching Settings::flag(). */
    public static function sanitizeFlag( mixed $value ): string {
        $text = is_scalar( $value ) ? trim( (string) $value ) : '';

        return '' !== $text && '0' !== $text ? '1' : '';
    }

    private static function text( mixed $value ): string {
        return is_scalar( $value ) ? (string) $value : '';
    }

    private function registerPostMeta(): void {
        // Required, or a write to a protected key from outside a save handler is refused.
        // Must check the post: a callback ignoring its arguments authorizes whatever asks.
        $auth = static fn( bool $allowed, string $meta, int $postId ): bool => current_user_can( 'edit_post', $postId );

        // show_in_rest false throughout: the post type has no `custom-fields` support, so
        // WP_REST_Posts_Controller never adds a `meta` property to begin with.
        foreach ( [ MetaKey::Role, MetaKey::Phone, MetaKey::Bio ] as $key ) {
            register_post_meta(
                KS_TEAM_POST_TYPE,
                $key->key(),
                [
                    'type'              => 'string',
                    'single'            => true,
                    'sanitize_callback' => 'sanitize_text_field',
                    'show_in_rest'      => false,
                    'auth_callback'     => $auth,
                ]
            );
        }

        register_post_meta(
            KS_TEAM_POST_TYPE,
            MetaKey::Email->key(),
            [
                'type'              => 'string',
                'single'            => true,
                'sanitize_callback' => 'sanitize_email',
                'show_in_rest'      => false,
                'auth_callback'     => $auth,
            ]
        );

        register_post_meta(
            KS_TEAM_POST_TYPE,
            MetaKey::PageLink->key(),
            [
                'type'              => 'string',
                'single'            => true,
                'sanitize_callback' => [ self::class, 'sanitizeFlag' ],
                'show_in_rest'      => false,
                'auth_callback'     => $auth,
            ]
        );

        register_post_meta(
            KS_TEAM_POST_TYPE,
            MetaKey::Details->key(),
            [
                'type'              => 'array',
                'single'            => true,
                'sanitize_callback' => [ self::class, 'sanitizeDetails' ],
                'show_in_rest'      => false,
                'auth_callback'     => $auth,
            ]
        );

        register_post_meta(
            KS_TEAM_POST_TYPE,
            MetaKey::File->key(),
            [
                'type'              => 'integer',
                'single'            => true,
                'sanitize_callback' => 'absint',
                'show_in_rest'      => false,
                'auth_callback'     => $auth,
            ]
        );

        // One key per network, from the same list the metabox draws, so a filtered addition
        // is registered rather than stray. esc_url_raw() is what refuses `javascript:` here,
        // rather than every template having to remember to.
        foreach ( array_keys( Social::networks() ) as $network ) {
            register_post_meta(
                KS_TEAM_POST_TYPE,
                Social::key( $network ),
                [
                    'type'              => 'string',
                    'single'            => true,
                    'sanitize_callback' => 'esc_url_raw',
                    'show_in_rest'      => false,
                    'auth_callback'     => $auth,
                ]
            );
        }
    }

    private function registerTermMeta(): void {
        // Read from the taxonomy, so caps remapped via ksTeamTaxonomyArgs hold here too.
        $auth = static function (): bool {
            $taxonomy = get_taxonomy( KS_TEAM_TAXONOMY );

            return false !== $taxonomy && current_user_can( $taxonomy->cap->edit_terms );
        };

        register_term_meta(
            KS_TEAM_TAXONOMY,
            MetaKey::Order->key(),
            [
                'type'              => 'integer',
                'single'            => true,
                'sanitize_callback' => 'absint',
                'show_in_rest'      => true,
                'auth_callback'     => $auth,
            ]
        );
    }
}
