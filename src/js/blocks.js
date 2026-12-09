/**
 * Bidra Auctions for WooCommerce — block editor registration.
 *
 * Every block is rendered on the server (the same output as the shortcodes), so the
 * editor shows a live preview with ServerSideRender and only adds the settings panel.
 */

import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Disabled,
	PanelBody,
	RangeControl,
	SelectControl,
	TextControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const CATEGORY = 'woocommerce';
const ICON = 'hammer';

/**
 * Build an edit component: a settings panel plus the server-rendered preview.
 *
 * @param {string}   name     Block name.
 * @param {Function} controls Returns the settings controls for the block.
 * @return {Function} Edit component.
 */
function createEdit( name, controls ) {
	return function Edit( props ) {
		const blockProps = useBlockProps();
		const panel = controls ? controls( props ) : null;

		return (
			<div { ...blockProps }>
				{ panel && (
					<InspectorControls>
						<PanelBody title={ __( 'Settings', 'bidra-auctions-for-woocommerce' ) }>
							{ panel }
						</PanelBody>
					</InspectorControls>
				) }
				<Disabled>
					<ServerSideRender
						block={ name }
						attributes={ props.attributes }
					/>
				</Disabled>
			</div>
		);
	};
}

function limitControl( { attributes, setAttributes }, max = 48 ) {
	return (
		<RangeControl
			label={ __( 'Number of items', 'bidra-auctions-for-woocommerce' ) }
			value={ attributes.limit }
			min={ 1 }
			max={ max }
			onChange={ ( limit ) => setAttributes( { limit: limit || 1 } ) }
		/>
	);
}

function columnsControl( { attributes, setAttributes } ) {
	return (
		<RangeControl
			label={ __( 'Columns', 'bidra-auctions-for-woocommerce' ) }
			value={ attributes.columns }
			min={ 1 }
			max={ 6 }
			onChange={ ( columns ) =>
				setAttributes( { columns: columns || 1 } )
			}
		/>
	);
}

function auctionControl( { attributes, setAttributes } ) {
	return (
		<TextControl
			label={ __( 'Auction product ID', 'bidra-auctions-for-woocommerce' ) }
			help={ __(
				'Leave at 0 to show the auction being viewed (single product template).',
				'bidra-auctions-for-woocommerce'
			) }
			type="number"
			min={ 0 }
			value={ attributes.auctionId }
			onChange={ ( value ) =>
				setAttributes( { auctionId: parseInt( value, 10 ) || 0 } )
			}
		/>
	);
}

const blocks = {
	'bafw/auction-grid': {
		title: __( 'Auction grid', 'bidra-auctions-for-woocommerce' ),
		description: __(
			'A grid of live, ending soon, upcoming or finished auctions.',
			'bidra-auctions-for-woocommerce'
		),
		controls: ( props ) => {
			const { attributes, setAttributes } = props;

			return (
				<>
					<SelectControl
						label={ __( 'Show', 'bidra-auctions-for-woocommerce' ) }
						value={ attributes.status }
						options={ [
							{
								label: __( 'Live auctions', 'bidra-auctions-for-woocommerce' ),
								value: 'running',
							},
							{
								label: __( 'Ending soon', 'bidra-auctions-for-woocommerce' ),
								value: 'ending_soon',
							},
							{
								label: __( 'Upcoming auctions', 'bidra-auctions-for-woocommerce' ),
								value: 'scheduled',
							},
							{
								label: __( 'Finished auctions', 'bidra-auctions-for-woocommerce' ),
								value: 'finished',
							},
						] }
						onChange={ ( status ) => setAttributes( { status } ) }
					/>
					{ limitControl( props ) }
					{ columnsControl( props ) }
					<TextControl
						label={ __( 'Product category slugs', 'bidra-auctions-for-woocommerce' ) }
						help={ __(
							'Comma separated. Leave empty for all categories.',
							'bidra-auctions-for-woocommerce'
						) }
						value={ attributes.category }
						onChange={ ( category ) =>
							setAttributes( { category } )
						}
					/>
					{ attributes.status === 'running' && (
						<>
							<SelectControl
								label={ __( 'Order by', 'bidra-auctions-for-woocommerce' ) }
								value={ attributes.orderby }
								options={ [
									{
										label: __( 'Date added', 'bidra-auctions-for-woocommerce' ),
										value: 'date',
									},
									{
										label: __( 'End date', 'bidra-auctions-for-woocommerce' ),
										value: 'end_date',
									},
									{
										label: __( 'Current price', 'bidra-auctions-for-woocommerce' ),
										value: 'price',
									},
									{
										label: __( 'Title', 'bidra-auctions-for-woocommerce' ),
										value: 'title',
									},
									{
										label: __( 'Random', 'bidra-auctions-for-woocommerce' ),
										value: 'rand',
									},
								] }
								onChange={ ( orderby ) =>
									setAttributes( { orderby } )
								}
							/>
							<SelectControl
								label={ __( 'Order', 'bidra-auctions-for-woocommerce' ) }
								value={ attributes.order }
								options={ [
									{
										label: __( 'Descending', 'bidra-auctions-for-woocommerce' ),
										value: 'DESC',
									},
									{
										label: __( 'Ascending', 'bidra-auctions-for-woocommerce' ),
										value: 'ASC',
									},
								] }
								onChange={ ( order ) =>
									setAttributes( { order } )
								}
							/>
						</>
					) }
				</>
			);
		},
	},
	'bafw/auction-countdown': {
		title: __( 'Auction countdown', 'bidra-auctions-for-woocommerce' ),
		description: __(
			'The countdown of one auction, or of the auction being viewed.',
			'bidra-auctions-for-woocommerce'
		),
		controls: auctionControl,
	},
	'bafw/auction-bid-form': {
		title: __( 'Auction bid form', 'bidra-auctions-for-woocommerce' ),
		description: __(
			'Dates, countdown and bid form of one auction, or of the auction being viewed.',
			'bidra-auctions-for-woocommerce'
		),
		controls: auctionControl,
	},
	'bafw/recent-bids': {
		title: __( 'Recent bids', 'bidra-auctions-for-woocommerce' ),
		description: __(
			'A table of the latest bids placed across the store.',
			'bidra-auctions-for-woocommerce'
		),
		controls: ( props ) => limitControl( props, 50 ),
	},
	'bafw/my-auctions': {
		title: __( 'My auctions', 'bidra-auctions-for-woocommerce' ),
		description: __(
			'The auctions the logged-in customer has bid on.',
			'bidra-auctions-for-woocommerce'
		),
		controls: ( props ) => (
			<>
				{ limitControl( props ) }
				{ columnsControl( props ) }
			</>
		),
	},
	'bafw/watchlist': {
		title: __( 'Auction watchlist', 'bidra-auctions-for-woocommerce' ),
		description: __(
			'The auctions the logged-in customer is watching.',
			'bidra-auctions-for-woocommerce'
		),
		controls: ( props ) => (
			<>
				{ limitControl( props ) }
				{ columnsControl( props ) }
			</>
		),
	},
	'bafw/auction-status-filter': {
		title: __( 'Auction status filter', 'bidra-auctions-for-woocommerce' ),
		description: __(
			'Links that filter a product archive by auction status: live, upcoming or ended.',
			'bidra-auctions-for-woocommerce'
		),
		controls: null,
	},
};

Object.keys( blocks ).forEach( ( name ) => {
	const block = blocks[ name ];

	// Attributes, supports and rendering are registered in PHP (includes/Blocks.php).
	registerBlockType( name, {
		apiVersion: 3,
		title: block.title,
		description: block.description,
		category: CATEGORY,
		icon: ICON,
		edit: createEdit( name, block.controls ),
		save: () => null,
	} );
} );
