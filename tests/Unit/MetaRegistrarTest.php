<?php
/**
 * Meta sanitisation.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare(strict_types=1);

namespace KonstantinSorokin\Team\Tests\Unit;

use KonstantinSorokin\Team\Meta\MetaRegistrar;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass( MetaRegistrar::class )]
final class MetaRegistrarTest extends TestCase {

    protected function setUp(): void {
        parent::setUp();

        $GLOBALS['ksTeamTestSanitized'] = [];
    }

    protected function tearDown(): void {
        $GLOBALS['ksTeamTestSanitized'] = [];

        parent::tearDown();
    }

    public function testDetailsKeepThePairsTheyAreGiven(): void {
        $this->assertSame(
            [
                [
                    'label' => 'Licence number',
                    'value' => 'ХА 001234',
                ],
                [
                    'label' => 'Languages',
                    'value' => 'Ukrainian, English',
                ],
            ],
            MetaRegistrar::sanitizeDetails(
                [
                    [
                        'label' => 'Licence number',
                        'value' => 'ХА 001234',
                    ],
                    [
                        'label' => 'Languages',
                        'value' => 'Ukrainian, English',
                    ],
                ]
            )
        );
    }

    /** Rows are stored as a list and read back by position; a gap makes $details[1] miss. */
    public function testDetailsReturnAListWithNoGaps(): void {
        $rows = MetaRegistrar::sanitizeDetails(
            [
                [
                    'label' => '',
                    'value' => '',
                ],
                [
                    'label' => 'Kept',
                    'value' => 'Yes',
                ],
                [
                    'label' => '   ',
                    'value' => "\n\t ",
                ],
                [
                    'label' => 'Also kept',
                    'value' => 'Yes',
                ],
            ]
        );

        $this->assertTrue( array_is_list( $rows ) );
        $this->assertSame( [ 'Kept', 'Also kept' ], array_column( $rows, 'label' ) );
    }

    /** A row nobody filled in on either side is a row nobody added. */
    public function testARowBlankOnBothSidesIsDropped(): void {
        $this->assertSame(
            [],
            MetaRegistrar::sanitizeDetails(
                [
                    [],
                    [
                        'label' => '',
                        'value' => '',
                    ],
                    [
                        'label' => '   ',
                        'value' => "\n",
                    ],
                ]
            )
        );
    }

    /**
     * One half is enough. Unlike the retired links repeater — where a label with
     * nowhere to point was dead text — half a detail is a line an editor came back
     * to finish, and dropping it would delete their work on save.
     */
    public function testARowWithOnlyALabelIsKept(): void {
        $this->assertSame(
            [
                [
                    'label' => 'Years of practice',
                    'value' => '',
                ],
            ],
            MetaRegistrar::sanitizeDetails( [ [ 'label' => 'Years of practice' ] ] )
        );
    }

    public function testARowWithOnlyAValueIsKept(): void {
        $this->assertSame(
            [
                [
                    'label' => '',
                    'value' => 'ХА 001234',
                ],
            ],
            MetaRegistrar::sanitizeDetails( [ [ 'value' => 'ХА 001234' ] ] )
        );
    }

    public function testDetailsSkipRowsThatAreNotArrays(): void {
        $this->assertSame(
            [
                [
                    'label' => 'The only real row.',
                    'value' => 'Yes',
                ],
            ],
            MetaRegistrar::sanitizeDetails(
                [
                    'a string where a row should be',
                    42,
                    null,
                    [
                        'label' => 'The only real row.',
                        'value' => 'Yes',
                    ],
                ]
            )
        );
    }

    /** A repeater posting name="details[0][label][]" would otherwise store the string "Array". */
    public function testDetailsEmptyACellThatIsNotScalar(): void {
        $this->assertSame(
            [
                [
                    'label' => '',
                    'value' => 'ХА 001234',
                ],
            ],
            MetaRegistrar::sanitizeDetails(
                [
                    [
                        'label' => [ 'nested', 'input' ],
                        'value' => 'ХА 001234',
                    ],
                ]
            )
        );
    }

    /** Both cells nested is both cells empty, which is a row nobody filled in. */
    public function testARowWhoseCellsAreBothNonScalarIsDropped(): void {
        $this->assertSame(
            [],
            MetaRegistrar::sanitizeDetails(
                [
                    [
                        'label' => [ 'Licence number' ],
                        'value' => [ 'ХА 001234' ],
                    ],
                ]
            )
        );
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function notDetails(): array {
        return [
            'null'      => [ null ],
            'a string'  => [ 'label: value' ],
            'an int'    => [ 42 ],
            'an object' => [ new \stdClass() ],
            'false'     => [ false ],
        ];
    }

    /** register_post_meta() hands the sanitiser whatever was submitted, array or not. */
    #[DataProvider( 'notDetails' )]
    public function testDetailsOfSomethingThatIsNotAnArrayAreEmpty( mixed $value ): void {
        $this->assertSame( [], MetaRegistrar::sanitizeDetails( $value ) );
    }

    /** A row keyed by name rather than by position still comes back as a list. */
    public function testAnAssociativeRowSetIsReindexed(): void {
        $rows = MetaRegistrar::sanitizeDetails(
            [
                'licence'   => [
                    'label' => 'Licence number',
                    'value' => 'ХА 001234',
                ],
                'languages' => [
                    'label' => 'Languages',
                    'value' => 'Ukrainian',
                ],
            ]
        );

        $this->assertTrue( array_is_list( $rows ) );
        $this->assertCount( 2, $rows );
    }

    /**
     * Both halves are text and both go through the text sanitiser, label first. This is
     * "Licence number — ХА 001234", not a link and not markup: neither column may reach
     * esc_url_raw() or wp_kses_post(). The stubs log rather than escape — see the
     * bootstrap; escaping itself is WordPress's to get right.
     */
    public function testEachColumnIsCleanedByTheTextSanitiser(): void {
        MetaRegistrar::sanitizeDetails(
            [
                [
                    'label' => 'Licence number',
                    'value' => 'ХА 001234',
                ],
            ]
        );

        $this->assertSame(
            [
                [ 'sanitize_text_field', 'Licence number' ],
                [ 'sanitize_text_field', 'ХА 001234' ],
            ],
            $GLOBALS['ksTeamTestSanitized']
        );
    }

    /**
     * Cleaned before it is judged, so a cell holding nothing but a stripped tag counts
     * as the blank it turns into rather than keeping the row alive.
     */
    public function testBothCellsAreCleanedBeforeTheRowIsJudged(): void {
        MetaRegistrar::sanitizeDetails( [ [ 'label' => 'Years of practice' ] ] );

        $this->assertSame(
            [
                [ 'sanitize_text_field', 'Years of practice' ],
                [ 'sanitize_text_field', '' ],
            ],
            $GLOBALS['ksTeamTestSanitized']
        );
    }

    /**
     * Stored as given, whitespace and all: only the emptiness test trims. A label lined
     * up with spaces by an editor is theirs to keep, and sanitize_text_field() is what
     * decides the rest.
     */
    public function testAKeptCellIsNotTrimmedOnTheWayIn(): void {
        $rows = MetaRegistrar::sanitizeDetails(
            [
                [
                    'label' => '  Licence number  ',
                    'value' => '  ХА 001234  ',
                ],
            ]
        );

        $this->assertSame( '  Licence number  ', $rows[0]['label'] );
        $this->assertSame( '  ХА 001234  ', $rows[0]['value'] );
    }

    /**
     * @return array<string, array{0: mixed, 1: string}>
     */
    public static function flags(): array {
        return [
            'the stored on'  => [ '1', '1' ],
            'the stored off' => [ '0', '' ],
            'empty'          => [ '', '' ],
            'only space'     => [ '  ', '' ],
            'a raw checkbox' => [ 'on', '1' ],
            'an int one'     => [ 1, '1' ],
            'an int zero'    => [ 0, '' ],
            'null'           => [ null, '' ],
            'an array'       => [ [ '1' ], '' ],
            'an object'      => [ new \stdClass(), '' ],
        ];
    }

    /** '1' or '', never a third shape: the templates test for exactly those two. */
    #[DataProvider( 'flags' )]
    public function testAFlagLandsInOneOfTwoShapes( mixed $value, string $expected ): void {
        $this->assertSame( $expected, MetaRegistrar::sanitizeFlag( $value ) );
    }

    /**
     * The links repeater is retired and its sanitiser went with it. A member's profiles
     * are fixed per-network keys now — see Meta\Social — and the four stored rows were
     * migrated separately.
     */
    public function testTheRetiredLinksSanitiserIsGone(): void {
        $this->assertFalse( method_exists( MetaRegistrar::class, 'sanitizeLinks' ) );
    }
}
