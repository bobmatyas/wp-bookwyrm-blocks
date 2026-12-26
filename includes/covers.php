<?php
/**
 * Cover helpers for Blocks for BookWyrm.
 *
 * @package Blocks_For_Bookwyrm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get default book cover placeholder URL.
 *
 * @param string $type The placeholder type: 'svg' or 'png'. Default 'svg'.
 * @return string The default cover URL.
 */
function blocks_for_bookwyrm_get_default_book_cover( $type = 'svg' ) {
	$filename = 'svg' === $type ? 'default-book-cover.svg' : 'default-book-cover.png';
	return plugins_url( 'assets/images/' . $filename, dirname( __DIR__ ) . '/blocks-for-bookwyrm.php' );
}

/**
 * Get the local directory used to store downloaded covers.
 *
 * @return array{dir:string,url:string}|false Directory path and URL, or false on failure.
 */
function blocks_for_bookwyrm_get_cover_storage() {
	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return false;
	}

	$dir = trailingslashit( $uploads['basedir'] ) . 'blocks-for-bookwyrm/covers';
	$url = trailingslashit( $uploads['baseurl'] ) . 'blocks-for-bookwyrm/covers';

	if ( ! wp_mkdir_p( $dir ) ) {
		return false;
	}

	$index_file = trailingslashit( $dir ) . 'index.php';
	if ( ! file_exists( $index_file ) ) {
		// Silence is golden.
		file_put_contents( $index_file, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	return array(
		'dir' => $dir,
		'url' => $url,
	);
}

/**
 * Find an already cached cover for a remote URL.
 *
 * @param string               $remote_url Remote cover URL.
 * @param array{dir:string,url:string} $storage   Cover storage paths.
 * @return string Local cover URL, or empty string if none exists.
 */
function blocks_for_bookwyrm_get_cached_cover_url( $remote_url, $storage ) {
	$hash = md5( $remote_url );

	foreach ( array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ) as $extension ) {
		$path = trailingslashit( $storage['dir'] ) . $hash . '.' . $extension;
		if ( file_exists( $path ) ) {
			return trailingslashit( $storage['url'] ) . $hash . '.' . $extension;
		}
	}

	return '';
}

/**
 * Map an image MIME type to a file extension.
 *
 * @param string $mime_type Image MIME type.
 * @return string File extension, or empty string if unsupported.
 */
function blocks_for_bookwyrm_get_cover_extension( $mime_type ) {
	$map = array(
		'image/jpeg' => 'jpg',
		'image/jpg'  => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
		'image/gif'  => 'gif',
	);

	return isset( $map[ $mime_type ] ) ? $map[ $mime_type ] : '';
}

/**
 * Download a remote cover and store it in the WordPress uploads directory.
 *
 * @param string $remote_url Remote cover URL.
 * @return string Local cover URL, or empty string on failure.
 */
function blocks_for_bookwyrm_cache_cover( $remote_url ) {
	$remote_url = esc_url_raw( $remote_url );
	if ( empty( $remote_url ) || ! wp_http_validate_url( $remote_url ) ) {
		return '';
	}

	$storage = blocks_for_bookwyrm_get_cover_storage();
	if ( ! $storage ) {
		return '';
	}

	$cached_url = blocks_for_bookwyrm_get_cached_cover_url( $remote_url, $storage );
	if ( $cached_url ) {
		return $cached_url;
	}

	$response = wp_safe_remote_get(
		$remote_url,
		array(
			'timeout'     => 15,
			'sslverify'   => true,
			'redirection' => 5,
		)
	);

	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return '';
	}

	$body = wp_remote_retrieve_body( $response );
	$size = strlen( $body );
	if ( $size < 100 || $size > 5 * MB_IN_BYTES ) {
		return '';
	}

	$image_info = getimagesizefromstring( $body );
	if ( empty( $image_info ) || empty( $image_info[0] ) || empty( $image_info[1] ) || empty( $image_info['mime'] ) ) {
		return '';
	}

	// OpenLibrary returns a 1x1 GIF when it has no cover for an ISBN.
	if ( 1 === (int) $image_info[0] && 1 === (int) $image_info[1] ) {
		return '';
	}

	$extension = blocks_for_bookwyrm_get_cover_extension( $image_info['mime'] );
	if ( empty( $extension ) ) {
		return '';
	}

	$hash = md5( $remote_url );
	$path = trailingslashit( $storage['dir'] ) . $hash . '.' . $extension;

	$written = file_put_contents( $path, $body ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	if ( false === $written ) {
		return '';
	}

	return trailingslashit( $storage['url'] ) . $hash . '.' . $extension;
}

/**
 * Resolve a book cover URL, preferring a locally stored BookWyrm cover.
 *
 * @param array  $book    Book data from the BookWyrm shelf JSON.
 * @param string $isbn    ISBN used only as a fallback lookup.
 * @param string $default Placeholder cover URL.
 * @return string Cover URL.
 */
function blocks_for_bookwyrm_resolve_book_cover( $book, $isbn, $default ) {
	$candidates = array();

	if ( ! empty( $book['cover']['url'] ) && is_string( $book['cover']['url'] ) ) {
		$candidates[] = $book['cover']['url'];
	}

	if ( ! empty( $isbn ) ) {
		$candidates[] = 'https://covers.openlibrary.org/b/isbn/' . rawurlencode( $isbn ) . '-L.jpg?default=false';
	}

	foreach ( $candidates as $remote_url ) {
		$local_url = blocks_for_bookwyrm_cache_cover( $remote_url );
		if ( $local_url ) {
			return $local_url;
		}
	}

	return $default ? $default : blocks_for_bookwyrm_get_default_book_cover();
}
