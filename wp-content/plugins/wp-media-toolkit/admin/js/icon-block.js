/**
 * WP Media Toolkit: "Icon" block for the block editor (includes/icon-block.php). Plain JavaScript, no build step.
 *
 * - No icon yet: a placeholder with "Choose icon".
 * - The picker (a modal): search by name, filter by set, grid of icons (previews as <img>), "Load more".
 * - Sidebar: size, accessible name, link. Toolbar: alignment, "Replace icon".
 * - The icon itself is previewed with the server's own output (ServerSideRender), so the editor shows exactly
 *   what visitors get, incl. the text colour for SVG icons drawn with currentColor.
 * Texts use wp.i18n (text domain wp-media-toolkit).
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var be = wp.blockEditor;
	var c = wp.components;
	var apiFetch = wp.apiFetch;
	var addQueryArgs = wp.url.addQueryArgs;
	var ServerSideRender = wp.serverSideRender;
	var settings = window.wpmtIconBlock || {};

	/**
	 * The picker inside the modal.
	 *
	 * @param {Object}   props          Props.
	 * @param {Function} props.onSelect Called with the chosen icon ({ id, title, url, set }).
	 * @param {number}   props.current  ID of the current icon.
	 */
	function IconPicker( props ) {
		var searchState = useState( '' );
		var setState = useState( 0 );
		var setsState = useState( [] );
		var iconsState = useState( [] );
		var pageState = useState( 1 );
		var pagesState = useState( 0 );
		var loadingState = useState( true );
		var errorState = useState( false );

		var search = searchState[ 0 ];
		var set = setState[ 0 ];
		var icons = iconsState[ 0 ];
		var page = pageState[ 0 ];

		function load( nextPage, replace ) {
			loadingState[ 1 ]( true );
			errorState[ 1 ]( false );
			apiFetch( { path: addQueryArgs( '/wpmt/v1/icons', { search: search, set: set, page: nextPage } ) } )
				.then( function ( result ) {
					iconsState[ 1 ]( function ( previous ) {
						return replace ? result.icons : previous.concat( result.icons );
					} );
					pageState[ 1 ]( nextPage );
					pagesState[ 1 ]( result.pages );
				} )
				.catch( function () {
					errorState[ 1 ]( true );
				} )
				.then( function () {
					loadingState[ 1 ]( false );
				} );
		}

		// Sets, once.
		useEffect( function () {
			apiFetch( { path: '/wpmt/v1/icon-sets' } ).then( function ( result ) {
				setsState[ 1 ]( result );
			} );
		}, [] );

		// Icons: again after typing stops (300 ms) or when the set changes.
		useEffect(
			function () {
				var timer = setTimeout( function () {
					load( 1, true );
				}, 300 );
				return function () {
					clearTimeout( timer );
				};
			},
			[ search, set ]
		);

		var setOptions = [ { value: 0, label: __( 'All sets', 'wp-media-toolkit' ) } ].concat(
			setsState[ 0 ].map( function ( item ) {
				return { value: item.id, label: sprintf( '%1$s (%2$d)', item.name, item.count ) };
			} )
		);

		var content;
		if ( errorState[ 0 ] ) {
			content = el( c.Notice, { status: 'error', isDismissible: false }, __( 'The icons could not be loaded. Please try again.', 'wp-media-toolkit' ) );
		} else if ( ! loadingState[ 0 ] && ! icons.length ) {
			content = el(
				'div',
				{ className: 'wpmt-icon-picker__empty' },
				el( 'p', null, search || set ? __( 'No icons found.', 'wp-media-toolkit' ) : __( 'Your icon library is empty.', 'wp-media-toolkit' ) ),
				! search && ! set && settings.libraryUrl
					? el( c.Button, { variant: 'secondary', href: settings.libraryUrl, target: '_blank' }, __( 'Add icons to the library', 'wp-media-toolkit' ) )
					: null
			);
		} else {
			content = el(
				'div',
				{ className: 'wpmt-icon-picker__grid', role: 'listbox', 'aria-label': __( 'Icons', 'wp-media-toolkit' ) },
				icons.map( function ( icon ) {
					return el(
						'button',
						{
							key: icon.id,
							type: 'button',
							role: 'option',
							'aria-selected': icon.id === props.current,
							className: 'wpmt-icon-picker__item' + ( icon.id === props.current ? ' is-selected' : '' ),
							title: icon.set ? icon.title + ' (' + icon.set + ')' : icon.title,
							onClick: function () {
								props.onSelect( icon );
							},
						},
						el( 'img', { src: icon.url, alt: '', loading: 'lazy' } ),
						el( 'span', { className: 'wpmt-icon-picker__name' }, icon.title )
					);
				} )
			);
		}

		return el(
			'div',
			{ className: 'wpmt-icon-picker' },
			el(
				'div',
				{ className: 'wpmt-icon-picker__filters' },
				el( c.SearchControl, {
					value: search,
					onChange: searchState[ 1 ],
					label: __( 'Search icons', 'wp-media-toolkit' ),
					placeholder: __( 'Search icons', 'wp-media-toolkit' ),
					__nextHasNoMarginBottom: true,
				} ),
				el( c.SelectControl, {
					value: set,
					options: setOptions,
					label: __( 'Set', 'wp-media-toolkit' ),
					hideLabelFromVision: true,
					onChange: function ( value ) {
						setState[ 1 ]( parseInt( value, 10 ) || 0 );
					},
					__nextHasNoMarginBottom: true,
				} )
			),
			content,
			el(
				'div',
				{ className: 'wpmt-icon-picker__footer' },
				loadingState[ 0 ] ? el( c.Spinner ) : null,
				! loadingState[ 0 ] && page < pagesState[ 0 ]
					? el(
						c.Button,
						{
							variant: 'secondary',
							onClick: function () {
								load( page + 1, false );
							},
						},
						__( 'Load more', 'wp-media-toolkit' )
					)
					: null
			)
		);
	}

	function Edit( props ) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var modalState = useState( false );
		var open = function () {
			modalState[ 1 ]( true );
		};
		var close = function () {
			modalState[ 1 ]( false );
		};
		var blockProps = be.useBlockProps( { className: 'is-justified-' + attributes.justify } );

		var preview = attributes.iconId
			? el( ServerSideRender, {
				block: 'wpmt/icon',
				attributes: attributes,
				skipBlockSupportAttributes: true,
			} )
			: el(
				c.Placeholder,
				{
					icon: 'star-filled',
					label: __( 'Icon', 'wp-media-toolkit' ),
					instructions: __( 'Choose an icon from your icon library.', 'wp-media-toolkit' ),
				},
				el( c.Button, { variant: 'primary', onClick: open }, __( 'Choose icon', 'wp-media-toolkit' ) )
			);

		return el(
			Fragment,
			null,
			el(
				be.BlockControls,
				{ group: 'block' },
				el( be.AlignmentControl || be.AlignmentToolbar, {
					value: attributes.justify,
					onChange: function ( value ) {
						setAttributes( { justify: value || 'left' } );
					},
				} ),
				attributes.iconId
					? el( c.ToolbarButton, { icon: 'update', label: __( 'Replace icon', 'wp-media-toolkit' ), onClick: open } )
					: null
			),
			el(
				be.InspectorControls,
				null,
				el(
					c.PanelBody,
					{ title: __( 'Icon', 'wp-media-toolkit' ) },
					el(
						'p',
						null,
						el( c.Button, { variant: 'secondary', onClick: open }, attributes.iconId ? __( 'Replace icon', 'wp-media-toolkit' ) : __( 'Choose icon', 'wp-media-toolkit' ) )
					),
					el( c.RangeControl, {
						label: __( 'Size (px)', 'wp-media-toolkit' ),
						value: attributes.size,
						min: 8,
						max: 512,
						onChange: function ( value ) {
							setAttributes( { size: value || 48 } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					el( c.TextControl, {
						label: __( 'Accessible name', 'wp-media-toolkit' ),
						help: __( 'Read out by screen readers. Leave empty if the icon is only decoration.', 'wp-media-toolkit' ),
						value: attributes.label,
						onChange: function ( value ) {
							setAttributes( { label: value } );
						},
						__nextHasNoMarginBottom: true,
					} )
				),
				el(
					c.PanelBody,
					{ title: __( 'Link', 'wp-media-toolkit' ), initialOpen: !! attributes.url },
					el( c.TextControl, {
						label: __( 'Link address', 'wp-media-toolkit' ),
						type: 'url',
						placeholder: 'https://',
						value: attributes.url,
						onChange: function ( value ) {
							setAttributes( { url: value } );
						},
						__nextHasNoMarginBottom: true,
					} ),
					el( c.ToggleControl, {
						label: __( 'Open in a new tab', 'wp-media-toolkit' ),
						checked: attributes.newTab,
						onChange: function ( value ) {
							setAttributes( { newTab: value } );
						},
						__nextHasNoMarginBottom: true,
					} )
				)
			),
			el( 'div', blockProps, preview ),
			modalState[ 0 ]
				? el(
					c.Modal,
					{ title: __( 'Choose an icon', 'wp-media-toolkit' ), onRequestClose: close, className: 'wpmt-icon-modal' },
					el( IconPicker, {
						current: attributes.iconId,
						onSelect: function ( icon ) {
							setAttributes( { iconId: icon.id } );
							close();
						},
					} )
				)
				: null
		);
	}

	wp.blocks.registerBlockType( 'wpmt/icon', {
		apiVersion: 3,
		title: __( 'Icon', 'wp-media-toolkit' ),
		description: __( 'An icon from your icon library.', 'wp-media-toolkit' ),
		category: 'media',
		icon: 'star-filled',
		keywords: [ 'icon', 'svg', 'symbol' ],
		attributes: {
			iconId: { type: 'number', default: 0 },
			size: { type: 'number', default: 48 },
			label: { type: 'string', default: '' },
			justify: { type: 'string', default: 'left' },
			url: { type: 'string', default: '' },
			newTab: { type: 'boolean', default: false },
		},
		supports: {
			html: false,
			color: { text: true, background: true },
			spacing: { margin: true, padding: true },
		},
		edit: Edit,
		save: function () {
			return null;
		},
	} );
}( window.wp ) );
