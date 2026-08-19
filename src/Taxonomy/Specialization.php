<?php
/**
 * Taxonomy: specializations. Flat, unlike departments.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Taxonomy;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Settings\Settings;

defined( 'ABSPATH' ) || exit;

final class Specialization {

    /** A literal, not a redefinable constant: unlike departments, this taxonomy is new everywhere. */
    public const TAXONOMY = 'ks_team_specialization';

    public function __construct( private readonly Settings $settings ) {
    }

    /** Public because Plugin::activate() calls it by hand, where init never fires. */
    #[Hook( 'init' )]
    public function register(): void {
        $args = [
            'label'             => __( 'Specializations', 'ks-team' ),
            'labels'            => $this->labels(),
            'public'            => true,
            'hierarchical'      => false,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'rest_base'         => self::TAXONOMY,
            'query_var'         => true,
            'rewrite'           => [
                'slug'       => $this->settings->specializationSlug->value,
                'with_front' => false,
            ],
        ];

        /** @param array<string, mixed> $args Arguments passed to register_taxonomy(). */
        register_taxonomy(
            self::TAXONOMY,
            [ KS_TEAM_POST_TYPE ],
            (array) apply_filters( 'ksTeamSpecializationArgs', $args )
        );
    }

    /**
     * Translated whole, not composed from a setting: this taxonomy has no naming fields.
     *
     * @return array<string, string>
     */
    private function labels(): array {
        return [
            'name'                       => __( 'Specializations', 'ks-team' ),
            'singular_name'              => __( 'Specialization', 'ks-team' ),
            'menu_name'                  => __( 'Specializations', 'ks-team' ),
            'all_items'                  => __( 'All specializations', 'ks-team' ),
            'add_new_item'               => __( 'Add new specialization', 'ks-team' ),
            'edit_item'                  => __( 'Edit specialization', 'ks-team' ),
            'view_item'                  => __( 'View specialization', 'ks-team' ),
            'update_item'                => __( 'Update specialization', 'ks-team' ),
            'new_item_name'              => __( 'New specialization name', 'ks-team' ),
            'search_items'               => __( 'Search specializations', 'ks-team' ),
            'popular_items'              => __( 'Most used specializations', 'ks-team' ),
            'separate_items_with_commas' => __( 'Separate specializations with commas', 'ks-team' ),
            'add_or_remove_items'        => __( 'Add or remove specializations', 'ks-team' ),
            'choose_from_most_used'      => __( 'Choose from the most used specializations', 'ks-team' ),
            'not_found'                  => __( 'No specializations found', 'ks-team' ),
            'no_terms'                   => __( 'No specializations', 'ks-team' ),
            'items_list'                 => __( 'Specializations list', 'ks-team' ),
            'items_list_navigation'      => __( 'Specializations list navigation', 'ks-team' ),
            'back_to_items'              => __( '&larr; Go to specializations', 'ks-team' ),
        ];
    }
}
