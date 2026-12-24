<?php
/**
 * リフォームヤマキシ テーマ
 *
 * 実際の中身は inc/ の中の2ファイルです。
 *   inc/functions-snippet.php … CSS/JSの読み込み、施工事例・お客様の声
 *   inc/functions-product.php … 商品（キッチン・お風呂ほか）
 *   inc/functions-product-koji.php … 標準工事内容の設定（カテゴリごと）
 *   inc/functions-outerwall.php … 外壁・屋根ページの中身（商品 ＞ 外壁・屋根ページ）
 *   inc/functions-pack4.php   … 水まわり4点セットの登録
 *   inc/functions-maker.php   … メーカーの設定（分類ごとに出すメーカーを決める）
 *   inc/functions-column.php  … コラム（お役立ち情報）
 *   inc/functions-news.php    … お知らせ
 *   inc/functions-flyer.php   … イベント・チラシ
 *   inc/functions-voice.php   … お客様の声（アンケートの自動読み取り）
 *   inc/functions-works.php   … 施工事例（Before/After・権限）
 *   inc/functions-works-import.php … いまのサイトから施工事例を取り込む
 *   inc/functions-media.php   … メディアを使い道べつに分けて見る
 *   inc/functions-voice-mail.php … アンケート登録を担当店へメールでお知らせ
 *   inc/functions-voice-status.php … 公開／下書き／非公開をひとつにまとめる
 *   inc/functions-voice-alt.php  … 画像の説明（ALT）を中身から自動で作る
 */
if ( ! defined( 'ABSPATH' ) ) exit;

require_once get_stylesheet_directory() . '/inc/functions-snippet.php';
/* 協力業者さん・職人さん募集（/inquiry/conpanyrecruit/）2026/11/03 */
require_once get_stylesheet_directory() . '/inc/functions-partner.php';
/* ダッシュボードの「抜粋」→「ディスクリプション」2026/11/03 */
require_once get_stylesheet_directory() . '/inc/functions-excerpt-label.php';
/* 文章のページ（こだわり・会社概要・代表挨拶・保証・流れ・よくある質問・プライバシー）を固定ページで直す 2026/11/03 */
require_once get_stylesheet_directory() . '/inc/functions-editpages.php';
/* 内装・改装（床・窓・断熱）：旧サイトの商品を下書きで足す 2026/11/03 */
require_once get_stylesheet_directory() . '/inc/functions-interior.php';
/* 商品の大分類をトップページのリフォームメニューと同じに 2026/11/03 */
require_once get_stylesheet_directory() . '/inc/functions-productcats.php';
/* ホームページ側にサンプル・下書き・非公開を出さない（2026/10/29） */
require_once get_stylesheet_directory() . '/inc/functions-front-hide.php';
require_once get_stylesheet_directory() . '/inc/functions-product.php';
/* メーカーのデジタルカタログへのリンク（2026/10/13） */
require_once get_stylesheet_directory() . '/inc/functions-product-catalog.php';
/* 商品の写真を差しかえたら、どこにも使われなくなった前の写真をゴミ箱へ（2026/10/19） */
require_once get_stylesheet_directory() . '/inc/functions-product-mediaclean.php';
/* 商品ページの管理者メモ（お客様には見えません。2026/10/22） */
require_once get_stylesheet_directory() . '/inc/functions-product-memo.php';
/* 商品一覧を、行をつかんで並べかえられるようにします */
require_once get_stylesheet_directory() . '/inc/functions-product-sort.php';
require_once get_stylesheet_directory() . '/inc/functions-product-koji.php';
require_once get_stylesheet_directory() . '/inc/functions-outerwall.php';
require_once get_stylesheet_directory() . '/inc/functions-pack4.php';
require_once get_stylesheet_directory() . '/inc/functions-maker.php';
require_once get_stylesheet_directory() . '/inc/functions-newcat.php';
require_once get_stylesheet_directory() . '/inc/functions-slug.php';
require_once get_stylesheet_directory() . '/inc/functions-product-seo.php';
require_once get_stylesheet_directory() . '/inc/functions-check.php';
require_once get_stylesheet_directory() . '/inc/functions-column.php';
/* コラムのURLを旧ブログと同じ /blog/entry/番号 に（2026/10/29） */
require_once get_stylesheet_directory() . '/inc/functions-column-url.php';
/* 給湯器・エコキュートのエラーコード一覧を、管理画面の「エラーコード」から直せるように（2026/10/20） */
require_once get_stylesheet_directory() . '/inc/functions-errcode.php';
/* コラムの本文に入っているリンクの点検（見るだけの画面です） */
require_once get_stylesheet_directory() . '/inc/functions-column-links.php';
/* ↓ 旧ブログ（コラム）の取り込み。終わったらこの行とファイルを消してください */
require_once get_stylesheet_directory() . '/inc/functions-column-import.php';
require_once get_stylesheet_directory() . '/inc/functions-news.php';
/* お知らせ帯（全ページいちばん上の赤い帯。2本まで）を管理画面で OPEN／CLOSE（2026/12/04） */
require_once get_stylesheet_directory() . '/inc/functions-topbar.php';
/* 補助金のお知らせ（トップのコーナー）を管理画面で OPEN／CLOSE（2026/12/04） */
require_once get_stylesheet_directory() . '/inc/functions-subsidy.php';
/* 案件番号（お客様の声と施工事例をつなぐ番号）。カンマ区切りに対応します */
require_once get_stylesheet_directory() . '/inc/functions-case-no.php';
require_once get_stylesheet_directory() . '/inc/functions-voice.php';
/* ↓ 本番サイトからのお客様の声の取り込み。
      制作中はいまのサイトにも登録されるので、
      新しいサイトを公開するまで残します（2026/09/08 ユーザー指示）。
      公開したら、この行と inc/functions-voice-import.php を消してください */
require_once get_stylesheet_directory() . '/inc/functions-voice-import.php';
require_once get_stylesheet_directory() . '/inc/functions-works.php';
/* 施工事例の並び順：案件番号の新しい順（形がちがう・無いものは最後）2026/12/04 */
require_once get_stylesheet_directory() . '/inc/functions-works-order.php';
/* 施工事例ページの見出し・題名・説明文を SEO に強い形に（テスト中：2607-0371）2026/12/04 */
require_once get_stylesheet_directory() . '/inc/functions-works-seo.php';
/* 施工事例「修理・小工事」の振り分けなおし（1回だけ使う道具。終わったら消してOK。2026/12/04） */
require_once get_stylesheet_directory() . '/inc/functions-works-recat.php';
require_once get_stylesheet_directory() . '/inc/functions-works-import.php';
/* ↓ 本番サイトからの施工事例の取り込み。
      制作中はいまのサイトにも登録されるので、
      新しいサイトを公開するまで残します（2026/09/08 ユーザー指示）。
      公開したら、この行と inc/functions-works-import2.php を消してください */
require_once get_stylesheet_directory() . '/inc/functions-works-import2.php';
require_once get_stylesheet_directory() . '/inc/functions-shops.php';
/* 店舗ごとのページ（/shops/<英字>/）。スタッフ ＞ 店舗ページ で直せます（2026/10/27） */
require_once get_stylesheet_directory() . '/inc/functions-store.php';
require_once get_stylesheet_directory() . '/inc/functions-area.php';
require_once get_stylesheet_directory() . '/inc/functions-staff.php';
/* スタッフのログイン（施工事例）・だれが編集したかの記録・本部だけ全部編集できる（2026/10/28） */
require_once get_stylesheet_directory() . '/inc/functions-staff-login.php';
require_once get_stylesheet_directory() . '/inc/functions-flyer.php';
require_once get_stylesheet_directory() . '/inc/functions-media.php';
/* メディアのキーワード検索（ALTでも見つかる）・期間でしぼる欄をなくす（2026/10/13） */
require_once get_stylesheet_directory() . '/inc/functions-media-search.php';
/* メディアに同じ名前の写真を入れる前に知らせる（2026/10/21） */
require_once get_stylesheet_directory() . '/inc/functions-media-dupe.php';
/* 商品写真の名前を「何の写真か分かる名前」にそろえる（2026/10/23） */
require_once get_stylesheet_directory() . '/inc/functions-media-seoname.php';
/* 写真の保存先（フォルダ）を、入れるときにえらぶ・あとから引っ越す（2026/10/23） */
require_once get_stylesheet_directory() . '/inc/functions-media-dest.php';
/* 商品の登録画面の「写真をえらぶ窓」で、この商品・同じ大分類の写真にしぼり込む（2026/11/04） */
require_once get_stylesheet_directory() . '/inc/functions-media-pick.php';
/* クロス・床／内装・改装／窓・断熱 の商品一覧（ダッシュボード）を見やすく（2026/11/05） */
require_once get_stylesheet_directory() . '/inc/functions-pack-list.php';
require_once get_stylesheet_directory() . '/inc/functions-voice-status.php';
/* 「勝手に非公開になる」原因がわかったので、調べもの用の読み込みはやめました
   （2026/09/17）。inc/functions-voice-debug.php は、もう使いません。消してかまいません。
   wp-content/ymkrf-debug.txt も消してかまいません。 */
require_once get_stylesheet_directory() . '/inc/functions-voice-alt.php';
require_once get_stylesheet_directory() . '/inc/functions-voice-check.php';
/* 登録しなおしたときに残る、古いアンケート画像のおそうじ（2026/10/12） */
require_once get_stylesheet_directory() . '/inc/functions-voice-clean.php';
/* 旧型（A4たて）のアンケート169件だけ、Q＆Aを手打ちする形にします（2026/10/12） */
require_once get_stylesheet_directory() . '/inc/functions-voice-oldform.php';
/* ↓ 旧型アンケートのQ＆Aを1回だけ流し込む画面（2026/10/13）。
     終わったらこの行と inc/functions-voice-qa-import.php、wp-content/ymkrf-qa.json を消してください */
require_once get_stylesheet_directory() . '/inc/functions-voice-qa-import.php';
/* ↓ お客様の声の✓の見直し（作業用）。終わったらこの行とファイルを消してください */
require_once get_stylesheet_directory() . '/inc/functions-voice-fix.php';
require_once get_stylesheet_directory() . '/inc/functions-voice-mail.php';
/* アンケート画像の入れ直しは、終わりました（2026/09/16）。
   ダッシュボードから「アンケートの入れ直し」を消すため、読み込みをやめています。
   inc/functions-voice-swap.php は、もう使いません。消してかまいません。
   もう一度使いたくなったら、下の行の先頭の // を外してください。
// require_once get_stylesheet_directory() . '/inc/functions-voice-swap.php';
*/
/* ↓ 写真の名前をそろえる下見の画面。終わったらこの行とファイルを消してください */
require_once get_stylesheet_directory() . '/inc/functions-media-rename.php';

/* 換気扇のご案内ページ（トイレ・洗面所／浴室・脱衣所／部屋の換気扇）と、レンジフードのページの下のバナー（2026/12/10） */
require_once get_stylesheet_directory() . '/inc/functions-vent.php';

/* 自動更新と、崩れていないかの点検（おかしければ自動更新を止めてメール。設定 → 自動更新と点検）（2026/12/17） */
require_once get_stylesheet_directory() . '/inc/functions-autoupdate.php';

/* ダッシュボードの商品一覧を見出しで分ける（給湯器：ガス／石油）（2026/12/18） */
require_once get_stylesheet_directory() . '/inc/functions-admin-groups.php';

/* 来店予約の特典（お買物券）の金額。設定 → 来店予約の特典 で、期間を決めて自動で切りかえ（2026/12/22） */
require_once get_stylesheet_directory() . '/inc/functions-coupon.php';

/* クロス・床／内装・改装／窓・断熱：1つの工事に「広さと価格」を何行でも（6帖・8帖をまとめる）（2026/12/22） */
require_once get_stylesheet_directory() . '/inc/functions-pack-sizes.php';

/* アイキャッチ画像を使えるようにする */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
} );

/* 旧サイトのエクステリアの商品16件を、1回だけ下書きで登録（2026/12/24）。終わったら消してかまいません */
require_once get_stylesheet_directory() . '/inc/functions-exterior-import.php';
