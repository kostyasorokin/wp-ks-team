<?php
/**
 * One member in a list — the plugin's default card.
 *
 * Contract: $args['post_id'] (int, required). Nothing here reads the loop.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

use KonstantinSorokin\Team\Helpers\Team;
use KonstantinSorokin\Team\Icons\SocialIcons;
use KonstantinSorokin\Team\Meta\MetaKey;

defined( 'ABSPATH' ) || exit;

$ksTeamArgs = isset( $args ) && is_array( $args ) ? $args : [];

// Fallback for a theme that requires this file straight from a loop.
$ksTeamId = (int) ( $ksTeamArgs['post_id'] ?? get_the_ID() );

if ( $ksTeamId <= 0 ) {
    return;
}

$ksTeamTitle = get_the_title( $ksTeamId );

// The same gate as templates/single-member.php: a listing is a read path too, and these
// fields are read from meta, which core's password handling never touches.
$ksTeamLocked = post_password_required( $ksTeamId );

// Empty for a member whose name is not a link — see Helpers\Team::hasPage().
$ksTeamUrl   = Team::permalink( $ksTeamId );
$ksTeamRole  = $ksTeamLocked ? '' : MetaKey::Role->postString( $ksTeamId );
$ksTeamPhoto = get_the_post_thumbnail(
    $ksTeamId,
    'medium',
    [
        'class'   => 'ks-team-card__image',
        'loading' => 'lazy',
    ]
);

$ksTeamText = $ksTeamLocked ? '' : MetaKey::Bio->postString( $ksTeamId );

// No fallback when locked: core answers with "There is no excerpt because this is a
// protected post.", and the card would print that sentence as the member's biography.
if ( '' === $ksTeamText && ! $ksTeamLocked ) {
    $ksTeamText = trim( get_the_excerpt( $ksTeamId ) );
}

$ksTeamSocials = $ksTeamLocked ? [] : Team::socials( $ksTeamId );
?>

<article class="ks-team-card" id="ks-team-member-<?php echo esc_attr( (string) $ksTeamId ); ?>">

    <?php if ( '' !== $ksTeamPhoto ) : ?>
        <figure class="ks-team-card__photo">
            <?php echo $ksTeamPhoto; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_the_post_thumbnail() builds and escapes the tag. ?>
        </figure>
    <?php endif; ?>

    <h2 class="ks-team-card__title">
        <?php // Same element and class either way, so a theme's card styles hold. ?>
        <?php if ( '' !== $ksTeamUrl ) : ?>
            <a class="ks-team-card__link" href="<?php echo esc_url( $ksTeamUrl ); ?>">
                <?php echo esc_html( $ksTeamTitle ); ?>
            </a>
        <?php else : ?>
            <span class="ks-team-card__link">
                <?php echo esc_html( $ksTeamTitle ); ?>
            </span>
        <?php endif; ?>
    </h2>

    <?php if ( '' !== $ksTeamRole ) : ?>
        <p class="ks-team-card__role"><?php echo esc_html( $ksTeamRole ); ?></p>
    <?php endif; ?>

    <?php if ( '' !== $ksTeamText ) : ?>
        <p class="ks-team-card__bio"><?php echo esc_html( $ksTeamText ); ?></p>
    <?php endif; ?>

    <?php if ( [] !== $ksTeamSocials ) : ?>
        <ul class="ks-team-social ks-team-card__social">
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

</article>
