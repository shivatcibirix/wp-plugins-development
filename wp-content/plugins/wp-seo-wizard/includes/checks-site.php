<?php
/**
 * SEO Checklist, Whole Website: categories, checks and running them.
 *
 * The checks run only when an administrator clicks "Run checks" (a few requests to the site itself:
 * home page, robots.txt, sitemap, http:// address). The results are saved in the option
 * 'wpsw_site_checks' ( array( 'time' => timestamp, 'groups' => wpsw_run_checks() result ) ), so opening
 * the screen again shows them without running anything.
 *
 * Context passed to each check: array(
 *   'url'    => home address, 'fetch' => wpsw_fetch_url() of the home page,
 *   'doc'    => wpsw_parse_html() of the home page, 'robots' => wpsw_fetch_url() of /robots.txt,
 *   'post'   => null (the Homepage checks reuse the Individual Page checks).
 * )
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categories of the Whole Website checklist.
 *
 * @return array
 */
function wpsw_site_check_categories() {
	$categories = array(
		'indexing'  => array(
			'label'       => __( 'Indexing & Crawling', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-visibility',
			'description' => __( 'Can search engines find and read your site?', 'wp-seo-wizard' ),
		),
		'homepage'  => array(
			'label'       => __( 'Homepage', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-admin-home',
			'description' => __( 'The most important page of your site.', 'wp-seo-wizard' ),
		),
		'security'  => array(
			'label'       => __( 'HTTPS & Security', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-lock',
			'description' => __( 'Search engines prefer secure sites.', 'wp-seo-wizard' ),
		),
		'identity'  => array(
			'label'       => __( 'Site Identity & Trust', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-id',
			'description' => __( 'Name, icon and pages that make your site look trustworthy.', 'wp-seo-wizard' ),
		),
		'content'   => array(
			'label'       => __( 'Content', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-media-document',
			'description' => __( 'Leftover demo content and thin pages.', 'wp-seo-wizard' ),
		),
		'technical' => array(
			'label'       => __( 'Speed & Technical', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-performance',
			'description' => __( 'Server speed and software versions.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the categories of the Whole Website checklist.
	 *
	 * @param array $categories id => array( label, icon, description ).
	 */
	return apply_filters( 'wpsw_site_check_categories', $categories );
}

/**
 * Checks of the Whole Website checklist (see includes/checklist.php for the format).
 *
 * @return array
 */
function wpsw_site_checks() {
	$checks = array(
		// Indexing & Crawling.
		array(
			'id'       => 'search_visibility',
			'category' => 'indexing',
			'label'    => __( 'Search engines are allowed', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_search_visibility',
			'help'     => __( 'Go to Settings > Reading and untick "Discourage search engines from indexing this site".', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'permalinks',
			'category' => 'indexing',
			'label'    => __( 'SEO-friendly addresses (permalinks)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_permalinks',
			'help'     => __( 'Go to Settings > Permalinks and choose "Post name". Do this on a new site; on an existing site, old addresses need redirects.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'homepage_status',
			'category' => 'indexing',
			'label'    => __( 'Home page loads', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_homepage_status',
			'help'     => __( 'The home page must answer with status 200 (OK). Check that the site is online and not in maintenance mode.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'homepage_noindex',
			'category' => 'indexing',
			'label'    => __( 'Home page can be indexed', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_noindex',
			'help'     => __( 'Remove the "noindex" robots tag or X-Robots-Tag header from the home page (check Settings > Reading and your SEO or theme settings).', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'robots_txt',
			'category' => 'indexing',
			'label'    => __( 'robots.txt file', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_robots',
			'help'     => __( 'robots.txt tells search engines what they may crawl. It must not block the whole site ("Disallow: /") and should list your sitemap ("Sitemap: https://...").', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'xml_sitemap',
			'category' => 'indexing',
			'label'    => __( 'XML sitemap', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_sitemap',
			'help'     => __( 'A sitemap lists your pages for search engines. WordPress makes one at /wp-sitemap.xml unless a plugin or theme turned it off.', 'wp-seo-wizard' ),
		),

		// Homepage (same checks as Individual Page).
		array(
			'id'       => 'homepage_title',
			'category' => 'homepage',
			'label'    => __( 'Title tag', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_title',
			'help'     => __( 'The title is the blue link in Google. Aim for 30-60 characters with your brand and main topic.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'homepage_description',
			'category' => 'homepage',
			'label'    => __( 'Meta description', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_description',
			'help'     => __( 'The description is the text under the link in Google. Aim for 70-160 characters that make people click.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'homepage_h1',
			'category' => 'homepage',
			'label'    => __( 'One main heading (H1)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_h1',
			'help'     => __( 'Each page should have exactly one H1 heading that says what the page is about.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'homepage_social',
			'category' => 'homepage',
			'label'    => __( 'Social sharing tags (Open Graph)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_open_graph',
			'help'     => __( 'Open Graph tags (og:title, og:description, og:image) control how the page looks when shared on Facebook, LinkedIn, WhatsApp and others.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'homepage_schema',
			'category' => 'homepage',
			'label'    => __( 'Structured data (schema)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_schema',
			'help'     => __( 'Structured data (JSON-LD) tells Google who you are (Organization or Person, WebSite). It can bring rich results.', 'wp-seo-wizard' ),
		),

		// HTTPS & Security.
		array(
			'id'       => 'https_addresses',
			'category' => 'security',
			'label'    => __( 'Site uses HTTPS', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_https',
			'help'     => __( 'Install an SSL certificate (ask your host), then change both addresses in Settings > General to https://.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'http_redirect',
			'category' => 'security',
			'label'    => __( 'http:// redirects to https://', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_http_redirect',
			'help'     => __( 'Visitors and search engines using http:// should be sent to https:// with a permanent (301) redirect. Ask your host or add the rule to .htaccess.', 'wp-seo-wizard' ),
		),

		// Site Identity & Trust.
		array(
			'id'       => 'site_title',
			'category' => 'identity',
			'label'    => __( 'Site title', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_site_title',
			'help'     => __( 'Set your site or brand name in Settings > General > Site Title.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'tagline',
			'category' => 'identity',
			'label'    => __( 'Tagline', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_tagline',
			'help'     => __( 'Replace the default tagline in Settings > General, or leave it empty.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'site_icon',
			'category' => 'identity',
			'label'    => __( 'Site icon (favicon)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_site_icon',
			'help'     => __( 'Google shows the site icon next to your results. Add one in Appearance > Customize > Site Identity (or Settings > General), at least 512 x 512 pixels.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'www_consistency',
			'category' => 'identity',
			'label'    => __( 'One version of the address', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_www',
			'help'     => __( 'In Settings > General, "WordPress Address" and "Site Address" should use the same host (both with www or both without).', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'privacy_page',
			'category' => 'identity',
			'label'    => __( 'Privacy policy page', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_privacy_page',
			'help'     => __( 'Publish a privacy policy and choose it in Settings > Privacy. It builds trust with visitors and search engines.', 'wp-seo-wizard' ),
		),

		// Content.
		array(
			'id'       => 'sample_content',
			'category' => 'content',
			'label'    => __( 'No demo content', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_sample_content',
			'help'     => __( 'Delete or rewrite the "Hello world!" post and the "Sample Page" that WordPress adds on install.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'uncategorized',
			'category' => 'content',
			'label'    => __( 'Default category renamed', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_uncategorized',
			'help'     => __( 'Rename "Uncategorized" in Posts > Categories to a real topic, so its archive page is useful.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'attachment_pages',
			'category' => 'content',
			'label'    => __( 'No separate pages for media files', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_attachment_pages',
			'help'     => __( 'Pages made for every uploaded image are thin content. WordPress 6.4+ turns them off on new sites; older sites keep them until you turn them off (an SEO plugin or the option "wp_attachment_pages_enabled").', 'wp-seo-wizard' ),
		),

		// Speed & Technical.
		array(
			'id'       => 'response_time',
			'category' => 'technical',
			'label'    => __( 'Server response time', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_response_time',
			'help'     => __( 'A slow server hurts rankings and visitors. Use page caching, good hosting and fewer heavy plugins.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'compression',
			'category' => 'technical',
			'label'    => __( 'Compression (gzip / Brotli)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_compression',
			'help'     => __( 'Compressed pages load faster. Ask your host to turn on gzip or Brotli, or use a caching plugin that does it.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'wp_version',
			'category' => 'technical',
			'label'    => __( 'WordPress is up to date', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_wp_version',
			'help'     => __( 'Update WordPress in Dashboard > Updates. Updates fix security holes and speed problems.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'php_version',
			'category' => 'technical',
			'label'    => __( 'PHP version', 'wp-seo-wizard' ),
			'callback' => 'wpsw_site_check_php_version',
			'help'     => __( 'Newer PHP versions are faster and safer. Ask your host to switch to PHP 8.1 or newer.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the checks of the Whole Website checklist.
	 *
	 * @param array $checks See includes/checklist.php.
	 */
	return apply_filters( 'wpsw_site_checks', $checks );
}

/**
 * Run the Whole Website checks and save the results (option 'wpsw_site_checks').
 *
 * @return array Saved data: array( 'time', 'groups' ).
 */
function wpsw_run_site_checks() {
	$home  = home_url( '/' );
	$fetch = wpsw_fetch_url( $home, 'browser', 5 );
	$html  = isset( $fetch['final']['body'] ) ? $fetch['final']['body'] : '';

	$context = array(
		'url'    => $home,
		'fetch'  => $fetch,
		'doc'    => wpsw_parse_html( $html, $home ),
		'robots' => wpsw_fetch_url( home_url( '/robots.txt' ), 'browser', 3 ),
		'post'   => null,
	);

	$data = array(
		'time'   => time(),
		'groups' => wpsw_run_checks( wpsw_site_checks(), wpsw_site_check_categories(), $context ),
	);
	update_option( 'wpsw_site_checks', $data, false );
	return $data;
}

/**
 * Last saved Whole Website results, or null when the checks never ran.
 *
 * @return array|null
 */
function wpsw_get_site_checks() {
	$data = get_option( 'wpsw_site_checks' );
	return ( is_array( $data ) && isset( $data['groups'] ) ) ? $data : null;
}

/*
 * ------------------------------------------------------------------
 * Check callbacks. Each returns wpsw_result( status, message ), or null when it does not apply.
 * ------------------------------------------------------------------
 */

/**
 * Settings > Reading > Search engine visibility.
 *
 * @return array
 */
function wpsw_site_check_search_visibility() {
	if ( '0' === (string) get_option( 'blog_public' ) ) {
		return wpsw_result( 'fail', __( 'Search engines are asked NOT to index this site.', 'wp-seo-wizard' ) );
	}
	return wpsw_result( 'pass', __( 'Search engines may index this site.', 'wp-seo-wizard' ) );
}

/**
 * Permalink structure.
 *
 * @return array
 */
function wpsw_site_check_permalinks() {
	$structure = (string) get_option( 'permalink_structure' );
	if ( '' === $structure ) {
		return wpsw_result( 'fail', __( 'Plain addresses like ?p=123 are used. They say nothing about the page.', 'wp-seo-wizard' ) );
	}
	if ( false === strpos( $structure, '%postname%' ) ) {
		/* translators: %s: permalink structure. */
		return wpsw_result( 'warning', sprintf( __( 'Structure %s does not contain the post name.', 'wp-seo-wizard' ), $structure ) );
	}
	/* translators: %s: permalink structure. */
	return wpsw_result( 'pass', sprintf( __( 'Structure: %s', 'wp-seo-wizard' ), $structure ) );
}

/**
 * Home page answers with 200.
 *
 * @param array $context See file header.
 * @return array
 */
function wpsw_site_check_homepage_status( $context ) {
	$fetch = $context['fetch'];
	if ( '' !== $fetch['error'] || empty( $fetch['final'] ) ) {
		/* translators: %s: error message. */
		return wpsw_result( 'fail', sprintf( __( 'The home page could not be loaded: %s', 'wp-seo-wizard' ), $fetch['error'] ) );
	}
	$code  = $fetch['final']['code'];
	$hops  = count( $fetch['hops'] ) - 1;
	$extra = $hops ? ' ' . sprintf(
		/* translators: %d: number of redirects. */
		_n( '(after %d redirect)', '(after %d redirects)', $hops, 'wp-seo-wizard' ),
		$hops
	) : '';
	if ( 200 !== $code ) {
		/* translators: %d: HTTP status code. */
		return wpsw_result( 'fail', sprintf( __( 'The home page answers with status %d.', 'wp-seo-wizard' ), $code ) . $extra );
	}
	return wpsw_result( $hops ? 'warning' : 'pass', __( 'The home page answers with status 200 (OK).', 'wp-seo-wizard' ) . $extra );
}

/**
 * robots.txt exists, does not block everything, lists a sitemap.
 *
 * @param array $context See file header.
 * @return array
 */
function wpsw_site_check_robots( $context ) {
	$robots = $context['robots'];
	if ( '' !== $robots['error'] || empty( $robots['final'] ) || 200 !== $robots['final']['code'] ) {
		return wpsw_result( 'warning', __( 'No robots.txt file was found.', 'wp-seo-wizard' ) );
	}
	$body = $robots['final']['body'];
	if ( wpsw_robots_blocks_all( $body ) ) {
		return wpsw_result( 'fail', __( 'robots.txt blocks the whole site for all search engines ("Disallow: /").', 'wp-seo-wizard' ) );
	}
	if ( ! preg_match( '/^\s*sitemap\s*:/im', $body ) ) {
		return wpsw_result( 'warning', __( 'robots.txt exists but does not list a sitemap.', 'wp-seo-wizard' ) );
	}
	return wpsw_result( 'pass', __( 'robots.txt exists, allows crawling and lists a sitemap.', 'wp-seo-wizard' ) );
}

/**
 * Does robots.txt contain "Disallow: /" for all user agents ("User-agent: *")?
 *
 * @param string $body robots.txt content.
 * @return bool
 */
function wpsw_robots_blocks_all( $body ) {
	$for_all = false;
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $body ) as $line ) {
		$line = trim( preg_replace( '/#.*$/', '', $line ) );
		if ( preg_match( '/^user-agent\s*:\s*(.+)$/i', $line, $m ) ) {
			$for_all = ( '*' === trim( $m[1] ) );
		} elseif ( $for_all && preg_match( '/^disallow\s*:\s*\/\s*$/i', $line ) ) {
			return true;
		}
	}
	return false;
}

/**
 * An XML sitemap can be loaded (address from robots.txt first, then the usual addresses).
 *
 * @param array $context See file header.
 * @return array
 */
function wpsw_site_check_sitemap( $context ) {
	$candidates = array();
	if ( ! empty( $context['robots']['final']['body'] ) && preg_match_all( '/^\s*sitemap\s*:\s*(\S+)/im', $context['robots']['final']['body'], $m ) ) {
		$candidates = $m[1];
	}
	if ( function_exists( 'get_sitemap_url' ) && get_sitemap_url( 'index' ) ) {
		$candidates[] = get_sitemap_url( 'index' ); // WordPress' own sitemap (also right for plain permalinks).
	}
	// Usual names (WordPress, Rank Math / Yoast, others), also behind "/index.php/" permalinks.
	$front = 0 === strpos( (string) get_option( 'permalink_structure' ), '/index.php' ) ? '/index.php' : '';
	foreach ( array( 'wp-sitemap.xml', 'sitemap_index.xml', 'sitemap.xml' ) as $name ) {
		$candidates[] = home_url( $front . '/' . $name );
	}

	foreach ( array_slice( array_unique( $candidates ), 0, 6 ) as $url ) {
		$url = wpsw_clean_url( $url );
		if ( '' === $url ) {
			continue;
		}
		$fetch = wpsw_fetch_url( $url, 'browser', 3 );
		if ( ! empty( $fetch['final'] ) && 200 === $fetch['final']['code'] && preg_match( '/<(urlset|sitemapindex)[\s>]/i', $fetch['final']['body'] ) ) {
			/* translators: %s: sitemap address. */
			return wpsw_result( 'pass', sprintf( __( 'Sitemap found: %s', 'wp-seo-wizard' ), $fetch['final']['url'] ) );
		}
	}
	return wpsw_result( 'fail', __( 'No XML sitemap was found.', 'wp-seo-wizard' ) );
}

/**
 * Home and site addresses use https.
 *
 * @return array
 */
function wpsw_site_check_https() {
	$home = 0 === stripos( home_url(), 'https://' );
	$site = 0 === stripos( site_url(), 'https://' );
	if ( $home && $site ) {
		return wpsw_result( 'pass', __( 'Both site addresses use https://.', 'wp-seo-wizard' ) );
	}
	if ( $home || $site ) {
		return wpsw_result( 'warning', __( 'Only one of the two addresses in Settings > General uses https://.', 'wp-seo-wizard' ) );
	}
	return wpsw_result( 'fail', __( 'The site uses http://, not https://.', 'wp-seo-wizard' ) );
}

/**
 * The http:// home address redirects permanently to https://.
 *
 * @return array
 */
function wpsw_site_check_http_redirect() {
	if ( 0 !== stripos( home_url(), 'https://' ) ) {
		return wpsw_result( 'info', __( 'Skipped: the site does not use https:// yet.', 'wp-seo-wizard' ) );
	}
	$http = set_url_scheme( home_url( '/' ), 'http' );
	$hop  = wpsw_request_once( $http );
	if ( is_wp_error( $hop ) ) {
		/* translators: %s: error message. */
		return wpsw_result( 'warning', sprintf( __( 'The http:// address could not be checked: %s', 'wp-seo-wizard' ), $hop->get_error_message() ) );
	}
	$location = wpsw_header( $hop['headers'], 'location' );
	$to_https = 0 === stripos( $location, 'https://' );
	if ( $to_https && in_array( $hop['code'], array( 301, 308 ), true ) ) {
		/* translators: %d: HTTP status code. */
		return wpsw_result( 'pass', sprintf( __( 'http:// redirects to https:// with a permanent %d redirect.', 'wp-seo-wizard' ), $hop['code'] ) );
	}
	if ( $to_https ) {
		/* translators: %d: HTTP status code. */
		return wpsw_result( 'warning', sprintf( __( 'http:// redirects to https:// with a temporary %d redirect. Use 301.', 'wp-seo-wizard' ), $hop['code'] ) );
	}
	/* translators: %d: HTTP status code. */
	return wpsw_result( 'fail', sprintf( __( 'http:// does not redirect to https:// (status %d). Search engines may see two copies of the site.', 'wp-seo-wizard' ), $hop['code'] ) );
}

/**
 * Site title set.
 *
 * @return array
 */
function wpsw_site_check_site_title() {
	$name = trim( (string) get_option( 'blogname' ) );
	if ( '' === $name ) {
		return wpsw_result( 'fail', __( 'The site title is empty.', 'wp-seo-wizard' ) );
	}
	/* translators: %s: site title. */
	return wpsw_result( 'pass', sprintf( __( 'Site title: %s', 'wp-seo-wizard' ), $name ) );
}

/**
 * Tagline is not WordPress' old default.
 *
 * @return array
 */
function wpsw_site_check_tagline() {
	$tagline = trim( (string) get_option( 'blogdescription' ) );
	// phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- Compare with WordPress' own translated default.
	if ( in_array( $tagline, array( 'Just another WordPress site', __( 'Just another WordPress site' ) ), true ) ) {
		return wpsw_result( 'warning', __( 'The tagline is still "Just another WordPress site".', 'wp-seo-wizard' ) );
	}
	if ( '' === $tagline ) {
		return wpsw_result( 'info', __( 'No tagline (that is fine).', 'wp-seo-wizard' ) );
	}
	/* translators: %s: tagline. */
	return wpsw_result( 'pass', sprintf( __( 'Tagline: %s', 'wp-seo-wizard' ), $tagline ) );
}

/**
 * Site icon set.
 *
 * @return array
 */
function wpsw_site_check_site_icon() {
	return has_site_icon()
		? wpsw_result( 'pass', __( 'A site icon is set.', 'wp-seo-wizard' ) )
		: wpsw_result( 'warning', __( 'No site icon is set.', 'wp-seo-wizard' ) );
}

/**
 * Home and site addresses use the same host.
 *
 * @return array
 */
function wpsw_site_check_www() {
	$home = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$site = strtolower( (string) wp_parse_url( site_url(), PHP_URL_HOST ) );
	if ( $home !== $site ) {
		/* translators: 1: host of the site address, 2: host of the WordPress address. */
		return wpsw_result( 'warning', sprintf( __( 'The addresses use different hosts: %1$s and %2$s.', 'wp-seo-wizard' ), $home, $site ) );
	}
	/* translators: %s: host name. */
	return wpsw_result( 'pass', sprintf( __( 'Both addresses use %s.', 'wp-seo-wizard' ), $home ) );
}

/**
 * Privacy policy page published.
 *
 * @return array
 */
function wpsw_site_check_privacy_page() {
	$page_id = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
		return wpsw_result( 'pass', __( 'A privacy policy page is published.', 'wp-seo-wizard' ) );
	}
	return wpsw_result( 'warning', __( 'No published privacy policy page is set.', 'wp-seo-wizard' ) );
}

/**
 * WordPress' demo post and page are gone.
 *
 * @return array
 */
function wpsw_site_check_sample_content() {
	$found = array();
	$post  = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $post && 'publish' === $post->post_status ) {
		$found[] = '"' . get_the_title( $post ) . '"';
	}
	$page = get_page_by_path( 'sample-page', OBJECT, 'page' );
	if ( $page && 'publish' === $page->post_status ) {
		$found[] = '"' . get_the_title( $page ) . '"';
	}
	if ( $found ) {
		/* translators: %s: list of titles. */
		return wpsw_result( 'warning', sprintf( __( 'Demo content is still published: %s', 'wp-seo-wizard' ), implode( ', ', $found ) ) );
	}
	return wpsw_result( 'pass', __( 'No demo post or page is published.', 'wp-seo-wizard' ) );
}

/**
 * Default category is not "Uncategorized" (with posts in it).
 *
 * @return array|null Null when the default category is missing.
 */
function wpsw_site_check_uncategorized() {
	$term = get_term( (int) get_option( 'default_category' ), 'category' );
	if ( ! $term || is_wp_error( $term ) ) {
		return null;
	}
	if ( 'uncategorized' === $term->slug && $term->count > 0 ) {
		/* translators: %d: number of posts. */
		return wpsw_result( 'warning', sprintf( _n( '"Uncategorized" has %d post.', '"Uncategorized" has %d posts.', $term->count, 'wp-seo-wizard' ), $term->count ) );
	}
	/* translators: %s: category name. */
	return wpsw_result( 'pass', sprintf( __( 'Default category: %s', 'wp-seo-wizard' ), $term->name ) );
}

/**
 * Attachment pages turned off (WordPress 6.4+).
 *
 * @return array|null
 */
function wpsw_site_check_attachment_pages() {
	$enabled = get_option( 'wp_attachment_pages_enabled', null );
	if ( null === $enabled ) {
		return null; // WordPress older than 6.4: no such setting.
	}
	return '1' === (string) $enabled
		? wpsw_result( 'warning', __( 'Every uploaded file has its own page.', 'wp-seo-wizard' ) )
		: wpsw_result( 'pass', __( 'Media files have no separate pages.', 'wp-seo-wizard' ) );
}

/**
 * Home page response time.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_site_check_response_time( $context ) {
	if ( empty( $context['fetch']['final'] ) ) {
		return null;
	}
	$time = $context['fetch']['final']['time'];
	/* translators: %s: seconds. */
	$text = sprintf( __( 'The home page took %s seconds.', 'wp-seo-wizard' ), number_format_i18n( $time, 2 ) );
	if ( $time <= 0.8 ) {
		return wpsw_result( 'pass', $text );
	}
	return wpsw_result( $time <= 2 ? 'warning' : 'fail', $text );
}

/**
 * Home page is compressed.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_site_check_compression( $context ) {
	if ( empty( $context['fetch']['final'] ) ) {
		return null;
	}
	$encoding = strtolower( wpsw_header( $context['fetch']['final']['headers'], 'content-encoding' ) );
	if ( preg_match( '/\b(gzip|br|zstd|deflate)\b/', $encoding ) ) {
		/* translators: %s: compression name. */
		return wpsw_result( 'pass', sprintf( __( 'Pages are compressed (%s).', 'wp-seo-wizard' ), $encoding ) );
	}
	return wpsw_result( 'warning', __( 'Pages are not compressed.', 'wp-seo-wizard' ) );
}

/**
 * WordPress core update available (reads WordPress' own saved update check; no request).
 *
 * @return array
 */
function wpsw_site_check_wp_version() {
	$version = get_bloginfo( 'version' );
	$updates = get_site_transient( 'update_core' );
	if ( isset( $updates->updates ) && is_array( $updates->updates ) ) {
		foreach ( $updates->updates as $update ) {
			if ( isset( $update->response, $update->current ) && 'upgrade' === $update->response && version_compare( $update->current, $version, '>' ) ) {
				/* translators: 1: installed version, 2: available version. */
				return wpsw_result( 'warning', sprintf( __( 'WordPress %1$s is installed; %2$s is available.', 'wp-seo-wizard' ), $version, $update->current ) );
			}
		}
	}
	/* translators: %s: WordPress version. */
	return wpsw_result( 'pass', sprintf( __( 'WordPress %s is installed.', 'wp-seo-wizard' ), $version ) );
}

/**
 * PHP version.
 *
 * @return array
 */
function wpsw_site_check_php_version() {
	/* translators: %s: PHP version. */
	$text = sprintf( __( 'PHP %s', 'wp-seo-wizard' ), PHP_VERSION );
	return wpsw_result( version_compare( PHP_VERSION, '8.1', '>=' ) ? 'pass' : 'warning', $text );
}
