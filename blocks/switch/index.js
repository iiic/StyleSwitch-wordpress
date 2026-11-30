/**
 * StyleSwitch for WordPress – the block in the editor.
 *
 * The block is rendered on the server ( Block::render() in includes/class-block.php ), the editor shows a preview of
 * the form control with the current settings. Plain JavaScript without a build step, the packages of WordPress come
 * from the global wp ( dependencies in index.asset.php ).
 */
( ( blocks, element, blockEditor, components, i18n, ServerSideRender ) => {
	'use strict';

	const el = element.createElement;
	const { __ } = i18n;
	const { InspectorControls, useBlockProps } = blockEditor;
	const { Disabled, PanelBody, SelectControl, TextControl } = components;

	blocks.registerBlockType( 'style-switch/switch', {
		edit: ( { attributes, setAttributes } ) => el(
			'div',
			useBlockProps(),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Settings', 'style-switch' ) },
					el( TextControl, {
						label: __( 'Title', 'style-switch' ),
						help: __( 'The caption of the form control. Empty: the caption from Settings → StyleSwitch.', 'style-switch' ),
						value: attributes.title,
						onChange: ( title ) => setAttributes( { title } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
					el( SelectControl, {
						label: __( 'Form control', 'style-switch' ),
						value: attributes.format,
						options: [
							{ value: 'switch', label: __( 'Switch (for two styles, otherwise a drop-down list)', 'style-switch' ) },
							{ value: 'select', label: __( 'Drop-down list', 'style-switch' ) },
							{ value: 'radioList', label: __( 'Radio buttons', 'style-switch' ) },
						],
						onChange: ( format ) => setAttributes( { format } ),
						__next40pxDefaultSize: true,
						__nextHasNoMarginBottom: true,
					} ),
					el(
						'p',
						{ className: 'components-base-control__help' },
						__( 'Only one switch is shown on a page. The other texts and the look are in Settings → StyleSwitch.', 'style-switch' )
					)
				)
			),
			// A preview only, the switch is built by StyleSwitch in the browser on the site.
			el( Disabled, null, el( ServerSideRender, { block: 'style-switch/switch', attributes } ) )
		),
		save: () => null,
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n, window.wp.serverSideRender );
