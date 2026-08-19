<?php
/**
 * What a search engine reads off a single team member.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Front;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Meta\MetaKey;
use KonstantinSorokin\Team\Meta\Social;

defined( 'ABSPATH' ) || exit;

final class Schema {

    #[Hook( 'wp_head' )]
    public function print(): void {
        if ( ! is_singular( KS_TEAM_POST_TYPE ) ) {
            return;
        }

        $postId = get_queried_object_id();

        // wp_head runs long before the_content() puts up the password form, and this graph
        // carries the phone, the e-mail and the bio the form is there to withhold.
        if ( post_password_required( $postId ) ) {
            return;
        }

        /**
         * Filters whether to print structured data. Turn off when an SEO plugin already
         * marks up this person: two Person graphs on one URL are worse than none.
         *
         * @param bool $enabled
         * @param int  $postId  Team member post id.
         */
        if ( ! apply_filters( 'ksTeamSchemaEnabled', true, $postId ) ) {
            return;
        }

        /**
         * Filters the finished graph. Return [] to print nothing.
         *
         * @param array<string, mixed> $data
         * @param int                  $postId Team member post id.
         */
        $data = (array) apply_filters( 'ksTeamSchemaData', $this->personGraph( $postId ), $postId );

        if ( [] === $data ) {
            return;
        }

        // HEX_TAG/HEX_AMP are load-bearing: text() decodes entities, so a job title holding
        // "&lt;script&gt;" would otherwise close this element early.
        $json = wp_json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP
        );

        if ( ! is_string( $json ) ) {
            return;
        }

        // Through core, not echo: a CSP nonce reaches this tag via wp_inline_script_attributes.
        wp_print_inline_script_tag( $json, [ 'type' => 'application/ld+json' ] );
    }

    /**
     * @return array<string, mixed>
     */
    private function personGraph( int $postId ): array {
        $data = [
            '@context' => 'https://schema.org',
            '@type'    => 'Person',
            'name'     => $this->text( get_the_title( $postId ) ),
        ];

        $role = $this->text( MetaKey::Role->postString( $postId ) );

        if ( '' !== $role ) {
            $data['jobTitle'] = $role;
        }

        // The card line, not the editor's biography: the long text is the page itself.
        $bio = $this->text( MetaKey::Bio->postString( $postId ) );

        if ( '' !== $bio ) {
            $data['description'] = $bio;
        }

        $image = $this->imageUrl( $postId );

        if ( '' !== $image ) {
            $data['image'] = $image;
        }

        $data['url'] = (string) get_permalink( $postId );

        $phone = MetaKey::Phone->postString( $postId );

        if ( '' !== $phone ) {
            $data['telephone'] = $phone;
        }

        $email = MetaKey::Email->postString( $postId );

        // Validated, not trusted: one malformed address invalidates the whole graph.
        if ( is_email( $email ) ) {
            $data['email'] = $email;
        }

        $profiles = $this->profileUrls( $postId );

        if ( [] !== $profiles ) {
            $data['sameAs'] = $profiles;
        }

        $data['worksFor'] = [
            '@type' => 'Organization',
            'name'  => $this->text( get_bloginfo( 'name' ) ),
            'url'   => home_url( '/' ),
        ];

        return $data;
    }

    /**
     * The social profiles as sameAs.
     *
     * @return array<int, string>
     */
    private function profileUrls( int $postId ): array {
        $urls = [];

        foreach ( Social::all( $postId ) as $row ) {
            $url = esc_url_raw( trim( $row['url'] ) );

            if ( '' === $url ) {
                continue;
            }

            $urls[] = $url;
        }

        // Reindexed: a gap in the keys would encode as a JSON object, not an array.
        return array_values( array_unique( $urls ) );
    }

    private function imageUrl( int $postId ): string {
        $imageId = (int) get_post_thumbnail_id( $postId );

        if ( $imageId <= 0 ) {
            return '';
        }

        $url = wp_get_attachment_image_url( $imageId, 'full' );

        return is_string( $url ) ? $url : '';
    }

    /** "Head of R&amp;D" must not reach Google as typed. */
    private function text( string $raw ): string {
        return trim( html_entity_decode( wp_strip_all_tags( $raw ), ENT_QUOTES, 'UTF-8' ) );
    }
}
