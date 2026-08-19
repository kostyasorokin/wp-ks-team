<?php
/**
 * Post type: team member.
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

final class PostType {

    public function __construct( private readonly Settings $settings ) {
    }

    /** Public because Plugin::activate() calls it by hand, where init never fires. */
    #[Hook( 'init' )]
    public function register(): void {
        // show_ui/show_in_menu/exclude_from_search are spelled out because register_post_type()
        // derives them from `public`: left to it, pages off would take the editing screens too,
        // and drop members from post_type => 'any' — hence from the term archives, which stay public.
        $pages = $this->settings->memberPages;

        $args = [
            'label'               => $this->settings->pluralName,
            'labels'              => $this->labels(),
            'public'              => $pages,
            'publicly_queryable'  => $pages,
            'exclude_from_search' => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'has_archive'         => $pages ? $this->settings->archiveSlug->value : false,
            'rewrite'             => $pages ? [
                'slug'       => $this->settings->memberSlug->value,
                // A site whose posts live under /blog/ must not drag members there.
                'with_front' => false,
            ] : false,
            'menu_icon'           => $this->settings->menuIcon,
            'menu_position'       => 23,
            // 'page-attributes' persists the menu_order that dragging writes; without
            // 'revisions' wp_save_post_revision() returns early and MetaRegistrar::reviseMeta()
            // never runs.
            'supports'            => [ 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions' ],
            // /wp/v2/team serves every published member to anonymous callers, so the route goes
            // with the pages. The trade is deliberate: members are then edited on the classic screen.
            'show_in_rest'        => $pages,
            'rest_base'           => KS_TEAM_POST_TYPE,
        ];

        /** @param array<string, mixed> $args Arguments passed to register_post_type(). */
        register_post_type( KS_TEAM_POST_TYPE, (array) apply_filters( 'ksTeamPostTypeArgs', $args ) );
    }

    /**
     * Composed from the naming settings, so a renamed entity reaches every label.
     *
     * @return array<string, string>
     */
    private function labels(): array {
        $singular = $this->settings->singularName;
        $plural   = $this->settings->pluralName;

        return [
            'name'               => $plural,
            'singular_name'      => $singular,
            'menu_name'          => $plural,
            'name_admin_bar'     => $singular,
            'all_items'          => sprintf(
                /* translators: %s: plural name of the entity, e.g. "Team". */
                __( 'All %s', 'ks-team' ),
                $plural
            ),
            'add_new'            => sprintf(
                /* translators: %s: singular name of the entity, e.g. "Team member". */
                __( 'Add %s', 'ks-team' ),
                $singular
            ),
            'add_new_item'       => sprintf(
                /* translators: %s: singular name of the entity, e.g. "Team member". */
                __( 'Add new %s', 'ks-team' ),
                $singular
            ),
            'edit_item'          => sprintf(
                /* translators: %s: singular name of the entity, e.g. "Team member". */
                __( 'Edit %s', 'ks-team' ),
                $singular
            ),
            'new_item'           => sprintf(
                /* translators: %s: singular name of the entity, e.g. "Team member". */
                __( 'New %s', 'ks-team' ),
                $singular
            ),
            'view_item'          => sprintf(
                /* translators: %s: singular name of the entity, e.g. "Team member". */
                __( 'View %s', 'ks-team' ),
                $singular
            ),
            'search_items'       => sprintf(
                /* translators: %s: plural name of the entity, e.g. "Team". */
                __( 'Search %s', 'ks-team' ),
                $plural
            ),
            'not_found'          => sprintf(
                /* translators: %s: plural name of the entity, e.g. "Team". */
                __( 'No %s found', 'ks-team' ),
                $plural
            ),
            'not_found_in_trash' => sprintf(
                /* translators: %s: plural name of the entity, e.g. "Team". */
                __( 'No %s found in Trash', 'ks-team' ),
                $plural
            ),
            'archives'           => sprintf(
                /* translators: %s: singular name of the entity, e.g. "Team member". */
                __( '%s archives', 'ks-team' ),
                $singular
            ),
            'attributes'         => sprintf(
                /* translators: %s: singular name of the entity, e.g. "Team member". */
                __( '%s attributes', 'ks-team' ),
                $singular
            ),
        ];
    }
}
