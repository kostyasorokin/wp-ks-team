<?php
/**
 * Base metabox: registration, nonce and save guards. #[Hook] is inherited, so
 * subclasses register without repeating a line.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Metabox;

use KonstantinSorokin\Team\Attribute\Hook;
use WP_Post;

defined( 'ABSPATH' ) || exit;

abstract class Metabox {

    abstract protected function id(): string;

    abstract protected function title(): string;

    /** @return 'advanced'|'normal'|'side' */
    abstract protected function context(): string;

    /** @return 'core'|'default'|'high'|'low' */
    abstract protected function priority(): string;

    /** Print the fields. The nonce is already on the page. */
    abstract protected function fields( WP_Post $post ): void;

    /** Store the submitted values. Called only once every guard in save() has passed. */
    abstract protected function persist( int $postId ): void;

    #[Hook( 'add_meta_boxes' )]
    final public function register(): void {
        add_meta_box(
            $this->id(),
            $this->title(),
            $this->render( ... ),
            KS_TEAM_POST_TYPE,
            $this->context(),
            $this->priority()
        );
    }

    final public function render( WP_Post $post ): void {
        wp_nonce_field( $this->nonceAction(), $this->nonceName() );

        $this->fields( $post );
    }

    #[Hook( 'save_post_' . KS_TEAM_POST_TYPE, 10, 2 )]
    final public function save( int $postId, WP_Post $post ): void {
        if ( ! $this->isSignedRequest() ) {
            return;
        }

        // Belt and braces: the nonce above already keeps autosaves out — wp.autosave posts
        // neither field, and save_post_{$type} never fires with a revision id.
        if ( wp_is_post_autosave( $postId ) || wp_is_post_revision( $postId ) ) {
            return;
        }

        if ( ! current_user_can( 'edit_post', $postId ) ) {
            return;
        }

        $this->persist( $postId );
    }

    /**
     * An absent nonce means the form did not carry this metabox — quick edit,
     * REST, bulk action — not an empty submission. Leave those alone.
     */
    private function isSignedRequest(): bool {
        // phpcs:disable WordPress.Security.NonceVerification.Missing -- this method is the nonce check.
        if ( ! isset( $_POST[ $this->nonceName() ] ) ) {
            return false;
        }

        $nonce = sanitize_text_field( wp_unslash( $_POST[ $this->nonceName() ] ) );
        // phpcs:enable WordPress.Security.NonceVerification.Missing

        return (bool) wp_verify_nonce( $nonce, $this->nonceAction() );
    }

    protected function nonceName(): string {
        return $this->id() . 'Nonce';
    }

    protected function nonceAction(): string {
        return $this->id() . 'Save';
    }

    /** One submitted text field, cleaned. Reachable only from persist(). */
    final protected function postedText( string $field ): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in save().
        return isset( $_POST[ $field ] )
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in save().
            ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) )
            : '';
    }

    /**
     * One column of a repeater, cleaned and capped. Reachable only from persist().
     *
     * Single-line columns only: sanitize_text_field() folds line breaks.
     *
     * @return array<int, string>
     */
    final protected function postedList( string $field, int $max ): array {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in save().
        if ( ! isset( $_POST[ $field ] ) ) {
            return [];
        }

        return array_map(
            // is_scalar first: teamLinkUrl[0][x]=1 arrives as an array, and casting one stores "Array".
            static fn( mixed $value ): string => is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '',
            // phpcs:ignore WordPress.Security -- verified in save(); every value is cleaned above.
            array_slice( array_values( (array) wp_unslash( $_POST[ $field ] ) ), 0, $max )
        );
    }
}
