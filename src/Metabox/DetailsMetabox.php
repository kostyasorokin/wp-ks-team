<?php
/**
 * A repeater of label/value lines for a member: licence number, languages, education.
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
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class DetailsMetabox extends Metabox {

    private const string SCRIPT = 'assets/admin-details.js';

    /** One datalist for the screen; every row's label input points at this id. */
    private const string SUGGESTIONS = 'ksTeamDetailLabels';

    /** Ceiling on the repeater: every row is walked again on every public hit. */
    private const int MAX_ROWS = 50;

    protected function id(): string {
        return 'ksTeamDetails';
    }

    protected function title(): string {
        return MetaKey::Details->label();
    }

    protected function context(): string {
        return 'normal';
    }

    protected function priority(): string {
        return 'high';
    }

    /** The repeater's script; MemberMetabox enqueues the shared stylesheet on this screen. */
    #[Hook( 'admin_enqueue_scripts' )]
    public function enqueueAssets( string $hook ): void {
        if ( ! in_array( $hook, [ 'post.php', 'post-new.php' ], true ) ) {
            return;
        }

        $screen = get_current_screen();

        if ( ! $screen || KS_TEAM_POST_TYPE !== $screen->post_type ) {
            return;
        }

        $path = KS_TEAM_PATH . self::SCRIPT;

        if ( ! file_exists( $path ) ) {
            return;
        }

        wp_enqueue_script( 'ks-team-details', KS_TEAM_URL . self::SCRIPT, [], (string) filemtime( $path ), true );
    }

    protected function fields( WP_Post $post ): void {
        ?>
        <div class="ks-team-details">
            <p class="description">
                <?php esc_html_e( 'Facts worth listing on the member page: what the line is called on the left, what it says on the right. Both are plain text.', 'ks-team' ); ?>
            </p>

            <div class="ks-team-details__rows" data-repeater>
                <?php
                foreach ( $this->storedRows( $post->ID ) as $row ) {
                    $this->row( $row['label'], $row['value'] );
                }

                // Trailing blank pair: with JavaScript off, the box still gains a line per save.
                $this->row();
                ?>
            </div>

            <button type="button" class="button"
                    data-add><?php esc_html_e( '+ Add detail', 'ks-team' ); ?></button>

            <?php // The blank row the script clones, kept out of the form by <template>. ?>
            <template data-template><?php $this->row(); ?></template>

            <?php $this->suggestions(); ?>
        </div>
        <?php
    }

    /**
     * Sanitised here as well as in register_post_meta(): that callback runs inside
     * update_post_meta(), too late for setOrDelete() to see an all-blank form as empty.
     */
    protected function persist( int $postId ): void {
        MetaKey::Details->setOrDelete( $postId, MetaRegistrar::sanitizeDetails( $this->submittedRows() ) );
    }

    /** @return array<int, array{label: string, value: string}> */
    private function storedRows( int $postId ): array {
        $stored = MetaKey::Details->postValue( $postId );
        $rows   = [];

        foreach ( is_array( $stored ) ? $stored : [] as $row ) {
            if ( ! is_array( $row ) ) {
                continue;
            }

            $rows[] = [
                'label' => self::cell( $row['label'] ?? null ),
                'value' => self::cell( $row['value'] ?? null ),
            ];
        }

        return $rows;
    }

    /**
     * One stored half. is_scalar, not a bare cast: a row written by an import or by
     * WP-CLI can hold an array, and casting one warns and draws the field as "Array" —
     * which the next save would then store over the original.
     */
    private static function cell( mixed $value ): string {
        return is_scalar( $value ) ? (string) $value : '';
    }

    /**
     * Pair the two parallel columns by index; the longer one decides the row count.
     *
     * @return array<int, array{label: string, value: string}>
     */
    private function submittedRows(): array {
        $labels = $this->postedList( 'teamDetailLabel', self::MAX_ROWS );
        $values = $this->postedList( 'teamDetailValue', self::MAX_ROWS );
        $rows   = [];

        for ( $i = 0, $count = max( count( $labels ), count( $values ) ); $i < $count; $i++ ) {
            $rows[] = [
                'label' => $labels[ $i ] ?? '',
                'value' => $values[ $i ] ?? '',
            ];
        }

        return $rows;
    }

    private function row( string $label = '', string $value = '' ): void {
        ?>
        <div class="ks-team-details__row" data-row>
            <div class="ks-team-details__fields">
                <label class="ks-team-details__label">
                    <span><?php esc_html_e( 'Label', 'ks-team' ); ?></span>
                    <?php // autocomplete off, or the browser's own form history hides the datalist. ?>
                    <input type="text" name="teamDetailLabel[]" value="<?php echo esc_attr( $label ); ?>"
                            class="widefat" list="<?php echo esc_attr( self::SUGGESTIONS ); ?>"
                            autocomplete="off">
                </label>

                <label class="ks-team-details__label">
                    <span><?php esc_html_e( 'Value', 'ks-team' ); ?></span>
                    <input type="text" name="teamDetailValue[]" value="<?php echo esc_attr( $value ); ?>"
                            class="widefat">
                </label>
            </div>

            <div class="ks-team-details__tools">
                <button type="button" class="button-link" data-move="up"
                        aria-label="<?php esc_attr_e( 'Move up', 'ks-team' ); ?>">&uarr;
                </button>
                <button type="button" class="button-link" data-move="down"
                        aria-label="<?php esc_attr_e( 'Move down', 'ks-team' ); ?>">&darr;
                </button>
                <button type="button" class="button-link ks-team-details__remove" data-remove
                        aria-label="<?php esc_attr_e( 'Remove', 'ks-team' ); ?>">&times;
                </button>
            </div>
        </div>
        <?php
    }

    /** Suggestions, not a fixed set: any label a site types is stored as typed. */
    private function suggestions(): void {
        $labels = [
            __( 'Licence number', 'ks-team' ),
            __( 'Languages', 'ks-team' ),
            __( 'Years of practice', 'ks-team' ),
            __( 'Education', 'ks-team' ),
        ];

        printf( '<datalist id="%s">', esc_attr( self::SUGGESTIONS ) );

        foreach ( $labels as $label ) {
            printf( '<option value="%s"></option>', esc_attr( $label ) );
        }

        echo '</datalist>';
    }
}
