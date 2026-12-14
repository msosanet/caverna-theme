<?php
/**
 * Editorial categories on the home page.
 *
 * @package caverna
 */
?>

<section class="home-categories content-layout" aria-labelledby="home-categories-title">
	<h2 class="section-title" id="home-categories-title"><?php esc_html_e( 'Categorías', 'caverna' ); ?></h2>
	<nav class="home-category-nav" aria-label="<?php esc_attr_e( 'Categorías de la portada', 'caverna' ); ?>">
		<ul>
			<?php foreach ( $args['categories'] as $category ) : ?>
				<li><a href="#categoria-<?php echo esc_attr( $category->slug ); ?>"><?php echo esc_html( wp_specialchars_decode( $category->name, ENT_QUOTES ) ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</nav>
	<div class="home-categories__grid">
		<?php
		$shown_post_ids = array();
		$prioritize     = true;
		?>
		<?php foreach ( $args['categories'] as $category ) : ?>
			<?php
			$heading = wp_specialchars_decode( $category->name, ENT_QUOTES );
			$card_id = 'categoria-' . $category->slug;
			/* translators: %s: category name. */
			$archive_label = sprintf( __( 'Ver todas las notas de %s', 'caverna' ), $heading );
			$query         = array(
				'category'       => (int) $category->term_id,
				'posts_per_page' => 3,
				'post__not_in'   => array_merge( $args['featured_ids'], $shown_post_ids ),
			);
			$posts_in_category = get_posts( $query );
			if ( ! $posts_in_category && $args['featured_ids'] ) {
				$query['post__not_in'] = $shown_post_ids;
				$posts_in_category = get_posts( $query );
			}
			$shown_post_ids = array_merge( $shown_post_ids, wp_list_pluck( $posts_in_category, 'ID' ) );
			?>
			<section class="home-category-card" id="<?php echo esc_attr( $card_id ); ?>" aria-labelledby="<?php echo esc_attr( $card_id . '-titulo' ); ?>" tabindex="-1">
				<header class="home-category-card__header">
					<h3 id="<?php echo esc_attr( $card_id . '-titulo' ); ?>"><?php echo esc_html( $heading ); ?></h3>
					<a class="home-category-card__archive" href="<?php echo esc_url( get_category_link( $category ) ); ?>" aria-label="<?php echo esc_attr( $archive_label ); ?>"><?php esc_html_e( 'Ver todo', 'caverna' ); ?> <span aria-hidden="true">↗</span></a>
				</header>

				<?php if ( $posts_in_category ) : ?>
					<?php $lead_post = array_shift( $posts_in_category ); ?>
					<article class="home-category-card__lead">
						<a href="<?php echo esc_url( get_permalink( $lead_post ) ); ?>">
							<div class="home-category-card__media">
								<?php if ( has_post_thumbnail( $lead_post ) ) : ?>
									<?php
									echo get_the_post_thumbnail(
										$lead_post,
										'medium_large',
										array(
											'alt'           => '',
											'sizes'         => '(max-width: 767px) calc(100vw - 4rem), (max-width: 1200px) calc(50vw - 4rem), 550px',
											'loading'       => $prioritize ? 'eager' : 'lazy',
											'fetchpriority' => $prioritize ? 'high' : 'auto',
										)
									);
									?>
								<?php else : ?>
									<img class="home-category-card__logo" src="<?php echo esc_url( caverna_optimized_logo_url() ); ?>" width="192" height="192" alt="" loading="lazy" decoding="async">
								<?php endif; ?>
							</div>
							<h4><?php echo esc_html( get_the_title( $lead_post ) ); ?></h4>
						</a>
					</article>
					<?php $prioritize = false; ?>
				<?php endif; ?>

				<?php if ( $posts_in_category ) : ?>
					<ul class="home-category-card__more">
						<?php foreach ( $posts_in_category as $category_post ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $category_post ) ); ?>"><?php echo esc_html( get_the_title( $category_post ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
</section>
