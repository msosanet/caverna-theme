<?php
/**
 * Template part for displaying posts in the latest list on home.
 *
 * @package caverna
 */

$compact = ! empty( $args['compact'] );
?>

<article id="latest-post-<?php the_ID(); ?>" <?php post_class( $compact ? 'latest-item latest-item--compact' : 'latest-item' ); ?>>
	<?php if ( ! $compact && has_post_thumbnail() ) : ?>
		<a class="latest-thumb" href="<?php the_permalink(); ?>" aria-hidden="true" tabindex="-1">
			<?php the_post_thumbnail( 'thumbnail' ); ?>
		</a>
	<?php elseif ( ! $compact ) : ?>
		<?php caverna_post_visual_fallback( 'post-visual-fallback--latest' ); ?>
	<?php endif; ?>
	<div class="latest-content">
		<header class="entry-header">
			<?php caverna_card_meta(); ?>
			<?php the_title( '<h3 class="entry-title"><a href="' . esc_url( get_permalink() ) . '" rel="bookmark">', '</a></h3>' ); ?>
			<?php if ( 'post' === get_post_type() ) : ?>
				<div class="entry-meta">
					<?php caverna_posted_on(); ?>
				</div>
			<?php endif; ?>
		</header>
		<?php if ( ! $compact ) : ?>
			<div class="entry-summary">
				<?php the_excerpt(); ?>
			</div>
			<a class="read-more-link" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Leer nota completa', 'caverna' ); ?></a>
		<?php endif; ?>
	</div>
</article>
