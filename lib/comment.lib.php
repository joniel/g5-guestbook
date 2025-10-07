<?php
if (!defined('_GNUBOARD_')) exit; // 개별 페이지 접근 불가

// 중복 함수 선언 방지
if (!function_exists('get_comment_list')) {

    /**
     * 댓글 데이터를 가져와서 처리하는 함수
     * @param string $bo_table 게시판 테이블명
     * @param int $wr_id 게시글 번호
     * @param array $board 게시판 설정 배열
     * @param array $write 게시글 정보 배열
     * @param array $member 회원 정보 배열
     * @param array $config 환경설정 배열
     * @param string $stx 검색어
     * @param bool $is_admin 관리자 여부
     * @param int $page 현재 페이지
     * @param string $qstr 쿼리 스트링
     * @return array 처리된 댓글 목록 배열
     */
    function get_comment_list($bo_table, $wr_id, $board, $write, $member, $config, $stx = '', $is_admin = false, $page = 1, $qstr = '')
    {
        global $g5;

        $write_table = $g5['write_prefix'] . $bo_table;
        $list = array();

        // 댓글 작성 권한 체크
        $is_comment_write = false;
        $member_level = isset($member['mb_level']) ? $member['mb_level'] : 1;
        $comment_level = isset($board['bo_comment_level']) ? $board['bo_comment_level'] : 1;
        if ($member_level >= $comment_level) {
            $is_comment_write = true;
        }

        // 댓글 데이터 조회
        $sql = "SELECT * FROM {$write_table} WHERE wr_parent = '{$wr_id}' AND wr_is_comment = 1 ORDER BY wr_comment, wr_comment_reply";
        $result = sql_query($sql);

        for ($i = 0; $row = sql_fetch_array($result); $i++) {
            $list[$i] = $row;

            // 작성자명 처리
            $cut_name_len = isset($config['cf_cut_name']) ? $config['cf_cut_name'] : 20;
            $tmp_name = get_text(cut_str($row['wr_name'], $cut_name_len));
            $use_sideview = isset($board['bo_use_sideview']) ? $board['bo_use_sideview'] : 0;
            if ($use_sideview) {
                $list[$i]['name'] = get_sideview($row['mb_id'], $tmp_name, $row['wr_email'], $row['wr_homepage']);
            } else {
                $list[$i]['name'] = '<span class="' . ($row['mb_id'] ? 'member' : 'guest') . '">' . $tmp_name . '</span>';
            }

            // 댓글 내용 처리
            $list[$i]['content'] = $list[$i]['content1'] = '비밀글 입니다.';
            $write_mb_id = isset($write['mb_id']) ? $write['mb_id'] : '';
            $row_mb_id = isset($row['mb_id']) ? $row['mb_id'] : '';
            $member_mb_id = isset($member['mb_id']) ? $member['mb_id'] : '';
            
            if (
                !strstr($row['wr_option'], 'secret') ||
                $is_admin ||
                ($write_mb_id === $member_mb_id && $member_mb_id) ||
                ($row_mb_id === $member_mb_id && $member_mb_id)
            ) {

                $list[$i]['content1'] = $row['wr_content'];
                $list[$i]['content'] = conv_content($row['wr_content'], 0, 'wr_content');
                $list[$i]['content'] = search_font($stx, $list[$i]['content']);
            } else {
                $ss_name = 'ss_secret_comment_' . $bo_table . '_' . $list[$i]['wr_id'];
                if (!get_session($ss_name)) {
                    $list[$i]['content'] = '<a href="' . G5_BBS_URL . '/password.php?w=sc&amp;bo_table=' . $bo_table . '&amp;wr_id=' . $list[$i]['wr_id'] . $qstr . '" class="s_cmt">댓글내용 확인</a>';
                } else {
                    $list[$i]['content'] = conv_content($row['wr_content'], 0, 'wr_content');
                    $list[$i]['content'] = search_font($stx, $list[$i]['content']);
                }
            }

            // 날짜 처리
            $list[$i]['datetime'] = substr($row['wr_datetime'], 2, 14);

            // IP 주소 처리
            $list[$i]['ip'] = $row['wr_ip'];
            if (!$is_admin) {
                $list[$i]['ip'] = preg_replace("/([0-9]+).([0-9]+).([0-9]+).([0-9]+)/", G5_IP_DISPLAY, $row['wr_ip']);
            }

            // 댓글 깊이 계산 (답글 인덴트용)
            $list[$i]['depth'] = strlen($row['wr_comment_reply']);
            $list[$i]['indent_style'] = 'margin-left: ' . ($list[$i]['depth'] * 20) . 'px;';
            
            // 답글 표시를 위한 추가 정보
            $list[$i]['wr_comment'] = $row['wr_comment'];
            $list[$i]['wr_comment_reply'] = $row['wr_comment_reply'];

            // 권한 설정 초기화
            $list[$i]['is_reply'] = false;
            $list[$i]['is_edit'] = false;
            $list[$i]['is_del'] = false;

            // 댓글 작성/수정/삭제 권한 체크
            if ($is_comment_write || $is_admin) {
                $token = '';

                if ($member['mb_id']) {
                    if ($row['mb_id'] === $member['mb_id'] || $is_admin) {
                        set_session('ss_delete_comment_' . $row['wr_id'] . '_token', $token = uniqid(time()));
                        $list[$i]['del_link'] = G5_BBS_URL . '/delete_comment.php?bo_table=' . $bo_table . '&amp;comment_id=' . $row['wr_id'] . '&amp;token=' . $token . '&amp;page=' . $page . $qstr;
                        $list[$i]['is_edit'] = true;
                        $list[$i]['is_del'] = true;
                    }
                } else {
                    if (!$row['mb_id']) {
                        $list[$i]['del_link'] = G5_BBS_URL . '/password.php?w=x&amp;bo_table=' . $bo_table . '&amp;comment_id=' . $row['wr_id'] . '&amp;page=' . $page . $qstr;
                        $list[$i]['is_del'] = true;
                    }
                }

                // 답글 가능 여부 (5단계 제한)
                if (strlen($row['wr_comment_reply']) < 5) {
                    $list[$i]['is_reply'] = true;
                }
            }

            // 답변있는 댓글은 수정, 삭제 불가 (관리자 제외)
            if ($i > 0 && !$is_admin) {
                if ($row['wr_comment_reply']) {
                    $tmp_comment_reply = substr($row['wr_comment_reply'], 0, strlen($row['wr_comment_reply']) - 1);
                    if ($tmp_comment_reply == $list[$i - 1]['wr_comment_reply']) {
                        $list[$i - 1]['is_edit'] = false;
                        $list[$i - 1]['is_del'] = false;
                    }
                }
            }
        }

        return $list;
    }

    /**
     * 다중 게시글의 댓글을 한번에 가져오는 함수
     * @param string $bo_table 게시판 테이블명
     * @param array $wr_ids 게시글 번호 배열
     * @param array $board 게시판 설정 배열
     * @param array $member 회원 정보 배열
     * @param array $config 환경설정 배열
     * @param string $stx 검색어
     * @param bool $is_admin 관리자 여부
     * @param int $page 현재 페이지
     * @param string $qstr 쿼리 스트링
     * @return array 게시글별 댓글 목록 배열
     */
    function get_multi_comment_list($bo_table, $wr_ids, $board, $member, $config, $stx = '', $is_admin = false, $page = 1, $qstr = '')
    {
        $multi_comments = array();

        foreach ($wr_ids as $wr_id) {
            // 각 게시글 정보 가져오기
            $write = get_write_info($bo_table, $wr_id);
            if ($write) {
                $multi_comments[$wr_id] = get_comment_list(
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
            }
        }

        return $multi_comments;
    }

    /**
     * 댓글 작성 폼 데이터를 생성하는 함수
     * @param string $bo_table 게시판 테이블명
     * @param int $wr_id 게시글 번호
     * @param array $board 게시판 설정 배열
     * @param array $member 회원 정보 배열
     * @param bool $is_guest 비회원 여부
     * @return array 댓글 폼 데이터
     */
    function get_comment_form_data($bo_table, $wr_id, $board, $member, $is_guest = false)
    {
        global $config;

        // 캡차 HTML 생성
        $captcha_html = "";
        $bo_comment_level = isset($board['bo_comment_level']) ? $board['bo_comment_level'] : 1;
        if ($is_guest && $bo_comment_level < 2) {
            include_once(G5_CAPTCHA_PATH . '/captcha.lib.php');
            $captcha_html = captcha_html('_comment');
        }

        // 댓글수 제한 설정
        $comment_min = $comment_max = 0;
        $admin_level = isset($config['cf_admin_level']) ? $config['cf_admin_level'] : 10;
        $member_level = isset($member['mb_level']) ? $member['mb_level'] : 1;
        if (!($member_level >= $admin_level)) {
            $comment_min = isset($board['bo_comment_min']) ? (int)$board['bo_comment_min'] : 0;
            $comment_max = isset($board['bo_comment_max']) ? (int)$board['bo_comment_max'] : 0;
        }

        $form_data = array(
            'action_url' => https_url(G5_BBS_DIR) . "/write_comment_update.php",
            'common_url' => short_url_clean(G5_BBS_URL . '/board.php?bo_table=' . $bo_table . '&wr_id=' . $wr_id),
            'captcha_html' => $captcha_html,
            'comment_min' => $comment_min,
            'comment_max' => $comment_max,
            'bo_table' => $bo_table,
            'wr_id' => $wr_id
        );

        return $form_data;
    }

    /**
     * 게시글 정보를 가져오는 헬퍼 함수
     * @param string $bo_table 게시판 테이블명
     * @param int $wr_id 게시글 번호
     * @return array|false 게시글 정보 배열 또는 false
     */
    function get_write_info($bo_table, $wr_id)
    {
        global $g5;

        $write_table = $g5['write_prefix'] . $bo_table;
        $sql = "SELECT * FROM {$write_table} WHERE wr_id = '{$wr_id}'";
        $result = sql_query($sql);

        if ($row = sql_fetch_array($result)) {
            return $row;
        }

        return false;
    }
} // end of function_exists check
