<?php
/**
 * Who a member is and how to reach them: role, contacts, bio, profiles, file.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Metabox;

use KonstantinSorokin\Team\Attribute\Hook;
use KonstantinSorokin\Team\Meta\MetaKey;
use KonstantinSorokin\Team\Meta\MetaRegistrar;
use KonstantinSorokin\Team\Meta\Social;
use KonstantinSorokin\Team\Settings\FieldGroup;
use KonstantinSorokin\Team\Settings\Settings;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class MemberMetabox extends Metabox {

    /** Shared by both member metaboxes, which always render on the same screen. */
    private const string STYLE = 'assets/admin-metabox.css';

    /** The media picker behind the file field. */
    private const string SCRIPT = 'assets/admin-file.js';

    private const string HANDLE = 'ks-team-file';

    /** One field name per network: teamSocial_telegram, teamSocial_website. */
    private const string SOCIAL_PREFIX = 'teamSocial_';

    public function __construct(
        private readonly Settings $settings,
    ) {
    }

    protected function id(): string {
        return 'ksTeamMember';
    }

    protected function title(): string {
        return __( 'Member details', 'ks-team' );
    }

    protected function context(): string {
        return 'side';
    }

    protected function priority(): string {
        return 'default';
    }

    /** The shared stylesheet, and the picker where the file group is shown. */
    #[Hook( 'admin_enqueue_scripts' )]
    public function enqueueAssets( string $hook ): void {
        if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
            return;
        }

        $screen = get_current_screen();

        if ( ! $screen || KS_TEAM_POST_TYPE !== $screen->post_type ) {
            return;
        }

        $path = KS_TEAM_PATH . self::STYLE;

        if ( file_exists( $path ) ) {
            wp_enqueue_style( 'ks-team-metabox', KS_TEAM_URL . self::STYLE, [], (string) filemtime( $path ) );
        }

        $this->enqueuePicker();
    }

    private function enqueuePicker(): void {
        $path = KS_TEAM_PATH . self::SCRIPT;

        if ( ! $this->settings->shows( FieldGroup::File ) || ! file_exists( $path ) ) {
            return;
        }

        wp_enqueue_media();

        wp_enqueue_script( self::HANDLE, KS_TEAM_URL . self::SCRIPT, [ 'media-editor' ], (string) filemtime( $path ), true );

        // Localised, not written into the script: the frame's strings must reach the POT file.
        wp_localize_script(
            self::HANDLE,
            'ksTeamFilePicker',
            [
                'title'  => MetaKey::File->label(),
                'button' => __( 'Use this file', 'ks-team' ),
                'empty'  => __( 'No file chosen', 'ks-team' ),
            ]
        );
    }

    protected function fields( WP_Post $post ): void {
        $this->textField(
            'teamRole',
            MetaKey::Role->label(),
            MetaKey::Role->postString( $post->ID ),
            [ 'placeholder' => __( 'Attorney', 'ks-team' ) ]
        );

        if ( $this->settings->shows( FieldGroup::Contacts ) ) {
            $this->textField(
                'teamPhone',
                MetaKey::Phone->label(),
                MetaKey::Phone->postString( $post->ID ),
                [ 'type' => 'tel' ]
            );

            $this->textField(
                'teamEmail',
                MetaKey::Email->label(),
                MetaKey::Email->postString( $post->ID ),
                [ 'type' => 'email' ]
            );
        }

        $this->bioField( $post );

        if ( $this->settings->shows( FieldGroup::Socials ) ) {
            $this->socialFields( $post );
        }

        if ( $this->settings->shows( FieldGroup::File ) ) {
            $this->fileField( $post );
        }

        $this->pageLinkField( $post );
    }

    /**
     * Field names are literals, not MetaKey::key(): a site may remap a stored key.
     *
     * A group the screen did not draw is a group the browser did not post — writing it
     * anyway would delete a stored phone the moment somebody unticks Contacts.
     */
    protected function persist( int $postId ): void {
        MetaKey::Role->setOrDelete( $postId, $this->postedText( 'teamRole' ) );

        // A textarea to type in, one line to store: postedText() folds the line breaks.
        MetaKey::Bio->setOrDelete( $postId, $this->postedText( 'teamBio' ) );

        // An unticked box posts nothing: sanitizeFlag() gives '', setOrDelete() drops the row.
        MetaKey::PageLink->setOrDelete( $postId, MetaRegistrar::sanitizeFlag( $this->postedText( 'teamPageLink' ) ) );

        if ( $this->settings->shows( FieldGroup::Contacts ) ) {
            MetaKey::Phone->setOrDelete( $postId, $this->postedText( 'teamPhone' ) );

            // sanitize_email refuses rather than repairs: a typo empties the field.
            MetaKey::Email->setOrDelete( $postId, sanitize_email( $this->postedText( 'teamEmail' ) ) );
        }

        if ( $this->settings->shows( FieldGroup::Socials ) ) {
            $this->persistSocials( $postId );
        }

        if ( $this->settings->shows( FieldGroup::File ) ) {
            $this->persistFile( $postId );
        }
    }

    /** One input per network, from Meta\Social::networks(). */
    private function socialFields( WP_Post $post ): void {
        $this->groupHeading( FieldGroup::Socials->label() );

        foreach ( Social::networks() as $network => $definition ) {
            $this->textField(
                self::SOCIAL_PREFIX . $network,
                $definition['label'],
                Social::url( $post->ID, $network ),
                [
                    'type'        => 'url',
                    'inputmode'   => 'url',
                    'placeholder' => $definition['placeholder'],
                ]
            );
        }
    }

    /** Not MetaKey: these keys are a list, not enum cases. wp_slash() because update_post_meta() unslashes. */
    private function persistSocials( int $postId ): void {
        foreach ( array_keys( Social::networks() ) as $network ) {
            $url = $this->postedUrl( self::SOCIAL_PREFIX . $network );
            $key = Social::key( $network );

            // Deleted rather than stored empty, so "who has a Telegram?" stays one meta query.
            '' === $url
                ? delete_post_meta( $postId, $key )
                : update_post_meta( $postId, $key, wp_slash( $url ) );
        }
    }

    private function fileField( WP_Post $post ): void {
        // The id goes into the input whether or not this user may open the file, so that
        // their save posts it back rather than clearing it; only the name and the link are
        // withheld. A stored id that is no attachment drops to 0 — that answer is the same
        // for every user, so letting the save tidy the row away costs nobody their file.
        $stored     = absint( MetaKey::File->postValue( $post->ID ) );
        $attachment = self::isAttachment( $stored ) ? $stored : 0;
        $readable   = self::readableAttachment( $attachment );
        $url        = $readable ? wp_get_attachment_url( $attachment ) : false;
        $name       = $readable ? get_the_title( $attachment ) : '';

        $this->groupHeading( MetaKey::File->label() );
        ?>
        <div class="ks-team-file" data-ks-file="field">
            <p class="ks-team-file__chosen" data-ks-file="name">
                <?php if ( is_string( $url ) && '' !== $url ) : ?>
                    <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $name ); ?></a>
                <?php elseif ( $attachment > 0 ) : ?>
                    <?php esc_html_e( 'A file is set that you may not open. Saving keeps it as it is; Remove clears it.', 'ks-team' ); ?>
                <?php else : ?>
                    <?php esc_html_e( 'No file chosen', 'ks-team' ); ?>
                <?php endif; ?>
            </p>

            <input type="hidden" id="teamFile" name="teamFile" value="<?php echo esc_attr( (string) $attachment ); ?>" data-ks-file="input">

            <button type="button" class="button" data-ks-file="select"><?php esc_html_e( 'Select file', 'ks-team' ); ?></button>
            <button type="button" class="button-link ks-team-file__remove" data-ks-file="remove"<?php echo $attachment > 0 ? '' : ' style="display:none"'; ?>>
                <?php esc_html_e( 'Remove', 'ks-team' ); ?>
            </button>

            <p class="description">
                <?php esc_html_e( 'One file to offer on the member page — a CV, a vCard. It comes from the media library, and anything uploaded there is public.', 'ks-team' ); ?>
            </p>
        </div>
        <?php
    }

    /**
     * Three answers, kept apart rather than folded into 0.
     *
     * A posted 0 is a picker the editor emptied, and clears the row. A readable attachment
     * is stored. Anything else — a page id, or a file this user may not read — is no answer
     * they gave, so the stored row stands: collapsing that into "cleared" deletes a CV
     * somebody else uploaded, silently, on a save about something else.
     */
    private function persistFile( int $postId ): void {
        $attachment = absint( $this->postedText( 'teamFile' ) );

        if ( $attachment > 0 && ! self::readableAttachment( $attachment ) ) {
            return;
        }

        MetaKey::File->setOrDelete( $postId, $attachment > 0 ? $attachment : '' );
    }

    /** Any attachment type, but an attachment: a page id would be offered as a download and 404. */
    private static function isAttachment( int $id ): bool {
        return $id > 0 && 'attachment' === get_post_type( $id );
    }

    /**
     * Whether this user may be shown that file, and store its id.
     *
     * The field is a plain id, so without the capability check counting upwards through it
     * reports back the filename and title of every file in the library, media modal or no
     * media modal. On save the same check refuses the id instead of writing it.
     */
    private static function readableAttachment( int $id ): bool {
        return self::isAttachment( $id ) && current_user_can( 'read_post', $id );
    }

    private function bioField( WP_Post $post ): void {
        printf(
            '<p class="post-attributes-label-wrapper"><label class="post-attributes-label" for="teamBio">%s</label></p>'
            . '<textarea id="teamBio" name="teamBio" rows="3" class="widefat ks-team-bio">%s</textarea>'
            . '<p class="description">%s</p>',
            esc_html( MetaKey::Bio->label() ),
            esc_textarea( MetaKey::Bio->postString( $post->ID ) ),
            esc_html__( 'The line a card shows under the name. The editor below is the full biography, and appears on the member page.', 'ks-team' )
        );
    }

    private function pageLinkField( WP_Post $post ): void {
        printf(
            '<p><label for="teamPageLink">'
            . '<input type="checkbox" id="teamPageLink" name="teamPageLink" value="1"%s> %s</label></p>'
            . '<p class="description">%s</p>',
            // Through the sanitiser, so the box is ticked exactly when templates treat it as ticked.
            checked( '1' === MetaRegistrar::sanitizeFlag( MetaKey::PageLink->postValue( $post->ID ) ), true, false ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- checked() escapes its own attribute.
            esc_html( MetaKey::PageLink->label() ),
            esc_html__( 'Off, the name is printed as plain text wherever this member is listed. The page itself is left alone — it stays at its address.', 'ks-team' )
        );
    }

    /**
     * One submitted address. Not postedText(): sanitize_text_field() strips percent-encoded
     * octets, so a pasted https://facebook.com/%D0%9E%D0%BB%D0%B5%D0%B3 would end at the site root.
     */
    private function postedUrl( string $field ): string {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in save().
        if ( ! isset( $_POST[ $field ] ) ) {
            return '';
        }

        // phpcs:ignore WordPress.Security -- verified in save(); escaped below.
        $value = wp_unslash( $_POST[ $field ] );

        return is_scalar( $value ) ? esc_url_raw( trim( (string) $value ) ) : '';
    }

    private function groupHeading( string $label ): void {
        printf( '<p class="ks-team-group"><strong>%s</strong></p>', esc_html( $label ) );
    }

    /** @param array<string, string> $attrs Attributes, overriding the defaults. */
    private function textField( string $name, string $label, string $value, array $attrs = [] ): void {
        $attrs = [
            'type'  => 'text',
            'id'    => $name,
            'name'  => $name,
            'class' => 'widefat',
            'value' => $value,
            ...$attrs,
        ];

        $markup = '';

        foreach ( $attrs as $attr => $content ) {
            $markup .= sprintf( ' %s="%s"', esc_attr( $attr ), esc_attr( $content ) );
        }

        printf(
            '<p class="post-attributes-label-wrapper"><label class="post-attributes-label" for="%s">%s</label></p><input%s>',
            esc_attr( $name ),
            esc_html( $label ),
            $markup // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from esc_attr() above.
        );
    }
}
