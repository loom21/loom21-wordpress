/**
 * The Loom21 Buy button block, in the editor. Plain JavaScript on WordPress's globals: no build step.
 * The page itself is rendered by PHP (Loom21_BB_Render::render_block), so the block saves only its attributes.
 */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var Fragment = wp.element.Fragment;
	var __ = wp.i18n.__;
	var sprintf = wp.i18n.sprintf;
	var apiFetch = wp.apiFetch;
	var addQueryArgs = wp.url.addQueryArgs;
	var useDebounce = wp.compose.useDebounce;
	var blockEditor = wp.blockEditor;
	var c = wp.components;

	var NS = '/loom21-buy-button/v1';

	/** The editor's words for the API's error codes. */
	function problem( code, origin ) {
		switch ( code ) {
			case 'loom21_no_key':
			case 'no_key':
				return __( 'Add your publishable key in Settings → Loom21 Buy button first.', 'loom21-buy-button' );
			case 'loom21_invalid_key':
			case 'invalid_key':
				return __( 'Loom21 doesn\'t accept the key in the settings: it may have been rolled or revoked.', 'loom21-buy-button' );
			case 'origin_not_allowed':
				return sprintf(
					/* translators: %s: this site's address. */
					__( 'This site isn\'t in the storefront\'s Allowed websites, so the button won\'t take orders here. Add %s in Loom21: Online store → your storefront → Developer.', 'loom21-buy-button' ),
					origin
				);
			case 'loom21_not_found':
				return __( 'This product isn\'t published on the storefront. Publish it in Loom21, or choose another.', 'loom21-buy-button' );
			case 'loom21_rate_limited':
				return __( 'Loom21 asked to slow down. Try again in a minute.', 'loom21-buy-button' );
			default:
				return __( 'Couldn\'t reach Loom21. Try again in a moment.', 'loom21-buy-button' );
		}
	}

	function errorCode( error ) {
		return ( error && error.code ) || 'unreachable';
	}

	/** Settings / show / hide, for a choice that falls back to the plugin's settings. */
	function triOptions() {
		return [
			{ value: '', label: __( 'As in the settings', 'loom21-buy-button' ) },
			{ value: 'show', label: __( 'Show', 'loom21-buy-button' ) },
			{ value: 'hide', label: __( 'Hide', 'loom21-buy-button' ) },
		];
	}

	function ProductPicker( props ) {
		var queryState = useState( '' );
		var query = queryState[ 0 ];
		var setQuery = queryState[ 1 ];
		var listState = useState( [] );
		var list = listState[ 0 ];
		var setList = listState[ 1 ];
		var errorState = useState( null );
		var error = errorState[ 0 ];
		var setError = errorState[ 1 ];
		var loadingState = useState( false );
		var loading = loadingState[ 0 ];
		var setLoading = loadingState[ 1 ];
		var setQueryLater = useDebounce( setQuery, 300 );

		useEffect(
			function () {
				var live = true;
				setLoading( true );
				apiFetch( { path: addQueryArgs( NS + '/products', { q: query } ) } )
					.then( function ( items ) {
						if ( live ) {
							setList( items );
							setError( null );
						}
					} )
					.catch( function ( e ) {
						if ( live ) {
							setError( errorCode( e ) );
						}
					} )
					.finally( function () {
						if ( live ) {
							setLoading( false );
						}
					} );
				return function () {
					live = false;
				};
			},
			[ query ]
		);

		var options = list.map( function ( p ) {
			return {
				value: p.slug || String( p.id ),
				label: p.available ? p.name : sprintf( /* translators: %s: a product's name. */ __( '%s (sold out)', 'loom21-buy-button' ), p.name ),
			};
		} );

		return el(
			Fragment,
			null,
			el( c.ComboboxControl, {
				label: __( 'Product', 'loom21-buy-button' ),
				help: loading
					? __( 'Searching…', 'loom21-buy-button' )
					: __( 'Your products published on the storefront. Type to search.', 'loom21-buy-button' ),
				value: props.value,
				options: options,
				onFilterValueChange: setQueryLater,
				onChange: function ( slug ) {
					var picked = list.filter( function ( p ) {
						return ( p.slug || String( p.id ) ) === slug;
					} )[ 0 ];
					props.onPick( slug || '', picked ? picked.name : '' );
				},
			} ),
			error ? el( c.Notice, { status: 'error', isDismissible: false }, problem( error ) ) : null,
			! error && ! loading && list.length === 0
				? el(
						'p',
						{ className: 'loom21-bb-hint' },
						query
							? __( 'No published product matches.', 'loom21-buy-button' )
							: __( 'No product is published on this storefront yet. In Loom21: Products, tick one, then Publish to storefront.', 'loom21-buy-button' )
				  )
				: null
		);
	}

	function Edit( props ) {
		var a = props.attributes;
		var set = props.setAttributes;
		var blockProps = blockEditor.useBlockProps( { className: 'loom21-bb-editor' } );

		var statusState = useState( null );
		var status = statusState[ 0 ];
		var setStatus = statusState[ 1 ];
		var productState = useState( null );
		var product = productState[ 0 ];
		var setProduct = productState[ 1 ];
		var productErrorState = useState( null );
		var productError = productErrorState[ 0 ];
		var setProductError = productErrorState[ 1 ];
		var pickingState = useState( ! a.product );
		var picking = pickingState[ 0 ];
		var setPicking = pickingState[ 1 ];

		useEffect( function () {
			apiFetch( { path: NS + '/status' } )
				.then( setStatus )
				.catch( function () {
					setStatus( { ok: false, code: 'unreachable' } );
				} );
		}, [] );

		useEffect(
			function () {
				if ( ! a.product || ( status && status.code === 'no_key' ) ) {
					setProduct( null );
					return;
				}
				var live = true;
				apiFetch( { path: NS + '/products/' + encodeURIComponent( a.product ) } )
					.then( function ( p ) {
						if ( live ) {
							setProduct( p );
							setProductError( null );
							if ( p.name && p.name !== a.productName ) {
								set( { productName: p.name } );
							}
						}
					} )
					.catch( function ( e ) {
						if ( live ) {
							setProduct( null );
							setProductError( errorCode( e ) );
						}
					} );
				return function () {
					live = false;
				};
			},
			[ a.product, status && status.code ]
		);

		var settingsUrl = ( status && status.settingsUrl ) || 'options-general.php?page=loom21-buy-button';

		var inspector = el(
			blockEditor.InspectorControls,
			null,
			el(
				c.PanelBody,
				{ title: __( 'Button', 'loom21-buy-button' ) },
				el( c.TextControl, {
					label: __( 'Button text', 'loom21-buy-button' ),
					help: __( 'Empty: as in the settings.', 'loom21-buy-button' ),
					value: a.label,
					maxLength: 40,
					onChange: function ( v ) {
						set( { label: v } );
					},
				} ),
				el( c.TextControl, {
					label: __( 'Starting quantity', 'loom21-buy-button' ),
					type: 'number',
					min: 1,
					max: 999,
					value: String( a.quantity || 1 ),
					onChange: function ( v ) {
						var n = parseInt( v, 10 );
						set( { quantity: n > 0 ? Math.min( n, 999 ) : 1 } );
					},
				} ),
				el( c.SelectControl, {
					label: __( 'Price under the button', 'loom21-buy-button' ),
					value: a.showPrice,
					options: triOptions(),
					onChange: function ( v ) {
						set( { showPrice: v } );
					},
				} ),
				el( c.SelectControl, {
					label: __( 'Quantity choice in the checkout', 'loom21-buy-button' ),
					value: a.showQuantity,
					options: triOptions(),
					onChange: function ( v ) {
						set( { showQuantity: v } );
					},
				} ),
				el( c.SelectControl, {
					label: __( 'Prices in', 'loom21-buy-button' ),
					value: a.priceDisplay,
					options: [
						{ value: '', label: __( 'As in the settings', 'loom21-buy-button' ) },
						{ value: 'both', label: __( 'Your currency and sats', 'loom21-buy-button' ) },
						{ value: 'fiat', label: __( 'Your currency only', 'loom21-buy-button' ) },
						{ value: 'sats', label: __( 'Sats only', 'loom21-buy-button' ) },
					],
					onChange: function ( v ) {
						set( { priceDisplay: v } );
					},
				} ),
				el( c.SelectControl, {
					label: __( 'Checkout theme', 'loom21-buy-button' ),
					value: a.theme,
					options: [
						{ value: '', label: __( 'As in the settings', 'loom21-buy-button' ) },
						{ value: 'auto', label: __( 'Follow light or dark mode', 'loom21-buy-button' ) },
						{ value: 'light', label: __( 'Light', 'loom21-buy-button' ) },
						{ value: 'dark', label: __( 'Dark', 'loom21-buy-button' ) },
					],
					onChange: function ( v ) {
						set( { theme: v } );
					},
				} )
			),
			el(
				c.PanelBody,
				{ title: __( 'Colour', 'loom21-buy-button' ), initialOpen: false },
				el( c.ColorPalette, {
					value: a.accent || undefined,
					clearable: true,
					disableCustomColors: false,
					enableAlpha: false,
					onChange: function ( v ) {
						set( { accent: /^#([0-9a-f]{3}){1,2}$/i.test( v || '' ) ? v : '' } );
					},
				} ),
				el( 'p', { className: 'loom21-bb-hint' }, __( 'Empty: as in the settings.', 'loom21-buy-button' ) )
			)
		);

		var body;
		if ( ! status ) {
			body = el( c.Spinner );
		} else if ( status.code === 'no_key' ) {
			body = el(
				Fragment,
				null,
				el( 'p', null, problem( 'no_key' ) ),
				el( c.Button, { variant: 'primary', href: settingsUrl, target: '_blank' }, __( 'Open the settings', 'loom21-buy-button' ) )
			);
		} else if ( picking || ! a.product ) {
			body = el( ProductPicker, {
				value: a.product,
				onPick: function ( slug, name ) {
					set( { product: slug, productName: name } );
					if ( slug ) {
						setPicking( false );
					}
				},
			} );
		} else {
			var name = ( product && product.name ) || a.productName || a.product;
			body = el(
				'div',
				{ className: 'loom21-bb-card' },
				product && product.image ? el( 'img', { src: product.image, alt: '', className: 'loom21-bb-thumb' } ) : null,
				el(
					'div',
					{ className: 'loom21-bb-info' },
					el( 'strong', null, name ),
					product && ! product.available ? el( 'span', { className: 'loom21-bb-soldout' }, __( 'Sold out', 'loom21-buy-button' ) ) : null,
					el(
						'span',
						{ className: 'loom21-bb-button', style: a.accent ? { background: a.accent } : undefined },
						a.label || __( 'Buy now', 'loom21-buy-button' )
					),
					el( 'span', { className: 'loom21-bb-hint' }, __( 'The live button, with its price and stock, shows on the page.', 'loom21-buy-button' ) )
				),
				el(
					c.Button,
					{
						variant: 'secondary',
						onClick: function () {
							setPicking( true );
						},
					},
					__( 'Change product', 'loom21-buy-button' )
				)
			);
		}

		var notices = [];
		if ( status && ! status.ok && status.code !== 'no_key' ) {
			notices.push(
				el( c.Notice, { key: 'status', status: status.code === 'origin_not_allowed' ? 'warning' : 'error', isDismissible: false }, problem( status.code, status.origin ) )
			);
		} else if ( status && status.ok && ! status.checkoutAvailable ) {
			notices.push(
				el(
					c.Notice,
					{ key: 'closed', status: 'warning', isDismissible: false },
					__( 'The storefront isn\'t taking orders now: the button shows "Currently unavailable".', 'loom21-buy-button' )
				)
			);
		}
		if ( productError && ! picking ) {
			notices.push( el( c.Notice, { key: 'product', status: 'warning', isDismissible: false }, problem( productError ) ) );
		}

		return el(
			Fragment,
			null,
			inspector,
			el(
				'div',
				blockProps,
				el( c.Placeholder, { icon: 'cart', label: __( 'Loom21 Buy button', 'loom21-buy-button' ) }, el( 'div', { className: 'loom21-bb-body' }, notices, body ) )
			)
		);
	}

	wp.blocks.registerBlockType( 'loom21/buy-button', {
		edit: Edit,
		save: function () {
			return null;
		},
	} );
} )( window.wp );
