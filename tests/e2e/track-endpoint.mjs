/**
 * End-to-end tests for POST /wp-json/programs/v1/track against a running site.
 *
 *     npm run test:e2e                                   # http://university.local
 *     WP_BASE_URL=https://example.test npm run test:e2e
 *
 * Needs Node 18+ (built-in fetch), no packages. The nonce is read from a page of the site, as
 * the browser script does. The three accepted cases add three lines to today's log.
 */

/* eslint-disable no-console */

const BASE = ( process.env.WP_BASE_URL || 'http://university.local' ).replace(
	/\/$/,
	''
);

const page = await ( await fetch( `${ BASE }/programmes/` ) ).text();
const config = page.match( /window\.universityTracking = (\{.*?\});/ );
if ( ! config ) {
	console.error(
		'window.universityTracking not found on /programmes/. Is the theme active and built?'
	);
	process.exit( 1 );
}

const endpoint = JSON.parse( config[ 1 ] ).endpoint;
const bare = `${ BASE }/wp-json/programs/v1/track`;
const referer = `${ BASE }/programmes/undergraduate/?email=someone@example.com`;
const valid = {
	type: 'click',
	event: 'link',
	link: { label: 'apply-now' },
	content_data: {
		sectionName: 'programme-overview',
		uiComponent: 'componentLink',
	},
};
const raw = ( body ) => ( { raw: body } );

const cases = [
	[ 'valid link', 204, valid ],
	[
		'valid button, unknown keys dropped',
		204,
		{
			type: 'click',
			event: 'button',
			button: { label: 'open-enquiry-form', extra: 1 },
			content_data: {
				sectionName: 'programme-overview',
				uiComponent: 'componentButton',
				email: 'a@b.c',
			},
			email: 'a@b.c',
		},
	],
	[ 'no nonce', 403, valid, bare ],
	[ 'bad nonce', 403, valid, `${ bare }?_wpnonce=abc123` ],
	[ 'type not click', 400, { ...valid, type: 'view' } ],
	[ 'event not allowed', 400, { ...valid, event: 'form' } ],
	[ 'label under the wrong key', 400, { ...valid, event: 'button' } ],
	[ 'label too long', 400, { ...valid, link: { label: 'a'.repeat( 80 ) } } ],
	[ 'label not a slug', 400, { ...valid, link: { label: 'Apply Now' } } ],
	[
		'label with markup',
		400,
		{ ...valid, link: { label: '<script>alert(1)</script>' } },
	],
	[
		'content_data missing',
		400,
		{ type: 'click', event: 'link', link: { label: 'a' } },
	],
	[
		'content_data value not a string',
		400,
		{ ...valid, content_data: { sectionName: [ 'x' ], uiComponent: 'c' } },
	],
	[ 'malformed JSON', 400, raw( '{"type":"click",' ) ],
	[ 'JSON array', 400, raw( '[1,2]' ) ],
	[ 'empty body', 400, raw( '' ) ],
	[ 'nested too deep', 400, { ...valid, link: { label: { a: { b: 1 } } } } ],
	[ 'body over 2 KB', 413, { ...valid, pad: 'a'.repeat( 3000 ) } ],
	[
		'markup in content_data is cleaned',
		204,
		{
			...valid,
			content_data: { sectionName: '<b>x</b>', uiComponent: 'c"d' },
		},
	],
];

let failed = 0;

for ( const [ name, expected, body, url = endpoint ] of cases ) {
	const response = await fetch( url, {
		method: 'POST',
		headers: { 'Content-Type': 'application/json', Referer: referer },
		body: body.raw !== undefined ? body.raw : JSON.stringify( body ),
	} );
	const ok = response.status === expected;
	failed += ok ? 0 : 1;
	console.log(
		`${ ok ? 'ok  ' : 'FAIL' } ${ response.status } ${ name }${
			ok ? '' : ` (expected ${ expected })`
		}`
	);
}

const get = await fetch( endpoint );
failed += get.status === 404 ? 0 : 1;
console.log(
	`${ get.status === 404 ? 'ok  ' : 'FAIL' } ${ get.status } GET is not routed`
);

console.log(
	failed ? `${ failed } failed` : `All ${ cases.length + 1 } checks passed`
);
process.exit( failed ? 1 : 0 );
