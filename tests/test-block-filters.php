<?php
/**
 * Render assertions for Tainá block filter allowlists.
 *
 * From a WordPress install with the theme mounted:
 * wp eval-file /path/to/taina-repo/tests/test-block-filters.php
 */

if ( ! function_exists( 'taina_append_text_navigation' ) ) {
	$filter_files = array(
		dirname( __DIR__ ) . '/taina/inc/block-filters.php',
		'/var/www/html/wp-content/themes/taina/inc/block-filters.php',
	);

	foreach ( $filter_files as $filter_file ) {
		if ( is_readable( $filter_file ) ) {
			require_once $filter_file;
			break;
		}
	}
}

$GLOBALS['taina_test_failures'] = 0;

/**
 * Record a failed assertion.
 *
 * @param string $label Test label.
 * @param string $detail Failure detail.
 */
function taina_test_fail( $label, $detail ) {
	$GLOBALS['taina_test_failures']++;
	echo 'FAIL: ' . $label . ' — ' . $detail . "\n";
}

/**
 * Assert two values are identical.
 *
 * @param string $label Test label.
 * @param mixed  $expected Expected value.
 * @param mixed  $actual Actual value.
 */
function taina_test_same( $label, $expected, $actual ) {
	if ( $expected !== $actual ) {
		taina_test_fail( $label, 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
		return;
	}

	echo 'PASS: ' . $label . "\n";
}

/**
 * Assert that haystack contains needle.
 *
 * @param string $label Test label.
 * @param string $needle Needle.
 * @param string $haystack Haystack.
 */
function taina_test_contains( $label, $needle, $haystack ) {
	if ( false === strpos( $haystack, $needle ) ) {
		taina_test_fail( $label, 'missing ' . var_export( $needle, true ) . ' in ' . $haystack );
		return;
	}

	echo 'PASS: ' . $label . "\n";
}

/**
 * Assert that haystack does not contain needle.
 *
 * @param string $label Test label.
 * @param string $needle Needle.
 * @param string $haystack Haystack.
 */
function taina_test_not_contains( $label, $needle, $haystack ) {
	if ( false !== strpos( $haystack, $needle ) ) {
		taina_test_fail( $label, 'unexpected ' . var_export( $needle, true ) . ' in ' . $haystack );
		return;
	}

	echo 'PASS: ' . $label . "\n";
}

$nav_html = '<nav class="wp-block-navigation is-layout-flex"></nav>';

foreach ( array( 'mobile', 'always', 'never' ) as $overlay_menu ) {
	$rendered = taina_append_text_navigation(
		$nav_html,
		array(
			'attrs' => array(
				'overlayMenu' => $overlay_menu,
			),
		)
	);
	taina_test_contains(
		'navigation keeps overlayMenu ' . $overlay_menu,
		'wp-block-navigation--overlay-menu-' . $overlay_menu,
		$rendered
	);
}

$malicious_overlay = 'mobile " data-taina-breakout="1';
$rendered_probe    = taina_append_text_navigation(
	$nav_html,
	array(
		'attrs' => array(
			'overlayMenu' => $malicious_overlay,
		),
	)
);
taina_test_contains( 'navigation rejects quoted overlayMenu', 'wp-block-navigation--overlay-menu-mobile', $rendered_probe );
taina_test_not_contains( 'navigation quoted overlayMenu does not break out', 'data-taina-breakout', $rendered_probe );
taina_test_not_contains( 'navigation quoted overlayMenu is not printed raw', $malicious_overlay, $rendered_probe );

$cover_html = '<div class="wp-block-cover is-style-taina-cover-title-as-background"><span aria-hidden="true" class="wp-block-cover__background"></span><div class="wp-block-cover__inner-container"><h2>Title</h2></div></div>';

$cover_cases = array(
	'hex'               => array( 'customOverlayColor' => '#112233', 'expect' => '#112233' ),
	'short hex'         => array( 'customOverlayColor' => '#abc', 'expect' => '#abc' ),
	'hex8'              => array( 'customOverlayColor' => '#11223344', 'expect' => '#11223344' ),
	'rgb comma'         => array( 'customOverlayColor' => 'rgb(17, 34, 51)', 'expect' => 'rgb(17, 34, 51)' ),
	'rgb space'         => array( 'customOverlayColor' => 'rgb(0 0 0)', 'expect' => 'rgb(0 0 0)' ),
	'rgb space alpha'   => array( 'customOverlayColor' => 'rgb(0 0 0 / 0.5)', 'expect' => 'rgb(0 0 0 / 0.5)' ),
	'rgba comma'        => array( 'customOverlayColor' => 'rgba(17, 34, 51, 0.5)', 'expect' => 'rgba(17, 34, 51, 0.5)' ),
	'hsl comma'         => array( 'customOverlayColor' => 'hsl(10, 20%, 30%)', 'expect' => 'hsl(10, 20%, 30%)' ),
	'hsl space'         => array( 'customOverlayColor' => 'hsl(10 20% 30%)', 'expect' => 'hsl(10 20% 30%)' ),
	'named color'       => array( 'customOverlayColor' => 'Red', 'expect' => 'Red' ),
	'preset var'        => array( 'customOverlayColor' => 'var(--wp--preset--color--primary)', 'expect' => 'var(--wp--preset--color--primary)' ),
	'invalid hex8'      => array( 'customOverlayColor' => '#1122334455', 'expect' => 'var(--wp--preset--color--background)' ),
	'css function junk' => array( 'customOverlayColor' => 'rgb(17, 34, 51) extra', 'expect' => 'var(--wp--preset--color--background)' ),
	'css injection'     => array( 'customOverlayColor' => 'red;background-image:url(https://example.test/x)', 'expect' => 'var(--wp--preset--color--background)' ),
	'var url fallback'  => array( 'customOverlayColor' => 'var(--x, url(https://evil.test/x))', 'expect' => 'var(--wp--preset--color--background)' ),
	'important'         => array( 'customOverlayColor' => 'red !important', 'expect' => 'var(--wp--preset--color--background)' ),
	'unhashed hex'      => array( 'customOverlayColor' => '112233', 'expect' => 'var(--wp--preset--color--background)' ),
	'rgb letters'       => array( 'customOverlayColor' => 'rgb(ged)', 'expect' => 'var(--wp--preset--color--background)' ),
	'palette slug'      => array( 'overlayColor' => 'primary', 'expect' => 'var(--wp--preset--color--primary)' ),
	'hyphenated slug'   => array( 'overlayColor' => 'background-alt', 'expect' => 'var(--wp--preset--color--background-alt)' ),
	'slug injection'    => array( 'overlayColor' => 'primary);background-image:url(https://example.test/x)', 'expect' => 'var(--wp--preset--color--background)' ),
);

foreach ( $cover_cases as $label => $case ) {
	$attrs = array(
		'className' => 'is-style-taina-cover-title-as-background',
	);
	if ( isset( $case['customOverlayColor'] ) ) {
		$attrs['customOverlayColor'] = $case['customOverlayColor'];
	}
	if ( isset( $case['overlayColor'] ) ) {
		$attrs['overlayColor'] = $case['overlayColor'];
	}

	$rendered = taina_apply_text_as_background_style_to_cover( $cover_html, array( 'attrs' => $attrs ) );
	taina_test_contains( 'cover ' . $label, 'color:' . $case['expect'], $rendered );
	taina_test_not_contains( 'cover ' . $label . ' has no injected url', 'url(', $rendered );
}

taina_test_same( 'sanitize hex8', '#11223344', taina_sanitize_css_color( '#11223344' ) );
taina_test_same( 'sanitize space rgb', 'rgb(0 0 0)', taina_sanitize_css_color( 'rgb(0 0 0)' ) );
taina_test_same( 'reject css injection', '', taina_sanitize_css_color( 'red;background-image:url(https://example.test/x)' ) );
taina_test_same( 'reject var url fallback', '', taina_sanitize_css_color( 'var(--x, url(https://evil.test/x))' ) );
taina_test_same( 'reject rgb letters', '', taina_sanitize_css_color( 'rgb(ged)' ) );

if ( $GLOBALS['taina_test_failures'] > 0 ) {
	echo $GLOBALS['taina_test_failures'] . " failure(s)\n";
	exit( 1 );
}

echo "All block filter tests passed\n";
