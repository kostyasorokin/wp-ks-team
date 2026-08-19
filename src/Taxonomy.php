<?php
/**
 * Taxonomy: departments.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Settings\Settings;

defined( 'ABSPATH' ) || exit;

final class Taxonomy {

    public function __construct( private readonly Settings $settings ) {
    }

    /** Public because Plugin::activate() calls it by hand, where init never fires. */
    #[Hook( 'init' )]
    public function register(): void {
        $args = [
            'label'             => $this->settings->departmentPluralName,
            'labels'            => $this->labels(),
            'public'            => true,
            'hierarchical'      => true,
            'show_admin_column' => true,
            'show_in_rest'      => true,
            'rest_base'         => KS_TEAM_TAXONOMY,
            // The list-table filter submits under this name and WP_Query turns it
            // into a term filter unaided. Admin\DepartmentFilter reads it back.
            'query_var'         => true,
            'rewrite'           => [
                'slug'       => $this->settings->departmentSlug->value,
                'with_front' => false,
            ],
        ];

        /** @param array<string, mixed> $args Arguments passed to register_taxonomy(). */
        register_taxonomy(
            KS_TEAM_TAXONOMY,
            [ KS_TEAM_POST_TYPE ],
            (array) apply_filters( 'ksTeamTaxonomyArgs', $args )
        );
    }

    /**
     * See PostType::labels().
     *
     * @return array<string, string>
     */
    private function labels(): array {
        $singular = $this->settings->departmentSingularName;
        $plural   = $this->settings->departmentPluralName;

        return [
            'name'              => $plural,
            'singular_name'     => $singular,
            'menu_name'         => $plural,
            'all_items'         => sprintf(
                /* translators: %s: plural name of the department entity, e.g. "Departments". */
                __( 'All %s', 'ks-team' ),
                $plural
            ),
            'add_new_item'      => sprintf(
                /* translators: %s: singular name of the department entity, e.g. "Department". */
                __( 'Add new %s', 'ks-team' ),
                $singular
            ),
            'edit_item'         => sprintf(
                /* translators: %s: singular name of the department entity, e.g. "Department". */
                __( 'Edit %s', 'ks-team' ),
                $singular
            ),
            'view_item'         => sprintf(
                /* translators: %s: singular name of the department entity, e.g. "Department". */
                __( 'View %s', 'ks-team' ),
                $singular
            ),
            'update_item'       => sprintf(
                /* translators: %s: singular name of the department entity, e.g. "Department". */
                __( 'Update %s', 'ks-team' ),
                $singular
            ),
            'new_item_name'     => sprintf(
                /* translators: %s: singular name of the department entity, e.g. "Department". */
                __( 'New %s name', 'ks-team' ),
                $singular
            ),
            'parent_item'       => sprintf(
                /* translators: %s: singular name of the department entity, e.g. "Department". */
                __( 'Parent %s', 'ks-team' ),
                $singular
            ),
            'parent_item_colon' => sprintf(
                /* translators: %s: singular name of the department entity, e.g. "Department". */
                __( 'Parent %s:', 'ks-team' ),
                $singular
            ),
            'search_items'      => sprintf(
                /* translators: %s: plural name of the department entity, e.g. "Departments". */
                __( 'Search %s', 'ks-team' ),
                $plural
            ),
            'not_found'         => sprintf(
                /* translators: %s: plural name of the department entity, e.g. "Departments". */
                __( 'No %s found', 'ks-team' ),
                $plural
            ),
            'no_terms'          => sprintf(
                /* translators: %s: plural name of the department entity, e.g. "Departments". */
                __( 'No %s', 'ks-team' ),
                $plural
            ),
            'back_to_items'     => sprintf(
                /* translators: %s: plural name of the department entity, e.g. "Departments". */
                __( '&larr; Go to %s', 'ks-team' ),
                $plural
            ),
        ];
    }
}
