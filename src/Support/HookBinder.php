<?php
/**
 * Turns #[Hook] attributes into WordPress registrations.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Support;

use KonstantinSorokin\Team\Attribute\Hook;
use ReflectionMethod;
use ReflectionObject;

defined( 'ABSPATH' ) || exit;

final class HookBinder {

    /**
     * Register every #[Hook]-marked public method on an object. Inherited methods
     * included, so an abstract base can declare a hook for all its subclasses.
     */
    public static function bind( object $service ): void {
        foreach ( ( new ReflectionObject( $service ) )->getMethods( ReflectionMethod::IS_PUBLIC ) as $method ) {
            foreach ( $method->getAttributes( Hook::class ) as $attribute ) {
                $hook = $attribute->newInstance();

                // add_filter, not add_action: one registry, and a method that returns
                // a value then works either way.
                add_filter(
                    $hook->name,
                    $method->getClosure( $service ),
                    $hook->priority,
                    $hook->args
                );
            }
        }
    }
}
