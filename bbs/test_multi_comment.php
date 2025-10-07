<?php
// 그누보드 기본 설정 로드
include_once('./_common.php');

// 에러 출력 활성화
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>다중 댓글 뷰 테스트</h1>";

$bo_table = isset($_GET['bo_table']) ? preg_replace('/[^a-z0-9_]/i', '', $_GET['bo_table']) : '';
$wr_ids_str = isset($_GET['wr_ids']) ? $_GET['wr_ids'] : '';

echo "<p>bo_table: {$bo_table}</p>";
echo "<p>wr_ids: {$wr_ids_str}</p>";

if (!$bo_table || !$wr_ids_str) {
    die('<p style="color:red;">필수 매개변수가 없습니다.</p>');
}

// 게시판 정보 확인
$board = get_board_db($bo_table, true);
if (!$board) {
    die('<p style="color:red;">존재하지 않는 게시판입니다: ' . $bo_table . '</p>');
}

echo "<p>게시판 이름: {$board['bo_subject']}</p>";

// 게시글 ID 배열 변환
$wr_ids = explode(',', $wr_ids_str);
$wr_ids = array_map('intval', $wr_ids);
$wr_ids = array_filter($wr_ids); // 0 제거

echo "<p>처리할 게시글 ID: " . implode(', ', $wr_ids) . "</p>";

// 각 게시글과 댓글 확인
$write_table = $g5['write_prefix'] . $bo_table;

foreach ($wr_ids as $wr_id) {
    echo "<hr>";
    echo "<h3>게시글 #{$wr_id}</h3>";
    
    // 게시글 정보 가져오기
    $sql = "SELECT * FROM {$write_table} WHERE wr_id = '{$wr_id}'";
    $result = sql_query($sql);
    $write = sql_fetch_array($result);
    
    if (!$write) {
        echo "<p style='color:red;'>게시글을 찾을 수 없습니다.</p>";
        continue;
    }
    
    echo "<p><strong>제목:</strong> " . get_text($write['wr_subject']) . "</p>";
    echo "<div style='border:1px solid #ddd; padding:10px; margin:10px 0;'>";
    echo conv_content($write['wr_content'], 0);
    echo "</div>";
    
    // 댓글 가져오기
    $comment_sql = "SELECT * FROM {$write_table} WHERE wr_parent = '{$wr_id}' AND wr_is_comment = 1 ORDER BY wr_comment, wr_comment_reply";
    $comment_result = sql_query($comment_sql);
    
    $comment_count = sql_num_rows($comment_result);
    echo "<p><strong>댓글 수:</strong> {$comment_count}개</p>";
    
    if ($comment_count > 0) {
        echo "<div style='margin-left:20px;'>";
        while ($comment = sql_fetch_array($comment_result)) {
            echo "<div style='border-left:3px solid #007cba; padding:5px 10px; margin:5px 0; background:#f9f9f9;'>";
            echo "<div style='font-size:12px; color:#666;'>";
            echo get_text($comment['wr_name']) . " | " . substr($comment['wr_datetime'], 2, 14);
            echo "</div>";
            echo "<div style='margin-top:5px;'>";
            echo conv_content($comment['wr_content'], 0);
            echo "</div>";
            echo "</div>";
        }
        echo "</div>";
    } else {
        echo "<p style='margin-left:20px; color:#999;'>등록된 댓글이 없습니다.</p>";
    }
}

echo "<hr>";
echo "<p><a href='?bo_table=free&wr_ids=1,2,3'>테스트 링크 (free 게시판, 1,2,3번 글)</a></p>";
?>