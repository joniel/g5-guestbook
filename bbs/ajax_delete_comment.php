<?php
header('Content-Type: application/json; charset=utf-8');
include_once('./_common.php');

$bo_table = clean_xss_tags($_POST['bo_table']);
$comment_id = (int)$_POST['comment_id'];
$wr_id = (int)$_POST['wr_id'];

try {
    // 기본 검증
    if (!$bo_table || !$comment_id || !$wr_id) {
        throw new Exception('필수 매개변수가 누락되었습니다.');
    }

    $board = get_board_db($bo_table, true);
    if (!$board['bo_table']) {
        throw new Exception('게시판이 존재하지 않습니다.');
    }

    $write_table = $g5['write_prefix'] . $bo_table;

    // 댓글 정보 가져오기
    $sql = "SELECT * FROM {$write_table} WHERE wr_id = '{$comment_id}' AND wr_is_comment = 1";
    $comment = sql_fetch($sql);
    
    if (!$comment) {
        throw new Exception('댓글이 존재하지 않습니다.');
    }

    // 권한 검사
    $can_delete = false;
    
    if ($is_admin) {
        $can_delete = true;
    } else if ($member['mb_id'] && $member['mb_id'] == $comment['mb_id']) {
        $can_delete = true;
    } else if (!$member['mb_id'] && !$comment['mb_id']) {
        // 비회원 댓글의 경우 비밀번호 확인
        $input_password = $_POST['comment_password'] ?? '';
        if (!$input_password) {
            throw new Exception('비회원 댓글 삭제를 위해서는 비밀번호가 필요합니다.');
        }
        
        // 비밀번호 확인
        if (!password_verify($input_password, $comment['wr_password']) && 
            $input_password !== $comment['wr_password']) {
            throw new Exception('비밀번호가 일치하지 않습니다.');
        }
        
        $can_delete = true;
    }

    if (!$can_delete) {
        throw new Exception('댓글을 삭제할 권한이 없습니다.');
    }

    // 답글이 있는지 확인
    $reply_sql = "SELECT COUNT(*) as cnt FROM {$write_table} 
                  WHERE wr_parent = '{$wr_id}' 
                  AND wr_comment = '{$comment['wr_comment']}' 
                  AND wr_comment_reply LIKE '{$comment['wr_comment_reply']}%' 
                  AND wr_comment_reply != '{$comment['wr_comment_reply']}'
                  AND wr_is_comment = 1";
    $reply_count = sql_fetch($reply_sql);

    if ($reply_count['cnt'] > 0) {
        // 답글이 있는 경우 내용만 삭제 표시
        $sql_update = "UPDATE {$write_table} SET 
                       wr_content = '삭제된 댓글입니다.',
                       wr_name = '삭제됨',
                       mb_id = '',
                       wr_password = '',
                       wr_email = '',
                       wr_homepage = ''
                       WHERE wr_id = '{$comment_id}'";
        sql_query($sql_update);
        
        $message = '답글이 있어 댓글 내용만 삭제되었습니다.';
    } else {
        // 답글이 없는 경우 완전 삭제
        $sql_delete = "DELETE FROM {$write_table} WHERE wr_id = '{$comment_id}'";
        sql_query($sql_delete);
        
        // 새글 테이블에서도 삭제
        sql_query("DELETE FROM {$g5['board_new_table']} WHERE bo_table = '{$bo_table}' AND wr_id = '{$comment_id}'");
        
        $message = '댓글이 완전히 삭제되었습니다.';
    }

    // 댓글 수 업데이트
    $comment_count = sql_fetch("SELECT COUNT(*) as cnt FROM {$write_table} WHERE wr_parent = '{$wr_id}' AND wr_is_comment = 1");
    sql_query("UPDATE {$write_table} SET wr_comment = '{$comment_count['cnt']}' WHERE wr_id = '{$wr_id}'");

    echo json_encode([
        'success' => true,
        'message' => $message
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>