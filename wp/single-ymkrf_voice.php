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
  $reasons = ymkrf_voice_meta_array( $id, '_ymkrf_reasons' );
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
      <?php if ( $ill || $cust ) : ?>
        <div class="p-voice__headwho">
          <?php if ( $ill ) : ?><span class="p-voice__headill"><?php echo $ill; ?></span><?php endif; ?>
          <?php if ( $cust ) : ?><span class="p-voice__headname"><?php echo esc_html( $cust ); ?></span><?php endif; ?>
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
          <p class="p-voice__headnote">※ アンケートに点数のご記入がなかったため、各項目のご評価から算出しています。</p>
        <?php endif; ?>
        <?php if ( $shop ) : ?>
          <p class="p-voice__headshop">施工店舗：<?php echo esc_html( $shop ); ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<section class="l-section">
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

    <?php if ( $parts ) : ?>
      <p class="p-voice__tags p-voice__tags--lg">
        <?php foreach ( $parts as $t ) : ?><span class="p-voice__tag"><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
      </p>
    <?php endif; ?>

    <?php if ( $talk ) : ?>
    <div class="p-voice__talkbox">
      <h2 class="p-voice__talkttl">お客様にうかがいました</h2>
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

    <?php /* 2026/12/03 ユーザー「キッチンリフォームのご回答から がある場合は、お客様にうかがいましたの真下にもってきて」
             → 会話のすぐ下（アンケート画像より上）に置きます。

             手書きの感想がないときは、チェック内容から作った紹介文を出します。
             ページごとに言い回しを変えて、似たページにならないようにしています。

             2026/10/12 ユーザー「アンケート画像の下に、コメントがあるものとないものがある」
             → 担当者のコメントとまちがえられたので、見出しをつけました。
               見出しには工事箇所の名前を入れて、ページごとにちがう見出しにします
               （検索で「エコキュート　お客様の声」のように探されたときの手がかり）。 */ ?>
    <?php if ( ! $comment ) : $sum = ymkrf_voice_summary( $id ); if ( $sum ) : ?>
      <h2 class="p-voice__h2"><?php
        echo esc_html( $parts ? $parts[0] . 'リフォームのご回答から' : 'アンケートのご回答から' );
      ?></h2>
      <p class="p-voice__summary"><?php echo esc_html( $sum ); ?></p>
      <p class="p-voice__summarynote">※ いただいたアンケートのチェック内容をもとに、ヤマキシがまとめています。</p>
    <?php endif; endif; ?>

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
      $ymkrf_vcard  = ( $ymkrf_vstaff && function_exists( 'ymkrf_staff_card' ) ) ? ymkrf_staff_card( $ymkrf_vstaff ) : '';
    }
    $ymkrf_staff_on = ( $ymkrf_vcard !== '' );

    /* アンケートの実物（見出しつき） */
    $ymkrf_fig_out = function () use ( $id ) {
      $fig = ymkrf_voice_survey_figure( $id );
      if ( ! $fig ) return;
      /* 以前のアンケートは、用紙の様式も質問の並びも今と違います。
         見出しを分けて、「不揃い」ではなく「時期のちがい」と
         伝わるようにしています。（2026/09/07 ユーザー指摘） */
      $old_sheet = ( get_post_meta( $id, '_ymkrf_old_voice', true ) === '1' );
      echo '<h2 class="p-voice__h2">' . esc_html( $old_sheet ? 'いただいたアンケート（以前の様式）' : 'いただいたアンケートの実物' ) . '</h2>';
      echo $fig; // phpcs:ignore
    };
    $ymkrf_fig_out();   /* アンケート画像は、いつも「お客様にうかがいました」のすぐ下 */
    ?>

    <?php /* 旧型（A4たて）には評価欄がないので、この表はまるごと出しません（2026/10/12） */ ?>
    <?php if ( ! $ymkrf_old ) : ?>
    <h2 class="p-voice__h2">いただいた評価</h2>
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

    <?php if ( $reasons ) : ?>
      <h2 class="p-voice__h2">ヤマキシをお選びいただいた理由</h2>
      <p class="p-voice__tags"><?php foreach ( $reasons as $t ) : ?><span class="p-voice__tag p-voice__tag--r"><?php echo esc_html( $t ); ?></span><?php endforeach; ?></p>
    <?php endif; ?>

    <?php if ( $ymkrf_staff_on ) : ?>
      <div class="p-voice__staff">
        <h2 class="p-voice__h2">この工事を担当しました</h2>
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
    <h2 class="p-voice__h2">同じような工事の、ほかのお客様の声</h2>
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
    <div class="p-pagecta">
      <img class="p-pagecta__chara" src="<?php echo esc_url( $asset . '/assets/img/character/char-search-fly.webp' ); ?>"
           width="480" height="480" alt="" loading="lazy">
      <h2 class="p-pagecta__title"><span class="marker">まずは、お困りごとから</span></h2>
      <p class="p-pagecta__text">見積り・現地調査は無料。<br class="xs-only">しつこい営業はいたしません。</p>
      <?php if ( function_exists( 'ymkrf_product_cta' ) ) ymkrf_product_cta( 'voice-single', true ); ?>
    </div>
  </div>
</section>

<div class="l-wrap l-wrap--narrow" style="padding-bottom:40px">
  <a class="c-more" href="<?php echo esc_url( get_post_type_archive_link( 'ymkrf_voice' ) ); ?>">お客様の声の一覧にもどる</a>
</div>

</main>

<?php endwhile; get_footer();
