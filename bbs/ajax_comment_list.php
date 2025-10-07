<?php
include_once('./_common.php');
include_once('../lib/comment.lib.php');

$bo_table = clean_xss_tags($_GET['bo_table']);
$wr_id = (int)$_GET['wr_id'];

if (!$bo_table || !$wr_id) {
    exit('잘못된 요청입니다.');
}

$board = get_board_db($bo_table, true);
if (!$board['bo_table']) {
    exit('게시판이 존재하지 않습니다.');
}

$write_table = $g5['write_prefix'] . $bo_table;

// 게시글 정보 가져오기
$write = get_write($write_table, $wr_id);
if (!$write['wr_id']) {
    exit('게시글이 존재하지 않습니다.');
}

// 댓글 목록 가져오기
$comments = get_comment_list($bo_table, $wr_id, $board, $write, $member, $config);

if (empty($comments)) {
    echo '<div style="padding: 10px; color: #666; text-align: center;">등록된 댓글이 없습니다.</div>';
    exit;
}

foreach ($comments as $comment): 
    $depth = $comment['depth'];
    $indent = $depth * 20;
    $bg_color = ($depth % 2 == 0) ? '#f8f9fa' : '#ffffff';
    $border_color = ($depth > 0) ? '#dee2e6' : '#e9ecef';
?>
<div data-comment-id="<?php echo $comment['wr_id']; ?>" style="margin-left: <?php echo $indent; ?>px; border-left: 2px solid <?php echo $border_color; ?>; background-color: <?php echo $bg_color; ?>; margin-bottom: 5px; padding: 10px; border-radius: 5px;">
    <div style="font-size: 12px; color: #666; margin-bottom: 5px;">
        <strong><?php echo $comment['wr_name']; ?></strong>
        <span style="margin-left: 10px;"><?php echo $comment['wr_datetime']; ?></span>
        <?php if ($depth > 0): ?>
            <span style="color: #007cba; margin-left: 5px;">↳ 답글</span>
        <?php endif; ?>
    </div>
    
    <div class="comment-content" style="margin-bottom: 8px; line-height: 1.4;">
        <?php echo nl2br(get_text($comment['wr_content'], 1)); ?>
    </div>
    
    <div style="font-size: 11px;">
        <?php if ($board['bo_comment_level'] <= $member['mb_level']): ?>
            <button type="button" onclick="reply_comment('<?php echo $wr_id; ?>', '<?php echo $comment['wr_id']; ?>', '<?php echo $comment['wr_comment']; ?>', '<?php echo $comment['wr_comment_reply']; ?>')" 
                    style="padding: 2px 8px; background: #007cba; color: white; border: none; border-radius: 3px; font-size: 11px; cursor: pointer; margin-right: 5px;">
                답글
            </button>
        <?php endif; ?>
        
        <?php if (($member['mb_id'] && $member['mb_id'] == $comment['mb_id']) || $is_admin): ?>
            <button type="button" onclick="edit_comment('<?php echo $comment['wr_id']; ?>', '<?php echo addslashes(get_text($comment['wr_content'], 0)); ?>', '<?php echo $wr_id; ?>')" 
                    style="padding: 2px 8px; background: #6c757d; color: white; border: none; border-radius: 3px; font-size: 11px; cursor: pointer; margin-right: 5px;">
                수정
            </button>
            <button type="button" onclick="delete_comment('<?php echo $comment['wr_id']; ?>', '<?php echo $wr_id; ?>', <?php echo empty($comment['mb_id']) ? 'true' : 'false'; ?>)" 
                    style="padding: 2px 8px; background: #dc3545; color: white; border: none; border-radius: 3px; font-size: 11px; cursor: pointer;">
                삭제
            </button>
        <?php endif; ?>
    </div>
    
    <div id="reply_<?php echo $comment['wr_id']; ?>" style="display: none; margin-top: 10px; padding: 10px; background: #f1f3f4; border-radius: 3px;"></div>
</div>
<?php endforeach; ?>