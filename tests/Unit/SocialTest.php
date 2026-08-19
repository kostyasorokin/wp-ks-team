<?php
/**
 * The social network list and the profiles read through it.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Meta\MetaKey;
use KonstantinSorokin\Team\Meta\Social;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( Social::class )]
#[UsesClass( MetaKey::class )]
final class SocialTest extends TestCase {

    /**
     * The networks that ship, in the order the metabox draws them and the
     * templates walk them. A site stores one key per slug, so a rename here
     * orphans every address already saved under the old one.
     */
    private const SHIPPED = [ 'telegram', 'instagram', 'x', 'facebook', 'linkedin', 'youtube', 'website' ];

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestFilters']  = [];
        $GLOBALS['ksTeamTestPostMeta'] = [];

        parent::tearDown();
    }

    public function testTheShippedNetworksAreTheSevenDocumentedOnesInOrder(): void {
        $this->assertSame( self::SHIPPED, array_keys( Social::networks() ) );
    }

    /** Every entry carries the three the metabox and the icon slot read. */
    public function testEveryShippedNetworkIsFullyDescribed(): void {
        foreach ( Social::networks() as $slug => $definition ) {
            $this->assertSame( [ 'label', 'placeholder', 'icon' ], array_keys( $definition ), $slug . ' is shaped unlike the rest' );
            $this->assertNotSame( '', $definition['label'], $slug . ' would draw an unlabelled input' );
            $this->assertNotSame( '', $definition['icon'], $slug . ' has no icon to point at' );
        }
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function networkKeys(): array {
        return [
            'telegram'  => [ 'telegram', 'ks_team_telegram' ],
            'instagram' => [ 'instagram', 'ks_team_instagram' ],
            'x'         => [ 'x', 'ks_team_x' ],
            'facebook'  => [ 'facebook', 'ks_team_facebook' ],
            'linkedin'  => [ 'linkedin', 'ks_team_linkedin' ],
            'youtube'   => [ 'youtube', 'ks_team_youtube' ],
            'website'   => [ 'website', 'ks_team_website' ],
        ];
    }

    /**
     * The stored keys, spelled out. These are what the rows are filed against, and
     * the ks_team_ prefix is what separates them from the adopted team_* four.
     */
    #[DataProvider( 'networkKeys' )]
    public function testAKeyIsThePrefixAndTheSlug( string $network, string $expected ): void {
        $this->assertSame( $expected, Social::key( $network ) );
    }

    public function testEveryShippedNetworkHasAKeyUnderThePrefix(): void {
        foreach ( array_keys( Social::networks() ) as $slug ) {
            $this->assertStringStartsWith( Social::PREFIX, Social::key( $slug ), $slug . ' escaped the prefix' );
        }
    }

    /** The point of the filter: one line adds a network, a field and an icon slot. */
    public function testTheFilterAddsANetworkWithoutTouchingTheShippedOnes(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn( array $networks ): array => [
                ...$networks,
                'tiktok' => [
                    'label'       => 'TikTok',
                    'placeholder' => 'https://tiktok.com/@username',
                    'icon'        => 'tiktok',
                ],
            ]
        );

        $networks = Social::networks();

        $this->assertSame( [ ...self::SHIPPED, 'tiktok' ], array_keys( $networks ) );
        $this->assertSame(
            [
                'label'       => 'TikTok',
                'placeholder' => 'https://tiktok.com/@username',
                'icon'        => 'tiktok',
            ],
            $networks['tiktok']
        );
        $this->assertSame( 'ks_team_tiktok', Social::key( 'tiktok' ) );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unusableSlugs(): array {
        return [
            'a space'         => [ 'my network' ],
            'uppercase'       => [ 'TikTok' ],
            'a dot'           => [ 'vk.com' ],
            'a colon'         => [ 'set:name' ],
            'a slash'         => [ 'a/b' ],
            'empty'           => [ '' ],
            'only space'      => [ '   ' ],
            'square brackets' => [ 'x[0]' ],
            'a quote'         => [ 'x"onload' ],
        ];
    }

    /**
     * A slug becomes a meta key and a form field name both. One that would not survive
     * either is dropped whole rather than repaired: a silently rewritten slug files the
     * address under a key nothing reads back.
     */
    #[DataProvider( 'unusableSlugs' )]
    public function testASlugThatIsNotUsableAsAKeyIsDropped( string $slug ): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn( array $networks ): array => [
                ...$networks,
                $slug => [
                    'label' => 'Somewhere',
                    'icon'  => 'globe',
                ],
            ]
        );

        $this->assertSame( self::SHIPPED, array_keys( Social::networks() ) );
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function reservedSlugs(): array {
        return [
            'details' => [ 'details' ],
            'file'    => [ 'file' ],
        ];
    }

    /**
     * ks_team_ is shared with MetaKey. register_post_meta() adds a sanitiser to a key
     * rather than replacing the one already there, so a network on ks_team_details or
     * ks_team_file would run two incompatible sanitisers over one row — and the metabox
     * would write and delete it twice per save. The entry is dropped instead.
     */
    #[DataProvider( 'reservedSlugs' )]
    public function testASlugThatCollidesWithAKeyThePluginOwnsIsDropped( string $slug ): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn( array $networks ): array => [
                ...$networks,
                $slug => [
                    'label' => 'Somewhere',
                    'icon'  => 'globe',
                ],
            ]
        );

        $this->assertSame( self::SHIPPED, array_keys( Social::networks() ) );
    }

    /**
     * The rule is the composed key, not the slug: MetaKey::PageLink is stored as
     * `team_page_link`, so `ks_team_page_link` collides with nothing.
     */
    public function testASlugThatOnlyLooksLikeAFieldNameSurvives(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn( array $networks ): array => [
                ...$networks,
                'page_link' => [
                    'label' => 'Elsewhere',
                    'icon'  => 'website',
                ],
            ]
        );

        $this->assertSame( [ ...self::SHIPPED, 'page_link' ], array_keys( Social::networks() ) );
    }

    /** No shipped network may sit on a key MetaKey owns either — the list is checked as it ships. */
    public function testNoShippedNetworkCollidesWithAKeyThePluginOwns(): void {
        $reserved = array_map( static fn( MetaKey $key ): string => $key->key(), MetaKey::cases() );

        foreach ( array_keys( Social::networks() ) as $slug ) {
            $this->assertNotContains( Social::key( (string) $slug ), $reserved, $slug . ' lands on a key MetaKey owns' );
        }
    }

    /** A poor label beats an empty one: an unlabelled input is a field nobody can fill. */
    public function testAMissingLabelFallsBackToTheSlug(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn(): array => [
                'mastodon' => [ 'icon' => 'mastodon' ],
                'threads'  => [
                    'label' => '   ',
                    'icon'  => 'threads',
                ],
            ]
        );

        $networks = Social::networks();

        $this->assertSame( 'mastodon', $networks['mastodon']['label'] );
        $this->assertSame( 'threads', $networks['threads']['label'] );
    }

    /** Same rule for the icon: the slug is the id a site's own sprite most likely used. */
    public function testAMissingIconFallsBackToTheSlug(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn(): array => [
                'mastodon' => [ 'label' => 'Mastodon' ],
                'threads'  => [
                    'label' => 'Threads',
                    'icon'  => '',
                ],
            ]
        );

        $networks = Social::networks();

        $this->assertSame( 'mastodon', $networks['mastodon']['icon'] );
        $this->assertSame( 'threads', $networks['threads']['icon'] );
    }

    /** A bare string where an entry should be would otherwise reach a field name as "Array". */
    public function testAnEntryThatIsNotAnArrayIsStillDescribedInFull(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn(): array => [ 'mastodon' => 'https://mastodon.social/@jane' ]
        );

        $this->assertSame(
            [
                'mastodon' => [
                    'label'       => 'mastodon',
                    'placeholder' => '',
                    'icon'        => 'mastodon',
                ],
            ],
            Social::networks()
        );
    }

    /** A cell holding an array is emptied rather than cast into the string "Array". */
    public function testACellThatIsNotScalarIsEmptied(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn(): array => [
                'mastodon' => [
                    'label'       => [ 'Mastodon' ],
                    'placeholder' => [ 'https://mastodon.social' ],
                    'icon'        => [ 'mastodon' ],
                ],
            ]
        );

        $this->assertSame(
            [
                'mastodon' => [
                    'label'       => 'mastodon',
                    'placeholder' => '',
                    'icon'        => 'mastodon',
                ],
            ],
            Social::networks()
        );
    }

    /**
     * A slug spelled '404' arrives from the filter as an int key and goes back out as
     * one: PHP casts a numeric string array key to int, so harden() casting `(string)
     * $key` on the way in cannot keep it a string on the way out.
     *
     * Asserted as the int it really is rather than the string the docblock promises.
     * It survives — the key composes, the entry is described in full — but anything
     * typing a network slug as `string` has to cast it, which is what all() does when
     * it copies the key into its 'network' column.
     */
    public function testANumericSlugSurvivesButComesBackAsAnIntKey(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn(): array => [ '404' => [ 'label' => 'Nowhere' ] ]
        );

        $this->assertSame( [ 404 ], array_keys( Social::networks() ) );
        $this->assertSame( 'ks_team_404', Social::key( '404' ) );
    }

    public function testAFilterThatForgetsToReturnAnArrayLeavesNoNetworks(): void {
        $this->filter( 'ksTeamSocialNetworks', static fn(): string => 'telegram' );

        $this->assertSame( [], Social::networks() );
    }

    public function testAnUnsetNetworkReadsAsAnEmptyAddress(): void {
        $this->assertSame( '', Social::url( 7, 'telegram' ) );
    }

    /** As typed, minus the whitespace a paste brings with it. */
    public function testAStoredAddressIsTrimmed(): void {
        $this->store( 7, 'ks_team_telegram', "  https://t.me/jane\n" );

        $this->assertSame( 'https://t.me/jane', Social::url( 7, 'telegram' ) );
    }

    /** A row holding an array reads as blank, never as the string "Array". */
    public function testAStoredValueThatIsNotScalarReadsAsEmpty(): void {
        $this->store( 7, 'ks_team_telegram', [ 'https://t.me/jane' ] );

        $this->assertSame( '', Social::url( 7, 'telegram' ) );
    }

    /**
     * The list's order, not the order the rows were written in: a template walking
     * this prints the same icons in the same places on every member.
     */
    public function testProfilesComeBackInTheListsOrder(): void {
        $this->store( 7, 'ks_team_website', 'https://example.com/jane' );
        $this->store( 7, 'ks_team_telegram', 'https://t.me/jane' );
        $this->store( 7, 'ks_team_linkedin', 'https://linkedin.com/in/jane' );

        $this->assertSame(
            [ 'telegram', 'linkedin', 'website' ],
            array_column( Social::all( 7 ), 'network' )
        );
    }

    /** Only the ones with an address: a template walking this never tests for a blank. */
    public function testOnlyStoredNetworksAreProfiles(): void {
        $this->store( 7, 'ks_team_telegram', 'https://t.me/jane' );
        $this->store( 7, 'ks_team_instagram', '   ' );

        $profiles = Social::all( 7 );

        $this->assertCount( 1, $profiles );
        $this->assertSame(
            [
                'network' => 'telegram',
                'label'   => 'Telegram',
                'icon'    => 'telegram',
                'url'     => 'https://t.me/jane',
            ],
            $profiles[0]
        );
    }

    /** Read by position by a template's foreach; a gap would skip an icon. */
    public function testProfilesAreAListWithNoGaps(): void {
        $this->store( 7, 'ks_team_youtube', 'https://youtube.com/@jane' );
        $this->store( 7, 'ks_team_x', 'https://x.com/jane' );

        $this->assertTrue( array_is_list( Social::all( 7 ) ) );
    }

    public function testAMemberWithNoProfilesHasNone(): void {
        $this->assertSame( [], Social::all( 7 ) );
    }

    /** A filtered network is a profile like any other, icon slot included. */
    public function testAFilteredNetworkIsReadBackLikeAShippedOne(): void {
        $this->filter(
            'ksTeamSocialNetworks',
            static fn( array $networks ): array => [
                ...$networks,
                'tiktok' => [
                    'label' => 'TikTok',
                    'icon'  => 'tiktok',
                ],
            ]
        );

        $this->store( 7, 'ks_team_tiktok', 'https://tiktok.com/@jane' );

        $this->assertSame(
            [
                [
                    'network' => 'tiktok',
                    'label'   => 'TikTok',
                    'icon'    => 'tiktok',
                    'url'     => 'https://tiktok.com/@jane',
                ],
            ],
            Social::all( 7 )
        );
    }

    /** One listener per hook is all any of these needs; tearDown drops it. */
    private function filter( string $hook, callable $listener ): void {
        $GLOBALS['ksTeamTestFilters'][ $hook ] = $listener;
    }

    private function store( int $postId, string $key, mixed $value ): void {
        $GLOBALS['ksTeamTestPostMeta'][ $postId ][ $key ] = $value;
    }
}
