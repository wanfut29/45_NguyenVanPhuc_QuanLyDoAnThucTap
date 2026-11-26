#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Single-Source-of-Truth generator for Smart-Thesis Canonical Class Diagrams (CL00–CL13).
Programmatically audits every class/interface/enum, PHP path, method, extends/implements,
and code-level reference directly against src/ (zero hallucinated symbols or edges).
Outputs: docs/diagrams/class/model/class_model.json
"""

import json
import pathlib
import re
import unicodedata
from typing import Any, Dict, List

ROOT = pathlib.Path(__file__).resolve().parent.parent


def nfc(s: str) -> str:
    return unicodedata.normalize("NFC", str(s))


def index_php_sources() -> Dict[str, Any]:
    """Scan src/ (excluding vendor/) and return verified metadata per file and symbol."""
    by_symbol: Dict[str, Dict[str, Any]] = {}
    module_counts: Dict[str, int] = {}

    for mod_dir in sorted((ROOT / "src/modules").iterdir()):
        if not mod_dir.is_dir():
            continue
        cnt = 0
        for f in sorted(mod_dir.rglob("*.php")):
            txt = f.read_text(encoding="utf-8", errors="ignore")
            decls = re.findall(
                r"^\s*(?:final\s+|abstract\s+)?(class|interface|enum|trait)\s+(\w+)",
                txt,
                re.M,
            )
            cnt += len(decls)
        module_counts[mod_dir.name] = cnt

    for f in sorted((ROOT / "src").rglob("*.php")):
        if "vendor" in f.parts:
            continue
        txt = f.read_text(encoding="utf-8", errors="ignore")
        ns_m = re.search(r"^\s*namespace\s+([^;]+);", txt, re.M)
        ns = ns_m.group(1).strip() if ns_m else ""
        for m in re.finditer(
            r"^\s*(?:final\s+|abstract\s+)?(class|interface|enum|trait)\s+(\w+)([^{]*)",
            txt,
            re.M,
        ):
            kind, name, rest = (
                m.group(1),
                m.group(2),
                re.sub(r"\s+", " ", m.group(3)).strip(),
            )
            ext_m = re.search(
                r"extends\s+([^\s]+(?:\s*,\s*[^\s]+)*?)(?:\s+implements|$)", rest
            )
            imp_m = re.search(r"implements\s+(.+)$", rest)
            extends = (
                [x.strip().split("\\")[-1] for x in ext_m.group(1).split(",")]
                if ext_m
                else []
            )
            implements = (
                [x.strip().split("\\")[-1] for x in imp_m.group(1).split(",")]
                if imp_m
                else []
            )
            methods = [
                x
                for x in re.findall(
                    r"public\s+(?:static\s+)?function\s+(\w+)\s*\(", txt
                )
                if x != "__construct"
            ]
            # Normalize legacy/module collision if any (prefer src/modules over src/services)
            rel = str(f.relative_to(ROOT))
            if name in by_symbol and by_symbol[name]["rel"].startswith("src/modules/"):
                continue
            by_symbol[name] = {
                "name": name,
                "kind": kind,
                "rel": rel,
                "ns": ns,
                "extends": extends,
                "implements": implements,
                "methods": methods,
                "txt": txt,
            }

    return {"by_symbol": by_symbol, "module_counts": module_counts}


def cls(
    name: str,
    layer: str,
    stereotype: str,
    methods: List[str],
    rel: str = "",
) -> Dict[str, Any]:
    return {
        "name": name,
        "layer": layer,
        "stereotype": stereotype,
        "methods": methods,
        "expected_rel": rel,
    }


def rel(
    src: str,
    dst: str,
    kind: str,
    label: str = "",
) -> Dict[str, str]:
    """kind: 'realization' (..|>), 'generalization' (--|>), 'dependency' (..>), 'association' (-->)."""
    return {"from": src, "to": dst, "kind": kind, "label": nfc(label)}


DIAGRAMS: List[Dict[str, Any]] = [
    {
        "id": "CL00",
        "slug": "CL00_Domain",
        "module": "All 12 Bounded Contexts + B2B Legacy",
        "title": "CL00 — Sơ đồ lớp tổng quan 12 ngữ cảnh giới hạn và tầng cầu nối trình diễn",
        "caption": "Sơ đồ lớp tổng quan 12 ngữ cảnh giới hạn, tầng cầu nối trình diễn và phân hệ doanh nghiệp B2B kế thừa (CL00)",
        "label": "fig:cl00-domain",
        "placement": "chapter2",
        "overview": True,
        "note": (
            "Không tồn tại thư mục src/modules/Enterprise/ và không có EnterpriseBridge; "
            "các luồng B2B kế thừa gọi sang Identity, Registration và Evaluation."
        ),
        "tiers": [
            {
                "id": "CORE",
                "title": "Tầng Học vụ Lõi (SCHOOL_AUTHORITATIVE — 8 ngữ cảnh giới hạn)",
                "modules": [
                    {"module": "Identity", "decls": 21, "bridges": ["IdentityBridge"]},
                    {"module": "Academic", "decls": 29, "bridges": ["AcademicBridge", "AcademicDocumentBridge"]},
                    {"module": "Topics", "decls": 30, "bridges": ["TopicBridge"]},
                    {"module": "Registration", "decls": 44, "bridges": ["RegistrationBridge"]},
                    {"module": "Submission", "decls": 49, "bridges": ["SubmissionBridge"]},
                    {"module": "SupervisionSupport", "decls": 3, "bridges": ["SupervisionSupportBridge"]},
                    {"module": "Defense", "decls": 39, "bridges": ["DefenseBridge"]},
                    {"module": "Evaluation", "decls": 65, "bridges": ["EvaluationBridge"]},
                ],
            },
            {
                "id": "PROFILE",
                "title": "Tầng Hồ sơ Điện tử (E-Profile chỉ đọc — 1 ngữ cảnh giới hạn)",
                "modules": [
                    {"module": "Profile", "decls": 14, "bridges": ["ProfileBridge", "AcademicCredentialBridge"]},
                ],
            },
            {
                "id": "ADVISORY",
                "title": "Tầng Trí tuệ & Hỗ trợ Quyết định (AI_SUGGESTED — 2 ngữ cảnh giới hạn)",
                "modules": [
                    {
                        "module": "Intelligence",
                        "decls": 49,
                        "bridges": ["IntelligenceBridge", "TopicRetrievalBridge", "TopicRecommendationBridge", "ProjectHealthBridge"],
                    },
                    {"module": "Ddss", "decls": 23, "bridges": ["DdssPresentationBridge"]},
                ],
            },
            {
                "id": "TRUST",
                "title": "Tầng Tin cậy Hậu kiểm (POST_FACT — 1 ngữ cảnh giới hạn)",
                "modules": [
                    {"module": "Trust", "decls": 43, "bridges": ["TrustBridge"]},
                ],
            },
            {
                "id": "LEGACY",
                "title": "Tầng Thực tập Doanh nghiệp B2B (Kiến trúc kế thừa — src/controllers & src/services)",
                "modules": [
                    {
                        "module": "Thực tập doanh nghiệp B2B (Kế thừa)",
                        "decls": 7,
                        "bridges": [
                            "EnterpriseController",
                            "EnterpriseTopicController",
                            "B2BPortalService",
                            "InternshipTransitionService",
                            "AITalentHunterService",
                            "EnterpriseResourceAuthorization",
                            "LetterService",
                        ],
                    },
                ],
            },
        ],
        "cross_links": [
            {"from": "AcademicCredentialBridge", "to": "TrustBridge", "label": "Xác minh hậu kiểm"},
            {"from": "InternshipTransitionService", "to": "RegistrationBridge", "label": "Chuyển đơn vị thực tập"},
            {"from": "LetterService", "to": "RegistrationBridge", "label": "Ủy quyền giấy giới thiệu"},
        ],
    },
    {
        "id": "CL01",
        "slug": "CL01_Identity",
        "module": "Identity",
        "title": "CL01 — Sơ đồ lớp phân hệ Định danh, xác thực và phân quyền RBAC",
        "caption": "Sơ đồ lớp phân hệ Định danh, xác thực và phân quyền RBAC (CL01)",
        "label": "fig:cl01-identity",
        "placement": "appendix",
        "classes": [
            cls("IdentityBridge", "Presentation", "bridge", ["authenticate", "logout", "isLoggedIn", "currentUser"]),
            cls("AuthenticateUser", "Application", "application", ["execute"]),
            cls("AuthorizeAction", "Application", "application", ["hasRole", "can"]),
            cls("User", "Domain", "domain", ["getUsername", "getFullName", "setPasswordHash", "getRole"]),
            cls("UserIdentity", "Domain", "value-object", ["getId", "getUsername", "getRole", "getRoleName"]),
            cls("Role", "Domain", "value-object", ["fromString", "getDisplayName", "getPermissions", "hasPermission"]),
            cls("UserRepositoryInterface", "Domain", "interface", ["findById", "findByUsername", "findByEmail", "findByGoogleId"]),
            cls("SessionPortInterface", "Domain", "interface", ["login", "logout", "isLoggedIn", "getRole"]),
            cls("SqlUserRepository", "Infrastructure", "infrastructure", ["findById", "findByUsername", "findByEmail", "findIdentityById"]),
        ],
        "relations": [
            rel("IdentityBridge", "AuthenticateUser", "dependency"),
            rel("IdentityBridge", "AuthorizeAction", "dependency"),
            rel("AuthenticateUser", "UserRepositoryInterface", "dependency"),
            rel("AuthenticateUser", "SessionPortInterface", "dependency"),
            rel("AuthorizeAction", "SessionPortInterface", "dependency"),
            rel("User", "Role", "association"),
            rel("UserIdentity", "Role", "association"),
            rel("SqlUserRepository", "UserRepositoryInterface", "realization"),
        ],
    },
    {
        "id": "CL02",
        "slug": "CL02_Academic",
        "module": "Academic",
        "title": "CL02 — Sơ đồ lớp phân hệ Quản lý học vụ và biểu mẫu hành chính",
        "caption": "Sơ đồ lớp phân hệ Quản lý học vụ, đợt đăng ký và định mức (CL02)",
        "label": "fig:cl02-academic",
        "placement": "appendix",
        "classes": [
            cls("AcademicBridge", "Presentation", "bridge", ["getCurrentRound", "getRoundById", "getAllRounds", "saveRound"]),
            cls("AcademicDocumentBridge", "Presentation", "bridge", ["workflow", "enterpriseScopeOptions", "signer"]),
            cls("AcademicRound", "Domain", "domain", ["getSemester", "getAcademicYear", "getStatus", "isOpen"]),
            cls("StudentProfile", "Domain", "domain", ["getUserId", "getClassName", "getCreditsAccumulated", "getGpa"]),
            cls("AcademicSettings", "Domain", "domain", ["getThesisMinGpa", "getThesisMinCredits", "getMaxThesisPerLecturer"]),
            cls("AcademicRoundRepositoryInterface", "Domain", "interface", ["findCurrentOpen", "findById", "findAll", "save"]),
            cls("SqlAcademicRoundRepository", "Infrastructure", "infrastructure", ["findCurrentOpen", "findById", "save", "close"]),
        ],
        "relations": [
            rel("AcademicBridge", "AcademicRound", "dependency"),
            rel("AcademicBridge", "StudentProfile", "dependency"),
            rel("AcademicBridge", "AcademicSettings", "dependency"),
            rel("AcademicBridge", "SqlAcademicRoundRepository", "dependency"),
            rel("SqlAcademicRoundRepository", "AcademicRoundRepositoryInterface", "realization"),
            rel("SqlAcademicRoundRepository", "AcademicRound", "dependency"),
        ],
    },
    {
        "id": "CL03",
        "slug": "CL03_Topics",
        "module": "Topics",
        "title": "CL03 — Sơ đồ lớp phân hệ Quản lý, thẩm định và điều chỉnh đề tài",
        "caption": "Sơ đồ lớp phân hệ Quản lý, thẩm định và điều chỉnh đề tài (CL03)",
        "label": "fig:cl03-topics",
        "placement": "appendix",
        "classes": [
            cls("TopicBridge", "Presentation", "bridge", ["getTopicById", "searchOpenTopics", "createTopic", "approveTopic"]),
            cls("ApproveTopic", "Application", "application", ["execute"]),
            cls("Topic", "Domain", "domain", ["getTitle", "setTitle", "getMaxSlots", "getLecturerId"]),
            cls("TopicStatus", "Domain", "value-object", ["getValue", "isOpen", "isClosed", "equals"]),
            cls("TopicChangeRequest", "Domain", "domain", ["getRegistrationId", "getNewTitle", "getReason", "isPending"]),
            cls("TopicRepositoryInterface", "Domain", "interface", ["findById", "findOpenTopics", "countOpenTopics", "save"]),
            cls("SqlTopicRepository", "Infrastructure", "infrastructure", ["findById", "findOpenTopics", "findByLecturerId", "save"]),
        ],
        "relations": [
            rel("TopicBridge", "ApproveTopic", "dependency"),
            rel("TopicBridge", "SqlTopicRepository", "dependency"),
            rel("TopicBridge", "Topic", "dependency"),
            rel("ApproveTopic", "TopicRepositoryInterface", "dependency"),
            rel("Topic", "TopicStatus", "association"),
            rel("SqlTopicRepository", "TopicRepositoryInterface", "realization"),
            rel("SqlTopicRepository", "Topic", "dependency"),
        ],
    },
    {
        "id": "CL04",
        "slug": "CL04_Registration",
        "module": "Registration",
        "title": "CL04 — Sơ đồ lớp phân hệ Đăng ký nguyện vọng và phân bổ Gale–Shapley",
        "caption": "Sơ đồ lớp phân hệ Đăng ký nguyện vọng, xét duyệt trực tiếp và phân bổ Gale–Shapley (CL04)",
        "label": "fig:cl04-registration",
        "placement": "appendix",
        "classes": [
            cls("RegistrationBridge", "Presentation", "bridge", ["requestIntroductionLetter", "issueIntroductionLetter", "cancelIntroductionLetter"]),
            cls("ApproveRegistration", "Application", "application", ["execute"]),
            cls("AllocateRegistrations", "Application", "application", ["execute"]),
            cls("Registration", "Domain", "domain", ["createPending", "approve", "reject", "cancel"]),
            cls("RegistrationStatus", "Domain", "value-object", ["getValue", "isPending", "isApproved", "canTransitionTo"]),
            cls("GaleShapleyMatcher", "Domain", "domain", ["match"]),
            cls("AllocationMatcherInterface", "Domain", "interface", ["match"]),
            cls("RegistrationRepositoryInterface", "Domain", "interface", ["findById", "findActiveByStudentIdForUpdate", "findPendingByStudentId"]),
            cls("SqlRegistrationRepository", "Infrastructure", "infrastructure", ["findById", "lockProjectRegistration", "recordProjectStart"]),
        ],
        "relations": [
            rel("RegistrationBridge", "ApproveRegistration", "dependency"),
            rel("RegistrationBridge", "AllocateRegistrations", "dependency"),
            rel("ApproveRegistration", "RegistrationRepositoryInterface", "dependency"),
            rel("AllocateRegistrations", "RegistrationRepositoryInterface", "dependency"),
            rel("AllocateRegistrations", "AllocationMatcherInterface", "dependency"),
            rel("Registration", "RegistrationStatus", "association"),
            rel("GaleShapleyMatcher", "AllocationMatcherInterface", "realization"),
            rel("SqlRegistrationRepository", "RegistrationRepositoryInterface", "realization"),
            rel("SqlRegistrationRepository", "Registration", "dependency"),
        ],
    },
    {
        "id": "CL05",
        "slug": "CL05_Submission",
        "module": "Submission",
        "title": "CL05 — Sơ đồ lớp phân hệ Đề cương, nhật ký tuần và nộp sản phẩm",
        "caption": "Sơ đồ lớp phân hệ Đề cương, nhật ký tiến độ và nộp sản phẩm cuối kỳ (CL05)",
        "label": "fig:cl05-submission",
        "placement": "appendix",
        "classes": [
            cls("SubmissionBridge", "Presentation", "bridge", ["scanCodeIntegrity", "rescanOutline", "extendOutlineDeadline", "initializeWeeklyReports"]),
            cls("SubmitWeeklyReport", "Application", "application", ["execute"]),
            cls("SubmitFinalThesis", "Application", "application", ["execute"]),
            cls("Outline", "Domain", "domain", ["createSubmitted", "resubmit", "approve", "reject"]),
            cls("WeeklyReport", "Domain", "domain", ["create", "updateContent", "review", "getWeekNumber"]),
            cls("FinalSubmission", "Domain", "domain", ["createSubmitted", "attachIntegrity", "review", "getFilePath"]),
            cls("SubmissionRepositoryInterface", "Domain", "interface", ["saveOutline", "saveOutlineScan", "findOutlineByRegistrationId", "approveOutline"]),
            cls("StoragePortInterface", "Domain", "interface", ["store", "get", "exists", "delete"]),
            cls("SqlSubmissionRepository", "Infrastructure", "infrastructure", ["recordPendingOutlineCheck", "hasPassedOutlineCheck", "saveOutlineScan"]),
        ],
        "relations": [
            rel("SubmissionBridge", "SubmitWeeklyReport", "dependency"),
            rel("SubmissionBridge", "SubmitFinalThesis", "dependency"),
            rel("SubmitWeeklyReport", "StoragePortInterface", "dependency"),
            rel("SubmitWeeklyReport", "WeeklyReport", "dependency"),
            rel("SubmitFinalThesis", "SubmissionRepositoryInterface", "dependency"),
            rel("SubmitFinalThesis", "StoragePortInterface", "dependency"),
            rel("SubmitFinalThesis", "FinalSubmission", "dependency"),
            rel("SqlSubmissionRepository", "SubmissionRepositoryInterface", "realization"),
            rel("SqlSubmissionRepository", "Outline", "dependency"),
        ],
    },
    {
        "id": "CL06",
        "slug": "CL06_Defense",
        "module": "Defense",
        "title": "CL06 — Sơ đồ lớp phân hệ Hội đồng bảo vệ và lập lịch CSP",
        "caption": "Sơ đồ lớp phân hệ Hội đồng, lập lịch CSP và phê duyệt nghị quyết bảo vệ (CL06)",
        "label": "fig:cl06-defense",
        "placement": "appendix",
        "classes": [
            cls("DefenseBridge", "Presentation", "bridge", ["reviewAdministrativeEligibility", "toggleSoftCopyStatus", "scheduleDefense"]),
            cls("ScheduleDefense", "Application", "application", ["execute"]),
            cls("ApproveDefenseResolution", "Application", "application", ["execute"]),
            cls("DefenseSession", "Domain", "domain", ["addMember", "assertSupervisorExcluded", "approveByDean"]),
            cls("CouncilMember", "Domain", "domain", ["getDefenseId", "getLecturerId", "getRole"]),
            cls("DefenseStatus", "Domain", "enum", ["isScheduled", "isCompleted", "isCancelled"]),
            cls("CspSchedulePlanner", "Domain", "domain", ["plan"]),
            cls("DefenseRepositoryInterface", "Domain", "interface", ["findSessionById", "saveSession", "softDeleteSession"]),
            cls("SqlDefenseRepository", "Infrastructure", "infrastructure", ["findSessionById", "saveSession", "hasRoomTimeConflict"]),
        ],
        "relations": [
            rel("DefenseBridge", "ScheduleDefense", "dependency"),
            rel("DefenseBridge", "ApproveDefenseResolution", "dependency"),
            rel("ScheduleDefense", "DefenseRepositoryInterface", "dependency"),
            rel("ScheduleDefense", "DefenseSession", "dependency"),
            rel("ApproveDefenseResolution", "DefenseRepositoryInterface", "dependency"),
            rel("DefenseSession", "CouncilMember", "association"),
            rel("DefenseSession", "DefenseStatus", "association"),
            rel("SqlDefenseRepository", "DefenseRepositoryInterface", "realization"),
        ],
    },
    {
        "id": "CL07",
        "slug": "CL07_Evaluation",
        "module": "Evaluation",
        "title": "CL07 — Sơ đồ lớp phân hệ Chấm điểm, chốt điểm và phúc khảo",
        "caption": "Sơ đồ lớp phân hệ Chấm điểm, chốt khóa bảng điểm và giải quyết phúc khảo (CL07)",
        "label": "fig:cl07-evaluation",
        "placement": "appendix",
        "classes": [
            cls("EvaluationBridge", "Presentation", "bridge", ["signEnterpriseEvaluation", "verifyEnterpriseEvaluation", "unifiedGradingView"]),
            cls("SubmitGradeAppeal", "Application", "application", ["execute"]),
            cls("ResolveGradeAppeal", "Application", "application", ["execute"]),
            cls("GradeRecord", "Domain", "domain", ["assertMutable", "updateScores", "applyRegulationAssessment", "finalize"]),
            cls("GradeAppeal", "Domain", "domain", ["resolve", "getRegistrationId", "getReason", "isPending"]),
            cls("ScoreCalculationRule", "Domain", "domain", ["validateScoreRange", "calculateTP4", "calculateFinalScore"]),
            cls("GradeRepositoryInterface", "Domain", "interface", ["findByRegistrationIdForUpdate", "save", "updateGradingStatus"]),
            cls("GradeAppealRepositoryInterface", "Domain", "interface", ["findByIdForUpdate", "findPendingByRegistrationId", "save"]),
            cls("SqlGradeRepository", "Infrastructure", "infrastructure", ["findByRegistrationIdForUpdate", "save", "canResolveAppeal"]),
        ],
        "relations": [
            rel("EvaluationBridge", "SubmitGradeAppeal", "dependency"),
            rel("EvaluationBridge", "ResolveGradeAppeal", "dependency"),
            rel("SubmitGradeAppeal", "GradeAppealRepositoryInterface", "dependency"),
            rel("SubmitGradeAppeal", "GradeRepositoryInterface", "dependency"),
            rel("ResolveGradeAppeal", "GradeAppealRepositoryInterface", "dependency"),
            rel("ResolveGradeAppeal", "GradeRepositoryInterface", "dependency"),
            rel("GradeRecord", "ScoreCalculationRule", "dependency"),
            rel("SqlGradeRepository", "GradeRepositoryInterface", "realization"),
        ],
    },
    {
        "id": "CL08",
        "slug": "CL08_Enterprise_B2B",
        "module": "Thực tập doanh nghiệp B2B (Điều khiển và Dịch vụ kế thừa)",
        "title": "CL08 — Sơ đồ lớp phân hệ Thực tập doanh nghiệp B2B (kiến trúc kế thừa)",
        "caption": "Sơ đồ lớp phân hệ Thực tập doanh nghiệp B2B – ánh xạ các lớp điều khiển và dịch vụ kế thừa (CL08)",
        "label": "fig:cl08-enterprise-b2b",
        "placement": "appendix",
        "note": (
            "LEGACY_ACTIVE: Chưa tồn tại thư mục src/modules/Enterprise/; "
            "chuyển đơn vị và giấy giới thiệu QR ủy quyền sang RegistrationBridge; "
            "bảo vệ phạm vi AI qua AiProductDisclosureScope."
        ),
        "classes": [
            cls("EnterpriseController", "LegacyController", "legacy-controller", ["postTopic", "searchTalent", "evaluateAndSign"]),
            cls("EnterpriseTopicController", "LegacyController", "legacy-controller", ["verifyEnterprise", "createTopic", "listTopicsWithStats"]),
            cls("B2BPortalService", "LegacyService", "legacy-service", ["approveInternship", "registerEnterprise"]),
            cls("InternshipTransitionService", "LegacyService", "legacy-service", ["validateChangeRequest", "processCompanyChange", "suspendStudent"]),
            cls("AITalentHunterService", "LegacyService", "legacy-service", ["findMatchingStudents"]),
            cls("EnterpriseResourceAuthorization", "LegacyService", "legacy-service", ["context", "ownedInternship", "enforceRequest"]),
            cls("LetterService", "LegacyService", "legacy-service", ["requestLetter", "issueLetter", "cancelLetter"]),
            cls("AiProductDisclosureScope", "LegacyService", "legacy-service", ["fromServerSession", "requireEnterpriseContext"]),
        ],
        "relations": [
            rel("EnterpriseTopicController", "AiProductDisclosureScope", "dependency"),
        ],
    },
    {
        "id": "CL09",
        "slug": "CL09_Profile",
        "module": "Profile",
        "title": "CL09 — Sơ đồ lớp phân hệ Hồ sơ học thuật điện tử (E-Profile)",
        "caption": "Sơ đồ lớp phân hệ Hồ sơ học thuật điện tử chỉ đọc và vòng đời chứng nhận (CL09)",
        "label": "fig:cl09-profile",
        "placement": "appendix",
        "classes": [
            cls("ProfileBridge", "Presentation", "bridge", ["getElectronicAcademicProfile"]),
            cls("AcademicCredentialBridge", "Presentation", "bridge", ["repository", "ownerCredentials", "change"]),
            cls("ElectronicProfileView", "Presentation", "presentation", ["lifecycleFixture", "render"]),
            cls("GetElectronicAcademicProfile", "Application", "application", ["execute"]),
            cls("ProfileProjectionPolicy", "Application", "application", ["authorize"]),
            cls("CredentialLifecyclePolicy", "Domain", "domain", ["mayManage", "eligible", "transition"]),
            cls("ProfileAccessQueryInterface", "Domain", "interface", ["findActiveActor", "getSupervisedScopes"]),
            cls("ProfileSourceQueryInterface", "Domain", "interface", ["findStudent", "loadAcademicEvidence"]),
            cls("ProfileOptionalEvidenceQueryInterface", "Domain", "interface", ["loadAiEvidence", "loadIntegrityEvidence"]),
            cls("SqlProfileAccessQuery", "Infrastructure", "infrastructure", ["findActiveActor", "getSupervisedScopes"]),
            cls("SqlProfileSourceQuery", "Infrastructure", "infrastructure", ["findStudent", "loadAcademicEvidence"]),
            cls("SqlAcademicCredentialRepository", "Infrastructure", "infrastructure", ["change", "view", "publicVerify"]),
        ],
        "relations": [
            rel("ProfileBridge", "GetElectronicAcademicProfile", "dependency"),
            rel("ProfileBridge", "ProfileProjectionPolicy", "dependency"),
            rel("AcademicCredentialBridge", "SqlAcademicCredentialRepository", "dependency"),
            rel("GetElectronicAcademicProfile", "ProfileSourceQueryInterface", "dependency"),
            rel("GetElectronicAcademicProfile", "ProfileOptionalEvidenceQueryInterface", "dependency"),
            rel("ProfileProjectionPolicy", "ProfileAccessQueryInterface", "dependency"),
            rel("SqlProfileAccessQuery", "ProfileAccessQueryInterface", "realization"),
            rel("SqlProfileSourceQuery", "ProfileSourceQueryInterface", "realization"),
            rel("SqlAcademicCredentialRepository", "CredentialLifecyclePolicy", "dependency"),
        ],
    },
    {
        "id": "CL10",
        "slug": "CL10_Intelligence",
        "module": "Intelligence",
        "title": "CL10 — Sơ đồ lớp phân hệ Trí tuệ nhân tạo học thuật và truy hồi ngữ nghĩa",
        "caption": "Sơ đồ lớp phân hệ Trí tuệ nhân tạo học thuật, truy hồi lai BM25–Semantic và sức khỏe tiến độ (CL10)",
        "label": "fig:cl10-intelligence",
        "placement": "appendix",
        "classes": [
            cls("IntelligenceBridge", "Presentation", "bridge", ["screenTopicSimilarity", "recommendSupervisors"]),
            cls("TopicRetrievalBridge", "Presentation", "bridge", ["searchTopics"]),
            cls("ProjectHealthBridge", "Presentation", "bridge", ["analyzeProjectHealth"]),
            cls("RetrieveRelevantTopics", "Application", "application", ["execute", "deriveAuthorizationScopeId"]),
            cls("RecommendTopicsForStudent", "Application", "application", ["execute"]),
            cls("AnalyzeProjectHealth", "Application", "application", ["execute"]),
            cls("SemanticSimilarityService", "Application", "application", ["screenSimilarity", "indexTopic"]),
            cls("EmbeddingPortInterface", "Domain", "interface", ["generateEmbedding", "getModelCode"]),
            cls("VectorSearchPortInterface", "Domain", "interface", ["ensureCollection", "indexPoint", "searchSimilar"]),
            cls("LexicalSearchIndexInterface", "Domain", "interface", ["search"]),
            cls("ProjectHealthSourceInterface", "Domain", "interface", ["findAvailableTracks", "findStudentActivity"]),
            cls("GeminiEmbeddingAdapter", "Infrastructure", "infrastructure", ["generateEmbedding", "isConfigured"]),
            cls("LocalEmbeddingAdapter", "Infrastructure", "infrastructure", ["generateEmbedding", "getModelCode"]),
            cls("QdrantVectorSearchAdapter", "Infrastructure", "infrastructure", ["searchSimilar", "isDegraded"]),
            cls("Bm25TopicSearchIndex", "Infrastructure", "infrastructure", ["search", "tokenize"]),
            cls("SqlProjectHealthSource", "Infrastructure", "infrastructure", ["findAvailableTracks", "findStudentActivity"]),
        ],
        "relations": [
            rel("IntelligenceBridge", "SemanticSimilarityService", "dependency"),
            rel("TopicRetrievalBridge", "RetrieveRelevantTopics", "dependency"),
            rel("ProjectHealthBridge", "AnalyzeProjectHealth", "dependency"),
            rel("RecommendTopicsForStudent", "RetrieveRelevantTopics", "dependency"),
            rel("RetrieveRelevantTopics", "LexicalSearchIndexInterface", "dependency"),
            rel("RetrieveRelevantTopics", "VectorSearchPortInterface", "dependency"),
            rel("SemanticSimilarityService", "EmbeddingPortInterface", "dependency"),
            rel("SemanticSimilarityService", "VectorSearchPortInterface", "dependency"),
            rel("AnalyzeProjectHealth", "ProjectHealthSourceInterface", "dependency"),
            rel("GeminiEmbeddingAdapter", "EmbeddingPortInterface", "realization"),
            rel("LocalEmbeddingAdapter", "EmbeddingPortInterface", "realization"),
            rel("QdrantVectorSearchAdapter", "VectorSearchPortInterface", "realization"),
            rel("Bm25TopicSearchIndex", "LexicalSearchIndexInterface", "realization"),
            rel("SqlProjectHealthSource", "ProjectHealthSourceInterface", "realization"),
        ],
    },
    {
        "id": "CL11",
        "slug": "CL11_Ddss",
        "module": "Ddss",
        "title": "CL11 — Sơ đồ lớp phân hệ Hỗ trợ ra quyết định cấp khoa (DDSS)",
        "caption": "Sơ đồ lớp phân hệ Hỗ trợ ra quyết định cấp khoa DDSS, mô phỏng What-If và tối ưu hội đồng (CL11)",
        "label": "fig:cl11-ddss",
        "placement": "appendix",
        "classes": [
            cls("DdssEndpoint", "Presentation", "presentation", ["run"]),
            cls("DdssPresentationBridge", "Presentation", "bridge", ["isFixtureActive", "contexts", "execute"]),
            cls("DdssService", "Application", "application", ["overview", "funnel", "workload", "council"]),
            cls("FunnelCalculator", "Domain", "domain", ["calculate"]),
            cls("WorkloadCalculator", "Domain", "domain", ["calculate"]),
            cls("CouncilOptimizer", "Domain", "domain", ["recommend"]),
            cls("WhatIfSimulator", "Domain", "domain", ["simulate"]),
            cls("SnapshotRepository", "Domain", "interface", ["read"]),
            cls("TrustProofPort", "Domain", "interface", ["verify"]),
            cls("SqlSnapshotRepository", "Infrastructure", "infrastructure", ["read"]),
            cls("ExistingTrustProofAdapter", "Infrastructure", "infrastructure", ["verify"]),
            cls("JsonScopeProvider", "Infrastructure", "infrastructure", ["resolve", "availableContexts"]),
        ],
        "relations": [
            rel("DdssEndpoint", "DdssPresentationBridge", "dependency"),
            rel("DdssPresentationBridge", "DdssService", "dependency"),
            rel("DdssService", "SnapshotRepository", "dependency"),
            rel("DdssService", "TrustProofPort", "dependency"),
            rel("DdssService", "FunnelCalculator", "dependency"),
            rel("DdssService", "WorkloadCalculator", "dependency"),
            rel("DdssService", "CouncilOptimizer", "dependency"),
            rel("DdssService", "WhatIfSimulator", "dependency"),
            rel("SqlSnapshotRepository", "SnapshotRepository", "realization"),
            rel("ExistingTrustProofAdapter", "TrustProofPort", "realization"),
        ],
    },
    {
        "id": "CL12",
        "slug": "CL12_Trust",
        "module": "Trust",
        "title": "CL12 — Sơ đồ lớp phân hệ Tin cậy, chứng nhận số và chuỗi khối EVM",
        "caption": "Sơ đồ lớp phân hệ Tin cậy, chứng nhận số Ed25519, chuẩn hóa RFC 8785, dấu thời gian TSA, cây Merkle và EVM Sepolia (CL12)",
        "label": "fig:cl12-trust",
        "placement": "appendix",
        "classes": [
            cls("TrustBridge", "Presentation", "bridge", ["issueCredential", "batchAndAnchor", "verifyCredential", "verifyIssuedCredential"]),
            cls("IssueCredential", "Application", "application", ["issue"]),
            cls("MerkleBatchService", "Application", "application", ["buildFinalizedFacts", "batchAndAnchor"]),
            cls("TimestampCredential", "Application", "application", ["execute", "verify"]),
            cls("VerifyFinalizedFactProof", "Application", "application", ["execute", "exportBundle"]),
            cls("MerkleTree", "Domain", "domain", ["getRoot", "getLeafCount", "getProof"]),
            cls("CanonicalizerInterface", "Domain", "interface", ["canonicalize", "hash"]),
            cls("CredentialSignerInterface", "Domain", "interface", ["sign", "verify", "getPublicKey"]),
            cls("BlockchainAnchorPortInterface", "Domain", "interface", ["anchorRoot", "getAnchor", "verifyRoot"]),
            cls("ChainEvidencePortInterface", "Domain", "interface", ["evidence"]),
            cls("TrustedTimestampPortInterface", "Domain", "interface", ["timestampSha256", "verifyResponseDer"]),
            cls("Rfc8785Canonicalizer", "Infrastructure", "infrastructure", ["canonicalize", "hash"]),
            cls("ConfiguredEd25519CredentialSigner", "Infrastructure", "infrastructure", ["sign", "verify", "verifySignature"]),
            cls("EvmBlockchainAdapter", "Infrastructure", "infrastructure", ["anchorRoot", "getAnchor", "verifyRoot"]),
            cls("SepoliaBlockchainAdapter", "Infrastructure", "infrastructure", ["anchorRoot", "getAnchor", "evidence"]),
            cls("OpenSslRfc3161Provider", "Infrastructure", "infrastructure", ["timestampSha256", "verifyResponseDer"]),
        ],
        "relations": [
            rel("TrustBridge", "MerkleBatchService", "dependency"),
            rel("TrustBridge", "VerifyFinalizedFactProof", "dependency"),
            rel("IssueCredential", "CanonicalizerInterface", "dependency"),
            rel("IssueCredential", "CredentialSignerInterface", "dependency"),
            rel("MerkleBatchService", "CanonicalizerInterface", "dependency"),
            rel("MerkleBatchService", "BlockchainAnchorPortInterface", "dependency"),
            rel("MerkleBatchService", "MerkleTree", "dependency"),
            rel("TimestampCredential", "TrustedTimestampPortInterface", "dependency"),
            rel("VerifyFinalizedFactProof", "ChainEvidencePortInterface", "dependency"),
            rel("VerifyFinalizedFactProof", "MerkleBatchService", "dependency"),
            rel("ChainEvidencePortInterface", "BlockchainAnchorPortInterface", "generalization"),
            rel("Rfc8785Canonicalizer", "CanonicalizerInterface", "realization"),
            rel("ConfiguredEd25519CredentialSigner", "CredentialSignerInterface", "realization"),
            rel("EvmBlockchainAdapter", "BlockchainAnchorPortInterface", "realization"),
            rel("SepoliaBlockchainAdapter", "ChainEvidencePortInterface", "realization"),
            rel("OpenSslRfc3161Provider", "TrustedTimestampPortInterface", "realization"),
        ],
    },
    {
        "id": "CL13",
        "slug": "CL13_SupervisionSupport",
        "module": "SupervisionSupport",
        "title": "CL13 — Sơ đồ lớp phân hệ Hỗ trợ hướng dẫn sinh viên và cam kết SLA",
        "caption": "Sơ đồ lớp phân hệ Hỗ trợ hướng dẫn sinh viên, cam kết SLA và điều phối leo thang (CL13)",
        "label": "fig:cl13-supervision-support",
        "placement": "appendix",
        "classes": [
            cls("SupervisionSupportBridge", "Presentation", "bridge", ["repository", "studentActiveAssignments", "lecturerRecords", "deanSupportCases"]),
            cls("SupervisionSupportPolicy", "Domain", "domain", ["calculateResponseDeadline", "assertNoConflictOfInterest"]),
            cls("SqlSupervisionSupportRepository", "Infrastructure", "infrastructure", ["getStudentActiveAssignments", "createContactRequest", "replyToContactRequest"]),
        ],
        "relations": [
            rel("SupervisionSupportBridge", "SqlSupervisionSupportRepository", "dependency"),
            rel("SqlSupervisionSupportRepository", "SupervisionSupportPolicy", "dependency"),
        ],
    },
]


def verify_against_php(src_idx: Dict[str, Any]) -> Dict[str, Any]:
    by_sym = src_idx["by_symbol"]
    mod_counts = src_idx["module_counts"]

    # Check 12/12 real modules in src/modules/
    real_mods = set(mod_dir for mod_dir in mod_counts.keys())
    covered_mods = set()
    all_cl00_bridges: List[str] = []
    drawn_symbols_per_diagram: Dict[str, int] = {}
    unique_drawn_elements = set()

    for d in DIAGRAMS:
        if d.get("overview"):
            for t in d["tiers"]:
                for m in t["modules"]:
                    mname = m["module"]
                    if mname in mod_counts:
                        assert m["decls"] == mod_counts[mname], (
                            f"CL00 declaration count mismatch for {mname}: "
                            f"{m['decls']} != {mod_counts[mname]}"
                        )
                    for b in m["bridges"]:
                        assert b in by_sym, f"CL00 symbol not found in src/: {b}"
                        all_cl00_bridges.append(b)
                        unique_drawn_elements.add(b)
            # Check CL00 cross links in code
            for lk in d["cross_links"]:
                sf = by_sym[lk["from"]]
                assert re.search(rf"\b{re.escape(lk['to'])}\b", sf["txt"]), (
                    f"CL00 cross_link {lk['from']} -> {lk['to']} not found in {sf['rel']}"
                )
            drawn_symbols_per_diagram[d["id"]] = len(all_cl00_bridges)
            continue

        mname = d["module"]
        if mname in real_mods:
            covered_mods.add(mname)

        c_by_name = {c["name"]: c for c in d["classes"]}
        for c in d["classes"]:
            cname = c["name"]
            assert cname in by_sym, f"[{d['id']}] Class not found in src/: {cname}"
            info = by_sym[cname]
            c["file"] = info["rel"]
            c["php_kind"] = info["kind"]
            c["namespace"] = info["ns"]
            for m in c["methods"]:
                assert m in info["methods"], (
                    f"[{d['id']}] Method {cname}::{m}() not found in {info['rel']} "
                    f"(real methods: {info['methods']})"
                )
            unique_drawn_elements.add(cname)

        drawn_symbols_per_diagram[d["id"]] = len(d["classes"])

        for r in d["relations"]:
            sf = by_sym[r["from"]]
            df = by_sym[r["to"]]
            assert r["from"] in c_by_name and r["to"] in c_by_name, (
                f"[{d['id']}] Relation endpoint missing from class list: {r}"
            )
            if r["kind"] == "realization":
                assert r["to"] in sf["implements"], (
                    f"[{d['id']}] Invalid realization: {r['from']} does not implement {r['to']} "
                    f"(implements={sf['implements']})"
                )
            elif r["kind"] == "generalization":
                assert r["to"] in sf["extends"], (
                    f"[{d['id']}] Invalid generalization: {r['from']} does not extend {r['to']} "
                    f"(extends={sf['extends']})"
                )
            else:
                assert re.search(rf"\b{re.escape(r['to'])}\b", sf["txt"]), (
                    f"[{d['id']}] Code reference {r['from']} -> {r['to']} not found in {sf['rel']}"
                )

    missing_mods = sorted(real_mods - covered_mods)
    assert not missing_mods, f"Uncovered real src/modules/ modules: {missing_mods}"

    total_decls = sum(mod_counts.values())
    return {
        "diagrams_total": len(DIAGRAMS),
        "modules_total": len(real_mods),
        "modules_covered": len(covered_mods),
        "total_php_declarations_in_modules": total_decls,
        "legacy_enterprise_classes_drawn": len(
            [c for d in DIAGRAMS if d["id"] == "CL08" for c in d["classes"]]
        ),
        "unique_elements_drawn": len(unique_drawn_elements),
        "total_nodes_drawn": sum(drawn_symbols_per_diagram.values()),
        "module_declaration_counts": mod_counts,
        "nodes_per_diagram": drawn_symbols_per_diagram,
    }


def main() -> None:
    src_idx = index_php_sources()
    summary = verify_against_php(src_idx)

    model = {
        "metadata": {
            "system": "Smart-Thesis",
            "uml_standard": "OMG UML 2.5.1 (Class Diagram)",
            "source_root": "src/modules/ & src/controllers/, src/services/",
            "summary": summary,
        },
        "diagrams": DIAGRAMS,
    }

    out = ROOT / "docs/diagrams/class/model/class_model.json"
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(
        nfc(json.dumps(model, ensure_ascii=False, indent=2)), encoding="utf-8"
    )
    print(f"Wrote verified canonical class model: {out}")
    print(json.dumps(summary, ensure_ascii=False, indent=2))


if __name__ == "__main__":
    main()
