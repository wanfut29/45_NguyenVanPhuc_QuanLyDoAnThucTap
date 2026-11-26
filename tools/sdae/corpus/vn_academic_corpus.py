#!/usr/bin/env python3
"""
ST-SDAE V1.1 — Component 2: CTUT Vietnamese Academic Corpus & Blueprint Generator
(`tools/sdae/corpus/vn_academic_corpus.py`)

Generates deterministic, Unicode-NFC-normalized academic blueprints for:
  - Profile: LITE | STANDARD | FULL
  - Mode:    full_lifecycle | strict_policy

Outputs:
  1. <out_dir>/private/blueprint.json (chmod 0600)
  2. <out_dir>/private/DATA_SOURCE_REGISTRY.jsonl (chmod 0600)
  3. <out_dir>/SHOWCASE_CREDENTIALS_CHEATSHEET.md (and copy at $EVIDENCE_ROOT/SHOWCASE_CREDENTIALS_CHEATSHEET.md)
"""

from __future__ import annotations

import argparse
import hashlib
import json
import os
from pathlib import Path
import random
import re
import sys
import time
import unicodedata
from typing import Any


REPO_ROOT = Path(__file__).resolve().parents[2]
CORPUS_DIR = Path(__file__).resolve().parent
CLUSTERS_PATH = CORPUS_DIR / "clusters_v1.json"
PROFILES_CONFIG_PATH = REPO_ROOT / "tools" / "sdae" / "config" / "profiles.json"
EVIDENCE_ROOT = Path("/home/wann/Projects/Smart-Thesis-Data-Ecosystem-Evidence")

CANONICAL_SEED = 20261006
CANONICAL_AS_OF = "2026-10-06"
CANONICAL_AS_OF_UTC = "2026-10-06T00:00:00Z"
CANONICAL_EPOCH = 1791244800
SCHEMA_SHA256 = "b65cc65032d0098b3fddb80802ea25997b3a9868ce109273bd170016bc38fd24"

COMBINING_MARK_RE = re.compile(r"[\u0300-\u036f]")


def enforce_nfc(text: str) -> str:
    """Enforces Unicode Normalization Form C (NFC) and asserts zero detached combining marks."""
    normalized = unicodedata.normalize("NFC", str(text).strip())
    if not unicodedata.is_normalized("NFC", normalized):
        raise ValueError(f"NFC_NORMALIZATION_FAILED: {normalized!r}")
    if COMBINING_MARK_RE.search(normalized):
        raise ValueError(f"COMBINING_MARK_FORBIDDEN: {normalized!r}")
    return normalized


def normalize_tree_nfc(obj: Any) -> Any:
    """Recursively enforces Unicode NFC on all dictionary keys and string values."""
    if isinstance(obj, str):
        return enforce_nfc(obj)
    if isinstance(obj, list):
        return [normalize_tree_nfc(x) for x in obj]
    if isinstance(obj, dict):
        return {enforce_nfc(str(k)): normalize_tree_nfc(v) for k, v in obj.items()}
    return obj


def slugify_ascii(text: str) -> str:
    """Converts a Vietnamese string into a clean lowercase ASCII identifier slug."""
    replaced = text.replace("đ", "d").replace("Đ", "D")
    decomposed = unicodedata.normalize("NFKD", replaced).encode("ascii", "ignore").decode("ascii")
    slug = re.sub(r"[^a-zA-Z0-9]+", "_", decomposed).strip("_").lower()
    return slug[:48] or "ctut_project"


def load_corpus_clusters() -> dict[str, Any]:
    if not CLUSTERS_PATH.is_file():
        raise FileNotFoundError(f"Missing corpus file: {CLUSTERS_PATH}")
    raw = json.loads(CLUSTERS_PATH.read_text(encoding="utf-8"))
    return normalize_tree_nfc(raw)


def load_profile_spec(profile: str) -> dict[str, Any]:
    defaults: dict[str, dict[str, Any]] = {
        "LITE": {
            "users_total": 100,
            "users_breakdown": {
                "students": 80,
                "students_by_cohort": {"K47": 20, "K48": 25, "K49": 25, "K50": 10},
                "lecturers": 10,
                "staff": 5,
                "enterprises": 5,
            },
            "entities": {
                "enterprises": 5,
                "enterprise_topics": 10,
                "enterprise_internships": 12,
                "topics": 45,
                "topic_offerings": 45,
                "registration_rounds": 3,
                "topic_applications": 65,
                "registrations": 48,
                "councils": 4,
                "defense_councils": 4,
            },
            "artifacts": {
                "pdfs_total": 200,
                "pdfs_breakdown": {
                    "weekly_checkpoint_pdfs": 100,
                    "outline_pdfs": 40,
                    "milestone_final_pdfs": 40,
                    "supporting_pdfs": 20,
                },
                "zips_total": 24,
                "tar_gz_total": 1,
                "avatars_total": 100,
            },
        },
        "STANDARD": {
            "users_total": 1570,
            "users_breakdown": {
                "students": 1450,
                "students_by_cohort": {"K47": 350, "K48": 450, "K49": 450, "K50": 200},
                "lecturers": 60,
                "staff": 20,
                "enterprises": 40,
            },
            "entities": {
                "enterprises": 40,
                "enterprise_topics": 40,
                "enterprise_internships": 140,
                "topics": 500,
                "topic_offerings": 500,
                "registration_rounds": 3,
                "topic_applications": 950,
                "registrations": 650,
                "councils": 20,
                "defense_councils": 20,
            },
            "artifacts": {
                "pdfs_total": 2500,
                "pdfs_breakdown": {
                    "weekly_checkpoint_pdfs": 1230,
                    "outline_pdfs": 670,
                    "milestone_final_pdfs": 500,
                    "supporting_pdfs": 100,
                },
                "zips_total": 320,
                "tar_gz_total": 2,
                "avatars_total": 1570,
            },
        },
        "FULL": {
            "users_total": 2909,
            "users_breakdown": {
                "students": 2800,
                "students_by_cohort": {"K47": 700, "K48": 800, "K49": 800, "K50": 500},
                "lecturers": 70,
                "staff": 4,
                "enterprises": 35,
            },
            "entities": {
                "enterprises": 35,
                "enterprise_topics": 70,
                "enterprise_internships": 240,
                "topics": 900,
                "topic_offerings": 900,
                "registration_rounds": 3,
                "topic_applications": 1800,
                "registrations": 1198,
                "councils": 36,
                "defense_councils": 36,
            },
            "artifacts": {
                "pdfs_total": 7848,
                "pdfs_breakdown": {
                    "weekly_checkpoint_pdfs": 3407,
                    "outline_pdfs": 1483,
                    "milestone_final_pdfs": 2708,
                    "supporting_pdfs": 250,
                },
                "zips_total": 924,
                "tar_gz_total": 3,
                "avatars_total": 2909,
            },
        },
    }
    spec = defaults[profile]
    if PROFILES_CONFIG_PATH.is_file():
        try:
            loaded = json.loads(PROFILES_CONFIG_PATH.read_text(encoding="utf-8"))
            p_cfg = loaded.get("profiles", {}).get(profile)
            if isinstance(p_cfg, dict):
                # Merge while keeping enterprises >= users_breakdown.enterprises so every enterprise user has a company record
                spec["users_total"] = int(p_cfg.get("users_total", spec["users_total"]))
                if "users_breakdown" in p_cfg:
                    spec["users_breakdown"].update(p_cfg["users_breakdown"])
                if "entities" in p_cfg:
                    spec["entities"].update(p_cfg["entities"])
                if "artifacts" in p_cfg:
                    spec["artifacts"].update(p_cfg["artifacts"])
                ent_users = int(spec["users_breakdown"].get("enterprises", 5))
                spec["entities"]["enterprises"] = max(int(spec["entities"].get("enterprises", ent_users)), ent_users)
        except Exception:
            pass
    return spec


def generate_person_name(index: int, names_cfg: dict[str, list[str]]) -> str:
    fam = names_cfg["family"]
    mid = names_cfg["middle"]
    giv = names_cfg["given"]
    f_word = fam[(index * 7 + (index // 19)) % len(fam)]
    m_word = mid[(index * 11 + (index // 7)) % len(mid)]
    g_word = giv[(index * 13 + index) % len(giv)]
    if m_word == g_word:
        m_word = mid[(index + 3) % len(mid)]
    return enforce_nfc(f"{f_word} {m_word} {g_word}")


def build_rounds() -> list[dict[str, Any]]:
    return [
        {
            "id": 1,
            "name": "Đợt Khóa luận & Đồ án HK1 Năm học 2025-2026",
            "semester": "HK1",
            "academic_year": "2025-2026",
            "start_date": "2025-09-01 00:00:00",
            "end_date": "2025-12-28 23:59:59",
            "start": "2025-09-01 00:00:00",
            "end": "2025-12-28 23:59:59",
            "status": "closed",
        },
        {
            "id": 2,
            "name": "Đợt Khóa luận & Thực tập HK2 Năm học 2025-2026",
            "semester": "HK2",
            "academic_year": "2025-2026",
            "start_date": "2026-01-15 00:00:00",
            "end_date": "2026-06-15 23:59:59",
            "start": "2026-01-15 00:00:00",
            "end": "2026-06-15 23:59:59",
            "status": "closed",
        },
        {
            "id": 3,
            "name": "Đợt Khóa luận & Thực tập HK1 Năm học 2026-2027",
            "semester": "HK1",
            "academic_year": "2026-2027",
            "start_date": "2026-09-01 00:00:00",
            "end_date": "2026-12-15 23:59:59",
            "start": "2026-09-01 00:00:00",
            "end": "2026-12-15 23:59:59",
            "status": "open",
        },
    ]


def build_users_and_enterprises(
    profile: str,
    spec: dict[str, Any],
    corpus: dict[str, Any],
    rng: random.Random,
) -> tuple[list[dict[str, Any]], list[dict[str, Any]], list[dict[str, Any]]]:
    ub = spec["users_breakdown"]
    n_staff = int(ub["staff"])
    n_lecturers = int(ub["lecturers"])
    n_enterprises = int(ub["enterprises"])
    n_students = int(ub["students"])
    cohort_counts = ub["students_by_cohort"]

    names_cfg = corpus["person_names"]
    majors = corpus["majors"]
    all_skills = [s["skill_name"] for s in corpus["skills"]]
    skill_id_map = {s["skill_name"]: int(s["id"]) for s in corpus["skills"]}

    users: list[dict[str, Any]] = []
    user_skills: list[dict[str, Any]] = []
    next_uid = 1

    def add_user_record(record: dict[str, Any]) -> dict[str, Any]:
        uid = int(record["id"])
        s_list = record.get("skills_list") or []
        seen_sids: set[int] = set()
        for s_name in s_list:
            sid = skill_id_map.get(s_name)
            if sid and sid not in seen_sids:
                seen_sids.add(sid)
                user_skills.append({"user_id": uid, "skill_id": sid})
        users.append(record)
        return record

    # 1. Staff / Governance Accounts (1..n_staff)
    staff_templates = [
        ("itadmin", "it_admin", "KS. Lâm Hoàng Khang", "KS.", "HERO-ITADMIN"),
        ("quantri01", "admin", "ThS. Nguyễn Thanh Bình", "ThS.", "HERO-QUANTRI01"),
        ("truongkhoa", "dean", "PGS.TS. Trần Minh Hoàng", "PGS.TS.", "HERO-TRUONGKHOA"),
        ("giaovu01", "secretary", "ThS. Lê Ngọc Phương", "ThS.", "HERO-GIAOVU01"),
        ("phokhoa", "dean", "TS. Phạm Quốc Tuấn", "TS.", "HERO-PHOKHOA"),
    ]
    sec_seq = 2
    adm_seq = 2
    for idx in range(n_staff):
        uid = next_uid
        next_uid += 1
        if idx < len(staff_templates):
            uname, role, fname, rank, hero_id = staff_templates[idx]
        else:
            if idx % 2 == 1:
                uname = f"giaovu{sec_seq:02d}"
                sec_seq += 1
                role = "secretary"
                rank = "ThS."
            else:
                uname = f"quantri{adm_seq:02d}"
                adm_seq += 1
                role = "admin"
                rank = "ThS."
            fname = f"{rank} {generate_person_name(uid + 500, names_cfg)}"
            hero_id = None

        add_user_record(
            {
                "id": uid,
                "username": uname,
                "full_name": fname,
                "email": f"{uname.lower()}@example.test",
                "phone": f"0901{uid:06d}",
                "role": role,
                "department": "Khoa Công nghệ thông tin",
                "academic_rank": rank,
                "expertise": "Quản trị học vụ; Đảm bảo chất lượng đào tạo CNTT",
                "skills_list": ["SQL", "BPMN", "Clean Architecture"],
                "class_name": None,
                "credits_accumulated": 0,
                "gpa": None,
                "thesis_eligible": 0,
                "is_active": 1,
                "account_status": "active",
                "max_students_quota": 0,
                "conduct_points": 0,
                "training_points": 0,
                "optin_candidate": 0,
                "hero_persona_id": hero_id,
                "created_at": "2024-08-01 08:00:00",
            }
        )

    # 2. Lecturers (interleaved across 5 majors: GV_CNTT001, GV_KTPM001, GV_HTTT001, GV_KHMT001, GV_MMT001...)
    major_lec_counts = {m["code"]: 0 for m in majors}
    hero_lecturers = {
        "GV_CNTT001": ("PGS.TS. Nguyễn Quang Hải", "PGS.TS.", "HERO-GV-CNTT001"),
        "GV_KTPM001": ("TS. Trần Minh Tuấn", "TS.", "HERO-GV-KTPM001"),
        "GV_HTTT001": ("TS. Lê Hoàng Châu", "TS.", "HERO-GV-HTTT001"),
        "GV_KHMT001": ("PGS.TS. Phạm Minh Đức", "PGS.TS.", "HERO-GV-KHMT001"),
        "GV_MMT001": ("TS. Võ Thành Sơn", "TS.", "HERO-GV-MMT001"),
    }
    for idx in range(n_lecturers):
        uid = next_uid
        next_uid += 1
        m_info = majors[idx % len(majors)]
        m_code = m_info["code"]
        major_lec_counts[m_code] += 1
        seq = major_lec_counts[m_code]
        uname = f"GV_{m_code}{seq:03d}"

        if uname in hero_lecturers:
            fname, rank, hero_id = hero_lecturers[uname]
        else:
            rank = ["TS.", "ThS.", "TS.", "PGS.TS.", "ThS."][idx % 5]
            fname = f"{rank} {generate_person_name(uid + 900, names_cfg)}"
            hero_id = f"HERO-{uname}" if seq <= 2 else None

        # Include one retired lecturer at the tail end for account_status ENUM coverage
        is_retired = idx == (n_lecturers - 1) and n_lecturers >= 10
        m_skills = list(m_info["default_skills"][:4])
        extra_skill = all_skills[(uid * 5) % len(all_skills)]
        if extra_skill not in m_skills:
            m_skills.append(extra_skill)

        add_user_record(
            {
                "id": uid,
                "username": uname,
                "full_name": fname,
                "email": f"{uname.lower()}@example.test",
                "phone": f"0912{uid:06d}",
                "role": "lecturer",
                "department": m_info["department"],
                "sub_department": m_info["sub_department"],
                "major_code": m_code,
                "academic_rank": rank,
                "expertise": f"{m_info['name']}; " + "; ".join(m_skills[:3]),
                "skills_list": m_skills[:4],
                "class_name": None,
                "credits_accumulated": 0,
                "gpa": None,
                "thesis_eligible": 0,
                "is_active": 0 if is_retired else 1,
                "account_status": "retired" if is_retired else "active",
                "max_students_quota": 35,
                "conduct_points": 0,
                "training_points": 0,
                "optin_candidate": 0,
                "hero_persona_id": hero_id,
                "created_at": "2024-08-05 08:00:00",
            }
        )

    # 3. Enterprises & Enterprise Users (DN26001..DN26040)
    corpus_enterprises = corpus["enterprises"]
    n_ent_records = max(n_enterprises, int(spec["entities"].get("enterprises", n_enterprises)))
    enterprises: list[dict[str, Any]] = []
    ent_user_ids: dict[int, int] = {}

    for idx in range(n_enterprises):
        uid = next_uid
        next_uid += 1
        ce = corpus_enterprises[idx % len(corpus_enterprises)]
        eid = idx + 1
        uname = f"DN26{eid:03d}"
        ent_user_ids[eid] = uid

        add_user_record(
            {
                "id": uid,
                "username": uname,
                "full_name": f"{ce['rep_name']} ({ce['name']})",
                "email": f"lienhe.{uname.lower()}@example.test",
                "phone": f"029238{eid:04d}",
                "role": "enterprise",
                "department": ce["name"],
                "academic_rank": None,
                "expertise": ce["industry"],
                "skills_list": ["PHP", "SQL", "Docker"],
                "class_name": None,
                "credits_accumulated": 0,
                "gpa": None,
                "thesis_eligible": 0,
                "is_active": 1,
                "account_status": "active",
                "max_students_quota": 25,
                "conduct_points": 0,
                "training_points": 0,
                "optin_candidate": 0,
                "hero_persona_id": "HERO-DN26001" if eid == 1 else None,
                "created_at": "2025-01-10 08:00:00",
            }
        )

    for idx in range(n_ent_records):
        eid = idx + 1
        ce = corpus_enterprises[idx % len(corpus_enterprises)]
        uname = f"DN26{eid:03d}"
        acc_uid = ent_user_ids.get(eid, ent_user_ids.get(1, 1))
        enterprises.append(
            {
                "id": eid,
                "code": uname,
                "name": ce["name"],
                "full_name_vn": ce["name"],
                "tax_code": f"LOCAL-DN-{eid:04d}",
                "email": f"lienhe.{uname.lower()}@example.test",
                "phone": f"029238{eid:04d}",
                "address": ce["address"],
                "website": f"https://{uname.lower()}.example.test",
                "website_url": f"https://{uname.lower()}.example.test",
                "description": f"Đối tác tiếp nhận thực tập sinh và hợp tác nghiên cứu ứng dụng chuyên ngành {ce['industry']} với Khoa Công nghệ thông tin — CTUT.",
                "industry": ce["industry"],
                "representative_name": ce["rep_name"],
                "representative_position": ce["rep_pos"],
                "max_letters": 35,
                "account_user_id": acc_uid,
                "status": "active",
                "trust_score": round(4.60 + ((eid % 5) * 0.08), 2),
                "is_verified": 1 if eid != n_ent_records else 0,
                "created_at": "2025-01-15 08:00:00",
            }
        )

    # 4. Students across 4 cohorts: K47 (2022->2210), K48 (2023->2311), K49 (2024->2412), K50 (2025->2513)
    cohort_plan = [
        ("2022", "22", "10", int(cohort_counts.get("K47", 20))),
        ("2023", "23", "11", int(cohort_counts.get("K48", 25))),
        ("2024", "24", "12", int(cohort_counts.get("K49", 25))),
        ("2025", "25", "13", int(cohort_counts.get("K50", 10))),
    ]
    # Adjust if sum differs from n_students
    planned_sum = sum(c[3] for c in cohort_plan)
    if planned_sum != n_students:
        diff = n_students - planned_sum
        cohort_plan[1] = (cohort_plan[1][0], cohort_plan[1][1], cohort_plan[1][2], max(5, cohort_plan[1][3] + diff))

    hero_students: dict[str, dict[str, Any]] = {
        "CNTT2210001": {
            "full_name": "Trần Minh Khôi",
            "class_name": "CNTT2210A",
            "gpa": 3.78,
            "credits_accumulated": 150,
            "thesis_eligible": 1,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 96,
            "training_points": 96,
            "optin_candidate": 1,
            "hero_persona_id": "HERO-CNTT2210001",
        },
        "KTPM2210001": {
            "full_name": "Lê Thanh Thảo",
            "class_name": "KTPM2210A",
            "gpa": 3.45,
            "credits_accumulated": 150,
            "thesis_eligible": 0,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 92,
            "training_points": 92,
            "optin_candidate": 1,
            "hero_persona_id": "HERO-KTPM2210001",
        },
        "HTTT2210001": {
            "full_name": "Phạm Gia Bảo",
            "class_name": "HTTT2210A",
            "gpa": 3.36,
            "credits_accumulated": 150,
            "thesis_eligible": 1,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 90,
            "training_points": 90,
            "optin_candidate": 1,
            "hero_persona_id": "HERO-HTTT2210001",
        },
        "KHMT2210001": {
            "full_name": "Huỳnh Ngọc Linh",
            "class_name": "KHMT2210A",
            "gpa": 3.62,
            "credits_accumulated": 150,
            "thesis_eligible": 1,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 94,
            "training_points": 94,
            "optin_candidate": 1,
            "hero_persona_id": "HERO-KHMT2210001",
        },
        "MMT2210001": {
            "full_name": "Võ Quốc Đạt",
            "class_name": "MMT2210A",
            "gpa": 3.15,
            "credits_accumulated": 146,
            "thesis_eligible": 1,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 75,
            "training_points": 75,
            "optin_candidate": 0,
            "hero_persona_id": "HERO-MMT2210001",
        },
        "KTPM2311006": {
            "full_name": "Nguyễn Hoàng Khang",
            "class_name": "KTPM2311B",
            "gpa": 3.52,
            "credits_accumulated": 128,
            "thesis_eligible": 1,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 91,
            "training_points": 91,
            "optin_candidate": 1,
            "hero_persona_id": "HERO-KTPM2311006",
        },
        "CNTT2311001": {
            "full_name": "Đặng Minh Châu",
            "class_name": "CNTT2311A",
            "gpa": 3.40,
            "credits_accumulated": 126,
            "thesis_eligible": 1,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 88,
            "training_points": 88,
            "optin_candidate": 1,
            "hero_persona_id": "HERO-CNTT2311001",
        },
        "HTTT2412001": {
            "full_name": "Bùi Phương Trang",
            "class_name": "HTTT2412A",
            "gpa": 3.22,
            "credits_accumulated": 84,
            "thesis_eligible": 0,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 86,
            "training_points": 86,
            "optin_candidate": 1,
            "hero_persona_id": "HERO-HTTT2412001",
        },
        "KHMT2513001": {
            "full_name": "Đỗ Tuấn Kiệt",
            "class_name": "KHMT2513A",
            "gpa": None,
            "credits_accumulated": 34,
            "thesis_eligible": 0,
            "account_status": "active",
            "is_active": 1,
            "conduct_points": 85,
            "training_points": 85,
            "optin_candidate": 0,
            "hero_persona_id": "HERO-KHMT2513001",
        },
    }

    for year_str, yy, kk, count_in_cohort in cohort_plan:
        per_major_seq = {m["code"]: 0 for m in majors}
        for c_idx in range(count_in_cohort):
            uid = next_uid
            next_uid += 1
            m_info = majors[c_idx % len(majors)]
            m_code = m_info["code"]
            per_major_seq[m_code] += 1
            seq = per_major_seq[m_code]

            # Guarantee KTPM2311006 exists even in LITE (where K2023 has 25 students = 5 per major)
            if year_str == "2023" and m_code == "KTPM" and count_in_cohort <= 25 and seq == 5:
                seq = 6

            uname = f"{m_code}{yy}{kk}{seq:03d}"
            class_suffix = ["A", "B", "C"][(seq - 1) % 3]
            default_class = f"{m_code}{yy}{kk}{class_suffix}"

            # Skills
            stu_skills = list(m_info["default_skills"][:3])
            extra_sk = all_skills[(uid * 3 + c_idx) % len(all_skills)]
            if extra_sk not in stu_skills:
                stu_skills.append(extra_sk)

            if year_str == "2022":
                base_credits = 144 + (seq % 7)
                raw_gpa: float | None = round(2.55 + ((uid * 17) % 135) / 100.0, 2)
                eligible = 1 if (seq % 5 != 0) else 0
                acc_status = "active"
            elif year_str == "2023":
                base_credits = 120 + (seq % 12)
                raw_gpa = round(2.45 + ((uid * 19) % 140) / 100.0, 2)
                eligible = 1 if raw_gpa >= 2.50 else 0
                acc_status = "active"
            elif year_str == "2024":
                base_credits = 76 + (seq % 14)
                raw_gpa = round(2.35 + ((uid * 23) % 145) / 100.0, 2)
                eligible = 0
                acc_status = "suspended" if (c_idx == count_in_cohort - 1) else "active"
            else:
                # K2025 freshmen: enforce NULL GPA on first student of each major (Anti-Fake-Zero!)
                base_credits = 30 + (seq % 10)
                raw_gpa = None if seq <= 2 else round(2.60 + ((uid * 13) % 110) / 100.0, 2)
                eligible = 0
                acc_status = "graduated" if (c_idx == count_in_cohort - 1) else "active"

            record = {
                "id": uid,
                "username": uname,
                "full_name": generate_person_name(uid + 2000, names_cfg),
                "email": f"{uname.lower()}@example.test",
                "phone": f"0939{uid:06d}",
                "role": "student",
                "department": m_info["department"],
                "sub_department": m_info["sub_department"],
                "major_code": m_code,
                "cohort_year": int(year_str),
                "academic_rank": None,
                "expertise": m_info["name"],
                "skills_list": stu_skills,
                "class_name": default_class,
                "credits_accumulated": base_credits,
                "gpa": raw_gpa,
                "thesis_eligible": eligible,
                "is_active": 1,
                "account_status": acc_status,
                "max_students_quota": 1,
                "conduct_points": 80 + (uid % 18),
                "training_points": 80 + (uid % 18),
                "optin_candidate": 1 if (uid % 3 != 0 and raw_gpa is not None) else 0,
                "hero_persona_id": None,
                "created_at": f"{year_str}-09-01 08:00:00",
            }
            if uname in hero_students:
                record.update(hero_students[uname])

            add_user_record(record)

    return users, enterprises, user_skills


def build_topics_and_enterprise_topics(
    spec: dict[str, Any],
    corpus: dict[str, Any],
    users: list[dict[str, Any]],
    enterprises: list[dict[str, Any]],
) -> tuple[list[dict[str, Any]], list[dict[str, Any]]]:
    n_topics = int(spec["entities"]["topics"])
    n_ent_topics = int(spec["entities"]["enterprise_topics"])

    clusters_map: dict[str, dict[str, Any]] = corpus["clusters"]
    cluster_keys = list(clusters_map.keys())
    patterns: list[str] = corpus["title_patterns"]

    lecturers = [u for u in users if u["role"] == "lecturer" and u.get("is_active", 1) == 1 and u.get("account_status") == "active"]
    students = [u for u in users if u["role"] == "student"]

    # Pre-generate a large deterministic pool of 100% unique, natural Vietnamese academic titles per cluster
    topics: list[dict[str, Any]] = []
    seen_titles: set[str] = set()

    for t_idx in range(n_topics):
        tid = t_idx + 1
        clu_key = cluster_keys[t_idx % len(cluster_keys)]
        clu = clusters_map[clu_key]

        systems = clu["systems"]
        problems = clu["problems"]
        methods = clu["methods"]
        contexts = clu["contexts"]

        # Deterministic coprime stride traversal across (pattern, system, problem, method, context)
        attempt = 0
        title = ""
        sys_phrase = ""
        prob_phrase = ""
        meth_phrase = ""
        ctx_phrase = ""
        while True:
            seed_n = t_idx + attempt * 997
            pat = patterns[(seed_n * 3 + t_idx) % len(patterns)]
            sys_phrase = systems[(seed_n + t_idx // 8) % len(systems)]
            prob_phrase = problems[(seed_n * 5 + t_idx // 3 + attempt) % len(problems)]
            meth_phrase = methods[(seed_n * 7 + t_idx // 5 + attempt * 2) % len(methods)]
            ctx_phrase = contexts[(seed_n * 11 + t_idx // 2 + attempt * 3) % len(contexts)]

            candidate = enforce_nfc(
                pat.format(
                    system=sys_phrase,
                    problem=prob_phrase,
                    method=meth_phrase,
                    context=ctx_phrase,
                )
            )
            if candidate not in seen_titles:
                seen_titles.add(candidate)
                title = candidate
                break
            attempt += 1

        lec = lecturers[t_idx % len(lecturers)]
        # Round distribution: round 1 (closed), round 2 (closed), round 3 (open)
        if t_idx < (n_topics // 4):
            round_id = 1
        elif t_idx < (n_topics // 2):
            round_id = 2
        else:
            round_id = 3

        # Topic type & approval status coverage (including student-proposed and rejected topics)
        # Ensure ~35% of approved topics are 'internship' so all B2B enterprise_internships map strictly to 'internship' topics
        is_internship_topic = (t_idx % 3 == 1)
        t_type = "internship" if is_internship_topic else "thesis"
        is_student_source = (t_idx % 9 == 7)
        creator_id = students[t_idx % len(students)]["id"] if is_student_source else lec["id"]
        source_val = "student" if is_student_source else "lecturer"

        if t_idx >= n_topics - max(2, n_topics // 20):
            app_status = "rejected"
            t_status = "closed"
            rej_reason = "Phạm vi đề tài trùng lặp với học phần đồ án cơ sở trước đó; đề nghị bổ sung bài toán kiểm chứng ràng buộc thực nghiệm và chuẩn hóa mô hình dữ liệu."
        elif t_idx >= n_topics - max(4, n_topics // 10):
            app_status = "pending"
            t_status = "open"
            rej_reason = None
        else:
            app_status = "approved"
            t_status = "open" if round_id == 3 else "closed"
            rej_reason = None

        ent_id = enterprises[t_idx % len(enterprises)]["id"] if is_internship_topic else None
        core_skills_str = "; ".join(clu["core_skills"][:4])

        description = enforce_nfc(
            f"Đề tài thuộc cụm chuyên ngành {clu['name_vi']} ({clu_key}) tại {clu['sub_department']} — Khoa Công nghệ thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ. "
            f"Mục tiêu trọng tâm là phân tích quy trình nghiệp vụ, thiết kế mô hình dữ liệu chuẩn hóa và hiện thực hóa {sys_phrase} áp dụng {meth_phrase} nhằm giải quyết bài toán {prob_phrase} tại {ctx_phrase}. "
            f"Hệ thống tuân thủ kiến trúc phân tầng Clean Architecture, kiểm soát truy cập theo vai trò (RBAC), bảo vệ chống tham chiếu đối tượng trực tiếp (IDOR) và chuẩn hóa toàn bộ chuỗi tiếng Việt theo Unicode NFC."
        )
        requirements = enforce_nfc(
            f"Sinh viên nắm vững kiến thức nền tảng về {core_skills_str}; thiết kế lược đồ cơ sở dữ liệu quan hệ có ràng buộc khóa ngoại chặt chẽ; viết bộ kiểm thử tự động kiểm chứng các bất biến miền nghiệp vụ."
        )
        expected_results = enforce_nfc(
            f"1) Báo cáo đề cương và quyển báo cáo toàn văn chuẩn Quyết định 369/QĐ-ĐHKTCN; 2) Gói mã nguồn thực thi hoàn chỉnh kèm lược đồ SQL và tài liệu hướng dẫn tái lập; 3) Bộ kịch bản kiểm thử ràng buộc kỹ thuật cho {sys_phrase}."
        )

        topics.append(
            {
                "id": tid,
                "title": title,
                "description": description,
                "requirements": requirements,
                "expected_results": expected_results,
                "lecturer_id": int(lec["id"]),
                "creator_id": int(creator_id),
                "source": source_val,
                "status": t_status,
                "approval_status": app_status,
                "rejection_reason": rej_reason,
                "round_id": round_id,
                "max_slots": 2 if (t_idx % 3 == 0) else 1,
                "type": t_type,
                "cluster_id": clu_key,
                "enterprise_id": ent_id,
                "system_phrase": sys_phrase,
                "problem_phrase": prob_phrase,
                "method_phrase": meth_phrase,
                "context_phrase": ctx_phrase,
                "created_at": "2026-08-10 08:00:00" if round_id == 3 else "2025-09-05 08:00:00",
            }
        )

    # Enterprise B2B Topics
    enterprise_topics: list[dict[str, Any]] = []
    for et_idx in range(n_ent_topics):
        et_id = et_idx + 1
        ent = enterprises[et_idx % len(enterprises)]
        clu_key = cluster_keys[(et_idx + 2) % len(cluster_keys)]
        clu = clusters_map[clu_key]

        sys_phrase = clu["systems"][(et_idx * 3) % len(clu["systems"])]
        prob_phrase = clu["problems"][(et_idx * 5 + 1) % len(clu["problems"])]
        meth_phrase = clu["methods"][(et_idx * 7 + 2) % len(clu["methods"])]

        et_title = enforce_nfc(
            f"Chuyên đề thực tập B2B #{et_id:02d}: Phát triển và kiểm thử {sys_phrase} áp dụng {meth_phrase} xử lý {prob_phrase} tại {ent['name']}"
        )
        while et_title in seen_titles:
            et_title = enforce_nfc(et_title + f" (Đợt {et_id})")
        seen_titles.add(et_title)

        enterprise_topics.append(
            {
                "id": et_id,
                "enterprise_id": int(ent["id"]),
                "title": et_title,
                "description": enforce_nfc(
                    f"Chương trình thực tập doanh nghiệp hợp tác giữa Khoa Công nghệ thông tin — CTUT và {ent['name']} ({ent['address']}). "
                    f"Sinh viên tham gia trực tiếp quy trình phân tích, lập trình và kiểm thử {sys_phrase} nhằm giải quyết {prob_phrase} dưới sự hướng dẫn của Mentor doanh nghiệp và Giảng viên hướng dẫn."
                ),
                "requirements": list(clu["core_skills"][:4]),
                "skill_requirements": "; ".join(clu["core_skills"][:4]),
                "budget_sponsored": float(4500000 + (et_idx % 6) * 500000),
                "positions": 5,
                "status": "active",
                "audit_status": "approved",
                "audit_comment": "Hội đồng Khoa Công nghệ thông tin đã thẩm định đề cương thực tập và điều kiện hướng dẫn tại doanh nghiệp.",
                "cluster_id": clu_key,
                "created_at": "2026-06-15 08:00:00",
            }
        )

    return topics, enterprise_topics


def build_pdf_sections_for_job(
    pdf_type: str,
    title: str,
    student_name: str,
    student_code: str,
    class_name: str,
    lecturer_name: str,
    enterprise_name: str,
    clu: dict[str, Any],
    sys_phrase: str,
    prob_phrase: str,
    meth_phrase: str,
    ctx_phrase: str,
    extra_note: str,
) -> list[dict[str, Any]]:
    """Builds rich, non-repetitive Vietnamese academic prose sections tailored to the specific topic and cluster."""
    skills_str = ", ".join(clu["core_skills"])
    arch_str = " -> ".join(clu["architecture_nodes"])

    if pdf_type == "PDF-TYPE-01":
        return [
            {
                "heading": "1. Đặt vấn đề và Bối cảnh thực tiễn tại đơn vị",
                "paragraphs": [
                    f"Trong bối cảnh chuyển đổi số tại {ctx_phrase}, nhu cầu vận hành {sys_phrase} đòi hỏi tính chính xác cao và khả năng kiểm soát chặt chẽ đối với bài toán {prob_phrase}. Qua khảo sát thực tế cho đề tài '{title}', sinh viên {student_name} ({student_code}, lớp {class_name}) dưới sự hướng dẫn của {lecturer_name} xác định các hạn chế của quy trình thủ công hiện hữu và sự cần thiết phải chuẩn hóa luồng dữ liệu.",
                    f"Tại {clu['sub_department']} thuộc Khoa Công nghệ thông tin — Trường Đại học Kỹ thuật - Công nghệ Cần Thơ, đề cương nghiên cứu này tập trung phân tích ranh giới giao dịch, chuẩn hóa tiếng Việt Unicode NFC và thiết lập cơ chế kiểm chứng tự động. {extra_note}",
                ],
            },
            {
                "heading": "2. Mục tiêu nghiên cứu và Đóng góp kỹ thuật",
                "paragraphs": [
                    f"Mục tiêu tổng quát của đề tài là nghiên cứu, thiết kế và hiện thực hóa {sys_phrase} dựa trên {meth_phrase} nhằm giải quyết triệt để {prob_phrase} trong môi trường vận hành tại {ctx_phrase}.",
                    f"Về mặt kỹ thuật, giải pháp tích hợp bộ công nghệ {skills_str}, đảm bảo tách biệt hoàn toàn giữa tầng logic miền nghiệp vụ cốt lõi và tầng giao tiếp cơ sở dữ liệu quan hệ, đồng thời duy trì nhật ký kiểm toán minh bạch cho mọi thao tác cập nhật trạng thái.",
                ],
            },
            {
                "heading": "3. Phạm vi đề tài và Đối tượng khảo sát",
                "paragraphs": [
                    f"Phạm vi triển khai của đề tài bao gồm các phân hệ quản trị danh mục, điều phối quy trình xử lý {prob_phrase}, kiểm tra phân quyền theo vai trò và kết xuất báo cáo đối soát tại {ctx_phrase}.",
                    f"Hệ thống chỉ sử dụng tập dữ liệu kiểm thử tổng hợp (synthetic fixture) đã được chuẩn hóa theo quy định bảo mật thông tin cá nhân, tuyệt đối không lưu trữ dữ liệu nhạy cảm chưa qua ẩn danh hóa.",
                ],
            },
            {
                "heading": "4. Phương pháp luận và Quy trình thực nghiệm",
                "paragraphs": [
                    f"Nhóm thực hiện áp dụng phương pháp phát triển phần mềm lặp tăng trưởng kết hợp kiểm thử hướng bất biến (Invariant-Driven Verification) dựa trên {meth_phrase}. Mỗi chức năng đều được đặc tả rõ điều kiện tiền đề, điều kiện hậu nghiệm và quy tắc thu hồi giao dịch khi xảy ra ngoại lệ.",
                    f"Quá trình kiểm chứng đề cương tuân thủ cơ chế băm nội dung chuẩn hóa SHA-256 sau khi lược bỏ các từ khóa hành chính nhằm đánh giá khách quan mức độ độc đáo của phương pháp giải quyết bài toán {prob_phrase}.",
                ],
            },
            {
                "heading": "5. Kiến trúc hệ thống và Ràng buộc toàn vẹn",
                "paragraphs": [
                    f"Kiến trúc tổng thể của {sys_phrase} được tổ chức thành bốn tầng rõ rệt: {arch_str}. Mọi yêu cầu thay đổi trạng thái đều đi qua bộ lọc xác thực phiên làm việc và kiểm tra khóa ngoại nghiêm ngặt.",
                    f"Hệ thống áp dụng khóa dòng bi quan SELECT FOR UPDATE trên các bản ghi hạn mức và hồ sơ giao dịch nhằm ngăn chặn hoàn toàn hiện tượng tranh chấp đồng thời trong các đợt truy cập cao điểm.",
                ],
            },
            {
                "heading": "6. Kế hoạch thực hiện 15 tuần và Sản phẩm dự kiến",
                "paragraphs": [
                    f"Lộ trình 15 tuần của học kỳ được chia thành bốn cột mốc kiểm soát chính: Tuần 1 đến Tuần 4 hoàn thiện đặc tả yêu cầu và thiết kế lược đồ cơ sở dữ liệu; Tuần 5 đến Tuần 8 xây dựng mô-đun lõi áp dụng {meth_phrase}; Tuần 9 đến Tuần 12 tích hợp giao diện và kiểm thử bảo mật RBAC/IDOR; Tuần 13 đến Tuần 15 đóng gói mã nguồn và hoàn chỉnh quyển báo cáo khóa luận.",
                    f"Sản phẩm bàn giao cuối kỳ gồm quyển báo cáo toàn văn PDF, gói mã nguồn thực thi đã qua kiểm tra cú pháp tự động và bộ dữ liệu kiểm thử tái lập được dưới sự thẩm định của {lecturer_name}.",
                ],
            },
        ]

    if pdf_type == "PDF-TYPE-02":
        return [
            {
                "heading": "1. Tổng hợp công việc hoàn thành trong tuần cột mốc",
                "paragraphs": [
                    f"Trong tuần báo cáo cột mốc này, sinh viên {student_name} ({student_code}, lớp {class_name}) đã hoàn thành việc phân tích chi tiết và lập trình mô-đun xử lý {prob_phrase} cho {sys_phrase} thuộc đề tài '{title}'. {extra_note}",
                    f"Các cấu phần mã nguồn thuộc cụm {clu['cluster_id']} được chuẩn hóa theo bộ kỹ năng {skills_str}, đảm bảo 100% chuỗi dữ liệu tiếng Việt đi qua bước chuẩn hóa Unicode NFC trước khi ghi nhận vào cơ sở dữ liệu.",
                ],
            },
            {
                "heading": "2. Kết quả kỹ thuật, Mô-đun mã nguồn và Kiểm thử",
                "paragraphs": [
                    f"Đã hiện thực hóa thành công luồng kiến trúc {arch_str} sử dụng {meth_phrase}. Bộ kiểm thử đơn vị và kiểm thử tích hợp đã được thực thi trên môi trường container cô lập với kết quả vượt qua toàn bộ các ca kiểm tra ràng buộc khóa ngoại và phân quyền.",
                    f"Tiến hành đo kiểm độ ổn định của giao dịch cơ sở dữ liệu khi xử lý các yêu cầu đồng thời tại {ctx_phrase}, xác nhận không phát sinh bản ghi trùng lặp hoặc trạng thái mồ côi.",
                ],
            },
            {
                "heading": "3. Khó khăn phát sinh và Giải pháp khắc phục",
                "paragraphs": [
                    f"Trong quá trình tích hợp mô-đun xử lý {prob_phrase}, nhóm phát hiện nguy cơ sai lệch mã băm khi dữ liệu đầu vào chứa ký tự dấu thanh tổ hợp rời. Giải pháp đã áp dụng là cưỡng chế hàm chuẩn hóa Normalizer::FORM_C ngay tại cổng tiếp nhận dữ liệu.",
                    f"Bên cạnh đó, dưới sự góp ý của {lecturer_name} và đơn vị phối hợp {enterprise_name}, cấu trúc chỉ mục truy vấn đã được tinh chỉnh để tối ưu hóa tốc độ lọc danh sách hồ sơ.",
                ],
            },
            {
                "heading": "4. Kế hoạch công việc tuần tiếp theo",
                "paragraphs": [
                    f"Trong giai đoạn kế tiếp, sinh viên tập trung mở rộng kịch bản kiểm thử biên âm tính cho {sys_phrase}, bổ sung cơ chế xử lý thoái lui an toàn khi dịch vụ phụ trợ ngắt kết nối và hoàn thiện tài liệu đặc tả giao diện lập trình.",
                    f"Chuẩn bị đầy đủ biên bản đối soát dữ liệu và cập nhật sổ nhật ký hướng dẫn tuần tiếp theo trên hệ thống quản lý khóa luận của Khoa Công nghệ thông tin.",
                ],
            },
            {
                "heading": "5. Tự đánh giá mức độ hoàn thành chỉ tiêu",
                "paragraphs": [
                    f"Đối chiếu với kế hoạch 15 tuần trong đề cương đã được phê duyệt, khối lượng công việc thực tế tại tuần cột mốc này đạt 100% chỉ tiêu đề ra cả về chất lượng mã nguồn lẫn độ phủ tài liệu kỹ thuật.",
                    f"Toàn bộ tệp mã nguồn và kịch bản SQL đều tuân thủ quy tắc đặt tên, chú thích rõ ràng và sẵn sàng cho đợt quét kiểm tra tính liêm chính học thuật.",
                ],
            },
            {
                "heading": "6. Nhận xét của Giảng viên hướng dẫn và Mentor",
                "paragraphs": [
                    f"Giảng viên hướng dẫn {lecturer_name} ghi nhận sinh viên {student_name} có thái độ làm việc nghiêm túc, nắm vững phương pháp {meth_phrase} và giải quyết đúng trọng tâm bài toán {prob_phrase}.",
                    f"Đồng ý phê duyệt báo cáo tiến độ tuần cột mốc này và yêu cầu sinh viên tiếp tục duy trì kỷ luật chuẩn hóa dữ liệu trong các tuần tiếp theo.",
                ],
            },
        ]

    if pdf_type == "PDF-TYPE-03":
        return [
            {
                "heading": "Chương 1: Tổng quan bài toán và Phạm vi khóa luận",
                "paragraphs": [
                    f"Khóa luận tốt nghiệp '{title}' do sinh viên {student_name} (MSSV: {student_code}, Lớp: {class_name}) thực hiện dưới sự hướng dẫn khoa học của {lecturer_name} tại {clu['sub_department']} — Khoa Công nghệ thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ. Đề tài xuất phát từ nhu cầu thực tiễn tại {ctx_phrase} trong việc xây dựng {sys_phrase} có độ tin cậy cao.",
                    f"Bài toán cốt lõi được giải quyết trong công trình này là {prob_phrase} thông qua việc áp dụng {meth_phrase}. Toàn bộ phạm vi nghiên cứu tuân thủ chặt chẽ Quyết định số 369/QĐ-ĐHKTCN và Quyết định số 339/QĐ-ĐHKTCN về quản lý chất lượng đào tạo đại học.",
                    f"Tóm tắt đóng góp chính của khóa luận: thiết kế mô hình phân tầng rõ ràng ({arch_str}), xây dựng bộ quy tắc bảo toàn tính toàn vẹn dữ liệu và xác thực hiệu quả qua bộ kịch bản kiểm thử tổng hợp. {extra_note}",
                ],
            },
            {
                "heading": "Chương 2: Cơ sở lý thuyết và Công nghệ nền tảng",
                "paragraphs": [
                    f"Chương này trình bày nền tảng lý thuyết của {meth_phrase} cùng hệ sinh thái công nghệ {skills_str} được lựa chọn để phát triển {sys_phrase}. Các nguyên lý thiết kế miền nghiệp vụ, kiểm soát tương tranh trong hệ quản trị cơ sở dữ liệu quan hệ và chuẩn hóa chuỗi Unicode NFC được phân tích chuyên sâu.",
                    f"Đặc biệt, khóa luận làm rõ quy trình mật mã hậu kiểm sáu bước từ chuẩn hóa chuỗi đầu vào, canonical hóa cấu trúc JSON theo đặc tả IETF RFC 8785, băm mật mã SHA-256 đến ký số đường cong elliptic Ed25519 (RFC 8032).",
                    f"Ngoài ra, cơ chế phát hiện tương đồng mã nguồn bằng thuật toán vân tay trượt Winnowing trên chuỗi token chuẩn hóa cũng được trình bày nhằm bảo đảm tính liêm chính học thuật.",
                ],
            },
            {
                "heading": "Chương 3: Phân tích thiết kế kiến trúc và Lược đồ dữ liệu",
                "paragraphs": [
                    f"Kiến trúc của {sys_phrase} được thiết kế theo mô hình bốn tầng ({arch_str}) giúp cô lập hoàn toàn các quy tắc nghiệp vụ cốt lõi khỏi cơ sở dữ liệu và các dịch vụ ngoại vi. Mọi tương tác giữa các mô-đun đều thông qua giao diện cổng kết nối (Ports and Adapters) rõ ràng.",
                    f"Lược đồ cơ sở dữ liệu được chuẩn hóa đạt dạng chuẩn thứ ba (3NF) với hệ thống khóa chính, khóa ngoại và chỉ mục tổ hợp phục vụ truy vấn phân trang nhanh. Các thao tác cập nhật quan trọng đối với {prob_phrase} đều được bọc trong giao dịch nguyên tử kèm khóa dòng bi quan SELECT FOR UPDATE.",
                    f"Bên cạnh đó, thiết kế giao diện tuân thủ chuẩn Executive Bento và nguyên tắc trung thực trạng thái dữ liệu (Anti-Fake-Zero), phân biệt minh bạch giữa trạng thái chưa cập nhật (NULL) và giá trị điểm số bằng không.",
                ],
            },
            {
                "heading": "Chương 4: Triển khai thực nghiệm và Kiểm thử ràng buộc",
                "paragraphs": [
                    f"Quá trình thực nghiệm được tiến hành trên môi trường container Linux tiêu chuẩn với bộ dữ liệu kiểm thử tổng hợp mô phỏng hoạt động tại {ctx_phrase}. Các mô-đun của {sys_phrase} được kiểm tra cú pháp tự động và kiểm thử hồi quy qua các kịch bản dương tính lẫn âm tính.",
                    f"Kết quả kiểm chứng cho thấy phương pháp {meth_phrase} xử lý chính xác bài toán {prob_phrase}, chặn đứng 100% các truy cập trái phép vi phạm phân quyền RBAC/IDOR và duy trì tính nhất quán dữ liệu tuyệt đối khi xảy ra lỗi ngoại lệ.",
                    f"Lưu ý về tính trung thực khoa học: toàn bộ số liệu kiểm thử trong báo cáo này phản ánh kết quả xác minh ràng buộc trên bộ dữ liệu tổng hợp (synthetic test fixture), không tuyên bố làm số liệu đo đạc hiệu năng sản xuất thực tế.",
                ],
            },
            {
                "heading": "Chương 5: Kết luận, Đóng góp và Hướng phát triển",
                "paragraphs": [
                    f"Khóa luận đã hoàn thành đầy đủ các mục tiêu đề ra trong đề cương: xây dựng hoàn chỉnh {sys_phrase} ứng dụng {meth_phrase}, giải quyết hiệu quả {prob_phrase} cho {ctx_phrase} và vượt qua toàn bộ các cổng kiểm định chất lượng kỹ thuật.",
                    f"Trong thời gian tới, nhóm nghiên cứu dự kiến mở rộng khả năng tích hợp của hệ thống với các dịch vụ phân tích hỗ trợ quyết định và tối ưu hóa hơn nữa quy trình đồng bộ dữ liệu ngoại tuyến.",
                    f"Sinh viên {student_name} xin trân trọng cảm ơn {lecturer_name} cùng quý Thầy Cô thuộc {clu['sub_department']} — Khoa Công nghệ thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ đã tận tình hướng dẫn trong suốt quá trình thực hiện đề tài.",
                ],
            },
            {
                "heading": "Danh mục Tài liệu tham khảo chuẩn IEEE / CTUT",
                "paragraphs": [
                    f"[1] Trường Đại học Kỹ thuật - Công nghệ Cần Thơ, Quyết định số 369/QĐ-ĐHKTCN và Quyết định số 339/QĐ-ĐHKTCN ban hành Quy định quản lý đồ án, khóa luận và thực tập tốt nghiệp ngành Công nghệ thông tin.",
                    f"[2] IETF Standards Track, RFC 8785: JSON Canonicalization Scheme (JCS) và RFC 8032: Edwards-Curve Digital Signature Algorithm (EdDSA) ứng dụng trong bảo chứng hồ sơ học thuật số.",
                    f"[3] Tài liệu chuyên khảo cụm chuyên ngành {clu['name_vi']} ({clu['cluster_id']}): Phương pháp {meth_phrase} và ứng dụng trong {sys_phrase}.",
                ],
            },
        ]

    if pdf_type == "PDF-TYPE-04":
        return [
            {
                "heading": "Phần 1: Giới thiệu đơn vị thực tập và Quy trình làm việc",
                "paragraphs": [
                    f"Báo cáo tổng kết đợt thực tập doanh nghiệp của sinh viên {student_name} (MSSV: {student_code}, Lớp: {class_name}) tại đơn vị đối tác {enterprise_name} dưới sự hướng dẫn học thuật của {lecturer_name}. Chuyên đề thực tập mang tên: '{title}'.",
                    f"Tại {enterprise_name}, sinh viên được tiếp cận quy trình phát triển phần mềm chuyên nghiệp, tìm hiểu quy tắc quản lý mã nguồn, bảo mật thông tin và quy trình kiểm thử chất lượng sản phẩm thuộc lĩnh vực {clu['name_vi']}.",
                    f"Đơn vị thực tập đã bố trí Mentor kỹ thuật trực tiếp phân công nhiệm vụ, rà soát mã nguồn hàng tuần và đánh giá mức độ tuân thủ kỷ luật lao động của sinh viên. {extra_note}",
                ],
            },
            {
                "heading": "Phần 2: Nội dung công việc chuyên môn và Nhiệm vụ được giao",
                "paragraphs": [
                    f"Trong suốt thời gian thực tập, sinh viên trực tiếp tham gia xây dựng và kiểm thử mô-đun thuộc {sys_phrase}, áp dụng {meth_phrase} nhằm giải quyết bài toán {prob_phrase} trong môi trường dự án thực tế.",
                    f"Các công nghệ sử dụng trực tiếp trong đợt thực tập gồm {skills_str}, kết hợp chuẩn hóa dữ liệu tiếng Việt Unicode NFC và thiết kế giao diện thân thiện với người dùng cuối.",
                    f"Sinh viên đã thực hiện đầy đủ các bước từ phân tích yêu cầu nghiệp vụ, viết kịch bản tạo bảng SQL, lập trình tầng xử lý giao dịch đến viết kịch bản kiểm thử tự động theo kiến trúc {arch_str}.",
                ],
            },
            {
                "heading": "Phần 3: Kết quả đạt được, Kiểm thử sản phẩm và Bài học kinh nghiệm",
                "paragraphs": [
                    f"Kết thúc đợt thực tập tại {enterprise_name}, phân hệ {sys_phrase} do sinh viên phụ trách đã hoàn thành đúng tiến độ, vượt qua các ca kiểm thử nghiệm thu nội bộ và xử lý ổn định bài toán {prob_phrase}.",
                    f"Qua quá trình làm việc thực tế, sinh viên rèn luyện được kỹ năng làm việc nhóm theo mô hình Agile/Scrum, kỹ năng đọc hiểu tài liệu thiết kế hệ thống và tác phong kỷ luật của kỹ sư công nghệ thông tin.",
                    f"Những kinh nghiệm thực tiễn thu nhận được từ doanh nghiệp là nền tảng quan trọng giúp sinh viên hoàn thiện năng lực nghề nghiệp trước khi tốt nghiệp tại Khoa Công nghệ thông tin — CTUT.",
                ],
            },
            {
                "heading": "Phần 4: Nhật ký công việc tổng hợp và Nhận xét của Mentor doanh nghiệp",
                "paragraphs": [
                    f"Sổ nhật ký thực tập ghi nhận đầy đủ tiến độ 15 tuần làm việc tại {enterprise_name}, trong đó các tuần cột mốc (Tuần 1, 4, 8, 12, 15) đều có tệp báo cáo PDF đính kèm và chữ ký xác nhận tiến độ.",
                    f"Đại diện hướng dẫn tại {enterprise_name} đánh giá cao tinh thần chủ động học hỏi, khả năng vận dụng kiến thức {skills_str} và chất lượng sản phẩm bàn giao của sinh viên {student_name} ({student_code}).",
                    f"Hồ sơ thực tập đủ điều kiện trình Hội đồng Khoa Công nghệ thông tin nghiệm thu và tổng hợp điểm học phần Thực tập tốt nghiệp theo biểu mẫu BM 2.6a (Quyết định 369/QĐ-ĐHKTCN).",
                ],
            },
        ]

    # Default: PDF-TYPE-05 (Supporting / Administrative / NCKH / Resolution / Proof)
    return [
        {
            "heading": "1. Thông tin định danh hồ sơ và Căn cứ học vụ QĐ-339 / QĐ-369",
            "paragraphs": [
                f"Văn bản / Minh chứng học thuật chính thức gắn với hồ sơ của sinh viên {student_name} (MSSV: {student_code}, Lớp: {class_name}), thuộc đề tài hoặc công trình '{title}' dưới sự hướng dẫn và thẩm định của {lecturer_name} tại Khoa Công nghệ thông tin — Trường Đại học Kỹ thuật - Công nghệ Cần Thơ.",
                f"Hồ sơ được lập căn cứ theo Quyết định số 339/QĐ-ĐHKTCN và Quyết định số 369/QĐ-ĐHKTCN, áp dụng cho lĩnh vực chuyên môn {clu['name_vi']} ({clu['cluster_id']}) với trọng tâm kỹ thuật là {meth_phrase} giải quyết bài toán {prob_phrase} cho {sys_phrase}.",
            ],
        },
        {
            "heading": "2. Nội dung chi tiết minh chứng học thuật và Xác nhận toàn vẹn",
            "paragraphs": [
                f"Nội dung thẩm định xác nhận toàn bộ thông tin kết quả nghiên cứu, tiến độ thực hiện tại {ctx_phrase} (đơn vị phối hợp: {enterprise_name}) và các chỉ số đánh giá đi kèm đều khớp 100% với bản ghi trong cơ sở dữ liệu học vụ. {extra_note}",
                f"Tài liệu này được chuẩn hóa theo bảng mã Unicode Normalization Form C (NFC), đóng băng dấu thời gian logic tại mốc 2026-10-06T00:00:00Z và lưu trữ bất biến trong kho hiện vật kiểm chứng của hệ thống Smart-Thesis.",
            ],
        },
    ]


def generate_blueprint(profile: str, mode: str) -> dict[str, Any]:
    rng = random.Random(CANONICAL_SEED)
    corpus = load_corpus_clusters()
    spec = load_profile_spec(profile)
    storage_prefix = f"sdae_{profile.lower()}_{mode.lower()}"

    rounds = build_rounds()
    skills = corpus["skills"]
    users, enterprises, user_skills = build_users_and_enterprises(profile, spec, corpus, rng)
    topics, enterprise_topics = build_topics_and_enterprise_topics(spec, corpus, users, enterprises)

    clusters_map: dict[str, dict[str, Any]] = corpus["clusters"]
    user_by_id = {int(u["id"]): u for u in users}
    user_by_uname = {u["username"]: u for u in users}
    ent_by_id = {int(e["id"]): e for e in enterprises}
    lecturers = [u for u in users if u["role"] == "lecturer" and u.get("is_active", 1) == 1 and u.get("account_status") == "active"]
    students = [u for u in users if u["role"] == "student"]

    #Artifact budget targets from profile spec
    pdfs_bd = spec["artifacts"]["pdfs_breakdown"]
    target_weekly_pdfs = int(pdfs_bd["weekly_checkpoint_pdfs"])
    target_outline_pdfs = int(pdfs_bd["outline_pdfs"])
    target_milestone_final_pdfs = int(pdfs_bd["milestone_final_pdfs"])
    target_supporting_pdfs = int(pdfs_bd["supporting_pdfs"])
    target_zips = int(spec["artifacts"]["zips_total"])

    # Split weekly checkpoint PDFs into thesis weekly vs enterprise weekly matching Policy B
    if profile == "LITE":
        target_ent_weekly_pdfs = 10
        target_thesis_zips = 20
        target_intern_zips = 4
    elif profile == "STANDARD":
        target_ent_weekly_pdfs = 105
        target_thesis_zips = 260
        target_intern_zips = 60
    else:
        target_ent_weekly_pdfs = 255
        target_thesis_zips = 744
        target_intern_zips = 180
    target_thesis_weekly_pdfs = target_weekly_pdfs - target_ent_weekly_pdfs

    n_registrations = int(spec["entities"]["registrations"])
    n_ent_internships = int(spec["entities"]["enterprise_internships"])
    n_councils = int(spec["entities"]["councils"])

    # Identify eligible K2022 & K2023 students first, prioritizing Hero students
    priority_unames = [
        "CNTT2210001",
        "KTPM2210001",
        "HTTT2210001",
        "KHMT2210001",
        "MMT2210001",
        "KTPM2311006",
        "CNTT2311001",
    ]
    ordered_reg_students: list[dict[str, Any]] = []
    seen_stu_ids: set[int] = set()
    for puname in priority_unames:
        if puname in user_by_uname:
            u = user_by_uname[puname]
            ordered_reg_students.append(u)
            seen_stu_ids.add(int(u["id"]))

    for u in students:
        uid = int(u["id"])
        if uid not in seen_stu_ids and u.get("cohort_year", 2023) in (2022, 2023):
            ordered_reg_students.append(u)
            seen_stu_ids.add(uid)
    for u in students:
        uid = int(u["id"])
        if uid not in seen_stu_ids:
            ordered_reg_students.append(u)
            seen_stu_ids.add(uid)

    # Approved topics for registrations, strictly partitioned by track ('thesis' vs 'internship')
    approved_topics = [t for t in topics if t["approval_status"] == "approved"]
    if not approved_topics:
        approved_topics = topics
    approved_thesis_topics = [t for t in approved_topics if t["type"] == "thesis"]
    approved_internship_topics = [t for t in approved_topics if t["type"] == "internship"]

    # Build Councils (councils & defense_councils)
    councils: list[dict[str, Any]] = []
    for c_idx in range(n_councils):
        cid = c_idx + 1
        c_round = 1 if (c_idx < max(1, n_councils // 2)) else 2
        chair_lec = lecturers[(c_idx * 2) % len(lecturers)]
        sec_lec = lecturers[(c_idx * 2 + 1) % len(lecturers)]
        rev_lec = lecturers[(c_idx * 2 + 2) % len(lecturers)]
        session_val = "morning" if (cid % 2 == 1) else "afternoon"
        room_str = f"Phòng Hội thảo CNTT-P20{(cid % 8) + 1} (Khu II CTUT)"
        councils.append(
            {
                "id": cid,
                "name": f"Hội đồng Bảo vệ Khóa luận CNTT - Tiểu ban {cid:02d}",
                "council_name": f"Hội đồng Bảo vệ Khóa luận CNTT - Tiểu ban {cid:02d}",
                "program_type": "standard",
                "round_id": c_round,
                "defense_date": f"2026-09-{(15 + (cid % 12)):02d}",
                "session": session_val,
                "time_slot": "07:30-11:30" if session_val == "morning" else "13:30-17:30",
                "room": room_str,
                "location": room_str,
                "status": "published",
                "members": {
                    "chair_id": int(chair_lec["id"]),
                    "secretary_id": int(sec_lec["id"]),
                    "reviewer_id": int(rev_lec["id"]),
                },
            }
        )

    # Plan registrations and exact artifact allocations
    registrations: list[dict[str, Any]] = []
    pdf_jobs: list[dict[str, Any]] = []
    zip_jobs: list[dict[str, Any]] = []

    def add_pdf_job(
        pdf_type: str,
        rel_path: str,
        purpose: str,
        title: str,
        stu: dict[str, Any],
        lec: dict[str, Any],
        ent: dict[str, Any],
        round_label: str,
        topic_obj: dict[str, Any],
        extra_note: str,
        **meta_fields: Any,
    ) -> str:
        job_id = f"PDF-{len(pdf_jobs) + 1:05d}"
        clu_key = topic_obj.get("cluster_id", "CLU-SE-MICRO")
        clu = clusters_map.get(clu_key, clusters_map["CLU-SE-MICRO"])
        sections = build_pdf_sections_for_job(
            pdf_type=pdf_type,
            title=title,
            student_name=stu["full_name"],
            student_code=stu["username"],
            class_name=stu.get("class_name") or "CNTT2210A",
            lecturer_name=lec["full_name"],
            enterprise_name=ent["name"],
            clu=clu,
            sys_phrase=topic_obj.get("system_phrase", clu["systems"][0]),
            prob_phrase=topic_obj.get("problem_phrase", clu["problems"][0]),
            meth_phrase=topic_obj.get("method_phrase", clu["methods"][0]),
            ctx_phrase=topic_obj.get("context_phrase", clu["contexts"][0]),
            extra_note=extra_note,
        )
        job_record = {
            "job_id": job_id,
            "pdf_type": pdf_type,
            "purpose": purpose,
            "rel_path": rel_path,
            "title": title,
            "student_name": stu["full_name"],
            "student_code": stu["username"],
            "class_name": stu.get("class_name") or "CNTT2210A",
            "lecturer_name": lec["full_name"],
            "enterprise_name": ent["name"],
            "round_label": round_label,
            "cluster_id": clu_key,
            "sections": sections,
            "architecture_nodes": clu["architecture_nodes"],
            "table_rows": clu["technical_constraints_table"],
        }
        job_record.update(meta_fields)
        pdf_jobs.append(job_record)
        return rel_path

    # Determine how many registrations are active/completed (need outlines, weekly reports, etc.)
    # Golden Ratio: ~82% completed/approved_active, ~13% pending, ~5% rejected/cancelled
    n_completed_grad = max(12, min(n_registrations // 3, target_zips))
    n_rejected = max(2, n_registrations // 25)
    n_cancelled = max(1, n_registrations // 30)
    n_pending = max(3, (n_registrations * 11) // 100)
    n_approved_active = max(1, n_registrations - n_completed_grad - n_rejected - n_cancelled - n_pending)

    thesis_topic_cursor = 0
    intern_topic_cursor = 0
    intern_regs_allocated = 0

    # First construct base registration skeletons with strict THESIS vs INTERNSHIP track isolation
    for r_idx in range(n_registrations):
        rid = r_idx + 1
        stu = ordered_reg_students[r_idx % len(ordered_reg_students)]
        stu_uname = stu["username"]

        # Hero matching: KTPM2311006 -> GV_KTPM001 (thesis), CNTT2210001 -> GV_CNTT001 (thesis), KTPM2210001 -> DN26001 (internship)
        if stu_uname == "CNTT2210001":
            topic_obj = next(
                (t for t in approved_thesis_topics if user_by_id[t["lecturer_id"]]["username"] == "GV_CNTT001"),
                approved_thesis_topics[0],
            )
            round_id = 2
            outcome = "completed_graduated"
            reg_type = "thesis"
            cred_state: str | None = "ACTIVE"
        elif stu_uname == "KTPM2210001":
            topic_obj = approved_internship_topics[0]
            intern_topic_cursor = max(intern_topic_cursor, 1)
            intern_regs_allocated += 1
            round_id = 2
            outcome = "completed_graduated"
            reg_type = "internship"
            cred_state = "ACTIVE"
        elif stu_uname == "HTTT2210001":
            topic_obj = approved_thesis_topics[1 % len(approved_thesis_topics)]
            round_id = 2
            outcome = "completed_graduated"
            reg_type = "thesis"
            cred_state = "ISSUED"
        elif stu_uname == "KHMT2210001":
            topic_obj = approved_thesis_topics[2 % len(approved_thesis_topics)]
            round_id = 2
            outcome = "completed_graduated"
            reg_type = "thesis"
            cred_state = "GRADUATION_CONFIRMED"
        elif stu_uname == "MMT2210001":
            topic_obj = approved_thesis_topics[3 % len(approved_thesis_topics)]
            round_id = 1
            outcome = "completed_graduated"
            reg_type = "thesis"
            cred_state = "REVOKED"
        elif stu_uname == "KTPM2311006":
            topic_obj = next(
                (t for t in approved_thesis_topics if user_by_id[t["lecturer_id"]]["username"] == "GV_KTPM001"),
                approved_thesis_topics[4 % len(approved_thesis_topics)],
            )
            round_id = 3
            outcome = "approved_active"
            reg_type = "thesis"
            cred_state = "BUILDING"
        elif stu_uname == "CNTT2311001":
            topic_obj = approved_thesis_topics[5 % len(approved_thesis_topics)]
            Thesis_cursor_init = 6
            thesis_topic_cursor = max(thesis_topic_cursor, Thesis_cursor_init)
            round_id = 3
            outcome = "approved_active"
            reg_type = "thesis"
            cred_state = "BUILDING"
        else:
            remaining_work_slots = max(0, (n_completed_grad + n_approved_active) - r_idx)
            need_more_intern = (n_ent_internships - intern_regs_allocated)
            if r_idx < n_completed_grad:
                outcome = "completed_graduated"
                round_id = 1 if (r_idx % 2 == 0) else 2
                should_be_intern = (need_more_intern > 0) and (
                    (r_idx % 3 == 1) or (remaining_work_slots <= need_more_intern)
                )
                reg_type = "internship" if should_be_intern else "thesis"
                state_cycle = ["ACTIVE", "ACTIVE", "ISSUED", "GRADUATION_CONFIRMED", "REVOKED"]
                cred_state = state_cycle[r_idx % len(state_cycle)]
            elif r_idx < n_completed_grad + n_approved_active:
                outcome = "approved_active"
                round_id = 3
                should_be_intern = (need_more_intern > 0) and (
                    (r_idx % 3 == 1) or (remaining_work_slots <= need_more_intern)
                )
                reg_type = "internship" if should_be_intern else "thesis"
                cred_state = "BUILDING" if (r_idx % 3 != 2) else "NOT_ELIGIBLE"
            elif r_idx < n_completed_grad + n_approved_active + n_pending:
                outcome = "pending"
                round_id = 3
                reg_type = "thesis"
                cred_state = "NOT_ELIGIBLE" if (r_idx % 2 == 0) else None
            elif r_idx < n_completed_grad + n_approved_active + n_pending + n_rejected:
                outcome = "rejected"
                round_id = 3
                reg_type = "thesis"
                cred_state = None
            else:
                outcome = "cancelled"
                round_id = 2
                reg_type = "thesis"
                cred_state = None

            if reg_type == "internship":
                topic_obj = approved_internship_topics[intern_topic_cursor % len(approved_internship_topics)]
                intern_topic_cursor += 1
                intern_regs_allocated += 1
            else:
                topic_obj = approved_thesis_topics[thesis_topic_cursor % len(approved_thesis_topics)]
                thesis_topic_cursor += 1

        lec = user_by_id[int(topic_obj["lecturer_id"])]
        # Assign a defense council whose members do NOT include the supervisor (INV-DEF-01)
        valid_councils = [
            c for c in councils
            if int(lec["id"]) not in (c["members"]["chair_id"], c["members"]["secretary_id"], c["members"]["reviewer_id"])
        ]
        assigned_council = valid_councils[r_idx % len(valid_councils)] if valid_councils else councils[0]

        # QĐ-369 4-component scores
        if stu_uname == "CNTT2210001":
            scores = {"tp1": 9.30, "tp2": 9.20, "tp3": 9.30, "supervisor": 9.40, "c1": 9.30, "c2": 9.30, "c3": 9.30, "penalty_level": "none"}
        elif stu_uname == "KTPM2210001":
            scores = {"tp1": 9.00, "tp2": None, "tp3": 9.00, "supervisor": 9.10, "c1": 9.00, "c2": 9.00, "c3": 9.00, "penalty_level": "none"}
        else:
            base_s = round(7.00 + ((rid * 13) % 240) / 100.0, 2)
            tp2_val = None if reg_type == "internship" else round(max(6.50, min(9.80, base_s - 0.15)), 2)
            scores = {
                "tp1": round(max(6.50, min(9.80, base_s)), 2),
                "tp2": tp2_val,
                "tp3": round(max(6.80, min(9.80, base_s + 0.10)), 2),
                "supervisor": round(max(7.00, min(9.90, base_s + 0.20)), 2),
                "c1": round(max(6.80, min(9.80, base_s + 0.05)), 2),
                "c2": round(max(6.80, min(9.80, base_s - 0.05)), 2),
                "c3": round(max(6.50, min(9.80, base_s + 0.15)), 2),
                "penalty_level": "minor_10" if (rid % 19 == 0) else "none",
            }

        registrations.append(
            {
                "id": rid,
                "student_id": int(stu["id"]),
                "student_code": stu_uname,
                "student_name": stu["full_name"],
                "topic_id": int(topic_obj["id"]),
                "topic_title": topic_obj["title"],
                "lecturer_id": int(lec["id"]),
                "lecturer_name": lec["full_name"],
                "round_id": round_id,
                "type": reg_type,
                "cluster_id": topic_obj["cluster_id"],
                "target_outcome": outcome,
                "council_id": int(assigned_council["id"]),
                "outline_versions": 0,
                "outline_pdf_rel_path": None,
                "outline_v1_pdf_rel_path": None,
                "outline_v2_pdf_rel_path": None,
                "outline_file": None,
                "weekly_count": 0,
                "checkpoint_pdf_weeks": [],
                "weekly_pdf_rel_paths": {},
                "final_zip_rel_path": None,
                "final_pdf_rel_path": None,
                "post_defense_file": None,
                "resolution_file": None,
                "tp3_proof_url": None,
                "winnowing_cohort": None,
                "scores": scores,
                "credential_target_state": cred_state,
                "has_ip_cert": outcome == "completed_graduated",
                "has_grade_appeal": (stu_uname == "MMT2210001") or (outcome == "completed_graduated" and rid % 9 == 0),
                "enterprise_internship": None,
            }
        )

    # Eligible registrations for outlines and weekly reports (completed_graduated + approved_active)
    work_regs = [r for r in registrations if r["target_outcome"] in ("completed_graduated", "approved_active")]

    # 1) Allocate exact `target_outline_pdfs` (PDF-TYPE-01: 40 in LITE, 670 in STANDARD, 1483 in FULL)
    # Give every work_reg up to target_outline_pdfs an outline v1, and distribute remaining budget as v2 revisions (and v3 if needed)
    outline_pdfs_created = 0
    for idx, reg in enumerate(work_regs):
        if outline_pdfs_created >= target_outline_pdfs:
            break
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]

        v1_rel = f"{storage_prefix}/outlines/de_cuong_reg_{rid:04d}_v1.pdf"
        add_pdf_job(
            pdf_type="PDF-TYPE-01",
            rel_path=v1_rel,
            purpose="outline_v1",
            title=topic_obj["title"],
            stu=stu,
            lec=lec,
            ent=ent,
            round_label=r_label,
            topic_obj=topic_obj,
            extra_note=f"Phiên bản đề cương v1 nộp lần đầu cho hồ sơ đăng ký #{rid:04d}.",
            registration_id=rid,
            version=1,
        )
        reg["outline_versions"] = 1
        reg["outline_pdf_rel_path"] = v1_rel
        reg["outline_v1_pdf_rel_path"] = v1_rel
        reg["outline_file"] = v1_rel
        outline_pdfs_created += 1

    # Second pass for v2 outlines (e.g. v1 rejected -> v2 approved, including KTPM2311006 and CNTT2210001!)
    for idx, reg in enumerate(work_regs):
        if outline_pdfs_created >= target_outline_pdfs:
            break
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]

        v2_rel = f"{storage_prefix}/outlines/de_cuong_reg_{rid:04d}_v2.pdf"
        add_pdf_job(
            pdf_type="PDF-TYPE-01",
            rel_path=v2_rel,
            purpose="outline_v2",
            title=topic_obj["title"],
            stu=stu,
            lec=lec,
            ent=ent,
            round_label=r_label,
            topic_obj=topic_obj,
            extra_note=f"Ghi nhận chỉnh sửa theo phản hồi của Giảng viên hướng dẫn {lec['full_name']}: Bổ sung bảng kiểm chứng ràng buộc giao dịch và sơ đồ kiến trúc chi tiết cho hồ sơ #{rid:04d} (Phiên bản v2).",
            registration_id=rid,
            version=2,
        )
        reg["outline_versions"] = 2
        reg["outline_pdf_rel_path"] = v2_rel
        reg["outline_v2_pdf_rel_path"] = v2_rel
        reg["outline_file"] = v2_rel
        outline_pdfs_created += 1

    # Third pass if target_outline_pdfs > 2 * len(work_regs)
    extra_outline_seq = 1
    while outline_pdfs_created < target_outline_pdfs:
        reg = work_regs[(extra_outline_seq - 1) % len(work_regs)]
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]
        v_num = 3 + ((extra_outline_seq - 1) // len(work_regs))
        v_rel = f"{storage_prefix}/outlines/de_cuong_reg_{rid:04d}_v{v_num}_{extra_outline_seq:04d}.pdf"
        add_pdf_job(
            pdf_type="PDF-TYPE-01",
            rel_path=v_rel,
            purpose=f"outline_v{v_num}",
            title=topic_obj["title"],
            stu=stu,
            lec=lec,
            ent=ent,
            round_label=r_label,
            topic_obj=topic_obj,
            extra_note=f"Bản cập nhật phụ lục đề cương mở rộng lần thứ {v_num} (mã #{extra_outline_seq:04d}) theo góp ý hội đồng bộ môn.",
            registration_id=rid,
            version=v_num,
        )
        outline_pdfs_created += 1
        extra_outline_seq += 1

    # 2) Allocate exact `target_thesis_weekly_pdfs` (PDF-TYPE-02: 90 in LITE, 1125 in STANDARD, 3152 in FULL)
    # Policy B: Every registration in work_regs gets weekly logbook rows (weeks 1..12 or 1..15),
    # and exact checkpoint weeks (from [1, 4, 8, 12, 15, 2, 6, 10, 14]) get physical PDFs so
    # weekly_report_pdf_required == weekly_report_pdf_actual == target_thesis_weekly_pdfs and missing_pdf_count == 0!
    checkpoint_order = [1, 4, 8, 12, 15, 2, 6, 10, 14, 3, 5, 7, 9, 11, 13]
    for reg in work_regs:
        reg["weekly_count"] = 15 if reg["target_outcome"] == "completed_graduated" else 10

    thesis_weekly_created = 0
    for w_num in checkpoint_order:
        if thesis_weekly_created >= target_thesis_weekly_pdfs:
            break
        for reg in work_regs:
            if thesis_weekly_created >= target_thesis_weekly_pdfs:
                break
            if w_num > reg["weekly_count"]:
                reg["weekly_count"] = w_num
            rid = reg["id"]
            stu = user_by_id[reg["student_id"]]
            lec = user_by_id[reg["lecturer_id"]]
            topic_obj = topics[reg["topic_id"] - 1]
            ent = enterprises[rid % len(enterprises)]
            r_label = rounds[reg["round_id"] - 1]["name"]

            w_rel = f"{storage_prefix}/weekly/bao_cao_tuan_reg_{rid:04d}_w{w_num:02d}.pdf"
            add_pdf_job(
                pdf_type="PDF-TYPE-02",
                rel_path=w_rel,
                purpose="weekly_checkpoint",
                title=topic_obj["title"],
                stu=stu,
                lec=lec,
                ent=ent,
                round_label=r_label,
                topic_obj=topic_obj,
                extra_note=f"Báo cáo tiến độ tuần cột mốc thứ {w_num:02d} (Policy B Checkpoint Week) của hồ sơ #{rid:04d}.",
                registration_id=rid,
                week_number=w_num,
            )
            reg["checkpoint_pdf_weeks"].append(w_num)
            reg["weekly_pdf_rel_paths"][str(w_num)] = w_rel
            thesis_weekly_created += 1

    # 3) Build Enterprise B2B Internships & allocate exact `target_ent_weekly_pdfs` (10 in LITE, 105 in STANDARD, 255 in FULL)
    # Strictly isolate INTERNSHIP registrations (`r["type"] == "internship"`) from THESIS registrations
    intern_regs = sorted(
        [r for r in registrations if r["type"] == "internship"],
        key=lambda r: (0 if r["student_code"] == "KTPM2210001" else 1, r["id"]),
    )

    enterprise_internships_plan: list[dict[str, Any]] = []
    for i_idx in range(n_ent_internships):
        iid = i_idx + 1
        linked_reg = intern_regs[i_idx % len(intern_regs)]
        stu = user_by_id[linked_reg["student_id"]]
        et_obj = enterprise_topics[i_idx % len(enterprise_topics)]
        ent = ent_by_id[int(et_obj["enterprise_id"])]

        if i_idx == 0 and linked_reg["student_code"] == "KTPM2210001":
            ent = ent_by_id[1]
            et_obj = enterprise_topics[0]

        i_status = "completed" if (i_idx < max(5, (n_ent_internships * 2) // 3)) else "active"
        letter_cycle = ["issued", "issued", "pending", "lost", "canceled"]
        l_target = "issued" if i_idx < 2 else letter_cycle[i_idx % len(letter_cycle)]

        intern_plan = {
            "id": iid,
            "registration_id": int(linked_reg["id"]),
            "student_id": int(stu["id"]),
            "student_code": stu["username"],
            "student_name": stu["full_name"],
            "enterprise_id": int(ent["id"]),
            "enterprise_name": ent["name"],
            "enterprise_actor_id": int(ent["account_user_id"]),
            "enterprise_topic_id": int(et_obj["id"]),
            "topic_title": et_obj["title"],
            "cluster_id": et_obj["cluster_id"],
            "application_status": "accepted",
            "internship_status": i_status,
            "letter_target": l_target,
            "weekly_count": 6,
            "checkpoint_pdf_weeks": [],
            "weekly_pdf_rel_paths": {},
            "final_zip_rel_path": None,
            "final_pdf_rel_path": None,
            "tp3_proof_url": None,
            "criteria_scores": {f"criterion_{c}": round(8.2 + ((iid + c) % 15) * 0.1, 1) for c in range(1, 14)},
            "comment": enforce_nfc(
                f"Sinh viên {stu['full_name']} ({stu['username']}) hoàn thành tốt nhiệm vụ thực tập kỹ sư phần mềm tại {ent['name']}, tuân thủ quy định bảo mật và quy trình kiểm thử theo BM 2.6a."
            ),
        }
        enterprise_internships_plan.append(intern_plan)
        if linked_reg["enterprise_internship"] is None:
            linked_reg["enterprise_internship"] = intern_plan

    ent_weekly_created = 0
    for w_num in [1, 4, 8, 12, 15, 2, 6, 10]:
        if ent_weekly_created >= target_ent_weekly_pdfs:
            break
        for i_plan in enterprise_internships_plan:
            if ent_weekly_created >= target_ent_weekly_pdfs:
                break
            iid = i_plan["id"]
            if w_num > i_plan["weekly_count"]:
                i_plan["weekly_count"] = w_num
            stu = user_by_id[i_plan["student_id"]]
            ent = ent_by_id[i_plan["enterprise_id"]]
            lec = lecturers[iid % len(lecturers)]
            fake_topic = {
                "cluster_id": i_plan["cluster_id"],
                "system_phrase": clusters_map[i_plan["cluster_id"]]["systems"][0],
                "problem_phrase": clusters_map[i_plan["cluster_id"]]["problems"][0],
                "method_phrase": clusters_map[i_plan["cluster_id"]]["methods"][0],
                "context_phrase": ent["name"],
            }
            ew_rel = f"{storage_prefix}/enterprise_weekly/bao_cao_ttdn_{iid:04d}_w{w_num:02d}.pdf"
            add_pdf_job(
                pdf_type="PDF-TYPE-02",
                rel_path=ew_rel,
                purpose="enterprise_weekly_checkpoint",
                title=i_plan["topic_title"],
                stu=stu,
                lec=lec,
                ent=ent,
                round_label="Đợt Thực tập Doanh nghiệp B2B 2025-2026",
                topic_obj=fake_topic,
                extra_note=f"Báo cáo tuần cột mốc thực tập doanh nghiệp tuần thứ {w_num:02d} tại {ent['name']} (Hồ sơ thực tập #{iid:04d}).",
                internship_id=iid,
                week_number=w_num,
            )
            i_plan["checkpoint_pdf_weeks"].append(w_num)
            i_plan["weekly_pdf_rel_paths"][str(w_num)] = ew_rel
            ent_weekly_created += 1

    # 4) Allocate exact `target_zips` (24 in LITE [20+4], 320 in STANDARD [260+60], 924 in FULL [744+180])
    # and exact `target_milestone_final_pdfs` (40 in LITE, 500 in STANDARD, 2708 in FULL)
    milestone_final_created = 0

    # Prioritized thesis/internship submissions (guaranteed to include CNTT2210001, KTPM2210001, and KTPM2311006!)
    sub_candidates = sorted(
        work_regs,
        key=lambda r: (
            0 if r["student_code"] in ("CNTT2210001", "KTPM2210001", "KTPM2311006", "HTTT2210001", "KHMT2210001", "MMT2210001") else 1,
            0 if r["target_outcome"] == "completed_graduated" else 1,
            r["id"],
        ),
    )

    for z_idx in range(target_zips):
        zid = z_idx + 1
        is_intern_zip = z_idx >= target_thesis_zips
        reg = sub_candidates[z_idx % len(sub_candidates)]
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]

        # Controlled Winnowing cohorts: first pairs get W2 (moderate similarity) and W3 (high similarity pair)
        if z_idx in (2, 3) or (z_idx >= 24 and z_idx % 28 in (2, 3)):
            w_cohort = "W3"
        elif z_idx in (4, 5) or (z_idx >= 24 and z_idx % 28 in (4, 5)):
            w_cohort = "W2"
        else:
            w_cohort = "W1"

        slug = slugify_ascii(topic_obj["title"]) + f"_{rid:04d}"
        if not is_intern_zip:
            zip_rel = f"{storage_prefix}/submissions/final_reg_{rid:04d}_{zid:04d}.zip"
            pdf_rel = f"{storage_prefix}/final_reports/bao_cao_kltn_reg_{rid:04d}_{zid:04d}.pdf"
            p_type = "PDF-TYPE-03"
            purpose_str = "thesis_final_report"
        else:
            i_plan = enterprise_internships_plan[(z_idx - target_thesis_zips) % len(enterprise_internships_plan)]
            iid = i_plan["id"]
            zip_rel = f"{storage_prefix}/submissions/internship_b2b_{iid:04d}_{zid:04d}.zip"
            pdf_rel = f"{storage_prefix}/internship_reports/bao_cao_ttdn_{iid:04d}_{zid:04d}.pdf"
            p_type = "PDF-TYPE-04"
            purpose_str = "internship_final_report"
            i_plan["final_zip_rel_path"] = zip_rel
            i_plan["final_pdf_rel_path"] = pdf_rel

        if milestone_final_created < target_milestone_final_pdfs:
            add_pdf_job(
                pdf_type=p_type,
                rel_path=pdf_rel,
                purpose=purpose_str,
                title=topic_obj["title"],
                stu=stu,
                lec=lec,
                ent=ent,
                round_label=r_label,
                topic_obj=topic_obj,
                extra_note=f"Báo cáo toàn văn cuối kỳ gắn với gói mã nguồn #{zid:04d} (Nhóm kiểm định Winnowing: {w_cohort}).",
                registration_id=rid,
            )
            milestone_final_created += 1

        if reg["final_zip_rel_path"] is None:
            reg["final_zip_rel_path"] = zip_rel
            reg["final_pdf_rel_path"] = pdf_rel
            reg["winnowing_cohort"] = w_cohort

        zip_jobs.append(
            {
                "job_id": f"ZIP-{zid:04d}",
                "registration_id": rid,
                "track": "internship" if is_intern_zip else "thesis",
                "rel_path": zip_rel,
                "project_slug": slug,
                "title": topic_obj["title"],
                "student_name": stu["full_name"],
                "student_code": stu["username"],
                "class_name": stu.get("class_name") or "CNTT2210A",
                "lecturer_name": lec["full_name"],
                "enterprise_name": ent["name"],
                "cluster_id": topic_obj["cluster_id"],
                "winnowing_cohort": w_cohort,
                "variant_index": zid,
                "report_pdf_rel_path": pdf_rel,
            }
        )

    # Remaining `target_milestone_final_pdfs` -> post_defense_file (PDF-TYPE-03) & thesis_milestones (PDF-TYPE-03/04)
    thesis_milestones: list[dict[str, Any]] = []
    milestone_phases = ["Bảo vệ Đề cương", "Chương 1-2", "Source Code", "Bản hoàn chỉnh"]
    m_seq = 1
    while milestone_final_created < target_milestone_final_pdfs:
        reg = sub_candidates[(m_seq - 1) % len(sub_candidates)]
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]
        phase_name = milestone_phases[(m_seq - 1) % len(milestone_phases)]

        if reg["post_defense_file"] is None and reg["target_outcome"] == "completed_graduated":
            m_rel = f"{storage_prefix}/post_defense/kltn_hau_bao_ve_reg_{rid:04d}_{m_seq:04d}.pdf"
            p_type = "PDF-TYPE-03"
            purpose_str = "post_defense_report"
            reg["post_defense_file"] = m_rel
        else:
            m_rel = f"{storage_prefix}/milestones/moc_tien_do_reg_{rid:04d}_m{m_seq:04d}.pdf"
            p_type = "PDF-TYPE-04" if (m_seq % 4 == 0) else "PDF-TYPE-03"
            purpose_str = "thesis_milestone"

        add_pdf_job(
            pdf_type=p_type,
            rel_path=m_rel,
            purpose=purpose_str,
            title=topic_obj["title"],
            stu=stu,
            lec=lec,
            ent=ent,
            round_label=r_label,
            topic_obj=topic_obj,
            extra_note=f"Tài liệu mốc tiến độ học thuật '{phase_name}' (Mã mốc #{m_seq:04d}) của hồ sơ đăng ký #{rid:04d}.",
            registration_id=rid,
            milestone_phase=phase_name,
        )
        thesis_milestones.append(
            {
                "id": m_seq,
                "registration_id": rid,
                "phase_name": phase_name,
                "description": f"Báo cáo kiểm tra mốc tiến độ '{phase_name}' cho đề tài #{topic_obj['id']} ({stu['username']}).",
                "due_date": "2026-09-25 17:00:00",
                "completed_at": "2026-09-24 15:30:00",
                "status": "completed",
                "lecturer_feedback": "Đã hoàn thành đầy đủ nội dung và tài liệu kỹ thuật theo yêu cầu của mốc tiến độ.",
                "score": 8.80,
                "file_path": m_rel,
            }
        )
        milestone_final_created += 1
        m_seq += 1

    # 5) Allocate exact `target_supporting_pdfs` (PDF-TYPE-05: 20 in LITE, 100 in STANDARD, 250 in FULL)
    # Distributed across research_achievements (including CNTT2210001!), exception_requests, resolution_file, tp3_proof_url
    supporting_created = 0
    research_achievements: list[dict[str, Any]] = []
    exception_requests: list[dict[str, Any]] = []

    n_research = max(6, target_supporting_pdfs // 3)
    n_exceptions = max(4, target_supporting_pdfs // 5)

    for ra_idx in range(n_research):
        if supporting_created >= target_supporting_pdfs:
            break
        raid = ra_idx + 1
        reg = sub_candidates[ra_idx % len(sub_candidates)]
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]

        ra_rel = f"{storage_prefix}/research/minh_chung_nckh_{raid:04d}_{stu['username'].lower()}.pdf"
        ra_title = enforce_nfc(
            f"Bài báo & Công trình NCKH Sinh viên CTUT #{raid:02d}: Ứng dụng {topic_obj['method_phrase']} trong {topic_obj['system_phrase']}"
        )
        add_pdf_job(
            pdf_type="PDF-TYPE-05",
            rel_path=ra_rel,
            purpose="research_achievement",
            title=ra_title,
            stu=stu,
            lec=lec,
            ent=ent,
            round_label=r_label,
            topic_obj=topic_obj,
            extra_note=f"Minh chứng công bố nghiên cứu khoa học sinh viên (TP2) mã #{raid:04d} đăng tại Kỷ yếu Hội nghị Khoa học Trẻ CTUT.",
            registration_id=rid,
            achievement_id=raid,
        )
        supporting_created += 1
        ra_status = "approved" if ra_idx < (n_research - 2) else ("pending" if ra_idx == n_research - 2 else "rejected")
        research_achievements.append(
            {
                "id": raid,
                "user_id": int(stu["id"]),
                "student_id": int(stu["id"]),
                "registration_id": rid,
                "type_id": 1 if stu["username"] in ("CNTT2210001", "KTPM2210001") else ((ra_idx % 3) + 1),
                "title": ra_title,
                "publication_venue": "Kỷ yếu Hội nghị Khoa học Công nghệ Sinh viên Trường Đại học Kỹ thuật - Công nghệ Cần Thơ",
                "published_date": "2026-05-20 09:00:00",
                "achievement_type": "scientific_paper",
                "points": 10.00 if stu["username"] in ("CNTT2210001", "KTPM2210001") else 8.50,
                "status": ra_status,
                "pdf_rel_path": ra_rel,
                "evidence_url": ra_rel,
            }
        )

    for ex_idx in range(n_exceptions):
        if supporting_created >= target_supporting_pdfs:
            break
        exid = ex_idx + 1
        reg = work_regs[(ex_idx + 3) % len(work_regs)]
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]

        ex_rel = f"{storage_prefix}/supporting/don_dac_cach_{exid:04d}_{stu['username'].lower()}.pdf"
        add_pdf_job(
            pdf_type="PDF-TYPE-05",
            rel_path=ex_rel,
            purpose="exception_request_proof",
            title=topic_obj["title"],
            stu=stu,
            lec=lec,
            ent=ent,
            round_label=r_label,
            topic_obj=topic_obj,
            extra_note=f"Minh chứng đơn xin xét đặc cách học vụ mã #{exid:04d} của sinh viên {stu['full_name']} ({stu['username']}).",
            student_id=int(stu["id"]),
            exception_id=exid,
        )
        supporting_created += 1
        ex_status = ["approved", "pending", "rejected"][ex_idx % 3]
        exception_requests.append(
            {
                "id": exid,
                "student_id": int(stu["id"]),
                "reason": enforce_nfc(
                    f"Đơn xin xét đặc cách đăng ký học phần Khóa luận tốt nghiệp song song học phần tự chọn cuối khóa của sinh viên {stu['full_name']} ({stu['username']})."
                ),
                "proof_file": ex_rel,
                "pdf_rel_path": ex_rel,
                "status": ex_status,
                "created_at": "2026-08-22 10:00:00",
            }
        )

    # Remaining `target_supporting_pdfs` -> resolution_file & tp3_proof_url on completed registrations
    sup_idx = 0
    while supporting_created < target_supporting_pdfs:
        reg = sub_candidates[sup_idx % len(sub_candidates)]
        rid = reg["id"]
        stu = user_by_id[reg["student_id"]]
        lec = user_by_id[reg["lecturer_id"]]
        topic_obj = topics[reg["topic_id"] - 1]
        ent = enterprises[rid % len(enterprises)]
        r_label = rounds[reg["round_id"] - 1]["name"]

        if reg["resolution_file"] is None:
            s_rel = f"{storage_prefix}/resolutions/nghi_quyet_hd_reg_{rid:04d}_{supporting_created + 1:04d}.pdf"
            p_kind = "defense_resolution"
            note_txt = f"Biên bản và Nghị quyết Hội đồng bảo vệ khóa luận tốt nghiệp (BM 2.5 - QĐ-369) cho hồ sơ #{rid:04d}."
            reg["resolution_file"] = s_rel
        else:
            s_rel = f"{storage_prefix}/tp3_proofs/minh_chung_tp3_reg_{rid:04d}_{supporting_created + 1:04d}.pdf"
            p_kind = "tp3_proof"
            note_txt = f"Phiếu xác nhận sản phẩm thực nghiệm và minh chứng điểm thành phần TP3 cho hồ sơ #{rid:04d}."
            if reg["tp3_proof_url"] is None:
                reg["tp3_proof_url"] = s_rel

        add_pdf_job(
            pdf_type="PDF-TYPE-05",
            rel_path=s_rel,
            purpose=p_kind,
            title=topic_obj["title"],
            stu=stu,
            lec=lec,
            ent=ent,
            round_label=r_label,
            topic_obj=topic_obj,
            extra_note=note_txt,
            registration_id=rid,
        )
        supporting_created += 1
        sup_idx += 1

    # Build requests_and_events
    n_prefs = max(20, len(work_regs) // 2)
    preferences = [
        {
            "id": i + 1,
            "user_id": int(work_regs[i % len(work_regs)]["student_id"]),
            "target_id": int(work_regs[i % len(work_regs)]["lecturer_id"]),
            "preference_type": "student_to_topic" if (i % 3 != 2) else "lecturer_to_student",
            "priority": (i % 3) + 1,
            "created_at": "2026-08-20 09:00:00",
        }
        for i in range(n_prefs)
    ]

    n_req_group = 4 if profile == "LITE" else (15 if profile == "STANDARD" else 30)
    req_statuses = ["pending", "approved", "rejected"]

    topic_change_requests = [
        {
            "id": i + 1,
            "registration_id": int(work_regs[i % len(work_regs)]["id"]),
            "student_id": int(work_regs[i % len(work_regs)]["student_id"]),
            "new_title": enforce_nfc(work_regs[i % len(work_regs)]["topic_title"] + " (Mở rộng thực nghiệm kiểm chứng)"),
            "new_description": "Bổ sung kịch bản kiểm thử tải đồng thời và đối soát toàn vẹn khóa ngoại cho hệ thống.",
            "reason": "Điều chỉnh phạm vi thực nghiệm theo góp ý của Giảng viên hướng dẫn trong thời hạn 21 ngày đầu học kỳ.",
            "status": req_statuses[i % 3],
            "created_at": "2026-09-12 09:00:00",
        }
        for i in range(n_req_group)
    ]

    topic_transfer_requests = [
        {
            "id": i + 1,
            "registration_id": int(work_regs[(i + 2) % len(work_regs)]["id"]),
            "student_id": int(work_regs[(i + 2) % len(work_regs)]["student_id"]),
            "current_lecturer_id": int(work_regs[(i + 2) % len(work_regs)]["lecturer_id"]),
            "new_lecturer_id": int(lecturers[(i + 3) % len(lecturers)]["id"]),
            "reason": "Chuyển hướng chuyên sâu sang nhóm nghiên cứu mật mã hậu kiểm và an toàn hệ thống thông tin.",
            "current_lecturer_status": "approved" if i % 3 != 2 else "rejected",
            "new_lecturer_status": "approved" if i % 3 == 1 else ("pending" if i % 3 == 0 else "rejected"),
            "final_status": req_statuses[i % 3],
            "created_at": "2026-09-14 09:30:00",
        }
        for i in range(n_req_group)
    ]

    cancel_requests = [
        {
            "id": i + 1,
            "registration_id": int(work_regs[(i + 5) % len(work_regs)]["id"]),
            "student_id": int(work_regs[(i + 5) % len(work_regs)]["student_id"]),
            "reason": "Xin tạm hoãn học phần khóa luận để hoàn thành học phần tiên quyết theo kế hoạch học tập cá nhân.",
            "status": req_statuses[i % 3],
            "created_at": "2026-09-16 10:00:00",
        }
        for i in range(n_req_group)
    ]

    exit_interviews = [
        {
            "id": i + 1,
            "internship_id": int(enterprise_internships_plan[i % len(enterprise_internships_plan)]["id"]),
            "student_id": int(enterprise_internships_plan[i % len(enterprise_internships_plan)]["student_id"]),
            "reason": "Tổng kết đánh giá quá trình chuyển tiếp và phản hồi môi trường thực tập doanh nghiệp cuối đợt.",
            "feedback": "Đơn vị thực tập hỗ trợ đầy đủ tài liệu kỹ thuật, quy trình code review rõ ràng và sát thực tế.",
            "status": req_statuses[i % 3],
            "created_at": "2026-09-20 14:00:00",
        }
        for i in range(max(3, n_req_group // 2))
    ]

    enterprise_reviews = [
        {
            "id": i + 1,
            "enterprise_id": int(enterprises[i % len(enterprises)]["id"]),
            "rating": 5 if (i % 4 != 3) else 4,
            "reason_type": ["GOOD_EXPERIENCE", "GOOD_EXPERIENCE", "NO_MENTOR", "NOT_MATCH_MAJOR"][i % 4],
            "comment": enforce_nfc(
                f"Môi trường thực tập tại {enterprises[i % len(enterprises)]['name']} chuyên nghiệp, Mentor hướng dẫn sát sao theo quy trình kỹ thuật phần mềm hiện đại."
            ),
            "created_at": "2026-09-18 09:00:00",
        }
        for i in range(max(5, len(enterprises)))
    ]

    ai_feedbacks = [
        {
            "id": i + 1,
            "student_id": int(work_regs[i % len(work_regs)]["student_id"]),
            "topic_id": int(work_regs[i % len(work_regs)]["topic_id"]),
            "is_relevant": 1 if (i % 4 != 3) else 0,
            "comment": enforce_nfc(
                "Kết quả gợi ý đề tài theo độ tương đồng từ vựng BM25/Vector (AI_SUGGESTED — chỉ mang tính tham khảo phi thẩm quyền) phù hợp với nhóm kỹ năng tự khai báo."
            ),
            "created_at": "2026-09-05 11:00:00",
        }
        for i in range(max(8, n_req_group * 2))
    ]

    supervision_cases = [
        {
            "id": i + 1,
            "registration_id": int(work_regs[i % len(work_regs)]["id"]),
            "student_id": int(work_regs[i % len(work_regs)]["student_id"]),
            "lecturer_id": int(work_regs[i % len(work_regs)]["lecturer_id"]),
            "subject": enforce_nfc(f"Yêu cầu trao đổi hướng dẫn chuyên môn tuần {(i % 8) + 1} cho hồ sơ #{work_regs[i % len(work_regs)]['id']}"),
            "message": "Sinh viên xin lịch hẹn rà soát lược đồ cơ sở dữ liệu và kết quả kiểm thử ràng buộc kỹ thuật.",
            "status": ["resolved", "open", "sla_warning_72h"][i % 3],
            "created_at": "2026-09-19 08:30:00",
        }
        for i in range(max(6, n_req_group))
    ]

    announcements = [
        {
            "id": 1,
            "title": "Thông báo mở đợt đăng ký Khóa luận & Thực tập Doanh nghiệp HK1 năm học 2026-2027",
            "content": "Ban Chủ nhiệm Khoa Công nghệ thông tin (CTUT) thông báo lịch đăng ký đề tài khóa luận tốt nghiệp và thực tập doanh nghiệp cho sinh viên các khóa K2022, K2023 đủ điều kiện tích lũy tín chỉ theo Quyết định 369/QĐ-ĐHKTCN.",
            "created_at": "2026-08-15 08:00:00",
        },
        {
            "id": 2,
            "title": "Hướng dẫn nộp Đề cương (BM 2.1) và Báo cáo tiến độ tuần cột mốc (Tuần 1, 4, 8, 12, 15)",
            "content": "Sinh viên đã được Giảng viên hướng dẫn phê duyệt đề tài thực hiện nộp tệp PDF đề cương nghiên cứu chuẩn Unicode NFC và cập nhật sổ nhật ký tiến độ hàng tuần đúng thời hạn trên hệ thống Smart-Thesis.",
            "created_at": "2026-09-01 08:00:00",
        },
        {
            "id": 3,
            "title": "Lịch họp Hội đồng Bảo vệ Khóa luận Tốt nghiệp và Xác thực Chứng chỉ Số Ed25519",
            "content": "Giáo vụ Khoa công bố danh sách phân công Hội đồng bảo vệ, lịch nộp quyển báo cáo cuối kỳ kèm gói mã nguồn .ZIP và quy trình cấp chứng nhận học thuật số trên Hồ sơ Học thuật Điện tử (E-Profile).",
            "created_at": "2026-09-25 08:00:00",
        },
        {
            "id": 4,
            "title": "Quy định tách biệt Hồ sơ Cá nhân Tự khai báo và Hồ sơ Học thuật Điện tử Chính thức",
            "content": "Nhà trường lưu ý sinh viên: trang Hồ sơ cá nhân (profile.php) dùng để cập nhật kỹ năng tự khai báo (SELF_DECLARED), trong khi Hồ sơ Học thuật Điện tử (e-profile.php) chỉ hiển thị kết quả học thuật đã chốt chính thức (SCHOOL_AUTHORITATIVE).",
            "created_at": "2026-09-30 08:00:00",
        },
    ]

    blueprint = {
        "meta": {
            "profile": profile,
            "mode": mode,
            "seed": CANONICAL_SEED,
            "as_of": CANONICAL_AS_OF,
            "as_of_utc": CANONICAL_AS_OF_UTC,
            "sql_timestamp_epoch": CANONICAL_EPOCH,
            "storage_prefix": storage_prefix,
            "generator_version": "1.1.0",
            "schema_sha256": SCHEMA_SHA256,
            "faculty": "Khoa Công nghệ thông tin — Trường Đại học Kỹ thuật - Công nghệ Cần Thơ",
        },
        "rounds": rounds,
        "skills": skills,
        "users": users,
        "user_skills": user_skills,
        "enterprises": enterprises,
        "topics": topics,
        "enterprise_topics": enterprise_topics,
        "registrations": registrations,
        "enterprise_internships": enterprise_internships_plan,
        "councils": councils,
        "research_achievements": research_achievements,
        "requests_and_events": {
            "preferences": preferences,
            "topic_change_requests": topic_change_requests,
            "topic_transfer_requests": topic_transfer_requests,
            "cancel_requests": cancel_requests,
            "exception_requests": exception_requests,
            "exit_interviews": exit_interviews,
            "enterprise_reviews": enterprise_reviews,
            "ai_feedbacks": ai_feedbacks,
            "supervision_cases": supervision_cases,
            "announcements": announcements,
            "thesis_milestones": thesis_milestones,
        },
        "pdf_jobs": pdf_jobs,
        "zip_jobs": zip_jobs,
    }

    return normalize_tree_nfc(blueprint)


def write_data_source_registry(bp: dict[str, Any], out_path: Path) -> int:
    profile = bp["meta"]["profile"]
    lines: list[str] = []

    def add_entry(entity_type: str, entity_id: Any, payload: dict[str, Any]) -> None:
        rec_id = f"{entity_type}:{entity_id}"
        canonical = json.dumps(payload, sort_keys=True, ensure_ascii=False)
        content_hash = hashlib.sha256(canonical.encode("utf-8")).hexdigest()
        entry = {
            "RECORD_ID": rec_id,
            "CONTENT_HASH": content_hash,
            "CREATION_METHOD": "GENERATED_TEST_CONTENT",
            "SOURCE_IDENTIFIER": "ST_SDAE_VN_ACADEMIC_CORPUS_V1_1",
            "SOURCE_CONFIDENCE": "FICTIONAL",
            "VERIFICATION_STATUS": "INTERNAL_SCHEMA_VALIDATION",
            "IMPORT_BATCH": profile,
            "DATASET_VERSION": "1.1.0",
            "BUSINESS_ENTITY_LINK": rec_id,
            "GENERATED_AT": CANONICAL_AS_OF_UTC,
            "REVIEW_STATUS": "ENGINEERING_REVIEW_REQUIRED",
        }
        lines.append(json.dumps(entry, ensure_ascii=False))

    for u in bp["users"]:
        add_entry("users", u["id"], u)
    for e in bp["enterprises"]:
        add_entry("enterprises", e["id"], e)
    for t in bp["topics"]:
        add_entry("topics", t["id"], t)
    for et in bp["enterprise_topics"]:
        add_entry("enterprise_topics", et["id"], et)
    for r in bp["registrations"]:
        add_entry("registrations", r["id"], r)

    out_path.write_text("\n".join(lines) + "\n", encoding="utf-8")
    os.chmod(out_path, 0o600)
    return len(lines)


def write_showcase_cheatsheet(bp: dict[str, Any], out_path: Path) -> None:
    profile = bp["meta"]["profile"]
    mode = bp["meta"]["mode"]
    demo_pw = "SmartThesis@2026!"
    secrets_path = EVIDENCE_ROOT / "private" / "secrets.json"
    if secrets_path.is_file():
        try:
            s_data = json.loads(secrets_path.read_text(encoding="utf-8"))
            demo_pw = str(s_data.get("demo_password", demo_pw))
        except Exception:
            pass

    md = enforce_nfc(f"""# BẢNG TÀI KHOẢN TRÌNH DIỄN & KIỂM ĐỊNH HỆ THỐNG SMART-THESIS (`SHOWCASE_CREDENTIALS_CHEATSHEET.md`)

> **Cấu hình sinh dữ liệu (`Profile / Mode`)**: `{profile}` / `{mode}`
> **Đơn vị học thuật mô phỏng**: Khoa Công nghệ thông tin — Trường Đại học Kỹ thuật - Công nghệ Cần Thơ (CTUT)
> **Mốc thời gian đóng băng tất định (`as_of_utc`)**: `{CANONICAL_AS_OF_UTC}` (`seed = {CANONICAL_SEED}`)
> **Mật khẩu dùng chung cho toàn bộ tài khoản Demo**: `{demo_pw}`

---

## 1. Nhóm Tài khoản Sinh viên Tiêu biểu (`Hero Student Personas` — Journeys 1, 2, 3)

| Mã Đăng nhập (`username`) | Họ và Tên (`full_name`) | Lớp (`class_name`) | Điểm GPA | Trạng thái Hồ sơ & E-Profile (`credential_target_state`) | Kịch bản Kiểm định & Trình diễn (`Showcase Journey`) |
|---|---|---|---:|---|---|
| **`CNTT2210001`** | Trần Minh Khôi | `CNTT2210A` | `3.78` | `graduated` / **`ACTIVE`** (Khóa luận + NCKH TP2 + W3C VC 2.0 & Merkle Proof) | **Journey 1**: Sinh viên tốt nghiệp xuất sắc ngành CNTT; kiểm tra `student/e-profile.php` (`SCHOOL_AUTHORITATIVE`) đối sánh với `student/profile.php` (`SELF_DECLARED`). |
| **`KTPM2210001`** | Lê Thanh Thảo | `KTPM2210A` | `3.45` | `graduated` / **`ACTIVE`** (Thực tập Doanh nghiệp B2B tại `DN26001`) | **Journey 1B**: Sinh viên tốt nghiệp luồng Thực tập Doanh nghiệp B2B với chứng nhận số `Ed25519` đã kích hoạt. |
| **`KTPM2311006`** | Nguyễn Hoàng Khang | `KTPM2311B` | `3.52` | `active` / **`BUILDING`** (Đề cương `v1->v2`, Báo cáo tuần Policy B, Gói mã nguồn `.zip`) | **Journey 2**: Sinh viên K2023 ngành Kỹ thuật Phần mềm đang thực hiện khóa luận với `GV_KTPM001`; kiểm tra `student/dashboard.php`, `student/submissions.php`, `student/topics.php`. |
| **`HTTT2210001`** | Phạm Gia Bảo | `HTTT2210A` | `3.36` | `graduated` / **`ISSUED`** | Sinh viên K2022 ngành Hệ thống Thông tin đã cấp chứng nhận chờ sinh viên kích hoạt công khai. |
| **`KHMT2210001`** | Huỳnh Ngọc Linh | `KHMT2210A` | `3.62` | `graduated` / **`GRADUATION_CONFIRMED`** | Sinh viên K2022 ngành Khoa học Máy tính đã xác nhận tốt nghiệp chờ ký phát hành chứng chỉ. |
| **`MMT2210001`** | Võ Quốc Đạt | `MMT2210A` | `3.15` | `suspended` / **`REVOKED`** | Hồ sơ kiểm định luồng thu hồi chứng nhận (`BitstringStatusList` / `cred_revoked_*`) và phúc khảo điểm. |
| **`HTTT2412001`** | Bùi Phương Trang | `HTTT2412A` | `3.22` | `active` / **`NOT_ELIGIBLE`** | Sinh viên K2024 chưa đủ tín chỉ tích lũy xét khóa luận tốt nghiệp. |
| **`KHMT2513001`** | Đỗ Tuấn Kiệt | `KHMT2513A` | **`NULL`** | `active` / **`NOT_ELIGIBLE`** (`Anti-Fake-Zero`) | **Journey 3**: Tân sinh viên K2025 chưa có điểm trung bình tích lũy (`gpa IS NULL`); giao diện bắt buộc hiển thị `"Chưa cập nhật"` / `"N/A"`, tuyệt đối không hiển thị `0.00`. |

---

## 2. Nhóm Tài khoản Giảng viên, Hội đồng & Quản trị Khoa (`Journeys 4 & 5`)

| Mã Đăng nhập (`username`) | Họ và Tên (`full_name`) | Vai trò (`role`) | Bộ môn / Đơn vị | Kịch bản Kiểm định & Trình diễn (`Showcase Journey`) |
|---|---|---|---|---|
| **`GV_KTPM001`** | TS. Trần Minh Tuấn | `lecturer` | Bộ môn Kỹ thuật Phần mềm | **Journey 4**: Giảng viên hướng dẫn chính của `KTPM2311006`; duyệt đề cương, chấm báo cáo tuần và tham gia Hội đồng bảo vệ. |
| **`GV_CNTT001`** | PGS.TS. Nguyễn Quang Hải | `lecturer` | Bộ môn Công nghệ Thông tin | **Journey 4**: Giảng viên hướng dẫn của `CNTT2210001` và Chủ tịch Hội đồng bảo vệ khóa luận. |
| **`GV_HTTT001`** | TS. Lê Hoàng Châu | `lecturer` | Bộ môn Hệ thống Thông tin | Giảng viên hướng dẫn và Thư ký Hội đồng bảo vệ. |
| **`GV_KHMT001`** | PGS.TS. Phạm Minh Đức | `lecturer` | Bộ môn Khoa học Máy tính | Giảng viên hướng dẫn cụm Trí tuệ nhân tạo & Xử lý ngôn ngữ tự nhiên (`CLU-AI-NLP`). |
| **`GV_MMT001`** | TS. Võ Thành Sơn | `lecturer` | Bộ môn Mạng máy tính & Truyền thông | Giảng viên hướng dẫn cụm An toàn thông tin & IoT (`CLU-NET-SEC`, `CLU-IOT-EDGE`). |
| **`truongkhoa`** | PGS.TS. Trần Minh Hoàng | `dean` | Ban Chủ nhiệm Khoa CNTT | **Journey 5**: Trưởng khoa CNTT; giám sát bảng điều khiển `dean/dashboard.php` (Executive Bento DDSS), phê duyệt nghị quyết hội đồng và chốt điểm. |
| **`phokhoa`** | TS. Phạm Quốc Tuấn | `dean` | Ban Chủ nhiệm Khoa CNTT | Phó Trưởng khoa CNTT phụ trách học vụ và hợp tác doanh nghiệp. |
| **`giaovu01`** | ThS. Lê Ngọc Phương | `secretary` | Văn phòng Khoa CNTT | **Journey 5**: Giáo vụ Khoa; hậu kiểm điều kiện bảo vệ, lập lịch hội đồng và quản lý biểu mẫu QĐ-339. |
| **`quantri01`** | ThS. Nguyễn Thanh Bình | `admin` | Quản trị Hệ thống Khoa CNTT | **Journey 5**: Quản trị viên học vụ (`admin/dashboard.php`, `admin/analytics.php`, `admin/internship_monitor.php`). |
| **`itadmin`** | KS. Lâm Hoàng Khang | `it_admin` | Trung tâm Hạ tầng Số | Quản trị kỹ thuật hệ thống và cấu hình tham số vận hành. |

---

## 3. Nhóm Tài khoản Doanh nghiệp Đối tác B2B (`Journey 6`)

| Mã Đăng nhập (`username`) | Tên Pháp nhân Doanh nghiệp (`enterprises.name`) | Mã số thuế (`tax_code`) | Người đại diện | Kịch bản Kiểm định & Trình diễn (`Showcase Journey`) |
|---|---|---|---|---|
| **`DN26001`** | Công ty Cổ phần Phần mềm Cửu Long Tech | `LOCAL-DN-0001` | Nguyễn Hoàng Minh | **Journey 6**: Đối tác doanh nghiệp tiếp nhận `KTPM2210001`; kiểm tra `enterprise/dashboard.php`, xác nhận thực tập và chấm phiếu BM 2.6a (13 tiêu chí). |
| **`DN26002`** | Công ty TNHH Giải pháp Số Tây Đô | `LOCAL-DN-0002` | Trần Thanh Sơn | Đối tác doanh nghiệp chuyển đổi số tại Quận Ninh Kiều, TP. Cần Thơ. |
| **`DN26003`** | Công ty Cổ phần Công nghệ Dữ liệu Mekong Data | `LOCAL-DN-0003` | Lê Ngọc Thảo | Đối tác doanh nghiệp chuyên ngành Phân tích dữ liệu & Kho dữ liệu BI. |
| **`DN26004`** | Công ty TNHH Hệ thống Thông tin Ninh Kiều | `LOCAL-DN-0004` | Phạm Quốc Vinh | Đối tác doanh nghiệp chuyên ngành Hệ thống thông tin quản lý. |
| **`DN26005`** | Công ty Cổ phần An ninh mạng Hậu Giang CyberSec | `LOCAL-DN-0005` | Huỳnh Đức Khang | Đối tác doanh nghiệp chuyên ngành An toàn thông tin tại Khu Công nghệ số Hậu Giang. |
""") + "\n"

    out_path.write_text(md, encoding="utf-8")
    if EVIDENCE_ROOT.is_dir():
        try:
            top_copy = EVIDENCE_ROOT / "SHOWCASE_CREDENTIALS_CHEATSHEET.md"
            if top_copy.resolve() != out_path.resolve():
                top_copy.write_text(md, encoding="utf-8")
        except Exception:
            pass


def main() -> int:
    parser = argparse.ArgumentParser(
        description="ST-SDAE V1.1 CTUT Vietnamese Academic Corpus & Blueprint Generator"
    )
    parser.add_argument(
        "--profile",
        default="LITE",
        choices=["LITE", "STANDARD", "FULL", "lite", "standard", "full"],
        help="Target scale profile (LITE | STANDARD | FULL)",
    )
    parser.add_argument(
        "--mode",
        default="full_lifecycle",
        choices=["full_lifecycle", "strict_policy"],
        help="Target workflow mode (full_lifecycle | strict_policy)",
    )
    parser.add_argument(
        "--out-dir",
        "--run-dir",
        dest="out_dir",
        default=None,
        help="Output run directory (defaults to $EVIDENCE_ROOT/runs/<profile_lower>_<mode>)",
    )
    ns = parser.parse_args()

    t0 = time.time()
    profile = ns.profile.upper()
    mode = ns.mode.lower()

    if ns.out_dir:
        out_dir = Path(ns.out_dir).resolve()
    else:
        out_dir = (EVIDENCE_ROOT / "runs" / f"{profile.lower()}_{mode}").resolve()

    priv_dir = out_dir / "private"
    priv_dir.mkdir(parents=True, exist_ok=True)
    os.chmod(priv_dir, 0o700)

    bp = generate_blueprint(profile=profile, mode=mode)

    # Verify 100% unique topic titles
    topic_titles = [t["title"] for t in bp["topics"]]
    if len(topic_titles) != len(set(topic_titles)):
        raise RuntimeError("DUPLICATE_TOPIC_TITLE_DETECTED")

    bp_path = priv_dir / "blueprint.json"
    bp_json = json.dumps(bp, indent=2, ensure_ascii=False)
    if not unicodedata.is_normalized("NFC", bp_json):
        raise RuntimeError("BLUEPRINT_JSON_NOT_NFC")
    bp_path.write_text(bp_json + "\n", encoding="utf-8")
    os.chmod(bp_path, 0o600)

    reg_path = priv_dir / "DATA_SOURCE_REGISTRY.jsonl"
    reg_count = write_data_source_registry(bp, reg_path)

    cheat_path = out_dir / "SHOWCASE_CREDENTIALS_CHEATSHEET.md"
    write_showcase_cheatsheet(bp, cheat_path)

    dt = time.time() - t0
    pdf_by_type: dict[str, int] = {}
    for pj in bp["pdf_jobs"]:
        pt = pj["pdf_type"]
        pdf_by_type[pt] = pdf_by_type.get(pt, 0) + 1

    summary = {
        "status": "PASS",
        "profile": profile,
        "mode": mode,
        "elapsed_sec": round(dt, 3),
        "blueprint_path": str(bp_path),
        "registry_records": reg_count,
        "cheatsheet_path": str(cheat_path),
        "counts": {
            "users": len(bp["users"]),
            "skills": len(bp["skills"]),
            "user_skills": len(bp["user_skills"]),
            "enterprises": len(bp["enterprises"]),
            "topics": len(bp["topics"]),
            "unique_topic_titles": len(set(topic_titles)),
            "enterprise_topics": len(bp["enterprise_topics"]),
            "registrations": len(bp["registrations"]),
            "enterprise_internships": len(bp["enterprise_internships"]),
            "councils": len(bp["councils"]),
            "research_achievements": len(bp["research_achievements"]),
            "pdf_jobs": len(bp["pdf_jobs"]),
            "pdf_jobs_by_type": pdf_by_type,
            "zip_jobs": len(bp["zip_jobs"]),
        },
    }
    print(json.dumps(summary, ensure_ascii=False))
    return 0


if __name__ == "__main__":
    sys.exit(main())
