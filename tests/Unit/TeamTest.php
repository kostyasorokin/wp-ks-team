<?php
/**
 * The theme-facing accessors, and the post password they answer behind.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

defined( 'ABSPATH' ) || exit;

use KonstantinSorokin\Team\Helpers\Team;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( Team::class )]
final class TeamTest extends TestCase {

    private const OPEN   = 31;
    private const LOCKED = 32;

    /** @return array<string, mixed> */
    private static function meta(): array {
        return [
            'team_role'        => 'Partner',
            'team_bio'         => 'Twelve years in military law',
            'team_phone'       => '(067) 123-45-67',
            'team_email'       => 'jane@example.com',
            'team_page_link'   => '1',
            'ks_team_telegram' => 'https://t.me/jane',
            'ks_team_file'     => '77',
            'ks_team_details'  => [
                [
                    'label' => 'Bar number',
                    'value' => '1234',
                ],
            ],
        ];
    }

    protected function setUp(): void {
        parent::setUp();

        $GLOBALS['ksTeamTestOptions'] = [ 'ksTeamMemberPages' => '1' ];

        $GLOBALS['ksTeamTestPosts'] = [
            self::OPEN   => [
                'title'   => 'Jane Doe',
                'url'     => 'https://example.com/team-members/jane-doe/',
                'excerpt' => 'The stored excerpt.',
                'photo'   => 'https://example.com/jane.jpg',
            ],
            self::LOCKED => [
                'title'    => 'John Roe',
                'url'      => 'https://example.com/team-members/john-roe/',
                'excerpt'  => 'The stored excerpt.',
                'photo'    => 'https://example.com/john.jpg',
                'password' => 'letmein',
            ],
        ];

        $GLOBALS['ksTeamTestPostMeta'] = [
            self::OPEN   => self::meta(),
            self::LOCKED => self::meta(),
        ];
    }

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestOptions']   = [];
        $GLOBALS['ksTeamTestPosts']     = [];
        $GLOBALS['ksTeamTestPostMeta']  = [];
        $GLOBALS['ksTeamTestHooks']     = [];
        $GLOBALS['ksTeamTestSanitized'] = [];

        parent::tearDown();
    }

    public function testAnOpenMemberAnswersWithTheirFields(): void {
        $this->assertSame( 'Partner', Team::role( self::OPEN ) );
        $this->assertSame( 'Twelve years in military law', Team::bio( self::OPEN ) );
        $this->assertCount( 1, Team::socials( self::OPEN ) );
        $this->assertCount( 1, Team::details( self::OPEN ) );
        $this->assertSame( 77, Team::fileId( self::OPEN ) );
    }

    /**
     * The set templates/single-member.php blanks, blanked at the source: a listing,
     * a shortcode and a block are read paths too, and none of them saw that gate.
     *
     * @return array<string, array{0: string, 1: string|int|array<mixed>}>
     */
    public static function withheld(): array {
        return [
            'job title'    => [ 'role', '' ],
            'card bio'     => [ 'bio', '' ],
            'phone'        => [ 'phone', '' ],
            'e-mail'       => [ 'email', '' ],
            'profile URLs' => [ 'socials', [] ],
            'details'      => [ 'details', [] ],
            'file id'      => [ 'fileId', 0 ],
            'file address' => [ 'fileUrl', '' ],
        ];
    }

    /** @param string|int|array<mixed> $blank */
    #[DataProvider( 'withheld' )]
    public function testAProtectedMemberWithholdsIt( string $accessor, string|int|array $blank ): void {
        $this->assertSame( $blank, Team::{$accessor}( self::LOCKED ) );
    }

    public function testACardOfAProtectedMemberCarriesNoMeta(): void {
        $card = Team::card( self::LOCKED );

        $this->assertSame( '', $card['role'] );
        $this->assertSame( '', $card['bio'] );
        $this->assertSame( '', $card['excerpt'] );
    }

    /**
     * The fallback, not the leak: core answers a protected post's excerpt with a
     * sentence of its own, and a card printed it as the member's biography.
     */
    public function testACardNeverPrintsCoresProtectedExcerptNotice(): void {
        $this->assertStringNotContainsString(
            'protected post',
            Team::card( self::LOCKED )['excerpt']
        );
    }

    /** Core lists a protected post and prints its featured image; the card follows core. */
    public function testACardOfAProtectedMemberStillCarriesTheNameAndThePhoto(): void {
        $card = Team::card( self::LOCKED );

        $this->assertSame( 'Protected: John Roe', $card['title'] );
        $this->assertSame( 'https://example.com/john.jpg', $card['photo'] );
        $this->assertSame( 'https://example.com/team-members/john-roe/', $card['url'] );
    }

    public function testACardOfAnOpenMemberIsUntouched(): void {
        $card = Team::card( self::OPEN );

        $this->assertSame( 'Partner', $card['role'] );
        $this->assertSame( 'Twelve years in military law', $card['bio'] );
        $this->assertSame( 'The stored excerpt.', $card['excerpt'] );
    }

    /** Entering the password lifts every accessor at once — one gate, one lever. */
    public function testTheRightPasswordLiftsTheGateForAllOfThem(): void {
        add_filter( 'post_password_required', static fn( mixed $required, mixed $post ): bool => false );

        $this->assertSame( 'Partner', Team::role( self::LOCKED ) );
        $this->assertSame( '(067) 123-45-67', Team::phone( self::LOCKED ) );
        $this->assertCount( 1, Team::socials( self::LOCKED ) );
    }
}
