<?php
/**
 * The plugin as a theme reads it.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Helpers;

use KonstantinSorokin\Team\Icons\SocialIcons;
use KonstantinSorokin\Team\Meta\MetaKey;
use KonstantinSorokin\Team\Meta\MetaRegistrar;
use KonstantinSorokin\Team\Meta\Social;
use KonstantinSorokin\Team\Settings\Settings;
use KonstantinSorokin\Team\Taxonomy\Specialization;
use WP_Post;
use WP_Term;

defined( 'ABSPATH' ) || exit;

/**
 * The post password rule, so no theme has to remember it: every accessor that reads a
 * member's own fields — role(), phone(), email(), bio(), socials(), details(), fileId(),
 * fileUrl(), specializations(), and card() around them — answers empty for a
 * password-protected member, and card() drops the excerpt rather than hand over core's
 * "There is no excerpt because this is a protected post." That is the same set
 * templates/single-member.php blanks, behind the same post_password_required() gate
 * Front\Schema uses, so entering the password lifts all of them at once. Nothing else is
 * covered: core keeps protected posts in listings and prints their featured image and
 * departments, so members(), departments(), photoUrl() and permalink() are unchanged.
 */
final class Team {

    private function __construct() {
    }

    /** New object per call: Settings reads through property hooks, so it is already live. */
    public static function settings(): Settings {
        return new Settings();
    }

    /**
     * One setting, as stored, or its default.
     *
     * @param string $name Option name, e.g. ksTeamArchiveTitle.
     */
    public static function setting( string $name ): string {
        return self::settings()->get( $name );
    }

    /**
     * The departments, in the order the departments screen was dragged into. Sorted in
     * PHP: orderby=meta_value_num inner-joins term meta and drops terms with no position.
     *
     * @param bool $hideEmpty Leave out departments with no members filed under them.
     *
     * @return array<int, WP_Term>
     */
    public static function departments( bool $hideEmpty = true ): array {
        $terms = get_terms(
            [
                'taxonomy'   => KS_TEAM_TAXONOMY,
                'hide_empty' => $hideEmpty,
            ]
        );

        // Taxonomy not registered yet — a theme calling before `init`.
        if ( is_wp_error( $terms ) ) {
            return [];
        }

        // Positions come from the term meta cache get_terms() has primed: no queries.
        usort( $terms, self::byPosition( ... ) );

        return $terms;
    }

    /**
     * The members, in the order the list table was dragged into.
     *
     * @param int|null $departmentId Only what is filed under this department, or null for everyone.
     * @param int      $limit        How many, or 0 for all of them.
     *
     * @return array<int, WP_Post>
     */
    public static function members( ?int $departmentId = null, int $limit = 0 ): array {
        $args = [
            'post_type'     => KS_TEAM_POST_TYPE,
            'numberposts'   => $limit ?: -1,
            'orderby'       => [
                'menu_order' => 'ASC',
                'title'      => 'ASC',
            ],
            'no_found_rows' => true,
        ];

        if ( null !== $departmentId ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- filtering by term is the point of this query.
            $args['tax_query'] = [
                [
                    'taxonomy' => KS_TEAM_TAXONOMY,
                    'field'    => 'term_id',
                    'terms'    => $departmentId,
                ],
            ];
        }

        return get_posts( $args );
    }

    /**
     * Every member, under every department they are filed in. One query for the whole
     * page: it primes the term cache, so termsOf() below costs nothing.
     *
     * @return array<int, array<int, WP_Post>> Members, keyed by department term id.
     */
    public static function groupedByDepartment(): array {
        $grouped = [];

        foreach ( self::members() as $member ) {
            foreach ( self::termsOf( $member->ID, KS_TEAM_TAXONOMY ) as $term ) {
                $grouped[ $term->term_id ][] = $member;
            }
        }

        return $grouped;
    }

    /**
     * The department a member belongs to when only one can be named — highest-ranked of
     * the ones they are filed under. The rule lives here alone: everything that has to
     * pick one asks this rather than sorting the terms again.
     */
    public static function primaryDepartment( int $postId ): ?WP_Term {
        $terms = self::termsOf( $postId, KS_TEAM_TAXONOMY );

        if ( [] === $terms ) {
            return null;
        }

        usort( $terms, self::byPosition( ... ) );

        return $terms[0];
    }

    /**
     * The rest of the member's own department, in listing order. Empty for a member
     * filed under none, rather than everyone else.
     *
     * @param int $limit How many, or 0 for all of them.
     *
     * @return array<int, WP_Post>
     */
    public static function siblings( int $postId, int $limit = 0 ): array {
        $department = self::primaryDepartment( $postId );

        if ( null === $department ) {
            return [];
        }

        // One over the limit: this member is in the result, and three must not come back as two.
        $members = self::members( $department->term_id, $limit > 0 ? $limit + 1 : 0 );
        $others  = array_values( array_filter( $members, static fn( WP_Post $post ): bool => $post->ID !== $postId ) );

        return $limit > 0 ? array_slice( $others, 0, $limit ) : $others;
    }

    public static function role( int $postId ): string {
        return self::locked( $postId ) ? '' : MetaKey::Role->postString( $postId );
    }

    /** As typed. A tel: href needs the digits alone — see templates/single-member.php. */
    public static function phone( int $postId ): string {
        return self::locked( $postId ) ? '' : MetaKey::Phone->postString( $postId );
    }

    public static function email( int $postId ): string {
        return self::locked( $postId ) ? '' : MetaKey::Email->postString( $postId );
    }

    /** The card's one line, which is not the editor's biography. */
    public static function bio( int $postId ): string {
        return self::locked( $postId ) ? '' : MetaKey::Bio->postString( $postId );
    }

    /**
     * One member's social profiles, only the filled-in ones, in Social::networks() order.
     * 'icon' is an `<svg>`, not an id: print it through
     * `wp_kses( $row['icon'], SocialIcons::allowedTags() )`.
     *
     * @return array<int, array{network: string, label: string, icon: string, url: string}>
     */
    public static function socials( int $postId ): array {
        if ( self::locked( $postId ) ) {
            return [];
        }

        $rows = [];

        foreach ( Social::all( $postId ) as $row ) {
            $rows[] = [
                'network' => $row['network'],
                'label'   => $row['label'],
                'icon'    => SocialIcons::render( $row['icon'] ),
                'url'     => $row['url'],
            ];
        }

        return $rows;
    }

    /**
     * One member's free-form details. Normalised on read, so rows written by an import
     * or WP-CLI still arrive in the documented shape; a row with no value is dropped.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public static function details( int $postId ): array {
        if ( self::locked( $postId ) ) {
            return [];
        }

        $stored = MetaKey::Details->postValue( $postId );

        if ( ! is_array( $stored ) ) {
            return [];
        }

        $rows = [];

        foreach ( $stored as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }

            // is_scalar, not a bare cast: a row written around the sanitiser can hold an
            // array, and casting one warns mid-page.
            $value = is_scalar( $row['value'] ?? null ) ? trim( (string) $row['value'] ) : '';

            if ( '' === $value ) {
                continue;
            }

            $rows[] = [
                'label' => is_scalar( $row['label'] ?? null ) ? trim( (string) $row['label'] ) : '',
                'value' => $value,
            ];
        }

        return $rows;
    }

    /** The attachment chosen as this member's file — a CV, a vCard — or 0 for none. */
    public static function fileId( int $postId ): int {
        if ( self::locked( $postId ) ) {
            return 0;
        }

        $stored = MetaKey::File->postValue( $postId );

        return is_scalar( $stored ) ? max( 0, (int) $stored ) : 0;
    }

    /** That file's address; '' for a member with none, or whose attachment is gone. */
    public static function fileUrl( int $postId ): string {
        $fileId = self::fileId( $postId );

        if ( $fileId <= 0 ) {
            return '';
        }

        $url = wp_get_attachment_url( $fileId );

        return is_string( $url ) ? $url : '';
    }

    /**
     * A member's specializations, in name order: this taxonomy carries no position.
     *
     * @return array<int, WP_Term>
     */
    public static function specializations( int $postId ): array {
        return self::locked( $postId ) ? [] : self::termsOf( $postId, Specialization::TAXONOMY );
    }

    /**
     * Whether the member's name prints as a link. The whole rule, in one place —
     * everything that renders a name asks here rather than reading setting and meta again.
     * Says nothing about the page existing: unticked drops the links, not the address.
     */
    public static function hasPage( int $postId ): bool {
        // Absent means off, and read through the sanitiser so an imported row is judged
        // by the same rule as one the editing screen wrote.
        return self::settings()->memberPages
            && '1' === MetaRegistrar::sanitizeFlag( MetaKey::PageLink->postValue( $postId ) );
    }

    /** The member's address, or '' when the name is to print as plain text. */
    public static function permalink( int $postId ): string {
        return self::hasPage( $postId ) ? (string) get_permalink( $postId ) : '';
    }

    public static function photoUrl( int $postId, string $size = 'medium' ): string {
        $url = get_the_post_thumbnail_url( $postId, $size );

        return is_string( $url ) ? $url : '';
    }

    /**
     * Everything a card needs, in one call. 'url' is empty for a member whose name is
     * not a link — print the title plain, do not fall back to get_permalink().
     *
     * @return array{title: string, url: string, role: string, bio: string, excerpt: string, photo: string}
     */
    public static function card( int $postId ): array {
        return [
            'title'   => get_the_title( $postId ),
            'url'     => self::permalink( $postId ),
            'role'    => self::role( $postId ),
            'bio'     => self::bio( $postId ),

            // Not asked for at all when locked: core answers a protected post with the
            // sentence "There is no excerpt because this is a protected post.", and a
            // card would print that as the member's biography.
            'excerpt' => self::locked( $postId ) ? '' : trim( get_the_excerpt( $postId ) ),
            'photo'   => self::photoUrl( $postId ),
        ];
    }

    /** The team archive URL, empty when the post type was registered without one. */
    public static function archiveUrl(): string {
        $url = get_post_type_archive_link( KS_TEAM_POST_TYPE );

        return is_string( $url ) ? $url : '';
    }

    /**
     * The password gate, in one place. Zero is refused rather than passed on:
     * post_password_required() falls back to the global post for it, and a helper
     * called with no id must not answer for whatever the loop is on.
     */
    private static function locked( int $postId ): bool {
        return $postId > 0 && post_password_required( $postId );
    }

    /**
     * @return array<int, WP_Term>
     */
    private static function termsOf( int $postId, string $taxonomy ): array {
        $terms = get_the_terms( $postId, $taxonomy );

        // false for a member filed under none, WP_Error for a missing taxonomy.
        return is_array( $terms ) ? $terms : [];
    }

    /** Stored position first, then name, then id — the order the drag screen shows. */
    private static function byPosition( WP_Term $a, WP_Term $b ): int {
        $byPosition = MetaKey::Order->termPosition( $a->term_id ) <=> MetaKey::Order->termPosition( $b->term_id );

        if ( 0 !== $byPosition ) {
            return $byPosition;
        }

        $byName = strnatcasecmp( $a->name, $b->name );

        return 0 !== $byName ? $byName : $a->term_id <=> $b->term_id;
    }
}
