#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Generates an interactive showcase Archify ERD for Smart-Thesis Core Backbone
covering all 7 functional clusters in a clean, non-overlapping grid layout.
"""

import json
import subprocess

core_tables = [
    {
        "id": "users",
        "label": "users",
        "sublabel": "Người Dùng Hệ Thống",
        "tag": "DB01: Định danh",
        "row": 0,
        "col": 0,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "username", "type": "varchar(50)", "key": "uk"},
            {"name": "full_name", "type": "varchar(100)"},
            {"name": "email", "type": "varchar(100)"},
            {"name": "role", "type": "enum"},
            {"name": "department", "type": "varchar(100)"}
        ]
    },
    {
        "id": "registration_rounds",
        "label": "registration_rounds",
        "sublabel": "Đợt Đăng Ký Học Vụ",
        "tag": "DB01: Định danh",
        "row": 1,
        "col": 0,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "semester", "type": "varchar(50)"},
            {"name": "academic_year", "type": "varchar(50)"},
            {"name": "start_date", "type": "datetime"},
            {"name": "end_date", "type": "datetime"},
            {"name": "status", "type": "enum"}
        ]
    },
    {
        "id": "topics",
        "label": "topics",
        "sublabel": "Danh Mục Đề Tài",
        "tag": "DB02: Đề tài",
        "row": 0,
        "col": 1,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "title", "type": "varchar(255)"},
            {"name": "lecturer_id", "type": "int", "key": "fk", "references": "users.id"},
            {"name": "major_id", "type": "int"},
            {"name": "max_students", "type": "int"},
            {"name": "status", "type": "enum"}
        ]
    },
    {
        "id": "registrations",
        "label": "registrations",
        "sublabel": "Đơn Đăng Ký Khóa Luận",
        "tag": "DB02: Đề tài",
        "row": 1,
        "col": 1,
        "width": 270,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "student_id", "type": "int", "key": "fk", "references": "users.id"},
            {"name": "topic_id", "type": "int", "key": "fk", "references": "topics.id"},
            {"name": "lecturer_id", "type": "int", "key": "fk", "references": "users.id"},
            {"name": "status", "type": "enum"},
            {"name": "outline_status", "type": "enum"},
            {"name": "final_score", "type": "decimal(4,2)"}
        ]
    },
    {
        "id": "submissions",
        "label": "submissions",
        "sublabel": "Bài Nộp Khóa Luận",
        "tag": "DB03: Tiến độ",
        "row": 0,
        "col": 2,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "registration_id", "type": "int", "key": "fk", "references": "registrations.id"},
            {"name": "file_path", "type": "varchar(255)"},
            {"name": "file_hash", "type": "varchar(64)"},
            {"name": "plagiarism_score", "type": "decimal(5,2)"},
            {"name": "status", "type": "enum"}
        ]
    },
    {
        "id": "weekly_reports",
        "label": "weekly_reports",
        "sublabel": "Báo Cáo Tiến Độ Tuần",
        "tag": "DB03: Tiến độ",
        "row": 1,
        "col": 2,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "registration_id", "type": "int", "key": "fk", "references": "registrations.id"},
            {"name": "week_number", "type": "int"},
            {"name": "progress_summary", "type": "text"},
            {"name": "supervisor_feedback", "type": "text"},
            {"name": "status", "type": "enum"}
        ]
    },
    {
        "id": "defenses",
        "label": "defenses",
        "sublabel": "Phiên Bảo Vệ Khóa Luận",
        "tag": "DB04: Đánh giá",
        "row": 0,
        "col": 3,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "registration_id", "type": "int", "key": "fk", "references": "registrations.id"},
            {"name": "defense_date", "type": "datetime"},
            {"name": "room", "type": "varchar(50)"},
            {"name": "council_id", "type": "int", "key": "fk", "references": "councils.id"},
            {"name": "status", "type": "enum"}
        ]
    },
    {
        "id": "councils",
        "label": "councils",
        "sublabel": "Hội Đồng Bảo Vệ",
        "tag": "DB04: Đánh giá",
        "row": 1,
        "col": 3,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "name", "type": "varchar(100)"},
            {"name": "academic_year", "type": "varchar(50)"},
            {"name": "semester", "type": "varchar(50)"},
            {"name": "defense_date", "type": "datetime"},
            {"name": "status", "type": "enum"}
        ]
    },
    {
        "id": "grades",
        "label": "grades",
        "sublabel": "Bảng Điểm Chi Tiết",
        "tag": "DB04: Đánh giá",
        "row": 2,
        "col": 3,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "registration_id", "type": "int", "key": "fk", "references": "registrations.id"},
            {"name": "supervisor_score", "type": "decimal(4,2)"},
            {"name": "examiner_score", "type": "decimal(4,2)"},
            {"name": "council_score", "type": "decimal(4,2)"},
            {"name": "final_grade", "type": "decimal(4,2)"}
        ]
    },
    {
        "id": "enterprises",
        "label": "enterprises",
        "sublabel": "Doanh Nghiệp Đối Tác",
        "tag": "DB05: Doanh nghiệp",
        "row": 2,
        "col": 0,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "name", "type": "varchar(200)"},
            {"name": "email", "type": "varchar(100)"},
            {"name": "phone", "type": "varchar(20)"},
            {"name": "status", "type": "enum"}
        ]
    },
    {
        "id": "enterprise_internships",
        "label": "enterprise_internships",
        "sublabel": "Hồ Sơ Thực Tập Doanh Nghiệp",
        "tag": "DB05: Doanh nghiệp",
        "row": 2,
        "col": 1,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "student_id", "type": "int", "key": "fk", "references": "users.id"},
            {"name": "enterprise_id", "type": "int", "key": "fk", "references": "enterprises.id"},
            {"name": "status", "type": "enum"},
            {"name": "mentor_score", "type": "decimal(4,2)"}
        ]
    },
    {
        "id": "tsa_records",
        "label": "tsa_records",
        "sublabel": "Dấu Thời Gian TSA RFC 3161",
        "tag": "DB06: Tin cậy",
        "row": 2,
        "col": 2,
        "width": 260,
        "attributes": [
            {"name": "id", "type": "int", "key": "pk"},
            {"name": "registration_id", "type": "int", "key": "fk", "references": "registrations.id"},
            {"name": "document_hash", "type": "varchar(64)"},
            {"name": "tsa_token", "type": "text"},
            {"name": "anchored_at", "type": "datetime"},
            {"name": "status", "type": "enum"}
        ]
    }
]

core_relationships = [
    {
        "id": "rel_topics_users",
        "from": "topics",
        "to": "users",
        "label": "giảng viên đề xuất",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": False,
        "identifying": False
    },
    {
        "id": "rel_reg_users",
        "from": "registrations",
        "to": "users",
        "label": "sinh viên đăng ký",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": False,
        "identifying": False
    },
    {
        "id": "rel_reg_topics",
        "from": "registrations",
        "to": "topics",
        "label": "đề tài chọn",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": False,
        "identifying": False
    },
    {
        "id": "rel_sub_reg",
        "from": "submissions",
        "to": "registrations",
        "label": "nộp bài toàn văn",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": True,
        "identifying": False
    },
    {
        "id": "rel_weekly_reg",
        "from": "weekly_reports",
        "to": "registrations",
        "label": "tiến độ tuần",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": True,
        "identifying": False
    },
    {
        "id": "rel_def_reg",
        "from": "defenses",
        "to": "registrations",
        "label": "phiên bảo vệ",
        "fromCardinality": "one",
        "toCardinality": "one",
        "fromOptional": True,
        "identifying": False
    },
    {
        "id": "rel_def_council",
        "from": "defenses",
        "to": "councils",
        "label": "hội đồng chấm",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": True,
        "identifying": False
    },
    {
        "id": "rel_grades_reg",
        "from": "grades",
        "to": "registrations",
        "label": "bảng điểm",
        "fromCardinality": "one",
        "toCardinality": "one",
        "fromOptional": False,
        "identifying": False
    },
    {
        "id": "rel_intern_ent",
        "from": "enterprise_internships",
        "to": "enterprises",
        "label": "thực tập tại",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": False,
        "identifying": False
    },
    {
        "id": "rel_tsa_reg",
        "from": "tsa_records",
        "to": "registrations",
        "label": "niêm phong TSA",
        "fromCardinality": "many",
        "toCardinality": "one",
        "fromOptional": True,
        "identifying": False
    }
]

archify_data = {
    "schema_version": 1,
    "diagram_type": "erd",
    "meta": {
        "title": "Smart-Thesis — Sơ Đồ Thực Thể Dữ Liệu Cốt Lõi (Core Entity Backbone)",
        "subtitle": "Trục Dữ Liệu Vòng Đời Khóa Luận: Đề Tài -> Đăng Ký -> Tiến Độ -> Bảo Vệ -> Điểm -> TSA",
        "locale": "vi",
        "output": "docs/diagrams/erd/smart-thesis-erd-interactive.html",
        "quality_profile": "showcase",
        "views": [
            {
                "id": "academic_lifecycle",
                "label": "Vòng Đời Học Vụ Cốt Lõi",
                "focus": ["users", "topics", "registrations", "submissions", "defenses", "grades"],
                "note": "Trục liên kết trực tiếp từ tài khoản sinh viên/giảng viên đến nộp bài và kết quả bảo vệ."
            },
            {
                "id": "progress_evaluation",
                "label": "Tiến Độ & Hội Đồng Chấm",
                "focus": ["registrations", "weekly_reports", "submissions", "defenses", "councils", "grades"],
                "note": "Theo dõi tiến độ báo cáo hàng tuần và tổ chức chấm điểm hội đồng tốt nghiệp."
            },
            {
                "id": "trust_enterprise",
                "label": "Thực Tập & Pháp Lý Số",
                "focus": ["users", "enterprises", "enterprise_internships", "tsa_records", "registrations"],
                "note": "Phân hệ thực tập liên kết doanh nghiệp và xác thực chứng chỉ số RFC 3161."
            }
        ]
    },
    "layout": {
        "mode": "grid",
        "gapX": 60,
        "gapY": 50,
        "entityW": 260
    },
    "entities": core_tables,
    "relationships": core_relationships,
    "cards": [
        {
            "dot": "cyan",
            "title": "Thực Thể Trung Tâm 'registrations'",
            "items": [
                "Bảng registrations đóng vai trò trung tâm (Hub), kết nối sinh viên với đề tài và người hướng dẫn.",
                "Mọi quy trình từ nộp bài (submissions), báo cáo (weekly_reports), hội đồng (defenses), đến điểm số (grades) đều lấy registrations làm gốc.",
                "Đảm bảo tính toàn vẹn tham chiếu 1-1 và 1-N theo đúng quy chuẩn SCHEMA-CANON-V2."
            ]
        },
        {
            "dot": "amber",
            "title": "Nguyên Tắc Pháp Lý & Khóa Điểm",
            "items": [
                "Bảng điểm (grades) sau khi hội đồng bảo vệ ký chốt sẽ được neo dấu thời gian TSA RFC 3161 (tsa_records).",
                "Điểm đã neo mang trạng thái bất biến; mọi yêu cầu chỉnh sửa bắt buộc phải qua Trưởng khoa phê duyệt mở khóa (STATUS_SUPERSEDED).",
                "AI chỉ hỗ trợ kiểm tra hình thức báo cáo và phát hiện trùng lặp, không có thẩm quyền quyết định điểm số."
            ]
        },
        {
            "dot": "emerald",
            "title": "Bộ Sưu Tập Đầy Đủ Trên StarUML",
            "items": [
                "Sơ đồ tương tác này biểu diễn 12 bảng thực thể cốt lõi cho trải nghiệm web trực quan.",
                "Toàn bộ 53 bảng cơ sở và 491 thuộc tính đã được biên dịch hoàn chỉnh vào file dự án StarUML (.mdj).",
                "Bao gồm 8 sơ đồ chi tiết (ERD-00 đến ERD-07) phục vụ tra cứu chuyên sâu trong thư mục docs/architecture/uml/current/."
            ]
        }
    ]
}

out_file = "docs/diagrams/erd/smart-thesis-erd-interactive.json"
with open(out_file, "w", encoding="utf-8") as f:
    json.dump(archify_data, f, ensure_ascii=False, indent=2)

print("Generated showcase Archify ERD JSON:", out_file)
