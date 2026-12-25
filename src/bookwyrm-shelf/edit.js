/**
 * Retrieves the translation of text.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/packages/packages-i18n/
 */
import { __ } from '@wordpress/i18n';
import {
	configurePluginMessage,
	getShelfLabel,
	parseShelfUrl,
} from '../inc/shared';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, TextControl, SelectControl } from '@wordpress/components';
import './editor.scss';

/**
 * Get placeholder image URLs from editor settings.
 *
 * @return {{ svg: string, png: string }} Placeholder URLs.
 */
function getPlaceholderUrls() {
	let placeholderSvg = '';
	let placeholderPng = '';

	if (
		typeof wp !== 'undefined' &&
		wp.data &&
		wp.data.select &&
		wp.data.select( 'core/block-editor' )
	) {
		try {
			const settings = wp.data.select( 'core/block-editor' ).getSettings();
			if ( settings?.blocksForBookwyrm ) {
				placeholderSvg = settings.blocksForBookwyrm.placeholderSvg || '';
				placeholderPng = settings.blocksForBookwyrm.placeholderPng || '';
			}
		} catch ( e ) {
			// Settings not available, use global fallback.
		}
	}

	if ( ! placeholderSvg && window.blocksForBookwyrm ) {
		placeholderSvg = window.blocksForBookwyrm.placeholderSvg || '';
		placeholderPng = window.blocksForBookwyrm.placeholderPng || '';
	}

	return { svg: placeholderSvg, png: placeholderPng };
}

export default function Edit( { attributes, setAttributes } ) {
	const {
		bookwyrmUserName,
		bookwyrmInstance,
		placeholderType = 'svg',
		shelfType = 'reading',
		customShelfUrl = '',
	} = attributes;
	const placeholders = getPlaceholderUrls();
	const selectedPlaceholder =
		placeholderType === 'svg' ? placeholders.svg : placeholders.png;
	const parsedCustomShelf = parseShelfUrl( customShelfUrl );
	const isCustom = shelfType === 'custom';
	const isConfigured = isCustom
		? Boolean( parsedCustomShelf || ( customShelfUrl && bookwyrmUserName && bookwyrmInstance ) )
		: Boolean( bookwyrmUserName && bookwyrmInstance );
	const shelfLabel = getShelfLabel( shelfType, parsedCustomShelf );

	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Settings', 'blocks-for-bookwyrm' ) }>
					<SelectControl
						label={ __( 'Shelf', 'blocks-for-bookwyrm' ) }
						value={ shelfType }
						options={ [
							{
								label: __( 'Currently Reading', 'blocks-for-bookwyrm' ),
								value: 'reading',
							},
							{
								label: __( 'Read', 'blocks-for-bookwyrm' ),
								value: 'read',
							},
							{
								label: __( 'To Read', 'blocks-for-bookwyrm' ),
								value: 'to-read',
							},
							{
								label: __( 'Stopped Reading', 'blocks-for-bookwyrm' ),
								value: 'stopped-reading',
							},
							{
								label: __( 'Custom shelf', 'blocks-for-bookwyrm' ),
								value: 'custom',
							},
						] }
						onChange={ ( value ) => setAttributes( { shelfType: value } ) }
						__nextHasNoMarginBottom={ true }
					/>
					{ isCustom ? (
						<TextControl
							label={ __( 'Custom Shelf URL', 'blocks-for-bookwyrm' ) }
							help={ __(
								'Paste the public shelf URL. The plugin will add the .json extension.',
								'blocks-for-bookwyrm'
							) }
							value={ customShelfUrl }
							onChange={ ( value ) =>
								setAttributes( { customShelfUrl: value } )
							}
							__next40pxDefaultSize={ true }
							__nextHasNoMarginBottom={ true }
						/>
					) : (
						<>
							<TextControl
								label={ __( 'Bookwyrm Username', 'blocks-for-bookwyrm' ) }
								value={ bookwyrmUserName }
								onChange={ ( value ) =>
									setAttributes( { bookwyrmUserName: value } )
								}
								__next40pxDefaultSize={ true }
								__nextHasNoMarginBottom={ true }
							/>
							<TextControl
								label={ __( 'Bookwyrm Instance', 'blocks-for-bookwyrm' ) }
								value={ bookwyrmInstance }
								onChange={ ( value ) =>
									setAttributes( { bookwyrmInstance: value } )
								}
								__next40pxDefaultSize={ true }
								__nextHasNoMarginBottom={ true }
							/>
						</>
					) }
				</PanelBody>
				<PanelBody
					title={ __( 'Placeholder Cover', 'blocks-for-bookwyrm' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Placeholder Type', 'blocks-for-bookwyrm' ) }
						value={ placeholderType }
						options={ [
							{
								label: __( 'SVG (Simple)', 'blocks-for-bookwyrm' ),
								value: 'svg',
							},
							{
								label: __( 'PNG (Fancy)', 'blocks-for-bookwyrm' ),
								value: 'png',
							},
						] }
						onChange={ ( value ) =>
							setAttributes( { placeholderType: value } )
						}
						__nextHasNoMarginBottom={ true }
					/>
					{ placeholderType && (
						<div style={ { marginTop: '16px', textAlign: 'center' } }>
							<p
								style={ {
									marginBottom: '8px',
									fontSize: '12px',
									color: '#757575',
								} }
							>
								{ __( 'Preview:', 'blocks-for-bookwyrm' ) }
							</p>
							<img
								src={
									placeholderType === 'svg'
										? placeholders.svg
										: placeholders.png
								}
								alt={ __( 'Placeholder preview', 'blocks-for-bookwyrm' ) }
								style={ {
									width: '150px',
									height: '225px',
									border: '1px solid #ddd',
									display: 'block',
									margin: '0 auto',
								} }
							/>
						</div>
					) }
				</PanelBody>
			</InspectorControls>
			<div
				{ ...useBlockProps() }
				data-user={ attributes.bookwyrmUserName }
				data-instance={ attributes.bookwyrmInstance }
			>
				<div className="configuration--message">
					{ ! isConfigured ? (
						<p className="bookwyrm-editor-notice bookwyrm-editor-notice-red">
							{ isCustom
								? __(
										'⚠️ Paste a public BookWyrm shelf URL in the block settings.',
										'blocks-for-bookwyrm'
								  )
								: configurePluginMessage( 'no' ) }
						</p>
					) : (
						<p className="bookwyrm-editor-notice bookwyrm-editor-notice-green">
							Displaying <b>{ shelfLabel }</b>
							{ isCustom && parsedCustomShelf
								? ` from ${ parsedCustomShelf.username } at ${ parsedCustomShelf.instance }`
								: ` books from ${ bookwyrmUserName } at ${ bookwyrmInstance }` }
							<br />
							{ configurePluginMessage( 'yes' ) }
						</p>
					) }
				</div>
				<div className="shelf--list read--list">
					{ [ 1, 2, 3 ].map( ( item ) => (
						<div className="book" key={ item }>
							{ selectedPlaceholder ? (
								<img
									src={ selectedPlaceholder }
									alt={ __(
										'Placeholder book cover',
										'blocks-for-bookwyrm'
									) }
									className="bookwyrm-book-cover"
									width="150"
									height="225"
								/>
							) : (
								<div className="bookwyrm-book-cover bookwyrm-book-cover-editor" />
							) }
							<p className="bookwyrm-book-title">
								<cite>Test Book Title</cite>
								<span className="bookwyrm-book-author">
									by Example Author
								</span>
							</p>
						</div>
					) ) }
				</div>
			</div>
		</>
	);
}
