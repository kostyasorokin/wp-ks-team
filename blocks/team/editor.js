/**
 * The team block, in the editor. No build step: createElement, not JSX.
 */
( function ( wp ) {
    'use strict';

    if (
        ! wp ||
        ! wp.blocks ||
        ! wp.element ||
        ! wp.blockEditor ||
        ! wp.components ||
        ! wp.data ||
        ! wp.i18n ||
        ! wp.serverSideRender
    ) {
        return;
    }

    var el = wp.element.createElement;
    var Fragment = wp.element.Fragment;
    var __ = wp.i18n.__;

    var InspectorControls = wp.blockEditor.InspectorControls;
    var useBlockProps = wp.blockEditor.useBlockProps;

    var PanelBody = wp.components.PanelBody;
    var RangeControl = wp.components.RangeControl;
    var SelectControl = wp.components.SelectControl;

    var NAME = 'ks-team/team';

    var MAX_LIMIT = 48;

    /** Printed by Front\Shortcode::register(): KS_TEAM_TAXONOMY is redefinable in PHP. */
    var TAXONOMY = ( window.ksTeamBlock && window.ksTeamBlock.taxonomy ) || '';

    // 100 is the most the terms endpoint serves in one page.
    var QUERY = {
        per_page: 100,
        orderby: 'name',
        order: 'asc',
        _fields: 'id,name,slug'
    };

    /**
     * Every department, or [] while they load. Readable only while the taxonomy is
     * registered with show_in_rest.
     *
     * @return {Array} Term records.
     */
    function useDepartments() {
        return wp.data.useSelect( function ( select ) {
            if ( '' === TAXONOMY ) {
                return [];
            }

            return select( 'core' ).getEntityRecords( 'taxonomy', TAXONOMY, QUERY ) || [];
        }, [] );
    }

    /**
     * @param {Function} setAttributes Setter the editor passed to edit().
     * @param {string}   name          Attribute to write.
     *
     * @return {Function} Handler for a control's onChange.
     */
    function writes( setAttributes, name ) {
        return function ( value ) {
            var attributes = {};

            attributes[ name ] = value;

            setAttributes( attributes );
        };
    }

    /**
     * @param {Array}  terms   Term records.
     * @param {string} current Stored slug.
     *
     * @return {Array} Options for the department select.
     */
    function departmentOptions( terms, current ) {
        var options = [ { label: __( 'All departments', 'ks-team' ), value: '' } ];
        var stored = false;

        terms.forEach( function ( term ) {
            options.push( { label: term.name, value: term.slug } );

            if ( term.slug === current ) {
                stored = true;
            }
        } );

        // Terms still loading, or a department since renamed: without this the select
        // reads "All departments" while the block is in fact filtered.
        if ( '' !== current && ! stored ) {
            options.push( { label: current, value: current } );
        }

        return options;
    }

    /**
     * @param {Object}   attributes    Current attribute values.
     * @param {Function} setAttributes Setter the editor passed to edit().
     * @param {Array}    departments   Term records.
     *
     * @return {Object} The inspector element.
     */
    function controls( attributes, setAttributes, departments ) {
        var fields = [
            el( SelectControl, {
                key: 'show',
                label: __( 'Show', 'ks-team' ),
                value: attributes.show,
                options: [
                    { label: __( 'Team members', 'ks-team' ), value: 'members' },
                    { label: __( 'Departments', 'ks-team' ), value: 'departments' }
                ],
                onChange: writes( setAttributes, 'show' ),
                __next40pxDefaultSize: true,
                __nextHasNoMarginBottom: true
            } )
        ];

        // Only for a list of members: departments narrowed to one department is that
        // department, and the field would do nothing.
        if ( 'departments' !== attributes.show ) {
            fields.push(
                el( SelectControl, {
                    key: 'department',
                    label: __( 'Department', 'ks-team' ),
                    value: attributes.department,
                    options: departmentOptions( departments, attributes.department ),
                    onChange: writes( setAttributes, 'department' ),
                    __next40pxDefaultSize: true,
                    __nextHasNoMarginBottom: true
                } )
            );
        }

        fields.push(
            el( RangeControl, {
                key: 'limit',
                label: __( 'How many', 'ks-team' ),
                help: __( 'Zero shows all of them.', 'ks-team' ),
                value: attributes.limit,
                min: 0,
                max: MAX_LIMIT,
                onChange: writes( setAttributes, 'limit' ),
                __next40pxDefaultSize: true,
                __nextHasNoMarginBottom: true
            } ),
            el( RangeControl, {
                key: 'columns',
                label: __( 'Columns', 'ks-team' ),
                value: attributes.columns,
                min: 1,
                max: 4,
                onChange: writes( setAttributes, 'columns' ),
                __next40pxDefaultSize: true,
                __nextHasNoMarginBottom: true
            } )
        );

        return el(
            InspectorControls,
            null,
            el( PanelBody, { title: __( 'List', 'ks-team' ) }, fields )
        );
    }

    wp.blocks.registerBlockType( NAME, {
        edit: function ( props ) {
            // Both hooks run on every render, before anything branches on an attribute.
            var departments = useDepartments();
            var blockProps = useBlockProps();

            return el(
                Fragment,
                null,
                controls( props.attributes, props.setAttributes, departments ),
                el(
                    'div',
                    blockProps,
                    el( wp.serverSideRender, {
                        block: NAME,
                        attributes: props.attributes
                    } )
                )
            );
        },

        /** Nothing is saved: the list is built each time the page is served. */
        save: function () {
            return null;
        }
    } );
} )( window.wp );
