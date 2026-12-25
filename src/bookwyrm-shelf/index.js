/**
 * Registers the BookWyrm Shelf block.
 *
 * @see https://developer.wordpress.org/block-editor/reference-guides/block-api/block-registration/
 */
import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

/**
 * Lets webpack process CSS, SASS or SCSS files referenced in JavaScript files.
 */
import './style.scss';

/**
 * Internal dependencies
 */
import Edit from './edit';
import metadata from './block.json';

registerBlockType( metadata.name, {
	edit: Edit,
	variations: [
		{
			name: 'reading',
			title: __( 'BookWyrm – Currently Reading', 'blocks-for-bookwyrm' ),
			description: __(
				'Lists currently reading books from a BookWyrm instance.',
				'blocks-for-bookwyrm'
			),
			attributes: { shelfType: 'reading' },
			isDefault: true,
		},
		{
			name: 'read',
			title: __( 'BookWyrm – Read', 'blocks-for-bookwyrm' ),
			description: __(
				'Lists read books from a BookWyrm instance.',
				'blocks-for-bookwyrm'
			),
			attributes: { shelfType: 'read' },
		},
		{
			name: 'to-read',
			title: __( 'BookWyrm – To Read', 'blocks-for-bookwyrm' ),
			description: __(
				'Lists to-read books from a BookWyrm instance.',
				'blocks-for-bookwyrm'
			),
			attributes: { shelfType: 'to-read' },
		},
		{
			name: 'stopped-reading',
			title: __( 'BookWyrm – Stopped Reading', 'blocks-for-bookwyrm' ),
			description: __(
				'Lists stopped-reading books from a BookWyrm instance.',
				'blocks-for-bookwyrm'
			),
			attributes: { shelfType: 'stopped-reading' },
		},
		{
			name: 'custom',
			title: __( 'BookWyrm – Custom Shelf', 'blocks-for-bookwyrm' ),
			description: __(
				'Lists books from a custom BookWyrm shelf URL.',
				'blocks-for-bookwyrm'
			),
			attributes: { shelfType: 'custom' },
		},
	],
} );
