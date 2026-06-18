=== Transient Inspector Mini ===
Contributors: masato shibuya (Image-box Co., Ltd.)
Tags: transient, cache, debug, performance, optimization, database, admin, cleaner
Requires at least: 5.0
Tested up to: 7.0.0
Requires PHP: 8.3.23
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPressの管理画面から、wp_optionsテーブルに蓄積された一時キャッシュ（Transient）を一瞬で可視化・一括破棄できる、1ファイル完結型の超軽量デバッグツールです。

== Description ==

Transient Inspector Mini は、WordPress 開発者やサイト管理者のための、単一ファイル構成（Single-file architecture）で作られた超軽量なキャッシュ管理・デバッグツールです。

プラグインやコアが生成する Transient キャッシュが原因で「API のデータが更新されない」「設定が反映されない」といったトラブルが発生した際、手動でピンポイントに、あるいは一括でキャッシュを破棄して状態をクリアにできます。

外部依存関係を一切持たず、データベースを汚さない引き算の設計思想で作られています。

主な特徴：

* **1ファイル完結アーキテクチャ**: 外部ライブラリを一切使用せず、純粋なPHPクラスのみで構成。
* **高速スキャンマッピング**: 独自の2クエリ抽出ロジックにより、数千件のデータがある環境でもデータベースに負荷をかけずに高速動作。
* **直感的な有効期限表示**: 生のタイムスタンプを「X時間Y分」や「[期限切れ]」といった人間が理解しやすいカウントダウン形式に変換。
* **一括操作（バルクアクション）**: WordPress標準のテーブルUIを踏襲。複数選択による一括削除に対応。
* **セキュリティ第一の設計**: 管理者権限（manage_options）チェックと、WP Nonce によるリクエスト検証を徹底。
* **クリーン設計**: 有効化・無効化の際にデータベースに不要な設定値（オプション）を一切残しません。

== Installation ==

1. プラグインファイル（またはフォルダ）を以下へアップロードします。
   `/wp-content/plugins/transient-inspector-mini`

2. WordPress管理画面の「プラグイン」から有効化します。

3. 管理画面の「ツール」配下に追加されるメニューからアクセスします。
   `ツール > Transient Inspector`

== Usage ==

このプラグインは有効化するだけで機能します。設定画面はありません。

* **キャッシュの監視**: 「ツール > Transient Inspector」を開くと、現在保持されている Transient キャッシュが一覧表示されます。値のスニペット（省略表示）と、それぞれの正確な残り期限を確認できます。
* **個別削除**: 各キャッシュ行の右側にある「削除」リンクから、特定のキャッシュだけを即座に破棄できます。
* **一括削除**: テーブル左側のチェックボックスで複数の項目を選択し、上部の一括操作ドロップダウンから「削除」を選択して「適用」ボタンを押すことで、まとめて破棄できます。

== Changelog ==

= 1.0.0 =
* 初版リリース。
* 1ファイル完結型クラス構造の基本実装。
* Transientの値および有効期限を高速抽出するマッピングロジックの実装。
* 残り時間の人間可読フォーマット機能の追加。
* 単一削除およびチェックボックスによる一括削除（バルクアクション）の実装。
* WP Nonce および管理者権限チェックによるセキュリティの実装。
* WordPress 7.0.0 および PHP 8.3 環境での動作検証済み。

== License ==

This plugin is licensed under the GPLv2 or later.