/**
 * Drag the rows of the departments list table into order; Admin\TermOrder localises
 * window.ksTeamTermOrder. A drop renumbers the whole taxonomy, so no offset travels
 * with it and a refused save is rolled back, not reloaded.
 */
( function ( window ) {
    'use strict';

    var settings = window.ksTeamTermOrder;
    var $ = window.jQuery;

    if ( ! settings || ! $ || ! $.fn || ! $.fn.sortable ) {
        return;
    }

    $( function () {
        var $list = $( '#the-list' );

        if ( ! $list.length || ! $list.find( '> tr' ).length ) {
            return;
        }

        function currentOrder() {
            return $list.find( '> tr' ).map( function () {
                return ( this.id || '' ).replace( settings.idPrefix, '' );
            } ).get().filter( Boolean );
        }

        function refuse( item ) {
            window.alert( settings.failed );

            // Through the item: `cancel` is only valid on the instance still holding the drag.
            $( item ).parent().sortable( 'cancel' );
        }

        $list.sortable( {
            items: '> tr',
            axis: 'y',
            cursor: 'move',
            opacity: 0.8,

            // 8px before a press counts as a drag, so names and row actions still open.
            distance: 8,

            // A dragged row leaves the table, so the clone carries the column widths.
            helper: function ( event, tr ) {
                var $cells = tr.children();
                var $clone = tr.clone();

                $clone.children().each( function ( i ) {
                    $( this ).width( $cells.eq( i ).width() );
                } );

                return $clone;
            },

            update: function ( event, ui ) {
                $list.css( 'opacity', '0.5' );

                var data = {
                    action: settings.action,
                    nonce: settings.nonce,
                    order: currentOrder()
                };

                $.post( settings.ajaxUrl, data ).done( function ( response ) {
                    if ( ! response || ! response.success ) {
                        refuse( ui.item );
                    }
                } ).fail( function () {
                    refuse( ui.item );
                } ).always( function () {
                    $list.css( 'opacity', '1' );
                } );
            }
        } );
    } );
}( window ) );
