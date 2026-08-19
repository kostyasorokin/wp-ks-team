<?php
/**
 * The department dropdown above the team list table.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Admin;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Meta\MetaKey;

defined( 'ABSPATH' ) || exit;

final class DepartmentFilter {

    #[Hook( 'restrict_manage_posts' )]
    public function render( string $postType = '' ): void {
        if ( KS_TEAM_POST_TYPE !== $postType ) {
            return;
        }

        $taxonomy = get_taxonomy( KS_TEAM_TAXONOMY );

        if ( false === $taxonomy ) {
            return;
        }

        // The dropdown submits under the taxonomy query var, which
        // ksTeamTaxonomyArgs may rename or switch off entirely.
        $queryVar = is_string( $taxonomy->query_var ) ? $taxonomy->query_var : '';

        if ( '' === $queryVar ) {
            return;
        }

        // ?tax[]=x arrives as an array, and sanitizing one is a fatal.
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading the list table's own filter.
        $selected = isset( $_GET[ $queryVar ] ) && is_string( $_GET[ $queryVar ] )
            ? sanitize_text_field( wp_unslash( $_GET[ $queryVar ] ) )
            : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        // The ordered query below inner-joins the meta table, so a department with no position
        // would be missing from the filter — and TermOrder's backfill runs only on the
        // departments screen, not this one.
        ( new TermOrder() )->backfillPositions();

        wp_dropdown_categories(
            [
                'taxonomy'          => KS_TEAM_TAXONOMY,
                'name'              => $queryVar,
                'value_field'       => 'slug',
                'selected'          => $selected,
                'show_option_all'   => (string) $taxonomy->labels->all_items,
                'option_none_value' => '',
                'hierarchical'      => true,
                'hide_empty'        => false,
                'show_count'        => true,
                // Stored order; the backfill above numbered any department missing one.
                'orderby'           => 'meta_value_num',
                'meta_key'          => MetaKey::Order->key(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                'order'             => 'ASC',
            ]
        );
    }
}
