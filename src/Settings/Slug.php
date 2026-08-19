<?php
/**
 * A URL slug that cannot exist in an invalid state.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Settings;

use Stringable;

defined( 'ABSPATH' ) || exit;

final class Slug implements Stringable {

    private function __construct( public private(set) string $value ) {
    }

    public const MAX_LENGTH = 200;

    /** Not sanitize_key(): a rewrite slug may carry a slash, so about/team is valid. */
    #[\NoDiscard( 'clean() answers a question; discarding the answer changes nothing' )]
    public static function clean( string $raw ): string {
        $strip    = static fn( string $s ): string => (string) preg_replace( '#[^a-z0-9/_-]#', '', $s );
        $collapse = static fn( string $s ): string => (string) preg_replace( '#/+#', '/', $s );
        $unwrap   = static fn( string $s ): string => trim( $s, '/' );

        return $raw
                |> trim( ... )
                |> strtolower( ... )
                |> $strip
                |> $collapse
                |> $unwrap;
    }

    /**
     * Strict, for a value someone typed: whitespace and wrapping slashes are
     * forgiven, anything else the cleaner removes is a rejection.
     */
    #[\NoDiscard( 'a rejected slug has to be reported, not dropped' )]
    public static function tryFrom( string $raw ): ?self {
        $typed = trim( trim( $raw ), '/' );
        $clean = self::clean( $typed );

        return '' !== $clean
                && strtolower( $typed ) === $clean
                && strlen( $clean ) <= self::MAX_LENGTH
            ? new self( $clean )
            : null;
    }

    /**
     * Lenient, for a value already in the database: rejecting at read time
     * would take the site's URLs down.
     */
    #[\NoDiscard( 'coerce() answers a question; discarding the answer changes nothing' )]
    public static function coerce( string $raw ): ?self {
        $clean = self::clean( $raw );

        return '' !== $clean && strlen( $clean ) <= self::MAX_LENGTH ? new self( $clean ) : null;
    }

    public function __toString(): string {
        return $this->value;
    }
}
