<?php
/**
 * SEO Checklist, Individual Page: categories, checks and running them for one published post/page.
 *
 * Runs only when an administrator picks a page and clicks "Check page" (one request to the page).
 * Results are not saved.
 *
 * Context passed to each check: array(
 *   'url'     => permalink,
 *   'fetch'   => wpsw_fetch_url() of the page,
 *   'doc'     => wpsw_parse_html() of the page,
 *   'post'    => WP_Post, or null (the Whole Website "Homepage" checks reuse these callbacks without a post),
 *   'content' => wpsw_parse_html() of the post content only (links inside the content, not menus/footer),
 * )
 *
 * @package WP_SEO_Wizard
 */

defined( 'ABSPATH' ) || exit;

/**
 * Categories of the Individual Page checklist.
 *
 * @return array
 */
function wpsw_page_check_categories() {
	$categories = array(
		'indexing' => array(
			'label'       => __( 'Indexing', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-visibility',
			'description' => __( 'Can search engines index this page?', 'wp-seo-wizard' ),
		),
		'meta'     => array(
			'label'       => __( 'Title & Description', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-editor-textcolor',
			'description' => __( 'What people see in search results.', 'wp-seo-wizard' ),
		),
		'content'  => array(
			'label'       => __( 'Content & Headings', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-editor-paragraph',
			'description' => __( 'Structure and length of the text.', 'wp-seo-wizard' ),
		),
		'images'   => array(
			'label'       => __( 'Images', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-format-image',
			'description' => __( 'Alt text and featured image.', 'wp-seo-wizard' ),
		),
		'links'    => array(
			'label'       => __( 'Links', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-admin-links',
			'description' => __( 'Links inside the page content.', 'wp-seo-wizard' ),
		),
		'url'      => array(
			'label'       => __( 'URL', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-admin-site-alt3',
			'description' => __( 'The page address.', 'wp-seo-wizard' ),
		),
		'social'   => array(
			'label'       => __( 'Social Sharing', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-share',
			'description' => __( 'How the page looks when shared.', 'wp-seo-wizard' ),
		),
		'schema'   => array(
			'label'       => __( 'Structured Data', 'wp-seo-wizard' ),
			'icon'        => 'dashicons-networking',
			'description' => __( 'Schema markup for rich results.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the categories of the Individual Page checklist.
	 *
	 * @param array $categories id => array( label, icon, description ).
	 */
	return apply_filters( 'wpsw_page_check_categories', $categories );
}

/**
 * Checks of the Individual Page checklist (see includes/checklist.php for the format).
 *
 * @return array
 */
function wpsw_page_checks() {
	$checks = array(
		array(
			'id'       => 'page_status',
			'category' => 'indexing',
			'label'    => __( 'Page loads', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_status',
			'help'     => __( 'The page must answer with status 200 (OK), without redirects.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'noindex',
			'category' => 'indexing',
			'label'    => __( 'Page can be indexed', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_noindex',
			'help'     => __( 'A "noindex" robots tag or X-Robots-Tag header keeps the page out of Google. Remove it if the page should be found.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'canonical',
			'category' => 'indexing',
			'label'    => __( 'Canonical URL', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_canonical',
			'help'     => __( 'The canonical tag tells Google the main address of the page. It should point to the page itself, unless the page is a copy of another one.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'title',
			'category' => 'meta',
			'label'    => __( 'Title tag', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_title',
			'help'     => __( 'Write a unique title of 30-60 characters with the main keyword near the start.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'description',
			'category' => 'meta',
			'label'    => __( 'Meta description', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_description',
			'help'     => __( 'Write a unique description of 70-160 characters that sums up the page and invites the click. WordPress does not add one by itself.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'h1',
			'category' => 'content',
			'label'    => __( 'One main heading (H1)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_h1',
			'help'     => __( 'Use exactly one H1 heading. Most themes make the page title the H1, so use H2-H6 inside the content.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'subheadings',
			'category' => 'content',
			'label'    => __( 'Subheadings (H2)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_subheadings',
			'help'     => __( 'Split longer text into sections with H2 subheadings. It helps readers and search engines.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'word_count',
			'category' => 'content',
			'label'    => __( 'Content length', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_word_count',
			'help'     => __( 'Pages with very little text rarely rank. Aim for at least 300 words on pages meant to be found in search.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'image_alt',
			'category' => 'images',
			'label'    => __( 'Image alt text', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_image_alt',
			'help'     => __( 'Describe each image in its "Alternative text" (Media Library or the image block). Purely decorative images may use an empty alt.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'featured_image',
			'category' => 'images',
			'label'    => __( 'Featured image', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_featured_image',
			'help'     => __( 'Set a featured image. Themes, social networks and Google Discover use it.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'internal_links',
			'category' => 'links',
			'label'    => __( 'Internal links', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_internal_links',
			'help'     => __( 'Link to related pages of your own site from the content. It helps visitors and spreads ranking power.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'external_links',
			'category' => 'links',
			'label'    => __( 'External links', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_external_links',
			'help'     => '',
		),
		array(
			'id'       => 'url_format',
			'category' => 'url',
			'label'    => __( 'Short, clean URL', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_url',
			'help'     => __( 'Keep the address short (under 75 characters), lowercase, with words separated by hyphens. Changing the address of a published page needs a redirect.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'open_graph',
			'category' => 'social',
			'label'    => __( 'Open Graph tags', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_open_graph',
			'help'     => __( 'Open Graph tags (og:title, og:description, og:image) control how the page looks when shared on Facebook, LinkedIn, WhatsApp and others.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'twitter_card',
			'category' => 'social',
			'label'    => __( 'X (Twitter) card', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_twitter_card',
			'help'     => __( 'The twitter:card tag chooses how the page looks when shared on X. "summary_large_image" shows a big image.', 'wp-seo-wizard' ),
		),
		array(
			'id'       => 'schema',
			'category' => 'schema',
			'label'    => __( 'Structured data (schema)', 'wp-seo-wizard' ),
			'callback' => 'wpsw_page_check_schema',
			'help'     => __( 'Structured data (JSON-LD) describes the page to Google (Article, Product, FAQ, ...). It can bring rich results.', 'wp-seo-wizard' ),
		),
	);

	/**
	 * Filters the checks of the Individual Page checklist.
	 *
	 * @param array $checks See includes/checklist.php.
	 */
	return apply_filters( 'wpsw_page_checks', $checks );
}

/**
 * Run the Individual Page checks for one published post.
 *
 * @param WP_Post $post Post.
 * @return array( 'url', 'fetch', 'doc', 'groups' ).
 */
function wpsw_run_page_checks( $post ) {
	$url   = (string) get_permalink( $post );
	$fetch = wpsw_fetch_url( $url, 'browser', 5 );
	$html  = isset( $fetch['final']['body'] ) ? $fetch['final']['body'] : '';

	$context = array(
		'url'     => $url,
		'fetch'   => $fetch,
		'doc'     => wpsw_parse_html( $html, $url ),
		'post'    => $post,
		'content' => wpsw_parse_html( '<html><body>' . $post->post_content . '</body></html>', $url ),
	);

	return array(
		'url'    => $url,
		'fetch'  => $fetch,
		'doc'    => $context['doc'],
		'groups' => wpsw_run_checks( wpsw_page_checks(), wpsw_page_check_categories(), $context ),
	);
}

/**
 * Could the page be loaded? Checks that read the page return null otherwise (only "Page loads" reports it).
 *
 * @param array $context See file header.
 * @return bool
 */
function wpsw_page_loaded( $context ) {
	return ! empty( $context['fetch']['final'] ) && 200 === $context['fetch']['final']['code'];
}

/*
 * ------------------------------------------------------------------
 * Check callbacks. Each returns wpsw_result( status, message ), or null when it does not apply.
 * ------------------------------------------------------------------
 */

/**
 * Page answers 200, ideally without redirects.
 *
 * @param array $context See file header.
 * @return array
 */
function wpsw_page_check_status( $context ) {
	$fetch = $context['fetch'];
	if ( '' !== $fetch['error'] || empty( $fetch['final'] ) ) {
		/* translators: %s: error message. */
		return wpsw_result( 'fail', sprintf( __( 'The page could not be loaded: %s', 'wp-seo-wizard' ), $fetch['error'] ) );
	}
	$code = $fetch['final']['code'];
	if ( 200 !== $code ) {
		/* translators: %d: HTTP status code. */
		return wpsw_result( 'fail', sprintf( __( 'The page answers with status %d.', 'wp-seo-wizard' ), $code ) );
	}
	$hops = count( $fetch['hops'] ) - 1;
	if ( $hops ) {
		/* translators: 1: number of redirects, 2: final address. */
		return wpsw_result( 'warning', sprintf( _n( 'The page redirects %1$d time, to %2$s.', 'The page redirects %1$d times, to %2$s.', $hops, 'wp-seo-wizard' ), $hops, $fetch['final']['url'] ) );
	}
	return wpsw_result( 'pass', __( 'The page answers with status 200 (OK).', 'wp-seo-wizard' ) );
}

/**
 * No noindex in meta robots or X-Robots-Tag.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_noindex( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$doc    = $context['doc'];
	$meta   = implode( ', ', array_merge(
		isset( $doc['meta']['robots'] ) ? $doc['meta']['robots'] : array(),
		isset( $doc['meta']['googlebot'] ) ? $doc['meta']['googlebot'] : array()
	) );
	$header = wpsw_header( $context['fetch']['final']['headers'], 'x-robots-tag' );

	if ( wpsw_is_noindex( $meta ) ) {
		/* translators: %s: robots meta tag content. */
		return wpsw_result( 'fail', sprintf( __( 'The robots meta tag says "%s".', 'wp-seo-wizard' ), $meta ) );
	}
	if ( wpsw_is_noindex( $header ) ) {
		/* translators: %s: X-Robots-Tag header value. */
		return wpsw_result( 'fail', sprintf( __( 'The X-Robots-Tag header says "%s".', 'wp-seo-wizard' ), $header ) );
	}
	return wpsw_result( 'pass', __( 'No "noindex" found.', 'wp-seo-wizard' ) );
}

/**
 * One canonical tag, pointing to the page itself.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_canonical( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$canonicals = array_values( array_unique( $context['doc']['canonical'] ) );
	if ( ! $canonicals ) {
		return wpsw_result( 'warning', __( 'No canonical tag.', 'wp-seo-wizard' ) );
	}
	if ( count( $canonicals ) > 1 ) {
		return wpsw_result( 'fail', __( 'More than one different canonical tag. Search engines may ignore them.', 'wp-seo-wizard' ) );
	}
	if ( ! wpsw_same_url( $canonicals[0], $context['fetch']['final']['url'] ) ) {
		/* translators: %s: canonical address. */
		return wpsw_result( 'warning', sprintf( __( 'The canonical tag points to another address: %s', 'wp-seo-wizard' ), $canonicals[0] ) );
	}
	return wpsw_result( 'pass', __( 'The canonical tag points to this page.', 'wp-seo-wizard' ) );
}

/**
 * Title present, one only, 30-60 characters.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_title( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$title  = $context['doc']['title'];
	$length = wpsw_strlen( $title );
	if ( 0 === $length ) {
		return wpsw_result( 'fail', __( 'The page has no title.', 'wp-seo-wizard' ) );
	}
	if ( $context['doc']['title_count'] > 1 ) {
		return wpsw_result( 'warning', __( 'The page has more than one title tag.', 'wp-seo-wizard' ) );
	}
	/* translators: 1: title, 2: number of characters. */
	$text = sprintf( __( '"%1$s" (%2$d characters)', 'wp-seo-wizard' ), $title, $length );
	return wpsw_result( wpsw_length_status( $length, 30, 60 ), $text );
}

/**
 * Meta description present, 70-160 characters.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_description( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$description = wpsw_meta( $context['doc'], 'description' );
	$length      = wpsw_strlen( $description );
	if ( 0 === $length ) {
		return wpsw_result( 'fail', __( 'The page has no meta description.', 'wp-seo-wizard' ) );
	}
	if ( count( $context['doc']['meta']['description'] ) > 1 ) {
		return wpsw_result( 'warning', __( 'The page has more than one meta description.', 'wp-seo-wizard' ) );
	}
	/* translators: %d: number of characters. */
	return wpsw_result( wpsw_length_status( $length, 70, 160 ), sprintf( __( '%d characters.', 'wp-seo-wizard' ), $length ) );
}

/**
 * Exactly one H1.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_h1( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$h1 = array_filter(
		$context['doc']['headings'],
		function ( $heading ) {
			return 1 === $heading['level'];
		}
	);
	$count = count( $h1 );
	if ( 0 === $count ) {
		return wpsw_result( 'fail', __( 'The page has no H1 heading.', 'wp-seo-wizard' ) );
	}
	if ( $count > 1 ) {
		/* translators: %d: number of H1 headings. */
		return wpsw_result( 'warning', sprintf( __( 'The page has %d H1 headings.', 'wp-seo-wizard' ), $count ) );
	}
	$first = reset( $h1 );
	/* translators: %s: heading text. */
	return wpsw_result( 'pass', sprintf( __( 'H1: "%s"', 'wp-seo-wizard' ), $first['text'] ) );
}

/**
 * H2 subheadings on longer content.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_subheadings( $context ) {
	if ( empty( $context['post'] ) ) {
		return null;
	}
	$h2 = count(
		array_filter(
			$context['content']['headings'],
			function ( $heading ) {
				return 2 === $heading['level'];
			}
		)
	);
	if ( $h2 ) {
		/* translators: %d: number of H2 headings. */
		return wpsw_result( 'pass', sprintf( _n( '%d H2 subheading in the content.', '%d H2 subheadings in the content.', $h2, 'wp-seo-wizard' ), $h2 ) );
	}
	if ( wpsw_post_word_count( $context['post'] ) < 300 ) {
		return wpsw_result( 'info', __( 'No H2 subheadings (fine for short content).', 'wp-seo-wizard' ) );
	}
	return wpsw_result( 'warning', __( 'The content has no H2 subheadings.', 'wp-seo-wizard' ) );
}

/**
 * Words in the post content.
 *
 * @param WP_Post $post Post.
 * @return int
 */
function wpsw_post_word_count( $post ) {
	return wpsw_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
}

/**
 * At least 300 words.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_word_count( $context ) {
	if ( empty( $context['post'] ) ) {
		return null;
	}
	$words = wpsw_post_word_count( $context['post'] );
	/* translators: %d: number of words. */
	$text = sprintf( _n( '%d word in the content.', '%d words in the content.', $words, 'wp-seo-wizard' ), $words );
	if ( 0 === $words && ! empty( $context['doc']['word_count'] ) ) {
		/* translators: %d: number of words. */
		return wpsw_result( 'info', sprintf( __( 'The content has no plain text (it is made of shortcodes, a page builder or blocks); the whole page shows about %d words.', 'wp-seo-wizard' ), $context['doc']['word_count'] ) );
	}
	return wpsw_result( $words >= 300 ? 'pass' : 'warning', $text );
}

/**
 * All images have an alt attribute.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_image_alt( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$images = $context['doc']['images'];
	if ( 0 === $images['total'] ) {
		return wpsw_result( 'info', __( 'The page has no images.', 'wp-seo-wizard' ) );
	}
	if ( $images['missing_alt'] ) {
		$text = sprintf(
			/* translators: 1: images without alt, 2: total images. */
			__( '%1$d of %2$d images have no alt attribute.', 'wp-seo-wizard' ),
			$images['missing_alt'],
			$images['total']
		);
		$text .= ' ' . implode( ', ', array_map( 'wp_basename', array_filter( $images['missing_list'] ) ) );
		return wpsw_result( 'warning', $text );
	}
	/* translators: %d: number of images. */
	return wpsw_result( 'pass', sprintf( _n( 'The image has an alt attribute.', 'All %d images have an alt attribute.', $images['total'], 'wp-seo-wizard' ), $images['total'] ) );
}

/**
 * Featured image set (post types that support it).
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_featured_image( $context ) {
	$post = $context['post'];
	if ( empty( $post ) || ! post_type_supports( $post->post_type, 'thumbnail' ) ) {
		return null;
	}
	return has_post_thumbnail( $post )
		? wpsw_result( 'pass', __( 'A featured image is set.', 'wp-seo-wizard' ) )
		: wpsw_result( 'warning', __( 'No featured image is set.', 'wp-seo-wizard' ) );
}

/**
 * Internal links in the content.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_internal_links( $context ) {
	if ( empty( $context['post'] ) ) {
		return null;
	}
	$count = $context['content']['links']['internal'];
	/* translators: %d: number of links. */
	$text = sprintf( _n( '%d internal link in the content.', '%d internal links in the content.', $count, 'wp-seo-wizard' ), $count );
	return wpsw_result( $count ? 'pass' : 'warning', $text );
}

/**
 * External links in the content (information only).
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_external_links( $context ) {
	if ( empty( $context['post'] ) ) {
		return null;
	}
	$links = $context['content']['links'];
	return wpsw_result(
		'info',
		sprintf(
			/* translators: 1: number of external links, 2: number of nofollow links. */
			__( '%1$d external links in the content (%2$d nofollow).', 'wp-seo-wizard' ),
			$links['external'],
			$links['nofollow']
		)
	);
}

/**
 * URL length and format.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_url( $context ) {
	if ( empty( $context['post'] ) ) {
		return null;
	}
	$path   = rawurldecode( (string) wp_parse_url( $context['url'], PHP_URL_PATH ) );
	$length = wpsw_strlen( $context['url'] );
	$issues = array();
	if ( $length > 75 ) {
		/* translators: %d: number of characters. */
		$issues[] = sprintf( __( 'long (%d characters)', 'wp-seo-wizard' ), $length );
	}
	if ( preg_match( '/[A-Z]/', $path ) ) {
		$issues[] = __( 'has capital letters', 'wp-seo-wizard' );
	}
	if ( false !== strpos( $path, '_' ) ) {
		$issues[] = __( 'uses underscores instead of hyphens', 'wp-seo-wizard' );
	}
	if ( false !== strpos( $context['url'], '?' ) ) {
		$issues[] = __( 'uses a query string (?p=...)', 'wp-seo-wizard' );
	}
	if ( $issues ) {
		/* translators: %s: list of problems. */
		return wpsw_result( 'warning', sprintf( __( 'The address is %s.', 'wp-seo-wizard' ), implode( ', ', $issues ) ) );
	}
	/* translators: %d: number of characters. */
	return wpsw_result( 'pass', sprintf( __( 'Short and clean (%d characters).', 'wp-seo-wizard' ), $length ) );
}

/**
 * og:title, og:description, og:image present.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_open_graph( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$missing = array();
	foreach ( array( 'og:title', 'og:description', 'og:image' ) as $tag ) {
		if ( '' === wpsw_meta( $context['doc'], $tag ) ) {
			$missing[] = $tag;
		}
	}
	if ( 3 === count( $missing ) ) {
		return wpsw_result( 'warning', __( 'No Open Graph tags.', 'wp-seo-wizard' ) );
	}
	if ( $missing ) {
		/* translators: %s: list of tags. */
		return wpsw_result( 'warning', sprintf( __( 'Missing: %s', 'wp-seo-wizard' ), implode( ', ', $missing ) ) );
	}
	return wpsw_result( 'pass', __( 'og:title, og:description and og:image are set.', 'wp-seo-wizard' ) );
}

/**
 * twitter:card present.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_twitter_card( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$card = wpsw_meta( $context['doc'], 'twitter:card' );
	if ( '' === $card ) {
		return wpsw_result( 'warning', __( 'No twitter:card tag (X falls back to Open Graph tags).', 'wp-seo-wizard' ) );
	}
	/* translators: %s: card type. */
	return wpsw_result( 'pass', sprintf( __( 'Card type: %s', 'wp-seo-wizard' ), $card ) );
}

/**
 * JSON-LD structured data present and valid.
 *
 * @param array $context See file header.
 * @return array|null
 */
function wpsw_page_check_schema( $context ) {
	if ( ! wpsw_page_loaded( $context ) ) {
		return null;
	}
	$schema = $context['doc']['schema'];
	if ( 0 === $schema['blocks'] ) {
		return wpsw_result( 'warning', __( 'No structured data (JSON-LD) found.', 'wp-seo-wizard' ) );
	}
	if ( $schema['invalid'] ) {
		/* translators: %d: number of blocks. */
		return wpsw_result( 'fail', sprintf( _n( '%d JSON-LD block is not valid JSON.', '%d JSON-LD blocks are not valid JSON.', $schema['invalid'], 'wp-seo-wizard' ), $schema['invalid'] ) );
	}
	/* translators: %s: list of schema types. */
	return wpsw_result( 'pass', sprintf( __( 'Types: %s', 'wp-seo-wizard' ), implode( ', ', $schema['types'] ) ) );
}
