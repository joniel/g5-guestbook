# 그누보드 다중 댓글 시스템 (GnuBoard Multi-Comment System)

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![GnuBoard](https://img.shields.io/badge/GnuBoard-5.x-blue.svg)](https://github.com/gnuboard/gnuboard5)
[![PHP](https://img.shields.io/badge/PHP-7.0%2B-purple.svg)](https://php.net)

> **한 페이지에서 여러 게시글의 댓글을 동시에 확인하고 관리할 수 있는 혁신적인 그누보드 확장 모듈**

## 🌟 주요 기능

### ✨ 핵심 기능
- **🎯 다중 게시글 댓글 뷰** - 한 페이지에서 여러 게시글의 댓글을 동시에 표시
- **🔗 무한 답글 시스템** - 답글의 답글을 무제한으로 작성 가능
- **⚡ 실시간 AJAX** - 페이지 새로고침 없이 댓글 작성/수정/삭제
- **🎨 시각적 들여쓰기** - 댓글 깊이에 따른 자동 들여쓰기 및 색상 구분
- **🛡️ 완전한 보안** - 그누보드 토큰 시스템과 권한 체계 준수

### 🚀 고급 기능
- **📝 인라인 수정** - 댓글을 바로 수정할 수 있는 편집 폼
- **🗑️ 안전한 삭제** - 답글이 있는 댓글의 스마트 삭제 처리
- **👥 권한 관리** - 작성자/관리자만 수정/삭제 가능
- **🔐 비회원 지원** - 비밀번호 기반 비회원 댓글 관리
- **📱 반응형 디자인** - 모바일 및 데스크톱 환경 완벽 지원

## 🎥 미리보기

```
게시글 #1: 첫 번째 게시글                        (댓글 5개)
├─ 사용자A: 좋은 글이네요!                        [답글] [수정] [삭제]
│  └─ 사용자B: 동감합니다                         [답글] [수정] [삭제]
│     └─ 사용자C: 저도요!                        [답글] [수정] [삭제]
└─ 사용자D: 유용한 정보 감사합니다                [답글] [수정] [삭제]

게시글 #2: 두 번째 게시글                        (댓글 3개)
├─ 사용자E: 질문이 있습니다                      [답글] [수정] [삭제]
└─ 사용자F: 답변드립니다                         [답글] [수정] [삭제]
```

## 🛠️ 시스템 요구사항

- **그누보드**: 5.x 이상
- **PHP**: 7.0 이상
- **MySQL**: 5.7 이상 또는 MariaDB 10.2 이상
- **웹서버**: Apache 2.4+ 또는 Nginx 1.14+

## 📦 설치 방법

### 1단계: 파일 업로드

```bash
# 그누보드 설치 폴더에 파일들을 업로드하세요
/gnuboard/
├── lib/
│   └── comment.lib.php                 # 댓글 처리 라이브러리
├── bbs/
│   ├── multi_comment_view_fixed.php    # 메인 뷰 파일
│   ├── ajax_comment_list.php          # AJAX 댓글 목록
│   └── ajax_delete_comment.php        # AJAX 댓글 삭제
```

### 2단계: 권한 설정

```bash
chmod 644 lib/comment.lib.php
chmod 644 bbs/multi_comment_view_fixed.php
chmod 644 bbs/ajax_comment_list.php
chmod 644 bbs/ajax_delete_comment.php
```

### 3단계: 설정 확인

1. 그누보드 관리자 페이지 접속
2. 게시판 관리에서 댓글 기능이 활성화되어 있는지 확인
3. 회원 레벨별 댓글 권한 설정 확인

## 🚀 사용 방법

### 기본 사용법

```php
// URL 형식
http://yoursite.com/bbs/multi_comment_view_fixed.php?bo_table=notice&wr_ids=1,2,3,4,5

// 매개변수 설명
// bo_table: 게시판 테이블 이름
// wr_ids: 표시할 게시글 번호들 (쉼표로 구분)
```

### 코드에서 직접 사용

```php
<?php
include_once('./lib/comment.lib.php');

// 다중 게시글 댓글 가져오기
$comments = get_multi_comment_list(
    'notice',           // 게시판 테이블명
    [1, 2, 3, 4, 5],   // 게시글 번호 배열
    $board,            // 게시판 설정
    $member,           // 회원 정보
    $config,           // 환경설정
    '',                // 검색어
    $is_admin,         // 관리자 여부
    1,                 // 페이지
    ''                 // 쿼리 스트링
);
?>
```

### 스킨에서 활용

```php
// 게시판 스킨에서 다중 댓글 링크 생성
echo '<a href="/bbs/multi_comment_view_fixed.php?bo_table='.$bo_table.'&wr_ids='.$wr_id.'">';
echo '댓글 통합 보기</a>';
```

## 🎨 커스터마이징

### CSS 스타일 수정

```css
/* 댓글 깊이별 색상 변경 */
.comment-item.depth-1 {
    border-left-color: #28a745;    /* 1단계: 녹색 */
    background: #f8fff9;
}

.comment-item.depth-2 {
    border-left-color: #ffc107;    /* 2단계: 노란색 */
    background: #fffef8;
}

.comment-item.depth-3 {
    border-left-color: #dc3545;    /* 3단계: 빨간색 */
    background: #fff8f8;
}
```

### JavaScript 이벤트 확장

```javascript
// 댓글 작성 후 커스텀 이벤트
function onCommentSubmitSuccess(wr_id, comment_data) {
    // 커스텀 로직 추가
    console.log('댓글이 성공적으로 등록되었습니다:', comment_data);
    
    // 예: 알림 표시
    showNotification('댓글이 등록되었습니다!');
}
```

## 🔧 API 참조

### 함수 목록

#### `get_multi_comment_list($bo_table, $wr_ids, $board, $member, $config, $stx, $is_admin, $page, $qstr)`
여러 게시글의 댓글을 한 번에 가져옵니다.

**매개변수:**
- `$bo_table` (string): 게시판 테이블명
- `$wr_ids` (array): 게시글 번호 배열
- `$board` (array): 게시판 설정 배열
- `$member` (array): 회원 정보 배열
- `$config` (array): 환경설정 배열
- `$stx` (string): 검색어
- `$is_admin` (bool): 관리자 여부
- `$page` (int): 현재 페이지
- `$qstr` (string): 쿼리 스트링

**반환값:** 게시글별 댓글 배열

#### `get_comment_form_data($bo_table, $wr_id, $board, $member, $is_guest)`
댓글 작성 폼에 필요한 데이터를 생성합니다.

**매개변수:**
- `$bo_table` (string): 게시판 테이블명
- `$wr_id` (int): 게시글 번호
- `$board` (array): 게시판 설정 배열
- `$member` (array): 회원 정보 배열
- `$is_guest` (bool): 비회원 여부

**반환값:** 댓글 폼 데이터 배열

## 🛡️ 보안 고려사항

### CSRF 보호
- 그누보드 기본 토큰 시스템 사용
- 모든 AJAX 요청에 토큰 검증 적용

### 권한 검증
- 댓글 수정/삭제 시 작성자 본인 또는 관리자만 허용
- 비회원 댓글의 경우 비밀번호 검증

### XSS 방지
- 모든 사용자 입력에 대해 `clean_xss_tags()` 적용
- 출력 시 `get_text()` 함수로 안전한 HTML 변환

### SQL Injection 방지
- 모든 데이터베이스 쿼리에서 매개변수 바인딩 사용
- 입력값 검증 및 타입 캐스팅 적용

## 🐛 문제 해결

### 자주 발생하는 문제

#### 댓글이 등록되지 않는 경우
```php
// 1. 게시판 권한 확인
if ($member['mb_level'] < $board['bo_comment_level']) {
    echo '댓글 작성 권한이 없습니다.';
}

// 2. 토큰 확인
if (empty($_SESSION['ss_comment_token'])) {
    echo '토큰이 없습니다. 페이지를 새로고침해주세요.';
}
```

#### AJAX 오류가 발생하는 경우
```javascript
// 브라우저 개발자 도구에서 Network 탭 확인
// Console에서 오류 메시지 확인
console.log('AJAX 오류:', xhr.status, xhr.responseText);
```

#### 답글 구조가 깨지는 경우
```sql
-- 데이터베이스에서 댓글 구조 확인
SELECT wr_id, wr_comment, wr_comment_reply, wr_content 
FROM g5_write_[게시판명] 
WHERE wr_parent = [게시글번호] AND wr_is_comment = 1
ORDER BY wr_comment, wr_comment_reply;
```

## 📈 성능 최적화

### 데이터베이스 최적화
```sql
-- 댓글 테이블에 인덱스 추가
ALTER TABLE g5_write_[게시판명] ADD INDEX idx_comment (wr_parent, wr_is_comment, wr_comment, wr_comment_reply);
```

### 캐싱 적용
```php
// 댓글 수가 많은 경우 캐싱 고려
$cache_key = "multi_comment_{$bo_table}_" . implode('_', $wr_ids);
$comments = get_cache($cache_key);

if (!$comments) {
    $comments = get_multi_comment_list(...);
    set_cache($cache_key, $comments, 300); // 5분 캐시
}
```

## 🤝 기여하기

### 버그 리포트
1. GitHub Issues에서 버그 리포트 작성
2. 재현 가능한 최소 예제 제공
3. 환경 정보 (PHP 버전, 그누보드 버전 등) 포함

### 기능 제안
1. 새로운 기능에 대한 상세한 설명
2. 사용 사례와 예상 효과
3. 가능하면 프로토타입이나 mockup 제공

### 코드 기여
1. Fork 후 기능 브랜치 생성
2. 코딩 스타일 가이드 준수
3. 테스트 코드 포함
4. Pull Request 작성

## 📜 라이센스

이 프로젝트는 **MIT 라이센스** 하에 배포됩니다.

```
MIT License

Copyright (c) 2025 GnuBoard Multi-Comment System

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

## 👥 제작진

- **개발자**: GitHub Copilot & 개발자
- **테스터**: 그누보드 커뮤니티
- **문서화**: GitHub Copilot

## 🔗 관련 링크

- [그누보드 공식 사이트](https://gnuboard.org/)
- [그누보드 GitHub](https://github.com/gnuboard/gnuboard5)
- [그누보드 커뮤니티](https://sir.kr/)
- [PHP 공식 문서](https://www.php.net/docs.php)

## 📊 버전 히스토리

### v1.0.0 (2025-10-07)
- ✨ 초기 릴리즈
- 🎯 다중 게시글 댓글 뷰 구현
- ⚡ 실시간 AJAX 댓글 시스템
- 📝 인라인 수정/삭제 기능
- 🛡️ 완전한 보안 시스템
- 🎨 반응형 디자인

---

## ⭐ 이 프로젝트가 도움이 되셨나요?

**그누보드 커뮤니티 발전을 위해 스타⭐를 눌러주세요!**

더 많은 개발자들이 이 프로젝트를 발견하고 그누보드 생태계가 더욱 풍성해질 수 있도록 여러분의 관심과 참여를 기다립니다.

**함께 만들어가는 더 나은 그누보드! 🚀**
