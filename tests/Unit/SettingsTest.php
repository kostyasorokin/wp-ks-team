<?php
/**
 * The settings model.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Settings\Settings;
use KonstantinSorokin\Team\Settings\Slug;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( Settings::class )]
#[UsesClass( Slug::class )]
final class SettingsTest extends TestCase {

    /** The options a slug is read from, and the default each falls back to. */
    private const SLUGS = [
        'ksTeamMemberSlug'     => 'team-members',
        'ksTeamArchiveSlug'    => 'team-members',
        'ksTeamDepartmentSlug' => 'team-department',
    ];

    private Settings $settings;

    protected function setUp(): void {
        parent::setUp();

        $this->settings = new Settings();
    }

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestOptions'] = [];
        $GLOBALS['ksTeamTestFilters'] = [];

        parent::tearDown();
    }

    public function testSlugsResolveToTheirDefaults(): void {
        $this->assertSame( 'team-members', $this->settings->memberSlug->value );
        $this->assertSame( 'team-members', $this->settings->archiveSlug->value );
        $this->assertSame( 'team-department', $this->settings->departmentSlug->value );
    }

    public function testSlugsAreValueObjectsRatherThanStrings(): void {
        $this->assertInstanceOf( Slug::class, $this->settings->memberSlug );
        $this->assertInstanceOf( Slug::class, $this->settings->archiveSlug );
        $this->assertInstanceOf( Slug::class, $this->settings->departmentSlug );
    }

    /** A fresh install registers its URLs from these, so they must pass the screen's own rule. */
    public function testSlugDefaultsAreThemselvesValidSlugs(): void {
        foreach ( self::SLUGS as $option => $default ) {
            $this->assertSame( $default, Settings::DEFAULTS[ $option ], $option . ' no longer ships the address it documents' );
            $this->assertNotNull(
                Slug::tryFrom( Settings::DEFAULTS[ $option ] ),
                $option . ' has a default the settings screen would refuse'
            );
        }
    }

    /**
     * The member permastruct is registered first, so a department archive under the
     * same slug resolves as a member who does not exist. The archive may overlap —
     * that pairing is the documented one and is what ships.
     */
    public function testTheShippedDepartmentSlugDoesNotShadowTheMemberSlug(): void {
        $this->assertSame( Settings::DEFAULTS['ksTeamMemberSlug'], Settings::DEFAULTS['ksTeamArchiveSlug'] );
        $this->assertNotSame( Settings::DEFAULTS['ksTeamMemberSlug'], Settings::DEFAULTS['ksTeamDepartmentSlug'] );
    }

    public function testEverySettingHasAStringDefault(): void {
        foreach ( Settings::DEFAULTS as $option => $default ) {
            $this->assertIsString( $default, $option . ' has no default to register' );
        }
    }

    /** Coerced rather than refused: the value is already stored and the URLs must keep working. */
    public function testAStoredSlugIsCleanedOnTheWayOut(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamMemberSlug'] = 'About//Team!';

        $this->assertSame( 'about/team', $this->settings->memberSlug->value );
    }

    public function testASlugThatCleansToNothingFallsBackToItsDefault(): void {
        foreach ( array_keys( self::SLUGS ) as $option ) {
            $GLOBALS['ksTeamTestOptions'][ $option ] = 'команда';
        }

        $this->assertSame( 'team-members', $this->settings->memberSlug->value );
        $this->assertSame( 'team-members', $this->settings->archiveSlug->value );
        $this->assertSame( 'team-department', $this->settings->departmentSlug->value );
    }

    /** An option row holding an array reads as unset, never as the string "Array". */
    public function testAnOptionThatIsNotAStringReadsAsItsDefault(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamMenuIcon'] = [ 'dashicons-businessperson' ];

        $this->assertSame( 'dashicons-groups', $this->settings->menuIcon );
    }

    /** Empty naming means the shipped word, so an untouched site follows its own language. */
    public function testNamingFallsBackToTheTranslatedWords(): void {
        $this->assertSame( 'Team member', $this->settings->singularName );
        $this->assertSame( 'Team', $this->settings->pluralName );
        $this->assertSame( 'Department', $this->settings->departmentSingularName );
        $this->assertSame( 'Departments', $this->settings->departmentPluralName );
    }

    public function testAStoredNameWinsAndIsTrimmed(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamSingularName'] = '  Attorney  ';

        $this->assertSame( 'Attorney', $this->settings->singularName );
    }

    public function testANameOfNothingButSpaceIsStillNoName(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamPluralName'] = '   ';

        $this->assertSame( 'Team', $this->settings->pluralName );
    }

    public function testArchiveTitleFallsThroughToThePluralName(): void {
        $this->assertSame( 'Team', $this->settings->archiveTitle );

        $GLOBALS['ksTeamTestOptions']['ksTeamPluralName'] = 'Attorneys';

        $this->assertSame(
            'Attorneys',
            $this->settings->archiveTitle,
            'the fall-through stops at the plural name rather than at the shipped word'
        );
    }

    public function testAStoredArchiveTitleWins(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamPluralName']   = 'Attorneys';
        $GLOBALS['ksTeamTestOptions']['ksTeamArchiveTitle'] = 'Who we are';

        $this->assertSame( 'Who we are', $this->settings->archiveTitle );
    }

    public function testArchiveSubtitleIsEmptyUntilSomeoneWritesOne(): void {
        $this->assertSame( '', $this->settings->archiveSubtitle );

        $GLOBALS['ksTeamTestOptions']['ksTeamArchiveSubtitle'] = 'One line under the heading.';

        $this->assertSame( 'One line under the heading.', $this->settings->archiveSubtitle );
    }

    public function testPerPageIsTheShippedTwelve(): void {
        $this->assertSame( 12, $this->settings->perPage );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function pageSizesBelowOne(): array {
        return [
            'zero'         => [ '0' ],
            'negative'     => [ '-5' ],
            'not a number' => [ 'lots' ],
            'empty'        => [ '' ],
        ];
    }

    /** WP_Query reads 0 as "no limit" on some paths and as an empty page on others. */
    #[DataProvider( 'pageSizesBelowOne' )]
    public function testPerPageNeverDropsBelowOne( string $stored ): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamPerPage'] = $stored;

        $this->assertSame( 1, $this->settings->perPage );
    }

    public function testPerPageFollowsItsFilter(): void {
        $GLOBALS['ksTeamTestFilters']['ksTeamPerPage'] = static fn( int $stored ): int => $stored + 1;

        $this->assertSame( 13, $this->settings->perPage );
    }

    public function testAFilterCannotTakePerPageBelowOneEither(): void {
        $GLOBALS['ksTeamTestFilters']['ksTeamPerPage'] = static fn(): int => 0;

        $this->assertSame( 1, $this->settings->perPage );
    }

    /**
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function flags(): array {
        return [
            'the stored off' => [ '0', false ],
            'the stored on'  => [ '1', true ],
            'never saved'    => [ '', false ],
            'only space'     => [ '  ', false ],
            'a raw checkbox' => [ 'on', true ],
            'anything else'  => [ 'yes', true ],
        ];
    }

    /** Stored as '1' or '0'; a raw 'on' from WP-CLI or an unsanitised form still reads as on. */
    #[DataProvider( 'flags' )]
    public function testFlagsReadAnythingButEmptyAndZeroAsOn( string $stored, bool $expected ): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamFrontOrder'] = $stored;

        $this->assertSame( $expected, $this->settings->frontOrder );
    }

    /** Ordering ships on: a team listed by publish date reads as an accident. */
    public function testTheShippedOrderingFlagIsOn(): void {
        $this->assertTrue( $this->settings->frontOrder );
    }

    public function testGetAnswersWithTheCallersFallbackWhenGivenOne(): void {
        $this->assertSame( 'dashicons-businessperson', $this->settings->get( 'ksTeamMenuIcon', 'dashicons-businessperson' ) );
        $this->assertSame( '', $this->settings->get( 'ksTeamNoSuchOption' ) );
    }
}
