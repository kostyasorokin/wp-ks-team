<?php
/**
 * Service list. Each service declares its own hooks with #[Hook].
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team;

use KonstantinSorokin\Team\Admin\DepartmentFilter;
use KonstantinSorokin\Team\Admin\PostOrder;
use KonstantinSorokin\Team\Admin\TermOrder;
use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Front\QueryOrder;
use KonstantinSorokin\Team\Front\Schema;
use KonstantinSorokin\Team\Front\Shortcode;
use KonstantinSorokin\Team\Front\SlugRedirect;
use KonstantinSorokin\Team\Meta\MetaRegistrar;
use KonstantinSorokin\Team\Metabox\DetailsMetabox;
use KonstantinSorokin\Team\Metabox\MemberMetabox;
use KonstantinSorokin\Team\Settings\FieldGroup;
use KonstantinSorokin\Team\Settings\Rewrite;
use KonstantinSorokin\Team\Settings\Settings;
use KonstantinSorokin\Team\Settings\SettingsScreen;
use KonstantinSorokin\Team\Support\HookBinder;
use KonstantinSorokin\Team\Taxonomy\Specialization;
use KonstantinSorokin\Team\Template\TemplateLoader;
use WP_Site;
use WP_Textdomain_Registry;

defined( 'ABSPATH' ) || exit;

final class Plugin {

    public function __construct(
        private readonly Settings $settings,
    ) {
    }

    public static function boot(): void {
        $settings = new Settings();

        self::registerTranslations();

        array_map(
            HookBinder::bind( ... ),
            [
                new self( $settings ),
                new PostType( $settings ),
                new Taxonomy( $settings ),
                new Specialization( $settings ),
                new MetaRegistrar(),
                new SettingsScreen( $settings ),
                new Rewrite(),
                new DepartmentFilter(),
                new TermOrder(),
                new PostOrder(),
                new MemberMetabox( $settings ),

                // The base class registers whatever box exists, so hiding this group means not booting it.
                ...( $settings->shows( FieldGroup::Details ) ? [ new DetailsMetabox() ] : [] ),
                new TemplateLoader(),
                new SlugRedirect( $settings ),
                new QueryOrder( $settings ),
                new Schema(),
                new Shortcode( $settings ),
            ]
        );
    }


    /**
     * Hide the specializations inputs where the site unticked that field group.
     *
     * show_ui rather than remove_meta_box(): the block editor draws its taxonomy panel
     * from REST and never sees a removed box. Terms, archives and the route stay.
     *
     * @param array<string, mixed> $args Arguments Specialization is about to register with.
     *
     * @return array<string, mixed>
     */
    #[Hook( 'ksTeamSpecializationArgs' )]
    public function hideSpecializations( array $args ): array {
        return $this->settings->shows( FieldGroup::Specializations )
            ? $args
            : [
                ...$args,
                'show_ui'            => false,
                'show_in_quick_edit' => false,
                'show_admin_column'  => false,
            ];
    }

    /**
     * Tell WordPress where the bundled catalogues are.
     *
     * A plugin's Domain Path is registered by the per-site loader in wp-settings.php
     * alone: WordPress 6.7 has no such block, and 6.8+ skips network-activated and
     * must-use plugins. Unregistered, the just-in-time load finds no .mo and every
     * PHP-side string answers in English. Called rather than hooked — the registry
     * exists before any plugin loads, and nothing here has to wait.
     */
    private static function registerTranslations(): void {
        $registry = $GLOBALS['wp_textdomain_registry'] ?? null;

        if ( $registry instanceof WP_Textdomain_Registry ) {
            $registry->set_custom_path( 'ks-team', KS_TEAM_PATH . 'languages' );
        }
    }

    /**
     * WordPress fires this once, on whichever site served the request — including a
     * Network Activate, which means for one site out of the network. The rest are
     * visited here: options, terms and the rewrite rules are all per site.
     *
     * @param bool $networkWide Whether the plugin was activated for the whole network.
     */
    public static function activate( bool $networkWide = false ): void {
        if ( ! $networkWide || ! is_multisite() ) {
            self::prepareSite();

            flush_rewrite_rules();

            return;
        }

        $sites = get_sites(
            [
                'fields' => 'ids',
                'number' => 0,
            ]
        );

        foreach ( $sites as $siteId ) {
            switch_to_blog( (int) $siteId );

            self::prepareSite();

            // Not a flush: $wp_rewrite still holds the requesting site's permalink
            // structure, so the rules are left to the site itself — an empty row is
            // what makes WP_Rewrite derive them again on its next request.
            delete_option( 'rewrite_rules' );

            restore_current_blog();
        }
    }

    /**
     * A site added to the network after the activation. Core seeds it with an empty
     * rewrite_rules row, so the backfills are all that is left to run.
     */
    #[Hook( 'wp_initialize_site', 20 )]
    public function prepareCreatedSite( WP_Site $site ): void {
        // The option is_plugin_active_for_network() reads, without pulling in wp-admin.
        $networkPlugins = (array) get_site_option( 'active_sitewide_plugins', [] );

        if ( ! isset( $networkPlugins[ plugin_basename( KS_TEAM_FILE ) ] ) ) {
            return;
        }

        switch_to_blog( (int) $site->blog_id );

        self::prepareSite();

        restore_current_blog();
    }

    /**
     * `init` does not fire during activation, so the registrars are called by hand —
     * otherwise the flush writes a rule set with no member rules.
     *
     * Everything below reads and writes the current site: run it switched, per site.
     */
    private static function prepareSite(): void {
        $settings = new Settings();

        ( new PostType( $settings ) )->register();
        ( new Taxonomy( $settings ) )->register();

        // Registered here too, or every specialization archive 404s until the permalinks screen is opened.
        ( new Specialization( $settings ) )->register();

        // After the taxonomy: get_terms() answers nothing for an unregistered one. Terms
        // with no stored position are dropped by the ordering join, not sorted last.
        ( new TermOrder() )->backfillPositions();

        // Same for members: an adopting site has them all at menu_order 0, where the
        // first drag would renumber only its own page.
        ( new PostOrder() )->backfillPositions();
    }

    /**
     * The plugin is still loaded and still registered when this runs, so a flush on its own
     * would write the member and term rules straight back — and the addresses behind them
     * would then answer with the blog index until something else rewrote the set.
     */
    public static function deactivate(): void {
        unregister_taxonomy( KS_TEAM_TAXONOMY );
        unregister_taxonomy( Specialization::TAXONOMY );
        unregister_post_type( KS_TEAM_POST_TYPE );

        flush_rewrite_rules();
    }
}
