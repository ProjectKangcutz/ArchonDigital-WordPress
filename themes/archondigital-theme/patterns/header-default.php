<?php
/**
 * Title: Header Default ArchonDigital
 * Slug: archondigital-theme/header-default
 * Categories: archondigital
 * Block Types: core/template-part/header
 * Inserter: false
 *
 * @package ArchonDigital\Theme
 */

defined( 'ABSPATH' ) || exit;

$nav_items = function_exists( 'ArchonDigital\\Theme\\get_header_navigation_items' )
	? \ArchonDigital\Theme\get_header_navigation_items()
	: array();

$cta_data = function_exists( 'ArchonDigital\\Theme\\get_consultation_cta_data' )
	? \ArchonDigital\Theme\get_consultation_cta_data()
	: array(
		'label'       => __( 'Konsultasikan Proyek', 'archondigital-theme' ),
		'url'         => 'https://wa.me/6285159117451',
		'is_external' => true,
		'aria_label'  => __( 'Konsultasikan proyek via WhatsApp resmi ArchonDigital', 'archondigital-theme' ),
	);

$cta_url         = isset( $cta_data['url'] ) ? (string) $cta_data['url'] : 'https://wa.me/6285159117451';
$cta_label       = isset( $cta_data['label'] ) ? (string) $cta_data['label'] : __( 'Konsultasikan Proyek', 'archondigital-theme' );
$cta_aria_label  = isset( $cta_data['aria_label'] ) ? (string) $cta_data['aria_label'] : $cta_label;
$cta_is_external = ! empty( $cta_data['is_external'] );

$brand_icon = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'brand', 18 )
	: '';
$chat_icon  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'message', 16, 'ad-cta-icon' )
	: '';
$chev_icon  = function_exists( 'ArchonDigital\\Theme\\get_icon_svg' )
	? \ArchonDigital\Theme\get_icon_svg( 'chevron-down', 14, 'ad-nav-chevron' )
	: '';
?>
<!-- wp:group {"className":"ad-site-header","layout":{"type":"default"}} -->
<div class="wp-block-group ad-site-header" data-ad-site-header>
	<!-- wp:group {"className":"ad-header-inner","layout":{"type":"default"}} -->
	<div class="wp-block-group ad-header-inner">
		<!-- wp:html -->
		<a class="ad-brand-link" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<span class="ad-brand-mark" aria-hidden="true"><?php echo $brand_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped static SVG helper. ?></span>
			<span class="ad-brand-text"><?php echo esc_html( get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : 'ArchonDigital' ); ?></span>
		</a>

		<nav
			id="ad-primary-nav-panel"
			class="ad-primary-nav"
			aria-label="<?php echo esc_attr__( 'Navigasi utama', 'archondigital-theme' ); ?>"
			data-ad-primary-nav
		>
			<div class="ad-nav-drawer-header">
				<span class="ad-nav-drawer-title"><?php echo esc_html__( 'Menu Navigasi', 'archondigital-theme' ); ?></span>
				<button
					type="button"
					class="ad-nav-drawer-close"
					aria-label="<?php echo esc_attr__( 'Tutup menu navigasi', 'archondigital-theme' ); ?>"
					data-ad-nav-close
				>
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<line x1="18" y1="6" x2="6" y2="18"></line>
						<line x1="6" y1="6" x2="18" y2="18"></line>
					</svg>
				</button>
			</div>

			<ul class="ad-nav-list" role="list">
				<?php foreach ( $nav_items as $item ) : ?>
					<?php
					$item_id     = isset( $item['id'] ) ? sanitize_html_class( (string) $item['id'] ) : 'item';
					$item_label  = isset( $item['label'] ) ? (string) $item['label'] : '';
					$item_url    = isset( $item['url'] ) ? (string) $item['url'] : '';
					$is_active   = ! empty( $item['is_active'] );
					$children    = isset( $item['children'] ) && is_array( $item['children'] ) ? $item['children'] : array();
					$has_submenu = ! empty( $children );
					$submenu_id  = 'ad-submenu-' . $item_id;

					$item_classes = array( 'ad-nav-item' );
					if ( $has_submenu ) {
						$item_classes[] = 'ad-nav-item--has-dropdown';
					}
					if ( $is_active ) {
						$item_classes[] = 'is-active';
					}
					?>
					<li
						class="<?php echo esc_attr( implode( ' ', $item_classes ) ); ?>"
						<?php echo $has_submenu ? 'data-ad-dropdown' : ''; ?>
						<?php echo ( $has_submenu && $is_active ) ? 'data-ad-has-active-child="true"' : ''; ?>
					>
						<?php if ( $has_submenu ) : ?>
							<button
								type="button"
								class="ad-nav-link ad-nav-dropdown-toggle<?php echo $is_active ? ' is-active' : ''; ?>"
								aria-expanded="false"
								aria-haspopup="true"
								aria-controls="<?php echo esc_attr( $submenu_id ); ?>"
								data-ad-dropdown-toggle
							>
								<span><?php echo esc_html( $item_label ); ?></span>
								<?php echo $chev_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped static SVG helper. ?>
							</button>
							<ul id="<?php echo esc_attr( $submenu_id ); ?>" class="ad-nav-submenu" role="list" data-ad-dropdown-menu>
								<?php foreach ( $children as $child ) : ?>
									<?php
									$child_label  = isset( $child['label'] ) ? (string) $child['label'] : '';
									$child_url    = isset( $child['url'] ) ? (string) $child['url'] : '';
									$child_active = ! empty( $child['is_active'] );
									?>
									<li class="ad-nav-subitem<?php echo $child_active ? ' is-active' : ''; ?>">
										<a
											class="ad-nav-sublink<?php echo $child_active ? ' is-active' : ''; ?>"
											href="<?php echo esc_url( $child_url ); ?>"
											<?php echo $child_active ? 'aria-current="page"' : ''; ?>
										><?php echo esc_html( $child_label ); ?></a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<a
								class="ad-nav-link<?php echo $is_active ? ' is-active' : ''; ?>"
								href="<?php echo esc_url( $item_url ); ?>"
								<?php echo $is_active ? 'aria-current="page"' : ''; ?>
							><?php echo esc_html( $item_label ); ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>

			<div class="ad-nav-drawer-footer">
				<a
					class="ad-btn ad-btn-cyan ad-nav-drawer-cta"
					href="<?php echo esc_url( $cta_url ); ?>"
					aria-label="<?php echo esc_attr( $cta_aria_label ); ?>"
					<?php echo $cta_is_external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
				>
					<?php echo $chat_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped static SVG helper. ?>
					<span><?php echo esc_html( $cta_label ); ?></span>
				</a>
			</div>
		</nav>

		<div class="ad-header-actions">
			<?php
			if ( function_exists( 'ArchonDigital\\Theme\\WooCommerce\\render_header_cart_link' ) ) {
				echo \ArchonDigital\Theme\WooCommerce\render_header_cart_link(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside helper.
			}
			?>

			<a
				class="ad-btn ad-btn-cyan ad-header-cta-btn"
				href="<?php echo esc_url( $cta_url ); ?>"
				aria-label="<?php echo esc_attr( $cta_aria_label ); ?>"
				<?php echo $cta_is_external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
			>
				<?php echo $chat_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped static SVG helper. ?>
				<span><?php echo esc_html( $cta_label ); ?></span>
			</a>

			<button
				type="button"
				class="ad-nav-toggle"
				aria-expanded="false"
				aria-controls="ad-primary-nav-panel"
				aria-label="<?php echo esc_attr__( 'Buka menu navigasi', 'archondigital-theme' ); ?>"
				data-ad-nav-toggle
				data-label-open="<?php echo esc_attr__( 'Buka menu navigasi', 'archondigital-theme' ); ?>"
				data-label-close="<?php echo esc_attr__( 'Tutup menu navigasi', 'archondigital-theme' ); ?>"
			>
				<svg class="ad-nav-toggle__icon ad-nav-toggle__icon--open" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<line x1="3" y1="6" x2="21" y2="6"></line>
					<line x1="3" y1="12" x2="21" y2="12"></line>
					<line x1="3" y1="18" x2="21" y2="18"></line>
				</svg>
				<svg class="ad-nav-toggle__icon ad-nav-toggle__icon--close" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<line x1="18" y1="6" x2="6" y2="18"></line>
					<line x1="6" y1="6" x2="18" y2="18"></line>
				</svg>
			</button>
		</div>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->

	<!-- wp:html -->
	<div class="ad-nav-backdrop" data-ad-nav-backdrop hidden></div>
	<!-- /wp:html -->
</div>
<!-- /wp:group -->
