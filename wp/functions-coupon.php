<?php
/**
 * 来店予約の特典（ヤマキシお買物券）の金額
 *
 * 2026/12/22 ユーザー「来店予約でお買物券500円ですが、たまに年に1回、1000円になるときがあります。
 *   ダッシュボードでそれ自動で変えられるようにしてくれない？」
 *
 * ・ダッシュボード「設定 → 来店予約の特典」で、
 *     いつもの金額（500円）／とくべつ期間の金額（1,000円）／とくべつ期間（はじめの日〜おわりの日）
 *   を入れておくと、期間に入った日から自動で金額が変わり、おわりの日のつぎの日に自動でもどります。
 * ・サイトの「500円」と書いていたところは、ymkrf_coupon_fmt() で出しています（トップ・来店予約・各ページのボタンなど）。
 * ・来店予約ページの券の写真は、1,000円のときは500円券を2枚重ねて出します（ymkrf_coupon_count()）。
 * ・お問い合わせフォームや固定ページの本文では [ymkrf_coupon] と書くと、そのときの金額（例：1,000）が出ます。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** 設定（いつもの金額・とくべつ期間の金額・期間） */
function ymkrf_coupon_opts() {
	$o = get_option( 'ymkrf_coupon', array() );
	if ( ! is_array( $o ) ) $o = array();
	return array(
		'base' => isset( $o['base'] ) && (int) $o['base'] > 0 ? (int) $o['base'] : 500,
		'camp' => isset( $o['camp'] ) ? (int) $o['camp'] : 1000,
		'from' => isset( $o['from'] ) ? (string) $o['from'] : '',
		'to'   => isset( $o['to'] )   ? (string) $o['to']   : '',
	);
}

/** いま、とくべつ期間か（日付はサイトの時刻＝日本時間で見ます） */
function ymkrf_coupon_in_camp( $o = null ) {
	$o = $o ?: ymkrf_coupon_opts();
	if ( $o['camp'] <= 0 || $o['from'] === '' || $o['to'] === '' ) return false;
	$today = wp_date( 'Y-m-d' );
	return $today >= $o['from'] && $today <= $o['to'];
}

/** いまの金額（円・数字） */
function ymkrf_coupon_yen() {
	$o = ymkrf_coupon_opts();
	return ymkrf_coupon_in_camp( $o ) ? $o['camp'] : $o['base'];
}

/** いまの金額（「1,000」のようにカンマつき） */
function ymkrf_coupon_fmt() {
	return number_format( ymkrf_coupon_yen() );
}

/** 来店予約ページの券の写真を何枚重ねるか（500円券の枚数。1〜4枚） */
function ymkrf_coupon_count() {
	return max( 1, min( 4, (int) floor( ymkrf_coupon_yen() / 500 ) ) );
}

/* フォームや本文で使える [ymkrf_coupon] */
add_shortcode( 'ymkrf_coupon', function () {
	return esc_html( ymkrf_coupon_fmt() );
} );
/* お問い合わせフォーム（Contact Form 7）の文の中でも [ymkrf_coupon] が効くように */
add_filter( 'wpcf7_form_elements', function ( $html ) {
	return str_replace( '[ymkrf_coupon]', esc_html( ymkrf_coupon_fmt() ), $html );
} );


/* ------------------------------------------------------------
   設定画面：設定 → 来店予約の特典
   ------------------------------------------------------------ */
add_action( 'admin_menu', function () {
	add_options_page( '来店予約の特典', '来店予約の特典', 'manage_options', 'ymkrf-coupon', 'ymkrf_coupon_page' );
} );

add_action( 'admin_post_ymkrf_coupon_save', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( '権限がありません' );
	check_admin_referer( 'ymkrf_coupon_save' );
	$num  = function ( $k ) { return isset( $_POST[ $k ] ) ? (int) preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST[ $k ] ) ) : 0; };
	$date = function ( $k ) {
		$v = isset( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : '';
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
	};
	$o = array(
		'base' => $num( 'base' ) ?: 500,
		'camp' => $num( 'camp' ),
		'from' => $date( 'from' ),
		'to'   => $date( 'to' ),
	);
	/* はじめの日とおわりの日が逆なら入れかえます */
	if ( $o['from'] !== '' && $o['to'] !== '' && $o['from'] > $o['to'] ) {
		$t = $o['from']; $o['from'] = $o['to']; $o['to'] = $t;
	}
	update_option( 'ymkrf_coupon', $o, false );
	wp_safe_redirect( admin_url( 'options-general.php?page=ymkrf-coupon&saved=1' ) );
	exit;
} );

function ymkrf_coupon_page() {
	$o   = ymkrf_coupon_opts();
	$now = ymkrf_coupon_in_camp( $o );
	?>
	<div class="wrap ymkrf-coupon">
		<h1>来店予約の特典（ヤマキシお買物券）</h1>
		<?php if ( isset( $_GET['saved'] ) ) : ?><div class="notice notice-success"><p>保存しました。</p></div><?php endif; ?>

		<p class="ymkrf-coupon__now<?php echo $now ? ' is-camp' : ''; ?>">
			いまサイトに出ている金額：<b><?php echo esc_html( number_format( $now ? $o['camp'] : $o['base'] ) ); ?>円</b>
			<?php echo $now ? '（とくべつ期間中）' : '（いつもの金額）'; ?>
		</p>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ymkrf_coupon_save">
			<?php wp_nonce_field( 'ymkrf_coupon_save' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ymkrf-cp-base">いつもの金額</label></th>
					<td><input type="text" id="ymkrf-cp-base" name="base" value="<?php echo esc_attr( number_format( $o['base'] ) ); ?>" class="small-text" inputmode="numeric" style="width:90px"> 円
						<p class="description">ふだんサイトに出す金額です。</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="ymkrf-cp-camp">とくべつ期間の金額</label></th>
					<td><input type="text" id="ymkrf-cp-camp" name="camp" value="<?php echo esc_attr( $o['camp'] ? number_format( $o['camp'] ) : '' ); ?>" class="small-text" inputmode="numeric" style="width:90px"> 円</td>
				</tr>
				<tr>
					<th scope="row">とくべつ期間</th>
					<td>
						<input type="date" name="from" value="<?php echo esc_attr( $o['from'] ); ?>"> から
						<input type="date" name="to" value="<?php echo esc_attr( $o['to'] ); ?>"> まで
						<p class="description">
							はじめの日の0時に自動で「とくべつ期間の金額」に変わり、おわりの日のつぎの日の0時に自動で「いつもの金額」にもどります。<br>
							期間を空にすると、いつもの金額のままです。
						</p>
					</td>
				</tr>
			</table>
			<?php submit_button( '保存する' ); ?>
		</form>

		<h2>金額が出るところ</h2>
		<ul class="ymkrf-coupon__list">
			<li>トップページ（来店予約のボタン・特典の文）</li>
			<li>ネット来店予約のページ（見出し・説明・券の写真。1,000円のときは500円券を2枚重ねて出します）</li>
			<li>各ページの「ショールーム来店予約」ボタンの「初回特典○円ヤマキシお買物券」</li>
			<li>来店予約ページの題名（検索結果に出る名前）</li>
		</ul>
		<p class="description">お問い合わせフォームや固定ページの本文に <code>[ymkrf_coupon]</code> と書くと、そのときの金額（例：1,000）が出ます。</p>
	</div>
	<style>
	.ymkrf-coupon__now{display:inline-block;background:#fff;border:1px solid #c3c4c7;border-left:4px solid #72aee6;padding:10px 16px;font-size:14px}
	.ymkrf-coupon__now.is-camp{border-left-color:#fe3301}
	.ymkrf-coupon__now b{font-size:18px}
	.ymkrf-coupon__list{list-style:disc;padding-left:20px}
	</style>
	<?php
}
