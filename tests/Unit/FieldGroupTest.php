<?php
/**
 * The field groups a site can show or hide.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Settings\FieldGroup;
use KonstantinSorokin\Team\Settings\Settings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( FieldGroup::class )]
#[UsesClass( Settings::class )]
final class FieldGroupTest extends TestCase {

    /**
     * The stored strings, spelled out. They go into ksTeamFields as a comma-separated
     * list, so a rename drops that group from every site that has ever saved the screen.
     */
    private const STORED = [
        'contacts'        => FieldGroup::Contacts,
        'socials'         => FieldGroup::Socials,
        'details'         => FieldGroup::Details,
        'file'            => FieldGroup::File,
        'specializations' => FieldGroup::Specializations,
    ];

    private Settings $settings;

    protected function setUp(): void {
        parent::setUp();

        $this->settings = new Settings();
    }

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestOptions'] = [];

        parent::tearDown();
    }

    public function testTheFiveGroupsAreTheDocumentedOnesInOrder(): void {
        $this->assertSame( array_values( self::STORED ), FieldGroup::cases() );
    }

    /**
     * @return array<string, array{0: FieldGroup, 1: string}>
     */
    public static function storedValues(): array {
        $cases = [];

        foreach ( self::STORED as $stored => $group ) {
            $cases[ $stored ] = [ $group, $stored ];
        }

        return $cases;
    }

    #[DataProvider( 'storedValues' )]
    public function testStoredValuesAreFixed( FieldGroup $group, string $expected ): void {
        $this->assertSame(
            $expected,
            $group->value,
            $group->name . ' is written into ksTeamFields; renaming it hides the group on every site that saved.'
        );
    }

    /** A case with no arm in label() fatals the settings screen at runtime. */
    #[DataProvider( 'storedValues' )]
    public function testEveryGroupHasALabel( FieldGroup $group ): void {
        $this->assertNotSame( '', $group->label(), $group->name . ' would draw an unlabelled checkbox' );
    }

    /** Nothing is hidden by accident: a group is turned off deliberately or not at all. */
    public function testEveryGroupIsOnByDefault(): void {
        $this->assertSame( FieldGroup::cases(), FieldGroup::defaults() );
    }

    public function testTheDefaultListIsTheStoredSpelling(): void {
        $this->assertSame( 'contacts,socials,details,file,specializations', FieldGroup::defaultList() );
    }

    /**
     * Settings::DEFAULTS has to spell the list out — a const expression cannot call
     * defaultList() — so the literal and the enum are held together here instead.
     */
    public function testTheShippedOptionMatchesTheEnum(): void {
        $this->assertSame( FieldGroup::defaultList(), Settings::DEFAULTS['ksTeamFields'] );
    }

    /** A site that never opens the screen sees every group. */
    #[DataProvider( 'storedValues' )]
    public function testADefaultInstallShowsEveryGroup( FieldGroup $group ): void {
        $this->assertTrue( $this->settings->shows( $group ), $group->name . ' is hidden on a fresh install' );
    }

    public function testADefaultInstallEnablesEveryGroupInEnumOrder(): void {
        $this->assertSame( FieldGroup::cases(), $this->settings->enabledFields() );
    }

    /** A group left out of the stored list is the one that goes; the rest are untouched. */
    public function testAGroupLeftOutOfTheStoredListIsHidden(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamFields'] = 'contacts,details,file,specializations';

        $this->assertFalse( $this->settings->shows( FieldGroup::Socials ) );
        $this->assertTrue( $this->settings->shows( FieldGroup::Contacts ) );
        $this->assertTrue( $this->settings->shows( FieldGroup::Details ) );
        $this->assertTrue( $this->settings->shows( FieldGroup::File ) );
        $this->assertTrue( $this->settings->shows( FieldGroup::Specializations ) );
    }

    /** An empty row is a real answer — every group hidden — not a missing option. */
    public function testAnEmptyListHidesEverythingRatherThanFallingBack(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamFields'] = '';

        $this->assertSame( [], $this->settings->enabledFields() );

        foreach ( FieldGroup::cases() as $group ) {
            $this->assertFalse( $this->settings->shows( $group ), $group->name . ' survived an empty list' );
        }
    }

    /** Saved from a checkbox list, the row arrives spaced; it is the same list either way. */
    public function testStoredValuesAreTrimmed(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamFields'] = ' contacts , socials ';

        $this->assertSame( [ FieldGroup::Contacts, FieldGroup::Socials ], $this->settings->enabledFields() );
    }

    /** A hand-edited option cannot conjure a group the plugin does not have. */
    public function testUnknownValuesInTheRowAreIgnored(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamFields'] = 'contacts,links,awards';

        $this->assertSame( [ FieldGroup::Contacts ], $this->settings->enabledFields() );
    }

    /** Enum order, not the order somebody typed them into the option. */
    public function testTheAnswerFollowsTheEnumRatherThanTheStoredOrder(): void {
        $GLOBALS['ksTeamTestOptions']['ksTeamFields'] = 'file,contacts,details';

        $this->assertSame( [ FieldGroup::Contacts, FieldGroup::Details, FieldGroup::File ], $this->settings->enabledFields() );
    }

    /**
     * Visibility, not storage. The retired links repeater is gone from the enum too:
     * hiding a group has never been a way to delete anything.
     */
    public function testThereIsNoGroupForTheRetiredLinksRepeater(): void {
        $this->assertNull( FieldGroup::tryFrom( 'links' ) );
    }
}
