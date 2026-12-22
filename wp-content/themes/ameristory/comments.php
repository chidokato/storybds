<?php
/**
 * Reader Reviews & Chapter Discussion Comments Template.
 *
 * @package AmeriStory
 */

if ( ! defined( 'ABSPATH' ) || post_password_required() ) {
	return;
}
?>

<div id="comments" class="reader-comments">
	<h3 class="reader-comments__title">
		<?php
		$count = get_comments_number();
		if ( is_singular( 'story' ) ) {
			echo esc_html( sprintf( _n( 'Reader Discussion (%d)', 'Reader Discussion (%d)', $count, 'ameristory' ), $count ) );
		} else {
			echo esc_html( sprintf( _n( 'Chapter Thoughts (%d)', 'Chapter Thoughts (%d)', $count, 'ameristory' ), $count ) );
		}
		?>
	</h3>

	<?php
	comment_form(
		array(
			'title_reply'          => is_singular( 'story' ) ? __( 'Leave a Review or Note for the Author', 'ameristory' ) : __( 'React to This Chapter', 'ameristory' ),
			'label_submit'         => __( 'Post Comment', 'ameristory' ),
			'class_submit'         => 'btn btn--primary',
			'comment_notes_before' => '',
			'comment_field'        => '<p class="comment-form-comment"><label for="comment" class="sr-only">' . esc_html__( 'Comment', 'ameristory' ) . '</label><textarea id="comment" name="comment" rows="4" required placeholder="' . esc_attr__( 'Share your thoughts on the plot, characters, or favorite line...', 'ameristory' ) . '"></textarea></p>',
		)
	);
	?>

	<?php if ( have_comments() ) : ?>
		<ol class="comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 42,
				)
			);
			?>
		</ol>
		<?php the_comments_navigation(); ?>
	<?php endif; ?>
</div>
