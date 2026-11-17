( function ( blocks, element, blockEditor, components, serverSideRender ) {
	var el = element.createElement;

	// Nahled vykresli server stejne jako na webu; Disabled brani odeslani formulare z editoru.
	blocks.registerBlockType( 'smartmailer/subscribe-form', {
		edit: function () {
			return el(
				'div',
				blockEditor.useBlockProps(),
				el( components.Disabled, null, el( serverSideRender, { block: 'smartmailer/subscribe-form' } ) )
			);
		},
		save: function () {
			return null;
		},
	} );
}( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.serverSideRender ) );
