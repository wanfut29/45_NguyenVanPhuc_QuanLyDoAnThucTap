# Synthetic academic demo dataset

Hai lớp dữ liệu được trình bày riêng: API từ isolated MySQL synthetic có authenticated scope; và research artifact có phiên bản được tạo từ Core/benchmark A. Không có dữ liệu đào tạo thật trong demo này.

| Profile/scope | Dữ liệu có chủ đích | Giới hạn |
|---|---|---|
| baseline, khoa1/đợt1 | Hồ sơ1,2; sinh viên101,102; đề tài11,12; GV201–203 | Compatibility TEST_ONLY, không có approval thật |
| balanced và các biến thể, khoa1/đợt1 | Thêm hồ sơ5 của SV101, đề tài15, GV205/206; tổng3 hồ sơ nhưng2 unique students; GV201/202/203 có existing council count1 | Test rows mới chỉ trong DB riêng. TS/FULL_TIME, quota/weights/window/capacity là fixture để chạy code, không là quy định trường |
| khoa1/đợt2 | Hồ sơ3, SV103, đề tài13 | Thiếu policy để kiểm tra unavailable |
| khoa2/đợt3 | Hồ sơ4, đề tài14, GV204 | Không nằm trong grant Dean khoa1; dùng làm IDOR negative |
| research | 36 paired comparison rows từ committed A CSV; bốn actual Core previews small/constrained/truncated/unknown_coi | Không thuộc phạm vi live khoa đang chọn; không phải số đo sinh viên thật |

Fixture gốc `tests/fixtures/ddss_fixture.php` cùng registry synthetic đã kiểm tra; phần mở rộng có guard nằm trong `tests/fixtures/ddss_academic_demo.php`. CLI launcher `tests/ddss_academic_demo.php` từ chối HTTP/APP_ENV khác test/hostname hoặc DB khác và registry không VERIFIED_SYNTHETIC; không tạo schema. Disabled-password lecturer rows, fixed synthetic IDs và transaction tránh ghi đè records ngoài fixture. Tạo fixture trước baseline digest; các request DDSS sau đó chỉ đọc học vụ. Profiles chỉ thay private registry và khôi phục exact bytes bằng baseline.

Artifact `assets/data/ddss-academic-benchmark.v1.json` ghi A HEAD, source CSV SHA-256, fixture/engine/generator SHA-256. Preview generator gọi DdssService/CouncilOptimizer thật, không có bộ giải JS. `unknown_coi` hash bao gồm policy biến thể để không nhầm input có evidence với input đã loại evidence. Rebuild trong joint runtime:

```sh
APP_ENV=test php tests/build_ddss_academic_artifact.php tests/fixtures /task-evidence/rebuilt-academic-artifact.json
```

Không sửa asset bằng số bịa. Đối chiếu rebuilt bytes/hash với asset trước khi cập nhật. File accounts/registry/env/private key ở ngoài webroot và không nằm trong bundle giao báo cáo. Quyền test admission (bao gồm literal INSTITUTIONALLY_APPROVED trong schema fixture) chỉ mô phỏng metadata kiểm thử; source ghi rõ NOT_INSTITUTIONAL_APPROVAL. Không cài trust anchor hay phê duyệt production.
