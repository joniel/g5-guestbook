<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 댓글 라이브러리 포함
include_once(G5_LIB_PATH.'/comment.lib.php');

$c_id = isset($_GET['c_id']) ? preg_replace('/[\'",]/', '', clean_xss_tags($_GET['c_id'], 1, 1)) : '';
$c_wr_content = '';

@include_once($board_skin_path.'/view_comment.head.skin.php');

// 댓글 목록 가져오기
$list = get_comment_list(
    $bo_table,
    $wr_id, 
    $board, 
    $write, 
    $member, 
    $config, 
    $stx, 
    $is_admin, 
    $page, 
    $qstr
);

// 댓글 작성 권한 체크
$is_comment_write = false;
if ($member['mb_level'] >= $board['bo_comment_level']) {
    $is_comment_write = true;
}

// 댓글 폼 데이터 생성
$comment_form = get_comment_form_data($bo_table, $wr_id, $board, $member, !$member['mb_id']);

// 기존 변수들 호환성을 위해 유지
$comment_min = $comment_form['comment_min'];
$comment_max = $comment_form['comment_max'];
$comment_action_url = $comment_form['action_url'];
$comment_common_url = $comment_form['common_url'];
$captcha_html = $comment_form['captcha_html'];

// 댓글 스킨 출력
include_once($board_skin_path.'/view_comment.skin.php');

// 비회원용 MD5 스크립트
if (!$member['mb_id']) {
    echo '<script src="'.G5_JS_URL.'/md5.js"></script>'."\n";
}

@include_once($board_skin_path.'/view_comment.tail.skin.php');
?>