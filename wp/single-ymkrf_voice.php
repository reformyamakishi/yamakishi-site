<?php
/**
 * single-ymkrf_voice.php ─ お客様の声 詳細
 * 置き場所： wp-content/themes/ymkrf/single-ymkrf_voice.php
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$asset = get_stylesheet_directory_uri();
get_header();

while ( have_posts() ) : the_post();
  $id      = get_the_ID();
  $score   = ymkrf_voice_score( $id );
  $parts   = ymkrf_voice_meta_array( $id, '_ymkrf_parts' );
  /* 「その他」に✓があるときは、書いていただいた言葉に置きかえます
     （2026/09/22 ユーザー指示「その他の横に入力欄を置いて」） */
  $pother  = trim( (string) get_post_meta( $id, '_ymkrf_parts_other', true ) );
  if ( $pother !== '' ) {
    foreach ( $parts as $_i => $_p ) {
      if ( $_p === 'その他' ) $parts[ $_i ] = $pother;
    }
  }
  /* 「その他」に中身の言葉（例：ガス契約中）があれば、その言葉を出します（2026/12/04） */
  $reasons = function_exists( 'ymkrf_voice_reasons_front' ) ? ymkrf_voice_reasons_front( $id ) : ymkrf_voice_meta_array( $id, '_ymkrf_reasons' );
  $cust    = ymkrf_voice_customer_label( $id );
  $shop    = ymkrf_voice_shop_name( $id );
  $ill     = ymkrf_voice_illust_img( $id, 128 );
  $case    = trim( (string) get_post_meta( $id, '_ymkrf_case_no', true ) );
  $works   = ymkrf_voice_linked_works( $id );
  $trouble = get_post_meta( $id, '_ymkrf_trouble', true );
  $after   = get_post_meta( $id, '_ymkrf_after', true );
  $comment = get_post_meta( $id, '_ymkrf_comment', true );
  $rl      = ymkrf_voice_rating_labels();
?>

<nav class="p-breadcrumb" aria-label="パンくずリスト">
  <ol class="p-breadcrumb__list">
    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">ホーム</a></li>
    <li><a href="<?php echo esc_url( get_post_type_archive_link( 'ymkrf_voice' ) ); ?>">お客様の声</a></li>
    <li><?php echo esc_html( ymkrf_voice_short_title( get_the_ID() ) ); ?></li>
  </ol>
</nav>
<?php
/* 画面のパンくずと同じ中身を、Googleにも伝えます（2026/09/22 追加） */
if ( function_exists( 'ymkrf_crumb_ld' ) ) {
	ymkrf_crumb_ld( array(
		array( 'ホーム',       home_url( '/' ) ),
		array( 'お客様の声',   get_post_type_archive_link( 'ymkrf_voice' ) ),
		array( ymkrf_voice_short_title( get_the_ID() ), get_permalink() ),
	) );
}
?>

<main id="main">

<div class="p-pagehead">
  <div class="l-wrap p-pagehead__inner">
    <span class="p-pagehead__en">VOICE</span>

    <?php /* 見出しのよこに、お客様イメージのイラストとお名前を置きます。
             題名は保存のたびに「金沢市｜○○のリフォーム」の形に
             自動でととのえています（inc/functions-voice.php の 5-1-1）。 */ ?>
    <div class="p-voice__headrow">
      <?php if ( $ill || $cust || $shop ) : ?>
        <div class="p-voice__headwho">
          <?php if ( $ill ) : ?><span class="p-voice__headill"><?php echo $ill; ?></span><?php endif; ?>
          <?php if ( $cust ) : ?><span class="p-voice__headname"><?php echo esc_html( $cust ); ?></span><?php endif; ?>
          <?php /* 施工店舗は、お客様のお名前（坂井市 M様）の下に控えめに（2026/12/04 ユーザー指示） */ ?>
          <?php if ( $shop ) : ?><span class="p-voice__headshop2">施工店舗：<?php echo esc_html( $shop ); ?></span><?php endif; ?>
        </div>
      <?php endif; ?>
      <div class="p-voice__headtxt">
        <h1 class="p-pagehead__title"><?php the_title(); ?></h1>
        <?php /* 満足度が入っていないお客様は、★も点数も出しません。
                 からっぽの★と「0点」が並ぶと、低い評価に見えてしまうためです
                 （2026/09/29）。 */ ?>
        <?php if ( $score ) : ?>
          <div class="p-voice__headstars"><?php echo ymkrf_stars( $score ); ?></div>
        <?php endif; ?>
        <?php
        /* アンケートに点数のご記入がなかったときは、そのことをおことわりします
           （2026/09/28 ユーザー指示「点数の下に小さく」）。
           点数を書いてくださったお客様のページには出しません。 */
        $ymkrf_raw = get_post_meta( $id, '_ymkrf_score', true );
        if ( $score && ( $ymkrf_raw === '' || $ymkrf_raw === null ) ) : ?>
          <p class="p-voice__headnote">※点数未記入のため評価より算出</p><?php /* 文言 2026/12/04 ユーザー指示 */ ?>
        <?php endif; ?>
        <?php /* 工事箇所の札（キッチンなど）は、ここ（もと「施工店舗」の場所）に出します。
                 「施工箇所」の見出しはつけません。
                 施工店舗は「お客様にうかがいました」の枠の左上へ移しました。
                 （2026/12/04 ユーザー「お客様にうかがいましたの枠の左上に少し小さくして移動させて。
                   あと、施工箇所のテキスト削除し、キッチンをいまある施工店舗：金津店の場所に移動させて」） */ ?>
        <?php /* 「施工箇所｜キッチン」の札は「お客様にうかがいました」の枠の中・左はしへ移しました（2026/12/04 ユーザー指示） */ ?>
      </div>
    </div>
  </div>
</div>

<?php /* 本文の上のすき間をせまく（2026/12/04 ユーザー「施工箇所｜キッチンの上凄く空いているけどなんで？」） */ ?>
<section class="l-section p-voice__body">
  <div class="l-wrap l-wrap--narrow">

    <?php
    /* とんとこトンが質問して、お客様が答える形にしています。
       アンケートに記入があるものだけ出します。 */
    $talk = array();

    /* 旧型（A4たて）のアンケートは、用紙に書かれたQ＆Aをそのまま出します。
       （2026/10/12 ユーザー指示。打ち込みがまだのページは、これまでどおりの3つを出します） */
    $ymkrf_qa = function_exists( 'ymkrf_voice_qa_rows' ) ? ymkrf_voice_qa_rows( $id ) : array();

    if ( $ymkrf_qa ) {
      foreach ( $ymkrf_qa as $qa ) $talk[] = array( $qa['q'], $qa['a'] );
    } else {
      if ( $trouble ) $talk[] = array( 'リフォームする前は、どんなことでお困りでしたか？', $trouble );
      if ( $after )   $talk[] = array( 'リフォームしてみて、いかがでしたか？',           $after );
      if ( $comment ) $talk[] = array( '工事について感じたことを教えてください',         $comment );
    }

    /* 旧型には、選択式の欄（②選んだ理由・③〜⑨の評価）がありません。
       旧サイトから引き継いだ数字が残っていても、ページには出しません。 */
    $ymkrf_old = function_exists( 'ymkrf_is_oldform' ) && ymkrf_is_oldform( $id );
    if ( $ymkrf_old ) $reasons = array();
    ?>

    <?php /* 施工店舗は、ページ上のお客様のお名前の下へ移しました（2026/12/04） */ ?>

    <?php
    /* アンケートの実物を、「お客様にうかがいました」の上（工事箇所の札のすぐ下）に置きます。
       見出し（「いただいたアンケートの実物」）は出しません。
       （2026/12/04 ユーザー「いただいたアンケートの実物のテキスト削除し、アンケートを一番上（お客様に伺いましたの上）に持ってきてみて」） */
    $ymkrf_fig = ymkrf_voice_survey_figure( $id );
    /* 会話があるときは「お客様にうかがいました」の枠の中（見出しのすぐ下）に入れます（2026/12/04 ユーザー「アンケート画像を、お客様に伺いましたの枠にいれてみて」）。
       会話が無いページ（枠が出ないページ）だけ、ここに単独で出します。 */
    /* 「施工箇所｜キッチン」の札（2026/12/04 ユーザー「お客様にうかがいましたの枠の中に入れて左端に、すこし控え目に」）
       → 同日「いやアンケートの真上の方が良いかな」で、アンケート画像のすぐ上・画像の左はしにそろえました。
       枠があるときは枠の中、枠が無いページもアンケート画像の上に出します。 */
    $ymkrf_partsbadge = $parts
      ? '<div class="p-voice__partswrap"><div class="p-voice__partsbadge"><span class="p-voice__partsbadge-ttl">施工箇所</span><span class="p-voice__partsbadge-list">'
        . esc_html( implode( '・', $parts ) ) . '</span></div></div>'
      : '';
    /* 2026/12/04 ユーザー「枠から出して枠の上センターに移動」→ 枠の外・すぐ上のまん中に出します */
    echo $ymkrf_partsbadge; // phpcs:ignore
    if ( $ymkrf_fig && ! $talk ) echo '<div class="p-voice__sheettop">' . $ymkrf_fig . '</div>'; // phpcs:ignore
    ?>

    <?php if ( $talk ) : ?>
    <div class="p-voice__talkbox">
      <h2 class="p-voice__talkttl">お客様にうかがいました</h2>
      <?php if ( $ymkrf_fig ) : ?><div class="p-voice__sheetin"><?php echo $ymkrf_fig; // phpcs:ignore ?></div><?php endif; ?>
      <div class="p-voice__talk">
      <?php foreach ( $talk as $t ) : ?>

        <div class="p-voice__row p-voice__row--q">
          <span class="p-voice__face p-voice__face--ton">
            <img src="<?php echo esc_url( $asset . '/assets/img/character/char-icon.webp' ); ?>"
                 width="117" height="117" alt="とんとこトン" loading="lazy" decoding="async">
          </span>
          <p class="p-voice__bubble p-voice__bubble--q"><?php echo esc_html( $t[0] ); ?></p>
        </div>

        <div class="p-voice__row p-voice__row--a">
          <p class="p-voice__bubble p-voice__bubble--a"><?php echo nl2br( esc_html( $t[1] ) ); ?></p>
          <span class="p-voice__face p-voice__face--cust">
            <?php echo $ill ? $ill : '<span class="p-voice__facenone"></span>'; ?>
          </span>
        </div>

      <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php
    /* この工事を担当したスタッフ（顔写真・お店・名前・ひとこと・本人のページへのリンク）
       （2026/12/03 ユーザー「2610-0582で、テストで担当者の顔出してみて」）
       施工事例の「この工事を担当しました」と同じ札（ymkrf_staff_card）です。
       担当者を出すページでは、アンケート画像を「お客様にうかがいました」のすぐ下に、
       担当者の札をもとのアンケート画像の場所に置きます（ユーザー「工事担当者の内容とアンケート画像の位置を交換してみて」）。
       2026/12/03 はじめは 2610-0582 だけでテスト → ユーザー「すべてこの並びにして」で全部のページに（$ymkrf_staff_all = true）。
         アンケート画像はどのページも「お客様にうかがいました」のすぐ下。担当スタッフを選んでいないページは、担当者の札だけ出ません。 */
    $ymkrf_staff_all  = true;   /* 2026/12/03 ユーザー「すべてこの並びにして」→ 全部のページに */
    $ymkrf_staff_test = array( '2610-0582' );
    $ymkrf_case1      = function_exists( 'ymkrf_case_no_list' ) ? (string) current( (array) ymkrf_case_no_list( $case ) ) : $case;
    $ymkrf_vcard      = '';
    if ( $ymkrf_staff_all || in_array( $ymkrf_case1, $ymkrf_staff_test, true ) || in_array( $case, $ymkrf_staff_test, true ) ) {
      $ymkrf_vstaff = (int) get_post_meta( $id, '_ymkrf_staff', true );
      $ymkrf_vcard  = ( $ymkrf_vstaff && function_exists( 'ymkrf_staff_card' ) ) ? ymkrf_staff_card( $ymkrf_vstaff, '', array( 'cardlink' => true ) ) : ''; /* 札ぜんたいを本人のページへのリンクに（2026/12/04） */
    }
    $ymkrf_staff_on = ( $ymkrf_vcard !== '' );

    ?>

    <?php /* 旧型（A4たて）には評価欄がないので、この表はまるごと出しません（2026/10/12） */ ?>
    <?php if ( ! $ymkrf_old ) : ?>
    <h2 class="p-voice__h2 p-voice__h2--plain">いただいた評価</h2>
    <table class="p-voice__ratings">
      <tbody>
      <?php foreach ( ymkrf_voice_rating_fields() as $k => $label ) :
        $v = (int) get_post_meta( $id, $k, true ); if ( ! $v ) continue; ?>
        <tr>
          <th><?php echo esc_html( $label ); ?></th>
          <td><span class="p-voice__rate p-voice__rate--<?php echo $v; ?>"><?php echo esc_html( $rl[ $v ] ); ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php $rec = (int) get_post_meta( $id, '_ymkrf_recommend', true ); if ( $rec ) :
        $recl = ymkrf_voice_recommend_labels(); ?>
        <tr>
          <th>お知り合いへのおすすめ</th>
          <td><span class="p-voice__rate p-voice__rate--<?php echo $rec; ?>"><?php echo esc_html( $recl[ $rec ] ); ?></span></td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <?php /* チェック内容から作った紹介文（手書きの感想がないときだけ）
             2026/12/04 ユーザー「キッチンリフォームのご回答から のテキスト削除し、内容を頂いた評価の下に移動して」
             → 見出しはなし。「いただいた評価」の表のすぐ下に置きます。
             ページごとに言い回しを変えて、似たページにならないようにしています。
             下の小さな注意書き（ヤマキシがまとめています）は、担当者のコメントとまちがえられないように残します（2026/10/12）。 */ ?>
    <?php /* 2026/12/04 ユーザー「まとめの文ですが、別に点数がなくても、あった方がよくない？」
             → 手書きのメッセージがあるページにも、まとめの文を出します（全部のページ） */ ?>
    <?php if ( true ) : $sum = ymkrf_voice_summary( $id ); if ( $sum ) : ?>
      <p class="p-voice__summary"><?php echo esc_html( $sum ); ?></p>
      <p class="p-voice__summarynote">※ いただいたアンケートのチェック内容をもとに、ヤマキシがまとめています。</p>
    <?php endif; endif; ?>

    <?php if ( $reasons ) : ?>
      <h2 class="p-voice__h2 p-voice__h2--plain">ヤマキシをお選びいただいた理由</h2>
      <p class="p-voice__tags"><?php foreach ( $reasons as $t ) : ?><span class="p-voice__tag p-voice__tag--r"><?php echo esc_html( $t ); ?></span><?php endforeach; ?></p>
    <?php endif; ?>

    <?php if ( $ymkrf_staff_on ) : ?>
      <div class="p-voice__staff">
        <h2 class="p-voice__h2 p-voice__h2--plain">この工事を担当しました</h2>
        <?php echo $ymkrf_vcard; // phpcs:ignore ?>
      </div>
    <?php endif; ?>



    <?php if ( $works ) : ?>
      <h2 class="p-voice__h2">この工事の施工事例</h2>
      <?php /* 写真つきのカードにします（2026/09/16 ユーザー指示
               「この工事の施工事例のリンクもしょぼいな。画像付きのリンクに」） */ ?>
      <div class="p-voice__works">
        <?php foreach ( $works as $w ) :

          $wid  = is_object( $w ) ? (int) $w->ID : (int) $w;

          /* 工事あとの写真を1枚。無ければ工事まえの写真を使います */
          $af  = get_post_meta( $wid, '_ymkrf_after_imgs', true );
          $bf  = get_post_meta( $wid, '_ymkrf_before_imgs', true );
          $one = 0;
          foreach ( array( $af, $bf ) as $list ) {
            if ( $one ) break;
            foreach ( (array) $list as $v ) { if ( (int) $v ) { $one = (int) $v; break; } }
          }
          if ( ! $one ) $one = (int) get_post_meta( $wid, '_ymkrf_before_img', true );
          if ( ! $one ) $one = (int) get_post_thumbnail_id( $wid );

          $wcat = function_exists( 'ymkrf_works_term_names' )
                ? ymkrf_works_term_names( $wid, 'ymkrf_works_cat' ) : array();
          $ware = function_exists( 'ymkrf_works_term_names' )
                ? ymkrf_works_term_names( $wid, 'ymkrf_works_area' ) : array();
          $wpri = trim( (string) get_post_meta( $wid, '_ymkrf_price', true ) );
        ?>
          <a class="p-voice__workcard" href="<?php echo esc_url( get_permalink( $wid ) ); ?>">
            <span class="p-voice__workph">
              <?php if ( $one ) : ?>
                <?php
                  /* 施工事例の写真にも、説明を入れます（2026/09/17 ユーザー指示） */
                  $walt = function_exists( 'ymkrf_voice_alt' )
                        ? ymkrf_voice_alt( get_the_ID(), 'work' ) : '';
                  echo wp_get_attachment_image( $one, 'medium_large', false, array(
                    'alt' => $walt, 'loading' => 'lazy', 'decoding' => 'async' ) );
                ?>
              <?php else : ?>
                <span class="p-voice__worknoph">写真なし</span>
              <?php endif; ?>
            </span>
            <span class="p-voice__worktxt">
              <?php if ( $wcat || $ware ) : ?>
                <span class="p-voice__workmeta">
                  <?php foreach ( array_slice( $wcat, 0, 2 ) as $t ) : ?><span><?php
                    echo esc_html( $t ); ?></span><?php endforeach; ?>
                  <?php foreach ( array_slice( $ware, 0, 1 ) as $t ) : ?><span><?php
                    echo esc_html( $t ); ?></span><?php endforeach; ?>
                </span>
              <?php endif; ?>
              <span class="p-voice__workttl"><?php echo esc_html( get_the_title( $wid ) ); ?></span>
              <?php if ( $wpri !== '' ) : ?>
                <span class="p-voice__workpri">工事費 <b><?php echo esc_html( $wpri ); ?></b></span>
              <?php endif; ?>
              <span class="p-voice__workgo">施工事例を見る</span>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>



  </div>
</section>

<?php /* ページごとに違う関連リンク。似たページと見なされにくくなります */ ?>
<?php $rel = ymkrf_voice_related( $id, 4 ); if ( $rel ) : ?>
<section class="l-section l-section--tight">
  <div class="l-wrap">
    <h2 class="p-voice__h2 p-voice__h2--plain">同じような工事の、ほかのお客様の声</h2>
    <div class="p-voice__rel">
      <?php foreach ( $rel as $r ) :
        $rp = ymkrf_voice_meta_array( $r->ID, '_ymkrf_parts' );
        $rc = ymkrf_voice_customer_label( $r->ID );
        $rs = ymkrf_voice_score( $r->ID );
        /* ご感想をひと言だけ（2026/09/28 ユーザー指示
           「文章も少しだけでよいので表示できない？」）。
           カードの高さは変えたくないので、1行に収めて、
           入りきらないぶんは「…」で切ります（CSSで切っています）。 */
        $re = function_exists( 'ymkrf_voice_excerpt' ) ? ymkrf_voice_excerpt( $r->ID, 60 ) : ''; ?>
        <a class="p-voice__relcard" href="<?php echo esc_url( get_permalink( $r ) ); ?>">
          <?php /* イラストをえらんでいないお客様にも出します
                   （2026/09/28 ユーザー指示） */ ?>
          <?php echo ymkrf_voice_illust_img_any( $r->ID, 56 ); ?>
          <span class="p-voice__reltxt">
            <?php /* ★は、いちばん上の行の左はしに置きます
                     （2026/09/29 ユーザー指示「★の評価も左上に出してほしい
                       枠の大きさは変更しないで」）。
                     行を増やすとカードが高くなるので、工事箇所と同じ行に
                     並べています。
                     点数が無いお客様は、からっぽの星が「0点」に見えるので
                     星ごと出しません。 */ ?>
            <span class="p-voice__reltop">
              <?php if ( $rs ) echo ymkrf_stars( $rs, false ); ?>
              <span class="p-voice__relttl"><?php echo esc_html( $rp ? implode( '・', $rp ) : ymkrf_voice_short_title( $r ) ); ?></span>
            </span>
            <?php if ( $rc ) : ?><span class="p-voice__relsub"><?php echo esc_html( $rc ); ?></span><?php endif; ?>
            <?php if ( $re !== '' ) : ?><span class="p-voice__relcmt"><?php echo esc_html( $re ); ?></span><?php endif; ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="l-section l-section--soft">
  <div class="l-wrap">
    <div class="p-pagecta p-pagecta--chara">
      <?php /* とんとこトンの顔（ヘルメット）。左右にゆらゆら動かします
               （2026/12/04 ユーザー「まずは、お困りごとからの上のとんとこトンのイラスト、添付のポーズに変えて。左右に揺れるように」）
               見えてから3秒ほどで、電話をかけているとんとこトンに、ゆっくり入れかわります
               （2026/12/04 ユーザー「3秒くらい後に、ゆっくりこの画像に変更するアニメーションに出来る？」）。
               施工事例のページはもとのまま（char-search-fly）です。 */
      $ymkrf_cv = '?ver=' . ( defined( 'YMKRF_VER' ) ? YMKRF_VER : '1' ); ?>
      <?php /* 2026/12/04 ユーザー「アニメーション追加して。順番は 出発する／自宅に伺う／施工中」
               → 顔 → 電話 → 出発（車）→ ご自宅に伺う → 施工中 の順に、3秒ほどずつゆっくり入れかわり、くり返します。
               画面に見えてから動きはじめます。 */
      $ymkrf_charas = array( 'char-face', 'char-tel-bubble', 'char-truck-go', 'char-visit', 'char-work-kitchen' ); ?>
      <div class="p-pagecta__charabox js-charaswap">
        <?php foreach ( $ymkrf_charas as $ymkrf_ci => $ymkrf_cn ) :
          $ymkrf_ck = str_replace( 'char-', '', $ymkrf_cn ); ?>
          <?php /* 1枚ごとの見せる長さ（ミリ秒）。吹き出しを読めるよう、顔と電話は長めです */
          $ymkrf_dur = array( 'face' => 5600, 'tel-bubble' => 4400 );
          $ymkrf_d   = isset( $ymkrf_dur[ $ymkrf_ck ] ) ? $ymkrf_dur[ $ymkrf_ck ] : 3200; ?>
          <div class="p-pagecta__frame p-pagecta__frame--<?php echo esc_attr( $ymkrf_ck ); ?><?php if ( ! $ymkrf_ci ) echo ' is-on'; ?>" data-dur="<?php echo (int) $ymkrf_d; ?>"<?php if ( $ymkrf_ci ) echo ' aria-hidden="true"'; ?>>
            <img class="p-pagecta__chara" src="<?php echo esc_url( $asset . '/assets/img/character/' . $ymkrf_cn . '.webp' . $ymkrf_cv ); ?>"
                 width="480" height="480" alt="" loading="lazy">
            <?php /* ご自宅に伺う：絵は動かさず、まわりに吹き出しを出したり消したり
                     施工中：絵は動かさず、金づちのうしろに「トン！」を出したり消したり
                     （2026/12/04 ユーザー指示） */
            /* 顔：小さくして、とんとこトンが2つの吹き出しで話す（2026/12/04 ユーザー指示）
               電話：「プルルル♪」→「はい、ヤマキシです！」と変化をつける（同） */
            if ( $ymkrf_ck === 'face' ) : ?>
              <span class="p-pagecta__fx p-pagecta__fx--face1">見積り・現地調査は無料！</span>
              <span class="p-pagecta__fx p-pagecta__fx--face2">しつこい営業はいたしません！</span>
            <?php elseif ( $ymkrf_ck === 'tel-bubble' ) : ?>
              <span class="p-pagecta__fx p-pagecta__fx--ring">プルルル♪</span>
              <span class="p-pagecta__fx p-pagecta__fx--hai">はい、ヤマキシです！</span>
            <?php elseif ( $ymkrf_ck === 'visit' ) : ?>
              <span class="p-pagecta__fx p-pagecta__fx--say1">こんにちは！</span>
              <span class="p-pagecta__fx p-pagecta__fx--say2">よろしくね♪</span>
            <?php elseif ( $ymkrf_ck === 'work-kitchen' ) : ?>
              <span class="p-pagecta__fx p-pagecta__fx--hit"><svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path d="M17 4 15 11M5 9l7 5M3 21l8-2M27 7l-5 6M29 19l-7-1" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg></span>
              <span class="p-pagecta__fx p-pagecta__fx--ton1">トン！</span>
              <span class="p-pagecta__fx p-pagecta__fx--ton2">トン！</span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <script>
      (function(){
        var box = document.querySelector('.js-charaswap');
        if ( ! box ) return;
        var imgs = box.querySelectorAll('.p-pagecta__frame'), i = 0;
        /* 1枚ごとに data-dur の長さだけ見せて、次へ */
        function next(){
          imgs[i].classList.remove('is-on');
          i = ( i + 1 ) % imgs.length;
          imgs[i].classList.add('is-on');
          setTimeout(next, parseInt(imgs[i].getAttribute('data-dur'), 10) || 3200);
        }
        function go(){
          /* 顔の吹き出しを、見えたときに最初から出しなおします */
          imgs[0].classList.remove('is-on'); void imgs[0].offsetWidth; imgs[0].classList.add('is-on');
          setTimeout(next, parseInt(imgs[0].getAttribute('data-dur'), 10) || 3200);
        }
        if ( ! ( 'IntersectionObserver' in window ) ) { go(); return; }
        var io = new IntersectionObserver(function(es){
          es.forEach(function(e){ if ( e.isIntersecting ) { io.disconnect(); go(); } });
        }, { threshold: 0.5 });
        io.observe(box);
      })();
      </script>
      <h2 class="p-pagecta__title"><span class="marker">まずは、お困りごとから</span></h2>
      <?php /* 「見積り・現地調査は無料。しつこい営業はいたしません。」の文は、とんとこトンの吹き出しで言うので消しました（2026/12/04 ユーザー指示） */ ?>
      <?php if ( function_exists( 'ymkrf_product_cta' ) ) ymkrf_product_cta( 'voice-single', true ); ?>
    </div>
  </div>
</section>

<div class="l-wrap l-wrap--narrow" style="padding-bottom:40px">
  <a class="c-more" href="<?php echo esc_url( get_post_type_archive_link( 'ymkrf_voice' ) ); ?>">お客様の声の一覧にもどる</a>
</div>

</main>

<?php endwhile; get_footer();
