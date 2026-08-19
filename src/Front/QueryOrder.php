<?php
/**
 * How many members a listing shows, and in what order. Main query only.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Front;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Settings\Settings;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class QueryOrder {

    public function __construct( private readonly Settings $settings ) {
    }

    #[Hook( 'pre_get_posts' )]
    public function apply( WP_Query $query ): void {
        if ( is_admin() || ! $query->is_main_query() ) {
            return;
        }

        // The query's own conditionals, not the globals: on this hook $wp_query need not
        // be the query being built, and a REST or feed request would then be reordered.
        if ( ! $query->is_post_type_archive( KS_TEAM_POST_TYPE ) && ! $query->is_tax( KS_TEAM_TAXONOMY ) ) {
            return;
        }

        // A feed is an archive too, and posts_per_page there is posts_per_rss.
        if ( ! $query->is_feed() ) {
            $query->set( 'posts_per_page', $this->settings->perPage );
        }

        if ( ! $this->settings->frontOrder ) {
            return;
        }

        // Title tiebreak: menu_order is 0 until something is dragged, and MySQL returns
        // tied rows in any order — the same archive comes back shuffled.
        $query->set(
            'orderby',
            [
                'menu_order' => 'ASC',
                'title'      => 'ASC',
            ]
        );
    }
}
