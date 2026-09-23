<?php
/**
 * A member profile when the theme has no single-team.php override.
 *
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

    // Keep fields outside the_content() behind the same password gate as core.
    $ksTeamLocked      = post_password_required();
    $ksTeamRole        = $ksTeamLocked ? '' : Team::role( $ksTeamId );
    $ksTeamBio         = $ksTeamLocked ? '' : Team::bio( $ksTeamId );
    $ksTeamPhone       = $ksTeamLocked ? '' : Team::phone( $ksTeamId );
    $ksTeamEmail       = $ksTeamLocked ? '' : Team::email( $ksTeamId );
    $ksTeamSocials     = $ksTeamLocked ? [] : Team::socials( $ksTeamId );
    $ksTeamDetails     = $ksTeamLocked ? [] : Team::details( $ksTeamId );
    $ksTeamFileId      = $ksTeamLocked ? 0 : Team::fileId( $ksTeamId );
    $ksTeamFileUrl     = $ksTeamLocked ? '' : Team::fileUrl( $ksTeamId );
    $ksTeamSkills      = $ksTeamLocked ? [] : Team::specializations( $ksTeamId );
    $ksTeamDepartments = $ksTeamLocked ? '' : get_the_term_list( $ksTeamId, KS_TEAM_TAXONOMY, '', ', ', '' );
    $ksTeamHasContent  = $ksTeamLocked || '' !== trim( (string) get_post_field( 'post_content', $ksTeamId ) );
    $ksTeamHasFacts    = [] !== $ksTeamDetails || [] !== $ksTeamSkills || '' !== $ksTeamFileUrl
        || ( is_string( $ksTeamDepartments ) && '' !== $ksTeamDepartments );

    $ksTeamFileName = $ksTeamFileId > 0 ? trim( get_the_title( $ksTeamFileId ) ) : '';
    $ksTeamTel      = (string) preg_replace( '/[^\d+]/', '', $ksTeamPhone );

    // Prefer the site's team page, with the plugin archive as a fallback.
    $ksTeamBackUrl   = Team::archiveUrl();
    $ksTeamBackLabel = __( 'Team', 'ks-team' );
    $ksTeamIndex     = get_page_by_path( 'team' );

    if ( $ksTeamIndex instanceof WP_Post && 'publish' === $ksTeamIndex->post_status ) {
        $ksTeamPageUrl = (string) get_permalink( $ksTeamIndex );

        if ( '' !== $ksTeamPageUrl ) {
            $ksTeamBackUrl   = $ksTeamPageUrl;
            $ksTeamBackLabel = get_the_title( $ksTeamIndex );
        }
    }
    ?>

    <article id="ks-team-member-<?php the_ID(); ?>" <?php post_class( 'ks-team-member' ); ?>>
        <div class="ks-team-member__container">
            <?php if ( '' !== $ksTeamBackUrl ) : ?>
                <nav class="ks-team-member__breadcrumb" aria-label="<?php echo esc_attr( $ksTeamBackLabel ); ?>">
                    <a href="<?php echo esc_url( $ksTeamBackUrl ); ?>"><?php echo esc_html( $ksTeamBackLabel ); ?></a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page"><?php the_title(); ?></span>
                </nav>
            <?php endif; ?>

            <div class="ks-team-member__hero<?php echo has_post_thumbnail() ? '' : ' ks-team-member__hero--no-photo'; ?>">
                <?php if ( has_post_thumbnail() ) : ?>
                    <figure class="ks-team-member__photo">
                        <?php
                        the_post_thumbnail(
                            'large',
                            [
                                'class'   => 'ks-team-member__image',
                                'loading' => 'eager',
                            ]
                        );
                        ?>
                    </figure>
                <?php endif; ?>

                <header class="ks-team-member__header">
                    <h1 class="ks-team-member__name entry-title"><?php the_title(); ?></h1>

                    <?php if ( '' !== $ksTeamRole ) : ?>
                        <p class="ks-team-member__lead"><?php echo esc_html( $ksTeamRole ); ?></p>
                    <?php endif; ?>

                    <?php if ( '' !== $ksTeamBio ) : ?>
                        <p class="ks-team-member__bio"><?php echo esc_html( $ksTeamBio ); ?></p>
                    <?php endif; ?>

                    <?php if ( '' !== $ksTeamTel || '' !== $ksTeamEmail ) : ?>
                        <div class="ks-team-member__contacts">
                            <?php if ( '' !== $ksTeamTel ) : ?>
                                <p class="ks-team-member__contact">
                                    <span class="ks-team-member__contact-label"><?php esc_html_e( 'Phone', 'ks-team' ); ?></span>
                                    <a class="ks-team-member__contact-value" href="<?php echo esc_url( 'tel:' . $ksTeamTel, [ 'tel' ] ); ?>"><?php echo esc_html( $ksTeamPhone ); ?></a>
                                </p>
                            <?php endif; ?>

                            <?php if ( '' !== $ksTeamEmail ) : ?>
                                <p class="ks-team-member__contact">
                                    <span class="ks-team-member__contact-label"><?php esc_html_e( 'E-mail', 'ks-team' ); ?></span>
                                    <a class="ks-team-member__contact-value" href="<?php echo esc_url( 'mailto:' . $ksTeamEmail ); ?>"><?php echo esc_html( $ksTeamEmail ); ?></a>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ( [] !== $ksTeamSocials ) : ?>
                        <ul class="ks-team-social ks-team-member__social">
                            <?php foreach ( $ksTeamSocials as $ksTeamSocial ) : ?>
                                <li class="ks-team-social__item">
                                    <a class="ks-team-social__link" href="<?php echo esc_url( $ksTeamSocial['url'] ); ?>" rel="me">
                                        <?php echo wp_kses( $ksTeamSocial['icon'], SocialIcons::allowedTags() ); ?>
                                        <span class="ks-team-social__label"><?php echo esc_html( $ksTeamSocial['label'] ); ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </header>
            </div>

            <?php if ( $ksTeamHasContent ) : ?>
                <div class="ks-team-member__content entry-content">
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
            <?php endif; ?>

            <?php if ( $ksTeamHasFacts ) : ?>
                <div class="ks-team-member__facts">
                    <?php if ( [] !== $ksTeamDetails ) : ?>
                        <section class="ks-team-member__fact">
                            <h2 class="ks-team-member__fact-title"><?php esc_html_e( 'Details', 'ks-team' ); ?></h2>
                            <dl class="ks-team-details">
                                <?php foreach ( $ksTeamDetails as $ksTeamDetail ) : ?>
                                    <div class="ks-team-details__row">
                                        <dt class="ks-team-details__label"><?php echo esc_html( $ksTeamDetail['label'] ); ?></dt>
                                        <dd class="ks-team-details__value"><?php echo esc_html( $ksTeamDetail['value'] ); ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        </section>
                    <?php endif; ?>

                    <?php if ( [] !== $ksTeamSkills ) : ?>
                        <section class="ks-team-member__fact">
                            <h2 class="ks-team-member__fact-title"><?php esc_html_e( 'Specializations', 'ks-team' ); ?></h2>
                            <ul class="ks-team-member__specializations">
                                <?php foreach ( $ksTeamSkills as $ksTeamSkill ) : ?>
                                    <?php $ksTeamSkillLink = get_term_link( $ksTeamSkill ); ?>
                                    <li class="ks-team-member__specialization">
                                        <?php if ( is_string( $ksTeamSkillLink ) ) : ?>
                                            <a href="<?php echo esc_url( $ksTeamSkillLink ); ?>"><?php echo esc_html( $ksTeamSkill->name ); ?></a>
                                        <?php else : ?>
                                            <?php echo esc_html( $ksTeamSkill->name ); ?>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>

                    <?php if ( is_string( $ksTeamDepartments ) && '' !== $ksTeamDepartments ) : ?>
                        <section class="ks-team-member__fact">
                            <h2 class="ks-team-member__fact-title"><?php esc_html_e( 'Departments', 'ks-team' ); ?></h2>
                            <p class="ks-team-member__departments"><?php echo wp_kses_post( $ksTeamDepartments ); ?></p>
                        </section>
                    <?php endif; ?>

                    <?php if ( '' !== $ksTeamFileUrl ) : ?>
                        <section class="ks-team-member__fact">
                            <h2 class="ks-team-member__fact-title"><?php echo esc_html( MetaKey::File->label() ); ?></h2>
                            <p class="ks-team-member__file">
                                <a class="ks-team-member__file-link" href="<?php echo esc_url( $ksTeamFileUrl ); ?>" download>
                                    <?php echo esc_html( '' !== $ksTeamFileName ? $ksTeamFileName : __( 'Download', 'ks-team' ) ); ?>
                                </a>
                            </p>
                        </section>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ( '' !== $ksTeamBackUrl ) : ?>
                <p class="ks-team-member__return">
                    <a href="<?php echo esc_url( $ksTeamBackUrl ); ?>"><span aria-hidden="true">←</span> <?php echo esc_html( $ksTeamBackLabel ); ?></a>
                </p>
            <?php endif; ?>
        </div>
    </article>
    <?php
endwhile;

get_footer();
