<?php
/**
 * Unit tests for block registration paths.
 *
 * @package next-comment-loop
 */

namespace NextCommentLoop\Tests\Unit;

use Yoast\WPTestUtils\BrainMonkey\TestCase;

/**
 * ブロックを配布 zip に含まれるディレクトリ（build/）から登録していることを検証する。
 *
 * 配布 zip には src/ が含まれないため、src/ から登録するとリリース版でブロックが登録されない。
 */
class BlockRegistrationPathTest extends TestCase {

	/**
	 * メインファイルで登録しているブロックディレクトリ（プラグインルートからの相対パス）を返す。
	 *
	 * @return string[]
	 */
	private function get_registered_dirs(): array {
		$plugin_dir = dirname( __DIR__, 3 );
		$contents   = (string) file_get_contents( $plugin_dir . '/NExT-Comment-Loop.php' );
		preg_match_all( "#register_block_type_from_metadata\(\s*__DIR__\s*\.\s*'/([^']+)'\s*\)#", $contents, $matches );
		return $matches[1];
	}

	/**
	 * 5 つのブロックすべてを build/ から登録し、block.json と render.php が存在すること。
	 */
	public function test_blocks_are_registered_from_build_directory(): void {
		$plugin_dir = dirname( __DIR__, 3 );
		$dirs       = $this->get_registered_dirs();

		$this->assertCount( 5, $dirs );

		foreach ( $dirs as $dir ) {
			$this->assertStringStartsWith( 'build/', $dir, "Block must be registered from build/: {$dir}" );
			$this->assertFileExists( "{$plugin_dir}/{$dir}/block.json" );
			$this->assertFileExists( "{$plugin_dir}/{$dir}/render.php" );
		}
	}
}
