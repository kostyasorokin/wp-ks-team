<?php
/**
 * The settings screen's own sanitisers.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Settings\Field;
use KonstantinSorokin\Team\Settings\FieldGroup;
use KonstantinSorokin\Team\Settings\Settings;
use KonstantinSorokin\Team\Settings\SettingsScreen;
use KonstantinSorokin\Team\Settings\Slug;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

#[CoversClass( SettingsScreen::class )]
#[UsesClass( Settings::class )]
#[UsesClass( FieldGroup::class )]
#[UsesClass( Field::class )]
#[UsesClass( Slug::class )]
final class SettingsScreenTest extends TestCase {

    /** The three checked against each other, in the order options.php sanitises them. */
    private const SLUGS = [ 'ksTeamMemberSlug', 'ksTeamDepartmentSlug', 'ksTeamSpecializationSlug' ];

    private SettingsScreen $screen;

    protected function setUp(): void {
        parent::setUp();

        // Not the shipped list on purpose: a pass that falls back to the stored row shows up.
        $GLOBALS['ksTeamTestOptions']['ksTeamFields'] = 'file';

        $this->screen = new SettingsScreen( new Settings() );
    }

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestOptions']        = [];
        $GLOBALS['ksTeamTestSettingsErrors'] = [];

        foreach ( self::SLUGS as $option ) {
            unset( $_POST[ $option ] );
        }

        parent::tearDown();
    }

    /**
     * What the fieldset posts, blank entry included, and the row it becomes.
     *
     * @return array<string, array{0: array<int, string>, 1: string}>
     */
    public static function submissions(): array {
        return [
            'every group'      => [ [ '', 'contacts', 'socials', 'details', 'file', 'specializations' ], 'contacts,socials,details,file,specializations' ],
            'one group'        => [ [ '', 'socials' ], 'socials' ],
            'none'             => [ [ '' ], '' ],
            'an unknown group' => [ [ '', 'contacts', 'awards' ], 'contacts' ],
        ];
    }

    /**
     * @param array<int, string> $posted   The fieldset's values.
     * @param string             $expected The stored row.
     */
    #[DataProvider( 'submissions' )]
    public function testTheFieldsetBecomesTheEnumsList( array $posted, string $expected ): void {
        $this->assertSame( $expected, $this->sanitizeFieldGroups( $posted ) );
    }

    /**
     * update_option() sanitises, then hands a first-time value to add_option(), which
     * sanitises it again — so a pass over its own answer has to return that answer.
     *
     * @param array<int, string> $posted   The fieldset's values.
     * @param string             $expected The stored row.
     */
    #[DataProvider( 'submissions' )]
    public function testSanitisingItsOwnOutputChangesNothing( array $posted, string $expected ): void {
        $once = $this->sanitizeFieldGroups( $posted );

        $this->assertSame( $once, $this->sanitizeFieldGroups( $once ) );
        $this->assertSame( $expected, $this->sanitizeFieldGroups( $once ) );
    }

    /** A form that did not carry the option is the one case where the stored row stands. */
    public function testAMissingOptionKeepsWhatIsStored(): void {
        $this->assertSame( 'file', $this->sanitizeFieldGroups( null ) );
    }

    /** Private: the method exists as this option's sanitize_callback and nothing else. */
    private function sanitizeFieldGroups( mixed $value ): string {
        return (string) ( new ReflectionMethod( SettingsScreen::class, 'sanitizeFieldGroups' ) )->invoke( $this->screen, $value );
    }

    /**
     * Two slugs exchanged in one save: each is checked against where the other is going,
     * not against the address it is giving up, so neither blocks the other.
     */
    public function testTwoSlugsCanBeSwappedInOneSave(): void {
        $written = $this->save(
            [
                'ksTeamMemberSlug'     => 'team-department',
                'ksTeamDepartmentSlug' => 'team-members',
            ]
        );

        $this->assertSame( 'team-department', $written['ksTeamMemberSlug'] );
        $this->assertSame( 'team-members', $written['ksTeamDepartmentSlug'] );
        $this->assertSame( [], $GLOBALS['ksTeamTestSettingsErrors'] );
    }

    /** The three-way version of the same knot. */
    public function testThreeSlugsCanBeRotatedInOneSave(): void {
        $written = $this->save(
            [
                'ksTeamMemberSlug'         => 'team-department',
                'ksTeamDepartmentSlug'     => 'specialization',
                'ksTeamSpecializationSlug' => 'team-members',
            ]
        );

        $this->assertSame( 'team-department', $written['ksTeamMemberSlug'] );
        $this->assertSame( 'specialization', $written['ksTeamDepartmentSlug'] );
        $this->assertSame( 'team-members', $written['ksTeamSpecializationSlug'] );
        $this->assertSame( [], $GLOBALS['ksTeamTestSettingsErrors'] );
    }

    /** The guard itself still holds: an address a sibling is keeping is refused. */
    public function testAnAddressTheSiblingKeepsIsStillRefused(): void {
        $written = $this->save(
            [
                'ksTeamMemberSlug'     => 'team-department',
                'ksTeamDepartmentSlug' => 'team-department',
            ]
        );

        $this->assertSame( 'team-members', $written['ksTeamMemberSlug'], 'the member slug moved onto the department archive' );
        $this->assertSame( 'team-department', $written['ksTeamDepartmentSlug'], 'the untouched field was rewritten' );
        $this->assertSame(
            [ 'ksTeamMemberSlug' ],
            array_column( $GLOBALS['ksTeamTestSettingsErrors'], 0 ),
            'only the field that asked for the address is told no'
        );
    }

    /** A submission that carries one field only — a REST or programmatic save — reads the rest as stored. */
    public function testASiblingMissingFromTheSubmissionCountsAsStored(): void {
        $written = $this->save( [ 'ksTeamMemberSlug' => 'specialization' ] );

        $this->assertSame( 'team-members', $written['ksTeamMemberSlug'] );
        $this->assertSame( [ 'ksTeamMemberSlug' ], array_column( $GLOBALS['ksTeamTestSettingsErrors'], 0 ) );
    }

    /** Two fields asking for one address is not a swap: neither gets it, and both say so. */
    public function testTwoFieldsSentTheSameAddressBothKeepWhatTheyHad(): void {
        $written = $this->save(
            [
                'ksTeamMemberSlug'     => 'people',
                'ksTeamDepartmentSlug' => 'people',
            ]
        );

        $this->assertSame( 'team-members', $written['ksTeamMemberSlug'] );
        $this->assertSame( 'team-department', $written['ksTeamDepartmentSlug'] );
        $this->assertSame(
            [ 'ksTeamMemberSlug', 'ksTeamDepartmentSlug' ],
            array_column( $GLOBALS['ksTeamTestSettingsErrors'], 0 )
        );
    }

    /**
     * One pass of options.php over the slug fields: it sanitises one option at a time, in
     * registration order, and each write is visible to the fields sanitised after it.
     *
     * @param  array<string, string> $posted What the form carried.
     * @return array<string, string> Option name => the row after the save.
     */
    private function save( array $posted ): array {
        foreach ( $posted as $option => $value ) {
            $_POST[ $option ] = $value;
        }

        $written = [];

        foreach ( self::SLUGS as $option ) {
            if ( ! isset( $posted[ $option ] ) ) {
                continue;
            }

            $sanitised = ( $this->slugSanitiser( $option ) )( $posted[ $option ] );

            $GLOBALS['ksTeamTestOptions'][ $option ] = $sanitised;
            $written[ $option ]                      = $sanitised;
        }

        return $written;
    }

    /** Private: the closure exists as one slug field's sanitize_callback and nothing else. */
    private function slugSanitiser( string $option ): callable {
        $field = Field::slug( $option, $option, '' );

        /** @var callable $sanitiser */
        $sanitiser = ( new ReflectionMethod( SettingsScreen::class, 'slugSanitiser' ) )->invoke( $this->screen, $field );

        return $sanitiser;
    }
}
