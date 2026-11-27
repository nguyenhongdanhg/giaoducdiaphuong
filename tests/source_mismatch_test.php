<?php
require __DIR__.'/../inc/lesson_editorial.php';
$book=['grade_id'=>9];$bad=['title'=>'Đoàn kết, chính sách gia đình có công, phòng chống mua bán người','content'=>'Gộp TQ6 HG6: TỪ THỜI NGUYÊN THUỶ'];
if(!lesson_known_source_mismatch($book,$bad))throw new RuntimeException('Không phát hiện nguồn lớp 6 bị gộp nhầm.');
if(lesson_known_source_mismatch(['grade_id'=>6],$bad))throw new RuntimeException('Nhận nhầm bài đúng lớp 6.');
if(lesson_known_source_mismatch($book,['title'=>$bad['title'],'content'=>'Gộp TQ9 HG9']))throw new RuntimeException('Nhận nhầm nguồn lớp 9 hợp lệ.');
if(lesson_known_source_mismatch($book,['title'=>'Bài khác','content'=>$bad['content']]))throw new RuntimeException('Cách ly nhầm bài khác.');
echo "PASS known wrong-grade source is quarantined precisely\n";
