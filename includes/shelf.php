<?php
/**
 * Shelf helpers for Blocks for BookWyrm.
 *
 * @package Blocks_For_Bookwyrm
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default BookWyrm shelf identifiers and labels.
 *
 * @return array<string,string>
 */
function blocks_for_bookwyrm_get_default_shelves() {
	return array(
		'reading'          => 'Currently Reading',
		'read'             => 'Read',
		'to-read'          => 'To Read',
		'stopped-reading'  => 'Stopped Reading',
	);
}

/**
 * Normalize a BookWyrm instance host.
 *
 * @param string $instance Instance URL or host.
 * @return string Normalized host, or empty string if invalid.
 */
function blocks_for_bookwyrm_normalize_instance( $instance ) {
	$instance = preg_replace( '/(http(s)?:\/\/)|(\/+$)/', '', (string) $instance );
	$instance = preg_replace( '/\/+/', '/', $instance );
	$instance = trim( $instance, '/' );

	if ( empty( $instance ) || false !== strpos( $instance, '/' ) ) {
		return '';
	}

	return strtolower( $instance );
}

/**
 * Sanitize a BookWyrm shelf identifier.
 *
 * @param string $shelf Shelf identifier.
 * @return string Sanitized identifier, or empty string if invalid.
 */
function blocks_for_bookwyrm_sanitize_shelf_identifier( $shelf ) {
	$shelf = strtolower( trim( (string) $shelf ) );
	$shelf = preg_replace( '/\.json$/', '', $shelf );

	if ( ! preg_match( '/^[a-z0-9_-]+$/', $shelf ) ) {
		return '';
	}

	return $shelf;
}

/**
 * Parse a pasted BookWyrm shelf URL into instance, username, and shelf.
 *
 * Accepts public shelf URLs with or without a trailing slash or .json suffix.
 *
 * @param string $url Shelf URL or identifier.
 * @return array{instance:string,username:string,shelf:string}|false
 */
function blocks_for_bookwyrm_parse_shelf_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return false;
	}

	if ( ! preg_match( '#^https?://#i', $url ) ) {
		$url = 'https://' . ltrim( $url, '/' );
	}

	$parts = wp_parse_url( $url );
	if ( empty( $parts['host'] ) || empty( $parts['path'] ) ) {
		return false;
	}

	if ( ! preg_match( '#/user/([^/]+)/(?:books|shelf)/([^/]+)/?$#', $parts['path'], $matches ) ) {
		return false;
	}

	$username = rawurldecode( $matches[1] );
	$shelf    = blocks_for_bookwyrm_sanitize_shelf_identifier( $matches[2] );
	$instance = blocks_for_bookwyrm_normalize_instance( $parts['host'] . ( isset( $parts['port'] ) ? ':' . $parts['port'] : '' ) );

	if ( empty( $username ) || empty( $shelf ) || empty( $instance ) ) {
		return false;
	}

	return array(
		'instance' => $instance,
		'username' => $username,
		'shelf'    => $shelf,
	);
}

/**
 * Build a BookWyrm shelf JSON URL.
 *
 * @param string $instance Instance host.
 * @param string $username BookWyrm username.
 * @param string $shelf    Shelf identifier.
 * @return string JSON URL, or empty string if inputs are invalid.
 */
function blocks_for_bookwyrm_get_shelf_json_url( $instance, $username, $shelf ) {
	$instance = blocks_for_bookwyrm_normalize_instance( $instance );
	$shelf    = blocks_for_bookwyrm_sanitize_shelf_identifier( $shelf );
	$username = trim( (string) $username );

	if ( empty( $instance ) || empty( $username ) || empty( $shelf ) ) {
		return '';
	}

	return 'https://' . $instance . '/user/' . rawurlencode( $username ) . '/shelf/' . rawurlencode( $shelf ) . '.json?page=1';
}

/**
 * Whether an IP address is a public destination.
 *
 * @param string $ip IP address.
 * @return bool
 */
function blocks_for_bookwyrm_is_public_ip( $ip ) {
	$ip = trim( (string) $ip, '[]' );

	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
			return false;
		}

		$parts = array_map( 'intval', explode( '.', $ip ) );
		if ( 100 === $parts[0] && $parts[1] >= 64 && $parts[1] <= 127 ) {
			return false;
		}
		if ( 198 === $parts[0] && ( 18 === $parts[1] || 19 === $parts[1] ) ) {
			return false;
		}

		return true;
	}

	if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
		return (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	return false;
}

/**
 * Whether a URL is an HTTP(S) destination on a public host.
 *
 * Custom ports are allowed. Loopback, private, link-local, and other reserved
 * addresses are rejected.
 *
 * @param string $url Request URL.
 * @return bool
 */
function blocks_for_bookwyrm_is_public_http_url( $url ) {
	$url = esc_url_raw( (string) $url );
	if ( '' === $url ) {
		return false;
	}

	$parts = wp_parse_url( $url );
	if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
		return false;
	}

	$scheme = strtolower( $parts['scheme'] );
	if ( 'http' !== $scheme && 'https' !== $scheme ) {
		return false;
	}

	if ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return false;
	}

	$host = strtolower( trim( $parts['host'], '[]' ) );
	if ( '' === $host || 'localhost' === $host || str_ends_with( $host, '.localhost' ) ) {
		return false;
	}

	if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
		return blocks_for_bookwyrm_is_public_ip( $host );
	}

	$ips = array();
	$ipv4 = gethostbynamel( $host );
	if ( is_array( $ipv4 ) ) {
		$ips = array_merge( $ips, $ipv4 );
	}

	if ( function_exists( 'dns_get_record' ) ) {
		$aaaa = dns_get_record( $host, DNS_AAAA );
		if ( is_array( $aaaa ) ) {
			foreach ( $aaaa as $record ) {
				if ( ! empty( $record['ipv6'] ) ) {
					$ips[] = $record['ipv6'];
				}
			}
		}
	}

	if ( empty( $ips ) ) {
		return false;
	}

	foreach ( $ips as $ip ) {
		if ( ! blocks_for_bookwyrm_is_public_ip( $ip ) ) {
			return false;
		}
	}

	return true;
}

/**
 * GET a public HTTP(S) URL and validate every redirect destination.
 *
 * @param string $url  Request URL.
 * @param array  $args Request arguments.
 * @return array|WP_Error Response or error.
 */
function blocks_for_bookwyrm_remote_get( $url, $args = array() ) {
	$redirects = isset( $args['redirection'] ) ? (int) $args['redirection'] : 5;
	$args['redirection'] = 0;

	for ( $i = 0; $i <= $redirects; $i++ ) {
		if ( ! blocks_for_bookwyrm_is_public_http_url( $url ) ) {
			return new WP_Error( 'bookwyrm_unsafe_url', 'The request URL is not a public HTTP destination.' );
		}

		$response = wp_remote_get( $url, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( $code < 300 || $code > 399 ) {
			return $response;
		}

		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( empty( $location ) || ! is_string( $location ) ) {
			return $response;
		}

		$url = WP_Http::make_absolute_url( $location, $url );
	}

	return new WP_Error( 'bookwyrm_too_many_redirects', 'The request exceeded the redirect limit.' );
}

/**
 * Resolve shelf request details from block attributes.
 *
 * @param array  $attributes Block attributes.
 * @param string $forced_shelf Optional shelf identifier for legacy blocks.
 * @return array{instance:string,username:string,shelf:string,url:string}|false
 */
function blocks_for_bookwyrm_resolve_shelf_request( $attributes, $forced_shelf = '' ) {
	$username   = isset( $attributes['bookwyrmUserName'] ) ? trim( (string) $attributes['bookwyrmUserName'] ) : '';
	$instance   = isset( $attributes['bookwyrmInstance'] ) ? (string) $attributes['bookwyrmInstance'] : '';
	$shelf_type = isset( $attributes['shelfType'] ) ? (string) $attributes['shelfType'] : 'reading';
	$custom_url = isset( $attributes['customShelfUrl'] ) ? (string) $attributes['customShelfUrl'] : '';

	if ( ! empty( $forced_shelf ) ) {
		$shelf_type = $forced_shelf;
	}

	if ( 'custom' === $shelf_type ) {
		$parsed = blocks_for_bookwyrm_parse_shelf_url( $custom_url );
		if ( ! $parsed ) {
			$shelf = blocks_for_bookwyrm_sanitize_shelf_identifier( $custom_url );
			if ( empty( $shelf ) || empty( $username ) || empty( $instance ) ) {
				return false;
			}
			$parsed = array(
				'instance' => blocks_for_bookwyrm_normalize_instance( $instance ),
				'username' => $username,
				'shelf'    => $shelf,
			);
		}
	} else {
		$default_shelves = blocks_for_bookwyrm_get_default_shelves();
		if ( ! isset( $default_shelves[ $shelf_type ] ) ) {
			return false;
		}
		$parsed = array(
			'instance' => blocks_for_bookwyrm_normalize_instance( $instance ),
			'username' => $username,
			'shelf'    => $shelf_type,
		);
	}

	$url = blocks_for_bookwyrm_get_shelf_json_url( $parsed['instance'], $parsed['username'], $parsed['shelf'] );
	if ( empty( $url ) ) {
		return false;
	}

	$parsed['url'] = $url;
	return $parsed;
}

/**
 * Fetch a BookWyrm shelf JSON payload.
 *
 * @param string $url Shelf JSON URL.
 * @return array{status:string,data?:array} Fetch result with status ok, unavailable, or error.
 */
function blocks_for_bookwyrm_fetch_shelf( $url ) {
	$response = blocks_for_bookwyrm_remote_get(
		$url,
		array(
			'timeout'   => 15,
			'sslverify' => true,
			'headers'   => array(
				'Accept' => 'application/json',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return array( 'status' => 'error' );
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
if ( in_array( $code, array( 401, 403, 404 ), true ) ) {
		return array( 'status' => 'unavailable' );
	}

	$data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! isset( $data['orderedItems'] ) || ! is_array( $data['orderedItems'] ) ) {
		return array( 'status' => 'error' );
	}

	return array(
		'status' => 'ok',
		'data'   => $data,
	);
}

/**
 * Get an ISBN from BookWyrm book data.
 *
 * @param array $book Book data.
 * @return string ISBN, or empty string.
 */
function blocks_for_bookwyrm_get_book_isbn( $book ) {
	if ( ! empty( $book['isbn13'] ) ) {
		return (string) $book['isbn13'];
	}
	if ( ! empty( $book['isbn10'] ) ) {
		return (string) $book['isbn10'];
	}
	if ( ! empty( $book['isbn'] ) ) {
		return (string) $book['isbn'];
	}
	return '';
}

/**
 * Get an author label from cover metadata or the BookWyrm author endpoint.
 *
 * @param array $book Book data.
 * @return string Author label with "by " prefix, or empty string.
 */
function blocks_for_bookwyrm_get_book_author_label( $book ) {
	if ( ! empty( $book['cover']['name'] ) ) {
		$author_name = preg_match( '/^[^:]+/', $book['cover']['name'], $matches ) ? $matches[0] : '';
		if ( $author_name ) {
			return 'by ' . $author_name;
		}
	}

	$author_url = isset( $book['authors'][0] ) ? $book['authors'][0] : '';
	if ( empty( $author_url ) ) {
		return '';
	}

	$author_url = rtrim( $author_url, '/' );
	if ( substr( $author_url, -5 ) !== '.json' ) {
		$author_url .= '.json';
	}

	$response = blocks_for_bookwyrm_remote_get(
		$author_url,
		array(
			'timeout'   => 10,
			'sslverify' => true,
			'headers'   => array(
				'Accept' => 'application/json',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		return '';
	}

	$author_data = json_decode( wp_remote_retrieve_body( $response ), true );
	if ( ! empty( $author_data['name'] ) ) {
		return 'by ' . $author_data['name'];
	}

	return '';
}

/**
 * Render a shared shelf status message.
 *
 * @param string $message Message text.
 */
function blocks_for_bookwyrm_render_shelf_message( $message ) {
	echo '<div ' . wp_kses_data( get_block_wrapper_attributes() ) . '>';
	echo '<p style="font-weight: bold;">' . esc_html( $message ) . '</p>';
	echo '</div>';
}

/**
 * Render the shared feed error markup.
 */
function blocks_for_bookwyrm_render_feed_error() {
	blocks_for_bookwyrm_render_shelf_message( '⚠️ Sorry, there has been an error fetching the feed.' );
}

/**
 * Render the unavailable shelf markup.
 */
function blocks_for_bookwyrm_render_shelf_unavailable() {
	blocks_for_bookwyrm_render_shelf_message( 'This shelf is not publicly available.' );
}

/**
 * Render a BookWyrm shelf block.
 *
 * @param array  $attributes   Block attributes.
 * @param string $forced_shelf Optional shelf identifier for legacy blocks.
 */
function blocks_for_bookwyrm_render_shelf_block( $attributes, $forced_shelf = '' ) {
	$request = blocks_for_bookwyrm_resolve_shelf_request( $attributes, $forced_shelf );
	if ( ! $request ) {
		blocks_for_bookwyrm_render_feed_error();
		return;
	}

	$result = blocks_for_bookwyrm_fetch_shelf( $request['url'] );
	if ( 'unavailable' === $result['status'] ) {
		blocks_for_bookwyrm_render_shelf_unavailable();
		return;
	}
	if ( 'ok' !== $result['status'] || empty( $result['data'] ) ) {
		blocks_for_bookwyrm_render_feed_error();
		return;
	}

	$data = $result['data'];

	$placeholder_type = isset( $attributes['placeholderType'] ) ? $attributes['placeholderType'] : 'svg';
	$default_cover    = blocks_for_bookwyrm_get_default_book_cover( $placeholder_type );
	?>
	<div <?php echo wp_kses_data( get_block_wrapper_attributes() ); ?> data-user="<?php echo esc_attr( $request['username'] ); ?>" data-instance="<?php echo esc_attr( $request['instance'] ); ?>" data-shelf="<?php echo esc_attr( $request['shelf'] ); ?>">
		<div class="shelf--list read--list">
			<?php foreach ( $data['orderedItems'] as $book ) : ?>
				<?php
				$isbn         = blocks_for_bookwyrm_get_book_isbn( $book );
				$cover_alt    = ! empty( $book['cover']['name'] ) ? $book['cover']['name'] : ( isset( $book['title'] ) ? $book['title'] : '' );
				$book_title   = isset( $book['title'] ) ? $book['title'] : '';
				$author_label = blocks_for_bookwyrm_get_book_author_label( $book );
				$cover_url    = blocks_for_bookwyrm_resolve_book_cover( $book, $isbn, $default_cover );
				$book_id      = ! empty( $isbn ) ? $isbn : 'no-isbn-' . uniqid();
				?>
				<div class="book book-<?php echo esc_attr( $book_id ); ?>">
					<img src="<?php echo esc_url( $cover_url ); ?>" width="150" height="225" alt="<?php echo esc_attr( $cover_alt ); ?>" loading="lazy" class="bookwyrm-book-cover" data-default-cover="<?php echo esc_attr( $default_cover ); ?>" onload="if(this.naturalWidth === 1 && this.naturalHeight === 1) { this.src = this.dataset.defaultCover; }" onerror="this.onerror=null; this.src='<?php echo esc_js( $default_cover ); ?>';">
					<p class="bookwyrm-book-title">
						<cite><?php echo esc_html( $book_title ); ?></cite>
						<?php if ( $author_label ) : ?>
							<span class="bookwyrm-book-author"><?php echo esc_html( $author_label ); ?></span>
						<?php endif; ?>
					</p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
