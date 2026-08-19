<?php
/**
 * The slug history and the request path it is matched against.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Front\SlugRedirect;
use KonstantinSorokin\Team\Settings\Slug;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass( SlugRedirect::class )]
#[UsesClass( Slug::class )]
final class SlugRedirectTest extends TestCase {

    /**
     * @return array<string, array{0: mixed, 1: mixed, 2: mixed, 3: string}>
     */
    public static function pushes(): array {
        return [
            'the first move'           => [ '', 'team-members', 'team', 'team-members' ],
            'newest first'             => [ 'team-members', 'team', 'people', 'team,team-members' ],
            'a known slug moves up'    => [ 'people,team-members', 'team-members', 'team', 'team-members,people' ],
            'never twice in the list'  => [ 'team-members', 'team-members', 'team', 'team-members' ],
            'the sixth pushes one out' => [ 'a,b,c,d,e', 'f', 'g', 'f,a,b,c,d' ],
            'an unchanged value'       => [ 'a,b', 'team', 'team', 'a,b' ],
            'unchanged but for case'   => [ 'a,b', 'Team', 'team', 'a,b' ],
            'a non-string old'         => [ 'a,b', [ 'team' ], 'team-members', 'a,b' ],
            'a non-string new'         => [ 'a,b', 'team', null, 'a,b' ],
            'an unreadable old'        => [ 'a,b', 'команда', 'team', 'a,b' ],
            'a stored non-string'      => [ [ 'a' ], 'team', 'team-members', 'team' ],
            'the stored list cleaned'  => [ ' A , /b/ ,, a ', 'team', 'team-members', 'team,a,b' ],
        ];
    }

    #[DataProvider( 'pushes' )]
    public function testTheHistoryIsNewestFirstDeduplicatedAndCapped( mixed $stored, mixed $old, mixed $current, string $expected ): void {
        $this->assertSame( $expected, SlugRedirect::pushed( $stored, $old, $current ) );
    }

    /** The write is skipped on an equal answer, so the rule has to say "nothing happened" out loud. */
    public function testNothingToRecordAnswersTheStoredListUnchanged(): void {
        $this->assertSame( 'a,b', SlugRedirect::pushed( 'a,b', 'team', 'team' ) );
        $this->assertSame( '', SlugRedirect::pushed( '', 'team', 'team' ) );
    }

    public function testTheCapIsFiveAndIsAppliedOnReadingToo(): void {
        $this->assertSame( 5, SlugRedirect::HISTORY );
        $this->assertSame( [ 'a', 'b', 'c', 'd', 'e' ], SlugRedirect::slugs( 'a,b,c,d,e,f,g' ) );
    }

    /**
     * @return array<string, array{0: mixed, 1: array<int, string>}>
     */
    public static function paths(): array {
        return [
            'a query string'      => [ '/team-members/jane-doe/?utm_source=x', [ 'team-members', 'jane-doe' ] ],
            'a fragment'          => [ '/team-members/jane-doe/#bio', [ 'team-members', 'jane-doe' ] ],
            'a trailing slash'    => [ '/team-members/jane-doe/', [ 'team-members', 'jane-doe' ] ],
            'no trailing slash'   => [ '/team-members/jane-doe', [ 'team-members', 'jane-doe' ] ],
            'one segment'         => [ '/team-members/', [ 'team-members' ] ],
            'three segments'      => [ '/about/team/jane-doe/', [ 'about', 'team', 'jane-doe' ] ],
            'repeated slashes'    => [ '/team-members//jane-doe/', [ 'team-members', 'jane-doe' ] ],
            'an empty path'       => [ '/', [] ],
            'nothing at all'      => [ '', [] ],
            'only a query string' => [ '?p=12', [] ],
            'not a string'        => [ null, [] ],
        ];
    }

    #[DataProvider( 'paths' )]
    public function testTheRequestPathComesApartIntoSegments( mixed $requestUri, array $expected ): void {
        $this->assertSame( $expected, SlugRedirect::segments( $requestUri ) );
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<int, string>}>
     */
    public static function subdirectories(): array {
        return [
            'the install directory goes' => [ '/blog/team-members/jane-doe/', '/blog/', [ 'team-members', 'jane-doe' ] ],
            'the directory alone'        => [ '/blog/', 'blog', [] ],
            'a prefix is not a segment'  => [ '/blogroll/jane-doe/', 'blog', [ 'blogroll', 'jane-doe' ] ],
            'a path that lacks it'       => [ '/team-members/jane-doe/', 'blog', [ 'team-members', 'jane-doe' ] ],
        ];
    }

    #[DataProvider( 'subdirectories' )]
    public function testAnInstallInASubdirectoryIsSubtracted( string $requestUri, string $base, array $expected ): void {
        $this->assertSame( $expected, SlugRedirect::segments( $requestUri, $base ) );
    }

    /**
     * @return array<string, array{0: mixed, 1: array<int, string>}>
     */
    public static function requestPaths(): array {
        return [
            // A Cyrillic post_name is stored percent-encoded and arrives that way. This is
            // the path sanitize_text_field() used to empty, taking the 301 with it.
            'a percent-encoded name' => [ '/team-members/%D0%BE%D0%BB%D0%B5%D0%B3/', [ 'team-members', '%D0%BE%D0%BB%D0%B5%D0%B3' ] ],
            'lowercase octets'       => [ '/team-members/%d0%be%d0%bb%d0%b5%d0%b3/', [ 'team-members', '%d0%be%d0%bb%d0%b5%d0%b3' ] ],
            'a plain name'           => [ '/team-members/jane-doe/?utm_source=x', [ 'team-members', 'jane-doe' ] ],
            'an underscore'          => [ '/team-members/jane_doe/', [ 'team-members', 'jane_doe' ] ],
            'a space'                => [ '/team-members/jane doe/', [] ],
            'a stray percent'        => [ '/team-members/50%/', [] ],
            'a quote'                => [ '/team-members/jane"doe/', [] ],
            // parse_url() replaces control characters with an underscore, so the byte is
            // already gone by the time the pattern runs. Asserted, not assumed.
            'a null byte'            => [ "/team-members/jane\0doe/", [ 'team-members', 'jane_doe' ] ],
            'not a string'           => [ null, [] ],
        ];
    }

    /** The path reaches get_page_by_path() as the request spelled it, or not at all. */
    #[DataProvider( 'requestPaths' )]
    public function testARequestPathKeepsItsOctetsAndRefusesAnythingElse( mixed $requestUri, array $expected ): void {
        $this->assertSame( $expected, SlugRedirect::requestSegments( $requestUri ) );
    }

    /** End to end, as redirect() runs it: an indexed non-latin address still names its member. */
    public function testAPercentEncodedOldAddressStillNamesItsMember(): void {
        $segments = SlugRedirect::requestSegments( '/team-members/%D0%BE%D0%BB%D0%B5%D0%B3/', '' );

        $this->assertSame( '%D0%BE%D0%BB%D0%B5%D0%B3', SlugRedirect::memberName( $segments, [ 'team-members' ] ) );
    }

    public function testTheInstallDirectoryIsSubtractedFromAValidatedPathToo(): void {
        $this->assertSame(
            [ 'team-members', '%D0%BE%D0%BB%D0%B5%D0%B3' ],
            SlugRedirect::requestSegments( '/blog/team-members/%D0%BE%D0%BB%D0%B5%D0%B3/', 'blog' )
        );
    }

    /**
     * @return array<string, array{0: array<int, string>, 1: array<int, string>, 2: string}>
     */
    public static function oldAddresses(): array {
        return [
            'the remembered slug'   => [ [ 'team-members', 'jane-doe' ], [ 'team-members' ], 'jane-doe' ],
            'the second remembered' => [ [ 'people', 'jane-doe' ], [ 'team-members', 'people' ], 'jane-doe' ],
            'a nested slug'         => [ [ 'about', 'team', 'jane-doe' ], [ 'about/team' ], 'jane-doe' ],
            'a slug nobody knows'   => [ [ 'services', 'jane-doe' ], [ 'team-members' ], '' ],
            'the archive itself'    => [ [ 'team-members' ], [ 'team-members' ], '' ],
            'one segment too many'  => [ [ 'team-members', 'jane-doe', 'awards' ], [ 'team-members' ], '' ],
            'no history at all'     => [ [ 'team-members', 'jane-doe' ], [], '' ],
            'no path at all'        => [ [], [ 'team-members' ], '' ],
        ];
    }

    #[DataProvider( 'oldAddresses' )]
    public function testOnlyAnExactOldMemberAddressNamesAMember( array $segments, array $slugs, string $expected ): void {
        $this->assertSame( $expected, SlugRedirect::memberName( $segments, $slugs ) );
    }
}
