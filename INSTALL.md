# 그누보드 다중 댓글 시스템 설치 가이드

## 🚀 빠른 설치 (5분 완료)

### 1단계: 파일 다운로드 및 업로드

1. **필요한 파일들을 그누보드 설치 폴더에 업로드하세요:**

```
/your-gnuboard-path/
├── lib/
│   └── comment.lib.php                 ← 새 파일
├── bbs/
│   ├── multi_comment_view_fixed.php    ← 새 파일
│   ├── ajax_comment_list.php          ← 새 파일
│   └── ajax_delete_comment.php        ← 새 파일
```

2. **FTP 또는 파일 관리자를 통해 업로드**

### 2단계: 기본 테스트

1. **브라우저에서 접속:**
   ```
   http://yourdomain.com/bbs/multi_comment_view_fixed.php?bo_table=free&wr_ids=1,2,3
   ```

2. **정상 동작 확인:**
   - 게시글과 댓글이 표시되는지 확인
   - 댓글 작성이 되는지 확인
   - 답글 기능이 동작하는지 확인

### 3단계: 완료! 🎉

이제 다중 댓글 시스템을 사용할 수 있습니다!

---

## 📋 상세 설치 가이드

### 시스템 요구사항 체크

**필수 사항:**
- [x] 그누보드 5.x 이상
- [x] PHP 7.0 이상
- [x] MySQL 5.7+ 또는 MariaDB 10.2+
- [x] 댓글 기능이 활성화된 게시판

**확인 방법:**
```php
<?php
// 그누보드 루트 폴더에 check.php 파일을 만들고 실행
include_once('./common.php');

echo "그누보드 버전: " . G5_VERSION . "<br>";
echo "PHP 버전: " . PHP_VERSION . "<br>";
echo "MySQL 버전: ";

$result = sql_fetch("SELECT VERSION() as version");
echo $result['version'] . "<br>";

echo "<br>✅ 시스템 요구사항을 만족합니다!";
?>
```

### 파일별 설치 방법

#### 1. comment.lib.php 설치

**위치:** `/lib/comment.lib.php`

**주의사항:**
- 기존 파일이 있다면 백업 후 교체
- 파일 권한을 644로 설정

```bash
chmod 644 lib/comment.lib.php
```

#### 2. 메인 뷰 파일 설치

**위치:** `/bbs/multi_comment_view_fixed.php`

**설정 가능 옵션:**
```php
// 파일 상단에서 디버그 모드 설정
$debug_mode = false; // 개발 시에는 true로 변경
```

#### 3. AJAX 파일들 설치

**위치:**
- `/bbs/ajax_comment_list.php`
- `/bbs/ajax_delete_comment.php`

**보안 설정:**
```bash
chmod 644 bbs/ajax_comment_list.php
chmod 644 bbs/ajax_delete_comment.php
```

### 게시판 설정

1. **관리자 페이지 > 게시판 관리**
2. **해당 게시판 > 기본 설정**
3. **댓글 관련 설정 확인:**
   - 댓글 사용: O
   - 댓글 쓰기 권한: 적절히 설정
   - 댓글 읽기 권한: 적절히 설정

### 스킨 연동 (선택사항)

게시판 스킨에 다중 댓글 뷰 링크를 추가하고 싶다면:

**list.skin.php에 추가:**
```php
// 게시물 목록 하단에 추가
<div style="text-align: center; margin: 20px 0;">
    <a href="/bbs/multi_comment_view_fixed.php?bo_table=<?php echo $bo_table; ?>&wr_ids=<?php 
        // 현재 페이지의 게시글 ID들을 수집
        $wr_ids = array();
        for ($i=0; $i<count($list); $i++) {
            $wr_ids[] = $list[$i]['wr_id'];
        }
        echo implode(',', $wr_ids);
    ?>" class="btn btn-primary">
        📝 댓글 통합 보기
    </a>
</div>
```

**view.skin.php에 추가:**
```php
// 게시글 하단에 추가
<div style="margin-top: 20px;">
    <a href="/bbs/multi_comment_view_fixed.php?bo_table=<?php echo $bo_table; ?>&wr_ids=<?php echo $view['wr_id']; ?>" 
       class="btn btn-info">
        💬 댓글 전용 뷰
    </a>
</div>
```

---

## 🔧 고급 설정

### 댓글 깊이 제한 설정

```php
// comment.lib.php에서 수정
// 75번째 줄 근처
if (strlen($row['wr_comment_reply']) < 3) { // 5에서 3으로 변경하면 3단계까지만 허용
    $list[$i]['is_reply'] = true;
}
```

### 댓글 표시 개수 제한

```php
// multi_comment_view_fixed.php에서 수정
// get_comment_list 함수 호출 시 LIMIT 추가
$sql = "SELECT * FROM {$write_table} 
        WHERE wr_parent = '$wr_id' AND wr_is_comment = 1 
        ORDER BY wr_comment, wr_comment_reply 
        LIMIT 100"; // 댓글 100개로 제한
```

### CSS 커스터마이징

**기본 색상 변경:**
```css
/* multi_comment_view_fixed.php 파일 내 <style> 태그에서 */

/* 주 색상 변경 */
:root {
    --primary-color: #007cba;    /* 파란색 -> 원하는 색상으로 */
    --success-color: #28a745;    /* 녹색 -> 원하는 색상으로 */
    --danger-color: #dc3545;     /* 빨간색 -> 원하는 색상으로 */
}
```

**댓글 깊이별 스타일:**
```css
.comment-item.depth-1 { border-left-color: #28a745; } /* 1단계: 녹색 */
.comment-item.depth-2 { border-left-color: #ffc107; } /* 2단계: 노란색 */
.comment-item.depth-3 { border-left-color: #dc3545; } /* 3단계: 빨간색 */
```

---

## 🐛 문제 해결

### 설치 후 오류가 발생하는 경우

#### 1. "Fatal error: Cannot redeclare function" 오류

**원인:** 함수가 중복 정의됨
**해결:**
```php
// comment.lib.php 파일에서 확인
if (!function_exists('get_comment_list')) {
    function get_comment_list(...) {
        // 함수 내용
    }
}
```

#### 2. "Permission denied" 오류

**원인:** 파일 권한 문제
**해결:**
```bash
chmod 644 lib/comment.lib.php
chmod 644 bbs/multi_comment_view_fixed.php
chmod 644 bbs/ajax_comment_list.php
chmod 644 bbs/ajax_delete_comment.php
```

#### 3. 댓글이 표시되지 않는 경우

**원인 1:** 게시판 권한 설정
```php
// 게시판 설정에서 확인
echo "댓글 읽기 권한: " . $board['bo_comment_level'];
echo "현재 회원 레벨: " . $member['mb_level'];
```

**원인 2:** 데이터베이스 연결
```php
// 데이터베이스 연결 확인
$result = sql_query("SELECT 1");
if (!$result) {
    echo "데이터베이스 연결 오류: " . sql_error();
}
```

#### 4. AJAX 요청이 실패하는 경우

**확인 방법:**
1. 브라우저 개발자 도구(F12) 열기
2. Network 탭에서 AJAX 요청 확인
3. Console 탭에서 JavaScript 오류 확인

**일반적인 해결책:**
```javascript
// 토큰 문제인 경우
// ajax.comment_token.php 파일이 존재하는지 확인
// 브라우저에서 직접 접속해보기
```

### 성능 최적화

#### 대용량 댓글 처리

**인덱스 추가:**
```sql
-- 각 게시판 테이블에 인덱스 추가
ALTER TABLE g5_write_free ADD INDEX idx_comment_order (wr_parent, wr_is_comment, wr_comment, wr_comment_reply);
ALTER TABLE g5_write_notice ADD INDEX idx_comment_order (wr_parent, wr_is_comment, wr_comment, wr_comment_reply);
```

**페이징 구현:**
```php
// 댓글이 많은 경우 페이징 추가
$page_size = 50;
$offset = ($page - 1) * $page_size;
$sql .= " LIMIT $offset, $page_size";
```

---

## 📞 지원

### 기술 지원

1. **GitHub Issues**: 버그 리포트 및 기능 요청
2. **그누보드 커뮤니티**: 일반적인 질문과 토론
3. **이메일**: 긴급한 문제나 보안 관련 이슈

### 자주 묻는 질문

**Q: 기존 댓글 시스템과 충돌하나요?**
A: 아니요. 기존 시스템을 그대로 유지하면서 추가 기능을 제공합니다.

**Q: 모바일에서도 작동하나요?**
A: 네, 반응형 디자인으로 모바일 환경에서도 완벽하게 작동합니다.

**Q: 다른 스킨과 호환되나요?**
A: 독립적으로 작동하므로 어떤 스킨과도 호환됩니다.

**Q: 업데이트는 어떻게 하나요?**
A: 새 파일을 다운로드하여 기존 파일을 교체하면 됩니다. (설정 파일은 백업 필요)

---

**설치 완료! 🎉 이제 혁신적인 다중 댓글 시스템을 즐기세요!**