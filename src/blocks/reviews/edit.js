/**
 * WordPress dependencies
 */
import apiFetch from '@wordpress/api-fetch';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	Button,
	CheckboxControl,
	PanelBody,
	Placeholder,
	RangeControl,
	SelectControl,
	ToggleControl,
	ToggleGroupControl as StableToggleGroupControl,
	ToggleGroupControlOption as StableToggleGroupControlOption,
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis -- WP 6.9 fallback; stable names ship with WP 7.0.
	__experimentalToggleGroupControl as ExperimentalToggleGroupControl,
	// eslint-disable-next-line @wordpress/no-unsafe-wp-apis -- See above.
	__experimentalToggleGroupControlOption as ExperimentalToggleGroupControlOption,
} from '@wordpress/components';
import { useEffect, useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';
import ServerSideRender from '@wordpress/server-side-render';

const ToggleGroupControl =
	StableToggleGroupControl || ExperimentalToggleGroupControl;
const ToggleGroupControlOption =
	StableToggleGroupControlOption || ExperimentalToggleGroupControlOption;

const PLATFORMS = { google: 'Google', facebook: 'Facebook' };
const ADMIN_SOURCES_URL = 'admin.php?page=isudev-reviews-sources';

function useRestList( path ) {
	const [ items, setItems ] = useState( null );

	useEffect( () => {
		let active = true;
		apiFetch( { path } )
			.then( ( result ) => active && setItems( result ) )
			.catch( () => active && setItems( [] ) );
		return () => {
			active = false;
		};
	}, [ path ] );

	return items;
}

function TemplatePicker( { templates, value, onChange } ) {
	if ( ! templates ) {
		return null;
	}

	const options = [
		{
			slug: '',
			title: __( 'Site default', 'isudev-reviews' ),
			description: __( 'Follows Reviews › Templates.', 'isudev-reviews' ),
		},
		...templates,
	];

	return (
		<div className="isurev-template-picker">
			{ options.map( ( template ) => (
				<Button
					key={ template.slug || 'default' }
					className="isurev-template-picker__option"
					variant={
						value === template.slug ? 'primary' : 'secondary'
					}
					disabled={ template.locked }
					aria-pressed={ value === template.slug }
					onClick={ () => onChange( template.slug ) }
					__next40pxDefaultSize
				>
					<span className="isurev-template-picker__title">
						{ template.title }
						{ template.tier === 'pro' && (
							<span className="isurev-template-picker__badge">
								{ __( 'Pro', 'isudev-reviews' ) }
							</span>
						) }
					</span>
					{ template.description && (
						<span className="isurev-template-picker__desc">
							{ template.description }
						</span>
					) }
				</Button>
			) ) }
		</div>
	);
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		sourceIds,
		template,
		layout,
		columns,
		limit,
		minRating,
		textLines,
		showSummary,
		withText,
		showPhotos,
		showReviewLink,
	} = attributes;
	const isBadge = layout === 'badge';
	const blockProps = useBlockProps();
	const sources = useRestList( '/isudev-reviews/v1/sources' );
	const templates = useRestList( '/isudev-reviews/v1/templates' );

	const toggleSource = ( id, checked ) =>
		setAttributes( {
			sourceIds: checked
				? [ ...sourceIds, id ]
				: sourceIds.filter( ( sourceId ) => sourceId !== id ),
		} );

	// Choosing sources only matters when there is a choice.
	const hasSourceChoice = sources?.length > 1 || sourceIds.length > 0;

	const inspector = (
		<InspectorControls>
			{ sources?.length === 0 && (
				<PanelBody>
					<p>
						<a href={ ADMIN_SOURCES_URL }>
							{ __(
								'Connect your Google reviews first.',
								'isudev-reviews'
							) }
						</a>
					</p>
				</PanelBody>
			) }
			<PanelBody title={ __( 'Layout', 'isudev-reviews' ) }>
				<ToggleGroupControl
					label={ __( 'Layout', 'isudev-reviews' ) }
					hideLabelFromVision
					value={ layout }
					onChange={ ( value ) => setAttributes( { layout: value } ) }
					isBlock
					__next40pxDefaultSize
					__nextHasNoMarginBottom
				>
					<ToggleGroupControlOption
						value="grid"
						label={ __( 'Grid', 'isudev-reviews' ) }
					/>
					<ToggleGroupControlOption
						value="slider"
						label={ __( 'Carousel', 'isudev-reviews' ) }
					/>
					<ToggleGroupControlOption
						value="badge"
						label={ __( 'Rating only', 'isudev-reviews' ) }
					/>
				</ToggleGroupControl>
				{ ! isBadge && (
					<>
						<RangeControl
							label={ __( 'Columns', 'isudev-reviews' ) }
							help={ __(
								'Fewer on narrow screens.',
								'isudev-reviews'
							) }
							value={ columns }
							onChange={ ( value ) =>
								setAttributes( { columns: value } )
							}
							min={ 1 }
							max={ 6 }
							__next40pxDefaultSize
							__nextHasNoMarginBottom
						/>
						<ToggleControl
							label={ __(
								'Show rating summary',
								'isudev-reviews'
							) }
							checked={ showSummary }
							onChange={ ( value ) =>
								setAttributes( { showSummary: value } )
							}
							__nextHasNoMarginBottom
						/>
					</>
				) }
				<ToggleControl
					label={ __(
						'Show the “Write a review” button',
						'isudev-reviews'
					) }
					help={ __(
						'Opens the review form of your business on Google. Not shown for sample reviews.',
						'isudev-reviews'
					) }
					checked={ showReviewLink }
					onChange={ ( value ) =>
						setAttributes( { showReviewLink: value } )
					}
					__nextHasNoMarginBottom
				/>
			</PanelBody>
			{ ! isBadge && (
				<PanelBody title={ __( 'Which reviews', 'isudev-reviews' ) }>
					<RangeControl
						label={ __( 'Number of reviews', 'isudev-reviews' ) }
						value={ limit }
						onChange={ ( value ) =>
							setAttributes( { limit: value } )
						}
						min={ 1 }
						max={ 100 }
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					<SelectControl
						label={ __( 'Rating', 'isudev-reviews' ) }
						value={ String( minRating <= 1 ? 0 : minRating ) }
						options={ [
							{
								value: '0',
								label: __( 'All ratings', 'isudev-reviews' ),
							},
							...[ 2, 3, 4 ].map( ( rating ) => ( {
								value: String( rating ),
								label: sprintf(
									/* translators: %d: number of stars. */
									__( '%d stars and more', 'isudev-reviews' ),
									rating
								),
							} ) ),
							{
								value: '5',
								label: __( 'Only 5 stars', 'isudev-reviews' ),
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { minRating: Number( value ) } )
						}
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Only reviews with text',
							'isudev-reviews'
						) }
						checked={ withText }
						onChange={ ( value ) =>
							setAttributes( { withText: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			) }
			{ hasSourceChoice && (
				<PanelBody title={ __( 'Sources', 'isudev-reviews' ) }>
					{ sources?.map( ( source ) => (
						<CheckboxControl
							key={ source.id }
							label={ `${ source.name } (${
								PLATFORMS[ source.platform ] || source.platform
							})` }
							checked={ sourceIds.includes( source.id ) }
							onChange={ ( checked ) =>
								toggleSource( source.id, checked )
							}
							__nextHasNoMarginBottom
						/>
					) ) }
					<p className="components-base-control__help">
						{ __(
							'None selected shows all sources.',
							'isudev-reviews'
						) }
					</p>
				</PanelBody>
			) }
			{ ! isBadge && (
				<PanelBody
					title={ __( 'Card', 'isudev-reviews' ) }
					initialOpen={ false }
				>
					<TemplatePicker
						templates={ templates }
						value={ template }
						onChange={ ( slug ) =>
							setAttributes( { template: slug } )
						}
					/>
					<RangeControl
						label={ __(
							'Visible lines before "Read more"',
							'isudev-reviews'
						) }
						value={ textLines }
						onChange={ ( value ) =>
							setAttributes( { textLines: value } )
						}
						min={ 2 }
						max={ 20 }
						__next40pxDefaultSize
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Show reviewer photos', 'isudev-reviews' ) }
						help={ __(
							'Photos load from Google servers. When off, visitors see initials and nothing is requested from Google.',
							'isudev-reviews'
						) }
						checked={ showPhotos }
						onChange={ ( value ) =>
							setAttributes( { showPhotos: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			) }
		</InspectorControls>
	);

	return (
		<div { ...blockProps }>
			{ inspector }
			<ServerSideRender
				block="isudev-reviews/reviews"
				attributes={ attributes }
				skipBlockSupportAttributes
				EmptyResponsePlaceholder={ () => (
					<Placeholder
						icon="star-filled"
						label={ __( 'Reviews', 'isudev-reviews' ) }
						instructions={ __(
							'There are no reviews to show with these settings.',
							'isudev-reviews'
						) }
					>
						<Button
							variant="primary"
							href={ ADMIN_SOURCES_URL }
							__next40pxDefaultSize
						>
							{ __( 'Manage sources', 'isudev-reviews' ) }
						</Button>
					</Placeholder>
				) }
			/>
		</div>
	);
}
