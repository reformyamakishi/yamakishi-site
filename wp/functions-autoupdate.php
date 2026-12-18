<?php
/**
 * functions-autoupdate.php ─ 自動更新と、崩れていないかの点検
 * 置き場所： wp-content/themes/ymkrf/inc/functions-autoupdate.php
 *
 * （2026/12/17 ユーザー「自動更新して、もし崩れたらすぐ警告でメールに知らせてほしい。メールの宛先は reform@yamakishi.co.jp」
 *   「でも崩れたら更新止めて一旦戻してほしい」）
 *
 * ■ 自動で更新するもの
 *   ・WordPress本体の小さな更新（7.2.0 → 7.2.1 など。直しだけ）
 *   ・プラグイン
 *     → プラグインの更新でサイトが止まった（エラーになった）ときは、WordPressが自動で前の版にもどします
 *       （WordPress 6.6 からのしくみ。もどしたときはメールが来ます）
 *   ・WordPress本体の大きな更新（7.2 → 7.3 など）は、自動にしません
 *     → 本体は自動でもどせないため。新しい版が出たらメールで知らせるので、ローカルで試してから更新します
 *
 * ■ 点検
 *   自動更新のあとと、毎日1回、主なページ（トップ・商品・施工事例・お客様の声・コラムなど）を開いて
 *   ・開けるか（200）
 *   ・「Fatal error」などのエラーの文字が出ていないか
 *   ・ページの最後（フッター）まで出ているか
 *   を確かめます。おかしいときは：
 *   ① 自動更新を止める（それ以上こわれないように）
 *   ② 宛先にメール（何が更新されたか・どのページがおかしいか・どうすればよいか）
 *   ③ ダッシュボードの上に赤い知らせ
 *
 * ■ 画面：ダッシュボード → 設定 → 自動更新と点検
 *   宛先の変更／いま点検する／テストメールを送る／自動更新を再開する
 *
 * ★ローカル（XAMPP）ではメールは送れません。本番サーバーで動きます。
 *   メールが迷惑メールに入る・届かないときは、本番で「WP Mail SMTP」などのプラグインで送信の設定をします。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** 知らせる宛先（設定画面で変えられます） */
function ymkrf_au_to() {
	$to = trim( (string) get_option( 'ymkrf_au_to', 'reform@yamakishi.co.jp' ) );
	return is_email( $to ) ? $to : get_option( 'admin_email' );
}

/** 点検で止めているか */
function ymkrf_au_stopped() {
	return get_option( 'ymkrf_au_stopped' ) ? true : false;
}

/* ============================================================
   1. 自動更新の設定
   ============================================================ */
add_filter( 'automatic_updater_disabled', function ( $off ) {
	return ymkrf_au_stopped() ? true : $off;   /* 点検でおかしかったら、すべて止める */
}, 99 );
add_filter( 'allow_minor_auto_core_updates', '__return_true' );
add_filter( 'allow_major_auto_core_updates', '__return_false' );   /* 本体の大きな更新は自動にしない（自動でもどせないため） */
add_filter( 'auto_update_plugin', function ( $on ) { return ymkrf_au_stopped() ? false : true; }, 99 );
add_filter( 'auto_update_theme',  function ( $on ) { return ymkrf_au_stopped() ? false : true; }, 99 );   /* 標準テーマだけ。ヤマキシのテーマは外から更新が来ない */
add_filter( 'auto_update_translation', '__return_true' );

/* WordPressからのお知らせメール（更新した・失敗した・もどした・エラーで止まった）も、同じ宛先へ */
add_filter( 'auto_core_update_email', function ( $email ) { $email['to'] = ymkrf_au_to(); return $email; } );
add_filter( 'auto_plugin_theme_update_email', function ( $email ) { $email['to'] = ymkrf_au_to(); return $email; } );
add_filter( 'automatic_updates_debug_email', function ( $email ) { $email['to'] = ymkrf_au_to(); return $email; } );
add_filter( 'recovery_mode_email', function ( $email ) { $email['to'] = ymkrf_au_to(); return $email; } );
/* 本体の大きな新しい版が出たときの「お知らせ」も送る */
add_filter( 'send_core_update_notification_email', '__return_true' );

/* ============================================================
   2. 点検
   ============================================================ */

/** 点検するページ（名前 => URL） */
function ymkrf_au_pages() {
	$p = array( 'トップ' => home_url( '/' ) );
	$p['商品・価格一覧'] = home_url( '/products/' );
	$t = get_term_by( 'slug', 'kitchen', 'ymkrf_product_cat' );
	if ( $t && ! is_wp_error( $t ) ) $p['商品一覧（キッチン）'] = get_term_link( $t );
	foreach ( array( 'ymkrf_product' => '商品ページ', 'ymkrf_works' => '施工事例', 'ymkrf_voice' => 'お客様の声', 'ymkrf_column' => 'コラム' ) as $pt => $nm ) {
		if ( ! post_type_exists( $pt ) ) continue;
		$a = get_post_type_archive_link( $pt );
		if ( $a && $pt !== 'ymkrf_product' ) $p[ $nm . '（一覧）' ] = $a;
		$one = get_posts( array( 'post_type' => $pt, 'post_status' => 'publish', 'posts_per_page' => 1, 'fields' => 'ids' ) );
		if ( $one ) $p[ $nm . '（1件）' ] = get_permalink( $one[0] );
	}
	return $p;
}

/**
 * 点検する。array( 'ok' => bool, 'rows' => array( array( 名前, URL, ok, ひとこと ) ) )
 */
function ymkrf_au_check() {
	$rows = array();
	$ok   = true;
	foreach ( ymkrf_au_pages() as $nm => $url ) {
		$url = add_query_arg( 'ymkrf_check', time(), $url );   /* キャッシュを通さず、いまの状態を見る */
		$r   = wp_remote_get( $url, array( 'timeout' => 25, 'redirection' => 3, 'sslverify' => false,
		                                   'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
		if ( is_wp_error( $r ) ) {
			$rows[] = array( $nm, $url, false, '開けませんでした（' . $r->get_error_message() . '）' );
			$ok = false;
			continue;
		}
		$code = (int) wp_remote_retrieve_response_code( $r );
		$body = (string) wp_remote_retrieve_body( $r );
		$why  = '';
		if ( $code !== 200 )                                                         $why = 'ページの返事が ' . $code . '（ふつうは200）';
		elseif ( preg_match( '/Fatal error|Parse error|critical error|重大なエラー|致命的なエラー/u', $body ) ) $why = 'エラーの文字が出ています';
		elseif ( preg_match( '/<b>(Warning|Notice|Deprecated)<\/b>/u', $body ) )   $why = '警告の文字が出ています';
		elseif ( strpos( $body, 'p-footer' ) === false || stripos( $body, '</html>' ) === false ) $why = 'ページが途中で切れています（フッターまで出ていない）';
		$rows[] = array( $nm, $url, $why === '', $why === '' ? 'OK' : $why );
		if ( $why !== '' ) $ok = false;
	}
	$res = array( 'ok' => $ok, 'rows' => $rows, 'time' => current_time( 'mysql' ) );
	update_option( 'ymkrf_au_last', $res, false );
	return $res;
}

/** 点検して、おかしければ止めて知らせる。$why は「自動更新のあと」「毎日の点検」など */
function ymkrf_au_check_and_alert( $why, $updated = array() ) {
	$res = ymkrf_au_check();
	if ( $res['ok'] ) return $res;

	$first = ! ymkrf_au_stopped();
	update_option( 'ymkrf_au_stopped', current_time( 'mysql' ), false );

	/* 止めたままのときは、毎日の点検で何度も送らない（止めた日と、自動更新のあとだけ送る） */
	if ( ! $first && $why === '毎日の点検' ) return $res;

	$site = get_bloginfo( 'name' );
	$sub  = '【至急】' . $site . '：ホームページの表示がおかしくなっています（' . $why . '）';
	$b    = array();
	$b[]  = $site . '（' . home_url( '/' ) . '）の点検で、表示がおかしいページが見つかりました。';
	$b[]  = 'これ以上こわれないように、自動更新を止めました。';
	$b[]  = '';
	if ( $updated ) {
		$b[] = '■ 直前に自動で更新されたもの';
		foreach ( $updated as $u ) $b[] = '・' . $u;
		$b[] = '';
	}
	$b[] = '■ おかしいページ';
	foreach ( $res['rows'] as $r ) if ( ! $r[2] ) $b[] = '・' . $r[0] . '：' . $r[3] . "\n  " . remove_query_arg( 'ymkrf_check', $r[1] );
	$b[] = '';
	$b[] = '■ どうすればよいか';
	$b[] = '1. 上のページを開いて、本当に崩れているか見てください。';
	$b[] = '2. 崩れているときは、サーバーのバックアップから、更新の前の日の状態にもどしてください';
	$b[] = '   （プラグインのせいで止まったときは、WordPressが自動で前の版にもどしています。別のメールが届きます）。';
	$b[] = '3. 直ったら、ダッシュボード → 設定 → 自動更新と点検 で「自動更新を再開する」を押してください。';
	$b[] = '';
	$b[] = '点検の画面：' . admin_url( 'options-general.php?page=ymkrf-autoupdate' );
	$b[] = '点検した時刻：' . $res['time'];
	wp_mail( ymkrf_au_to(), $sub, implode( "\n", $b ) );
	return $res;
}

/* 自動更新が終わったら、2分後に点検（ページの作り直しが落ち着いてから） */
add_action( 'automatic_updates_complete', function ( $results ) {
	$names = array();
	foreach ( (array) $results as $type => $items ) {
		foreach ( (array) $items as $it ) {
			if ( empty( $it->result ) || is_wp_error( $it->result ) ) continue;
			$nm = isset( $it->name ) ? $it->name : $type;
			if ( isset( $it->item->new_version ) ) $nm .= ' ' . $it->item->new_version;
			elseif ( isset( $it->item->version ) ) $nm .= ' ' . $it->item->version;
			$names[] = wp_strip_all_tags( (string) $nm );
		}
	}
	if ( ! $names ) return;
	update_option( 'ymkrf_au_updated', $names, false );
	wp_schedule_single_event( time() + 120, 'ymkrf_au_after_update' );
} );
add_action( 'ymkrf_au_after_update', function () {
	ymkrf_au_check_and_alert( '自動更新のあと', (array) get_option( 'ymkrf_au_updated', array() ) );
} );

/* 毎日1回の点検 */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ymkrf_au_daily' ) ) wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'ymkrf_au_daily' );
} );
add_action( 'ymkrf_au_daily', function () {
	ymkrf_au_check_and_alert( '毎日の点検' );
} );

/* ============================================================
   3. 止めているときの知らせ（ダッシュボードの上）
   ============================================================ */
add_action( 'admin_notices', function () {
	if ( ! ymkrf_au_stopped() || ! current_user_can( 'manage_options' ) ) return;
	echo '<div class="notice notice-error"><p><b>点検で表示がおかしいページが見つかったため、自動更新を止めています</b>（'
	   . esc_html( (string) get_option( 'ymkrf_au_stopped' ) ) . '）。 '
	   . '<a href="' . esc_url( admin_url( 'options-general.php?page=ymkrf-autoupdate' ) ) . '">点検の画面を開く</a></p></div>';
} );

/* ============================================================
   4. 設定画面：設定 → 自動更新と点検
   ============================================================ */
add_action( 'admin_menu', function () {
	add_options_page( '自動更新と点検', '自動更新と点検', 'manage_options', 'ymkrf-autoupdate', 'ymkrf_au_page' );
} );

add_action( 'admin_post_ymkrf_au', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_die( 'けんげんがありません' );
	check_admin_referer( 'ymkrf_au' );
	$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$msg = '';
	if ( $do === 'save' ) {
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		if ( is_email( $to ) ) { update_option( 'ymkrf_au_to', $to, false ); $msg = 'saved'; } else { $msg = 'bademail'; }
	} elseif ( $do === 'check' ) {
		$r = ymkrf_au_check();   /* 画面から押したときは、止めたりメールしたりしない（見るだけ） */
		$msg = $r['ok'] ? 'checkok' : 'checkng';
	} elseif ( $do === 'test' ) {
		$sent = wp_mail( ymkrf_au_to(), '【テスト】' . get_bloginfo( 'name' ) . '：自動更新と点検のお知らせ', "これはテストのメールです。\n点検でおかしいページが見つかったときは、この宛先に知らせます。\n" . home_url( '/' ) );
		$msg = $sent ? 'testok' : 'testng';
	} elseif ( $do === 'resume' ) {
		delete_option( 'ymkrf_au_stopped' );
		$msg = 'resumed';
	}
	wp_safe_redirect( add_query_arg( 'msg', $msg, admin_url( 'options-general.php?page=ymkrf-autoupdate' ) ) );
	exit;
} );

function ymkrf_au_page() {
	$last = get_option( 'ymkrf_au_last' );
	$msgs = array(
		'saved'    => array( 'success', '宛先を保存しました。' ),
		'bademail' => array( 'error', 'メールアドレスの形が正しくありません。' ),
		'checkok'  => array( 'success', '点検しました。すべてOKです。' ),
		'checkng'  => array( 'error', '点検しました。おかしいページがあります（下の表）。画面から押した点検では、自動更新は止めず、メールも送りません。' ),
		'testok'   => array( 'success', 'テストメールを送りました。届いたか確かめてください（迷惑メールのフォルダも）。' ),
		'testng'   => array( 'error', 'メールを送れませんでした。ローカル（XAMPP）では送れません。本番で届かないときは、送信の設定（WP Mail SMTP など）が必要です。' ),
		'resumed'  => array( 'success', '自動更新を再開しました。' ),
	);
	$m = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
	$form = function ( $do, $label, $cls = 'button' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin:0 8px 8px 0">';
		wp_nonce_field( 'ymkrf_au' );
		echo '<input type="hidden" name="action" value="ymkrf_au"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		echo '<button class="' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</button></form>';
	};
	?>
	<div class="wrap">
	  <h1>自動更新と点検</h1>
	  <?php if ( isset( $msgs[ $m ] ) ) : ?><div class="notice notice-<?php echo esc_attr( $msgs[ $m ][0] ); ?>"><p><?php echo esc_html( $msgs[ $m ][1] ); ?></p></div><?php endif; ?>

	  <h2>いまの状態</h2>
	  <?php if ( ymkrf_au_stopped() ) : ?>
	    <p style="font-size:15px;color:#b32d2e"><b>点検でおかしいページが見つかったため、自動更新を止めています</b>（<?php echo esc_html( (string) get_option( 'ymkrf_au_stopped' ) ); ?>）</p>
	    <p>直ったら「自動更新を再開する」を押してください。</p>
	    <?php $form( 'resume', '自動更新を再開する', 'button button-primary' ); ?>
	  <?php else : ?>
	    <p style="font-size:15px;color:#0a6b2d"><b>自動更新：動いています</b></p>
	  <?php endif; ?>
	  <ul style="list-style:disc;margin-left:20px">
	    <li>自動で更新するもの：WordPress本体の小さな更新（直しだけ）・プラグイン・翻訳</li>
	    <li>プラグインの更新でサイトがエラーで止まったときは、WordPressが自動で前の版にもどします</li>
	    <li>WordPress本体の大きな更新は、自動にしていません（自動でもどせないため）。新しい版が出たらメールで知らせます</li>
	    <li>自動更新のあとと、毎日1回、主なページを点検します。おかしいときは、自動更新を止めて、下の宛先にメールします</li>
	  </ul>

	  <h2>知らせる宛先</h2>
	  <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	    <?php wp_nonce_field( 'ymkrf_au' ); ?>
	    <input type="hidden" name="action" value="ymkrf_au"><input type="hidden" name="do" value="save">
	    <input type="email" name="to" value="<?php echo esc_attr( ymkrf_au_to() ); ?>" class="regular-text">
	    <button class="button">保存</button>
	  </form>
	  <p class="description">WordPressからの更新のお知らせ（更新した・失敗した・前の版にもどした・エラーで止まった）も、この宛先に届きます。</p>

	  <h2>点検</h2>
	  <?php $form( 'check', 'いま点検する', 'button button-primary' ); $form( 'test', 'テストメールを送る' ); ?>
	  <?php if ( is_array( $last ) && ! empty( $last['rows'] ) ) : ?>
	    <p>前の点検：<?php echo esc_html( $last['time'] ); ?>（<?php echo $last['ok'] ? '<b style="color:#0a6b2d">すべてOK</b>' : '<b style="color:#b32d2e">おかしいページあり</b>'; ?>）</p>
	    <table class="widefat striped" style="max-width:900px">
	      <thead><tr><th>ページ</th><th>結果</th></tr></thead>
	      <tbody>
	      <?php foreach ( $last['rows'] as $r ) : ?>
	        <tr><td><a href="<?php echo esc_url( remove_query_arg( 'ymkrf_check', $r[1] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $r[0] ); ?></a></td>
	            <td style="color:<?php echo $r[2] ? '#0a6b2d' : '#b32d2e'; ?>;font-weight:700"><?php echo esc_html( $r[3] ); ?></td></tr>
	      <?php endforeach; ?>
	      </tbody>
	    </table>
	  <?php endif; ?>
	</div>
	<?php
}
