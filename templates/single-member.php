<?php
/**
 * One member — the plugin's default.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

use KonstantinSorokin\Team\Helpers\Team;
use KonstantinSorokin\Team\Icons\SocialIcons;
use KonstantinSorokin\Team\Meta\MetaKey;

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
    the_post();

    $ksTeamId = (int) get_the_ID();

    // A protected member shows a name, a photo and core's password form, nothing else:
    // these fields live outside the_content(), so only this keeps them behind the password.
    $ksTeamLocked = post_password_required();

    $ksTeamRole        = $ksTeamLocked ? '' : MetaKey::Role->postString( $ksTeamId );
    $ksTeamBio         = $ksTeamLocked ? '' : MetaKey::Bio->postString( $ksTeamId );
    $ksTeamPhone       = $ksTeamLocked ? '' : MetaKey::Phone->postString( $ksTeamId );
    $ksTeamEmail       = $ksTeamLocked ? '' : MetaKey::Email->postString( $ksTeamId );
    $ksTeamSocials     = $ksTeamLocked ? [] : Team::socials( $ksTeamId );
    $ksTeamDetails     = $ksTeamLocked ? [] : Team::details( $ksTeamId );
    $ksTeamFileId      = $ksTeamLocked ? 0 : Team::fileId( $ksTeamId );
    $ksTeamFileUrl     = $ksTeamLocked ? '' : Team::fileUrl( $ksTeamId );
    $ksTeamSkills      = $ksTeamLocked ? [] : Team::specializations( $ksTeamId );
    $ksTeamDepartments = get_the_term_list( $ksTeamId, KS_TEAM_TAXONOMY, '', ', ', '' );

    // The attachment title, so two files on one page do not both read "Download".
    $ksTeamFileName = $ksTeamFileId > 0 ? trim( get_the_title( $ksTeamFileId ) ) : '';

    // tel: takes digits and a leading plus; "(067) 123-45-67" stays for the eye.
    $ksTeamTel = (string) preg_replace( '/[^\d+]/', '', $ksTeamPhone );
    ?>

    <article id="ks-team-member-<?php the_ID(); ?>" <?php post_class( 'ks-team-member' ); ?>>

        <header class="ks-team-member__header">

            <?php if ( has_post_thumbnail() ) : ?>
                <figure class="ks-team-member__photo"><?php the_post_thumbnail( 'large' ); ?></figure>
            <?php endif; ?>

            <h1 class="entry-title"><?php the_title(); ?></h1>

            <?php if ( '' !== $ksTeamRole ) : ?>
                <p class="ks-team-member__lead"><?php echo esc_html( $ksTeamRole ); ?></p>
            <?php endif; ?>

            <?php if ( '' !== $ksTeamBio ) : ?>
                <p class="ks-team-member__bio"><?php echo esc_html( $ksTeamBio ); ?></p>
            <?php endif; ?>

        </header>

        <div class="entry-content">
            <?php
            the_content();

            wp_link_pages(
                [
                    'before' => '<nav class="page-links">',
                    'after'  => '</nav>',
                ]
            );
            ?>
        </div>

        <?php if ( [] !== $ksTeamDetails ) : ?>
            <?php // A <div> between <dl> and its pairs is valid, and lets a row lay out as one. ?>
            <dl class="ks-team-details">
                <?php foreach ( $ksTeamDetails as $ksTeamDetail ) : ?>
                    <div class="ks-team-details__row">
                        <dt class="ks-team-details__label"><?php echo esc_html( $ksTeamDetail['label'] ); ?></dt>
                        <dd class="ks-team-details__value"><?php echo esc_html( $ksTeamDetail['value'] ); ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        <?php endif; ?>

        <?php if ( [] !== $ksTeamSkills ) : ?>
            <ul class="ks-team-member__specializations">
                <?php
                foreach ( $ksTeamSkills as $ksTeamSkill ) :
                    $ksTeamSkillLink = get_term_link( $ksTeamSkill );
                    ?>
                    <li class="ks-team-member__specialization">
                        <?php // A taxonomy registered without a rewrite rule has nothing to link to. ?>
                        <?php if ( is_string( $ksTeamSkillLink ) ) : ?>
                            <a href="<?php echo esc_url( $ksTeamSkillLink ); ?>"><?php echo esc_html( $ksTeamSkill->name ); ?></a>
                        <?php else : ?>
                            <?php echo esc_html( $ksTeamSkill->name ); ?>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ( '' !== $ksTeamFileUrl ) : ?>
            <p class="ks-team-member__file">
                <?php // download, not target: a CV or a vCard, not a page to read. ?>
                <a class="ks-team-member__file-link" href="<?php echo esc_url( $ksTeamFileUrl ); ?>" download>
                    <?php echo esc_html( '' !== $ksTeamFileName ? $ksTeamFileName : __( 'Download', 'ks-team' ) ); ?>
                </a>
            </p>
        <?php endif; ?>

        <?php if ( '' !== $ksTeamTel || '' !== $ksTeamEmail ) : ?>
            <div class="ks-team-member__contacts">

                <?php if ( '' !== $ksTeamTel ) : ?>
                    <p class="ks-team-member__contact">
                        <span class="ks-team-member__contact-label"><?php esc_html_e( 'Phone', 'ks-team' ); ?></span>
                        <a class="ks-team-member__contact-value" href="<?php echo esc_url( 'tel:' . $ksTeamTel, [ 'tel' ] ); ?>">
                            <?php echo esc_html( $ksTeamPhone ); ?>
                        </a>
                    </p>
                <?php endif; ?>

                <?php if ( '' !== $ksTeamEmail ) : ?>
                    <p class="ks-team-member__contact">
                        <span class="ks-team-member__contact-label"><?php esc_html_e( 'E-mail', 'ks-team' ); ?></span>
                        <a class="ks-team-member__contact-value" href="<?php echo esc_url( 'mailto:' . $ksTeamEmail ); ?>">
                            <?php echo esc_html( $ksTeamEmail ); ?>
                        </a>
                    </p>
                <?php endif; ?>

            </div>
        <?php endif; ?>

        <?php if ( [] !== $ksTeamSocials ) : ?>
            <ul class="ks-team-social">
                <?php foreach ( $ksTeamSocials as $ksTeamSocial ) : ?>
                    <li class="ks-team-social__item">
                        <?php // rel="me": these are the same person elsewhere, which is what sameAs says in the graph. ?>
                        <a class="ks-team-social__link" href="<?php echo esc_url( $ksTeamSocial['url'] ); ?>" rel="me">
                            <?php echo wp_kses( $ksTeamSocial['icon'], SocialIcons::allowedTags() ); ?>
                            <?php // The mark is aria-hidden, so the network is named here or nowhere. ?>
                            <span class="ks-team-social__label"><?php echo esc_html( $ksTeamSocial['label'] ); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ( is_string( $ksTeamDepartments ) && '' !== $ksTeamDepartments ) : ?>
            <footer class="ks-team-member__footer">
                <p class="ks-team-member__departments">
                    <?php echo $ksTeamDepartments; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_term_list() escapes names and links. ?>
                </p>
            </footer>
        <?php endif; ?>

    </article>

    <?php
endwhile;

get_footer();
