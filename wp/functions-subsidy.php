<?php
/**
 * 補助金のお知らせ（OPEN／CLOSE と中身を管理画面で変える）
 *
 * 2026/12/04 ユーザー「補助金ですが、すでに無くなっています。でも毎年定期的に出るので、
 *   この内容を、ワードプレスのダッシュボードにOPENとCLOSEできるように内容も変更できるようにつくってほしい。
 *   お知らせの下あたりにその項目入れて」
 *
 * 管理画面の左メニュー「補助金」（お知らせのすぐ下）で、
 *   ・OPEN（出す）／CLOSE（出さない）
 *   ・全ページいちばん上の赤い帯（お知らせ帯）の文・リンク
 *   ・トップページの「補助金」のコーナー（タグ・見出し・本文・ボタン・金額の一覧）
 * を変えられます。CLOSE にすると、帯とトップのコーナーの両方が消えます。
 *
 * 保存場所：オプション ymkrf_subsidy（配列）
 * 表示：header.php → ymkrf_subsidy_notice()、front-page.php → ymkrf_subsidy_section()
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** はじめの中身（これまでページに直接書いてあった文） */
function ymkrf_subsidy_defaults() {
	return array(
		'status'      => 'close', /* 2026/12/04 時点で補助金は終了 → はじめは CLOSE */
		'bar_text'    => '住宅省エネ2026キャンペーン 受付中／窓リフォーム 最大100万円・エコキュート 最大12万円',
		'bar_link'    => '/#subsidy',
		'bar_label'   => 'くわしく見る',
		'tag'         => '2026年度 受付中',
		'title1'      => '補助金を使えば、',
		'title2'      => '今がいちばん',
		'title3'      => 'お得です。',
		'text'        => "対象になるかの確認から申請書類の準備まで、当社がまとめて代行します。\n「うちは使えるの？」というご質問だけでも、お気軽にどうぞ。",
		'btn_label'   => '補助金が使えるか聞いてみる',
		'btn_link'    => 'https://line.me/R/ti/p/@233okcdx',
		'items'       => "窓・内窓リフォーム｜最大100万円\nエコキュート交換｜最大12万円\n浴室・トイレ・キッチンの断熱改修｜対象",
	);
}

function ymkrf_subsidy_get() {
	$v = get_option( 'ymkrf_subsidy' );
	return array_merge( ymkrf_subsidy_defaults(), is_array( $v ) ? $v : array() );
}


function ymkrf_subsidy_is_open() {
	$v = ymkrf_subsidy_get();
	return $v['status'] === 'open';
}

/** 「/#subsidy」のようにサイト内の書き方ならサイトのURLを付けます */
function ymkrf_subsidy_url( $u ) {
	$u = trim( (string) $u );
	if ( $u === '' ) return '';
	if ( $u[0] === '/' || $u[0] === '#' ) return home_url( $u[0] === '#' ? '/' . $u : $u );
	return $u;
}

/** 金額の一覧（1行に1つ「項目名｜金額」）を配列に */
function ymkrf_subsidy_items( $text ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( $line === '' ) continue;
		$p = preg_split( '/[｜|]/u', $line, 2 );
		$out[] = array( trim( $p[0] ), isset( $p[1] ) ? trim( $p[1] ) : '' );
	}
	return $out;
}

/* ============================================================
   表示（フロント）
   ============================================================ */

/** 全ページいちばん上の帯は「お知らせ帯」（inc/functions-topbar.php）に分けました（2026/12/04）。古い呼び出しのための入口だけ残します */
function ymkrf_subsidy_notice() {
	if ( function_exists( 'ymkrf_topbar_notice' ) ) ymkrf_topbar_notice();
}

/** トップページの「補助金」コーナー。CLOSE のときは何も出しません */
function ymkrf_subsidy_section() {
	if ( ! ymkrf_subsidy_is_open() ) return;
	$v     = ymkrf_subsidy_get();
	$items = ymkrf_subsidy_items( $v['items'] );
	$btn   = ymkrf_subsidy_url( $v['btn_link'] );
	$is_line = ( strpos( $btn, 'line.me' ) !== false );
	?>
<section class="l-section l-section--soft" id="subsidy">
  <div class="l-wrap">
    <div class="p-subsidy" data-reveal>
      <div class="p-subsidy__body">
        <?php if ( trim( $v['tag'] ) !== '' ) : ?><span class="p-subsidy__tag"><?php echo esc_html( $v['tag'] ); ?></span><?php endif; ?>
        <h2 class="p-subsidy__title"><?php
          echo esc_html( $v['title1'] );
          if ( trim( $v['title2'] ) !== '' || trim( $v['title3'] ) !== '' ) {
            echo '<br>';
            if ( trim( $v['title2'] ) !== '' ) echo '<b>' . esc_html( $v['title2'] ) . '</b>';
            echo esc_html( $v['title3'] );
          }
        ?></h2>
        <?php if ( trim( $v['text'] ) !== '' ) : ?>
        <p class="p-subsidy__text"><?php echo nl2br( esc_html( $v['text'] ) ); ?></p>
        <?php endif; ?>
        <?php if ( $btn !== '' && trim( $v['btn_label'] ) !== '' ) : ?>
        <a class="c-btn c-btn--ghost" href="<?php echo esc_url( $btn ); ?>"<?php if ( $is_line ) echo ' rel="noopener"'; ?> data-cta="subsidy"><?php echo esc_html( $v['btn_label'] ); ?></a>
        <?php endif; ?>
      </div>

      <?php if ( $items ) : ?>
      <div>
        <ul class="p-subsidy__list">
          <?php foreach ( $items as $it ) : ?>
          <li><span><?php echo esc_html( $it[0] ); ?></span><b><?php echo esc_html( $it[1] ); ?></b></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
	<?php
}

/* ============================================================
   管理画面（左メニュー「補助金」。お知らせのすぐ下）
   ============================================================ */
/* 2026/12/22 ユーザー「お知らせ帯や補助金も設定の下にして」→ 左メニューの「設定」の中（お知らせ帯のつぎ）に移しました */
add_action( 'admin_menu', function () {
	add_submenu_page( 'options-general.php', '補助金のお知らせ', '補助金', 'edit_others_posts', 'ymkrf-subsidy',
		'ymkrf_subsidy_admin_page' );
}, 21 );

/* メニューの名前の横に OPEN／CLOSE を小さく出します */
add_action( 'admin_menu', function () {
	global $submenu;
	if ( empty( $submenu['options-general.php'] ) ) return;
	foreach ( $submenu['options-general.php'] as $k => $m ) {
		if ( isset( $m[2] ) && $m[2] === 'ymkrf-subsidy' ) {
			$open = ymkrf_subsidy_is_open();
			$submenu['options-general.php'][ $k ][0] = '補助金 <span style="display:inline-block;margin-left:4px;padding:0 6px;border-radius:9px;font-size:10px;line-height:17px;font-weight:700;'
				. ( $open ? 'background:#00a32a;color:#fff' : 'background:#8c8f94;color:#fff' ) . '">' . ( $open ? 'OPEN' : 'CLOSE' ) . '</span>';
		}
	}
}, 99 );

/* 保存 */
add_action( 'admin_init', function () {
	if ( empty( $_POST['ymkrf_subsidy_save'] ) ) return;
	if ( ! current_user_can( 'edit_others_posts' ) ) return;
	check_admin_referer( 'ymkrf_subsidy_save', 'ymkrf_subsidy_nonce' );

	$in  = wp_unslash( $_POST );
	$new = array();
	$new['status'] = ( isset( $in['status'] ) && $in['status'] === 'open' ) ? 'open' : 'close';
	/* 帯（bar_…）は「お知らせ帯」に分けたので、ここでは前の値をそのまま残します */
	$old = ymkrf_subsidy_get();
	foreach ( array( 'bar_text', 'bar_label', 'bar_link' ) as $k ) $new[ $k ] = $old[ $k ];
	foreach ( array( 'tag', 'title1', 'title2', 'title3', 'btn_label' ) as $k ) {
		$new[ $k ] = isset( $in[ $k ] ) ? sanitize_text_field( $in[ $k ] ) : '';
	}
	foreach ( array( 'btn_link' ) as $k ) {
		$u = isset( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : '';
		$new[ $k ] = ( $u !== '' && ( $u[0] === '/' || $u[0] === '#' ) ) ? sanitize_text_field( $u ) : esc_url_raw( $u );
	}
	foreach ( array( 'text', 'items' ) as $k ) {
		$new[ $k ] = isset( $in[ $k ] ) ? sanitize_textarea_field( $in[ $k ] ) : '';
	}
	update_option( 'ymkrf_subsidy', $new, false );
	wp_safe_redirect( admin_url( 'options-general.php?page=ymkrf-subsidy&saved=1' ) );
	exit;
} );

function ymkrf_subsidy_admin_page() {
	$v = ymkrf_subsidy_get();
	$open = ( $v['status'] === 'open' );
	/* 番号つきの丸。入力欄と下の見本（イメージ）に同じ番号を付けて、どこに入るかひと目で分かるようにします
	   （2026/12/04 ユーザー「入力したものがどこに来るかひと目で分かるように、イメージほしい」） */
	$n = function ( $no ) { return '<span class="ys-num">' . (int) $no . '</span>'; };
	?>
	<div class="wrap ymkrf-subsidy">
	  <h1>補助金のお知らせ</h1>
	  <?php if ( ! empty( $_GET['saved'] ) ) : ?>
	    <div class="notice notice-success is-dismissible"><p>保存しました。いまは <b><?php echo $open ? 'OPEN（出しています）' : 'CLOSE（出していません）'; ?></b> です。</p></div>
	  <?php endif; ?>
	  <p>補助金（住宅省エネキャンペーンなど）が始まったら <b>OPEN</b>、終わったら <b>CLOSE</b> にして保存してください。<br>
	     CLOSE にすると、トップページの「補助金」のコーナーが消えます。中身は消えずに残るので、次の年は書きかえて OPEN にするだけです。<br>
	     <b>全ページいちばん上の赤い帯</b>は、「設定」の中の<a href="<?php echo esc_url( admin_url( 'options-general.php?page=ymkrf-topbar' ) ); ?>">「お知らせ帯」</a>で設定します（補助金以外のお知らせにも使えるように分けました）。<br>
	     入力欄の <span class="ys-num">1</span> などの番号は、右の「イメージ」の同じ番号の場所に入ります。文字を打つと、イメージもすぐ変わります（保存するまでページには出ません）。</p>

	  <form method="post">
	    <?php wp_nonce_field( 'ymkrf_subsidy_save', 'ymkrf_subsidy_nonce' ); ?>
	    <input type="hidden" name="ymkrf_subsidy_save" value="1">

	    <div class="ymkrf-subsidy__switch">
	      <label class="is-open"><input type="radio" name="status" value="open" <?php checked( $open ); ?>> <b>OPEN</b>（ページに出す）</label>
	      <label class="is-close"><input type="radio" name="status" value="close" <?php checked( ! $open ); ?>> <b>CLOSE</b>（ページに出さない）</label>
	    </div>

	    <h2>トップページの「補助金」のコーナー</h2>
	    <div class="ys-row">
	      <table class="form-table ys-form">
	        <tr><th><?php echo $n(1); ?>小さな札</th><td><input type="text" name="tag" data-ys="tag" value="<?php echo esc_attr( $v['tag'] ); ?>" class="regular-text">
	          <p class="description">例：2026年度 受付中</p></td></tr>
	        <tr><th><?php echo $n(2); ?>見出し</th><td>
	          <?php echo $n(2); ?><input type="text" name="title1" data-ys="title1" value="<?php echo esc_attr( $v['title1'] ); ?>" class="regular-text" placeholder="1行目（例：補助金を使えば、）"><br>
	          <?php echo $n(3); ?><input type="text" name="title2" data-ys="title2" value="<?php echo esc_attr( $v['title2'] ); ?>" style="width:11em" placeholder="2行目の強調">
	          <?php echo $n(4); ?><input type="text" name="title3" data-ys="title3" value="<?php echo esc_attr( $v['title3'] ); ?>" style="width:11em" placeholder="2行目のつづき">
	          <p class="description"><span class="ys-num">3</span> は大きめの太字になります。</p></td></tr>
	        <tr><th><?php echo $n(5); ?>本文</th><td><textarea name="text" data-ys="text" rows="3" class="large-text"><?php echo esc_textarea( $v['text'] ); ?></textarea></td></tr>
	        <tr><th><?php echo $n(6); ?>ボタン</th><td>
	          <input type="text" name="btn_label" data-ys="btn_label" value="<?php echo esc_attr( $v['btn_label'] ); ?>" class="regular-text" placeholder="ボタンの文字"><br>
	          <input type="text" name="btn_link" value="<?php echo esc_attr( $v['btn_link'] ); ?>" class="large-text" placeholder="リンク先">
	          <p class="description">上がボタンの文字、下が押したときの行き先です（いまはLINEの相談）。</p></td></tr>
	        <tr><th><?php echo $n(7); ?>補助の金額の一覧</th><td><textarea name="items" data-ys="items" rows="5" class="large-text"><?php echo esc_textarea( $v['items'] ); ?></textarea>
	          <p class="description">1行に1つ、「工事の名前｜金額」の形で書きます（例：窓・内窓リフォーム｜最大100万円）。</p></td></tr>
	      </table>
	      <div class="ys-pv">
	        <p class="ys-pv__ttl">イメージ（トップページの補助金のコーナー）</p>
	        <div class="ys-sub">
	          <div class="ys-sub__body">
	            <span class="ys-sub__tagwrap"><?php echo $n(1); ?><span class="ys-sub__tag" data-pv="tag"><?php echo esc_html( $v['tag'] ); ?></span></span>
	            <div class="ys-sub__title"><?php echo $n(2); ?><span data-pv="title1"><?php echo esc_html( $v['title1'] ); ?></span><br>
	              <?php echo $n(3); ?><b data-pv="title2"><?php echo esc_html( $v['title2'] ); ?></b><?php echo $n(4); ?><span data-pv="title3"><?php echo esc_html( $v['title3'] ); ?></span></div>
	            <p class="ys-sub__text"><?php echo $n(5); ?><span data-pv="text"><?php echo nl2br( esc_html( $v['text'] ) ); ?></span></p>
	            <span class="ys-sub__btnwrap"><?php echo $n(6); ?><span class="ys-sub__btn" data-pv="btn_label"><?php echo esc_html( $v['btn_label'] ); ?></span></span>
	          </div>
	          <div class="ys-sub__listwrap"><?php echo $n(7); ?>
	            <ul class="ys-sub__list" data-pv="items"><?php foreach ( ymkrf_subsidy_items( $v['items'] ) as $it ) : ?><li><span><?php echo esc_html( $it[0] ); ?></span><b><?php echo esc_html( $it[1] ); ?></b></li><?php endforeach; ?></ul>
	          </div>
	        </div>
	      </div>
	    </div>

	    <?php submit_button( '保存する' ); ?>
	  </form>
	</div>
	<style>
	  .ymkrf-subsidy__switch{display:flex;gap:14px;margin:18px 0 6px}
	  .ymkrf-subsidy__switch label{display:flex;align-items:center;gap:6px;padding:12px 20px;border:2px solid #dcdcde;border-radius:10px;background:#fff;cursor:pointer;font-size:14px}
	  .ymkrf-subsidy__switch label b{font-size:18px;letter-spacing:.04em}
	  .ymkrf-subsidy__switch .is-open:has(input:checked){border-color:#00a32a;background:#edfaef}
	  .ymkrf-subsidy__switch .is-open b{color:#00a32a}
	  .ymkrf-subsidy__switch .is-close:has(input:checked){border-color:#8c8f94;background:#f0f0f1}
	  .ymkrf-subsidy__switch .is-close b{color:#50575e}
	  /* ①②の見出しはオレンジの背景に白い文字（2026/12/04 ユーザー「わかりやすいように文字の背景をオレンジにして」） */
	  .ymkrf-subsidy h2{margin:32px 0 14px;padding:9px 14px;background:#fe3301;color:#fff;border-radius:6px;font-size:16px;line-height:1.5}
	  /* 番号の丸 */
	  .ys-num{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;margin:0 5px 0 0;border-radius:50%;
	    background:#2271b1;color:#fff;font-size:12px;font-weight:700;line-height:1;vertical-align:middle;flex:0 0 auto;font-style:normal;text-decoration:none}
	  .ys-form td .ys-num{margin-left:2px}
	  /* 入力欄とイメージを横に並べます（せまい画面では縦） */
	  .ys-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,460px);gap:24px;align-items:start}
	  @media (max-width:1280px){ .ys-row{grid-template-columns:1fr} }
	  .ys-form{margin-top:0}
	  .ys-pv{background:#f6f7f7;border:1px dashed #c3c4c7;border-radius:10px;padding:12px 14px 16px}
	  .ys-pv__ttl{margin:0 0 8px;font-size:12px;font-weight:700;color:#50575e}
	  .ys-pv .is-hot{outline:3px solid #f0b849;outline-offset:2px;border-radius:4px}
	  /* 帯のイメージ */
	  .ys-pv__page{background:#fff;border:1px solid #dcdcde;border-radius:6px;overflow:hidden}
	  .ys-bar{background:#fe3301;color:#fff;text-align:center;font-size:12px;font-weight:700;padding:8px 10px;line-height:1.7}
	  .ys-bar .ys-num{background:#fff;color:#fe3301}
	  .ys-bar__link{color:#ffe14d}
	  .ys-head{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;font-size:11px;color:#8c8f94}
	  .ys-head__logo{font-weight:700;color:#fe3301}
	  /* 補助金コーナーのイメージ */
	  .ys-sub{position:relative;overflow:hidden;background:linear-gradient(105deg,#fe3301 0%,#ff6a35 100%);color:#fff;border-radius:14px;padding:16px 16px 18px}
	  .ys-sub::before{content:"";position:absolute;inset:0;opacity:.14;pointer-events:none;background:repeating-linear-gradient(-72deg,#fff 0 6px,transparent 6px 34px)}
	  .ys-sub > *{position:relative}
	  .ys-sub .ys-num{background:#1d2327;color:#fff}
	  .ys-sub__tag{display:inline-block;background:#fff;color:#c42a00;font-size:11px;font-weight:900;padding:3px 10px;border-radius:999px}
	  .ys-sub__title{font-size:17px;font-weight:900;margin:10px 0 6px;line-height:1.5}
	  .ys-sub__title b{font-size:1.25em}
	  .ys-sub__text{font-size:12px;margin:0 0 10px;line-height:1.7}
	  .ys-sub__btn{display:inline-block;background:#fff;color:#c42a00;font-size:12px;font-weight:900;padding:7px 14px;border-radius:999px}
	  .ys-sub__listwrap{display:flex;align-items:flex-start;margin-top:12px}
	  .ys-sub__list{flex:1;display:grid;gap:6px;margin:0}
	  .ys-sub__list li{display:flex;justify-content:space-between;gap:8px;margin:0;background:rgba(255,255,255,.18);border:1.5px solid rgba(255,255,255,.35);border-radius:9px;padding:7px 10px;font-size:12px;font-weight:700}
	  .ys-sub__list b{font-size:15px;white-space:nowrap}
	</style>
	<script>
	jQuery(function($){
	  var $f = $('.ymkrf-subsidy form');
	  function esc(s){ return $('<div>').text(s).html(); }
	  function render(key){
	    var val = $f.find('[data-ys="' + key + '"]').val() || '';
	    var $p = $('.ys-pv [data-pv="' + key + '"]');
	    if ( key === 'items' ) {
	      var h = '';
	      val.split(/\r?\n/).forEach(function(line){
	        line = $.trim(line); if ( ! line ) return;
	        var p = line.split(/[｜|]/); h += '<li><span>' + esc($.trim(p[0])) + '</span><b>' + esc($.trim(p.slice(1).join('｜'))) + '</b></li>';
	      });
	      $p.html(h);
	    } else if ( key === 'text' ) {
	      $p.html(esc(val).replace(/\n/g, '<br>'));
	    } else {
	      $p.text(val);
	    }
	  }
	  $f.on('input', '[data-ys]', function(){ render($(this).data('ys')); });
	  /* 入力欄を選ぶと、イメージの同じ場所に黄色いわくが付きます */
	  $f.on('focus', '[data-ys]', function(){ $('.ys-pv [data-pv="' + $(this).data('ys') + '"]').addClass('is-hot'); });
	  $f.on('blur',  '[data-ys]', function(){ $('.ys-pv [data-pv]').removeClass('is-hot'); });
	});
	</script>
	<?php
}
