<?php
/**
 * A list of team members, anywhere a page wants one.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Front;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Helpers\Team;
use KonstantinSorokin\Team\Settings\Settings;
use KonstantinSorokin\Team\Template\TemplateLoader;
use WP_Query;

defined( 'ABSPATH' ) || exit;

final class Shortcode {

    public const TAG = 'ks_team';

    public const BLOCK = 'ks-team/team';

    /** Mirrored in blocks/team/block.json — both sides change together. */
    private const DEFAULTS = [
        'department' => '',
        'limit'      => 0,
        'columns'    => 3,
        'show'       => 'members',
    ];

    private const MAX_COLUMNS = 4;

    public function __construct( private readonly Settings $settings ) {
    }

    /** On `init`: register_block_type() needs the post type and the textdomain in place. */
    #[Hook( 'init' )]
    public function register(): void {
        add_shortcode( self::TAG, $this->render( ... ) );

        register_block_type(
            KS_TEAM_PATH . 'blocks/team',
            [ 'render_callback' => $this->renderBlock( ... ) ]
        );

        $handle = self::editorHandle();

        // block.json registers the editor script's translations with no path, so core
        // searches WP_LANG_DIR/plugins alone.
        wp_set_script_translations( $handle, 'ks-team', KS_TEAM_PATH . 'languages' );

        // KS_TEAM_TAXONOMY is redefinable, so editor.js reads it off this global.
        $data = wp_json_encode( [ 'taxonomy' => KS_TEAM_TAXONOMY ] );

        if ( is_string( $data ) ) {
            wp_add_inline_script( $handle, 'window.ksTeamBlock = ' . $data . ';', 'before' );
        }
    }

    /**
     * Shortcode callback.
     *
     * @param array<string, mixed>|string $atts The parser passes '', not [], for a bare tag.
     */
    public function render( array|string $atts = [] ): string {
        return $this->html( $atts, false );
    }

    /**
     * Block render_callback.
     *
     * @param array<string, mixed> $atts Defaults already filled in from block.json.
     */
    public function renderBlock( array $atts = [] ): string {
        return $this->html( $atts, true );
    }

    /** generate_block_asset_handle()'s: block name with `/` → `-`, plus the block.json field. */
    private static function editorHandle(): string {
        return str_replace( '/', '-', self::BLOCK ) . '-editor-script';
    }

    /**
     * @param array<string, mixed>|string $atts
     * @param bool                        $isBlock Draw the block wrapper rather than a plain one.
     */
    private function html( array|string $atts, bool $isBlock ): string {
        $atts = shortcode_atts( self::DEFAULTS, is_array( $atts ) ? $atts : [], self::TAG );

        $limit   = max( 0, (int) $atts['limit'] );
        $columns = min( self::MAX_COLUMNS, max( 1, (int) $atts['columns'] ) );

        // sanitize_title(), not sanitize_key(): non-English slugs are stored percent-encoded.
        $department = sanitize_title( (string) $atts['department'] );

        $cards = match ( (string) $atts['show'] ) {
            'departments' => $this->departmentCards( $limit ),
            default       => $this->memberCards( $department, $limit ),
        };

        if ( '' === $cards ) {
            return '';
        }

        // Registered on wp_enqueue_scripts; enqueuing later is still in time, the tag
        // simply prints in the footer.
        wp_enqueue_style( TemplateLoader::STYLE );

        $class = sprintf( 'ks-team-grid ks-team-grid--cols-%d', $columns );

        // A dynamic block gets no support classes for free: wide/full alignment is on the
        // element this callback returns or nowhere.
        $attributes = $isBlock
            ? get_block_wrapper_attributes( [ 'class' => $class ] )
            : sprintf( 'class="%s"', esc_attr( $class ) );

        return sprintf( '<div %s>%s</div>', $attributes, $cards );
    }

    /**
     * @param string $department Term slug, or '' for the whole team.
     * @param int    $limit      0 for all.
     */
    private function memberCards( string $department, int $limit ): string {
        $args = [
            'post_type'      => KS_TEAM_POST_TYPE,
            'posts_per_page' => $limit ?: -1,
            'no_found_rows'  => true,
        ];

        if ( $this->settings->frontOrder ) {
            // Title breaks the menu_order ties; see QueryOrder.
            $args['orderby'] = [
                'menu_order' => 'ASC',
                'title'      => 'ASC',
            ];
        } else {
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
        }

        if ( '' !== $department ) {
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- filtering by term is the point of this query.
            $args['tax_query'] = [
                [
                    'taxonomy' => KS_TEAM_TAXONOMY,
                    'field'    => 'slug',
                    'terms'    => $department,
                ],
            ];
        }

        $query = new WP_Query( $args );

        /** @var \WP_Post[] $members */
        $members = $query->posts;

        if ( [] === $members ) {
            return '';
        }

        ob_start();

        foreach ( $members as $member ) {
            // Not the_post(): a shortcode expands inside another loop, and moving the
            // global post would strand it. Hence the id.
            TemplateLoader::partial( 'member-card.php', [ 'post_id' => $member->ID ] );
        }

        return (string) ob_get_clean();
    }

    /**
     * @param int $limit 0 for all.
     */
    private function departmentCards( int $limit ): string {
        // Ordered by the helper, not by the query; see Helpers\Team::departments().
        $terms = Team::departments();

        if ( $limit > 0 ) {
            $terms = array_slice( $terms, 0, $limit );
        }

        if ( [] === $terms ) {
            return '';
        }

        ob_start();

        foreach ( $terms as $term ) {
            TemplateLoader::partial( 'department-card.php', [ 'term_id' => $term->term_id ] );
        }

        return (string) ob_get_clean();
    }
}
