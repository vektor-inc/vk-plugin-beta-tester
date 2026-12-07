<?php
/**
 * Tests for the plugin update check.
 * プラグインの更新確認のテスト。
 *
 * @package vk-plugin-beta-tester
 */

/**
 * Update check test case.
 * 更新確認のテストケース。
 */
class Test_VK_Plugin_Beta_Tester_Update_Check extends WP_UnitTestCase {

	const API_URL = 'https://api.wordpress.org/plugins/update-check/1.1/';

	/**
	 * Replace the installed plugin list with fixed data.
	 * インストール済みプラグインの一覧を固定のデータに差し替える。
	 */
	public function set_up() {
		parent::set_up();
		wp_cache_set(
			'plugins',
			array(
				'' => array(
					'sample/sample.php' => array(
						'Name'       => 'Sample',
						'Version'    => '1.0.0',
						'TextDomain' => 'sample',
					),
					'single.php'        => array(
						'Name'       => 'Single',
						'Version'    => '1.0.0',
						'TextDomain' => 'single',
					),
				),
			),
			'plugins'
		);
	}

	/**
	 * Clear the fixed plugin list.
	 * 固定した一覧を消す。
	 */
	public function tear_down() {
		wp_cache_delete( 'plugins', 'plugins' );
		delete_option( 'vkpbt_active_plugin_for_beta_notice' );
		remove_all_filters( 'pbt_versions' );
		parent::tear_down();
	}

	/**
	 * http_filter() keeps stable updates and adds beta releases only to selected plugins.
	 * http_filter() は正式版の更新を残し、選んだプラグインにだけベータ版を反映する。
	 */
	public function test_http_filter() {
		$stable = array( 'new_version' => '1.1.0' );

		$test_cases = array(
			array(
				'test_condition_name' => 'ベータ対象外のプラグインの正式版の更新 => 残る',
				'selected'            => array(),
				'latest'              => '1.2.0-beta1',
				'updates'             => array( 'sample/sample.php' => $stable ),
				'expected'            => array( 'sample/sample.php' => '1.1.0' ),
			),
			array(
				'test_condition_name' => 'フォルダを持たないプラグインと一覧に無いプラグインの更新 => 残る',
				'selected'            => array(),
				'latest'              => '1.2.0-beta1',
				'updates'             => array(
					'single.php'      => $stable,
					'other/other.php' => $stable,
				),
				'expected'            => array(
					'single.php'      => '1.1.0',
					'other/other.php' => '1.1.0',
				),
			),
			array(
				'test_condition_name' => 'ベータ対象で新しいベータ版がある => ベータ版に差し替わり、他の更新は残る',
				'selected'            => array( 'sample' => true ),
				'latest'              => '1.2.0-beta1',
				'updates'             => array(
					'sample/sample.php' => $stable,
					'other/other.php'   => $stable,
				),
				'expected'            => array(
					'sample/sample.php' => '1.2.0-beta1',
					'other/other.php'   => '1.1.0',
				),
			),
			array(
				'test_condition_name' => 'ベータ対象で正式版の更新が無くベータ版がある => ベータ版が追加される',
				'selected'            => array( 'sample' => true ),
				'latest'              => '1.2.0-beta1',
				'updates'             => array(),
				'expected'            => array( 'sample/sample.php' => '1.2.0-beta1' ),
			),
			array(
				'test_condition_name' => 'ベータ対象だが導入済みより新しい版が見つからない => 正式版の更新が残る',
				'selected'            => array( 'sample' => true ),
				'latest'              => '1.0.0',
				'updates'             => array( 'sample/sample.php' => $stable ),
				'expected'            => array( 'sample/sample.php' => '1.1.0' ),
			),
			array(
				'test_condition_name' => '更新が1件も無い => 空のまま',
				'selected'            => array(),
				'latest'              => '1.2.0-beta1',
				'updates'             => array(),
				'expected'            => array(),
			),
		);

		$instance = new VK_Plugin_Beta_Tester();

		foreach ( $test_cases as $case ) {
			// 条件を設定する
			update_option( 'vkpbt_active_plugin_for_beta_notice', $case['selected'] );
			remove_all_filters( 'pbt_versions' );
			$latest = $case['latest'];
			add_filter(
				'pbt_versions',
				function () use ( $latest ) {
					return (object) array(
						'latest' => $latest,
						'stable' => '1.1.0',
					);
				}
			);

			// 実行して、プラグインごとの新しい版を取り出す
			$response = array( 'body' => wp_json_encode( array( 'plugins' => $case['updates'] ) ) );
			$result   = $instance->http_filter( $response, array(), self::API_URL );
			$body     = json_decode( $result['body'], true );
			$actual   = wp_list_pluck( $body['plugins'], 'new_version' );

			$this->assertEquals( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}

	/**
	 * beta_message() prints the notice only for beta releases of selected plugins.
	 * beta_message() は、選んだプラグインのベータ版にだけ注意書きを出す。
	 */
	public function test_beta_message() {
		$test_cases = array(
			array(
				'test_condition_name' => 'ベータ対象でベータ版の更新 => 注意書きあり',
				'selected'            => array( 'sample' => true ),
				'update'              => array(
					'new_version'    => '1.2.0-beta1',
					'stable_version' => '1.1.0',
				),
				'expected'            => true,
			),
			array(
				'test_condition_name' => 'ベータ対象で正式版の更新（stable_version なし） => 注意書きなし',
				'selected'            => array( 'sample' => true ),
				'update'              => array( 'new_version' => '1.1.0' ),
				'expected'            => false,
			),
			array(
				'test_condition_name' => 'ベータ対象外 => 注意書きなし',
				'selected'            => array(),
				'update'              => array(
					'new_version'    => '1.2.0-beta1',
					'stable_version' => '1.1.0',
				),
				'expected'            => false,
			),
		);

		$instance = new VK_Plugin_Beta_Tester();

		foreach ( $test_cases as $case ) {
			update_option( 'vkpbt_active_plugin_for_beta_notice', $case['selected'] );

			ob_start();
			$instance->beta_message( array( 'TextDomain' => 'sample' ), (object) $case['update'] );
			$actual = '' !== ob_get_clean();

			$this->assertSame( $case['expected'], $actual, $case['test_condition_name'] );
		}
	}
}
