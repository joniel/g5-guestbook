<?php
// 그누보드 기본 설정 로드
include_once('./_common.php');

$bo_table = 'free'; // 테스트용 게시판
$wr_id = 1; // 테스트용 게시글 ID

// 게시판 정보
$board = get_board_db($bo_table, true);
$write_table = $g5['write_prefix'] . $bo_table;

// 게시글 정보
$sql = "SELECT * FROM {$write_table} WHERE wr_id = '{$wr_id}'";
$write = sql_fetch($sql);

if (!$write) {
    die('게시글을 찾을 수 없습니다.');
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>댓글 작성 테스트</title>
</head>
<body>

<h2>댓글 작성 테스트 - <?php echo get_text($write['wr_subject']); ?></h2>

<div style="border: 1px solid #ddd; padding: 10px; margin: 10px 0;">
    <?php echo conv_content($write['wr_content'], 0); ?>
</div>

<!-- 표준 그누보드 댓글 작성 폼 -->
<form name="fcomment" method="post" action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" onsubmit="return fcomment_submit(this);">
<input type="hidden" name="w" value="c">
<input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">
<input type="hidden" name="wr_id" value="<?php echo $wr_id; ?>">
<input type="hidden" name="comment_id" value="">
<input type="hidden" name="sca" value="">
<input type="hidden" name="sfl" value="">
<input type="hidden" name="stx" value="">
<input type="hidden" name="spt" value="">
<input type="hidden" name="page" value="1">
<input type="hidden" name="is_good" value="">

<div style="margin: 10px 0;">
    <textarea name="wr_content" style="width: 100%; height: 80px; padding: 5px;" placeholder="댓글을 입력하세요..." required></textarea>
</div>

<?php if (!$member['mb_id']): ?>
<div style="margin: 10px 0;">
    <input type="text" name="wr_name" placeholder="이름" style="padding: 5px; margin-right: 5px;" required>
    <input type="password" name="wr_password" placeholder="비밀번호" style="padding: 5px;" required>
    <label style="margin-left: 10px;">
        <input type="checkbox" name="wr_secret" value="secret"> 비밀글
    </label>
</div>
<?php endif; ?>

<?php if (!$member['mb_id'] && $board['bo_comment_level'] < 2): ?>
<div style="margin: 10px 0;">
    <?php 
    include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
    echo captcha_html('_comment');
    ?>
</div>
<?php endif; ?>

<div style="margin: 10px 0;">
    <button type="submit" style="padding: 8px 15px; background: #007cba; color: white; border: none; border-radius: 3px;">댓글 등록</button>
</div>

</form>

<!-- 기존 댓글 표시 -->
<h3>기존 댓글</h3>
<?php
$sql = "SELECT * FROM {$write_table} WHERE wr_parent = '{$wr_id}' AND wr_is_comment = 1 ORDER BY wr_comment, wr_comment_reply";
$result = sql_query($sql);

while ($comment = sql_fetch_array($result)) {
    $depth = strlen($comment['wr_comment_reply']);
    $indent = $depth * 20;
    
    echo "<div style='margin-left: {$indent}px; padding: 10px; border-left: 2px solid #ccc; margin: 5px 0; background: #f9f9f9;'>";
    if ($depth > 0) {
        echo "<small style='color: #888;'>" . str_repeat('└', $depth) . " 답글</small><br>";
    }
    echo "<strong>" . get_text($comment['wr_name']) . "</strong> ";
    echo "<small>" . substr($comment['wr_datetime'], 2, 14) . "</small><br>";
    echo "<div style='margin-top: 5px;'>" . conv_content($comment['wr_content'], 0) . "</div>";
    echo "</div>";
}
?>

<script>
function fcomment_submit(f) {
    var content = f.wr_content.value.trim();
    if (!content) {
        alert('댓글 내용을 입력하세요.');
        f.wr_content.focus();
        return false;
    }
    
    <?php if (!$member['mb_id']): ?>
    if (!f.wr_name.value.trim()) {
        alert('이름을 입력하세요.');
        f.wr_name.focus();
        return false;
    }
    
    if (!f.wr_password.value) {
        alert('비밀번호를 입력하세요.');
        f.wr_password.focus();
        return false;
    }
    <?php endif; ?>
    
    return true;
}
</script>

<hr>
<p><a href="multi_comment_view.php?bo_table=<?php echo $bo_table; ?>&wr_ids=<?php echo $wr_id; ?>">다중 댓글 뷰로 돌아가기</a></p>

</body>
</html>