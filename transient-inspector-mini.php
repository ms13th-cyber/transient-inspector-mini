<?php
/*
Plugin Name: Transient Inspector Mini
Description: 軽量・単一ファイル構成のトランジエント（一時）キャッシュ監視・削除ツール。
Version: 1.0.0
Tested up to: 6.9.4
Requires PHP: 8.3.23
Author: masato shibuya (Image-box Co., Ltd.)
Author URI: https://github.com/ms13th-cyber
License: GPL2
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TransientInspectorMini {

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_init', [ $this, 'handle_actions' ] );
	}

	/**
	 * 管理画面の「ツール」配下にメニューを追加
	 */
	public function add_admin_menu() {
		add_management_page(
			'Transient Inspector',
			'Transient Inspector',
			'manage_options',
			'transient-inspector-mini',
			[ $this, 'render_page' ]
		);
	}

	/**
	 * 削除アクションの処理（単一削除 & 一括削除）
	 */
	public function handle_actions() {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'transient-inspector-mini' ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// 1. 単一削除
		if ( isset( $_GET['action'] ) && $_GET['action'] === 'delete' && isset( $_GET['key'] ) ) {
			$key = sanitize_text_field( $_GET['key'] );
			check_admin_referer( 'delete_transient_' . $key );

			delete_transient( $key );

			wp_redirect( admin_url( 'tools.php?page=transient-inspector-mini&message=deleted' ) );
			exit;
		}

		// 2. 一括削除（バルクアクション）
		if ( isset( $_POST['action'] ) && $_POST['action'] === 'bulk-delete' && isset( $_POST['transient_keys'] ) ) {
			check_admin_referer( 'bulk_transients' );

			$keys = array_map( 'sanitize_text_field', $_POST['transient_keys'] );
			foreach ( $keys as $key ) {
				delete_transient( $key );
			}

			wp_redirect( admin_url( 'tools.php?page=transient-inspector-mini&message=bulk_deleted&count=' . count( $keys ) ) );
			exit;
		}
	}

	/**
	 * 残り時間のフォーマット
	 */
	private function get_remaining_time( $timeout ) {
		if ( ! $timeout ) {
			return '<span style="color: #666;">[永続 / Expireなし]</span>';
		}

		$remaining = $timeout - time();
		if ( $remaining <= 0 ) {
			return '<span style="color: #d63638;">[期限切れ]</span>';
		}

		if ( $remaining < 60 ) {
			return sprintf( '%d 秒', $remaining );
		} elseif ( $remaining < 3600 ) {
			return sprintf( '%d 分 %d 秒', floor( $remaining / 60 ), $remaining % 60 );
		} else {
			return sprintf( '%d 時間 %d 分', floor( $remaining / 3600 ), floor( ( $remaining % 3600 ) / 60 ) );
		}
	}

	/**
	 * 管理画面のレンダリング
	 */
	public function render_page() {
		global $wpdb;

		// DBからTransient一覧を一括取得
		$results = $wpdb->get_results(
			"SELECT option_name, option_value FROM $wpdb->options
			 WHERE option_name LIKE '_transient_%'
			 AND option_name NOT LIKE '_transient_timeout_%'
			 ORDER BY option_name ASC"
		);

		// トークン（タイムアウト）の値をマッピング用に取得
		$timeouts = $wpdb->get_results(
			"SELECT option_name, option_value FROM $wpdb->options
			 WHERE option_name LIKE '_transient_timeout_%'"
		);

		$timeout_map = [];
		foreach ( $timeouts as $t ) {
			$key = str_replace( '_transient_timeout_', '', $t->option_name );
			$timeout_map[ $key ] = (int) $t->option_value;
		}

		// メッセージ処理
		$message = '';
		if ( isset( $_GET['message'] ) ) {
			if ( $_GET['message'] === 'deleted' ) {
				$message = '<div class="updated notice is-dismissible"><p>Transientを削除しました。</p></div>';
			} elseif ( $_GET['message'] === 'bulk_deleted' && isset( $_GET['count'] ) ) {
				$message = sprintf( '<div class="updated notice is-dismissible"><p>%d 個のTransientを一括削除しました。</p></div>', (int)$_GET['count'] );
			}
		}

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline">Transient Inspector Mini</h1>
			<hr class="wp-header-end">

			<?php echo $message; ?>

			<p class="description">
				<code>wp_options</code> テーブルに保存されている一時キャッシュ（Transient）の一覧です。不要なキャッシュは個別に、または一括で破棄できます。
			</p>

			<form method="post" action="">
				<?php wp_nonce_field( 'bulk_transients' ); ?>

				<div class="tablenav top">
					<div class="alignleft actions bulkactions">
						<select name="action">
							<option value="-1">一括操作</option>
							<option value="bulk-delete">削除</option>
						</select>
						<input type="submit" class="button action" value="適用">
					</div>
					<div class="tablenav-pages">
						<span class="displaying-num">合計: <?php echo count( $results ); ?> 件</span>
					</div>
				</div>

				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<td id="cb" class="manage-column column-cb check-column">
								<input id="cb-select-all-1" type="checkbox">
							</td>
							<th scope="col" class="manage-column column-primary" style="width: 25%;">キー (Key)</th>
							<th scope="col" class="manage-column" style="width: 45%;">値のスニペット (Value)</th>
							<th scope="col" class="manage-column" style="width: 15%;">有効期限 (Expires)</th>
							<th scope="col" class="manage-column" style="width: 15%;">操作</th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $results ) ) : ?>
							<tr>
								<td colspan="5" style="text-align: center;">Transientキャッシュは見つかりませんでした。</td>
							</tr>
						<?php else : ?>
							<?php foreach ( $results as $row ) :
								$key = str_replace( '_transient_', '', $row->option_name );
								$timeout = isset( $timeout_map[ $key ] ) ? $timeout_map[ $key ] : false;
								$delete_url = wp_nonce_url( admin_url( 'tools.php?page=transient-inspector-mini&action=delete&key=' . $key ), 'delete_transient_' . $key );

								// シリアライズデータや長い文字列を丸める
								$display_value = wp_html_excerpt( $row->option_value, 60, ' ...' );
							?>
								<tr>
									<th scope="row" class="check-column">
										<input type="checkbox" name="transient_keys[]" value="<?php echo esc_attr( $key ); ?>">
									</th>
									<td class="column-primary">
										<strong><?php echo esc_html( $key ); ?></strong>
									</td>
									<td>
										<code><?php echo esc_html( $display_value ); ?></code>
									</td>
									<td>
										<?php echo $this->get_remaining_time( $timeout ); ?>
									</td>
									<td>
										<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" style="color: #d63638;">削除</a>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</form>
		</div>
		<script>
			// 簡易的な全選択チェックボックスの挙動追記
			document.getElementById('cb-select-all-1').addEventListener('change', function() {
				var checkboxes = document.querySelectorAll('input[name="transient_keys[]"]');
				for (var checkbox of checkboxes) {
					checkbox.checked = this.checked;
				}
			});
		</script>
		<?php
	}
}

new TransientInspectorMini();


require_once __DIR__ . '/plugin-update-checker/plugin-update-checker.php';

$updateChecker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	'https://github.com/ms13th-cyber/transient-inspector-mini/',
	__FILE__,
	'transient-inspector-mini'
);

$updateChecker->setBranch('main');