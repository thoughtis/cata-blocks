<?php
/**
 * Image Lightbox Render
 *
 * Variables in scope: $attributes, $content, $block.
 *
 * @package Cata\Blocks
 */

namespace Cata\Blocks;

use WP_Post;
use function Cata\Blocks\Image_Lightbox\Trending\get_trending_post;

$cata_lightbox_post = get_queried_object();

// Bail unless we're on a singular post-type view with content to scan.
if ( ! $cata_lightbox_post instanceof WP_Post ) {
	return;
}

$images = cata_image_lightbox_get_post_slides( $cata_lightbox_post );
$has_videos = array() !== cata_image_lightbox_get_post_videos( $cata_lightbox_post );

// Nothing to show without images; render nothing rather than an empty dialog.
if ( empty( $images ) ) {
	return;
}

$total = count( $images );

/**
 * Render an optional theme-owned end card after every photo and video.
 * This is a navigation destination, never a counted media item. The theme
 * escapes its own HTML, including any links, images or deferred loop markup.
 *
 * @param string  $end_content Trusted end-card HTML; empty disables the card.
 * @param WP_Post $post        Current gallery post.
 */
$end_content = apply_filters( 'cata_blocks_image_lightbox_end_content', '', $cata_lightbox_post );
$has_end_content = is_string( $end_content ) && '' !== trim( $end_content );

/**
 * Filter whether a phone gallery of one to four photos gets an ad break of its
 * own, after its last photo and before the theme's end card. Off by default:
 * without an end card the break would be the last slide, and a site whose ad
 * network does not target the gallery container would show an empty slide.
 * Galleries of five or more photos keep their break after photo four either
 * way. The view script applies it only in phone mode and only with an end card.
 *
 * @param bool    $short_gallery_ad Whether short galleries get an ad break. Default false.
 * @param WP_Post $post             Current gallery post.
 */
$short_gallery_ad = (bool) apply_filters( 'cata_blocks_image_lightbox_short_gallery_ad', false, $cata_lightbox_post );

/**
 * Filter whether a cached trending card may be rendered into the final photo.
 * Client-side geometry still decides whether the phone has room to reveal it.
 *
 * @param bool    $show_related Whether to query and render the card. Default true.
 * @param WP_Post $post         Current gallery post.
 */
$show_related = apply_filters( 'cata_blocks_image_lightbox_show_related_content', true, $cata_lightbox_post );
$related_post = $show_related ? get_trending_post( $cata_lightbox_post->ID ) : null;

// Editor color settings, emitted as the custom properties the styles consume.
$styles = sprintf(
	'--cata-image-lightbox-backdrop-color: %s; --cata-image-lightbox-backdrop-opacity: %d; --cata-image-lightbox-background: %s; --cata-image-lightbox-text: %s;',
	cata_image_lightbox_color( $attributes, 'backdropColor', 'customBackdropColor', '#000000' ),
	$attributes['backdropOpacity'] ?? 80,
	cata_image_lightbox_supports_color( $attributes, 'backgroundColor', 'background', 'light-dark( #ffffff, #1a1a1a )' ),
	cata_image_lightbox_supports_color( $attributes, 'textColor', 'text', 'light-dark( #1a1a1a, #ffffff )' )
);

// Apply the per-block Color Scheme control to the wrapper; the dialog inherits it.
$color_scheme = $attributes['cataBlocksColorScheme'] ?? '';
if ( in_array( $color_scheme, array( 'light only', 'dark only' ), true ) ) {
	$styles .= sprintf( ' color-scheme: %s;', $color_scheme );
}

// The gallery is wired up imperatively by the view script rather than with
// Interactivity API directives: directives only bind while the page hydrates,
// and an infinitely scrolled article's gallery arrives long after that.
// The data attributes carry translated strings for the phone ad break the
// view script builds client-side, and the short-gallery opt-in when a theme
// has taken it; the attribute is absent everywhere else.
$wrapper_data = array(
	'style'                 => $styles,
	'data-cata-retry'       => __( 'Photo unavailable. Try again', 'cata' ),
	'data-cata-ad-label'    => __( 'Advertisement', 'cata' ),
	'data-cata-ad-counter'  => __( 'Ad', 'cata' ),
	'data-cata-end-counter' => __( 'End of gallery', 'cata' ),
);
if ( $short_gallery_ad ) {
	$wrapper_data['data-cata-short-gallery-ad'] = 'true';
}
$wrapper_attributes = get_block_wrapper_attributes( $wrapper_data );

// Button contents; filter to swap the defaults for an SVG icon, etc.
$close_icon = apply_filters( 'cata_blocks_image_lightbox_close_icon', '×' );
$prev_icon  = apply_filters( 'cata_blocks_image_lightbox_prev_icon', '←' );
$next_icon  = apply_filters( 'cata_blocks_image_lightbox_next_icon', '→' );

// Strip of thumbnails below the photo; filter to false for a bare gallery.
$show_thumbs = $total > 1 && apply_filters( 'cata_blocks_image_lightbox_show_thumbnails', true );
$thumbs_id   = $show_thumbs ? wp_unique_id( 'cata-image-lightbox-thumbs-' ) : '';

// A curated gallery can exist without a body image. The featured photo is
// deliberately not a slide or trigger, so give these galleries an ordinary
// button that uses the same opener as the in-content badges.
$has_content_images = array() !== cata_image_lightbox_get_images( parse_blocks( $cata_lightbox_post->post_content ) );
?>

<div <?php echo $wrapper_attributes; ?>>
	<?php if ( ! $has_content_images ) : ?>
		<div class="cata-image-lightbox-figure cata-image-lightbox-gallery-link" data-cata-image-lightbox-index="0">
			<button type="button" class="wp-element-button">
				<?php echo esc_html( sprintf( /* translators: %d: number of gallery photos */ ( $has_videos ? _n( 'View %d item', 'View %d items', $total, 'cata' ) : _n( 'View %d photo', 'View %d photos', $total, 'cata' ) ), $total ) ); ?>
			</button>
		</div>
	<?php endif; ?>
	<dialog
		class="wp-block-cata-image-lightbox__dialog"
		id="<?php echo esc_attr( wp_unique_id( 'cata-image-lightbox-' ) ); ?>"
		aria-label="<?php echo esc_attr( $has_videos ? __( 'Gallery', 'cata' ) : __( 'Image gallery', 'cata' ) ); ?>"
	>
		<?php // Focus target for the open action: focusing the panel rather than a
		// button means an Enter-opener can't immediately Enter again to close, and
		// no focus ring shows until the reader actually tabs. ?>
		<div class="wp-block-cata-image-lightbox__panel" tabindex="-1">
			<?php if ( $show_thumbs ) : ?>
				<button
					type="button"
					class="wp-block-cata-image-lightbox__all-photos"
					aria-controls="<?php echo esc_attr( $thumbs_id ); ?>"
					aria-expanded="false"
					aria-label="<?php echo esc_attr( sprintf( /* translators: %d: total photos */ ( $has_videos ? _n( 'Show all %d item', 'Show all %d items', $total, 'cata' ) : _n( 'Show all %d photo', 'Show all %d photos', $total, 'cata' ) ), $total ) ); ?>"
				>
					<span class="wp-block-cata-image-lightbox__all-photos-icon" aria-hidden="true">▦</span>
					<?php echo esc_html( sprintf( /* translators: %d: total photos */ __( 'All %d', 'cata' ), $total ) ); ?>
				</button>
			<?php endif; ?>

			<button
				type="button"
				class="wp-block-cata-image-lightbox__close"
				aria-label="<?php esc_attr_e( 'Close gallery', 'cata' ); ?>"
			><?php echo $close_icon; ?></button>

			<div class="wp-block-cata-image-lightbox__main">
				<div class="wp-block-cata-image-lightbox__viewport">
					<?php foreach ( $images as $index => $image ) : ?>
						<?php $is_video = 'video' === ( $image['media_type'] ?? '' ); ?>
						<?php // The first slide starts active; the view script moves the class from there. ?>
						<figure
							class="wp-block-cata-image-lightbox__slide<?php echo $is_video ? ' wp-block-cata-image-lightbox__slide--video' : ''; ?><?php echo 0 === $index ? ' is-active' : ''; ?>"
							role="group"
							aria-roledescription="<?php esc_attr_e( 'slide', 'cata' ); ?>"
							aria-label="<?php echo esc_attr( sprintf( /* translators: 1: image number, 2: total images */ ( $has_videos ? __( 'Item %1$d of %2$d', 'cata' ) : __( 'Image %1$d of %2$d', 'cata' ) ), $index + 1, $total ) ); ?>"
						>
							<div class="wp-block-cata-image-lightbox__placeholder-frame" aria-hidden="true">
								<img class="wp-block-cata-image-lightbox__placeholder" alt="" />
							</div>
							<?php if ( $is_video ) : ?>
								<div class="wp-block-cata-image-lightbox__motion">
									<?php echo cata_image_lightbox_image_html( cata_image_lightbox_video_poster( $image ) ); ?>
									<video class="wp-block-cata-image-lightbox__video" data-becoming-loop-gallery muted loop playsinline preload="none" poster="<?php echo esc_url( $image['poster'] ); ?>" data-src="<?php echo esc_url( $image['src'] ); ?>" data-type="<?php echo esc_attr( $image['type'] ); ?>" width="<?php echo esc_attr( $image['width'] ); ?>" height="<?php echo esc_attr( $image['height'] ); ?>" aria-hidden="true" tabindex="-1"></video>
								</div>
								<button type="button" class="wp-block-cata-image-lightbox__motion-toggle" data-cata-play-label="<?php esc_attr_e( 'Play motion', 'cata' ); ?>" data-cata-pause-label="<?php esc_attr_e( 'Pause motion', 'cata' ); ?>" hidden><?php esc_html_e( 'Pause motion', 'cata' ); ?></button>
							<?php else : ?>
								<?php echo cata_image_lightbox_image_html( $image ); ?>
							<?php endif; ?>
							<?php $caption = apply_filters( 'cata_blocks_image_lightbox_caption', $image['caption'], $image ); ?>
							<?php if ( '' !== $caption ) : ?>
								<?php $caption_id = wp_unique_id( 'cata-image-lightbox-caption-' ); ?>
								<button
									type="button"
									class="wp-block-cata-image-lightbox__info"
									aria-controls="<?php echo esc_attr( $caption_id ); ?>"
									aria-expanded="false"
									data-cata-open-label="<?php esc_attr_e( 'Info', 'cata' ); ?>"
									data-cata-close-label="<?php esc_attr_e( 'Close info', 'cata' ); ?>"
								><?php esc_html_e( 'Info', 'cata' ); ?></button>
								<figcaption id="<?php echo esc_attr( $caption_id ); ?>" class="wp-block-cata-image-lightbox__caption">
									<?php echo wp_kses_post( $caption ); ?>
								</figcaption>
							<?php endif; ?>

							<?php // One exit, at the natural end of the gallery. Repeating the same
							// global trend on every landscape slide would compete with both the
							// photos and the in-stream ad before a reader reaches either endpoint. ?>
							<?php if ( $related_post instanceof WP_Post && $index === $total - 1 ) : ?>
								<?php
								$related_permalink  = get_permalink( $related_post );
								$related_image_id   = get_post_thumbnail_id( $related_post );
								$related_image      = $related_image_id ? wp_get_attachment_image_src( $related_image_id, 'full' ) : false;
								$related_src        = '';
								$related_src_width  = 0;
								$related_src_height = 0;

								if ( is_array( $related_image ) && (int) $related_image[1] > 0 ) {
									// The card paints at 6rem (96px); 288px covers that slot through
									// DPR 3 without loading a full feed-card image.
									$related_src_width  = min( 288, (int) $related_image[1] );
									$related_src_height = (int) round( $related_image[2] * $related_src_width / $related_image[1] );
									$related_src        = cata_image_lightbox_sized_url( $related_image[0], $related_src_width );
								}
								?>
								<aside
									class="wp-block-cata-image-lightbox__related"
									aria-label="<?php esc_attr_e( 'Trending now', 'cata' ); ?>"
									hidden
								>
									<a class="wp-block-cata-image-lightbox__related-link" href="<?php echo esc_url( $related_permalink ); ?>">
										<?php // The source stays inert until runtime geometry proves the card fits. ?>
										<?php if ( '' !== $related_src ) : ?>
											<span class="wp-block-cata-image-lightbox__related-media" aria-hidden="true">
												<img
													class="wp-block-cata-image-lightbox__related-image"
													data-cata-related-src="<?php echo esc_url( $related_src ); ?>"
													width="<?php echo esc_attr( $related_src_width ); ?>"
													height="<?php echo esc_attr( $related_src_height ); ?>"
													alt=""
													loading="lazy"
													decoding="async"
												/>
											</span>
										<?php endif; ?>
										<span class="wp-block-cata-image-lightbox__related-copy">
											<span class="wp-block-cata-image-lightbox__related-label" aria-hidden="true">
												<?php esc_html_e( 'Trending now', 'cata' ); ?>
											</span>
											<span class="wp-block-cata-image-lightbox__related-title">
												<?php echo esc_html( get_the_title( $related_post ) ); ?>
											</span>
										</span>
									</a>
								</aside>
							<?php endif; ?>
						</figure>
					<?php endforeach; ?>

					<?php if ( $has_end_content ) : ?>
						<div class="wp-block-cata-image-lightbox__slide wp-block-cata-image-lightbox__slide--end" role="group" aria-label="<?php esc_attr_e( 'End of gallery', 'cata' ); ?>">
							<?php echo $end_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted theme filter owns escaping. ?>
						</div>
					<?php endif; ?>

					<?php // Whole-image navigation: the left half of the image steps back, the
					// right half steps forward. Redundant with the arrow buttons and arrow keys,
					// so these are mouse-only affordances (aria-hidden, not focusable). ?>
					<div class="wp-block-cata-image-lightbox__navzone wp-block-cata-image-lightbox__navzone--prev" aria-hidden="true" <?php echo $total > 1 ? '' : 'hidden'; ?>></div>
					<div class="wp-block-cata-image-lightbox__navzone wp-block-cata-image-lightbox__navzone--next" aria-hidden="true" <?php echo $total > 1 ? '' : 'hidden'; ?>></div>
				</div>

				<div class="wp-block-cata-image-lightbox__nav" <?php echo $total > 1 || $has_end_content ? '' : 'hidden'; ?>>
					<button
						type="button"
						class="wp-block-cata-image-lightbox__prev"
						aria-label="<?php echo esc_attr( $has_videos ? __( 'Previous item', 'cata' ) : __( 'Previous image', 'cata' ) ); ?>"
					><?php echo $prev_icon; ?></button>
					<?php // Live region so navigating announces the new position; the buttons
					// themselves keep the same labels slide to slide. ?>
					<div class="wp-block-cata-image-lightbox__progress">
						<span class="wp-block-cata-image-lightbox__dots" aria-hidden="true">
							<?php for ( $dot = 0; $dot < min( 7, $total ); $dot++ ) : ?>
								<span class="wp-block-cata-image-lightbox__dot<?php echo 0 === $dot ? ' is-active' : ''; ?>"></span>
							<?php endfor; ?>
						</span>
						<span class="wp-block-cata-image-lightbox__progress-label" aria-hidden="true"><?php esc_html_e( 'Advertisement', 'cata' ); ?></span>
						<?php // Exact position remains the single polite live status; dots are visual only. ?>
						<span class="wp-block-cata-image-lightbox__counter" role="status" aria-live="polite" aria-atomic="true"><?php echo esc_html( sprintf( '1 / %d', $total ) ); ?></span>
					</div>
					<button
						type="button"
						class="wp-block-cata-image-lightbox__next"
						aria-label="<?php echo esc_attr( $has_videos ? __( 'Next item', 'cata' ) : __( 'Next image', 'cata' ) ); ?>"
					><?php echo $next_icon; ?></button>
				</div>

				<?php if ( $show_thumbs ) : ?>
					<?php // Roving tabindex: only the current thumbnail is a tab stop, so a
					// 30 photo gallery doesn't put 30 stops between the reader and the end
					// of the dialog. The view script moves it along with the slide. ?>
					<div
						class="wp-block-cata-image-lightbox__thumbs"
						id="<?php echo esc_attr( $thumbs_id ); ?>"
						aria-label="<?php echo esc_attr( $has_videos ? __( 'All items', 'cata' ) : __( 'All photos', 'cata' ) ); ?>"
						<?php echo $total > 1 ? '' : 'hidden'; ?>
					>
						<?php foreach ( $images as $index => $image ) : ?>
							<?php
							$is_video = 'video' === ( $image['media_type'] ?? '' );
							$thumb_image = $is_video ? cata_image_lightbox_video_poster( $image ) : $image;
							$thumb_url = cata_image_lightbox_thumb_url( $thumb_image );
							?>
							<?php if ( '' !== $thumb_url ) : ?>
								<?php $thumb_widths = cata_image_lightbox_thumb_widths( $thumb_image ); ?>
								<button
									type="button"
									class="wp-block-cata-image-lightbox__thumb<?php echo 0 === $index ? ' is-active' : ''; ?>"
									data-cata-image-lightbox-index="<?php echo esc_attr( $index ); ?>"
									tabindex="<?php echo 0 === $index ? '0' : '-1'; ?>"
									<?php echo 0 === $index ? 'aria-current="true"' : ''; ?>
									aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total slides */ ( $is_video ? __( 'Go to item %1$d of %2$d, motion', 'cata' ) : ( $has_videos ? __( 'Go to item %1$d of %2$d, photo', 'cata' ) : __( 'Go to image %1$d of %2$d', 'cata' ) ) ), $index + 1, $total ) ); ?>"
								><?php // Lazy: a closed dialog gives its thumbnails no geometry, so a
								// 30 photo gallery fires nothing on page load. On phones the strip stays
								// geometry-free through gallery open and loads only when All photos opens.
								// Empty alt because the button is labeled. Candidate widths are inert data:
								// the phone solver chooses one before the grid's first lazy request, and
								// desktop keeps the sharp 144px fallback unless DPR needs more. ?><img class="wp-block-cata-image-lightbox__thumb-image" src="<?php echo esc_url( $thumb_url ); ?>" data-cata-image-lightbox-widths="<?php echo esc_attr( implode( ',', $thumb_widths ) ); ?>" alt="" loading="lazy" decoding="async" /><?php if ( $is_video ) : ?><span class="wp-block-cata-image-lightbox__motion-glyph" aria-hidden="true">▷</span><?php endif; ?></button>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( apply_filters( 'cata_blocks_image_lightbox_show_ad', true ) ) : ?>
				<aside
					class="wp-block-cata-image-lightbox__ad"
					id="cata-image-lightbox-ad"
					aria-label="<?php esc_attr_e( 'Advertisement', 'cata' ); ?>"
				></aside>
			<?php endif; ?>
		</div>
	</dialog>
</div>
