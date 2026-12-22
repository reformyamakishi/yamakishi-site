<?php
/**
 * お知らせ帯（全ページいちばん上の赤い帯）
 *
 * 2026/12/04 ユーザー「全ページいちばん上の帯の設定、他の事でも使用したいわ。ダッシュボードの補助金の上にその項目作って」
 *            「例えば、お正月イベント開催中！とか。もし補助金も同時開催だったら2段にして」
 *
 * 管理画面の左メニュー「お知らせ帯」（お知らせ と 補助金 のあいだ）で、帯を2本まで用意できます。
 * （はじめ3本 → ユーザー「3本もあったら目立たなくなるね」「2本までにします」で2本に）
 *   ・1本ずつ OPEN（出す）／CLOSE（出さない）
 *   ・帯の文、リンクの文字、リンク先
 * 2本とも OPEN のときは、上から順に2段に重ねて出します。
 *
 * 保存場所：オプション ymkrf_topbar（array( 'rows' => array( 2本 ) )）
 * まだ一度も保存していないときは、補助金の設定に入っていた帯の中身（と OPEN／CLOSE）を1本目に引きつぎます。
 * 表示：header.php → ymkrf_topbar_notice()
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'YMKRF_TOPBAR_MAX', 2 );

function ymkrf_topbar_blank() {
	return array( 'status' => 'close', 'text' => '', 'label' => 'くわしく見る', 'link' => '' );
}

/** 帯2本ぶんの中身 */
function ymkrf_topbar_rows() {
	$v    = get_option( 'ymkrf_topbar' );
	$rows = array();
	if ( is_array( $v ) && isset( $v['rows'] ) && is_array( $v['rows'] ) ) {
		$rows = $v['rows'];
	} else {
		/* はじめて：補助金の設定に入っていた帯を1本目に引きつぎます */
		$s = function_exists( 'ymkrf_subsidy_get' ) ? ymkrf_subsidy_get() : array();
		$rows[] = array(
			'status' => ( isset( $s['status'] ) && $s['status'] === 'open' ) ? 'open' : 'close',
			'text'   => isset( $s['bar_text'] ) ? $s['bar_text'] : '',
			'label'  => isset( $s['bar_label'] ) ? $s['bar_label'] : 'くわしく見る',
			'link'   => isset( $s['bar_link'] ) ? $s['bar_link'] : '',
		);
	}
	$out = array();
	for ( $i = 0; $i < YMKRF_TOPBAR_MAX; $i++ ) {
		$out[] = array_merge( ymkrf_topbar_blank(), isset( $rows[ $i ] ) && is_array( $rows[ $i ] ) ? $rows[ $i ] : array( 'label' => '' ) );
	}
	return $out;
}

/** いま出している帯（OPEN で、文が入っているもの） */
function ymkrf_topbar_open_rows() {
	return array_values( array_filter( ymkrf_topbar_rows(), function ( $r ) {
		return $r['status'] === 'open' && trim( $r['text'] ) !== '';
	} ) );
}

function ymkrf_topbar_url( $u ) {
	$u = trim( (string) $u );
	if ( $u === '' ) return '';
	if ( $u[0] === '/' || $u[0] === '#' ) return home_url( $u[0] === '#' ? '/' . $u : $u );
	return $u;
}

/**
 * 帯の色（何本目の帯か で決まります）
 * 2026/12/04 ユーザー「2本目は薄い黄色（#FFFF99）、3本目は（#99FFFF）にしてみて」
 * 明るい色の帯は、白い文字だと読めないので、文字はこげ茶・リンクは赤にしています。
 */
function ymkrf_topbar_colors() {
	return array(
		0 => array( 'bg' => '',        'fg' => '',        'link' => '',        'line' => 'rgba(255,255,255,.4)' ), /* 1本目：いつもの赤（CSSのまま） */
		1 => array( 'bg' => '#FFFF99', 'fg' => '#2b2320', 'link' => '#d62a00', 'line' => 'rgba(0,0,0,.08)' ),
		2 => array( 'bg' => '#99FFFF', 'fg' => '#2b2320', 'link' => '#d62a00', 'line' => 'rgba(0,0,0,.08)' ),
	);
}

/** 全ページいちばん上の帯。OPEN の帯を上から順に出します（2本とも OPEN なら2段） */
function ymkrf_topbar_notice() {
	$cols  = ymkrf_topbar_colors();
	$first = true;
	foreach ( ymkrf_topbar_rows() as $slot => $r ) {
		if ( $r['status'] !== 'open' || trim( $r['text'] ) === '' ) continue;
		$c  = isset( $cols[ $slot ] ) ? $cols[ $slot ] : $cols[0];
		$st = array();
		if ( $c['bg'] !== '' ) { $st[] = 'background:' . $c['bg']; $st[] = 'color:' . $c['fg']; }
		/* 2段目からは、上の帯とのあいだに細い線を入れて区切ります */
		if ( ! $first ) $st[] = 'border-top:1px solid ' . $c['line'];
		echo '<div class="p-notice p-notice--' . ( $slot + 1 ) . '"' . ( $st ? ' style="' . esc_attr( implode( ';', $st ) ) . '"' : '' ) . '>' . esc_html( $r['text'] );
		$link = ymkrf_topbar_url( $r['link'] );
		if ( $link !== '' && trim( $r['label'] ) !== '' ) {
			echo "\n  " . '<a href="' . esc_url( $link ) . '"' . ( $c['link'] !== '' ? ' style="color:' . esc_attr( $c['link'] ) . '"' : '' ) . '>' . esc_html( $r['label'] ) . '</a>';
		}
		echo '</div>' . "\n";
		$first = false;
	}
}

/* ============================================================
   管理画面（左メニュー「お知らせ帯」。補助金のすぐ上）
   ============================================================ */
/* 2026/12/22 ユーザー「お知らせ帯や補助金も設定の下にして」「設定の部類になると思う」
   → 左メニューの「設定」の中（来店予約の特典のつぎ）に移しました */
add_action( 'admin_menu', function () {
	add_submenu_page( 'options-general.php', 'お知らせ帯（全ページいちばん上）', 'お知らせ帯', 'edit_others_posts', 'ymkrf-topbar',
		'ymkrf_topbar_admin_page' );
}, 20 );

/* メニューの名前の横に OPEN（本数）／CLOSE を小さく出します */
add_action( 'admin_menu', function () {
	global $submenu;
	if ( empty( $submenu['options-general.php'] ) ) return;
	foreach ( $submenu['options-general.php'] as $k => $m ) {
		if ( isset( $m[2] ) && $m[2] === 'ymkrf-topbar' ) {
			$cnt = count( ymkrf_topbar_open_rows() );
			$submenu['options-general.php'][ $k ][0] = 'お知らせ帯 <span style="display:inline-block;margin-left:4px;padding:0 6px;border-radius:9px;font-size:10px;line-height:17px;font-weight:700;'
				. ( $cnt ? 'background:#00a32a;color:#fff' : 'background:#8c8f94;color:#fff' ) . '">' . ( $cnt ? 'OPEN' . ( $cnt > 1 ? ' ' . $cnt : '' ) : 'CLOSE' ) . '</span>';
		}
	}
}, 99 );

/* 保存 */
add_action( 'admin_init', function () {
	if ( empty( $_POST['ymkrf_topbar_save'] ) ) return;
	if ( ! current_user_can( 'edit_others_posts' ) ) return;
	check_admin_referer( 'ymkrf_topbar_save', 'ymkrf_topbar_nonce' );
	$in   = wp_unslash( $_POST );
	$rows = array();
	for ( $i = 0; $i < YMKRF_TOPBAR_MAX; $i++ ) {
		$r = isset( $in['rows'][ $i ] ) && is_array( $in['rows'][ $i ] ) ? $in['rows'][ $i ] : array();
		$u = isset( $r['link'] ) ? trim( (string) $r['link'] ) : '';
		$rows[] = array(
			'status' => ( isset( $r['status'] ) && $r['status'] === 'open' ) ? 'open' : 'close',
			'text'   => isset( $r['text'] ) ? sanitize_text_field( $r['text'] ) : '',
			'label'  => isset( $r['label'] ) ? sanitize_text_field( $r['label'] ) : '',
			'link'   => ( $u !== '' && ( $u[0] === '/' || $u[0] === '#' ) ) ? sanitize_text_field( $u ) : esc_url_raw( $u ),
		);
	}
	update_option( 'ymkrf_topbar', array( 'rows' => $rows ), false );
	wp_safe_redirect( admin_url( 'options-general.php?page=ymkrf-topbar&saved=1' ) );
	exit;
} );

function ymkrf_topbar_admin_page() {
	$rows = ymkrf_topbar_rows();
	$cnt  = count( ymkrf_topbar_open_rows() );
	?>
	<div class="wrap ymkrf-topbar">
	  <h1>お知らせ帯（全ページいちばん上の赤い帯）</h1>
	  <?php if ( ! empty( $_GET['saved'] ) ) : ?>
	    <div class="notice notice-success is-dismissible"><p>保存しました。いまページに出している帯は <b><?php echo $cnt ? $cnt . '本（OPEN）' : '0本（ぜんぶ CLOSE）'; ?></b> です。</p></div>
	  <?php endif; ?>
	  <p>全ページのいちばん上（ロゴやメニューのさらに上）に出る、細い赤い帯です。補助金・お正月イベント・休業日のお知らせなどに使えます。<br>
	     帯は <b>2本</b> まで用意できて、1本ずつ <b>OPEN</b>（出す）／<b>CLOSE</b>（出さない）を選べます。2本とも OPEN にすると、上から順に <b>2段</b> に重ねて出ます。<br>
	     いちばん伝えたいもの（補助金など）は赤の1本目に、ほかのお知らせはうすい黄色の2本目に入れるのがおすすめです。中身は CLOSE にしても消えずに残ります。<br>
	     右の「イメージ」は、文字を打つとすぐ変わります（保存するまでページには出ません）。</p>

	  <form method="post">
	    <?php wp_nonce_field( 'ymkrf_topbar_save', 'ymkrf_topbar_nonce' ); ?>
	    <input type="hidden" name="ymkrf_topbar_save" value="1">

	    <div class="ys-row">
	      <div class="ys-form-col">
	      <?php foreach ( $rows as $i => $r ) :
	        $no = $i + 1; $open = ( $r['status'] === 'open' ); $nm = 'rows[' . $i . ']'; ?>
	        <div class="ys-box" data-row="<?php echo $i; ?>">
	          <h2><span class="ys-num ys-num--w"><?php echo $no; ?></span><?php echo $no; ?>本目の帯<?php echo array( '（赤）', '（うすい黄色）', '（水色）' )[ $i ] ?? ''; ?></h2>
	          <div class="ys-switch">
	            <label class="is-open"><input type="radio" name="<?php echo $nm; ?>[status]" value="open" <?php checked( $open ); ?>> <b>OPEN</b>（出す）</label>
	            <label class="is-close"><input type="radio" name="<?php echo $nm; ?>[status]" value="close" <?php checked( ! $open ); ?>> <b>CLOSE</b>（出さない）</label>
	          </div>
	          <table class="form-table ys-form">
	            <tr><th>帯の文</th><td><input type="text" name="<?php echo $nm; ?>[text]" data-f="text" value="<?php echo esc_attr( $r['text'] ); ?>" class="large-text"
	              placeholder="<?php echo esc_attr( $no === 1 ? '例：住宅省エネ2026キャンペーン 受付中／窓リフォーム 最大100万円' : ( $no === 2 ? '例：お正月イベント開催中！' : '例：年末年始は12/29〜1/3お休みします' ) ); ?>"></td></tr>
	            <tr><th>リンクの文字</th><td><input type="text" name="<?php echo $nm; ?>[label]" data-f="label" value="<?php echo esc_attr( $r['label'] ); ?>" class="regular-text" placeholder="例：くわしく見る">
	              <p class="description">空にするとリンクは出ません。</p></td></tr>
	            <tr><th>リンク先</th><td><input type="text" name="<?php echo $nm; ?>[link]" value="<?php echo esc_attr( $r['link'] ); ?>" class="large-text">
	              <p class="description">サイトの中なら「/」から書けます。例：「/#subsidy」＝トップページの補助金のコーナー（補助金が OPEN のときだけあります）、「/news/」＝お知らせの一覧。ほかのページは https:// から。</p></td></tr>
	          </table>
	        </div>
	      <?php endforeach; ?>
	      </div>

	      <div class="ys-pv">
	        <p class="ys-pv__ttl">イメージ（全ページのいちばん上）</p>
	        <div class="ys-pv__page">
	          <?php foreach ( $rows as $i => $r ) : ?>
	            <div class="ys-bar" data-pvrow="<?php echo $i; ?>"><span class="ys-num"><?php echo $i + 1; ?></span><span data-pv="text"><?php echo esc_html( $r['text'] ); ?></span>
	              <u class="ys-bar__link" data-pv="label"><?php echo esc_html( $r['label'] ); ?></u></div>
	          <?php endforeach; ?>
	          <div class="ys-bar ys-bar--none">いまは出している帯がありません（ぜんぶ CLOSE）</div>
	          <div class="ys-head"><span class="ys-head__logo">リフォームヤマキシ</span><span class="ys-head__nav">商品・価格　施工事例　お客様の声 …</span></div>
	        </div>
	        <p class="description" style="margin-top:8px">OPEN にした帯だけが、上から順に出ます。</p>
	      </div>
	    </div>

	    <?php submit_button( '保存する' ); ?>
	  </form>
	</div>
	<style>
	  .ys-box{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:0 16px 6px;margin:0 0 18px;overflow:hidden}
	  .ys-box h2{margin:0 -16px 12px;padding:9px 14px;background:#fe3301;color:#fff;font-size:15px;line-height:1.5;display:flex;align-items:center}
	  .ys-switch{display:flex;gap:12px;margin:4px 0 0}
	  .ys-switch label{display:flex;align-items:center;gap:6px;padding:8px 16px;border:2px solid #dcdcde;border-radius:10px;background:#fff;cursor:pointer;font-size:13px}
	  .ys-switch label b{font-size:16px;letter-spacing:.04em}
	  .ys-switch .is-open:has(input:checked){border-color:#00a32a;background:#edfaef}
	  .ys-switch .is-open b{color:#00a32a}
	  .ys-switch .is-close:has(input:checked){border-color:#8c8f94;background:#f0f0f1}
	  .ys-switch .is-close b{color:#50575e}
	  .ys-num{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;margin:0 6px 0 0;border-radius:50%;
	    background:#2271b1;color:#fff;font-size:12px;font-weight:700;line-height:1;vertical-align:middle;flex:0 0 auto}
	  .ys-num--w{background:#fff;color:#fe3301}
	  .ys-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,460px);gap:24px;align-items:start}
	  @media (max-width:1280px){ .ys-row{grid-template-columns:1fr} }
	  .ys-form{margin-top:0}
	  .ys-form th{width:120px}
	  .ys-pv{background:#f6f7f7;border:1px dashed #c3c4c7;border-radius:10px;padding:12px 14px 16px}
	  .ys-pv__ttl{margin:0 0 8px;font-size:12px;font-weight:700;color:#50575e}
	  .ys-pv .is-hot{outline:3px solid #f0b849;outline-offset:2px;border-radius:4px}
	  .ys-pv__page{background:#fff;border:1px solid #dcdcde;border-radius:6px;overflow:hidden}
	  .ys-bar{background:#fe3301;color:#fff;text-align:center;font-size:12px;font-weight:700;padding:8px 10px;line-height:1.7}
	  .ys-bar + .ys-bar{border-top:1px solid rgba(255,255,255,.4)}
	  .ys-bar .ys-num{background:#fff;color:#fe3301}
	  .ys-bar__link{color:#ffe14d;margin-left:4px}
	  /* 2本目・3本目の色（ページと同じ） */
	  .ys-bar[data-pvrow="1"]{background:#FFFF99;color:#2b2320}
	  .ys-bar[data-pvrow="2"]{background:#99FFFF;color:#2b2320}
	  .ys-bar[data-pvrow="1"] .ys-bar__link,.ys-bar[data-pvrow="2"] .ys-bar__link{color:#d62a00}
	  .ys-bar[data-pvrow="1"] .ys-num,.ys-bar[data-pvrow="2"] .ys-num{background:#2b2320;color:#fff}
	  .ys-bar[data-pvrow="1"],.ys-bar[data-pvrow="2"]{border-top-color:rgba(0,0,0,.08)}
	  .ys-box[data-row="1"] h2{background:#FFFF99;color:#2b2320}
	  .ys-box[data-row="2"] h2{background:#99FFFF;color:#2b2320}
	  .ys-box[data-row="1"] h2 .ys-num--w,.ys-box[data-row="2"] h2 .ys-num--w{background:#2b2320;color:#fff}
	  .ys-bar--none{background:#f0f0f1;color:#8c8f94;font-weight:400}
	  .ys-bar.is-off{display:none}
	  .ys-head{display:flex;justify-content:space-between;align-items:center;padding:10px 12px;font-size:11px;color:#8c8f94}
	  .ys-head__logo{font-weight:700;color:#fe3301}
	</style>
	<script>
	jQuery(function($){
	  var $f = $('.ymkrf-topbar form');
	  function refresh(){
	    var shown = 0;
	    $f.find('.ys-box').each(function(){
	      var i = $(this).data('row');
	      var open = $(this).find('input[type=radio][value=open]').is(':checked');
	      var text = $.trim($(this).find('[data-f=text]').val());
	      var $b = $('.ys-pv [data-pvrow="' + i + '"]');
	      $b.toggleClass('is-off', ! ( open && text ));
	      if ( open && text ) shown++;
	    });
	    $('.ys-bar--none').toggleClass('is-off', shown > 0);
	  }
	  $f.on('input', '[data-f]', function(){
	    var i = $(this).closest('.ys-box').data('row');
	    $('.ys-pv [data-pvrow="' + i + '"] [data-pv="' + $(this).data('f') + '"]').text($(this).val());
	    refresh();
	  });
	  $f.on('change', 'input[type=radio]', refresh);
	  $f.on('focus', '[data-f]', function(){
	    var i = $(this).closest('.ys-box').data('row');
	    $('.ys-pv [data-pvrow="' + i + '"]').addClass('is-hot');
	  });
	  $f.on('blur', '[data-f]', function(){ $('.ys-pv .is-hot').removeClass('is-hot'); });
	  refresh();
	});
	</script>
	<?php
}
