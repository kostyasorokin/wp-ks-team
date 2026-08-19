/**
 * The file picker in the member box. Strings arrive from PHP as window.ksTeamFilePicker —
 * written here they would sit outside the POT file.
 */
( function () {
    'use strict';

    var strings = window.ksTeamFilePicker || {};

    function partOf( field, name ) {
        return field.querySelector( '[data-ks-file="' + name + '"]' );
    }

    /** Built as elements, not an HTML string: the name and URL come from the media library. */
    function chosen( field, attachment ) {
        var box = partOf( field, 'name' );
        var remove = partOf( field, 'remove' );

        if ( box ) {
            box.textContent = '';

            if ( attachment ) {
                var link = document.createElement( 'a' );

                link.href = attachment.url;
                link.target = '_blank';
                link.rel = 'noopener';
                link.textContent = attachment.title || attachment.filename || attachment.url;

                box.appendChild( link );
            } else {
                box.textContent = strings.empty || '';
            }
        }

        if ( remove ) {
            remove.style.display = attachment ? '' : 'none';
        }
    }

    function store( field, id ) {
        var input = partOf( field, 'input' );

        if ( input ) {
            input.value = id;
        }
    }

    function open( field ) {
        var frame = wp.media( {
            title: strings.title,
            button: { text: strings.button },
            multiple: false
        } );

        frame.on( 'select', function () {
            var attachment = frame.state().get( 'selection' ).first().toJSON();

            store( field, attachment.id );
            chosen( field, attachment );
        } );

        frame.open();
    }

    document.addEventListener( 'click', function ( event ) {
        var button = event.target.closest( '[data-ks-file="select"], [data-ks-file="remove"]' );

        if ( ! button ) {
            return;
        }

        var field = button.closest( '[data-ks-file="field"]' );

        if ( ! field ) {
            return;
        }

        event.preventDefault();

        if ( 'select' === button.getAttribute( 'data-ks-file' ) ) {
            open( field );

            return;
        }

        store( field, '' );
        chosen( field, null );
    } );
}() );
