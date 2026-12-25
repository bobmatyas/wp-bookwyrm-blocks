export function createBookDiv () {
	let newElement = document.createElement('div');
	return newElement;
}
export function getBookCover ( isbn ) {
	/* get covers from OpenLibrary as they are more standardized 
		Format: https://covers.openlibrary.org/b/isbn/9780385533225-S.jpg
	*/
	return `https://covers.openlibrary.org/b/isbn/${isbn}-L.jpg`;
}

export function renderError ( container ) {
	const newError = document.createElement('p');
	newError.textContent = '⚠️ Sorry, there has been an error fetching the feed.';
	newError.style.fontWeight = 'bold';
	const readListDiv = document.querySelector( container );
	document.querySelector( container ).style.display = 'block';
	readListDiv.appendChild( newError );
}

export function trimProtocolAndTrailingSlash ( url ) {
	return url.replace( /(http(s)?:\/\/)|(\/+$)/g, '').replace(/\/+/g, '/');
}

export function configurePluginMessage ( configured ) {
	if ( configured === 'no') 
		return `⚠️ Configure your BookWyrm username and instance in the block settings.`
	else 
		return `This message only appears in the editor. The block will display your books on the front-end of your site.`
}

export function parseShelfUrl( url ) {
	if ( ! url ) {
		return null;
	}

	let normalized = url.trim();
	if ( ! /^https?:\/\//i.test( normalized ) ) {
		normalized = `https://${ normalized.replace( /^\/+/, '' ) }`;
	}

	try {
		const parsed = new URL( normalized );
		const match = parsed.pathname.match(
			/\/user\/([^/]+)\/(?:books|shelf)\/([^/]+)\/?$/
		);
		if ( ! match ) {
			return null;
		}

		const shelf = match[ 2 ].replace( /\.json$/i, '' ).toLowerCase();
		if ( ! /^[a-z0-9_-]+$/.test( shelf ) ) {
			return null;
		}

		return {
			instance: parsed.hostname.toLowerCase(),
			username: decodeURIComponent( match[ 1 ] ),
			shelf,
		};
	} catch ( e ) {
		return null;
	}
}

export function getShelfLabel( shelfType, parsedCustomShelf ) {
	const labels = {
		reading: 'Currently Reading',
		read: 'Read',
		'to-read': 'To Read',
		'stopped-reading': 'Stopped Reading',
		custom: parsedCustomShelf?.shelf || 'Custom shelf',
	};

	return labels[ shelfType ] || 'Shelf';
}