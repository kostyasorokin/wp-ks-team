<?php
/**
 * What a settings field holds: decides how it is cleaned and drawn.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Settings;

defined( 'ABSPATH' ) || exit;

enum FieldKind {

    case Text;

    /** Part of a public URL: validated strictly, and saving asks for a flush. */
    case Slug;

    /** Stored as '1' or '0'. */
    case Toggle;

    case Number;

    /** Default only — Field carries its own flag, since a toggle can change URLs too. */
    public function changesUrls(): bool {
        return self::Slug === $this;
    }
}
