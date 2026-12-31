<?php
/**
 * Integration tests for the comment-loop block rendering.
 *
 * @package next-comment-loop
 */

namespace NextCommentLoop\Tests\Integration;

use WP_UnitTestCase;

/**
 * comment-loop ブロックのサーバーサイドレンダリングを検証する。
 */
class CommentLoopRenderTest extends WP_UnitTestCase {

	/**
	 * コメントが存在しない場合は「コメントはありません。」を表示すること。
	 */
	public function test_renders_empty_message_when_no_comments(): void {
		$block_markup = '<!-- wp:next/comment-loop --><!-- wp:next/comment-content /--><!-- /wp:next/comment-loop -->';

		$output = do_blocks( $block_markup );

		$this->assertStringContainsString( 'コメントはありません。', $output );
	}

	/**
	 * 承認済みコメントが存在する場合はコメント項目を出力すること。
	 */
	public function test_renders_comment_items_when_comments_exist(): void {
		$post_id = self::factory()->post->create(
			array( 'post_status' => 'publish' )
		);

		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_content'  => 'これはテストコメントです。',
				'comment_approved' => '1',
			)
		);

		$block_markup = '<!-- wp:next/comment-loop --><!-- wp:next/comment-content /--><!-- /wp:next/comment-loop -->';

		$output = do_blocks( $block_markup );

		$this->assertStringContainsString( 'next-comment-item', $output );
		$this->assertStringContainsString( 'これはテストコメントです。', $output );
		$this->assertStringNotContainsString( 'コメントはありません。', $output );
	}

	/**
	 * number 属性が 1〜100 の範囲にクランプされ、出力件数を制御すること。
	 */
	public function test_number_attribute_limits_rendered_items(): void {
		$post_id = self::factory()->post->create(
			array( 'post_status' => 'publish' )
		);

		for ( $i = 0; $i < 3; $i++ ) {
			self::factory()->comment->create(
				array(
					'comment_post_ID'  => $post_id,
					'comment_content'  => 'コメント' . $i,
					'comment_approved' => '1',
				)
			);
		}

		$block_markup = '<!-- wp:next/comment-loop {"number":2} --><!-- wp:next/comment-content /--><!-- /wp:next/comment-loop -->';

		$output = do_blocks( $block_markup );

		$this->assertSame( 2, substr_count( $output, 'next-comment-item' ) );
	}

	/**
	 * 非公開・下書き投稿に付いた承認済みコメントは表示しないこと。
	 */
	public function test_does_not_render_comments_on_non_public_posts(): void {
		foreach ( array( 'private', 'draft' ) as $status ) {
			$post_id = self::factory()->post->create(
				array( 'post_status' => $status )
			);

			self::factory()->comment->create(
				array(
					'comment_post_ID'  => $post_id,
					'comment_content'  => '非公開コメント-' . $status,
					'comment_approved' => '1',
				)
			);
		}

		$block_markup = '<!-- wp:next/comment-loop --><!-- wp:next/comment-content /--><!-- /wp:next/comment-loop -->';

		$output = do_blocks( $block_markup );

		$this->assertStringNotContainsString( '非公開コメント-', $output );
		$this->assertStringContainsString( 'コメントはありません。', $output );
	}

	/**
	 * パスワード保護された投稿のコメントは、パスワード未入力の閲覧者には表示しないこと。
	 */
	public function test_does_not_render_comments_on_password_protected_posts(): void {
		$protected_id = self::factory()->post->create(
			array(
				'post_status'   => 'publish',
				'post_password' => 'secret',
			)
		);
		$public_id    = self::factory()->post->create(
			array( 'post_status' => 'publish' )
		);

		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $protected_id,
				'comment_content'  => '保護されたコメント',
				'comment_approved' => '1',
			)
		);
		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $public_id,
				'comment_content'  => '公開コメント',
				'comment_approved' => '1',
			)
		);

		$block_markup = '<!-- wp:next/comment-loop --><!-- wp:next/comment-content /--><!-- /wp:next/comment-loop -->';

		$output = do_blocks( $block_markup );

		$this->assertStringNotContainsString( '保護されたコメント', $output );
		$this->assertStringContainsString( '公開コメント', $output );
	}
}
