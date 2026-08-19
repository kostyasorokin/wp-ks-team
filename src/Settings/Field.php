<?php
/**
 * One row of the settings screen.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Settings;

defined( 'ABSPATH' ) || exit;

final readonly class Field {

    public const SECTION_ADDRESSES = 'ksTeamAddresses';
    public const SECTION_NAMING    = 'ksTeamNaming';
    public const SECTION_ARCHIVE   = 'ksTeamArchive';
    public const SECTION_ADMIN     = 'ksTeamAdmin';

    public bool $changesUrls;

    /**
     * @param string    $option      Option name, which is also the input's id.
     * @param string    $section     One of the SECTION_* constants.
     * @param bool|null $changesUrls Overrides the kind's default when given.
     */
    public function __construct(
        public string $option,
        public string $label,
        public string $description,
        public string $section,
        public FieldKind $kind = FieldKind::Text,
        ?bool $changesUrls = null,
    ) {
        $this->changesUrls = $changesUrls ?? $kind->changesUrls();
    }

    public static function text( string $option, string $label, string $description, string $section, ?bool $changesUrls = null ): self {
        return new self( $option, $label, $description, $section, FieldKind::Text, $changesUrls );
    }

    public static function slug( string $option, string $label, string $description, string $section = self::SECTION_ADDRESSES, ?bool $changesUrls = null ): self {
        return new self( $option, $label, $description, $section, FieldKind::Slug, $changesUrls );
    }

    /** Pass changesUrls: true for a toggle that rewrites addresses. */
    public static function toggle( string $option, string $label, string $description, string $section, ?bool $changesUrls = null ): self {
        return new self( $option, $label, $description, $section, FieldKind::Toggle, $changesUrls );
    }

    public static function number( string $option, string $label, string $description, string $section, ?bool $changesUrls = null ): self {
        return new self( $option, $label, $description, $section, FieldKind::Number, $changesUrls );
    }
}
