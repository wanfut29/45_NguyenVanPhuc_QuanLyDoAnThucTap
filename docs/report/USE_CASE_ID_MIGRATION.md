# BẢNG ÁNH XẠ USE CASE PHIÊN BẢN CŨ VÀ MỚI (OLD-TO-NEW MIGRATION MAP)

Bảo toàn **100% phạm vi nghiệp vụ** khi chuyển đổi từ sổ đăng ký cũ (`67` UC — R2.3/R3.0) và danh mục phân tích trung gian (`85` UC — Functional Analysis) sang mô hình chuẩn hóa OMG UML 2.5.1 (**`87` Use Case chính tắc + `5` FN kỹ thuật/dev phân loại minh bạch = `97/97` FN**).

## 1. Ánh xạ toàn bộ 67 mã Use Case cũ (REPORT-R2.3 / R3.0) sang mô hình chuẩn hóa

| STT | Mã UC cũ (67 UC) | Đích chuẩn hóa mới | Quy tắc xử lý & Lý do chuẩn hóa |
|---:|---|---|---|
| 1 | `UC-ID-01` | `UC-ID-01` | Giữ nguyên (hợp nhất đăng nhập nội bộ + Google SSO + quản lý phiên) |
| 2 | `UC-ID-02` | `UC-ID-02` | Giữ nguyên (tách rõ quyền chung qua tác nhân tổng quát Người dùng đã xác thực) |
| 3 | `UC-ID-03` | `UC-ID-03` | Hợp nhất với UC-ID-04 cũ thành 1 mục tiêu khôi phục & đặt lại mật khẩu; sửa chiều <<extend>> |
| 4 | `UC-ID-04` | `UC-ID-03` | Hợp nhất vào UC-ID-03 mới (bước đặt lại mật khẩu thuộc cùng mục tiêu khôi phục truy cập) |
| 5 | `UC-ID-05` | `UC-ID-04` | Đổi mã liên tục sang UC-ID-04; bổ sung chuyên biệt hóa UC-ID-05 cho kỹ năng tự khai báo & Opt-in |
| 6 | `UC-ID-06` | `UC-ID-06` | Giữ nguyên mã và mục tiêu; chuẩn hóa tác nhân Doanh nghiệp |
| 7 | `UC-ID-07` | `UC-ID-07` | Giữ nguyên; loại bỏ <<include>> audit log sai ngữ nghĩa, ghi rõ ranh giới RBAC |
| 8 | `UC-ACA-01` | `UC-ACA-01` | Giữ nguyên; loại bỏ <<extend>> thông báo sai ngữ nghĩa |
| 9 | `UC-ACA-02` | `UC-ACA-02` | Giữ nguyên |
| 10 | `UC-ACA-03` | `UC-ACA-03` | Giữ nguyên; loại bỏ việc bị <<include>> từ phía Sinh viên |
| 11 | `UC-ACA-04` | `UC-ACA-04` | Giữ nguyên; bổ sung rõ tác nhân gửi yêu cầu (Sinh viên) và phê duyệt (Trưởng khoa) |
| 12 | `UC-ACA-05` | `UC-ACA-05` | Hợp nhất với UC-OPS-05 cũ thành luồng đồng bộ ERP thống nhất (thủ công & M2M) |
| 13 | `UC-ACA-06` | `UC-ACA-06` | Chuẩn hóa phạm vi quản lý biểu mẫu, văn bản hành chính và chữ ký tài liệu học vụ |
| 14 | `UC-TOP-01` | `UC-TOP-01` | Hợp nhất thao tác UI Xem chi tiết đề tài (UC-TOP-02 cũ) vào UC-TOP-01 |
| 15 | `UC-TOP-02` | `UC-TOP-01` | Loại bỏ UC thao tác giao diện nhỏ; gộp vào luồng chính của UC-TOP-01 |
| 16 | `UC-TOP-03` | `UC-TOP-02` | Đổi mã liên tục sang UC-TOP-02 (Đề xuất, quản lý đề tài và mở đợt đề tài) |
| 17 | `UC-TOP-04` | `UC-TOP-03` | Đổi mã liên tục sang UC-TOP-03; loại bỏ is-a và <<include>> sai ngữ nghĩa |
| 18 | `UC-TOP-05` | `UC-TOP-04` | Đổi mã liên tục sang UC-TOP-04; gắn mở rộng <<extend>> từ UC-TOP-05 (kiểm tra trùng lặp) |
| 19 | `UC-TOP-06` | `UC-TOP-06` | Giữ nguyên; tách khỏi ellipse gộp trên sơ đồ Sinh viên cũ |
| 20 | `UC-TOP-07` | `UC-TOP-07` | Giữ nguyên; tách khỏi ellipse gộp trên sơ đồ Sinh viên cũ |
| 21 | `UC-REG-01` | `UC-REG-01` | Hợp nhất Theo dõi trạng thái đăng ký (UC-REG-02 cũ) vào UC-REG-01 |
| 22 | `UC-REG-02` | `UC-REG-01` | Hợp nhất vào UC-REG-01 (xem trạng thái là bước kiểm tra trong cùng mục tiêu quản lý đăng ký) |
| 23 | `UC-REG-03` | `UC-REG-02` | Đổi mã liên tục sang UC-REG-02; loại bỏ <<include>> thông báo |
| 24 | `UC-REG-04` | `UC-REG-03` | Đổi mã liên tục sang UC-REG-03; tách rõ tác nhân Sinh viên (yêu cầu) và Quản trị viên (duyệt) |
| 25 | `UC-REG-05` | `UC-REG-04` | Đổi mã liên tục sang UC-REG-04; bổ sung tác nhân Bộ lập lịch Cron, loại bỏ <<include>> UC-ACA-02 |
| 26 | `UC-REG-06` | `UC-REG-05` | Đổi mã liên tục sang UC-REG-05; bao phủ giám sát đăng ký và điều chuyển GVHD |
| 27 | `UC-REG-07` | `UC-ENT-08` | Chuyển về đúng miền Thực tập B2B (UC-ENT-08), tích hợp khảo sát rời đơn vị (FN-G20-02) |
| 28 | `UC-REG-08` | `UC-ENT-05` | Chuyển về đúng miền Thực tập B2B (UC-ENT-05) kèm mã QR ngoại tuyến |
| 29 | `UC-SUB-01` | `UC-SUB-01` | Giữ nguyên; tích hợp kiểm tra tính toàn vẹn đề cương, loại bỏ <<include>> audit log |
| 30 | `UC-SUB-02` | `UC-SUB-03` | Sắp xếp lại theo tiến trình (Đề cương 01–02 -> Tiến độ 03–04 -> Cuối kỳ 05–07) |
| 31 | `UC-SUB-03` | `UC-SUB-02` | Đổi mã sang UC-SUB-02 (Thẩm định và phê duyệt đề cương) |
| 32 | `UC-SUB-04` | `UC-SUB-04` | Hợp nhất với UC-ENT-05 cũ (cả Giảng viên lẫn Doanh nghiệp phản hồi nhật ký tuần) |
| 33 | `UC-SUB-05` | `UC-SUB-05` | Hợp nhất với UC-SUB-06 cũ (cùng mục tiêu nộp sản phẩm tổng kết cuối kỳ) |
| 34 | `UC-SUB-06` | `UC-SUB-05` | Hợp nhất vào UC-SUB-05 (lộ trình hồ sơ thực tập cuối là luồng thay thế của nộp cuối kỳ) |
| 35 | `UC-SUB-07` | `UC-SUB-07` | Giữ nguyên cho xử lý ngoại lệ nộp muộn; tách riêng thẩm định sản phẩm cuối sang UC-SUB-06 |
| 36 | `UC-DEF-01` | `UC-DEF-01` | Giữ nguyên; loại bỏ Quản trị kỹ thuật và <<include>> audit log |
| 37 | `UC-DEF-02` | `UC-DEF-02` | Chuẩn hóa riêng thành Thành lập đợt và hội đồng bảo vệ (tách khỏi lập lịch) |
| 38 | `UC-DEF-03` | `UC-DEF-03` | Giữ nguyên cho Trưởng khoa phân công hội đồng; gắn <<extend>> từ UC-DDS-03 |
| 39 | `UC-DEF-04` | `UC-DEF-04` | Giữ nguyên cho lập lịch tự động CSP và điều phối thủ công (Giáo vụ/Quản trị viên) |
| 40 | `UC-DEF-05` | `UC-DEF-05` | Giữ nguyên cho Trưởng khoa phê duyệt nghị quyết lịch bảo vệ (Dean Approval Token) |
| 41 | `UC-DEF-06` | `UC-DEF-06` | Giữ nguyên riêng cho Sinh viên & Giảng viên tra cứu lịch bảo vệ công bố |
| 42 | `UC-DEF-07` | `UC-DEF-07` | Giữ nguyên riêng cho quản lý biên bản hội đồng; loại bỏ Quản trị kỹ thuật |
| 43 | `UC-EVA-01` | `UC-EVA-01` | Giữ nguyên; sửa lỗi nghiêm trọng cũ (loại bỏ <<include>> lập lịch bảo vệ) |
| 44 | `UC-EVA-02` | `UC-EVA-02` | Giữ nguyên; bao gồm tổng hợp, chốt khóa bảng điểm và kỷ luật học thuật |
| 45 | `UC-EVA-03` | `UC-EVA-03` | Giữ nguyên |
| 46 | `UC-EVA-04` | `UC-EVA-04` | Giữ nguyên riêng cho Sinh viên gửi đơn khiếu nại/phúc khảo |
| 47 | `UC-EVA-05` | `UC-EVA-05` | Giữ nguyên riêng cho Trưởng khoa giải quyết đơn phúc khảo (SCHOOL_AUTHORITATIVE) |
| 48 | `UC-EVA-06` | `UC-EVA-07` | Đổi mã sang UC-EVA-07; loại bỏ <<include>> chốt điểm sai ngữ nghĩa |
| 49 | `UC-EVA-07` | `UC-EVA-06` | Đổi mã sang UC-EVA-06 (Yêu cầu và phê duyệt mở khóa bảng điểm) |
| 50 | `UC-ENT-01` | `UC-ENT-01` | Giữ nguyên riêng cho Doanh nghiệp quản lý hồ sơ đơn vị của mình |
| 51 | `UC-ENT-02` | `UC-ENT-03` | Đổi mã sang UC-ENT-03 sau khi chèn UC-ENT-02 (Thẩm định & xác minh DN) |
| 52 | `UC-ENT-03` | `UC-ENT-04` | Đổi mã sang UC-ENT-04 (Ứng tuyển và xét duyệt hồ sơ thực tập) |
| 53 | `UC-ENT-04` | `UC-ENT-07` | Đổi mã sang UC-ENT-07 (Tiếp nhận sinh viên qua mã QR và giám sát thực tập) |
| 54 | `UC-ENT-05` | `UC-SUB-04` | Hợp nhất với phản hồi nhật ký tiến độ tuần UC-SUB-04 (đa tác nhân Giảng viên/Doanh nghiệp) |
| 55 | `UC-ENT-06` | `UC-ENT-09` | Đổi mã sang UC-ENT-09 (Đánh giá và ký xác nhận kết quả thực tập, bao gồm xem phiếu UC-ENT-07 cũ) |
| 56 | `UC-ENT-07` | `UC-ENT-09` | Hợp nhất thao tác Sinh viên xem phiếu đánh giá vào UC-ENT-09 |
| 57 | `UC-ENT-08` | `UC-ENT-10` | Đổi mã sang UC-ENT-10 (Sinh viên đánh giá chất lượng đơn vị thực tập) |
| 58 | `UC-ENT-09` | `UC-ENT-02` | Đổi mã sang UC-ENT-02 (Thẩm định, xác minh doanh nghiệp và gán nhân sự đại diện) |
| 59 | `UC-OPS-01` | `UC-OPS-01, UC-OPS-02` | Tách rạch ròi theo mục tiêu và quyền hạn: UC-OPS-01 (Bảng điều khiển tổng quan theo vai trò) và UC-OPS-02 (Xuất báo cáo/BM22 quản trị) |
| 60 | `UC-OPS-02` | `UC-OPS-03, UC-OPS-04` | Tách rạch ròi theo quyền hạn RBAC: UC-OPS-03 (Xem hộp thông báo cá nhân cho A00) và UC-OPS-04 (Phát hành thông báo toàn khoa chỉ cho Quản trị viên/Giáo vụ/Trưởng khoa) |
| 61 | `UC-OPS-03` | `UC-OPS-06` | Đổi mã sang UC-OPS-06 (Quản trị cấu hình, nhật ký kiểm toán và chẩn đoán toàn vẹn) |
| 62 | `UC-OPS-04` | `NON-UC (FN-G20-04)` | Hạ bậc khỏi danh mục UC nghiệp vụ thành Tiện ích tìm kiếm giao diện dùng chung (giữ truy vết 100%) |
| 63 | `UC-OPS-05` | `UC-ACA-05` | Hợp nhất vào UC-ACA-05 (Đồng bộ dữ liệu đào tạo từ ERP — thủ công và M2M) |
| 64 | `UC-OPS-06` | `NON-UC (FN-G19-04)` | Hạ bậc khỏi danh mục UC nghiệp vụ thành Điểm kiểm tra sức khỏe hạ tầng DevOps (api/health.php) |
| 65 | `UC-OPS-07` | `UC-OPS-07` | Hợp nhất với UC-OPS-08 cũ thành UC-OPS-07 (Sao lưu và khôi phục CSDL qua CLI) |
| 66 | `UC-OPS-08` | `UC-OPS-07` | Hợp nhất vào UC-OPS-07 (Sao lưu và khôi phục CSDL qua CLI) |
| 67 | `UC-OPS-09` | `UC-ENT-06` | Chuyển về đúng miền Thực tập B2B (UC-ENT-06: Xác minh giấy giới thiệu công khai Zero-PII); tách biệt với xác thực chứng chỉ Portable Proof V1 (UC-TRU-05) |

## 2. Ánh xạ 30 mã Use Case bổ sung từ danh mục trung gian 85 UC sang mô hình chuẩn hóa

| STT | Mã UC trung gian (85 UC) | Đích chuẩn hóa mới | Quy tắc xử lý & Lý do chuẩn hóa |
|---:|---|---|---|
| 1 | `UC-TOP-08` | `UC-TOP-05` | Đổi mã liên tục sang UC-TOP-05; gắn <<extend>> tới UC-TOP-04 |
| 2 | `UC-ENT-10` | `UC-ENT-11` | Đổi mã sang UC-ENT-11; gắn <<extend>> tới UC-ENT-04 |
| 3 | `UC-SUB-08` | `UC-OPS-05` | Loại bỏ trùng lặp với UC-OPS-10 cũ; hợp nhất vào UC-OPS-05 (Cron nhắc nhở & hàng đợi email) |
| 4 | `UC-SUB-09` | `NON-UC (FN-G08-03)` | Hạ bậc thao tác kỹ thuật tải tệp qua Proxy (download.php) thành Hạ tầng kỹ thuật dùng chung |
| 5 | `UC-SUP-01` | `UC-SUP-01` | Giữ nguyên (bổ sung vào mô hình báo cáo chính thức) |
| 6 | `UC-SUP-02` | `UC-SUP-02` | Giữ nguyên (bổ sung vào mô hình báo cáo chính thức) |
| 7 | `UC-SUP-03` | `UC-SUP-03` | Giữ nguyên; loại bỏ <<extend>> sai ngữ nghĩa tới UC-SUP-02 |
| 8 | `UC-EVA-08` | `UC-EVA-08` | Giữ nguyên (minh chứng TP3) |
| 9 | `UC-EVA-09` | `UC-EVA-09` | Giữ nguyên; sửa quan hệ sang UC-TRU-02 <<extend>> UC-EVA-09 (cô lập lỗi hậu kiểm) |
| 10 | `UC-EPR-01` | `UC-EPR-01` | Giữ nguyên; chuẩn hóa tên và loại bỏ tác nhân phụ nội bộ |
| 11 | `UC-EPR-02` | `UC-EPR-02` | Giữ nguyên; loại bỏ tác nhân phụ Phân hệ Trust nội bộ |
| 12 | `UC-EPR-03` | `UC-ID-05` | Chuyển sang Phân hệ M01 (UC-ID-05 — chuyên biệt hóa UC-ID-04) để giữ E-Profile thuần SCHOOL_AUTHORITATIVE |
| 13 | `UC-AI-01` | `UC-AI-04` | Đổi mã sang UC-AI-04 (vận hành pipeline chỉ mục Qdrant); loại bỏ bị <<include>> bởi sinh viên |
| 14 | `UC-AI-02` | `UC-AI-01` | Đổi mã sang UC-AI-01; chuẩn hóa <<extend>> tới UC-TOP-01 |
| 15 | `UC-AI-03` | `UC-AI-02` | Đổi mã sang UC-AI-02; loại bỏ <<include>> UC-AI-02 sai bản chất |
| 16 | `UC-AI-04` | `UC-AI-03` | Đổi mã sang UC-AI-03; loại bỏ tác nhân phụ nội bộ |
| 17 | `UC-DDS-01` | `UC-DDS-01` | Giữ nguyên làm UC bao hàm bắt buộc (không nối trực tiếp tác nhân người dùng) |
| 18 | `UC-DDS-02` | `UC-DDS-02` | Giữ nguyên; <<include>> UC-DDS-01 |
| 19 | `UC-DDS-03` | `UC-DDS-03` | Giữ nguyên; <<include>> UC-DDS-01 và <<extend>> UC-DEF-03 |
| 20 | `UC-DDS-04` | `UC-DDS-04` | Giữ nguyên; <<include>> UC-DDS-01 |
| 21 | `UC-DDS-05` | `UC-DDS-05` | Giữ nguyên; <<include>> UC-DDS-01 |
| 22 | `UC-TRU-01` | `UC-TRU-01` | Giữ nguyên làm UC bao hàm bắt buộc của UC-TRU-02 |
| 23 | `UC-TRU-02` | `UC-TRU-04` | Đổi mã sang UC-TRU-04; sửa đúng chiều mũi tên <<extend>> UC-TRU-02 |
| 24 | `UC-TRU-03` | `UC-TRU-02, UC-TRU-03` | Tách rạch ròi theo tác nhân & chu kỳ: UC-TRU-02 (Phát hành chứng chỉ số) và UC-TRU-03 (Gộp lô Merkle & neo EVM Sepolia) |
| 25 | `UC-TRU-04` | `UC-TRU-05` | Đổi mã sang UC-TRU-05; loại bỏ Generalization sai tới UC-OPS-09 |
| 26 | `UC-TRU-05` | `UC-TRU-06` | Đổi mã sang UC-TRU-06; chuẩn hóa <<extend>> UC-SUB-05 |
| 27 | `UC-OPS-10` | `UC-OPS-05` | Đổi mã sang UC-OPS-05 (hợp nhất với UC-SUB-08 cũ) |
| 28 | `UC-EXT-01` | `UC-EXT-01` | Giữ nguyên (thành tích NCKH TP2) |
| 29 | `UC-EXT-02` | `UC-ENT-08` | Hợp nhất bước lưu exit_interviews vào UC-ENT-08 (Chuyển đổi/đình chỉ đơn vị thực tập) |
| 30 | `UC-EXT-03` | `NON-UC (FN-G20-03, FN-G20-05)` | Loại bỏ trang giới thiệu tĩnh và công cụ phát triển/mock khỏi mô hình Use Case nghiệp vụ (giữ truy vết 100%) |

## 3. Đồng bộ mô hình StarUML (`SmartThesis_Final_UseCases.mdj` & `UseCases.mdj`)

- Mô hình StarUML cũ (`64` UC với các mã không chuẩn như `UC-GRD-07..08`, `UC-SYS-01..07`, `0` quan hệ `UMLInclude`/`UMLExtend`/`UMLGeneralization`, `0` tác nhân hệ thống ngoài) đã được tái sinh hoàn chỉnh từ `usecase_model.json` thành **`87` phần tử `UMLUseCase` tái sử dụng duy nhất**, **`16` phần tử `UMLActor`**, **`14` quan hệ UC-to-UC** và **`21` `UMLUseCaseDiagram`**.
