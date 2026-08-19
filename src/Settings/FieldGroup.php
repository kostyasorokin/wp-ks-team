<?php
/**
 * The groups of member fields a site can show or hide.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Visibility only: hiding a group hides its inputs, nothing stored is deleted, and
 * ticking it back on brings the filled-in values with it.
 *
 * Backing values are stored in ksTeamFields — rename one and every site reading it
 * loses that group at the next save.
 */
enum FieldGroup: string {

    /** Phone and e-mail. */
    case Contacts = 'contacts';

    /** One address per network — see Meta\Social. */
    case Socials = 'socials';

    /** The label/value repeater. */
    case Details = 'details';

    /** An attachment from the media library. */
    case File = 'file';

    /** The flat specializations taxonomy. */
    case Specializations = 'specializations';

    /** A match, not a property, so the strings reach the POT file as literal __() calls. */
    public function label(): string {
        return match ( $this ) {
            self::Contacts        => __( 'Contacts', 'ks-team' ),
            self::Socials         => __( 'Profiles', 'ks-team' ),
            self::Details         => __( 'Details', 'ks-team' ),
            self::File            => __( 'File', 'ks-team' ),
            self::Specializations => __( 'Specializations', 'ks-team' ),
        };
    }

    /**
     * What a site that has never opened the settings screen shows: all of them.
     *
     * @return list<self>
     */
    public static function defaults(): array {
        return self::cases();
    }

    /** The defaults as the option stores them; Settings::DEFAULTS spells the same string out. */
    public static function defaultList(): string {
        return implode( ',', array_map( static fn( self $group ): string => $group->value, self::defaults() ) );
    }
}
