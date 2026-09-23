<?php
/**
 * Constants PHPStan cannot see, because the plugin defines them at load time.
 *
 * Values are irrelevant here — only the types matter. Loaded through
 * bootstrapFiles in phpstan.neon.
 *
 * The optional KS_TEAM_META_* overrides are deliberately absent: they are
 * undefined on a default installation, which is the state MetaKey::key() has to
 * analyse correctly.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

define( 'KS_TEAM_FILE', __FILE__ );
define( 'KS_TEAM_PATH', dirname( __DIR__ ) . '/' );
define( 'KS_TEAM_URL', 'https://example.com/wp-content/plugins/ks-team/' );
define( 'KS_TEAM_VERSION', '1.0.1' );
define( 'KS_TEAM_POST_TYPE', 'team' );
define( 'KS_TEAM_TAXONOMY', 'team_department' );
