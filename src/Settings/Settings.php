<?php
/**
 * Stored settings, as typed properties.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Settings;

defined( 'ABSPATH' ) || exit;

final class Settings {

    /**
     * Option name => default.
     *
     * Slugs, wording and presentation only. The post type and taxonomy names are
     * constants, not settings: posts.post_type and term_taxonomy.taxonomy are
     * filed against them, and changing one orphans the content.
     *
     * Empty naming defaults mean "use the translated word".
     */
    public const DEFAULTS = [
        'ksTeamMemberPages'            => '1',
        'ksTeamMemberSlug'             => 'team-members',
        'ksTeamArchiveSlug'            => 'team-members',
        'ksTeamDepartmentSlug'         => 'team-department',
        'ksTeamSpecializationSlug'     => 'specialization',
        'ksTeamPreviousMemberSlugs'    => '',

        // Spelled out because a const expression cannot call FieldGroup::defaultList();
        // a test holds the two together.
        'ksTeamFields'                 => 'contacts,socials,details,file,specializations',
        'ksTeamSingularName'           => '',
        'ksTeamPluralName'             => '',
        'ksTeamDepartmentSingularName' => '',
        'ksTeamDepartmentPluralName'   => '',
        'ksTeamArchiveTitle'           => '',
        'ksTeamArchiveSubtitle'        => '',
        'ksTeamPerPage'                => '12',
        'ksTeamFrontOrder'             => '1',
        'ksTeamMenuIcon'               => 'dashicons-groups',
    ];

    /**
     * Whether members have public pages at all — off, the post type is registered
     * without any of them and the admin screens stay as they are; see PostType.
     *
     * Whether one member's name links to theirs is a second, per-member decision:
     * Helpers\Team::hasPage() is where the two meet.
     */
    public bool $memberPages {
        get => $this->flag( 'ksTeamMemberPages' );
    }

    /** The slug in one member's URL: /<slug>/jane-doe/. */
    public Slug $memberSlug {
        get => $this->slug( 'ksTeamMemberSlug', 'team-members' );
    }

    /**
     * May be the same string as the member slug: rewrite rule order resolves the
     * overlap, so /team-members/ lists and /team-members/jane-doe/ opens one.
     */
    public Slug $archiveSlug {
        get => $this->slug( 'ksTeamArchiveSlug', 'team-members' );
    }

    /** The slug in a department archive's URL: /<slug>/litigation/. */
    public Slug $departmentSlug {
        get => $this->slug( 'ksTeamDepartmentSlug', 'team-department' );
    }

    /** The slug in a specialization archive's URL: /<slug>/family-law/. */
    public Slug $specializationSlug {
        get => $this->slug( 'ksTeamSpecializationSlug', 'specialization' );
    }

    /**
     * Member slugs this site has already published under, so an address still out
     * there can be answered. Written by the plugin, not by hand — hence no field.
     */
    public string $previousMemberSlugs {
        get => $this->get( 'ksTeamPreviousMemberSlugs' );
    }

    public string $singularName {
        get => $this->named( 'ksTeamSingularName', __( 'Team member', 'ks-team' ) );
    }

    public string $pluralName {
        get => $this->named( 'ksTeamPluralName', __( 'Team', 'ks-team' ) );
    }

    public string $departmentSingularName {
        get => $this->named( 'ksTeamDepartmentSingularName', __( 'Department', 'ks-team' ) );
    }

    public string $departmentPluralName {
        get => $this->named( 'ksTeamDepartmentPluralName', __( 'Departments', 'ks-team' ) );
    }

    /** Left blank, the archive is headed by whatever the entity is called. */
    public string $archiveTitle {
        get => $this->named( 'ksTeamArchiveTitle', $this->pluralName );
    }

    public string $archiveSubtitle {
        get => $this->get( 'ksTeamArchiveSubtitle' );
    }

    /** How many members a listing shows before it paginates. */
    public int $perPage {
        get {
            $stored = max( 1, (int) $this->get( 'ksTeamPerPage' ) );

            // Clamped again after the filter: WP_Query reads 0 as "no limit" on
            // some paths and as an empty page on others.
            return max( 1, (int) apply_filters( 'ksTeamPerPage', $stored ) );
        }
    }

    /** Order front-end listings by menu_order, which is what dragging writes. */
    public bool $frontOrder {
        get => $this->flag( 'ksTeamFrontOrder' );
    }

    /** A dashicons- class, or a data: URI, as register_post_type() takes it. */
    public string $menuIcon {
        get => $this->named( 'ksTeamMenuIcon', self::DEFAULTS['ksTeamMenuIcon'] );
    }

    /**
     * The field groups the editing screen draws, in the enum's order.
     *
     * An empty list is a real answer, not a missing option; unknown values in the
     * stored row are ignored rather than trusted.
     *
     * @return list<FieldGroup>
     */
    public function enabledFields(): array {
        $stored = array_map( trim( ... ), explode( ',', $this->get( 'ksTeamFields' ) ) );

        return array_values(
            array_filter(
                FieldGroup::cases(),
                static fn( FieldGroup $group ): bool => in_array( $group->value, $stored, true )
            )
        );
    }

    /** Whether the editing screen draws this group. Storage is unaffected either way. */
    public function shows( FieldGroup $group ): bool {
        return in_array( $group, $this->enabledFields(), true );
    }

    public function get( string $name, ?string $fallback = null ): string {
        $fallback ??= self::DEFAULTS[ $name ] ?? '';
        $value      = get_option( $name, $fallback );

        return is_string( $value ) ? $value : $fallback;
    }

    /** A stored value that no longer cleans falls back rather than dropping the URL. */
    private function slug( string $name, string $fallback ): Slug {
        return Slug::coerce( $this->get( $name ) )
            ?? Slug::coerce( self::DEFAULTS[ $name ] )
            ?? Slug::coerce( $fallback )
            ?? throw new \LogicException( 'The literal fallback slug failed to clean, which cannot happen.' );
    }

    /** A setting whose empty value means "use the wording the plugin ships". */
    private function named( string $name, string $fallback ): string {
        $value = trim( $this->get( $name ) );

        return '' !== $value ? $value : $fallback;
    }

    /** Stored as '1' or '0'; a raw 'on' that skipped the sanitiser still reads as on. */
    private function flag( string $name ): bool {
        $value = trim( $this->get( $name ) );

        return '' !== $value && '0' !== $value;
    }
}
