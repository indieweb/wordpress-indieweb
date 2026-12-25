( function ( wp ) {
	'use strict';
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var labels = window.indiewebIndieMark || {};
	wp.blocks.registerBlockType( 'indieweb/indiemark', {
		edit: function ( props ) {
			var overrides = props.attributes.overrides || {};
			return el( wp.element.Fragment, null,
				el( wp.blockEditor.InspectorControls, null,
					el( wp.components.PanelBody, { title: __( 'IndieMark', 'indieweb' ) },
						el( wp.components.SelectControl, {
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
							label: __( 'Level', 'indieweb' ), value: props.attributes.level,
							options: [ { label: __( 'Detect automatically', 'indieweb' ), value: 'auto' } ].concat(
								[ 0, 1, 2, 3, 4, 5 ].map( function ( level ) {
									return { label: wp.i18n.sprintf( __( 'Level %d', 'indieweb' ), level ), value: String( level ) };
								} )
							),
							onChange: function ( value ) { props.setAttributes( { level: value } ); }
						} ),
						el( wp.components.ToggleControl, {
							__nextHasNoMarginBottom: true,
							label: __( 'Show criteria', 'indieweb' ), checked: props.attributes.details,
							help: __( 'List the criteria of each level and what implements them.', 'indieweb' ),
							onChange: function ( value ) { props.setAttributes( { details: value } ); }
						} )
					),
					el( wp.components.PanelBody, { title: __( 'Criteria', 'indieweb' ), initialOpen: false },
						Object.keys( labels ).map( function ( key ) {
							return el( wp.components.SelectControl, {
								__nextHasNoMarginBottom: true,
								__next40pxDefaultSize: true,
								key: key, label: labels[ key ], value: overrides[ key ] || '',
								options: [
									{ label: __( 'Detect automatically', 'indieweb' ), value: '' },
									{ label: __( 'Met', 'indieweb' ), value: 'yes' },
									{ label: __( 'Not met', 'indieweb' ), value: 'no' }
								],
								onChange: function ( value ) {
									var next = Object.assign( {}, overrides );
									if ( value ) { next[ key ] = value; } else { delete next[ key ]; }
									props.setAttributes( { overrides: next } );
								}
							} );
						} )
					)
				),
				el( 'div', wp.blockEditor.useBlockProps(),
					el( wp.serverSideRender, { block: 'indieweb/indiemark', attributes: props.attributes, skipBlockSupportAttributes: true } )
				)
			);
		},
		save: function () { return null; }
	} );
} )( window.wp );
