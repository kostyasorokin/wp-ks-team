<?php
/**
 * Everyone on the team — the plugin's default.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

use KonstantinSorokin\Team\Settings\Settings;
use KonstantinSorokin\Team\Template\TemplateLoader;

defined( 'ABSPATH' ) || exit;

get_header();

$ksTeamSettings = new Settings();
$ksTeamSubtitle = $ksTeamSettings->archiveSubtitle;
?>

<div class="ks-team-archive">

    <header class="ks-team-archive__header">
        <h1 class="page-title"><?php echo esc_html( $ksTeamSettings->archiveTitle ); ?></h1>

        <?php if ( '' !== $ksTeamSubtitle ) : ?>
            <p class="ks-team-archive__lead"><?php echo esc_html( $ksTeamSubtitle ); ?></p>
        <?php endif; ?>
    </header>

    <?php if ( have_posts() ) : ?>

        <div class="ks-team-grid">
            <?php
            while ( have_posts() ) :
                the_post();

                TemplateLoader::partial( 'member-card.php', [ 'post_id' => (int) get_the_ID() ] );
            endwhile;
            ?>
        </div>

        <?php
        the_posts_pagination(
            [
                'mid_size'  => 2,
                'prev_text' => esc_html__( 'Previous', 'ks-team' ),
                'next_text' => esc_html__( 'Next', 'ks-team' ),
            ]
        );
        ?>

    <?php else : ?>

        <p class="ks-team-archive__empty"><?php esc_html_e( 'No team members yet.', 'ks-team' ); ?></p>

    <?php endif; ?>

</div>

<?php
get_footer();
