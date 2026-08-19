<?php
/**
 * Plugin Name: KS Team
 * Plugin URI:  https://github.com/kostyasorokin/wp-ks-team
 * Description: The people behind the site as a content type. Registers the team member post type and a hierarchical department to file members under, and adds what a member card needs — a job title, a short bio, contacts and profile links, plus drag ordering, a list shortcode and block, and Person JSON-LD.
 * Version:     1.0.0
 * Author:      Konstantin Sorokin
 * Author URI:  https://konstantinsorokin.com
 * License:     GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: ks-team
 * Domain Path: /languages/
 * Requires at least: 6.7
 * Requires PHP: 8.5
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const KS_TEAM_VERSION = '1.0.0';


define( 'KS_TEAM_FILE', __FILE__ );
define( 'KS_TEAM_PATH', plugin_dir_path( __FILE__ ) );
define( 'KS_TEAM_URL', plugin_dir_url( __FILE__ ) );

/** Every stored row is filed against these. Override before the first member exists, never after. */
defined( 'KS_TEAM_POST_TYPE' ) || define( 'KS_TEAM_POST_TYPE', 'team' );
defined( 'KS_TEAM_TAXONOMY' ) || define( 'KS_TEAM_TAXONOMY', 'team_department' );

/**
 * Show an admin notice instead of loading.
 *
 * A callable, not a string: translating out here runs before `init`, which WordPress
 * warns about and answers in English.
 *
 * @param callable(): string $problem Returns the sentence completing "KS Team …".
 */
function ksTeamHalt( callable $problem ): void {
    add_action(
        'admin_notices',
        static function () use ( $problem ) {
            if ( ! current_user_can( 'activate_plugins' ) ) {
                return;
            }

            printf(
                '<div class="notice notice-error"><p><strong>%s</strong> %s</p></div>',
                esc_html__( 'KS Team', 'ks-team' ),
                esc_html( call_user_func( $problem ) )
            );
        }
    );
}

/*
 * `Requires PHP` is enforced at install and activation only, so a server downgraded
 * under an active plugin would reach the 8.5-only syntax in src/ and fatal on it.
 * The requirement is not repeated here: it is read back from the header above, which
 * stays the single place it is declared. Composer's platform_check.php cannot do this
 * job — it prints its complaint and a 500 header before it throws, so catching the
 * throw leaves both behind — and is switched off in composer.json.
 */
$ksTeamRequiredPhp = get_file_data( __FILE__, [ 'php' => 'Requires PHP' ] )['php'];

if ( '' !== $ksTeamRequiredPhp && version_compare( phpversion(), $ksTeamRequiredPhp, '<' ) ) {
    ksTeamHalt(
        static function () use ( $ksTeamRequiredPhp ) {
            return sprintf(
                /* translators: 1: the PHP version the plugin needs, 2: the PHP version the server runs. */
                __( 'needs PHP %1$s or newer and has not loaded. This server runs PHP %2$s.', 'ks-team' ),
                $ksTeamRequiredPhp,
                phpversion()
            );
        }
    );

    return;
}

$ksTeamAutoload = __DIR__ . '/vendor/autoload.php';

/*
 * Belt and braces for a vendor/ that is present but broken — a half-finished deploy,
 * a truncated file: an admin notice beats taking the site down from here.
 */
if ( is_readable( $ksTeamAutoload ) ) {
    try {
        require_once $ksTeamAutoload;
    } catch ( \Throwable $e ) {
        ksTeamHalt(
            static function () use ( $e ) {
                return $e->getMessage();
            }
        );

        return;
    }
}

// Another plugin's vendor/ may have won the ClassLoader race, so check the class, not the file.
if ( ! class_exists( 'KonstantinSorokin\Team\Plugin' ) ) {
    ksTeamHalt(
        static function () {
            return __( 'could not load its classes. Run "composer install" in the plugin directory, or reinstall the plugin.', 'ks-team' );
        }
    );

    return;
}

KonstantinSorokin\Team\Plugin::boot();

register_activation_hook( __FILE__, array( 'KonstantinSorokin\Team\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'KonstantinSorokin\Team\Plugin', 'deactivate' ) );
