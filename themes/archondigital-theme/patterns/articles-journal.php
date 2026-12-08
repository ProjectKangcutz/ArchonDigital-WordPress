<?php
/**
 * Title: Halaman Editorial Journal & Arsip Artikel
 * Slug: archondigital-theme/articles-journal
 * Categories: archondigital-pages
 * Description: Tata letak Editorial Journal WordPress dengan hero sinematik, artikel pilihan dinamis, filter kategori, pencarian, pengurutan, grid 3 kolom, pagination, empty state, dan CTA penutup.
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$articles_url = function_exists( 'ArchonDigital\\Theme\\get_articles_url' )
	? \ArchonDigital\Theme\get_articles_url()
	: home_url( '/articles/' );

$services_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'services', '/services/' )
	: home_url( '/services/' );

$contact_url = function_exists( 'ArchonDigital\\Theme\\resolve_page_url' )
	? \ArchonDigital\Theme\resolve_page_url( 'contact', '/contact/' )
	: home_url( '/contact/' );

$current_sort = function_exists( 'ArchonDigital\\Theme\\get_articles_sort_param' )
	? \ArchonDigital\Theme\get_articles_sort_param()
	: 'latest';

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public archive search & category query params.
$search_query = is_search() ? trim( (string) get_search_query( false ) ) : ( isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) ) : '' );
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public page-template category query param fallback.
$requested_cat_id = is_category() ? (int) get_queried_object_id() : ( isset( $_GET['cat'] ) ? absint( $_GET['cat'] ) : 0 );

$is_page_mode = is_page( 'articles' ) || 'page-articles' === get_page_template_slug();
$paged        = max( 1, absint( get_query_var( 'paged' ) ? get_query_var( 'paged' ) : ( get_query_var( 'page' ) ? get_query_var( 'page' ) : 1 ) ) );

$show_featured = function_exists( 'ArchonDigital\\Theme\\should_show_featured_article' )
	? \ArchonDigital\Theme\should_show_featured_article()
	: false;

$featured_id = $show_featured && function_exists( 'ArchonDigital\\Theme\\get_featured_article_id' )
	? \ArchonDigital\Theme\get_featured_article_id()
	: 0;

$featured_post = $featured_id > 0 ? get_post( $featured_id ) : null;
if ( ! $featured_post instanceof \WP_Post || 'publish' !== $featured_post->post_status ) {
	$featured_post = null;
	$featured_id   = 0;
	$show_featured = false;
}

// Resolve Hero context (main journal vs category/tag/search/date/author archive).
$hero_eyebrow = __( 'ARCHONDIGITAL / INSIGHTS', 'archondigital-theme' );
$hero_title   = __( 'Wawasan Digital untuk Membangun Bisnis Lebih Baik.', 'archondigital-theme' );
$hero_desc    = __( 'Artikel, panduan, dan perspektif praktis seputar website, WordPress, e-commerce, dan teknologi digital untuk mendukung pertumbuhan bisnis.', 'archondigital-theme' );
$is_filtered  = ( 'latest' !== $current_sort ) || '' !== $search_query || $requested_cat_id > 0 || is_tag() || is_author() || is_date() || is_search();

if ( is_category() ) {
	$term = get_queried_object();
	$hero_eyebrow = __( 'ARSIP KATEGORI / INSIGHTS', 'archondigital-theme' );
	if ( $term instanceof \WP_Term ) {
		$hero_title = $term->name;
		$term_desc  = trim( wp_strip_all_tags( (string) term_description( $term->term_id, 'category' ) ) );
		if ( '' !== $term_desc ) {
			$hero_desc = $term_desc;
		} else {
			/* translators: %s: category name */
			$hero_desc = sprintf( __( 'Kumpulan artikel dan panduan teknis ArchonDigital dalam kategori %s.', 'archondigital-theme' ), $term->name );
		}
	}
} elseif ( is_tag() ) {
	$term = get_queried_object();
	$hero_eyebrow = __( 'ARSIP TAG / INSIGHTS', 'archondigital-theme' );
	if ( $term instanceof \WP_Term ) {
		/* translators: %s: tag name */
		$hero_title = sprintf( __( 'Tag: %s', 'archondigital-theme' ), $term->name );
		$term_desc  = trim( wp_strip_all_tags( (string) term_description( $term->term_id, 'post_tag' ) ) );
		if ( '' !== $term_desc ) {
			$hero_desc = $term_desc;
		}
	}
} elseif ( is_search() ) {
	$hero_eyebrow = __( 'PENCARIAN ARTIKEL / INSIGHTS', 'archondigital-theme' );
	$hero_title   = '' !== $search_query
		/* translators: %s: search query */
		? sprintf( __( 'Hasil Pencarian: "%s"', 'archondigital-theme' ), $search_query )
		: __( 'Pencarian Artikel & Panduan', 'archondigital-theme' );
	$hero_desc    = __( 'Menampilkan artikel dan panduan relevan dari arsip publikasi resmi ArchonDigital.', 'archondigital-theme' );
} elseif ( is_author() || is_date() ) {
	$hero_eyebrow = __( 'ARSIP PUBLIKASI / INSIGHTS', 'archondigital-theme' );
	$archive_t    = trim( wp_strip_all_tags( (string) get_the_archive_title() ) );
	if ( '' !== $archive_t ) {
		$hero_title = $archive_t;
	}
	$archive_d = trim( wp_strip_all_tags( (string) get_the_archive_description() ) );
	if ( '' !== $archive_d ) {
		$hero_desc = $archive_d;
	}
}

// Determine active query (global $wp_query for home/archive/search, or custom WP_Query for /articles/ Page mode).
$custom_query = null;
if ( $is_page_mode ) {
	$per_page   = max( 1, (int) get_option( 'posts_per_page', 9 ) );
	$query_args = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $per_page,
		'paged'               => $paged,
		'orderby'             => 'title-asc' === $current_sort ? 'title' : 'date',
		'order'               => 'title-asc' === $current_sort ? 'ASC' : 'DESC',
		'ignore_sticky_posts' => 1,
	);
	if ( '' !== $search_query ) {
		$query_args['s'] = $search_query;
	}
	if ( $requested_cat_id > 0 ) {
		$query_args['cat'] = $requested_cat_id;
	}
	if ( $show_featured && $featured_id > 0 ) {
		$query_args['post__not_in'] = array( $featured_id );
	}
	$custom_query = new \WP_Query( $query_args );
	$loop_query   = $custom_query;
} else {
	global $wp_query;
	$loop_query = $wp_query;
}

$total_pages = max( 1, (int) $loop_query->max_num_pages );
$found_posts = (int) $loop_query->found_posts;

// Build summary context string.
$summary_parts = array( __( 'ARSIP ARTIKEL', 'archondigital-theme' ) );
if ( is_category() || $requested_cat_id > 0 ) {
	$cat_obj = get_category( $requested_cat_id );
	if ( $cat_obj instanceof \WP_Term ) {
		$summary_parts[] = mb_strtoupper( $cat_obj->name );
	}
} elseif ( is_search() || '' !== $search_query ) {
	/* translators: %s: search keyword */
	$summary_parts[] = sprintf( __( 'PENCARIAN: "%s"', 'archondigital-theme' ), $search_query );
} elseif ( is_tag() ) {
	$summary_parts[] = mb_strtoupper( single_tag_title( '', false ) );
} else {
	$summary_parts[] = __( 'SEMUA KATEGORI', 'archondigital-theme' );
}
if ( 'title-asc' === $current_sort ) {
	$summary_parts[] = __( 'URUTAN: JUDUL A–Z', 'archondigital-theme' );
}

$search_icon     = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'search', 20 ) : '';
$search_icon_sm  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'search', 18 ) : '';
$arrow_icon      = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'arrow-right', 16 ) : '';
$article_icon    = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'article', 36 ) : '';
$chev_left_icon  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'chevron-left', 16 ) : '';
$chev_right_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' ) ? \ArchonDigital\Theme\get_icon_svg( 'chevron-right', 16 ) : '';

$hero_frame_image = get_theme_file_uri( 'assets/images/article-desk.jpg' );

// Sort form target URL (clean base URL without paged path).
$sort_action_url = $articles_url;
if ( is_category() ) {
	$cat_link = get_category_link( get_queried_object_id() );
	if ( is_string( $cat_link ) ) {
		$sort_action_url = $cat_link;
	}
} elseif ( is_tag() ) {
	$tag_link = get_tag_link( get_queried_object_id() );
	if ( is_string( $tag_link ) ) {
		$sort_action_url = $tag_link;
	}
} elseif ( is_search() ) {
	$sort_action_url = home_url( '/' );
}
?>

<!-- A. Editorial Hero -->
<section class="ad-cinematic-band ad-tech-grid-bg ad-journal-hero">
	<div class="ad-container-wide">
		<?php if ( is_category() || is_tag() || is_search() || is_author() || is_date() ) : ?>
			<nav class="ad-breadcrumb ad-breadcrumb--dark" aria-label="<?php echo esc_attr__( 'Breadcrumb', 'archondigital-theme' ); ?>">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Beranda', 'archondigital-theme' ); ?></a>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( $articles_url ); ?>"><?php echo esc_html__( 'Artikel', 'archondigital-theme' ); ?></a>
				<span aria-hidden="true">/</span>
				<span><?php echo esc_html( $hero_title ); ?></span>
			</nav>
		<?php endif; ?>

		<div class="ad-journal-hero__grid">
			<div class="ad-journal-hero__main">
				<div class="ad-hero-eyebrow-row">
					<span class="ad-status-dot" aria-hidden="true"></span>
					<span class="ad-mono-eyebrow"><?php echo esc_html( $hero_eyebrow ); ?></span>
				</div>

				<h1 class="ad-journal-hero__title"><?php echo esc_html( $hero_title ); ?></h1>

				<p class="ad-journal-hero__desc"><?php echo esc_html( $hero_desc ); ?></p>

				<form role="search" method="get" class="ad-hero-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<input type="hidden" name="post_type" value="post" />
					<?php if ( 'latest' !== $current_sort ) : ?>
						<input type="hidden" name="ad_sort" value="<?php echo esc_attr( $current_sort ); ?>" />
					<?php endif; ?>
					<label for="ad-journal-hero-search" class="screen-reader-text"><?php echo esc_html__( 'Cari artikel atau panduan', 'archondigital-theme' ); ?></label>
					<div class="ad-hero-search-box">
						<span class="ad-hero-search-box__icon" aria-hidden="true"><?php echo $search_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
						<input
							id="ad-journal-hero-search"
							type="search"
							class="ad-hero-search-box__input"
							name="s"
							value="<?php echo esc_attr( $search_query ); ?>"
							placeholder="<?php echo esc_attr__( 'Cari artikel, topik WordPress, atau tips bisnis...', 'archondigital-theme' ); ?>"
						/>
						<button type="submit" class="ad-hero-search-box__submit"><?php echo esc_html__( 'Cari Artikel', 'archondigital-theme' ); ?></button>
					</div>
				</form>
			</div>

			<div class="ad-journal-hero__aside">
				<div class="ad-journal-visual-frame">
					<div class="ad-journal-visual-frame__media">
						<img
							src="<?php echo esc_url( $hero_frame_image ); ?>"
							alt="<?php echo esc_attr__( 'Ruang kerja rekayasa web ArchonDigital untuk publikasi artikel teknologi', 'archondigital-theme' ); ?>"
							loading="eager"
						/>
					</div>
					<div class="ad-journal-visual-frame__meta">
						<span class="ad-mono-meta-dark">ARCHON // EDITORIAL JOURNAL</span>
						<span class="ad-mono-meta-cyan">WORDPRESS ARCHIVE</span>
					</div>
				</div>
			</div>
		</div>
	</div>
</section>

<?php if ( $show_featured && $featured_post instanceof \WP_Post ) : ?>
	<?php
	$featured_permalink = get_permalink( $featured_post );
	$featured_cats      = get_the_category( $featured_post->ID );
	$featured_cat_label = '';
	if ( is_array( $featured_cats ) && ! empty( $featured_cats ) ) {
		foreach ( $featured_cats as $cat_item ) {
			if ( $cat_item instanceof \WP_Term && 'uncategorized' !== $cat_item->slug ) {
				$featured_cat_label = $cat_item->name;
				break;
			}
		}
		if ( '' === $featured_cat_label && $featured_cats[0] instanceof \WP_Term ) {
			$featured_cat_label = $featured_cats[0]->name;
		}
	}

	$featured_excerpt = trim( wp_strip_all_tags( (string) $featured_post->post_excerpt ) );
	if ( '' === $featured_excerpt ) {
		$featured_excerpt = trim( wp_strip_all_tags( strip_shortcodes( (string) $featured_post->post_content ) ) );
	}
	$featured_excerpt = wp_trim_words( $featured_excerpt, 28, '...' );

	$featured_read_mins = function_exists( 'ArchonDigital\\Theme\\get_reading_time_minutes' )
		? \ArchonDigital\Theme\get_reading_time_minutes( $featured_post )
		: 0;
	?>
	<!-- B. Featured Article -->
	<section class="ad-featured-article-section" aria-label="<?php echo esc_attr__( 'Artikel pilihan', 'archondigital-theme' ); ?>">
		<div class="ad-container-wide">
			<article class="ad-featured-article-card">
				<a href="<?php echo esc_url( (string) $featured_permalink ); ?>" class="ad-featured-article-card__media">
					<?php if ( has_post_thumbnail( $featured_post ) ) : ?>
						<?php
						echo get_the_post_thumbnail(
							$featured_post,
							'archondigital-hero',
							array(
								'loading' => 'eager',
								'alt'     => get_the_title( $featured_post ),
							)
						);
						?>
					<?php else : ?>
						<span class="ad-journal-media-fallback" aria-hidden="true">
							<?php echo $article_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</span>
					<?php endif; ?>
				</a>

				<div class="ad-featured-article-card__body">
					<div class="ad-featured-article-card__top">
						<div class="ad-featured-article-card__badges">
							<span class="ad-featured-pill"><?php echo esc_html__( 'ARTIKEL PILIHAN', 'archondigital-theme' ); ?></span>
							<?php if ( '' !== $featured_cat_label ) : ?>
								<span class="ad-journal-cat-label"><?php echo esc_html( $featured_cat_label ); ?></span>
							<?php endif; ?>
						</div>

						<h2 class="ad-featured-article-card__title">
							<a href="<?php echo esc_url( (string) $featured_permalink ); ?>"><?php echo esc_html( get_the_title( $featured_post ) ); ?></a>
						</h2>

						<?php if ( '' !== $featured_excerpt ) : ?>
							<p class="ad-featured-article-card__excerpt"><?php echo esc_html( $featured_excerpt ); ?></p>
						<?php endif; ?>
					</div>

					<div class="ad-featured-article-card__footer">
						<div class="ad-journal-meta-row">
							<time datetime="<?php echo esc_attr( (string) get_the_date( DATE_W3C, $featured_post ) ); ?>">
								<?php echo esc_html( (string) get_the_date( 'j M Y', $featured_post ) ); ?>
							</time>
							<?php if ( $featured_read_mins > 0 ) : ?>
								<span aria-hidden="true">·</span>
								<span>
									<?php
									/* translators: %d: estimated reading time in minutes */
									echo esc_html( sprintf( __( '%d menit baca', 'archondigital-theme' ), $featured_read_mins ) );
									?>
								</span>
							<?php endif; ?>
						</div>

						<a href="<?php echo esc_url( (string) $featured_permalink ); ?>" class="ad-btn ad-btn-primary ad-featured-article-card__cta">
							<span><?php echo esc_html__( 'Baca Artikel', 'archondigital-theme' ); ?></span>
							<?php echo $arrow_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
						</a>
					</div>
				</div>
			</article>
		</div>
	</section>
<?php endif; ?>

<!-- C. Category Navigation & Search/Sorting Toolbar -->
<section class="ad-discovery-bar" aria-label="<?php echo esc_attr__( 'Navigasi kategori dan filter artikel', 'archondigital-theme' ); ?>">
	<div class="ad-container-wide">
		<div class="ad-journal-toolbar">
			<nav class="ad-filter-bar" aria-label="<?php echo esc_attr__( 'Kategori artikel', 'archondigital-theme' ); ?>">
				<?php
				$all_articles_url = 'latest' !== $current_sort
					? add_query_arg( 'ad_sort', $current_sort, $articles_url )
					: $articles_url;
				$is_all_active = ! is_category() && 0 === $requested_cat_id && ! is_tag() && ! is_author() && ! is_date() && ! is_search();
				?>
				<a
					class="ad-filter-btn"
					href="<?php echo esc_url( $all_articles_url ); ?>"
					aria-current="<?php echo esc_attr( $is_all_active ? 'true' : 'false' ); ?>"
					<?php echo $is_all_active ? 'aria-pressed="true"' : 'aria-pressed="false"'; ?>
				><?php echo esc_html__( 'Semua Artikel', 'archondigital-theme' ); ?></a>

				<?php
				$categories = get_categories(
					array(
						'hide_empty' => true,
						'orderby'    => 'count',
						'order'      => 'DESC',
					)
				);
				if ( is_array( $categories ) ) :
					foreach ( $categories as $cat_term ) :
						if ( ! $cat_term instanceof \WP_Term || 'uncategorized' === $cat_term->slug ) {
							continue;
						}
						$cat_url = get_category_link( $cat_term->term_id );
						if ( is_wp_error( $cat_url ) ) {
							continue;
						}
						if ( 'latest' !== $current_sort ) {
							$cat_url = add_query_arg( 'ad_sort', $current_sort, (string) $cat_url );
						}
						$is_cat_active = ( is_category( $cat_term->term_id ) || $requested_cat_id === (int) $cat_term->term_id );
						?>
						<a
							class="ad-filter-btn"
							href="<?php echo esc_url( (string) $cat_url ); ?>"
							aria-current="<?php echo esc_attr( $is_cat_active ? 'true' : 'false' ); ?>"
							<?php echo $is_cat_active ? 'aria-pressed="true"' : 'aria-pressed="false"'; ?>
						><?php echo esc_html( $cat_term->name ); ?></a>
						<?php
					endforeach;
				endif;
				?>
			</nav>

			<div class="ad-journal-toolbar__controls">
				<form role="search" method="get" class="ad-journal-toolbar-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<input type="hidden" name="post_type" value="post" />
					<?php if ( 'latest' !== $current_sort ) : ?>
						<input type="hidden" name="ad_sort" value="<?php echo esc_attr( $current_sort ); ?>" />
					<?php endif; ?>
					<label for="ad-journal-toolbar-search" class="screen-reader-text"><?php echo esc_html__( 'Filter artikel berdasarkan kata kunci', 'archondigital-theme' ); ?></label>
					<div class="ad-toolbar-search-input-wrap">
						<span class="ad-toolbar-search-input-wrap__icon" aria-hidden="true"><?php echo $search_icon_sm; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?></span>
						<input
							id="ad-journal-toolbar-search"
							type="search"
							class="ad-toolbar-search-input"
							name="s"
							value="<?php echo esc_attr( $search_query ); ?>"
							placeholder="<?php echo esc_attr__( 'Filter judul artikel...', 'archondigital-theme' ); ?>"
						/>
					</div>
				</form>

				<form method="get" class="ad-toolbar-sort-form" action="<?php echo esc_url( $sort_action_url ); ?>">
					<?php if ( is_search() || '' !== $search_query ) : ?>
						<input type="hidden" name="post_type" value="post" />
						<input type="hidden" name="s" value="<?php echo esc_attr( $search_query ); ?>" />
					<?php endif; ?>
					<?php if ( $is_page_mode && $requested_cat_id > 0 ) : ?>
						<input type="hidden" name="cat" value="<?php echo esc_attr( (string) $requested_cat_id ); ?>" />
					<?php endif; ?>
					<label for="ad-journal-sort" class="ad-toolbar-sort-label">
						<span class="ad-toolbar-sort-label__text"><?php echo esc_html__( 'Urutkan', 'archondigital-theme' ); ?></span>
						<select
							id="ad-journal-sort"
							name="ad_sort"
							class="ad-select ad-toolbar-sort-select"
							data-ad-auto-submit="true"
							aria-label="<?php echo esc_attr__( 'Urutkan artikel', 'archondigital-theme' ); ?>"
						>
							<option value="latest" <?php selected( $current_sort, 'latest' ); ?>><?php echo esc_html__( 'Terbaru', 'archondigital-theme' ); ?></option>
							<option value="title-asc" <?php selected( $current_sort, 'title-asc' ); ?>><?php echo esc_html__( 'Judul A–Z', 'archondigital-theme' ); ?></option>
						</select>
					</label>
					<noscript>
						<button type="submit" class="ad-btn ad-btn-outline-light"><?php echo esc_html__( 'Terapkan', 'archondigital-theme' ); ?></button>
					</noscript>
				</form>
			</div>
		</div>
	</div>
</section>

<!-- D. Main Article Grid + Empty State + Pagination -->
<section class="ad-journal-surface ad-section" aria-label="<?php echo esc_attr__( 'Daftar artikel terbaru', 'archondigital-theme' ); ?>">
	<div class="ad-container-wide">
		<?php if ( $loop_query->have_posts() ) : ?>
			<?php if ( $show_featured ) : ?>
				<h2 class="screen-reader-text"><?php echo esc_html__( 'Daftar Artikel Lainnya', 'archondigital-theme' ); ?></h2>
			<?php endif; ?>

			<div class="ad-journal-summary-row">
				<p class="ad-journal-summary-row__text"><?php echo esc_html( implode( ' · ', $summary_parts ) ); ?></p>
				<?php if ( $is_filtered ) : ?>
					<a href="<?php echo esc_url( $articles_url ); ?>" class="ad-wc-reset-link"><?php echo esc_html__( 'Reset filter', 'archondigital-theme' ); ?></a>
				<?php endif; ?>
			</div>

			<div class="ad-journal-grid">
				<?php
				$card_heading_tag = $show_featured ? 'h3' : 'h2';
				while ( $loop_query->have_posts() ) :
					$loop_query->the_post();
					$post_id    = get_the_ID();
					$permalink  = get_permalink();
					$post_cats  = get_the_category( $post_id );
					$cat_label  = '';
					if ( is_array( $post_cats ) && ! empty( $post_cats ) ) {
						foreach ( $post_cats as $c_item ) {
							if ( $c_item instanceof \WP_Term && 'uncategorized' !== $c_item->slug ) {
								$cat_label = $c_item->name;
								break;
							}
						}
						if ( '' === $cat_label && $post_cats[0] instanceof \WP_Term ) {
							$cat_label = $post_cats[0]->name;
						}
					}

					$raw_excerpt = trim( wp_strip_all_tags( (string) get_the_excerpt() ) );
					$excerpt     = '' !== $raw_excerpt ? wp_trim_words( $raw_excerpt, 22, '...' ) : '';
					$read_mins   = function_exists( 'ArchonDigital\\Theme\\get_reading_time_minutes' )
						? \ArchonDigital\Theme\get_reading_time_minutes( $post_id )
						: 0;
					?>
					<article <?php post_class( 'ad-journal-card' ); ?>>
						<div class="ad-journal-card__top">
							<a href="<?php echo esc_url( (string) $permalink ); ?>" class="ad-journal-card__media">
								<?php if ( has_post_thumbnail() ) : ?>
									<?php
									the_post_thumbnail(
										'archondigital-card',
										array(
											'loading' => 'lazy',
											'alt'     => get_the_title(),
										)
									);
									?>
								<?php else : ?>
									<span class="ad-journal-media-fallback" aria-hidden="true">
										<?php echo $article_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
									</span>
								<?php endif; ?>
							</a>

							<div class="ad-journal-card__body">
								<?php if ( '' !== $cat_label ) : ?>
									<span class="ad-journal-cat-label"><?php echo esc_html( $cat_label ); ?></span>
								<?php endif; ?>

								<<?php echo $card_heading_tag; ?> class="ad-journal-card__title">
									<a href="<?php echo esc_url( (string) $permalink ); ?>"><?php the_title(); ?></a>
								</<?php echo $card_heading_tag; ?>>

								<?php if ( '' !== $excerpt ) : ?>
									<p class="ad-journal-card__excerpt"><?php echo esc_html( $excerpt ); ?></p>
								<?php endif; ?>
							</div>
						</div>

						<footer class="ad-journal-card__footer">
							<div class="ad-journal-meta-row">
								<time datetime="<?php echo esc_attr( (string) get_the_date( DATE_W3C ) ); ?>">
									<?php echo esc_html( (string) get_the_date( 'j M Y' ) ); ?>
								</time>
								<?php if ( $read_mins > 0 ) : ?>
									<span aria-hidden="true">·</span>
									<span>
										<?php
										/* translators: %d: short reading time in minutes */
										echo esc_html( sprintf( __( '%d mnt', 'archondigital-theme' ), $read_mins ) );
										?>
									</span>
								<?php endif; ?>
							</div>

							<a href="<?php echo esc_url( (string) $permalink ); ?>" class="ad-journal-card__read-link">
								<span><?php echo esc_html__( 'Baca Selengkapnya', 'archondigital-theme' ); ?></span>
								<?php echo $arrow_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
							</a>
						</footer>
					</article>
				<?php endwhile; ?>
			</div>

			<?php
			if ( $total_pages > 1 ) :
				$pagination_args = array(
					'total'     => $total_pages,
					'current'   => $paged,
					'type'      => 'array',
					'prev_text' => $chev_left_icon . '<span>' . esc_html__( 'Sebelumnya', 'archondigital-theme' ) . '</span>',
					'next_text' => '<span>' . esc_html__( 'Selanjutnya', 'archondigital-theme' ) . '</span>' . $chev_right_icon,
				);
				if ( $is_page_mode ) {
					$big                     = 999999999;
					$pagination_args['base'] = str_replace( (string) $big, '%#%', esc_url( get_pagenum_link( $big ) ) );
					$pagination_args['format'] = '?paged=%#%';
				}
				if ( 'latest' !== $current_sort ) {
					$pagination_args['add_args'] = array( 'ad_sort' => $current_sort );
				}
				$page_links = paginate_links( $pagination_args );
				if ( is_array( $page_links ) && ! empty( $page_links ) ) :
					$pagination_allowed_html         = wp_kses_allowed_html( 'post' );
					$pagination_allowed_html['svg']  = array(
						'class'           => true,
						'width'           => true,
						'height'          => true,
						'viewbox'         => true,
						'fill'            => true,
						'stroke'          => true,
						'stroke-width'    => true,
						'stroke-linecap'  => true,
						'stroke-linejoin' => true,
						'aria-hidden'     => true,
					);
					$pagination_allowed_html['path'] = array(
						'd' => true,
					);
					?>
					<nav class="ad-journal-pagination" aria-label="<?php echo esc_attr__( 'Navigasi halaman artikel', 'archondigital-theme' ); ?>">
						<span class="ad-journal-pagination__status">
							<?php
							/* translators: 1: current page number, 2: total pages */
							echo esc_html( sprintf( __( 'Halaman %1$d dari %2$d', 'archondigital-theme' ), $paged, $total_pages ) );
							?>
						</span>
						<div class="ad-journal-pagination__links">
							<?php foreach ( $page_links as $link_html ) : ?>
								<?php echo wp_kses( $link_html, $pagination_allowed_html ); ?>
							<?php endforeach; ?>
						</div>
					</nav>
					<?php
				endif;
			endif;
			?>
		<?php elseif ( ! $show_featured ) : ?>
			<div class="ad-journal-empty-state">
				<div class="ad-journal-empty-state__icon" aria-hidden="true">
					<?php echo $article_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG helper. ?>
				</div>
				<h2>
					<?php
					echo $is_filtered
						? esc_html__( 'Belum Ada Artikel yang Sesuai', 'archondigital-theme' )
						: esc_html__( 'Belum Ada Artikel Diterbitkan', 'archondigital-theme' );
					?>
				</h2>
				<p>
					<?php
					echo $is_filtered
						? esc_html__( 'Tidak ditemukan artikel untuk kata kunci atau kategori yang dipilih. Atur ulang filter untuk melihat seluruh publikasi yang tersedia.', 'archondigital-theme' )
						: esc_html__( 'Publikasi artikel dan panduan teknis akan tampil di sini setelah diterbitkan melalui WordPress.', 'archondigital-theme' );
					?>
				</p>
				<div class="ad-wc-empty-state__actions">
					<?php if ( $is_filtered ) : ?>
						<a href="<?php echo esc_url( $articles_url ); ?>" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Tampilkan Semua Artikel', 'archondigital-theme' ); ?></a>
					<?php else : ?>
						<a href="<?php echo esc_url( $services_url ); ?>" class="ad-btn ad-btn-primary"><?php echo esc_html__( 'Jelajahi Layanan', 'archondigital-theme' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php
		if ( $custom_query instanceof \WP_Query ) {
			wp_reset_postdata();
		}
		?>
	</div>
</section>

<!-- G. Closing CTA Section -->
<section class="ad-journal-closing-cta" aria-label="<?php echo esc_attr__( 'Ajakan konsultasi layanan', 'archondigital-theme' ); ?>">
	<div class="ad-container-wide">
		<div class="ad-journal-closing-cta__inner">
			<div class="ad-journal-closing-cta__copy">
				<span class="ad-mono-eyebrow">ARCHONDIGITAL SERVICES</span>
				<h2 class="ad-journal-closing-cta__title"><?php echo esc_html__( 'Ubah Ide Menjadi Website Profesional.', 'archondigital-theme' ); ?></h2>
				<p class="ad-journal-closing-cta__desc"><?php echo esc_html__( 'Temukan solusi pengembangan website yang sesuai dengan kebutuhan bisnis Anda.', 'archondigital-theme' ); ?></p>
			</div>

			<div class="ad-journal-closing-cta__actions">
				<a href="<?php echo esc_url( $services_url ); ?>" class="ad-btn ad-btn-cyan"><?php echo esc_html__( 'Jelajahi Layanan', 'archondigital-theme' ); ?></a>
				<a href="<?php echo esc_url( $contact_url ); ?>" class="ad-btn ad-btn-outline-dark"><?php echo esc_html__( 'Hubungi ArchonDigital', 'archondigital-theme' ); ?></a>
			</div>
		</div>
	</div>
</section>
