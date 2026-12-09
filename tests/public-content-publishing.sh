#!/usr/bin/env bash
set -euo pipefail
work=$(mktemp -d)
server=
trap 'if [[ -n "$server" ]]; then kill "$server"; fi; rm -rf "$work"' EXIT

php -d "session.save_path=$work" <<'PHP'
<?php
session_id('gddp-test-admin');
require 'config/config.php';
$_SESSION = ['uid'=>1,'name'=>'Fixture','role'=>'admin','editor_csrf'=>'fixture-token'];
session_write_close();
session_id('gddp-test-editor');
session_start();
$_SESSION = ['uid'=>2,'name'=>'Fixture','role'=>'bien_tap','editor_csrf'=>'fixture-token'];
session_write_close();
db()->exec('CREATE TABLE audit_log (user_id INT, action VARCHAR(80), entity VARCHAR(80), entity_id INT NULL, detail TEXT)');
PHP

php -d "session.save_path=$work" -S 127.0.0.1:8089 -t . >"$work/server.log" 2>&1 &
server=$!
base=http://127.0.0.1:8089
admin="$base/admin/public-lesson-edit.php?lesson=l12-bdkh"
public="$base/public/bai-hoc.php?lesson=l12-bdkh"
marker='Noi dung kiem thu xuat ban 20701'
curl --retry 10 --retry-connrefused --retry-delay 1 -fsS -b PHPSESSID=gddp-test-admin "$admin" >"$work/admin"
curl -fsS -b PHPSESSID=gddp-test-editor "$base/admin/public-lessons.php?grade=12" >"$work/list"
grep -Fq 'public-lesson-edit.php?lesson=l12-bdkh&amp;edit=1#lesson-text' "$work/list"
curl -fsS -b PHPSESSID=gddp-test-editor "$admin&edit=1" >"$work/editor"
grep -Fq 'id="lesson-text"' "$work/editor"
grep -Fq 'Nội dung nguồn' "$work/editor"
curl -fsS -b PHPSESSID=gddp-test-editor "$admin&view=materials" >"$work/materials"
grep -Fq 'Bảng biểu (2)' "$work/materials"
grep -Fq 'Luyện tập trong bài' "$work/materials"
grep -Fq 'Chơi mà học' "$work/materials"
curl -fsS -b PHPSESSID=gddp-test-editor "$base/admin/public-tools.php?view=games&grade=12" >"$work/games"
grep -Fq '/choi-tro.php?tro=doors&amp;lop=12' "$work/games"
[[ $(curl -sS -o /dev/null -w '%{http_code}' -b PHPSESSID=gddp-test-editor "$base/admin/site-sync.php?view=media") == 403 ]]
curl -fsS -b PHPSESSID=gddp-test-editor "$base/admin/public-lessons.php?grade=1" >"$work/grade-one"
if grep -Fq 'lesson=l12-bdkh' "$work/grade-one"; then
  echo 'The class filter returned a lesson from the wrong grade' >&2
  exit 1
fi
hash=$(sha256sum public/hoclieu/l12-bdkh/lesson.json | cut -d ' ' -f 1)

post() {
  local role=$1 token=$2 revision=$3 action=$4
  curl -sS -o "$work/post" -w '%{http_code}' -b "PHPSESSID=gddp-test-$role" \
    --data-urlencode "_csrf=$token" --data-urlencode "revision=$revision" \
    --data-urlencode "source_hash=$hash" --data-urlencode "action=$action" \
    --data-urlencode 'field=text:0:0' --data-urlencode "value=$marker" "$admin"
}

[[ $(post admin wrong-token 0 save) == 403 ]]
[[ $(post editor fixture-token 0 save) == 303 ]]
curl -fsS -b PHPSESSID=gddp-test-editor "$base/admin/public-lessons.php?grade=12&state=draft" >"$work/catalog-draft"
grep -Fq '1 bài học · 1 chủ đề' "$work/catalog-draft"
grep -Fq 'Có bản nháp hiện hành' "$work/catalog-draft"
curl -fsS -b PHPSESSID=gddp-test-admin "$admin" | grep -F "$marker" > "$work/draft"
curl -fsS "$public" >"$work/before"
grep -Fq 'id="publicLessonData"' "$work/before"
if grep -Fq "$marker" "$work/before"; then
  echo "Draft was visible on the public page" >&2
  exit 1
fi
[[ $(post editor fixture-token 1 publish) == 403 ]]
[[ $(post admin fixture-token 1 publish) == 303 ]]
curl -fsS -b PHPSESSID=gddp-test-editor "$base/admin/public-lessons.php?grade=12&state=published" >"$work/catalog-published"
grep -Fq '1 bài học · 1 chủ đề' "$work/catalog-published"
grep -Fq 'Có văn bản đã xuất bản' "$work/catalog-published"
curl -fsS "$public" >"$work/after"
grep -Fq "$marker" "$work/after"
echo 'MySQL draft, role enforcement and public publishing verified.'
