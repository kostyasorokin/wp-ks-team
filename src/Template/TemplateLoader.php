<?php
/**
 * Default templates, for a theme that has none of its own.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Template;

use KonstantinSorokin\Team\Attribute\Hook;

defined( 'ABSPATH' ) || exit;

final class TemplateLoader {

    /** Registered here, enqueued by resolve() and by the shortcode. */
    public const STYLE = 'ks-team-front';

    /**
     * Last resorts of the hierarchy: reaching one means the theme said nothing.
     *
     * @var string[]
     */
    private const GENERIC_ARCHIVE = [ 'archive.php', 'index.php' ];

    /** @var string[] */
    private const GENERIC_SINGLE = [ 'single.php', 'singular.php', 'index.php' ];

    /** @var string[] */
    private const GENERIC_TAXONOMY = [ 'taxonomy.php', 'archive.php', 'index.php' ];

    #[Hook( 'archive_template' )]
    public function archive( string $template ): string {
        return is_post_type_archive( KS_TEAM_POST_TYPE )
            ? $this->resolve( $template, self::GENERIC_ARCHIVE, 'archive-' . KS_TEAM_POST_TYPE . '.php', 'archive-member.php' )
            : $template;
    }

    #[Hook( 'single_template' )]
    public function single( string $template ): string {
        return is_singular( KS_TEAM_POST_TYPE )
            ? $this->resolve( $template, self::GENERIC_SINGLE, 'single-' . KS_TEAM_POST_TYPE . '.php', 'single-member.php' )
            : $template;
    }

    #[Hook( 'taxonomy_template' )]
    public function taxonomy( string $template ): string {
        return is_tax( KS_TEAM_TAXONOMY )
            ? $this->resolve( $template, self::GENERIC_TAXONOMY, 'taxonomy-' . KS_TEAM_TAXONOMY . '.php', 'taxonomy-department.php' )
            : $template;
    }

    #[Hook( 'wp_enqueue_scripts' )]
    public function registerStyles(): void {
        $relative = 'assets/front.css';
        $path     = KS_TEAM_PATH . $relative;

        wp_register_style(
            self::STYLE,
            KS_TEAM_URL . $relative,
            [],
            file_exists( $path ) ? (string) filemtime( $path ) : KS_TEAM_VERSION
        );
    }

    /**
     * The plugin's default, but only where nothing was written for this page. Block
     * themes are left alone: replacing template-canvas.php leaves get_header() with no
     * header.php, and the page is served as a fragment with no <head> and no wp_head().
     *
     * @param string   $template  Template core chose; '' when it found nothing at all.
     * @param string[] $generic   Basenames that mean core found nothing specific.
     * @param string   $themeFile File name a theme overrides this with.
     * @param string   $fallback  File name shipped in templates/.
     */
    private function resolve( string $template, array $generic, string $themeFile, string $fallback ): string {
        if ( wp_is_block_theme() ) {
            return $template;
        }

        if ( '' !== $template && ! in_array( basename( $template ), $generic, true ) ) {
            return $template;
        }

        $path = KS_TEAM_PATH . 'templates/' . $fallback;

        /**
         * @param string $path      Absolute path to the plugin's template.
         * @param string $themeFile File name a theme overrides this with.
         */
        $path = (string) apply_filters( 'ksTeamFallbackTemplate', $path, $themeFile );

        if ( ! is_readable( $path ) ) {
            return $template;
        }

        // From here, not the template: selection runs before wp_head, so it lands in <head>.
        wp_enqueue_style( self::STYLE );

        return $path;
    }

    /**
     * Render one part of a listing. A theme overrides it at ks-team/<name>.
     *
     * @param string              $name Part file name, e.g. member-card.php.
     * @param array<string,mixed> $args Made available to the part as $args.
     */
    public static function partial( string $name, array $args = [] ): void {
        $path = locate_template( [ 'ks-team/' . $name ] );

        if ( '' === $path ) {
            $path = KS_TEAM_PATH . 'templates/parts/' . $name;
        }

        if ( ! is_readable( $path ) ) {
            return;
        }

        // Not require_once: a listing renders this same file once per row.
        load_template( $path, false, $args );
    }
}
