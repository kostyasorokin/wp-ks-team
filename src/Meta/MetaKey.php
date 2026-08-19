<?php
/**
 * Meta keys owned by the plugin.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Meta;

defined( 'ABSPATH' ) || exit;

enum MetaKey: string {

    // Backing values are the stored keys; read them through key(), never ->value. The
    // team_* spellings predate the plugin — renaming one orphans every member row.
    case Role  = 'team_role';
    case Phone = 'team_phone';
    case Email = 'team_email';

    /** A repeater of ['label' => string, 'value' => string]. */
    case Details = 'ks_team_details';

    /** An attachment id from the media library, not a URL. */
    case File = 'ks_team_file';

    /** One line for the card, separate from the editor's full biography. */
    case Bio = 'team_bio';

    /** Whether the name links to the member's page; an absent row means no link. Does not hide the page. */
    case PageLink = 'team_page_link';

    /** Term meta. */
    case Order = 'teamOrder';

    /**
     * The KS_TEAM_META_* constant where wp-config.php defines one, else the backing
     * value. Must be defined before the first save.
     */
    public function key(): string {
        $constant = $this->constant();

        return defined( $constant ) ? (string) constant( $constant ) : $this->value;
    }

    /** Spelled out, not derived, so the constant names are greppable. */
    private function constant(): string {
        return match ( $this ) {
            self::Role => 'KS_TEAM_META_ROLE',
            self::Phone => 'KS_TEAM_META_PHONE',
            self::Email => 'KS_TEAM_META_EMAIL',
            self::Details => 'KS_TEAM_META_DETAILS',
            self::File => 'KS_TEAM_META_FILE',
            self::Bio => 'KS_TEAM_META_BIO',
            self::PageLink => 'KS_TEAM_META_PAGE_LINK',
            self::Order => 'KS_TEAM_META_ORDER',
        };
    }

    /** A match, not a property, so the strings reach the POT file as literal __() calls. */
    public function label(): string {
        return match ( $this ) {
            self::Role => __( 'Job title', 'ks-team' ),
            self::Phone => __( 'Phone', 'ks-team' ),
            self::Email => __( 'E-mail', 'ks-team' ),
            self::Details => __( 'Details', 'ks-team' ),
            self::File => __( 'File', 'ks-team' ),
            self::Bio => __( 'Short bio', 'ks-team' ),
            self::PageLink => __( 'Link the name to a personal page', 'ks-team' ),
            self::Order => __( 'Position', 'ks-team' ),
        };
    }

    public function postValue( int $postId ): mixed {
        return get_post_meta( $postId, $this->key(), true );
    }

    public function postString( int $postId ): string {
        return trim( (string) $this->postValue( $postId ) );
    }

    /**
     * Write the value, empty or not: a field left blank on purpose is a decision.
     *
     * wp_slash() here and below: update_*_meta() unslashes its input, so "O'Brien"
     * would lose a character on every save.
     */
    public function set( int $postId, mixed $value ): void {
        update_post_meta( $postId, $this->key(), wp_slash( $value ) );
    }

    /** Write, or delete when empty, so "who has a phone?" stays one meta query. */
    public function setOrDelete( int $postId, mixed $value ): void {
        $this->isEmpty( $value )
            ? delete_post_meta( $postId, $this->key() )
            : update_post_meta( $postId, $this->key(), wp_slash( $value ) );
    }

    public function termValue( int $termId ): mixed {
        return get_term_meta( $termId, $this->key(), true );
    }

    public function termString( int $termId ): string {
        return trim( (string) $this->termValue( $termId ) );
    }

    /**
     * A stored position, or PHP_INT_MAX where there is none — unranked sorts last.
     *
     * One implementation on purpose: a bare (int) cast turns '' into 0, which would rank
     * the same department first in the listings and last in the admin filter.
     */
    public function termPosition( int $termId ): int {
        $stored = $this->termString( $termId );

        return '' !== $stored ? (int) $stored : PHP_INT_MAX;
    }

    public function setTerm( int $termId, mixed $value ): void {
        update_term_meta( $termId, $this->key(), wp_slash( $value ) );
    }

    public function setTermOrDelete( int $termId, mixed $value ): void {
        $this->isEmpty( $value )
            ? delete_term_meta( $termId, $this->key() )
            : update_term_meta( $termId, $this->key(), wp_slash( $value ) );
    }

    /** Zero counts as a value: position 0 is the first. */
    private function isEmpty( mixed $value ): bool {
        return is_array( $value ) ? [] === $value : '' === trim( (string) $value );
    }
}
