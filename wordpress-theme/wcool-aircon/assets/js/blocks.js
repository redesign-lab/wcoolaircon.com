/**
 * W COOL AIRCON — block editor registration (plain ES5, no build step).
 *
 * Attribute schemas come from assets/js/blocks-specs.js (generated from
 * inc/blocks.php by tools/gen-spec.php) so PHP and JS can never diverge.
 *
 * All blocks are dynamic: save() = null (or InnerBlocks.Content for parents),
 * so Gutenberg never reports validation / "unexpected content" errors.
 */
( function () {
	'use strict';

	var el = wp.element.createElement;
	var specs = window.WCOOL_BLOCKS || {};
	var FB = window.wp.blockEditor || window.wp.blocks;
	var RichText = FB.RichText;
	var InspectorControls = FB.InspectorControls;
	var MediaUpload = FB.MediaUpload;
	var InnerBlocks = FB.InnerBlocks;
	var useBlockProps = FB.useBlockProps;
	var C = wp.components;
	var PanelBody = C.PanelBody;
	var TextControl = C.TextControl;
	var TextareaControl = C.TextareaControl;
	var ToggleControl = C.ToggleControl;
	var SelectControl = C.SelectControl;
	var Button = C.Button;
	var Placeholder = C.Placeholder;

	/* ------------------------------------------------------------------
	 * Small helpers
	 * ---------------------------------------------------------------- */

	function up( props, patch ) {
		props.setAttributes( patch );
	}

	/** Inline RichText bound to an attribute. */
	function RT( props, key, opts ) {
		opts = opts || {};
		return el(
			RichText,
			{
				tagName: opts.tag || 'span',
				className: opts.className,
				value: props.attributes[ key ] || '',
				onChange: function ( v ) {
					var p = {};
					p[ key ] = v;
					up( props, p );
				},
				placeholder: opts.placeholder || key,
				allowedFormats: [ 'core/bold', 'core/italic', 'core/link' ],
			}
		);
	}

	/** TextControl bound to an attribute. */
	function TC( props, key, label ) {
		return el( TextControl, {
			label: label || key,
			value: props.attributes[ key ] || '',
			onChange: function ( v ) {
				var p = {};
				p[ key ] = v;
				up( props, p );
			},
		} );
	}

	/** Inspector section wrapper. */
	function Ins( props, title, children ) {
		return el(
			InspectorControls,
			{ key: 'insp' },
			el( PanelBody, { title: title || 'Settings', initialOpen: true }, children )
		);
	}

	/**
	 * Generic repeater for array attributes.
	 * fields: [{key,label}] for object items, or null for plain strings.
	 */
	function Repeater( p ) {
		var value = p.value || [];
		var fields = p.fields;

		function setItem( i, key, val ) {
			var next;
			if ( fields ) {
				next = value.map( function ( it, j ) {
					if ( j !== i ) {
						return it;
					}
					var copy = {};
					for ( var k in it ) {
						copy[ k ] = it[ k ];
					}
					copy[ key ] = val;
					return copy;
				} );
			} else {
				next = value.slice();
				next[ i ] = val;
			}
			p.onChange( next );
		}

		function addItem() {
			var item;
			if ( fields ) {
				item = {};
				fields.forEach( function ( f ) {
					item[ f.key ] = '';
				} );
			} else {
				item = '';
			}
			p.onChange( value.concat( [ item ] ) );
		}

		function removeItem( i ) {
			p.onChange( value.filter( function ( _, j ) {
				return j !== i;
			} ) );
		}

		function move( i, dir ) {
			var j = i + dir;
			if ( j < 0 || j >= value.length ) {
				return;
			}
			var next = value.slice();
			var tmp = next[ i ];
			next[ i ] = next[ j ];
			next[ j ] = tmp;
			p.onChange( next );
		}

		var rows = value.map( function ( item, i ) {
			var controls;
			if ( fields ) {
				controls = fields.map( function ( f ) {
					return el( TextControl, {
						key: f.key,
						label: f.label,
						value: item[ f.key ] || '',
						onChange: function ( v ) {
							setItem( i, f.key, v );
						},
					} );
				} );
			} else {
				controls = [
					el( TextControl, {
						key: 'v',
						label: '#' + ( i + 1 ),
						value: item || '',
						onChange: function ( v ) {
							setItem( i, null, v );
						},
					} ),
				];
			}
			return el(
				'div',
				{ key: i, className: 'wcool-rep-row' },
				controls,
				el(
					'div',
					{ className: 'wcool-rep-actions' },
					el( Button, { isSmall: true, onClick: function () { move( i, -1 ); } }, '\u2191' ),
					el( Button, { isSmall: true, onClick: function () { move( i, 1 ); } }, '\u2193' ),
					el( Button, { isSmall: true, isDestructive: true, onClick: function () { removeItem( i ); } }, 'Remove' )
				)
			);
		} );

		return el(
			'div',
			{ className: 'wcool-rep' },
			el( 'div', { className: 'wcool-rep-label' }, p.label || 'Items' ),
			rows,
			el( Button, { isSmall: true, isSecondary: true, onClick: addItem }, '+ Add' )
		);
	}

	/** Media picker for imageId/imageUrl/imageAlt attributes. */
	function ImageField( props, label ) {
		var id = props.attributes.imageId || 0;
		var url = props.attributes.imageUrl || '';
		var alt = props.attributes.imageAlt || '';
		var preview = url;

		function onSelect( media ) {
			up( props, {
				imageId: media.id || 0,
				imageUrl: media.url || '',
				imageAlt: media.alt || alt,
			} );
		}

		var children = [
			el(
				MediaUpload,
				{
					key: 'picker',
					onSelect: onSelect,
					allowedTypes: [ 'image' ],
					render: function ( obj ) {
						return el(
							Button,
							{ isSecondary: true, onClick: obj.open },
							id || url ? 'Replace image' : 'Select image'
						);
					},
				}
			),
		];
		if ( id || url ) {
			children.push(
				el( 'img', { key: 'prev', className: 'wcool-img-prev', src: url, alt: alt } )
			);
			children.push(
				el( Button, {
					key: 'clear',
					isSmall: true,
					isDestructive: true,
					onClick: function () {
						up( props, { imageId: 0, imageUrl: '', imageAlt: '' } );
					},
				}, 'Remove image' )
			);
		}
		children.push(
			el( TextControl, {
				key: 'alt',
				label: 'Image alt text',
				value: alt,
				onChange: function ( v ) {
					up( props, { imageAlt: v } );
				},
			} )
		);
		return el( 'div', { className: 'wcool-img-field' }, el( 'div', { className: 'wcool-field-label' }, label || 'Image' ), children );
	}

	/** Buttons repeater (text/url/variant/newTab/icon). */
	function ButtonsField( props, key, label ) {
		return el( Repeater, {
			label: label || 'Buttons',
			value: props.attributes[ key ] || [],
			fields: [
				{ key: 'text', label: 'Text' },
				{ key: 'url', label: 'URL' },
				{ key: 'variant', label: 'Style (teal|navy|ghost|outline|lg)' },
				{ key: 'icon', label: 'Icon (phone|wa|cal|arrow|check|map|mail)' },
			],
			onChange: function ( v ) {
				var p = {};
				p[ key ] = v;
				up( props, p );
			},
		} );
	}

	/** Crumbs repeater for page-hero. */
	function CrumbsField( props ) {
		return el( Repeater, {
			label: 'Breadcrumb',
			value: props.attributes.crumbs || [],
			fields: [
				{ key: 'label', label: 'Label' },
				{ key: 'url', label: 'URL (empty = current page)' },
			],
			onChange: function ( v ) {
				up( props, { crumbs: v } );
			},
		} );
	}

	/* ------------------------------------------------------------------
	 * Shared editor previews (mirror inc/render.php markup)
	 * ---------------------------------------------------------------- */

	function btnPreview( b, i ) {
		var cls = 'btn btn--' + ( b.variant || 'teal' );
		return el( 'a', { key: i, className: cls, href: b.url || '#' }, ( b.text || 'Button' ) );
	}

	function headPreview( a, light ) {
		if ( ! a.kicker && ! a.title ) {
			return null;
		}
		return el(
			'header',
			{ className: 'section__head' + ( a.intro ? ' section__head--split' : '' ) },
			el(
				'div',
				{},
				a.kicker ? el( 'p', { className: 'kicker' + ( light ? ' kicker--light' : '' ) }, a.kicker ) : null,
				el( 'h2', { className: 'h2' }, a.title || '' )
			),
			a.intro ? el( 'p', { className: 'section__intro' }, a.intro ) : null
		);
	}

	function imgPreview( props, cls ) {
		var url = props.attributes.imageUrl;
		if ( ! url ) {
			return el( 'div', { className: 'wcool-img-ph' }, 'Image' );
		}
		return el( 'img', { className: cls || 'img', src: url, alt: props.attributes.imageAlt || '' } );
	}

	/* ------------------------------------------------------------------
	 * Per-block edits
	 * ---------------------------------------------------------------- */

	var edits = {};

	// --- Home hero ---
	edits[ 'wcool/hero' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins(
				props,
				'Hero settings',
				el( 'div', {}, ImageField( props, 'Background image' ) ),
				el( TextControl, { label: 'Kicker', value: a.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ),
				el( TextareaControl, { label: 'Subtitle', value: a.sub || '', onChange: function ( v ) { up( props, { sub: v } ); } } ),
				el( ButtonsField, { props: props, key: 'actions', label: 'Buttons' } ),
				el( Repeater, {
					label: 'Trust facts',
					value: a.facts || [],
					fields: [ { key: 'strong', label: 'Strong' }, { key: 'span', label: 'Span' } ],
					onChange: function ( v ) { up( props, { facts: v } ); },
				} )
			),
			el( 'section', { className: 'hero' },
				el( 'div', { className: 'hero__media', 'aria-hidden': 'true' }, imgPreview( props ) ),
				el( 'div', { className: 'hero__scrim', 'aria-hidden': 'true' } ),
				el( 'div', { className: 'container hero__content' },
					el( 'p', { className: 'kicker kicker--light' }, a.kicker || 'Kicker' ),
					el( 'h1', { className: 'hero__title' }, RT( props, 'title', { tag: 'span', placeholder: 'Hero title' } ) ),
					el( 'p', { className: 'hero__sub' }, a.sub || '' ),
					el( 'div', { className: 'hero__actions' }, ( a.actions || [] ).map( btnPreview ) ),
					el( 'ul', { className: 'hero__facts' }, ( a.facts || [] ).map( function ( f, i ) {
						return el( 'li', { key: i }, el( 'strong', {}, f.strong ), el( 'span', {}, f.span ) );
					} ) )
				)
			),
		];
	};

	// --- Page hero ---
	edits[ 'wcool/heading' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Heading',
				el( TextControl, { label: 'Anchor id', value: a.id || '', onChange: function ( v ) { up( props, { id: v } ); } } ),
				el( SelectControl, {
					label: 'Level',
					value: String( a.level || 2 ),
					options: [ { value: '2', label: 'H2' }, { value: '3', label: 'H3' }, { value: '4', label: 'H4' } ],
					onChange: function ( v ) { up( props, { level: parseInt( v, 10 ) } ); },
				} )
			),
			el( 'h' + ( a.level || 2 ), { className: a.className || null, id: a.id || null },
				RT( props, 'content', { tag: 'span' } ) ),
		];
	};

	edits[ 'wcool/about-split' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'About split',
				el( 'div', {}, ImageField( props, 'Photo' ) ),
				el( TextControl, { label: 'Kicker', value: a.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ),
				el( TextareaControl, { label: 'Title (HTML ok)', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( TextareaControl, { label: 'Lead', value: a.lead || '', onChange: function ( v ) { up( props, { lead: v } ); } } ),
				el( TextareaControl, { label: 'Body', value: a.body || '', onChange: function ( v ) { up( props, { body: v } ); } } ),
				el( Repeater, { label: 'Points', value: a.points || [], fields: null, onChange: function ( v ) { up( props, { points: v } ); } } ),
				el( TextControl, { label: 'Link text', value: a.linkText || '', onChange: function ( v ) { up( props, { linkText: v } ); } } ),
				el( TextControl, { label: 'Link URL', value: a.linkUrl || '', onChange: function ( v ) { up( props, { linkUrl: v } ); } } )
			),
			el( 'section', { className: 'about section' },
				el( 'div', { className: 'container about__grid' },
					el( 'div', { className: 'about__visual' }, imgPreview( props ) ),
					el( 'div', { className: 'about__body' },
						el( 'p', { className: 'kicker' }, a.kicker || '' ),
						el( 'h2', { className: 'h2' }, RT( props, 'title', { tag: 'span' } ) ),
						el( 'p', { className: 'lead' }, RT( props, 'lead', { tag: 'span' } ) ),
						el( 'ul', { className: 'about__points' }, ( a.points || [] ).map( function ( pt, i ) {
							return el( 'li', { key: i, className: 'li' }, pt );
						} ) )
					)
				)
			)
		];
	};

	edits[ 'wcool/page-hero' ] = function ( props ) {
		var a = props.attributes;
		var children = [
			el( 'nav', { key: 'crumbs', className: 'crumbs' },
				el( 'ol', {}, ( a.crumbs || [] ).map( function ( c, i ) {
					return el( 'li', { key: i, 'aria-current': ! c.url ? 'page' : null }, c.label );
				} ) )
			),
			el( 'p', { key: 'eb', className: 'kicker kicker--light pg-hero__eyebrow' }, a.eyebrow || 'Eyebrow' ),
			el( 'h1', { key: 'h1', className: 'pg-hero__title' }, RT( props, 'title', { tag: 'span' } ) ),
		];
		if ( a.lede ) {
			children.push( el( 'p', { key: 'lede', className: 'pg-hero__lede' }, a.lede ) );
		}
		children.push( el( 'div', { key: 'act', className: 'pg-hero__actions' }, ( a.actions || [] ).map( btnPreview ) ) );

		return [
			Ins(
				props,
				'Hero settings',
				el( TextControl, { label: 'Variant (service|location|info|hub|brand|pricing|blog|about)', value: a.variant || '', onChange: function ( v ) { up( props, { variant: v } ); } } ),
				el( TextControl, { label: 'Eyebrow', value: a.eyebrow || '', onChange: function ( v ) { up( props, { eyebrow: v } ); } } ),
				el( TextareaControl, { label: 'Lede', value: a.lede || '', onChange: function ( v ) { up( props, { lede: v } ); } } ),
				el( CrumbsField, { props: props } ),
				el( ButtonsField, { props: props, key: 'actions', label: 'Actions' } ),
				el( 'div', {}, ImageField( props, 'Background image (location hero)' ) )
			),
			el( 'section', { className: 'pg-hero pg-hero--' + ( a.variant || 'service' ) },
				a.imageId || a.imageUrl ? el( 'div', { className: 'pg-hero__bg', 'aria-hidden': 'true' }, imgPreview( props ) ) : null,
				el( 'div', { className: 'container pg-hero__inner' }, children )
			),
		];
	};

	// --- Section (InnerBlocks parent) ---
	edits[ 'wcool/section' ] = function ( props ) {
		return [
			Ins( props, 'Section',
				el( TextControl, { label: 'CSS classes (e.g. content-sec sec--tint)', value: props.attributes.className || '', onChange: function ( v ) { up( props, { className: v } ); } } ),
				el( TextControl, { label: 'Anchor id', value: props.attributes.id || '', onChange: function ( v ) { up( props, { id: v } ); } } )
			),
			el( 'section', useBlockProps( { className: props.attributes.className || 'content-sec' } ),
				el( InnerBlocks, {} )
			),
		];
	};

	// --- Media block ---
	edits[ 'wcool/media-block' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Media block',
				el( SelectControl, {
					label: 'Variant',
					value: a.variant || 'split',
					options: [ { value: 'split', label: 'Split' }, { value: 'feature', label: 'Feature + steps' } ],
					onChange: function ( v ) { up( props, { variant: v } ); },
				} ),
				el( TextControl, { label: 'Heading', value: a.heading || '', onChange: function ( v ) { up( props, { heading: v } ); } } ),
				el( TextareaControl, { label: 'Body', value: a.body || '', onChange: function ( v ) { up( props, { body: v } ); } } ),
				el( Repeater, { label: 'List items', value: a.list || [], fields: null, onChange: function ( v ) { up( props, { list: v } ); } } ),
				el( Repeater, { label: 'Link', value: a.link && a.link.url ? [ a.link ] : [], fields: [ { key: 'text', label: 'Text' }, { key: 'url', label: 'URL' }, { key: 'variant', label: 'Style' } ], onChange: function ( v ) { up( props, { link: v[ 0 ] || {} } ); } } ),
				ImageField( props )
			),
			el( 'div', { className: 'split' },
				el( 'div', { className: 'split__media' }, imgPreview( props ) ),
				el( 'div', { className: 'split__side' },
					el( 'h2', { className: 'h2' }, RT( props, 'heading', { tag: 'span' } ) ),
					el( 'p', { className: 'lead' }, RT( props, 'body', { tag: 'span' } ) )
				)
			),
		];
	};

	// --- Button ---
	edits[ 'wcool/button' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Button',
				el( TextControl, { label: 'URL', value: a.url || '', onChange: function ( v ) { up( props, { url: v } ); } } ),
				el( SelectControl, {
					label: 'Style',
					value: a.variant || 'teal',
					options: [
						{ value: 'teal', label: 'Teal' },
						{ value: 'navy', label: 'Navy' },
						{ value: 'ghost', label: 'Ghost' },
						{ value: 'outline', label: 'Outline' },
					],
					onChange: function ( v ) { up( props, { variant: v } ); },
				} ),
				el( SelectControl, {
					label: 'Icon',
					value: a.icon || '',
					options: [
						{ value: '', label: 'None' },
						{ value: 'phone', label: 'Phone' },
						{ value: 'wa', label: 'WhatsApp' },
						{ value: 'cal', label: 'Calendar' },
						{ value: 'arrow', label: 'Arrow' },
						{ value: 'check', label: 'Check' },
					],
					onChange: function ( v ) { up( props, { icon: v } ); },
				} ),
				el( ToggleControl, { label: 'Open in new tab', checked: !! a.newTab, onChange: function ( v ) { up( props, { newTab: v } ); } } ),
				el( TextControl, { label: 'Extra class (btn--lg)', value: a.className || '', onChange: function ( v ) { up( props, { className: v } ); } } )
			),
			el( 'p', {}, el( 'a', { className: 'btn btn--' + ( a.variant || 'teal' ) + ( a.className ? ' ' + a.className : '' ), href: a.url || '#' },
				RT( props, 'text', { tag: 'span', placeholder: 'Button text' } ) ) ),
		];
	};

	// --- CTA band ---
	edits[ 'wcool/cta-band' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'CTA band',
				el( TextControl, { label: 'Title', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( TextareaControl, { label: 'Text', value: a.text || '', onChange: function ( v ) { up( props, { text: v } ); } } ),
				el( ButtonsField, { props: props, key: 'buttons', label: 'Buttons' } )
			),
			el( 'div', { className: 'ctaband' },
				el( 'h2', { className: 'h2' }, a.title || '' ),
				el( 'p', { className: 'p' }, a.text || '' ),
				el( 'div', { className: 'ctaband__actions' }, ( a.buttons || [] ).map( btnPreview ) )
			),
		];
	};

	// --- Alert ---
	edits[ 'wcool/alert' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Callout',
				el( TextControl, { label: 'Title', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( TextareaControl, { label: 'Body (HTML links allowed)', value: a.body || '', onChange: function ( v ) { up( props, { body: v } ); } } ),
				el( TextControl, { label: 'Anchor id', value: a.id || '', onChange: function ( v ) { up( props, { id: v } ); } } )
			),
			el( 'section', { className: 'content-sec ' + ( a.className || 'sec--warn' ) },
				el( 'h2', {}, RT( props, 'title', { tag: 'span' } ) ),
				el( 'div', { className: 'warnbox' },
					el( 'span', { className: 'warnbox__ico' }, '\u26a0' ),
					el( 'div', { className: 'warnbox__body' },
						el( 'p', {}, RT( props, 'body', { tag: 'span' } ) )
					)
				)
			),
		];
	};

	// --- Compare ---
	edits[ 'wcool/compare' ] = function ( props ) {
		var a = props.attributes;
		function side( key, label ) {
			var s = a[ key ] || {};
			return el( 'div', { key: key, className: 'vs__side' + ( key === 'right' ? ' vs__side--alt' : '' ) },
				el( TextControl, { label: label + ' heading', value: s.head || '', onChange: function ( v ) {
					var next = Object.assign( {}, s, { head: v } );
					var p = {}; p[ key ] = next; up( props, p );
				} } ),
				el( Repeater, {
					label: label + ' rows (term | meaning)',
					value: s.rows || [],
					fields: [ { key: 'dt', label: 'Term' }, { key: 'dd', label: 'Meaning' } ],
					onChange: function ( v ) {
						var next = Object.assign( {}, s, { rows: v } );
						var p = {}; p[ key ] = next; up( props, p );
					},
				} )
			);
		}
		return [
			Ins( props, 'Compare', side( 'left', 'Left' ), side( 'right', 'Right' ) ),
			el( 'div', { className: 'vs' },
				el( 'div', { className: 'vs__side' }, el( 'p', { className: 'vs__head' }, ( a.left || {} ).head || '' ),
					el( 'dl', {}, ( ( a.left || {} ).rows || [] ).map( function ( r, i ) {
						return el( 'div', { key: i, className: 'vs__row' }, el( 'dt', {}, r.dt ), el( 'dd', {}, r.dd ) );
					} ) ) ),
				el( 'span', { className: 'vs__badge' }, 'VS' ),
				el( 'div', { className: 'vs__side vs__side--alt' }, el( 'p', { className: 'vs__head' }, ( a.right || {} ).head || '' ),
					el( 'dl', {}, ( ( a.right || {} ).rows || [] ).map( function ( r, i ) {
						return el( 'div', { key: i, className: 'vs__row' }, el( 'dt', {}, r.dt ), el( 'dd', {}, r.dd ) );
					} ) ) )
			),
		];
	};

	// --- Flow ---
	edits[ 'wcool/flow' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Flow',
				el( TextControl, { label: 'Title', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( Repeater, {
					label: 'Steps',
					value: a.items || [],
					fields: [ { key: 'no', label: 'No (01)' }, { key: 'text', label: 'Text' } ],
					onChange: function ( v ) { up( props, { items: v } ); },
				} )
			),
			el( 'section', { className: 'content-sec ' + ( a.className || 'sec--flow' ) },
				el( 'h2', {}, a.title || 'Flow' ),
				el( 'ol', { className: 'flow' }, ( a.items || [] ).map( function ( it, i ) {
					return el( 'li', { key: i, className: 'flow__item' },
						el( 'span', { className: 'flow__no' }, it.no || String( i + 1 ) ),
						el( 'span', { className: 'flow__txt' }, it.text || '' ) );
				} ) )
			),
		];
	};

	// --- Table ---
	edits[ 'wcool/table' ] = function ( props ) {
		var a = props.attributes;
		function cell( r, c, val, onChange ) {
			return el( 'td', { key: c },
				el( RichText, {
					tagName: 'span',
					value: val || '',
					onChange: onChange,
					placeholder: 'Cell',
				} )
			);
		}
		var rows = ( a.rows || [] ).map( function ( row, r ) {
			return el( 'tr', { key: r },
				row.map( function ( val, c ) {
					return cell( r, c, val, function ( v ) {
						var rows2 = ( a.rows || [] ).slice();
						var row2 = rows2[ r ].slice();
						row2[ c ] = v;
						rows2[ r ] = row2;
						up( props, { rows: rows2 } );
					} );
				} )
			);
		} );
		return [
			Ins( props, 'Table',
				el( TextControl, { label: 'CSS class (tbl|tprice|thigh)', value: a.className || '', onChange: function ( v ) { up( props, { className: v } ); } } ),
				el( Repeater, {
					label: 'Header cells',
					value: a.head || [],
					fields: null,
					onChange: function ( v ) { up( props, { head: v } ); },
				} ),
				el( Button, {
					isSecondary: true,
					isSmall: true,
					onClick: function () {
						var cols = Math.max( ( a.head || [] ).length, ( ( a.rows || [ [] ] )[ 0 ] || [] ).length, 1 );
						var blank = [];
						for ( var i = 0; i < cols; i++ ) {
							blank.push( '' );
						}
						up( props, { rows: ( a.rows || [] ).concat( [ blank ] ) } );
					},
				}, '+ Add row' )
			),
			el( 'table', { className: a.className || 'tbl' },
				( a.head || [] ).length ? el( 'thead', {}, el( 'tr', {}, ( a.head || [] ).map( function ( h, i ) {
					return el( 'th', { key: i }, h );
				} ) ) ) : null,
				el( 'tbody', {}, rows )
			),
		];
	};

	/* ---- InnerBlocks parents: frame + InnerBlocks ---- */

	function parentEdit( extraInspector ) {
		return function ( props ) {
			var ins = extraInspector ? extraInspector( props ) : null;
			return [
				ins,
				el( 'div', useBlockProps( { className: 'wcool-inner-frame' } ),
					el( InnerBlocks, {} )
				),
			];
		};
	}

	edits[ 'wcool/card-grid' ] = parentEdit( function ( props ) {
		return Ins( props, 'Card grid',
			el( TextControl, { label: 'CSS class (dir-grid)', value: props.attributes.className || '', onChange: function ( v ) { up( props, { className: v } ); } } )
		);
	} );
	edits[ 'wcool/steps' ] = parentEdit( null );
	edits[ 'wcool/value-grid' ] = parentEdit( function ( props ) {
		return Ins( props, 'Value grid',
			el( TextControl, { label: 'CSS class', value: props.attributes.className || '', onChange: function ( v ) { up( props, { className: v } ); } } )
		);
	} );
	edits[ 'wcool/faq' ] = parentEdit( function ( props ) {
		return Ins( props, 'FAQ',
			el( SelectControl, {
				label: 'Variant',
				value: props.attributes.variant || 'page',
				options: [ { value: 'page', label: 'Page FAQ' }, { value: 'home', label: 'Homepage' } ],
				onChange: function ( v ) { up( props, { variant: v } ); },
			} ),
			props.attributes.variant === 'home' ? el( TextControl, { label: 'Kicker', value: props.attributes.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ) : null,
			props.attributes.variant === 'home' ? el( TextControl, { label: 'Title (HTML ok)', value: props.attributes.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ) : null,
			props.attributes.variant === 'home' ? el( TextareaControl, { label: 'Intro (HTML ok)', value: props.attributes.intro || '', onChange: function ( v ) { up( props, { intro: v } ); } } ) : null
		);
	} );
	edits[ 'wcool/price-strip' ] = parentEdit( null );
	edits[ 'wcool/related' ] = parentEdit( function ( props ) {
		return Ins( props, 'Related',
			el( TextControl, { label: 'Kicker', value: props.attributes.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } )
		);
	} );
	edits[ 'wcool/chip-list' ] = parentEdit( function ( props ) {
		return Ins( props, 'Chip list',
			el( TextControl, { label: 'Label above list', value: props.attributes.label || '', onChange: function ( v ) { up( props, { label: v } ); } } ),
			el( SelectControl, {
				label: 'Variant',
				value: props.attributes.variant || 'chips',
				options: [ { value: 'chips', label: 'Chip wall' }, { value: 'areas', label: 'Areas chips' }, { value: 'brandbar', label: 'Brand bar' } ],
				onChange: function ( v ) { up( props, { variant: v } ); },
			} )
		);
	} );
	edits[ 'wcool/layout' ] = parentEdit( function ( props ) {
		return Ins( props, 'Page layout',
			el( ToggleControl, { label: 'Show sidebar', checked: props.attributes.hasSide !== false, onChange: function ( v ) { up( props, { hasSide: v } ); } } ),
			el( 'p', {}, 'Sidebar card block goes last; TOC is generated from the headings above it.' )
		);
	} );

	/* ---- Leaf children with inline RichText ---- */

	edits[ 'wcool/card' ] = function ( props ) {
		var a = props.attributes;
		var isDir = a.variant === 'dir' || a.variant === 'post';
		return [
			Ins( props, 'Card',
				el( SelectControl, {
					label: 'Variant',
					value: a.variant || 'rel',
					options: [ { value: 'rel', label: 'Related card' }, { value: 'dir', label: 'Directory card' }, { value: 'post', label: 'Blog post card' } ],
					onChange: function ( v ) { up( props, { variant: v } ); },
				} ),
				el( TextControl, { label: 'URL', value: a.url || '', onChange: function ( v ) { up( props, { url: v } ); } } ),
				el( TextControl, { label: 'Tag (related only)', value: a.tag || '', onChange: function ( v ) { up( props, { tag: v } ); } } ),
				el( TextareaControl, { label: 'Text (directory cards)', value: a.text || '', onChange: function ( v ) { up( props, { text: v } ); } } )
			),
			el( 'a', { className: isDir ? 'dir-card' + ( a.variant === 'post' ? ' dir-card--post' : '' ) : 'rel-card', href: a.url || '#' },
				! isDir && a.tag ? el( 'span', { className: 'rel-card__tag' }, a.tag ) : null,
				el( 'strong', {}, RT( props, 'title', { tag: 'span' } ) ),
				isDir && a.text ? el( 'span', {}, a.text ) : null,
				el( 'span', { className: isDir ? 'dir-card__go' : 'rel-card__go' }, isDir ? '\u2192' : 'View page \u2192' )
			),
		];
	};

	edits[ 'wcool/step' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Step',
				el( TextControl, { label: 'Number (01)', value: a.no || '', onChange: function ( v ) { up( props, { no: v } ); } } )
			),
			el( 'li', { className: 'steps__item' },
				el( 'span', { className: 'steps__no' }, a.no || '' ),
				el( 'h3', { className: 'h3' }, RT( props, 'title', { tag: 'span' } ) ),
				el( 'p', { className: 'p' }, RT( props, 'text', { tag: 'span' } ) )
			),
		];
	};

	edits[ 'wcool/value-item' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Value item',
				el( TextControl, { label: 'Number (01)', value: a.no || '', onChange: function ( v ) { up( props, { no: v } ); } } )
			),
			el( 'li', { className: 'why__item' },
				el( 'span', { className: 'why__no' }, a.no || '' ),
				el( 'h3', { className: 'h3' }, RT( props, 'title', { tag: 'span' } ) ),
				el( 'p', { className: 'p' }, RT( props, 'text', { tag: 'span' } ) )
			),
		];
	};

	edits[ 'wcool/faq-item' ] = function ( props ) {
		return el( 'details', { className: 'faq__item', open: true },
			el( 'summary', { className: 'summary' },
				el( 'span', { className: 'faq__sign', 'aria-hidden': 'true' } ),
				el( 'span', { className: 'faq__q' }, RT( props, 'question', { tag: 'span', placeholder: 'Question' } ) )
			),
			el( 'div', { className: 'faq__body' },
				el( 'p', { className: 'p' }, RT( props, 'answer', { tag: 'span', placeholder: 'Answer' } ) )
			)
		);
	};

	edits[ 'wcool/price-cell' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Price cell',
				el( TextControl, { label: 'Link URL', value: a.url || '', onChange: function ( v ) { up( props, { url: v } ); } } ),
				el( TextControl, { label: 'Link text', value: a.linkText || '', onChange: function ( v ) { up( props, { linkText: v } ); } } ),
				el( TextControl, { label: 'Note', value: a.note || '', onChange: function ( v ) { up( props, { note: v } ); } } )
			),
			el( 'li', { className: 'snapshot__cell' },
				el( 'span', { className: 'snapshot__label' }, RT( props, 'label', { tag: 'span' } ) ),
				el( 'strong', { className: 'snapshot__fig' }, RT( props, 'value', { tag: 'span' } ) ),
				a.note ? el( 'span', { className: 'snapshot__note' }, a.note ) : null,
				a.url ? el( 'a', { href: a.url }, a.linkText || '' ) : null
			),
		];
	};

	edits[ 'wcool/rel-card' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Related card',
				el( TextControl, { label: 'URL', value: a.url || '', onChange: function ( v ) { up( props, { url: v } ); } } ),
				el( TextControl, { label: 'Tag', value: a.tag || '', onChange: function ( v ) { up( props, { tag: v } ); } } )
			),
			el( 'a', { className: 'rel-card', href: a.url || '#' },
				el( 'span', { className: 'rel-card__tag' }, a.tag || '' ),
				el( 'strong', { className: 'strong' }, RT( props, 'title', { tag: 'span' } ) ),
				el( 'span', { className: 'rel-card__go' }, 'View page \u2192' )
			),
		];
	};

	edits[ 'wcool/chip-item' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Chip',
				el( TextControl, { label: 'URL (empty = plain text chip)', value: a.url || '', onChange: function ( v ) { up( props, { url: v } ); } } ),
				el( ToggleControl, { label: 'Accent style', checked: !! a.accent, onChange: function ( v ) { up( props, { accent: v } ); } } ),
				el( ToggleControl, { label: 'Current page marker', checked: !! a.current, onChange: function ( v ) { up( props, { current: v } ); } } )
			),
			el( 'li', { className: a.accent ? 'areas__chip--accent' : ( a.current ? 'is-current' : null ) },
				RT( props, 'label', { tag: a.url ? 'span' : 'span', placeholder: 'Chip label' } )
			),
		];
	};

	/* ---- Attribute-array blocks (inspector editing + outline preview) ---- */

	edits[ 'wcool/trust-strip' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Trust strip',
				el( Repeater, {
					label: 'Items',
					value: a.items || [],
					fields: [ { key: 'strong', label: 'Strong' }, { key: 'span', label: 'Span' }, { key: 'icon', label: 'Icon (check|shield|map|phone|wa|mail|cal)' } ],
					onChange: function ( v ) { up( props, { items: v } ); },
				} )
			),
			el( 'section', { className: 'trust' },
				el( 'div', { className: 'container trust__grid' },
					( a.items || [] ).map( function ( it, i ) {
						return el( 'div', { key: i, className: 'trust__item' },
							el( 'span', { className: 'trust__ico' }, '\u2713' ),
							el( 'div', {}, el( 'strong', {}, it.strong ), el( 'span', {}, it.span ) ) );
					} )
				)
			),
		];
	};

	edits[ 'wcool/feature-index' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Feature cards + index',
				el( TextControl, { label: 'Kicker', value: a.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ),
				el( TextControl, { label: 'Title (HTML ok)', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( TextareaControl, { label: 'Intro', value: a.intro || '', onChange: function ( v ) { up( props, { intro: v } ); } } ),
				el( Repeater, {
					label: 'Feature cards',
					value: a.cards || [],
					fields: [ { key: 'label', label: 'Label' }, { key: 'url', label: 'URL' }, { key: 'size', label: 'Size (tall|wide)' } ],
					onChange: function ( v ) { up( props, { cards: v } ); },
				} ),
				el( Repeater, {
					label: 'Index rows',
					value: a.rows || [],
					fields: [ { key: 'no', label: 'No' }, { key: 'name', label: 'Name' }, { key: 'url', label: 'URL' }, { key: 'note', label: 'Note' } ],
					onChange: function ( v ) { up( props, { rows: v } ); },
				} )
			),
			el( 'section', { className: 'services section section--dark' },
				el( 'div', { className: 'container' },
					headPreview( a, true ),
					el( 'div', { className: 'feat' }, ( a.cards || [] ).map( function ( c, i ) {
						return el( 'a', { key: i, className: 'feat__card' + ( c.size ? ' feat__card--' + c.size : '' ), href: c.url || '#' },
							el( 'span', { className: 'feat__label' }, c.label || '' ) );
					} ) ),
					el( 'ol', { className: 'index' }, ( a.rows || [] ).map( function ( r, i ) {
						return el( 'li', { key: i, className: 'index__row' },
							el( 'a', { href: r.url || '#' },
								el( 'span', { className: 'index__no' }, r.no ),
								el( 'span', { className: 'index__name' }, r.name ),
								r.note ? el( 'span', { className: 'index__note' }, r.note ) : null ) );
					} ) )
				)
			),
		];
	};

	edits[ 'wcool/solutions-panels' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Solutions',
				el( TextControl, { label: 'Kicker', value: a.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ),
				el( TextControl, { label: 'Title (HTML ok)', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( Repeater, {
					label: 'Panels',
					value: a.panels || [],
					fields: [ { key: 'tag', label: 'Tag' }, { key: 'strong', label: 'Strong' }, { key: 'copy', label: 'Copy' }, { key: 'link', label: 'Link text' }, { key: 'url', label: 'URL' } ],
					onChange: function ( v ) { up( props, { panels: v } ); },
				} ),
				el( TextControl, { label: 'Chips label', value: a.propsLabel || '', onChange: function ( v ) { up( props, { propsLabel: v } ); } } ),
				el( Repeater, {
					label: 'Property chips',
					value: a.props || [],
					fields: [ { key: 'label', label: 'Label' }, { key: 'url', label: 'URL' } ],
					onChange: function ( v ) { up( props, { props: v } ); },
				} )
			),
			el( 'section', { className: 'solutions' },
				el( 'div', { className: 'container solutions__head' }, headPreview( a ) ),
				( a.panels || [] ).map( function ( p, i ) {
					return el( 'a', { key: i, className: 'solutions__panel', href: p.url || '#' },
						el( 'span', { className: 'solutions__text' },
							el( 'span', { className: 'solutions__tag' }, p.tag ),
							el( 'strong', { className: 'strong' }, p.strong ),
							el( 'span', { className: 'solutions__copy' }, p.copy ),
							el( 'span', { className: 'solutions__link' }, p.link ) ) );
				} ),
				el( 'div', { className: 'container solutions__props' },
					el( 'span', { className: 'solutions__props-label' }, a.propsLabel || '' ),
					el( 'ul', { className: 'chip-wall' }, ( a.props || [] ).map( function ( c, i ) {
						return el( 'li', { key: i }, el( 'a', { href: c.url || '#' }, c.label ) );
					} ) ) )
			),
		];
	};

	edits[ 'wcool/price-snapshot' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Price snapshot',
				el( TextControl, { label: 'Kicker', value: a.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ),
				el( TextControl, { label: 'Title (HTML ok)', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( TextareaControl, { label: 'Intro', value: a.intro || '', onChange: function ( v ) { up( props, { intro: v } ); } } ),
				el( Repeater, {
					label: 'Price cells',
					value: a.cells || [],
					fields: [ { key: 'label', label: 'Label' }, { key: 'value', label: 'Figure' }, { key: 'note', label: 'Note' }, { key: 'linkText', label: 'Link text' }, { key: 'url', label: 'URL' } ],
					onChange: function ( v ) { up( props, { cells: v } ); },
				} ),
				el( ButtonsField, { props: props, key: 'actions', label: 'Actions' } )
			),
			el( 'section', { className: 'snapshot section section--dark' },
				el( 'div', { className: 'container' },
					headPreview( a, true ),
					el( 'ul', { className: 'snapshot__grid' }, ( a.cells || [] ).map( function ( c, i ) {
						return el( 'li', { key: i, className: 'snapshot__cell' },
							el( 'span', { className: 'snapshot__label' }, c.label ),
							el( 'strong', { className: 'snapshot__fig' }, c.value ),
							el( 'span', { className: 'snapshot__note' }, c.note ),
							c.url ? el( 'a', { href: c.url }, c.linkText ) : null );
					} ) ),
					el( 'div', { className: 'snapshot__actions' }, ( a.actions || [] ).map( btnPreview ) )
				)
			),
		];
	};

	edits[ 'wcool/areas-band' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Areas band',
				el( 'div', {}, ImageField( props, 'Background image' ) ),
				el( TextControl, { label: 'Kicker', value: a.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ),
				el( TextControl, { label: 'Title (HTML ok)', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( TextareaControl, { label: 'Lead', value: a.lead || '', onChange: function ( v ) { up( props, { lead: v } ); } } ),
				el( Repeater, { label: 'Chips', value: a.chips || [], fields: null, onChange: function ( v ) { up( props, { chips: v } ); } } )
			),
			el( 'section', { className: 'areas section--dark' },
				el( 'div', { className: 'areas__media' }, imgPreview( props ) ),
				el( 'div', { className: 'container areas__content' },
					el( 'div', {}, headPreview( a, true ),
						el( 'p', { className: 'areas__lead' }, a.lead || '' ),
						el( 'ul', { className: 'areas__chips' }, ( a.chips || [] ).map( function ( c, i ) {
							return el( 'li', { key: i }, c );
						} ) ) ),
					el( 'address', { className: 'areas__card' },
						el( 'strong', {}, 'Registered Office' ),
						el( 'span', {}, '50 Chin Swee Road, #05-05, Thong Chai Building, Singapore 169874' ),
						el( 'a', { href: 'tel:+6586278810' }, '+65 8627 8810' ),
						el( 'a', { href: 'mailto:sales@wcoolaircon.com' }, 'sales@wcoolaircon.com' ) )
				)
			),
		];
	};

	edits[ 'wcool/brand-groups' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Brand groups',
				el( TextControl, { label: 'Kicker', value: a.kicker || '', onChange: function ( v ) { up( props, { kicker: v } ); } } ),
				el( TextControl, { label: 'Title (HTML ok)', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( Repeater, {
					label: 'Groups (title | items separated by ; label=url, …)',
					value: ( a.groups || [] ).map( function ( g ) {
						return {
							title: g.title || '',
							items: ( g.items || [] ).map( function ( it ) {
								return typeof it === 'string' ? it : ( it.label || '' ) + ( it.url ? '=' + it.url : '' );
							} ).join( ', ' ),
						};
					} ),
					fields: [ { key: 'title', label: 'Group title' }, { key: 'items', label: 'Items (label=url, …)' } ],
					onChange: function ( v ) {
						up( props, { groups: v.map( function ( g ) {
							return {
								title: g.title,
								items: ( g.items || '' ).split( ',' ).map( function ( s ) {
									s = s.trim();
									if ( ! s ) {
										return null;
									}
									var parts = s.split( '=' );
									return parts[ 1 ] ? { label: parts[ 0 ], url: parts[ 1 ] } : { label: parts[ 0 ] };
								} ).filter( function ( x ) { return !! x; } ),
							};
						} ) } );
					},
				} )
			),
			el( 'section', { className: 'brandsys section section--tint' },
				el( 'div', { className: 'container' },
					headPreview( a ),
					el( 'div', { className: 'brandsys__groups' }, ( a.groups || [] ).map( function ( g, i ) {
						return el( 'div', { key: i, className: 'brandsys__group' },
							el( 'h3', { className: 'h3' }, g.title ),
							el( 'ul', { className: 'chip-wall' }, ( g.items || [] ).map( function ( it, j ) {
								return el( 'li', { key: j, className: 'li' }, it.url ? el( 'a', { href: it.url }, it.label ) : it.label );
							} ) ) );
					} ) )
				)
			),
		];
	};

	edits[ 'wcool/brand-marquee' ] = function ( props ) {
		var a = props.attributes;
		var images = a.images || [];
		function updImage( i, media ) {
			var next = images.slice();
			next[ i ] = {
				imageId: media.id || 0,
				imageUrl: media.url || '',
				imageAlt: media.alt || next[ i ].imageAlt || '',
				link: next[ i ].link || '',
				width: next[ i ].width || 0,
				height: next[ i ].height || 0,
			};
			up( props, { images: next } );
		}
		var pickers = images.map( function ( im, i ) {
			return el( 'div', { key: i, className: 'wcool-img-field' },
				el( MediaUpload, {
					onSelect: function ( m ) { updImage( i, m ); },
					allowedTypes: [ 'image' ],
					render: function ( obj ) {
						return el( Button, { isSmall: true, isSecondary: true, onClick: obj.open },
							im.imageUrl ? el( 'img', { className: 'wcool-img-prev-tiny', src: im.imageUrl, alt: im.imageAlt || '' } ) : 'Select image ' + ( i + 1 ) );
					},
				} ),
				el( TextControl, { label: 'Alt', value: im.imageAlt || '', onChange: function ( v ) {
					var next = images.slice();
					next[ i ] = Object.assign( {}, next[ i ], { imageAlt: v } );
					up( props, { images: next } );
				} } ),
				el( TextControl, { label: 'Link', value: im.link || '', onChange: function ( v ) {
					var next = images.slice();
					next[ i ] = Object.assign( {}, next[ i ], { link: v } );
					up( props, { images: next } );
				} } ),
				el( Button, { isSmall: true, isDestructive: true, onClick: function () {
					up( props, { images: images.filter( function ( _, j ) { return j !== i; } ) } );
				} }, 'Remove' )
			);
		} );
		return [
			Ins( props, 'Brand marquee',
				el( TextControl, { label: 'Title', value: a.title || '', onChange: function ( v ) { up( props, { title: v } ); } } ),
				el( Button, {
					isSmall: true,
					isSecondary: true,
					onClick: function () {
						up( props, { images: images.concat( [ { imageId: 0, imageUrl: '', imageAlt: '', link: '' } ] ) } );
					},
				}, '+ Add brand image' ),
				pickers
			),
			el( 'section', { className: 'brandband' },
				el( 'div', { className: 'container' },
					el( 'h2', { className: 'brandband__title' }, a.title || 'Brands we serve' ),
					el( 'div', { className: 'brandmq' },
						el( 'div', { className: 'brandmq__viewport' },
							el( 'div', { className: 'brandmq__track' },
								el( 'div', { className: 'brandmq__seq' }, images.map( function ( im, i ) {
									return el( 'span', { key: i, className: 'brandmq__item' },
										im.imageUrl ? el( 'img', { src: im.imageUrl, alt: im.imageAlt || '' } ) : '[image]' );
								} ) ),
								el( 'div', { className: 'brandmq__seq', 'aria-hidden': 'true' }, '(duplicate for seamless loop)' )
							) ) ) )
			),
		];
	};

	// --- Sidebar ---
	edits[ 'wcool/sidebar' ] = function ( props ) {
		var a = props.attributes;
		return [
			Ins( props, 'Sidebar card',
				el( TextControl, { label: 'Price label', value: a.priceTitle || '', onChange: function ( v ) { up( props, { priceTitle: v } ); } } ),
				el( Repeater, { label: 'Price rows', value: a.priceRows || [], fields: null, onChange: function ( v ) { up( props, { priceRows: v } ); } } ),
				el( Repeater, {
					label: 'Price link',
					value: a.priceLink && a.priceLink.url ? [ a.priceLink ] : [],
					fields: [ { key: 'text', label: 'Text' }, { key: 'url', label: 'URL' } ],
					onChange: function ( v ) { up( props, { priceLink: v[ 0 ] || {} } ); },
				} )
			),
			el( 'div', { className: 'side__price' },
				el( 'span', { className: 'side__label' }, a.priceTitle || 'Rate guide' ),
				( a.priceRows || [] ).map( function ( r, i ) {
					return el( 'p', { key: i, className: 'p' }, r );
				} )
			),
			el( 'div', { className: 'side__cta' },
				el( 'span', { className: 'side__label' }, 'Need this service?' ),
				el( 'a', { className: 'btn btn--teal', href: 'tel:+6586278810' }, 'Call now' ),
				el( 'a', { className: 'btn btn--navy', href: 'https://wa.me/6586278810' }, 'WhatsApp' ),
				el( 'a', { className: 'btn btn--outline', href: '/booking/' }, 'Book online' )
			),
		];
	};

	// --- Enquiry form (mock in editor) ---
	edits[ 'wcool/enquiry-form' ] = function ( props ) {
		return [
			Ins( props, 'Form',
				el( TextareaControl, { label: 'Note under form', value: props.attributes.note || '', onChange: function ( v ) { up( props, { note: v } ); } } ),
				el( 'p', {}, '\u0986\u09b8\u09b2 form \u09b2\u09be\u0987\u09ad \u09b8\u09be\u0987\u099f\u09c7 \u09a6\u09c7\u0996\u09be\u09ac\u09c7 (\u0985\u09cd\u09a5\u09be\u09aa\u09a8\u09a8 \u09a8\u09bf\u09b0\u09cd\u09ad\u09b0\u09a3\u09a8\u09be \u0995\u09b0\u09be \u09b9\u09df\u09c7\u0964)' )
			),
			el( 'div', { className: 'talkform wcool-form-mock' },
				el( 'p', { className: 'wcool-form-note' }, '\u0986\u09b8\u09b2 form \u09b2\u09be\u0987\u09ad \u09b8\u09be\u0987\u099f\u09c7 \u09a6\u09c7\u0996\u09be\u09ac\u09c7 \u2014 editor-\u09c7 \u09a6\u09c7\u0996\u09be\u09a8\u09cb \u09b0\u09c2\u09aa \u09a8\u09be\u0964' ),
				el( 'div', { className: 'talkform__row' },
					el( 'label', { className: 'field' }, el( 'span', { className: 'field__label' }, 'Name' ), el( 'input', { className: 'input', disabled: true, placeholder: 'Your name' } ) ),
					el( 'label', { className: 'field' }, el( 'span', { className: 'field__label' }, 'Phone number' ), el( 'input', { className: 'input', disabled: true, placeholder: '+65 8xxx xxxx' } ) )
				),
				el( 'label', { className: 'field' }, el( 'span', { className: 'field__label' }, 'Service' ), el( 'select', { className: 'select', disabled: true }, el( 'option', {}, 'Aircon Servicing' ) ) ),
				el( 'label', { className: 'field' }, el( 'span', { className: 'field__label' }, 'Description' ), el( 'textarea', { className: 'textarea', disabled: true, rows: 3 } ) ),
				el( 'button', { className: 'btn btn--teal btn--lg', disabled: true }, 'Send' ),
				el( 'p', { className: 'talkform__note' }, props.attributes.note || 'Your details are emailed to our sales team.' )
			),
		];
	};

	/* ------------------------------------------------------------------
	 * Registration loop
	 * ---------------------------------------------------------------- */

	var allowed = {
		'wcool/steps': [ 'wcool/step' ],
		'wcool/value-grid': [ 'wcool/value-item' ],
		'wcool/faq': [ 'wcool/faq-item' ],
		'wcool/related': [ 'wcool/rel-card' ],
		'wcool/card-grid': [ 'wcool/card' ],
		'wcool/price-strip': [ 'wcool/price-cell' ],
		'wcool/chip-list': [ 'wcool/chip-item' ],
	};

	function defaultEdit( name, spec ) {
		return function ( props ) {
			if ( spec.inner ) {
				return [
					el( 'div', useBlockProps( { className: 'wcool-inner-frame' } ),
						el( InnerBlocks, { allowedBlocks: allowed[ name ] || undefined } )
					),
				];
			}
			// Fallback: every scalar attr as a TextControl + placeholder preview.
			var fields = Object.keys( spec.attrs ).map( function ( k ) {
				var t = spec.attrs[ k ].type;
				if ( t === 'string' ) {
					return el( TextControl, { key: k, label: k, value: props.attributes[ k ] || '', onChange: function ( v ) {
						var p = {}; p[ k ] = v; up( props, p );
					} } );
				}
				if ( t === 'boolean' ) {
					return el( ToggleControl, { key: k, label: k, checked: !! props.attributes[ k ], onChange: function ( v ) {
						var p = {}; p[ k ] = v; up( props, p );
					} } );
				}
				return null;
			} );
			return [
				Ins( props, spec.title, fields ),
				el( 'div', { className: 'wcool-editor-frame' }, spec.title + ' \u2014 settings in the sidebar.' ),
			];
		};
	}

	Object.keys( specs ).forEach( function ( name ) {
		var spec = specs[ name ];
		wp.blocks.registerBlockType( name, {
			title: spec.title,
			icon: spec.icon,
			category: 'wcool',
			attributes: spec.attrs,
			edit: edits[ name ] || defaultEdit( name, spec ),
			save: spec.inner
				? function () {
					return el( InnerBlocks.Content );
				}
				: function () {
					return null;
				},
		} );
	} );
} )();
