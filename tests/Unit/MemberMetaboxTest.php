<?php
/**
 * The file picker in the member box: what the field offers, and what a save makes of it.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Meta\MetaKey;
use KonstantinSorokin\Team\Metabox\MemberMetabox;
use KonstantinSorokin\Team\Settings\Settings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use WP_Post;

#[CoversClass( MemberMetabox::class )]
#[UsesClass( Settings::class )]
#[UsesClass( MetaKey::class )]
final class MemberMetaboxTest extends TestCase {

    private const MEMBER     = 7;
    private const ATTACHMENT = 12;

    private MemberMetabox $box;

    protected function setUp(): void {
        parent::setUp();

        $GLOBALS['ksTeamTestPostTypes'][ self::MEMBER ]     = 'team';
        $GLOBALS['ksTeamTestPostTypes'][ self::ATTACHMENT ] = 'attachment';
        $GLOBALS['ksTeamTestPosts'][ self::ATTACHMENT ]     = [ 'title' => 'jane-cv.pdf' ];

        $this->box = new MemberMetabox( new Settings() );
    }

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestPostTypes'] = [];
        $GLOBALS['ksTeamTestPosts']     = [];
        $GLOBALS['ksTeamTestCaps']      = [];
        $GLOBALS['ksTeamTestPostMeta']  = [];
        $GLOBALS['ksTeamTestOptions']   = [];
        $GLOBALS['ksTeamTestSanitized'] = [];

        unset( $_POST['teamFile'] );

        parent::tearDown();
    }

    public function testAnEmptiedPickerClearsTheRow(): void {
        $this->store( self::ATTACHMENT );
        $this->mayRead( self::ATTACHMENT );

        $this->persistFile( '0' );

        $this->assertSame( '', $this->stored(), 'a picker the editor emptied has to delete the row' );
    }

    public function testAReadableAttachmentIsStored(): void {
        $this->mayRead( self::ATTACHMENT );

        $this->persistFile( (string) self::ATTACHMENT );

        $this->assertSame( self::ATTACHMENT, (int) $this->stored() );
    }

    /**
     * The one the finding is about: an administrator uploads the CV onto an author's
     * draft, the author saves an unrelated field, and the pointer must still be there.
     */
    public function testAFileThisUserMayNotReadSurvivesTheirSave(): void {
        $this->store( self::ATTACHMENT );

        $field = $this->fileField();

        $this->assertStringContainsString(
            'name="teamFile" value="' . self::ATTACHMENT . '"',
            $field,
            'the id has to be posted back, or the save reads the field as cleared'
        );

        $this->assertStringNotContainsString( 'jane-cv.pdf', $field, 'the file is named to somebody who may not open it' );

        $this->persistFile( (string) self::ATTACHMENT );

        $this->assertSame( self::ATTACHMENT, (int) $this->stored(), 'the save deleted a file this user was never shown' );
    }

    /** Counting upwards through the field must not attach somebody else's private upload. */
    public function testAnAttachmentThisUserMayNotReadIsNotStoredEither(): void {
        $this->persistFile( (string) self::ATTACHMENT );

        $this->assertSame( '', $this->stored() );
    }

    /** A page id would be offered as a download and 404. */
    public function testAnIdThatIsNoAttachmentLeavesTheStoredRowAlone(): void {
        $GLOBALS['ksTeamTestPostTypes'][99] = 'page';

        $this->store( self::ATTACHMENT );
        $this->mayRead( 99 );

        $this->persistFile( '99' );

        $this->assertSame( self::ATTACHMENT, (int) $this->stored() );
    }

    /**
     * A row pointing at something that is not an attachment is the same answer for
     * everybody, so the field offers it as empty and the next save tidies it away.
     */
    public function testAStoredIdThatIsNoAttachmentIsOfferedAsEmpty(): void {
        $GLOBALS['ksTeamTestPostTypes'][99] = 'page';

        $this->store( 99 );

        $this->assertStringContainsString( 'name="teamFile" value="0"', $this->fileField() );
    }

    private function fileField(): string {
        ob_start();

        ( new ReflectionMethod( MemberMetabox::class, 'fileField' ) )->invoke( $this->box, new WP_Post( self::MEMBER ) );

        return (string) ob_get_clean();
    }

    private function persistFile( string $posted ): void {
        $_POST['teamFile'] = $posted;

        ( new ReflectionMethod( MemberMetabox::class, 'persistFile' ) )->invoke( $this->box, self::MEMBER );
    }

    private function store( int $attachment ): void {
        $GLOBALS['ksTeamTestPostMeta'][ self::MEMBER ][ MetaKey::File->key() ] = $attachment;
    }

    private function stored(): string {
        return (string) ( $GLOBALS['ksTeamTestPostMeta'][ self::MEMBER ][ MetaKey::File->key() ] ?? '' );
    }

    private function mayRead( int $attachment ): void {
        $GLOBALS['ksTeamTestCaps'][] = 'read_post:' . $attachment;
    }
}
