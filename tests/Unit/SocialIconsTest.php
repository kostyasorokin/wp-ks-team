<?php
/**
 * The sprite parser and the social mark renderer.
 *
 * The catalogue is cached in a static with no way to reset it, so any test
 * needing a catalogue other than the shipped one runs in its own process.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Icons\SocialIcons;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

#[CoversClass( SocialIcons::class )]
final class SocialIconsTest extends TestCase {

    /**
     * The set the readme promises, in the order the sprite draws it. Meta\Social
     * names these ids per network, so a rename here blanks somebody's icon.
     */
    private const SHIPPED = [
        'telegram',
        'instagram',
        'x',
        'facebook',
        'linkedin',
        'youtube',
        'website',
    ];

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestFilters'] = [];

        parent::tearDown();
    }

    public function testTheShippedSpriteIsTheOneReadByDefault(): void {
        $this->assertSame( [ KS_TEAM_PATH . 'assets/icons/social.svg' ], SocialIcons::sprites() );
    }

    public function testTheShippedSpriteCarriesTheDocumentedSet(): void {
        $this->assertSame( self::SHIPPED, SocialIcons::symbols() );
    }

    /** One box for the whole set, or marks side by side come out at different weights. */
    public function testEveryShippedSymbolIsDrawnToTheSameBox(): void {
        foreach ( self::SHIPPED as $icon ) {
            $this->assertStringContainsString(
                'viewBox="0 0 24 24"',
                SocialIcons::render( $icon ),
                $icon . ' is drawn to a box of its own'
            );
        }
    }

    public function testRenderWrapsTheSymbolBodyInAnSvg(): void {
        $html = SocialIcons::render( 'telegram' );

        $this->assertStringStartsWith(
            '<svg class="ks-team-social__icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">',
            $html
        );
        $this->assertStringEndsWith( '</svg>', $html );
        $this->assertStringContainsString( 'stroke="currentColor"', $html, 'the drawing itself did not survive' );
    }

    /** An <svg> with a viewBox and no size renders 300x150 in HTML. */
    public function testTheSizeIsWrittenOutAndTheCallerMayChooseIt(): void {
        $this->assertStringContainsString( 'width="32" height="32"', SocialIcons::render( 'telegram', 'kp-social-icon', 32 ) );
    }

    public function testTheSiteSetsTheSizeOfEveryUnsizedMarkThroughItsFilter(): void {
        $this->filter( 'ksTeamSocialIconSize', static fn(): int => 24 );

        $this->assertStringContainsString( 'width="24" height="24"', SocialIcons::render( 'telegram' ) );

        // What the caller asked for, over what the site asked for.
        $this->assertStringContainsString( 'width="16" height="16"', SocialIcons::render( 'telegram', SocialIcons::CSS_CLASS, 16 ) );
    }

    /** `width="0"` on every card is worse than the size nobody chose. */
    public function testASizeThatIsNotASizeFallsBackToTheHouseOne(): void {
        $this->assertStringContainsString( 'width="20" height="20"', SocialIcons::render( 'telegram', SocialIcons::CSS_CLASS, 0 ) );
        $this->assertStringContainsString( 'width="20" height="20"', SocialIcons::render( 'telegram', SocialIcons::CSS_CLASS, -8 ) );

        $this->filter( 'ksTeamSocialIconSize', static fn(): string => 'large' );

        $this->assertStringContainsString( 'width="20" height="20"', SocialIcons::render( 'telegram' ) );
    }

    /** The mark is aria-hidden decoration; a <title> inside would be announced anyway. */
    public function testTheTitleIsNotPartOfTheDrawing(): void {
        $this->assertStringNotContainsString( '<title>', SocialIcons::render( 'telegram' ) );
    }

    public function testTheClassIsTheCallersToChooseAndIsEscaped(): void {
        $this->assertStringStartsWith(
            '<svg class="ks-team-social__icon ksTeamSocialPreview"',
            SocialIcons::render( 'telegram', SocialIcons::CSS_CLASS . ' ksTeamSocialPreview' )
        );

        $this->assertStringContainsString(
            'class="&quot;onload=alert(1)"',
            SocialIcons::render( 'telegram', '"onload=alert(1)' )
        );
    }

    /** A network added by filter with a misspelled icon still has to render as something. */
    public function testAnUnknownIconFallsBackToTheGlobe(): void {
        $this->assertSame( SocialIcons::render( 'website' ), SocialIcons::render( 'noSuchMark' ) );
    }

    public function testNothingIsDrawnWhenTheFallbackIsUnknownToo(): void {
        $this->filter( 'ksTeamSocialFallbackIcon', static fn(): string => 'noSuchFallback' );

        $this->assertSame( '', SocialIcons::render( 'noSuchMark' ) );
    }

    public function testAFallbackThatIsNotAStringDrawsNothing(): void {
        $this->filter( 'ksTeamSocialFallbackIcon', static fn(): array => [ 'website' ] );

        $this->assertSame( '', SocialIcons::render( 'noSuchMark' ) );
    }

    /** ksTeamSocialIconHtml is handed ( $html, $icon, $cssClass ) — three arguments, in that order. */
    public function testTheMarkupPassesThroughItsFilter(): void {
        $this->filter(
            'ksTeamSocialIconHtml',
            static fn( string $html, string $icon, string $cssClass ): string => $icon . '|' . $cssClass . '|' . strlen( $html )
        );

        $this->assertStringStartsWith( 'telegram|ks-team-social__icon|', SocialIcons::render( 'telegram' ) );
    }

    /** Everything the shipped drawings are made of has to survive the templates' wp_kses(). */
    public function testTheKsesListCoversTheShippedDrawings(): void {
        $allowed = SocialIcons::allowedTags();

        foreach ( [ 'svg', 'g', 'path', 'rect', 'circle' ] as $tag ) {
            $this->assertArrayHasKey( $tag, $allowed );
        }

        foreach ( [ 'class', 'viewbox', 'aria-hidden', 'fill', 'stroke', 'stroke-width', 'd', 'rx' ] as $attribute ) {
            $this->assertArrayHasKey( $attribute, $allowed['svg'] );
        }
    }

    /** A half-deployed site plugin must cost icons, not a warning printed into every page. */
    public function testAPathThatCannotBeReadIsSkipped(): void {
        $this->filter(
            'ksTeamSocialSprites',
            static fn(): array => [ self::fixture( 'social-sprite.svg' ), self::fixture( 'nothing-here.svg' ) ]
        );

        $this->assertSame( [ self::fixture( 'social-sprite.svg' ) ], SocialIcons::sprites() );
    }

    public function testEntriesThatAreNotUsablePathsAreSkipped(): void {
        $this->filter(
            'ksTeamSocialSprites',
            static fn(): array => [ 42, '', null, self::fixture( 'social-sprite.svg' ) ]
        );

        $this->assertSame( [ self::fixture( 'social-sprite.svg' ) ], SocialIcons::sprites() );
    }

    public function testAFilterThatForgetsToReturnAnArrayLeavesNoSprites(): void {
        $this->filter( 'ksTeamSocialSprites', static fn(): string => self::fixture( 'social-sprite.svg' ) );

        $this->assertSame( [], SocialIcons::sprites() );
    }

    /** Sprite order, not alphabetical: the file is arranged by hand. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testSymbolsAreReadInSpriteOrder(): void {
        $this->filter( 'ksTeamSocialSprites', static fn(): array => [ self::fixture( 'social-sprite.svg' ) ] );

        $this->assertSame( [ 'mastodon', 'signal-two', 'threads' ], SocialIcons::symbols() );
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testASymbolWithoutAViewBoxGetsTheDefaultOne(): void {
        $this->filter( 'ksTeamSocialSprites', static fn(): array => [ self::fixture( 'social-sprite.svg' ) ] );

        $this->assertStringContainsString( 'viewBox="0 0 24 24"', SocialIcons::render( 'signal-two' ) );
    }

    /** Comments belong to whoever edits the sprite, not to the page. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testCommentsAndTitlesAreLeftOutOfTheBody(): void {
        $this->filter( 'ksTeamSocialSprites', static fn(): array => [ self::fixture( 'social-sprite.svg' ) ] );

        $html = SocialIcons::render( 'mastodon' );

        $this->assertStringNotContainsString( '<!--', $html );
        $this->assertStringNotContainsString( '<title>', $html );
        $this->assertStringContainsString( '<circle cx="12" cy="8" r="3"/>', $html );
    }

    /** Later sprite wins, so a site can redraw a shipped mark; it keeps its place in the list. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testALaterSpriteReplacesASymbolOfTheSameId(): void {
        $this->filter(
            'ksTeamSocialSprites',
            static fn(): array => [ self::fixture( 'social-sprite.svg' ), self::fixture( 'social-override.svg' ) ]
        );

        $this->assertSame( [ 'mastodon', 'signal-two', 'threads', 'tiktok' ], SocialIcons::symbols() );
        $this->assertStringContainsString( 'viewBox="0 0 32 32"', SocialIcons::render( 'threads' ) );
    }

    /** A sprite saved half-edited costs its own drawings and nothing else. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testASpriteThatDoesNotParseYieldsNothing(): void {
        $this->filter(
            'ksTeamSocialSprites',
            static fn(): array => [ self::fixture( 'social-broken.svg' ), self::fixture( 'social-sprite.svg' ) ]
        );

        $this->assertSame( [ 'mastodon', 'signal-two', 'threads' ], SocialIcons::symbols() );
    }

    private static function fixture( string $name ): string {
        return dirname( __DIR__ ) . '/fixtures/' . $name;
    }

    /**
     * @param callable $listener Stands in for add_filter(); the bootstrap's apply_filters() calls it.
     */
    private function filter( string $hookName, callable $listener ): void {
        $GLOBALS['ksTeamTestFilters'][ $hookName ] = $listener;
    }
}
