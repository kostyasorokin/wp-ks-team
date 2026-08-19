<?php
/**
 * One department in a list — the plugin's default card.
 *
 * Contract: $args['term_id'] (int, required). Nothing here reads the loop.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

defined( 'ABSPATH' ) || exit;

$ksTeamArgs = isset( $args ) && is_array( $args ) ? $args : [];
$ksTeamTerm = get_term( (int) ( $ksTeamArgs['term_id'] ?? 0 ), KS_TEAM_TAXONOMY );

if ( ! $ksTeamTerm instanceof WP_Term ) {
    return;
}

$ksTeamLink = get_term_link( $ksTeamTerm );

// A department archive with no rewrite rule has nothing to link to.
if ( is_wp_error( $ksTeamLink ) ) {
    return;
}

$ksTeamDescription = trim( $ksTeamTerm->description );
$ksTeamCount       = (int) $ksTeamTerm->count;
?>

<article class="ks-team-card ks-team-card--department" id="ks-team-department-<?php echo esc_attr( (string) $ksTeamTerm->term_id ); ?>">

    <h2 class="ks-team-card__title">
        <a class="ks-team-card__link" href="<?php echo esc_url( $ksTeamLink ); ?>">
            <?php echo esc_html( $ksTeamTerm->name ); ?>
        </a>
    </h2>

    <?php if ( '' !== $ksTeamDescription ) : ?>
        <div class="ks-team-card__excerpt"><?php echo wp_kses_post( $ksTeamDescription ); ?></div>
    <?php endif; ?>

    <?php if ( $ksTeamCount > 0 ) : ?>
        <p class="ks-team-card__count">
            <?php
            printf(
                /* translators: %s: number of team members in a department. */
                esc_html( _n( '%s member', '%s members', $ksTeamCount, 'ks-team' ) ),
                esc_html( number_format_i18n( $ksTeamCount ) )
            );
            ?>
        </p>
    <?php endif; ?>

</article>
