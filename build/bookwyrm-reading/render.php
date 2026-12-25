<?php
/**
 * Render callback for the legacy BookWyrm Currently Reading block.
 *
 * @package Blocks_For_Bookwyrm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$blocks_for_bookwyrm_attributes = ( isset( $attributes ) && is_array( $attributes ) ) ? $attributes : array();
blocks_for_bookwyrm_render_shelf_block( $blocks_for_bookwyrm_attributes, 'reading' );
