<?php
/**
 * Drag ordering for the departments.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Admin;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Meta\MetaKey;
use WP_Term_Query;

defined( 'ABSPATH' ) || exit;

final class TermOrder {

    private const ACTION = 'ksTeamReorderTerms';

    /** Script handle, and the window property the script reads its settings from. */
    private const HANDLE = 'ksTeamTermOrder';

    private bool $backfilled = false;

    #[Hook( 'created_' . KS_TEAM_TAXONOMY )]
    public function assignPosition( int $termId ): void {
        if ( '' !== MetaKey::Order->termString( $termId ) ) {
            return;
        }

        MetaKey::Order->setTerm( $termId, $this->nextPosition() );
    }

    /**
     * Sort the departments screen by stored position.
     *
     * On pre_get_terms, not get_terms_args: WP_Term_Query builds ORDER BY
     * before it re-parses the meta query, so a meta_key added earlier never
     * reaches the JOIN and meta_value_num degrades silently to ordering by name.
     */
    #[Hook( 'pre_get_terms' )]
    public function orderAdminList( WP_Term_Query $query ): void {
        if ( ! $this->isOrderedScreen() ) {
            return;
        }

        $taxonomies = (array) ( $query->query_vars['taxonomy'] ?? [] );

        if ( [ KS_TEAM_TAXONOMY ] !== $taxonomies ) {
            return;
        }

        // Only the list table asks for term objects; leave this class's own id lookups alone.
        if ( 'all' !== ( $query->query_vars['fields'] ?? 'all' ) ) {
            return;
        }

        // Before the ordering: the join below drops every department without a
        // position, so a first visit to an unnumbered taxonomy would be empty.
        $this->backfillPositions();

        $query->query_vars['meta_key'] = MetaKey::Order->key(); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        $query->query_vars['orderby']  = 'meta_value_num';
        $query->query_vars['order']    = 'ASC';
        $query->query_vars['number']   = 0;

        // Re-parse so the meta_key reaches the JOIN; core's own re-parse lands
        // after ORDER BY is built.
        $query->meta_query->parse_query_vars( $query->query_vars );
    }

    #[Hook( 'admin_enqueue_scripts' )]
    public function enqueueAssets( string $hook ): void {
        if ( 'edit-tags.php' !== $hook || ! $this->isSortableScreen() || ! $this->userMayReorder() ) {
            return;
        }

        $relative = 'assets/admin-term-order.js';
        $path     = KS_TEAM_PATH . $relative;

        if ( ! file_exists( $path ) ) {
            return;
        }

        // orderAdminList() bails on sorted screens; nothing may be dragged over
        // a list that is missing rows.
        $this->backfillPositions();

        wp_enqueue_script(
            self::HANDLE,
            KS_TEAM_URL . $relative,
            [ 'jquery', 'jquery-ui-sortable' ],
            (string) filemtime( $path ),
            true
        );

        wp_add_inline_script( self::HANDLE, $this->script(), 'before' );

        // Scoped to this taxonomy: wp-admin is loaded on every screen.
        $taxonomy = esc_attr( KS_TEAM_TAXONOMY );

        wp_add_inline_style(
            'wp-admin',
            ".taxonomy-{$taxonomy} #the-list tr { cursor: move; } .taxonomy-{$taxonomy} #the-list tr:hover { background: #f6f7f7; }"
        );
    }

    /**
     * Persist the dropped order, 1-based.
     *
     * The dragged terms go back into the slots they held in the stored
     * sequence, not 1..N of their own, since the screen may be showing fewer
     * departments than exist.
     */
    #[Hook( 'wp_ajax_' . self::ACTION )]
    public function ajaxReorder(): void {
        check_ajax_referer( self::ACTION, 'nonce' );

        if ( ! $this->userMayReorder() ) {
            wp_send_json_error( 'forbidden', 403 );
        }

        // The screen's own condition, re-derived: isSortableScreen() reads $_GET and cannot
        // run here, and renumbering a tree by a flat list would flatten it.
        if ( ! $this->isFlat() ) {
            wp_send_json_error( 'not-flat', 400 );
        }

        // storedSequence() inner-joins the meta table, so without this an unnumbered department
        // is missing from it and every drag comes back as a 409 the user cannot act on.
        $this->backfillPositions();

        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- check_ajax_referer above.
        $order = isset( $_POST['order'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['order'] ) ) : [];
        $order = array_values( array_unique( array_filter( $order ) ) );

        if ( ! $order ) {
            wp_send_json_error( 'empty' );
        }

        foreach ( $order as $termId ) {
            $term = get_term( $termId, KS_TEAM_TAXONOMY );

            if ( ! $term || is_wp_error( $term ) ) {
                wp_send_json_error( 'bad-term', 400 );
            }
        }

        $all = $this->storedSequence();

        if ( ! $all ) {
            wp_send_json_error( 'empty-taxonomy' );
        }

        $slots = array_keys( array_intersect( $all, $order ) );

        // A term was created or deleted while the page sat open.
        if ( count( $slots ) !== count( $order ) ) {
            wp_send_json_error( 'stale-list', 409 );
        }

        foreach ( $slots as $i => $slot ) {
            $all[ $slot ] = $order[ $i ];
        }

        $updated = 0;

        foreach ( $all as $i => $termId ) {
            $position = $i + 1;

            if ( (int) MetaKey::Order->termString( $termId ) === $position ) {
                continue;
            }

            MetaKey::Order->setTerm( $termId, $position );
            ++$updated;
        }

        wp_send_json_success( [ 'updated' => $updated ] );
    }

    /**
     * Give a position to every department that has none.
     *
     * Ordered queries inner-join the meta table, so an unnumbered department is
     * absent rather than last. Appended in term_id order. Public: activation
     * calls it, so an adopting site is numbered before any listing runs.
     */
    public function backfillPositions(): void {
        if ( $this->backfilled ) {
            return;
        }

        $this->backfilled = true;

        $missing = get_terms(
            [
                'taxonomy'   => KS_TEAM_TAXONOMY,
                'hide_empty' => false,
                'fields'     => 'ids',
                'orderby'    => 'term_id',
                'order'      => 'ASC',
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                'meta_query' => [
                    [
                        'key'     => MetaKey::Order->key(),
                        'compare' => 'NOT EXISTS',
                    ],
                ],
            ]
        );

        if ( ! is_array( $missing ) || ! $missing ) {
            return;
        }

        $position = $this->nextPosition();

        foreach ( $missing as $termId ) {
            MetaKey::Order->setTerm( (int) $termId, $position );
            ++$position;
        }
    }

    /**
     * Every department, in stored order.
     *
     * @return int[]
     */
    private function storedSequence(): array {
        $terms = get_terms(
            [
                'taxonomy'   => KS_TEAM_TAXONOMY,
                'hide_empty' => false,
                'fields'     => 'ids',
                'meta_key'   => MetaKey::Order->key(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
                'orderby'    => 'meta_value_num',
                'order'      => 'ASC',
            ]
        );

        return is_array( $terms ) ? array_map( 'intval', $terms ) : [];
    }

    /** One past the highest position in use. */
    private function nextPosition(): int {
        $terms = get_terms(
            [
                'taxonomy'   => KS_TEAM_TAXONOMY,
                'hide_empty' => false,
                'fields'     => 'ids',
            ]
        );

        $max = 0;

        if ( is_array( $terms ) ) {
            foreach ( $terms as $termId ) {
                $max = max( $max, (int) MetaKey::Order->termString( (int) $termId ) );
            }
        }

        return $max + 1;
    }

    /**
     * Is this the departments screen, showing the stored order?
     *
     * ?paged is deliberately not excluded: the list table fetches the whole
     * taxonomy and slices it in PHP, so ordering page one only would leave
     * page two ordered by name and the pages would stop tiling one sequence.
     */
    private function isOrderedScreen(): bool {
        if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
            return false;
        }

        $screen = get_current_screen();

        if ( ! $screen || 'edit-tags' !== $screen->base || KS_TEAM_TAXONOMY !== $screen->taxonomy ) {
            return false;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen state.
        return empty( $_GET['orderby'] ) && empty( $_GET['s'] );
        // phpcs:enable
    }

    /**
     * May the rows on this screen be dragged?
     *
     * Page one only, where the rows on screen are the head of the sequence. Not
     * on a nested taxonomy: the position is one flat sequence while the list
     * table redraws children under their parents, so a drop would look like it
     * did nothing while the stored order moved. Ordering stays on either way.
     */
    private function isSortableScreen(): bool {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen state.
        return $this->isOrderedScreen() && empty( $_GET['paged'] ) && $this->isFlat();
    }

    /** Has anybody given a department a parent? */
    private function isFlat(): bool {
        $parents = get_terms(
            [
                'taxonomy'   => KS_TEAM_TAXONOMY,
                'hide_empty' => false,

                // Not 'all', which is what keeps this query out of orderAdminList().
                'fields'     => 'id=>parent',
            ]
        );

        return is_array( $parents ) && [] === array_filter( $parents );
    }

    /** Reordering renumbers every department, so the gate is the taxonomy's own edit_terms. */
    private function userMayReorder(): bool {
        $taxonomy = get_taxonomy( KS_TEAM_TAXONOMY );

        return $taxonomy && current_user_can( $taxonomy->cap->edit_terms );
    }

    /** admin-term-order.js reads window.ksTeamTermOrder; this screen rolls a rejected drag back instead of reloading. */
    private function script(): string {
        $settings = [
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'action'   => self::ACTION,
            'nonce'    => wp_create_nonce( self::ACTION ),
            'idPrefix' => 'tag-',
            'failed'   => __( 'The new order could not be saved. Reload the page and try again.', 'ks-team' ),
        ];

        return 'window.' . self::HANDLE . ' = ' . (string) wp_json_encode( $settings ) . ';';
    }
}
