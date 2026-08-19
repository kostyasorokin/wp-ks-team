/**
 * The member details repeater; Metabox\DetailsMetabox prints the rows and the <template>.
 *
 * Fields are plain arrays — teamDetailLabel[], teamDetailValue[] — so adding, removing and
 * reordering needs no index bookkeeping: PHP pairs them by document order.
 */
( function () {
    'use strict';

    var box = document.querySelector( '.ks-team-details' );

    if ( ! box ) {
        return;
    }

    var rows = box.querySelector( '[data-repeater]' );
    var template = box.querySelector( '[data-template]' );

    function addRow() {
        if ( ! rows || ! template ) {
            return;
        }

        var row = template.content.firstElementChild.cloneNode( true );

        rows.appendChild( row );

        var first = row.querySelector( 'input' );

        if ( first ) {
            first.focus();
        }
    }

    function move( row, direction ) {
        var sibling = 'up' === direction ? row.previousElementSibling : row.nextElementSibling;

        if ( ! sibling ) {
            return;
        }

        'up' === direction
            ? row.parentNode.insertBefore( row, sibling )
            : row.parentNode.insertBefore( sibling, row );
    }

    box.addEventListener( 'click', function ( event ) {
        var target = event.target.closest( '[data-add], [data-remove], [data-move]' );

        if ( ! target ) {
            return;
        }

        event.preventDefault();

        if ( target.hasAttribute( 'data-add' ) ) {
            addRow();

            return;
        }

        var row = target.closest( '[data-row]' );

        if ( ! row ) {
            return;
        }

        if ( target.hasAttribute( 'data-move' ) ) {
            move( row, target.getAttribute( 'data-move' ) );

            return;
        }

        // Never remove the last row: an empty repeater leaves nothing to type into.
        var container = row.parentNode;

        if ( container.querySelectorAll( '[data-row]' ).length > 1 ) {
            row.remove();

            return;
        }

        row.querySelectorAll( 'input' ).forEach( function ( field ) {
            field.value = '';
        } );
    } );
}() );
