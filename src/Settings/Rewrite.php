<?php
/**
 * Rewrite flush after a slug change, deferred to the next request: options.php
 * writes the new slug after init registered the post type under the old one.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Settings;

use KonstantinSorokin\Team\Attribute\Hook;

defined( 'ABSPATH' ) || exit;

final class Rewrite {

    /** Set when an address changes, cleared by the flush that answers it. */
    public const FLAG = 'ksTeamFlushNeeded';

    /** Priority 999: after the registrars, or the rule set comes out empty. */
    #[Hook( 'init', 999 )]
    public function flushWhenAsked(): void {
        if ( ! get_option( self::FLAG ) ) {
            return;
        }

        delete_option( self::FLAG );

        flush_rewrite_rules();
    }

    /** Note that the rules need rewriting. Called from SettingsScreen. */
    public function request(): void {
        update_option( self::FLAG, 1 );
    }
}
