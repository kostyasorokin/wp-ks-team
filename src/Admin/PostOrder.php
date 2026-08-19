<?php
/**
 * Drag ordering for the team list table.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Admin;

use KonstantinSorokin\Team\Attribute\Hook;
use WP_Post;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class PostOrder {

    private const ACTION = 'ksTeamReorderPosts';

    /** Script handle, and the window property the script reads its settings from. */
    private const HANDLE = 'ksTeamPostOrder';

    /** What the list table's "All" view holds: no trash, no autosaves. */
    private const STATUSES = [ 'publish', 'future', 'draft', 'pending', 'private' ];

    private bool $backfilled = false;

    #[Hook( 'pre_get_posts' )]
    public function orderAdminList( WP_Query $query ): void {
        if ( ! $this->enabled() || ! is_admin() || ! $query->is_main_query() ) {
            return;
        }

        $type = $query->get( 'post_type' );

        if ( ! is_string( $type ) || KS_TEAM_POST_TYPE !== $type ) {
            return;
        }

        if ( $query->get( 'orderby' ) ) {
            return;
        }

        // Drops are saved as absolute positions, so the 1..N sequence has to exist first.
        $this->backfillPositions();

        // Title breaks the tie: rows all still at menu_order 0 sort arbitrarily otherwise.
        $query->set(
            'orderby',
            [
                'menu_order' => 'ASC',
                'title'      => 'ASC',
            ]
        );
    }

    #[Hook( 'admin_enqueue_scripts' )]
    public function enqueueAssets( string $hook ): void {
        if ( ! $this->enabled() || 'edit.php' !== $hook ) {
            return;
        }

        $screen = get_current_screen();

        if ( ! $screen || KS_TEAM_POST_TYPE !== $screen->post_type ) {
            return;
        }

        if ( ! $this->isSortableScreen() || ! $this->userMayReorder() ) {
            return;
        }

        $relative = 'assets/admin-post-order.js';
        $path     = KS_TEAM_PATH . $relative;

        if ( ! file_exists( $path ) ) {
            return;
        }

        // orderAdminList() bails on sorted screens; nothing may be dragged unnumbered.
        $this->backfillPositions();

        wp_enqueue_script(
            self::HANDLE,
            KS_TEAM_URL . $relative,
            [ 'jquery', 'jquery-ui-sortable' ],
            (string) filemtime( $path ),
            true
        );

        wp_add_inline_script( self::HANDLE, $this->script(), 'before' );

        // Scoped to this post type: wp-admin is loaded on every screen.
        $type = esc_attr( KS_TEAM_POST_TYPE );

        wp_add_inline_style(
            'wp-admin',
            ".post-type-{$type} #the-list tr { cursor: move; } .post-type-{$type} #the-list tr:hover { background: #f6f7f7; }"
        );
    }

    /**
     * Persist the dropped order as absolute positions: page offset + row index + 1.
     *
     * Valid only on an unfiltered screen (isSortableScreen()) and against a
     * catalogue backfillPositions() has already numbered.
     */
    #[Hook( 'wp_ajax_' . self::ACTION )]
    public function ajaxReorder(): void {
        if ( ! $this->enabled() ) {
            wp_send_json_error( 'disabled', 403 );
        }

        check_ajax_referer( self::ACTION, 'nonce' );

        if ( ! $this->userMayReorder() ) {
            wp_send_json_error( 'forbidden', 403 );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_ajax_referer above.
        $order = isset( $_POST['order'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['order'] ) ) : [];
        $order = array_values( array_unique( array_filter( $order ) ) );

        if ( ! $order ) {
            wp_send_json_error( 'empty' );
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_ajax_referer above.
        $offset = isset( $_POST['offset'] ) ? absint( wp_unslash( $_POST['offset'] ) ) : 0;

        // The screen's own bound, re-derived here: isSortableScreen() reads $_GET and cannot
        // run in an AJAX request, so nothing else stops a posted offset from renumbering one
        // page of the list on top of another's positions.
        if ( $offset + count( $order ) > $this->countOrderable() ) {
            wp_send_json_error( 'bad-offset', 400 );
        }

        foreach ( $order as $postId ) {
            if ( KS_TEAM_POST_TYPE !== get_post_type( $postId ) || ! current_user_can( 'edit_post', $postId ) ) {
                wp_send_json_error( 'bad-post', 400 );
            }
        }

        $updated = 0;

        foreach ( $order as $index => $postId ) {
            $written = $this->writePosition( $postId, $offset + $index + 1 );

            if ( null === $written ) {
                wp_send_json_error( 'save-failed', 500 );
            }

            $updated += $written ? 1 : 0;
        }

        wp_send_json_success( [ 'updated' => $updated ] );
    }

    /** How many rows the ordered list holds — the ceiling a posted offset has to respect. */
    private function countOrderable(): int {
        $counts = wp_count_posts( KS_TEAM_POST_TYPE );
        $total  = 0;

        foreach ( self::STATUSES as $status ) {
            $total += (int) ( $counts->$status ?? 0 );
        }

        return $total;
    }

    /**
     * A new member goes to the end of the team, not the top of it.
     *
     * WordPress gives a fresh post menu_order 0 and listings sort menu_order ASC, so
     * without this every new member outranks everything dragged into place — and that
     * zero also makes backfillPositions() treat the team as unranked and renumber it.
     *
     * Priority 20, after the metaboxes, and only for a status the ordered list shows —
     * an auto-draft is not on the team yet.
     */
    #[Hook( 'save_post_' . KS_TEAM_POST_TYPE, 20, 2 )]
    public function positionNewMember( int $postId, WP_Post $post ): void {
        if ( 0 !== (int) $post->menu_order || ! in_array( $post->post_status, self::STATUSES, true ) ) {
            return;
        }

        $this->writePosition( $postId, $this->nextPosition() );
    }

    /** One past the highest position in use, or 1 for an empty team. */
    private function nextPosition(): int {
        $last = get_posts(
            [
                'post_type'     => KS_TEAM_POST_TYPE,
                'post_status'   => self::STATUSES,
                'numberposts'   => 1,
                'orderby'       => 'menu_order',
                'order'         => 'DESC',
                'fields'        => 'ids',
                'no_found_rows' => true,
            ]
        );

        return [] === $last ? 1 : (int) get_post_field( 'menu_order', $last[0] ) + 1;
    }

    /**
     * Number every member 1..N when any of them still sits at menu_order 0.
     *
     * Zero cannot be told apart from "never ordered", so one renumbers the lot,
     * in the order listings already show. Public: activation calls it.
     */
    public function backfillPositions(): void {
        if ( $this->backfilled ) {
            return;
        }

        $this->backfilled = true;

        $posts = get_posts(
            [
                'post_type'     => KS_TEAM_POST_TYPE,
                'post_status'   => self::STATUSES,
                'numberposts'   => -1,
                'orderby'       => [
                    'menu_order' => 'ASC',
                    'title'      => 'ASC',
                ],
                'no_found_rows' => true,
            ]
        );

        $unranked = false;

        foreach ( $posts as $post ) {
            if ( 0 === $post->menu_order ) {
                $unranked = true;

                break;
            }
        }

        if ( ! $unranked ) {
            return;
        }

        foreach ( array_values( $posts ) as $index => $post ) {
            $this->writePosition( $post->ID, $index + 1 );
        }
    }

    /**
     * Move one row's menu_order and nothing else.
     *
     * Not wp_update_post(): it re-saves post_content through kses, dropping raw
     * markup an editor may not write, and fires save_post for every row moved.
     *
     * @return bool|null True when written, false when already in position, null
     *                   when the write failed.
     */
    private function writePosition( int $postId, int $position ): ?bool {
        if ( (int) get_post_field( 'menu_order', $postId ) === $position ) {
            return false;
        }

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one column of one row, cache cleaned below; no API writes it without touching the post.
        $written = $wpdb->update( $wpdb->posts, [ 'menu_order' => $position ], [ 'ID' => $postId ] );

        if ( false === $written ) {
            return null;
        }

        clean_post_cache( $postId );

        return true;
    }

    /**
     * Where the rows on screen start in the sequence.
     *
     * Read off the list table's own query rather than the per-page option:
     * prepare_items() has already run by admin_enqueue_scripts, filters and
     * screen options included.
     */
    private function screenOffset(): int {
        $query = $GLOBALS['wp_query'] ?? null;

        if ( ! $query instanceof WP_Query ) {
            return 0;
        }

        $paged   = max( 1, (int) $query->get( 'paged' ) );
        $perPage = max( 0, (int) $query->get( 'posts_per_page' ) );

        return ( $paged - 1 ) * $perPage;
    }

    /**
     * Is this screen showing an unbroken run of the stored order?
     *
     * Page two is fine — the offset travels with the drop. A search, sort or
     * filter leaves holes, and rows numbered from the offset would then
     * overwrite positions belonging to rows the user was not shown.
     */
    private function isSortableScreen(): bool {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen state.
        foreach ( [ 'orderby', 's', 'm', 'author', ...$this->taxonomyFilters() ] as $filter ) {
            if ( ! empty( $_GET[ $filter ] ) ) {
                return false;
            }
        }

        if ( $this->hasGenericTaxonomyFilter() ) {
            return false;
        }

        return ! isset( $_GET['post_status'] ) || 'all' === $_GET['post_status'];
        // phpcs:enable
    }

    /**
     * Is the list table filtered through core's own ?taxonomy=&term= pair?
     *
     * Both are public query vars, so WP::parse_request files the rows by them
     * whatever the taxonomy's query_var is — a filtered view under none of the
     * names taxonomyFilters() collects, and the only one reaching a taxonomy
     * registered with query_var => false. No screen links to it today; a typed
     * or bookmarked URL still gets there.
     */
    private function hasGenericTaxonomyFilter(): bool {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen state.
        $taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( $_GET['taxonomy'] ) ) : '';

        return '' !== $taxonomy && in_array( $taxonomy, get_object_taxonomies( KS_TEAM_POST_TYPE ), true );
    }

    /**
     * The query vars a taxonomy filters this list table by.
     *
     * Read off the registry rather than named one by one: show_admin_column turns
     * every term into a link to its own filtered view, and a taxonomy attached to
     * the type later — by a site, by a filter — files rows the same way.
     *
     * @return list<string>
     */
    private function taxonomyFilters(): array {
        $vars = [];

        foreach ( get_object_taxonomies( KS_TEAM_POST_TYPE, 'objects' ) as $taxonomy ) {
            if ( is_string( $taxonomy->query_var ) && '' !== $taxonomy->query_var ) {
                $vars[] = $taxonomy->query_var;
            }
        }

        return $vars;
    }

    /**
     * Renumbers rows the user may not own, hence edit_others_posts. The type
     * registers no caps of its own, so these are core's site-wide ones; a site
     * narrows them by registering caps through ksTeamPostTypeArgs.
     */
    private function userMayReorder(): bool {
        $type = get_post_type_object( KS_TEAM_POST_TYPE );

        return $type
            && current_user_can( $type->cap->edit_others_posts )
            && current_user_can( $type->cap->edit_published_posts );
    }

    private function enabled(): bool {
        /**
         * Filters whether the plugin orders the team list table.
         *
         * @param bool $enabled Whether dragging is on.
         */
        return (bool) apply_filters( 'ksTeamPostOrderEnabled', true );
    }

    /** admin-post-order.js reads window.ksTeamPostOrder; this screen sends an offset and reloads on failure. */
    private function script(): string {
        $settings = [
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'action'   => self::ACTION,
            'nonce'    => wp_create_nonce( self::ACTION ),
            'idPrefix' => 'post-',
            'offset'   => $this->screenOffset(),
            'failed'   => __( 'The new order could not be saved. The list will be reloaded.', 'ks-team' ),
        ];

        return 'window.' . self::HANDLE . ' = ' . (string) wp_json_encode( $settings ) . ';';
    }
}
