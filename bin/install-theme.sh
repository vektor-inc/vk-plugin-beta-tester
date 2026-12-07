#!/usr/bin/env bash

set -ex

# -o 実行結果をファイルへ出力
# -s ファイル出力時の進捗状況を非表示にする / -S その場合もエラーは表示する
# -L Follow redirects (without it the file is empty and unzip fails). -f Fail on HTTP errors.
# -L リダイレクト先まで取得する（付けないと空のファイルになり展開に失敗する） / -f HTTP エラーで失敗させる
# curl -s $WP_THEME -o theme.zip
# Pinned to a version that can be activated on the oldest WordPress in CI (5.9).
# CI の最も古い WordPress（5.9）で有効化できる版に固定する。
# The latest version requires a newer WordPress, so the tests cannot start. Revisit this when raising the CI minimum.
# 最新版に戻すと「必要な WordPress のバージョン」を満たせずテストが開始できない。CI の下限を上げるときはここも見直す。
curl -sSfL https://downloads.wordpress.org/theme/lightning.15.26.4.zip -o theme.zip
# -d 指定したディレクトリに展開
mkdir ./temp/
unzip theme.zip -d ./temp/themes
# 展開したのでもとのzipファイルを削除 -f はエラーメッセージを表示しない
rm -f theme.zip