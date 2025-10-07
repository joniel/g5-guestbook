<?php
// 그누보드 기본 설정 로드
include_once('./_common.php');

// 디버깅을 위한 에러 출력 활성화
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 기본 변수들 초기화
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$sca = isset($_GET['sca']) ? clean_xss_tags($_GET['sca'], 1, 1) : '';
        // 답글 폼 HTML 생성  
        var replyFormHtml = 
            '<form method="post" action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" onsubmit="return comment_submit(this);">' +
                '<input type="hidden" name="w" value="c">' +
                '<input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">' +
                '<input type="hidden" name="wr_id" value="' + wr_id + '">' +
                '<input type="hidden" name="comment_id" value="">' +
                '<input type="hidden" name="wr_comment" value="' + wr_comment + '">' +
                '<input type="hidden" name="wr_comment_reply" value="' + wr_comment_reply + '">' +
                '<input type="hidden" name="page" value="<?php echo $page; ?>">' +
                '<input type="hidden" name="is_good" value="">'($_GET['sfl']) ? clean_xss_tags($_GET['sfl'], 1, 1) : '';
$stx = isset($_GET['stx']) ? clean_xss_tags($_GET['stx'], 1, 1) : '';
$spt = isset($_GET['spt']) ? (int)$_GET['spt'] : 0;
$qstr = '';

// 댓글 라이브러리 포함
if (file_exists(G5_LIB_PATH.'/comment.lib.php')) {
    include_once(G5_LIB_PATH.'/comment.lib.php');
} else {
    die('댓글 라이브러리 파일이 없습니다: ' . G5_LIB_PATH.'/comment.lib.php');
}

/**
 * 다중 게시글 댓글 표시 예시
 * 사용법: multi_comment_view.php?bo_table=notice&wr_ids=1,2,3,4,5
 */

$bo_table = isset($_GET['bo_table']) ? preg_replace('/[^a-z0-9_]/i', '', $_GET['bo_table']) : '';
$wr_ids_str = isset($_GET['wr_ids']) ? $_GET['wr_ids'] : '';

// 디버깅 모드 (개발 시에만 사용)
$debug_mode = false;
if ($debug_mode) {
    echo "<pre>";
    echo "bo_table: " . $bo_table . "\n";
    echo "wr_ids_str: " . $wr_ids_str . "\n";
    echo "처리된 게시글 수: " . count($wr_ids) . "\n";
    echo "</pre>";
}

if (!$bo_table || !$wr_ids_str) {
    die('필수 매개변수가 없습니다. bo_table: ' . $bo_table . ', wr_ids: ' . $wr_ids_str);
}

// 게시판 설정 가져오기
$board = get_board_db($bo_table, true);
echo "<pre>board info: ";
print_r($board);
echo "</pre>";

if (!$board['bo_table']) {
    die('존재하지 않는 게시판입니다: ' . $bo_table);
}

// 게시글 ID 배열로 변환
$wr_ids = explode(',', $wr_ids_str);
$wr_ids = array_map('intval', $wr_ids); // 숫자로 변환 및 보안

// 다중 게시글 댓글 가져오기
$multi_comments = get_multi_comment_list(
    $bo_table,
    $wr_ids,
    $board,
    $member,
    $config,
    $stx,
    $is_admin,
    $page,
    $qstr
);

// 각 게시글별 댓글 폼 데이터
$comment_forms = array();
foreach ($wr_ids as $wr_id) {
    $comment_forms[$wr_id] = get_comment_form_data(
        $bo_table, 
        $wr_id, 
        $board, 
        $member, 
        !$member['mb_id']
    );
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>다중 게시글 댓글 뷰</title>
    <meta charset="utf-8">
    <style>
    .multi-post {
        border: 1px solid #ddd;
        margin: 20px 0;
        padding: 15px;
        border-radius: 5px;
    }
    .post-title {
        font-size: 18px;
        font-weight: bold;
        margin-bottom: 10px;
        padding-bottom: 5px;
        border-bottom: 1px solid #eee;
    }
    .comment-list {
        margin: 15px 0;
    }
    .comment-item {
        padding: 10px;
        border-left: 3px solid #007cba;
        margin: 5px 0;
        background: #f9f9f9;
        border-radius: 5px;
        position: relative;
    }
    .comment-item.depth-1 {
        border-left-color: #28a745;
        background: #f8f9fa;
    }
    .comment-item.depth-2 {
        border-left-color: #ffc107;
        background: #fffbf0;
    }
    .comment-item.depth-3 {
        border-left-color: #dc3545;
        background: #fff5f5;
    }
    .comment-meta {
        font-size: 12px;
        color: #666;
        margin-bottom: 5px;
    }
    .comment-content {
        line-height: 1.6;
    }
    .comment-actions {
        margin-top: 5px;
        font-size: 11px;
    }
    .comment-actions a {
        margin-right: 10px;
        color: #007cba;
        text-decoration: none;
    }
    .comment-form {
        margin-top: 15px;
        padding: 10px;
        background: #f5f5f5;
        border-radius: 3px;
    }
    .no-comments {
        color: #999;
        font-style: italic;
    }
    </style>
</head>
<body>

<h1>다중 게시글 댓글 뷰 (<?php echo count($wr_ids); ?>개 게시글)</h1>

<?php foreach ($wr_ids as $wr_id): 
    $write = get_write_info($bo_table, $wr_id);
    if (!$write) continue;
    
    $comments = isset($multi_comments[$wr_id]) ? $multi_comments[$wr_id] : array();
    $form_data = $comment_forms[$wr_id];
?>

<div class="multi-post">
    <div class="post-title">
        게시글 #<?php echo $wr_id; ?>: <?php echo get_text($write['wr_subject']); ?>
        <span style="font-size: 12px; color: #666;">(댓글 <?php echo count($comments); ?>개)</span>
    </div>
    
    <div class="post-content" style="margin: 10px 0; padding: 10px; background: white; border-radius: 3px;">
        <?php echo conv_content($write['wr_content'], 0); ?>
    </div>
    
    <div class="comment-list">
        <?php if (empty($comments)): ?>
            <div class="no-comments">등록된 댓글이 없습니다.</div>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <div class="comment-item <?php echo $comment['depth'] > 0 ? 'depth-'.min($comment['depth'], 3) : ''; ?>" style="<?php echo $comment['indent_style']; ?>">
                    <?php if ($comment['depth'] > 0): ?>
                        <div style="margin-bottom: 3px; font-size: 11px; color: #888;">
                            <?php echo str_repeat('└', $comment['depth']); ?> 답글
                        </div>
                    <?php endif; ?>
                    <div class="comment-meta">
                        <?php echo $comment['name']; ?> | 
                        <?php echo $comment['datetime']; ?> | 
                        IP: <?php echo $comment['ip']; ?>
                    </div>
                    <div class="comment-content">
                        <?php echo $comment['content']; ?>
                    </div>
                    <?php if ($comment['is_reply'] || $comment['is_edit'] || $comment['is_del']): ?>
                    <div class="comment-actions">
                        <?php if ($comment['is_reply']): ?>
                            <a href="#" onclick="reply_comment('<?php echo $wr_id; ?>', '<?php echo $comment['wr_id']; ?>', '<?php echo $comment['wr_comment']; ?>', '<?php echo $comment['wr_comment_reply']; ?>')" style="color: #007cba; text-decoration: none;">답글</a>
                        <?php endif; ?>
                        <?php if ($comment['is_edit']): ?>
                            <a href="#" onclick="edit_comment('<?php echo $comment['wr_id']; ?>')" style="color: #007cba; text-decoration: none;">수정</a>
                        <?php endif; ?>
                        <?php if ($comment['is_del']): ?>
                            <a href="<?php echo $comment['del_link']; ?>" onclick="return confirm('정말 삭제하시겠습니까?')" style="color: #dc3545; text-decoration: none;">삭제</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- 답글 작성 폼 (동적으로 생성됨) -->
                    <div id="reply_form_<?php echo $comment['wr_id']; ?>" style="display: none; margin-top: 10px; padding: 10px; background: #f0f8ff; border-radius: 3px;"></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- 댓글 작성 폼 -->
    <?php if ($member['mb_level'] >= $board['bo_comment_level']): ?>
    <div class="comment-form">
        <form name="fcomment_<?php echo $wr_id; ?>" method="post" action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" id="fcomment_<?php echo $wr_id; ?>" onsubmit="return comment_submit(this);">
            <input type="hidden" name="w" value="c">
            <input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">
            <input type="hidden" name="wr_id" value="<?php echo $wr_id; ?>">
            <input type="hidden" name="comment_id" value="">
            <input type="hidden" name="sca" value="<?php echo isset($sca) ? $sca : ''; ?>">
            <input type="hidden" name="sfl" value="<?php echo isset($sfl) ? $sfl : ''; ?>">
            <input type="hidden" name="stx" value="<?php echo isset($stx) ? $stx : ''; ?>">
            <input type="hidden" name="spt" value="<?php echo isset($spt) ? $spt : '0'; ?>">
            <input type="hidden" name="page" value="<?php echo $page; ?>">
            <input type="hidden" name="is_good" value="">
            
            <div style="margin-bottom: 10px;">
                <textarea name="wr_content" id="wr_content_<?php echo $wr_id; ?>" 
                          style="width: 100%; height: 80px; padding: 5px; border: 1px solid #ccc; border-radius: 3px;" 
                          placeholder="댓글을 입력하세요..." maxlength="10000" required></textarea>
            </div>
            
            <?php if (!$member['mb_id']): ?>
            <div style="margin-bottom: 10px;">
                <input type="text" name="wr_name" placeholder="이름" style="width: 80px; margin-right: 5px; padding: 5px;" required>
                <input type="password" name="wr_password" placeholder="비밀번호" style="width: 80px; padding: 5px;" required>
                <label style="margin-left: 10px;">
                    <input type="checkbox" name="wr_secret" value="secret"> 비밀글
                </label>
            </div>
            <?php endif; ?>
            
            <?php if (!$member['mb_id'] && $board['bo_comment_level'] < 2): ?>
                <?php 
                include_once(G5_CAPTCHA_PATH.'/captcha.lib.php');
                echo captcha_html('_comment_'.$wr_id);
                ?>
            <?php endif; ?>
            
            <div>
                <button type="submit" style="padding: 5px 15px; background: #007cba; color: white; border: none; border-radius: 3px; cursor: pointer;">댓글 등록</button>
                <span style="font-size: 11px; color: #666; margin-left: 10px;">
                    최대 <?php echo number_format($comment_form['comment_max'] ?: 10000); ?>자
                </span>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>

<?php endforeach; ?>

<script>
// 현재 열려있는 답글 폼 추적
var currentReplyForm = null;

function reply_comment(wr_id, comment_id, wr_comment, wr_comment_reply) {
    // 기존 답글 폼이 있다면 닫기
    if (currentReplyForm) {
        currentReplyForm.style.display = 'none';
    }
    
    var replyDiv = document.getElementById('reply_form_' + comment_id);
    if (replyDiv.style.display === 'none') {
        // 답글 폼 HTML 생성
        var replyFormHtml = `
            <form method="post" action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" onsubmit="return comment_submit(this);">
                <?php echo get_token(); ?>
                <input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">
                <input type="hidden" name="wr_id" value="${wr_id}">
                <input type="hidden" name="w" value="c">
                <input type="hidden" name="comment_id" value="">
                <input type="hidden" name="wr_comment" value="${wr_comment}">
                <input type="hidden" name="wr_comment_reply" value="${wr_comment_reply}">
                <input type="hidden" name="page" value="<?php echo $page; ?>">
                <input type="hidden" name="url" value="<?php echo G5_BBS_URL; ?>/multi_comment_view.php?bo_table=<?php echo $bo_table; ?>&wr_ids=<?php echo implode(',', $wr_ids); ?>">
                +
                '<div style="margin-bottom: 10px;">' +
                    '<textarea name="wr_content" style="width: 100%; height: 60px; padding: 5px; border: 1px solid #ccc;" placeholder="답글을 입력하세요..." required></textarea>' +
                '</div>' +
                <?php if (!$member['mb_id']): ?>
                '<div style="margin-bottom: 10px;">' +
                    '<input type="text" name="wr_name" placeholder="이름" style="width: 70px; margin-right: 5px; padding: 3px;" required>' +
                    '<input type="password" name="wr_password" placeholder="비밀번호" style="width: 70px; padding: 3px;" required>' +
                '</div>' +
                <?php endif; ?>
                '<div>' +
                    '<button type="submit" style="padding: 3px 10px; background: #28a745; color: white; border: none; border-radius: 3px; font-size: 12px;">답글 등록</button>' +
                    '<button type="button" onclick="cancel_reply(\'' + comment_id + '\')" style="padding: 3px 10px; background: #6c757d; color: white; border: none; border-radius: 3px; font-size: 12px; margin-left: 5px;">취소</button>' +
                '</div>' +
            '</form>';
        
        replyDiv.innerHTML = replyFormHtml;
        replyDiv.style.display = 'block';
        currentReplyForm = replyDiv;
        
        // 텍스트 영역에 포커스
        var textarea = replyDiv.querySelector('textarea[name="wr_content"]');
        if (textarea) {
            textarea.focus();
        }
    } else {
        replyDiv.style.display = 'none';
        currentReplyForm = null;
    }
}

function cancel_reply(comment_id) {
    var replyDiv = document.getElementById('reply_form_' + comment_id);
    replyDiv.style.display = 'none';
    currentReplyForm = null;
}

function edit_comment(comment_id) {
    // 수정 기능은 추후 구현
    alert('댓글 수정 기능은 추후 구현 예정입니다.');
}

// 댓글 폼 제출 검증 함수
function comment_submit(form) {
    var content = form.querySelector('textarea[name="wr_content"]').value.trim();
    if (!content) {
        alert('댓글 내용을 입력하세요.');
        return false;
    }
    
    <?php if (!$member['mb_id']): ?>
    var name = form.querySelector('input[name="wr_name"]');
    var password = form.querySelector('input[name="wr_password"]');
    
    if (name && !name.value.trim()) {
        alert('이름을 입력하세요.');
        name.focus();
        return false;
    }
    
    if (password && !password.value) {
        alert('비밀번호를 입력하세요.');
        password.focus();
        return false;
    }
    <?php endif; ?>
    
    return true;
}

// 페이지 로드 시 초기화
document.addEventListener('DOMContentLoaded', function() {
    // 기존 댓글 폼들에 이벤트 리스너 추가 (이미 onsubmit이 있으므로 생략)
    console.log('다중 댓글 뷰 초기화 완료');
});
</script>

</body>
</html>