<?php
/**
 * Slug rules.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Settings\Slug;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( Slug::class )]
final class SlugTest extends TestCase {

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function cleaning(): array {
        return [
            'already clean'         => [ 'team-members', 'team-members' ],
            'upper case folded'     => [ 'Team-Members', 'team-members' ],
            'spaces trimmed'        => [ '  team-members  ', 'team-members' ],
            'wrapping slashes'      => [ '/team-members/', 'team-members' ],
            'nested path kept'      => [ 'about/team', 'about/team' ],
            'repeated slashes'      => [ 'about//team', 'about/team' ],
            'punctuation dropped'   => [ 'about!team?', 'aboutteam' ],
            'cyrillic dropped'      => [ 'команда', '' ],
            'hyphen and underscore' => [ 'my_team-2', 'my_team-2' ],
            'empty stays empty'     => [ '', '' ],
        ];
    }

    #[DataProvider( 'cleaning' )]
    public function testCleanReducesToWhatARewriteSlugMayContain( string $raw, string $expected ): void {
        $this->assertSame( $expected, Slug::clean( $raw ) );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function accepted(): array {
        return [
            'plain'              => [ 'team-members' ],
            'nested'             => [ 'about/team' ],
            'digits'             => [ 'team2026' ],
            'underscore'         => [ 'my_team' ],
            'case folded only'   => [ 'Team' ],
            'padded'             => [ '  team  ' ],
            'wrapped in slashes' => [ '/team/' ],
        ];
    }

    #[DataProvider( 'accepted' )]
    public function testTryFromAcceptsWhatItNeedOnlyFold( string $raw ): void {
        $this->assertInstanceOf( Slug::class, Slug::tryFrom( $raw ) );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function refused(): array {
        return [
            'empty'            => [ '' ],
            'only punctuation' => [ '!!!' ],
            'inner space'      => [ 'about team' ],
            'cyrillic'         => [ 'команда' ],
            'repeated slashes' => [ 'about//team' ],
            'too long'         => [ str_repeat( 'a', Slug::MAX_LENGTH + 1 ) ],
        ];
    }

    /** Refused rather than corrected: a field that stores something else reads as a bug. */
    #[DataProvider( 'refused' )]
    public function testTryFromRefusesAnythingItWouldHaveToChange( string $raw ): void {
        $this->assertNull( Slug::tryFrom( $raw ) );
    }

    public function testTryFromAcceptsExactlyTheMaximumLength(): void {
        $this->assertInstanceOf( Slug::class, Slug::tryFrom( str_repeat( 'a', Slug::MAX_LENGTH ) ) );
    }

    /** Read-time door: a value already in the database still has to produce a URL. */
    public function testCoerceTakesWhateverSurvivesCleaning(): void {
        $slug = Slug::coerce( 'About//Team!' );

        $this->assertInstanceOf( Slug::class, $slug );
        $this->assertSame( 'about/team', $slug->value );
    }

    public function testCoerceReturnsNullWhenNothingSurvives(): void {
        $this->assertNull( Slug::coerce( 'команда' ) );
        $this->assertNull( Slug::coerce( '///' ) );
    }

    /** Cleaning only shortens, so an over-length value is a corrupt option row. */
    public function testCoerceRefusesWhatIsStillTooLongAfterCleaning(): void {
        $this->assertNull( Slug::coerce( str_repeat( 'a', Slug::MAX_LENGTH + 1 ) ) );
        $this->assertInstanceOf( Slug::class, Slug::coerce( str_repeat( 'a', Slug::MAX_LENGTH ) ) );
    }

    public function testValueIsReadableAndNotWritableFromOutside(): void {
        $slug = Slug::coerce( 'team-members' );

        $this->assertInstanceOf( Slug::class, $slug );
        $this->assertSame( 'team-members', $slug->value );

        $this->expectException( \Error::class );

        $slug->value = 'hijacked';
    }

    public function testStringifiesToItsValue(): void {
        $this->assertSame( 'about/team', (string) Slug::coerce( 'about/team' ) );
    }

    /** Stringable, so a slug drops into a permastruct without every caller reaching for ->value. */
    public function testIsStringable(): void {
        $this->assertInstanceOf( \Stringable::class, Slug::coerce( 'team-members' ) );
    }
}
