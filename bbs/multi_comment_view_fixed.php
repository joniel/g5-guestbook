<?php
// 그누보드 기본 설정 로드
include_once('./_common.php');

// 운영 환경에서는 에러 출력 비활성화
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// 기본 변수들 초기화
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$sca = isset($_GET['sca']) ? clean_xss_tags($_GET['sca'], 1, 1) : '';
$sfl = isset($_GET['sfl']) ? clean_xss_tags($_GET['sfl'], 1, 1) : '';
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
// $debug_mode = false;

if (!$bo_table || !$wr_ids_str) {
    die('필수 매개변수가 없습니다. bo_table: ' . $bo_table . ', wr_ids: ' . $wr_ids_str);
}

// 게시판 설정 가져오기
$board = get_board_db($bo_table, true);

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
    body {
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        line-height: 1.6;
        color: #333;
        background-color: #f8f9fa;
    }
    
    .multi-post {
        border: 1px solid #dee2e6;
        margin: 25px auto;
        padding: 20px;
        border-radius: 8px;
        background: white;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        max-width: 1000px;
    }
    
    .post-title {
        font-size: 20px;
        font-weight: 600;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 2px solid #007cba;
        color: #333;
    }
    
    .post-title span {
        font-size: 14px;
        font-weight: normal;
        color: #6c757d;
    }
    
    .comment-list {
        margin: 20px 0;
    }
    
    .comment-item {
        padding: 15px;
        border-left: 4px solid #007cba;
        margin: 10px 0;
        background: white;
        border-radius: 6px;
        border: 1px solid #e9ecef;
        transition: all 0.2s ease;
        position: relative;
    }
    
    .comment-item:hover {
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        transform: translateY(-1px);
    }
    
    .comment-item.depth-1 {
        border-left-color: #28a745;
        background: linear-gradient(135deg, #f8fff9 0%, #ffffff 100%);
    }
    
    .comment-item.depth-2 {
        border-left-color: #ffc107;
        background: linear-gradient(135deg, #fffef8 0%, #ffffff 100%);
    }
    
    .comment-item.depth-3 {
        border-left-color: #dc3545;
        background: linear-gradient(135deg, #fff8f8 0%, #ffffff 100%);
    }
    
    .comment-meta {
        font-size: 13px;
        color: #6c757d;
        margin-bottom: 8px;
        padding-bottom: 6px;
        border-bottom: 1px solid #f1f3f4;
        font-weight: 500;
    }
    
    .comment-content {
        line-height: 1.7;
        margin-bottom: 12px;
        color: #333;
        font-size: 14px;
    }
    
    .comment-actions {
        margin-top: 8px;
        font-size: 12px;
    }
    
    .comment-actions a {
        display: inline-block;
        margin-right: 12px;
        padding: 5px 10px;
        border-radius: 4px;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.2s ease;
    }
    
    .comment-actions a:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    .comment-form {
        margin-top: 20px;
        padding: 20px;
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-radius: 8px;
        border: 1px solid #dee2e6;
    }
    
    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 500;
        text-decoration: none;
        display: inline-block;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.15);
    }
    
    .btn-primary {
        background: linear-gradient(135deg, #007cba 0%, #005a85 100%);
        color: white;
    }
    
    .btn-success {
        background: linear-gradient(135deg, #28a745 0%, #1e7e34 100%);
        color: white;
    }
    
    .btn-secondary {
        background: linear-gradient(135deg, #6c757d 0%, #545b62 100%);
        color: white;
    }
    
    .btn-danger {
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        color: white;
    }
    
    .btn-sm {
        padding: 4px 12px;
        font-size: 12px;
    }
    
    .form-control {
        width: 100%;
        padding: 12px 16px;
        border: 2px solid #e9ecef;
        border-radius: 6px;
        font-size: 14px;
        transition: all 0.2s ease;
        font-family: inherit;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #007cba;
        box-shadow: 0 0 0 3px rgba(0, 124, 186, 0.1);
    }
    
    .no-comments {
        text-align: center;
        color: #6c757d;
        padding: 40px 20px;
        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
        border-radius: 8px;
        border: 2px dashed #dee2e6;
        font-style: italic;
        font-size: 16px;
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
    
    <div id="comment_section_<?php echo $wr_id; ?>" class="comment-list">
        <?php if (empty($comments)): ?>
            <div class="no-comments">등록된 댓글이 없습니다.</div>
        <?php else: ?>
            <?php foreach ($comments as $comment): ?>
                <div class="comment-item <?php echo $comment['depth'] > 0 ? 'depth-'.min($comment['depth'], 3) : ''; ?>" 
                     data-comment-id="<?php echo $comment['wr_id']; ?>" 
                     style="<?php echo $comment['indent_style']; ?>">
                    <?php if ($comment['depth'] > 0): ?>
                        <div style="margin-bottom: 3px; font-size: 11px; color: #888;">
                            <?php echo str_repeat('└', $comment['depth']); ?> 답글
                        </div>
                    <?php endif; ?>
                    <div class="comment-meta">
                        <?php echo $comment['name']; ?> | 
                        <?php echo $comment['datetime']; ?> | 
                        IP: <?php echo $comment['ip']; ?> |
                        <small style="color: #999;">
                            ID: <?php echo $comment['wr_id']; ?> | 
                            Comment: <?php echo $comment['wr_comment']; ?> | 
                            Reply: <?php echo $comment['wr_comment_reply']; ?> |
                            Depth: <?php echo $comment['depth']; ?>
                        </small>
                    </div>
                    <div class="comment-content">
                        <?php echo $comment['content']; ?>
                    </div>
                    <?php if ($comment['is_reply'] || $comment['is_edit'] || $comment['is_del']): ?>
                    <div class="comment-actions">
                        <?php if ($comment['is_reply']): ?>
                            <a href="javascript:void(0);" onclick="reply_comment('<?php echo $wr_id; ?>', '<?php echo $comment['wr_id']; ?>', '<?php echo $comment['wr_comment']; ?>', '<?php echo $comment['wr_comment_reply']; ?>')" 
                               style="color: #007cba; background: rgba(0,124,186,0.1);">
                                <i style="margin-right: 3px;">↩️</i> 답글
                            </a>
                        <?php endif; ?>
                        <?php if ($comment['is_edit']): ?>
                            <a href="javascript:void(0);" onclick="edit_comment('<?php echo $comment['wr_id']; ?>', '<?php echo addslashes(get_text($comment['wr_content'], 0)); ?>', '<?php echo $wr_id; ?>')" 
                               style="color: #6c757d; background: rgba(108,117,125,0.1);">
                                <i style="margin-right: 3px;">✏️</i> 수정
                            </a>
                        <?php endif; ?>
                        <?php if ($comment['is_del']): ?>
                            <a href="javascript:void(0);" onclick="delete_comment('<?php echo $comment['wr_id']; ?>', '<?php echo $wr_id; ?>', <?php echo empty($comment['mb_id']) ? 'true' : 'false'; ?>)" 
                               style="color: #dc3545; background: rgba(220,53,69,0.1);">
                                <i style="margin-right: 3px;">🗑️</i> 삭제
                            </a>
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
            <input type="hidden" name="token" value="" id="token_<?php echo $wr_id; ?>">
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
            <input type="hidden" name="url" value="<?php echo G5_BBS_URL; ?>/multi_comment_view_fixed.php?bo_table=<?php echo $bo_table; ?>&wr_ids=<?php echo implode(',', $wr_ids); ?>">
            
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
            
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <button type="submit" class="btn btn-primary">
                    <i style="margin-right: 5px;">💬</i> 댓글 등록
                </button>
                <span style="font-size: 12px; color: #6c757d;">
                    최대 <?php echo number_format($form_data['comment_max'] ?: 10000); ?>자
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
    // 디버깅 정보 출력
    console.log('답글 버튼 클릭:');
    console.log('wr_id:', wr_id);
    console.log('comment_id:', comment_id);
    console.log('wr_comment:', wr_comment);
    console.log('wr_comment_reply:', wr_comment_reply);
    
    // 기존 답글 폼이 있다면 닫기
    if (currentReplyForm) {
        currentReplyForm.style.display = 'none';
    }
    
    var replyDiv = document.getElementById('reply_form_' + comment_id);
    if (replyDiv.style.display === 'none') {
        // 답글 폼 HTML 생성
        console.log('답글 폼 생성 중...');
        console.log('설정될 wr_comment:', wr_comment);
        console.log('설정될 wr_comment_reply:', wr_comment_reply);
        
        replyDiv.innerHTML = 
            '<form method="post" action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" onsubmit="return comment_submit(this);">' +
                '<input type="hidden" name="token" value="">' +
                '<input type="hidden" name="w" value="c">' +
                '<input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">' +
                '<input type="hidden" name="wr_id" value="' + wr_id + '">' +
                '<input type="hidden" name="comment_id" value="' + comment_id + '">' +
                '<input type="hidden" name="wr_comment" value="' + wr_comment + '">' +
                '<input type="hidden" name="wr_comment_reply" value="' + wr_comment_reply + '">' +
                '<input type="hidden" name="page" value="<?php echo $page; ?>">' +
                '<input type="hidden" name="is_good" value="">' +
                '<input type="hidden" name="url" value="<?php echo G5_BBS_URL; ?>/multi_comment_view_fixed.php?bo_table=<?php echo $bo_table; ?>&wr_ids=<?php echo implode(',', $wr_ids); ?>">' +
                '<div style="margin-bottom: 10px;">' +
                    '<textarea name="wr_content" style="width: 100%; height: 60px; padding: 5px; border: 1px solid #ccc;" placeholder="답글을 입력하세요..." required></textarea>' +
                '</div>' +
                <?php if (!$member['mb_id']): ?>
                '<div style="margin-bottom: 10px;">' +
                    '<input type="text" name="wr_name" placeholder="이름" style="width: 70px; margin-right: 5px; padding: 3px;" required>' +
                    '<input type="password" name="wr_password" placeholder="비밀번호" style="width: 70px; padding: 3px;" required>' +
                '</div>' +
                <?php endif; ?>
                '<div style="display: flex; gap: 8px; align-items: center;">' +
                    '<button type="submit" class="btn btn-success btn-sm">💬 답글 등록</button>' +
                    '<button type="button" onclick="cancel_reply(\'' + comment_id + '\')" class="btn btn-secondary btn-sm">❌ 취소</button>' +
                '</div>' +
            '</form>';
        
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

function edit_comment(comment_id, current_content, wr_id) {
    console.log('댓글 수정 시작:', comment_id, 'wr_id:', wr_id);
    
    // 기존 답글 폼이 있다면 닫기
    if (currentReplyForm) {
        currentReplyForm.style.display = 'none';
        currentReplyForm = null;
    }
    
    // 수정 폼이 이미 열려있다면 닫기
    var existingEditForm = document.getElementById('edit_form_' + comment_id);
    if (existingEditForm) {
        existingEditForm.remove();
        return;
    }
    
    // 댓글 내용 영역 찾기
    var commentDiv = document.querySelector('[data-comment-id="' + comment_id + '"]');
    if (!commentDiv) {
        alert('댓글을 찾을 수 없습니다.');
        return;
    }
    
    var contentDiv = commentDiv.querySelector('.comment-content');
    if (!contentDiv) {
        alert('댓글 내용을 찾을 수 없습니다.');
        return;
    }
    
    // 원본 내용 백업
    var originalContent = contentDiv.innerHTML;
    
    // 수정 폼 생성
    var editForm = document.createElement('div');
    editForm.id = 'edit_form_' + comment_id;
    editForm.innerHTML = 
        '<form method="post" action="<?php echo G5_BBS_URL; ?>/write_comment_update.php" onsubmit="return submit_comment_edit(this, \'' + comment_id + '\');">' +
            '<input type="hidden" name="token" value="">' +
            '<input type="hidden" name="w" value="cu">' +
            '<input type="hidden" name="bo_table" value="<?php echo $bo_table; ?>">' +
            '<input type="hidden" name="wr_id" value="' + wr_id + '">' +
            '<input type="hidden" name="comment_id" value="' + comment_id + '">' +
            '<div style="margin-bottom: 8px;">' +
                '<textarea name="wr_content" style="width: 100%; height: 80px; padding: 5px; border: 1px solid #ccc; resize: vertical;" required>' + current_content + '</textarea>' +
            '</div>' +
            '<div style="display: flex; gap: 8px; align-items: center; margin-top: 10px;">' +
                '<button type="submit" class="btn btn-primary btn-sm">✅ 수정 완료</button>' +
                '<button type="button" onclick="cancel_edit(\'' + comment_id + '\', \'' + escape(originalContent) + '\')" class="btn btn-secondary btn-sm">❌ 취소</button>' +
            '</div>' +
        '</form>';
    
    // 기존 내용을 수정 폼으로 교체
    contentDiv.innerHTML = '';
    contentDiv.appendChild(editForm);
    
    // 텍스트 영역에 포커스
    var textarea = editForm.querySelector('textarea[name="wr_content"]');
    if (textarea) {
        textarea.focus();
        textarea.setSelectionRange(textarea.value.length, textarea.value.length);
    }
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
    
    // 토큰 가져오기
    getCommentToken(form);
    return false; // AJAX로 토큰을 가져온 후 폼 제출
}

// 댓글 토큰 가져오기 함수
function getCommentToken(form) {
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?php echo G5_BBS_URL; ?>/ajax.comment_token.php', true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                var response = JSON.parse(xhr.responseText);
                var tokenInput = form.querySelector('input[name="token"]');
                if (tokenInput && response.token) {
                    tokenInput.value = response.token;
                    
                    // AJAX로 댓글 제출
                    submitCommentAjax(form);
                } else {
                    alert('토큰을 가져올 수 없습니다.');
                }
            } catch (e) {
                alert('토큰 처리 중 오류가 발생했습니다.');
            }
        }
    };
    xhr.send();
}

// AJAX로 댓글 제출하는 함수
function submitCommentAjax(form) {
    var formData = new FormData(form);
    
    // 디버깅: 전송될 데이터 확인
    console.log('폼 제출 데이터:');
    for (var pair of formData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', form.action, true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                console.log('답글 제출 성공');
                // 서버가 HTML 페이지를 반환하면 댓글이 성공적으로 등록된 것
                if (xhr.responseText.includes('<!doctype html>')) {
                    console.log('댓글 등록 성공, 실시간 추가');
                    
                    // 폼 초기화
                    form.querySelector('[name="wr_content"]').value = '';
                    
                    // 답글 폼이었다면 닫기
                    if (currentReplyForm) {
                        currentReplyForm.style.display = 'none';
                        currentReplyForm = null;
                    }
                    
                    // 해당 게시글의 댓글 목록만 새로고침
                    var wr_id = form.querySelector('[name="wr_id"]').value;
                    refreshCommentSection(wr_id);
                } else {
                    console.log('서버 응답:', xhr.responseText);
                    alert('예상치 못한 응답입니다.');
                }
            } else {
                alert('댓글 등록 중 오류가 발생했습니다.');
            }
        }
    };
    xhr.send(formData);
}

// 수정 취소 함수
function cancel_edit(comment_id, originalContent) {
    var commentDiv = document.querySelector('[data-comment-id="' + comment_id + '"]');
    if (commentDiv) {
        var contentDiv = commentDiv.querySelector('.comment-content');
        if (contentDiv) {
            contentDiv.innerHTML = unescape(originalContent);
        }
    }
}

// 수정 제출 함수
function submit_comment_edit(form, comment_id) {
    var content = form.querySelector('textarea[name="wr_content"]').value.trim();
    if (!content) {
        alert('댓글 내용을 입력하세요.');
        return false;
    }
    
    // 토큰 가져오기
    getCommentEditToken(form, comment_id);
    return false; // 기본 제출 방지
}

// 댓글 수정용 토큰 가져오기
function getCommentEditToken(form, comment_id) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?php echo G5_BBS_URL; ?>/ajax.comment_token.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                var response = JSON.parse(xhr.responseText);
                var tokenInput = form.querySelector('input[name="token"]');
                if (tokenInput && response.token) {
                    tokenInput.value = response.token;
                    
                    // AJAX로 댓글 수정 제출
                    submitCommentEditAjax(form, comment_id);
                } else {
                    alert('토큰을 가져올 수 없습니다.');
                }
            } catch (e) {
                alert('토큰 처리 중 오류가 발생했습니다.');
            }
        }
    };
    xhr.send();
}

// AJAX로 댓글 수정 제출하는 함수
function submitCommentEditAjax(form, comment_id) {
    var formData = new FormData(form);
    
    console.log('댓글 수정 제출:', comment_id);
    for (var pair of formData.entries()) {
        console.log(pair[0] + ': ' + pair[1]);
    }
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', form.action, true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                console.log('댓글 수정 성공');
                if (xhr.responseText.includes('<!doctype html>')) {
                    console.log('댓글 수정 완료, 실시간 업데이트');
                    
                    // 해당 게시글의 댓글 목록만 새로고침
                    var wr_id = form.querySelector('[name="wr_id"]') ? 
                                form.querySelector('[name="wr_id"]').value : 
                                document.querySelector('input[name="wr_id"]').value;
                    refreshCommentSection(wr_id);
                } else {
                    console.log('서버 응답:', xhr.responseText);
                    alert('예상치 못한 응답입니다.');
                }
            } else {
                alert('댓글 수정 중 오류가 발생했습니다.');
            }
        }
    };
    xhr.send(formData);
}

// 댓글 삭제 함수
function delete_comment(comment_id, wr_id, is_guest_comment) {
    if (!confirm('정말로 이 댓글을 삭제하시겠습니까?')) {
        return false;
    }
    
    var comment_password = '';
    
    // 비회원 댓글인 경우 비밀번호 입력받기
    <?php if (!$member['mb_id']): ?>
    if (is_guest_comment) {
        comment_password = prompt('댓글 비밀번호를 입력하세요:');
        if (!comment_password) {
            alert('비밀번호를 입력해야 삭제할 수 있습니다.');
            return false;
        }
    }
    <?php endif; ?>
    
    console.log('댓글 삭제 요청:', comment_id);
    
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?php echo G5_BBS_URL; ?>/ajax_delete_comment.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        console.log('댓글 삭제 성공');
                        // 해당 게시글의 댓글 목록만 새로고침
                        refreshCommentSection(wr_id);
                        alert('댓글이 삭제되었습니다.');
                    } else {
                        alert(response.message || '댓글 삭제 중 오류가 발생했습니다.');
                    }
                } catch (e) {
                    console.log('서버 응답:', xhr.responseText);
                    alert('서버 응답을 처리할 수 없습니다.');
                }
            } else {
                alert('댓글 삭제 요청이 실패했습니다.');
            }
        }
    };
    
    var params = 'bo_table=<?php echo $bo_table; ?>&comment_id=' + comment_id + '&wr_id=' + wr_id;
    if (comment_password) {
        params += '&comment_password=' + encodeURIComponent(comment_password);
    }
    xhr.send(params);
}

// 특정 게시글의 댓글 섹션만 새로고침하는 함수
function refreshCommentSection(wr_id) {
    console.log('댓글 섹션 새로고침:', wr_id);
    
    // AJAX로 해당 게시글의 댓글 목록만 가져오기
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?php echo G5_BBS_URL; ?>/ajax_comment_list.php?bo_table=<?php echo $bo_table; ?>&wr_id=' + wr_id, true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var commentSection = document.getElementById('comment_section_' + wr_id);
            if (commentSection) {
                commentSection.innerHTML = xhr.responseText;
                console.log('댓글 섹션 업데이트 완료');
            }
        }
    };
    xhr.send();
}

// 페이지 로드 시 초기화
document.addEventListener('DOMContentLoaded', function() {
    console.log('다중 댓글 뷰 초기화 완료');
});
</script>

</body>
</html>