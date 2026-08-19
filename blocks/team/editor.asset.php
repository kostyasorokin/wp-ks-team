<?php
/**
 * What editor.js needs loaded before it runs.
 *
 * wp-scripts writes this file from the imports in a source bundle; there is no
 * bundle here, so it is written by hand. Without it WordPress registers the
 * editor script with no dependencies at all and the block silently fails to
 * appear, because `wp.blockEditor` is not there yet when the file runs.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

return [
    'dependencies' => [
        'wp-blocks',
        'wp-block-editor',
        'wp-components',

        // The department select reads terms out of the `core` store, which is
        // wp-core-data's; wp-data alone registers no store to read from.
        'wp-core-data',
        'wp-data',
        'wp-element',
        'wp-i18n',
        'wp-server-side-render',
    ],

    // Read by register_block_script_handle() during `init`, long after the
    // plugin's bootstrap defined this.
    'version'      => KS_TEAM_VERSION,
];
