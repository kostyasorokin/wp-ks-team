<?php
/**
 * Settings field construction.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Settings\Field;
use KonstantinSorokin\Team\Settings\FieldKind;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( Field::class )]
#[CoversClass( FieldKind::class )]
final class FieldTest extends TestCase {

    public function testSlugFieldsLandInTheAddressesSectionWithoutBeingTold(): void {
        $field = Field::slug( 'ksTeamMemberSlug', 'Member slug', 'The address of one member.' );

        $this->assertSame( FieldKind::Slug, $field->kind );
        $this->assertSame( Field::SECTION_ADDRESSES, $field->section );
        $this->assertTrue( $field->changesUrls );
    }

    /**
     * @return array<string, array{0: Field, 1: FieldKind}>
     */
    public static function factories(): array {
        return [
            'text'   => [ Field::text( 'a', 'A', '', Field::SECTION_NAMING ), FieldKind::Text ],
            'slug'   => [ Field::slug( 'b', 'B', '' ), FieldKind::Slug ],
            'toggle' => [ Field::toggle( 'c', 'C', '', Field::SECTION_ARCHIVE ), FieldKind::Toggle ],
            'number' => [ Field::number( 'd', 'D', '', Field::SECTION_ARCHIVE ), FieldKind::Number ],
        ];
    }

    #[DataProvider( 'factories' )]
    public function testEachFactoryBuildsItsOwnKind( Field $field, FieldKind $expected ): void {
        $this->assertSame( $expected, $field->kind );
    }

    public function testTheSectionIsKeptAsGiven(): void {
        $this->assertSame( Field::SECTION_NAMING, Field::text( 'a', 'A', '', Field::SECTION_NAMING )->section );
        $this->assertSame( Field::SECTION_ARCHIVE, Field::number( 'b', 'B', '', Field::SECTION_ARCHIVE )->section );
        $this->assertSame( Field::SECTION_ADMIN, Field::text( 'c', 'C', '', Field::SECTION_ADMIN )->section );
        $this->assertSame( Field::SECTION_ADDRESSES, Field::toggle( 'd', 'D', '', Field::SECTION_ADDRESSES )->section );
    }

    /** The section names reach the DOM as ids, so two of them may not collide. */
    public function testTheSectionsAreFourDistinctNames(): void {
        $sections = [ Field::SECTION_ADDRESSES, Field::SECTION_NAMING, Field::SECTION_ARCHIVE, Field::SECTION_ADMIN ];

        $this->assertSame( $sections, array_values( array_unique( $sections ) ) );
    }

    public function testOnlySlugsChangeUrlsByKind(): void {
        $this->assertTrue( FieldKind::Slug->changesUrls() );
        $this->assertFalse( FieldKind::Text->changesUrls() );
        $this->assertFalse( FieldKind::Toggle->changesUrls() );
        $this->assertFalse( FieldKind::Number->changesUrls() );
    }

    #[DataProvider( 'factories' )]
    public function testAFieldTakesItsKindsAnswerWhenNotOverridden( Field $field, FieldKind $expected ): void {
        $this->assertSame( $expected->changesUrls(), $field->changesUrls );
    }

    /**
     * Nothing this plugin ships overrides the flag; the seam is here because the flag is
     * what SettingsScreen turns into a deferred rewrite flush, and a toggle that moved
     * an address would otherwise leave the rules describing the old one.
     */
    public function testAFieldMayOverrideItsKindInBothDirections(): void {
        $toggle = Field::toggle(
            'ksTeamDepartmentInUrl',
            'Department in member URLs',
            'On, the first department joins the address.',
            Field::SECTION_ADDRESSES,
            changesUrls: true
        );

        $this->assertSame( FieldKind::Toggle, $toggle->kind );
        $this->assertTrue( $toggle->changesUrls );

        $this->assertFalse(
            Field::slug( 'ksTeamMemberSlug', 'S', '', Field::SECTION_ADDRESSES, changesUrls: false )->changesUrls,
            'an explicit false has to win over the kind as well, or the override is only half a door'
        );
    }

    public function testAFieldMayHaveNoDescription(): void {
        $this->assertSame( '', Field::text( 'a', 'A', '', Field::SECTION_NAMING )->description );
    }

    public function testTheOptionAndLabelAreStoredAsGiven(): void {
        $field = Field::number( 'ksTeamPerPage', 'Per page', 'How many.', Field::SECTION_ARCHIVE );

        $this->assertSame( 'ksTeamPerPage', $field->option );
        $this->assertSame( 'Per page', $field->label );
        $this->assertSame( 'How many.', $field->description );
    }

    /** The settings screen's sanitiser match has no default arm: a new kind fatals on save. */
    public function testEveryKindIsAccountedFor(): void {
        $this->assertCount( 4, FieldKind::cases() );
    }
}
