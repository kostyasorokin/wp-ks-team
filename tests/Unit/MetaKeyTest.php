<?php
/**
 * The meta key set.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Meta\MetaKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

#[CoversClass( MetaKey::class )]
final class MetaKeyTest extends TestCase {

    /**
     * @return array<string, array{0: MetaKey, 1: string}>
     */
    public static function storedValues(): array {
        return [
            'job title'     => [ MetaKey::Role, 'team_role' ],
            'phone'         => [ MetaKey::Phone, 'team_phone' ],
            'e-mail'        => [ MetaKey::Email, 'team_email' ],
            'details'       => [ MetaKey::Details, 'ks_team_details' ],
            'file'          => [ MetaKey::File, 'ks_team_file' ],
            'card line'     => [ MetaKey::Bio, 'team_bio' ],
            'page link'     => [ MetaKey::PageLink, 'team_page_link' ],
            'drag position' => [ MetaKey::Order, 'teamOrder' ],
        ];
    }

    /**
     * Two prefixes, on purpose. The team_* four predate the plugin and were adopted
     * rather than migrated; everything added since is prefixed ks_team_, as the social
     * keys are. Asserted so a tidying pass cannot quietly unify them and orphan the rows.
     */
    public function testTheTwoPrefixesAreBothDeliberate(): void {
        foreach ( [ MetaKey::Role, MetaKey::Phone, MetaKey::Email, MetaKey::Bio, MetaKey::PageLink ] as $adopted ) {
            $this->assertStringStartsWith( 'team_', $adopted->value, $adopted->name . ' is an adopted key and keeps its spelling' );
        }

        foreach ( [ MetaKey::Details, MetaKey::File ] as $added ) {
            $this->assertStringStartsWith( 'ks_team_', $added->value, $added->name . ' was added by this plugin and carries its prefix' );
        }
    }

    #[DataProvider( 'storedValues' )]
    public function testStoredValuesAreFixed( MetaKey $key, string $expected ): void {
        $this->assertSame(
            $expected,
            $key->value,
            $key->name . ' is written on existing rows; renaming it orphans every one of them.'
        );
    }

    /**
     * None of them is protected. A leading underscore would hide the key from the
     * custom fields panel and refuse writes without an auth callback — and would also
     * be a different key from the one every existing member row is stored under, since
     * the team_* spellings predate the plugin and were adopted rather than migrated.
     */
    #[DataProvider( 'storedValues' )]
    public function testNoKeyIsHiddenBehindAnUnderscore( MetaKey $key, string $expected ): void {
        $this->assertFalse(
            str_starts_with( $expected, '_' ),
            $key->name . ' turned protected, which is a different key from the stored one.'
        );
    }

    public function testKeyFallsBackToTheStoredValue(): void {
        foreach ( MetaKey::cases() as $key ) {
            $this->assertSame( $key->value, $key->key(), $key->name . ' answered with something other than its default' );
        }
    }

    /** In its own process: a constant cannot be undefined again. */
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testAConstantTakesOverOneKeyAndOnlyThatOne(): void {
        define( 'KS_TEAM_META_ROLE', 'kpPosition' );

        $this->assertSame( 'kpPosition', MetaKey::Role->key() );
        $this->assertSame( 'team_role', MetaKey::Role->value, 'the backing value is a literal and stays one' );
        $this->assertSame( 'team_bio', MetaKey::Bio->key(), 'a sibling key answered as if the constant were global' );
    }

    /**
     * The page-link checkbox has the same door as the rest, which is how a site
     * that already marks its people up adopts the plugin without a migration.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testThePageLinkKeyHasItsOwnConstant(): void {
        define( 'KS_TEAM_META_PAGE_LINK', 'kpShowPage' );

        $this->assertSame( 'kpShowPage', MetaKey::PageLink->key() );
        $this->assertSame( 'team_page_link', MetaKey::PageLink->value, 'the backing value is a literal and stays one' );
    }

    /**
     * The details repeater has the same door as the rest. A site whose people already
     * carry a table of licence numbers and languages points the constant at it.
     */
    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testTheDetailsKeyHasItsOwnConstant(): void {
        define( 'KS_TEAM_META_DETAILS', 'kpCredentials' );

        $this->assertSame( 'kpCredentials', MetaKey::Details->key() );
        $this->assertSame( 'ks_team_details', MetaKey::Details->value, 'the backing value is a literal and stays one' );
        $this->assertSame( 'ks_team_file', MetaKey::File->key(), 'a sibling key answered as if the constant were global' );
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState( false )]
    public function testTheFileKeyHasItsOwnConstant(): void {
        define( 'KS_TEAM_META_FILE', 'kpAttachment' );

        $this->assertSame( 'kpAttachment', MetaKey::File->key() );
        $this->assertSame( 'ks_team_file', MetaKey::File->value, 'the backing value is a literal and stays one' );
    }

    public function testEveryCaseHasALabel(): void {
        foreach ( MetaKey::cases() as $key ) {
            $this->assertNotSame( '', $key->label(), $key->name . ' has no label' );
        }
    }

    /** A case with no arm in label(), or in the constant map key() reads, fatals at runtime. */
    public function testEveryCaseIsAccountedFor(): void {
        $this->assertCount( 8, MetaKey::cases() );
        $this->assertCount( 8, self::storedValues() );
    }

    /**
     * The links repeater is retired: the fixed social fields replaced it, and the four
     * stored rows were migrated separately. A case reintroduced under that name would
     * register a key nothing reads and put a dead repeater back on the editing screen.
     */
    public function testTheRetiredLinksCaseIsGone(): void {
        $this->assertNotContains( 'Links', array_column( MetaKey::cases(), 'name' ) );
        $this->assertNull( MetaKey::tryFrom( 'team_links' ) );
    }
}
