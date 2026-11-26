import json, hashlib, os

def make_id(name):
    return "UML_" + hashlib.sha256(name.encode("utf-8")).hexdigest()[:16]

project_id = make_id("SmartThesis_Final_Project_2026")
model_id = make_id("SmartThesis_Final_Model_2026")

staruml_project = {
    "_type": "Project",
    "_id": project_id,
    "name": "Smart-Thesis Master Architecture & Use Case Model",
    "ownedElements": []
}

root_model = {
    "_type": "UMLModel",
    "_id": model_id,
    "_parent": {"$ref": project_id},
    "name": "Smart-Thesis Master Use Case Model",
    "ownedElements": []
}

actors_data = [
    {"id": "ACT_STUDENT", "name": "Sinh viên (Student)", "doc": "Người học thực hiện đăng ký đề tài, nộp báo cáo tiến độ, nộp khóa luận và xem điểm."},
    {"id": "ACT_LECTURER", "name": "Giảng viên (Lecturer)", "doc": "Cán bộ hướng dẫn, cán bộ phản biện và thành viên hội đồng chấm khóa luận."},
    {"id": "ACT_SECRETARY", "name": "Giáo vụ khoa (Secretary)", "doc": "Hỗ trợ quản lý đợt học vụ, rà soát hồ sơ và chuẩn bị danh sách hội đồng."},
    {"id": "ACT_DEAN", "name": "Trưởng khoa (Dean)", "doc": "Thẩm quyền học thuật tối cao: phê duyệt đề tài, mở khóa điểm, duyệt lịch bảo vệ và giải quyết phúc khảo."},
    {"id": "ACT_ADMIN", "name": "Quản trị viên (Admin)", "doc": "Quản lý người dùng, thiết lập thông số hệ thống, cấu hình đợt đăng ký."},
    {"id": "ACT_ITADMIN", "name": "Quản trị kỹ thuật (IT Admin)", "doc": "Vận hành hạ tầng máy chủ, sao lưu dữ liệu và giám sát log hệ thống."},
    {"id": "ACT_ENTERPRISE", "name": "Cán bộ Doanh nghiệp (Enterprise)", "doc": "Đăng tin tuyển dụng thực tập, tiếp nhận sinh viên và đánh giá kết quả thực tập."},
    {"id": "ACT_PUBLIC", "name": "Khách vãng lai (Public User)", "doc": "Người dùng chưa đăng nhập, thực hiện đăng nhập và yêu cầu khôi phục mật khẩu."}
]

modules_data = [
    {
        "code": "M01",
        "name": "M01: Định danh & Quản trị Truy cập (Identity & Access Control)",
        "ucs": [
            ("UC-ID-01", "Đăng nhập người dùng nội bộ", ["ACT_PUBLIC"]),
            ("UC-ID-02", "Đăng xuất khỏi hệ thống", ["ACT_STUDENT", "ACT_LECTURER", "ACT_DEAN", "ACT_ADMIN", "ACT_ENTERPRISE"]),
            ("UC-ID-03", "Yêu cầu khôi phục mật khẩu", ["ACT_PUBLIC"]),
            ("UC-ID-04", "Đặt lại mật khẩu mới", ["ACT_PUBLIC"]),
            ("UC-ID-05", "Quản lý hồ sơ cá nhân", ["ACT_STUDENT", "ACT_LECTURER", "ACT_DEAN", "ACT_ADMIN"]),
            ("UC-ID-06", "Đăng ký tài khoản doanh nghiệp", ["ACT_ENTERPRISE"]),
            ("UC-ID-07", "Quản trị tài khoản & Phân quyền RBAC", ["ACT_ADMIN"])
        ]
    },
    {
        "code": "M02",
        "name": "M02: Quản lý Học vụ & Thiết lập Đợt (Academic Administration)",
        "ucs": [
            ("UC-ACA-01", "Quản lý đợt đăng ký khóa luận", ["ACT_ADMIN"]),
            ("UC-ACA-02", "Quản lý hạn ngạch hướng dẫn của giảng viên", ["ACT_DEAN"]),
            ("UC-ACA-03", "Quản lý hồ sơ và thẩm định điều kiện sinh viên", ["ACT_ADMIN", "ACT_SECRETARY"]),
            ("UC-ACA-04", "Xử lý yêu cầu ngoại lệ học vụ", ["ACT_DEAN"]),
            ("UC-ACA-05", "Đồng bộ dữ liệu đào tạo ERP", ["ACT_ADMIN"]),
            ("UC-ACA-06", "Quản lý cấu hình tham số học vụ", ["ACT_ADMIN"])
        ]
    },
    {
        "code": "M03",
        "name": "M03: Quản lý Đề tài (Topic Management)",
        "ucs": [
            ("UC-TOP-01", "Tra cứu danh mục đề tài mở", ["ACT_STUDENT", "ACT_LECTURER"]),
            ("UC-TOP-02", "Xem chi tiết đề tài và đề cương", ["ACT_STUDENT", "ACT_LECTURER"]),
            ("UC-TOP-03", "Giảng viên đề xuất đề tài mới", ["ACT_LECTURER"]),
            ("UC-TOP-04", "Sinh viên đề xuất đề tài tự do", ["ACT_STUDENT"]),
            ("UC-TOP-05", "Hội đồng / Khoa phê duyệt đề tài", ["ACT_DEAN"]),
            ("UC-TOP-06", "Yêu cầu đổi tên hoặc nội dung đề tài", ["ACT_STUDENT", "ACT_LECTURER"]),
            ("UC-TOP-07", "Yêu cầu đổi GVHD hoặc chuyển nhóm đề tài", ["ACT_STUDENT", "ACT_LECTURER"]),
            ("UC-TOP-08", "Kiểm toán & Phân tích thống kê đề tài", ["ACT_ADMIN", "ACT_DEAN"])
        ]
    },
    {
        "code": "M04_M05",
        "name": "M04 & M05: Đăng ký & Phân bổ Hướng dẫn (Registration & Allocation)",
        "ucs": [
            ("UC-REG-01", "Sinh viên nộp đơn đăng ký đề tài", ["ACT_STUDENT"]),
            ("UC-REG-02", "Sinh viên hủy đơn đăng ký đang chờ", ["ACT_STUDENT"]),
            ("UC-REG-03", "Giảng viên chấp nhận / từ chối hướng dẫn", ["ACT_LECTURER"]),
            ("UC-REG-04", "Phê duyệt yêu cầu hủy đăng ký", ["ACT_ADMIN", "ACT_DEAN"]),
            ("UC-REG-05", "Tự động phân bổ đề tài Gale-Shapley", ["ACT_ADMIN"]),
            ("UC-REG-06", "Điều chỉnh phân công hướng dẫn thủ công", ["ACT_DEAN"]),
            ("UC-REG-07", "Khóa sổ kết quả đợt đăng ký", ["ACT_ADMIN", "ACT_DEAN"]),
            ("UC-REG-08", "Quản lý & Xuất giấy tờ biểu mẫu đăng ký", ["ACT_ADMIN", "ACT_SECRETARY"])
        ]
    },
    {
        "code": "M06_M07",
        "name": "M06 & M07: Tiến độ & Nộp sản phẩm (Submission & Monitoring)",
        "ucs": [
            ("UC-SUB-01", "Sinh viên nộp đề cương nghiên cứu", ["ACT_STUDENT"]),
            ("UC-SUB-02", "Sinh viên nộp báo cáo tiến độ tuần", ["ACT_STUDENT"]),
            ("UC-SUB-03", "Giảng viên thẩm định & phản hồi đề cương", ["ACT_LECTURER"]),
            ("UC-SUB-04", "Giảng viên nhận xét báo cáo tiến độ", ["ACT_LECTURER"]),
            ("UC-SUB-05", "Sinh viên nộp toàn văn khóa luận cuối", ["ACT_STUDENT"]),
            ("UC-SUB-06", "Sinh viên nộp hồ sơ thực tập cuối", ["ACT_STUDENT"]),
            ("UC-SUB-07", "Xử lý gia hạn nộp muộn", ["ACT_ADMIN", "ACT_DEAN"])
        ]
    },
    {
        "code": "M08_M09",
        "name": "M08 & M09: Hội đồng & Lịch bảo vệ (Defense Council & Scheduling)",
        "ucs": [
            ("UC-DEF-01", "Thẩm định điều kiện bảo vệ khóa luận", ["ACT_ADMIN", "ACT_SECRETARY"]),
            ("UC-DEF-02", "Thành lập hội đồng bảo vệ khóa luận", ["ACT_ADMIN"]),
            ("UC-DEF-03", "Phân công thành viên hội đồng", ["ACT_DEAN"]),
            ("UC-DEF-04", "Tự động lập lịch bảo vệ CSP", ["ACT_ADMIN"]),
            ("UC-DEF-05", "Trưởng khoa duyệt lịch (Dean Approval Token)", ["ACT_DEAN"]),
            ("UC-DEF-06", "Xem lịch và phân công bảo vệ", ["ACT_STUDENT", "ACT_LECTURER"]),
            ("UC-DEF-07", "Quản lý biên bản và tài liệu hội đồng", ["ACT_SECRETARY", "ACT_ADMIN"])
        ]
    },
    {
        "code": "M10_M11",
        "name": "M10 & M11: Đánh giá Điểm số, Phúc khảo & Mở khóa (Evaluation & Appeals)",
        "ucs": [
            ("UC-GRD-01", "Giảng viên hướng dẫn nhập điểm quá trình", ["ACT_LECTURER"]),
            ("UC-GRD-02", "Giảng viên phản biện nộp điểm & nhận xét", ["ACT_LECTURER"]),
            ("UC-GRD-03", "Thành viên hội đồng chấm bảo vệ", ["ACT_LECTURER"]),
            ("UC-GRD-04", "Chủ tịch hội đồng chốt điểm bảo vệ", ["ACT_LECTURER", "ACT_DEAN"]),
            ("UC-GRD-05", "Trưởng khoa phê duyệt mở khóa điểm", ["ACT_DEAN"]),
            ("UC-GRD-06", "Sinh viên nộp đơn phúc khảo điểm", ["ACT_STUDENT"]),
            ("UC-GRD-07", "Hội đồng phúc khảo giải quyết điểm", ["ACT_DEAN", "ACT_LECTURER"]),
            ("UC-GRD-08", "Khóa sổ điểm học phần khóa luận", ["ACT_ADMIN", "ACT_DEAN"])
        ]
    },
    {
        "code": "M12",
        "name": "M12: Thực tập Doanh nghiệp (Enterprise Internship Portal)",
        "ucs": [
            ("UC-ENT-01", "Doanh nghiệp đăng tin tuyển dụng thực tập", ["ACT_ENTERPRISE"]),
            ("UC-ENT-02", "Sinh viên ứng tuyển vị trí thực tập", ["ACT_STUDENT"]),
            ("UC-ENT-03", "Doanh nghiệp phê duyệt hồ sơ ứng tuyển", ["ACT_ENTERPRISE"]),
            ("UC-ENT-04", "Sinh viên nộp báo cáo thực tập hàng tuần", ["ACT_STUDENT"]),
            ("UC-ENT-05", "Cán bộ doanh nghiệp nhận xét & chấm điểm", ["ACT_ENTERPRISE"]),
            ("UC-ENT-06", "Khoa phê duyệt kết quả thực tập tốt nghiệp", ["ACT_DEAN", "ACT_ADMIN"])
        ]
    },
    {
        "code": "M13",
        "name": "M13: Vận hành, Báo cáo & Bằng chứng Tin cậy (Operations & Trust)",
        "ucs": [
            ("UC-SYS-01", "Tạo và kiểm tra bản ghi dấu thời gian TSA RFC 3161", ["ACT_ADMIN", "ACT_ITADMIN"]),
            ("UC-SYS-02", "Xuất chứng thư bảo vệ và văn bằng số", ["ACT_ADMIN", "ACT_DEAN"]),
            ("UC-SYS-03", "Kiểm tra tính toàn vẹn Merkle / Blockchain", ["ACT_ADMIN", "ACT_ITADMIN", "ACT_PUBLIC"]),
            ("UC-SYS-04", "Gợi ý đề tài học thuật bằng AI", ["ACT_STUDENT", "ACT_LECTURER"]),
            ("UC-SYS-05", "Đánh giá chất lượng khuyến nghị AI", ["ACT_STUDENT", "ACT_LECTURER"]),
            ("UC-SYS-06", "Báo cáo thống kê & Xuất dữ liệu học vụ", ["ACT_ADMIN", "ACT_DEAN"]),
            ("UC-SYS-07", "Xem nhật ký kiểm toán hệ thống", ["ACT_ADMIN", "ACT_ITADMIN"])
        ]
    }
]

# 1. Create Actor elements
actor_elements = {}
for act in actors_data:
    aid = make_id("ACTOR_" + act["id"])
    actor_elem = {
        "_type": "UMLActor",
        "_id": aid,
        "_parent": {"$ref": model_id},
        "name": act["name"],
        "documentation": act["doc"]
    }
    actor_elements[act["id"]] = actor_elem
    root_model["ownedElements"].append(actor_elem)

# 2. Create UseCase Subject element (System Boundary)
subject_id = make_id("SUBJECT_SMART_THESIS")
subject_elem = {
    "_type": "UMLUseCaseSubject",
    "_id": subject_id,
    "_parent": {"$ref": model_id},
    "name": "Hệ Thống Quản Lý Khóa Luận Tốt Nghiệp Smart-Thesis"
}
root_model["ownedElements"].append(subject_elem)

# 3. Create Packages and UseCase elements
uc_elements = {}
association_elements = []
assoc_lookup = {} # (actor_code, uc_code) -> assoc_elem

for mod in modules_data:
    pkg_id = make_id("PKG_" + mod["code"])
    pkg_elem = {
        "_type": "UMLPackage",
        "_id": pkg_id,
        "_parent": {"$ref": model_id},
        "name": mod["name"],
        "ownedElements": []
    }
    
    for uc_id, uc_name, act_list in mod["ucs"]:
        ucid = make_id("UC_" + uc_id)
        uc_elem = {
            "_type": "UMLUseCase",
            "_id": ucid,
            "_parent": {"$ref": pkg_id},
            "name": f"[{uc_id}] {uc_name}",
            "documentation": f"Ca sử dụng chuẩn: {uc_id} - {uc_name}. Tác nhân: {', '.join(act_list)}"
        }
        uc_elements[uc_id] = uc_elem
        pkg_elem["ownedElements"].append(uc_elem)
        
        # Create associations to actors
        for act_code in act_list:
            if act_code in actor_elements:
                assoc_id = make_id(f"ASSOC_{act_code}_{uc_id}")
                assoc = {
                    "_type": "UMLAssociation",
                    "_id": assoc_id,
                    "_parent": {"$ref": model_id},
                    "name": "",
                    "end1": {
                        "_type": "UMLAssociationEnd",
                        "_id": make_id(assoc_id + "_end1"),
                        "_parent": {"$ref": assoc_id},
                        "reference": {"$ref": actor_elements[act_code]["_id"]}
                    },
                    "end2": {
                        "_type": "UMLAssociationEnd",
                        "_id": make_id(assoc_id + "_end2"),
                        "_parent": {"$ref": assoc_id},
                        "reference": {"$ref": ucid}
                    }
                }
                association_elements.append(assoc)
                assoc_lookup[(act_code, uc_id)] = assoc
                
    root_model["ownedElements"].append(pkg_elem)

root_model["ownedElements"].extend(association_elements)

# Helper function to generate UMLAssociationView connecting Actor to UseCase
def make_uc_association_view(assoc_model, actor_view, uc_view, dgm_id):
    view_id = make_id(f"AVIEW_{dgm_id}_{assoc_model['_id']}")
    
    # Calculate connection points:
    # If actor is left of UC: exit right border of actor, enter left border of UC
    if actor_view["left"] < uc_view["left"]:
        x1 = int(actor_view["left"] + actor_view["width"])
        y1 = int(actor_view["top"] + actor_view["height"] / 2)
        x2 = int(uc_view["left"])
        y2 = int(uc_view["top"] + uc_view["height"] / 2)
    else:
        # Actor is to right of UC: exit left border of actor, enter right border of UC
        x1 = int(actor_view["left"])
        y1 = int(actor_view["top"] + actor_view["height"] / 2)
        x2 = int(uc_view["left"] + uc_view["width"])
        y2 = int(uc_view["top"] + uc_view["height"] / 2)
        
    points_str = f"{x1}:{y1};{x2}:{y2}"
    mid_x = int((x1 + x2) / 2)
    mid_y = int((y1 + y2) / 2)
    
    lbl_ids = [make_id(f"{view_id}_lbl_{i}") for i in range(9)]
    comp_ids = [make_id(f"{view_id}_comp_{i}") for i in range(2)]
    
    sub_views = []
    for i in range(9):
        sub_views.append({
            "_type": "EdgeLabelView",
            "_id": lbl_ids[i],
            "_parent": {"$ref": view_id},
            "model": {"$ref": assoc_model["_id"] if i < 3 else (assoc_model["end1"]["_id"] if i < 6 else assoc_model["end2"]["_id"])},
            "visible": False,
            "font": "Arial;13;0",
            "left": mid_x,
            "top": mid_y,
            "height": 13,
            "hostEdge": {"$ref": view_id},
            "edgePosition": 1 if i < 3 else (2 if i < 6 else 0)
        })
    for i in range(2):
        sub_views.append({
            "_type": "UMLQualifierCompartmentView",
            "_id": comp_ids[i],
            "_parent": {"$ref": view_id},
            "model": {"$ref": assoc_model["end1"]["_id"] if i == 0 else assoc_model["end2"]["_id"]},
            "visible": False,
            "font": "Arial;13;0",
            "width": 10,
            "height": 10
        })
        
    return {
        "_type": "UMLAssociationView",
        "_id": view_id,
        "_parent": {"$ref": dgm_id},
        "model": {"$ref": assoc_model["_id"]},
        "subViews": sub_views,
        "font": "Arial;13;0",
        "head": {"$ref": uc_view["_id"]},
        "tail": {"$ref": actor_view["_id"]},
        "lineStyle": 0,
        "points": points_str,
        "showVisibility": True,
        "nameLabel": {"$ref": lbl_ids[0]},
        "stereotypeLabel": {"$ref": lbl_ids[1]},
        "propertyLabel": {"$ref": lbl_ids[2]},
        "tailRoleNameLabel": {"$ref": lbl_ids[3]},
        "tailPropertyLabel": {"$ref": lbl_ids[4]},
        "tailMultiplicityLabel": {"$ref": lbl_ids[5]},
        "headRoleNameLabel": {"$ref": lbl_ids[6]},
        "headPropertyLabel": {"$ref": lbl_ids[7]},
        "headMultiplicityLabel": {"$ref": lbl_ids[8]},
        "tailQualifiersCompartment": {"$ref": comp_ids[0]},
        "headQualifiersCompartment": {"$ref": comp_ids[1]}
    }

# Helper function to generate UMLUseCaseSubjectView
def make_subject_view(sbj_id, dgm_id, title_text, left, top, width, height):
    view_id = make_id(f"SBJVIEW_{dgm_id}_{sbj_id}")
    comp_id = make_id(f"{view_id}_comp")
    lbl_ste_id = make_id(f"{view_id}_ste")
    lbl_name_id = make_id(f"{view_id}_name")
    lbl_ns_id = make_id(f"{view_id}_ns")
    lbl_prop_id = make_id(f"{view_id}_prop")
    
    return {
        "_type": "UMLUseCaseSubjectView",
        "_id": view_id,
        "_parent": {"$ref": dgm_id},
        "model": {"$ref": sbj_id},
        "subViews": [
            {
                "_type": "UMLNameCompartmentView",
                "_id": comp_id,
                "_parent": {"$ref": view_id},
                "model": {"$ref": sbj_id},
                "subViews": [
                    {
                        "_type": "LabelView",
                        "_id": lbl_ste_id,
                        "_parent": {"$ref": comp_id},
                        "visible": False,
                        "font": "Arial;13;0",
                        "height": 13
                    },
                    {
                        "_type": "LabelView",
                        "_id": lbl_name_id,
                        "_parent": {"$ref": comp_id},
                        "font": "Arial;13;1",
                        "left": left + 10,
                        "top": top + 7,
                        "width": width - 20,
                        "height": 14,
                        "text": title_text
                    },
                    {
                        "_type": "LabelView",
                        "_id": lbl_ns_id,
                        "_parent": {"$ref": comp_id},
                        "visible": False,
                        "font": "Arial;13;0",
                        "height": 13
                    },
                    {
                        "_type": "LabelView",
                        "_id": lbl_prop_id,
                        "_parent": {"$ref": comp_id},
                        "visible": False,
                        "font": "Arial;13;0",
                        "height": 13
                    }
                ],
                "font": "Arial;13;0",
                "left": left,
                "top": top,
                "width": width,
                "height": 26,
                "stereotypeLabel": {"$ref": lbl_ste_id},
                "nameLabel": {"$ref": lbl_name_id},
                "namespaceLabel": {"$ref": lbl_ns_id},
                "propertyLabel": {"$ref": lbl_prop_id}
            }
        ],
        "font": "Arial;13;0",
        "left": left,
        "top": top,
        "width": width,
        "height": height,
        "nameCompartment": {"$ref": comp_id}
    }

diagrams = []

# =========================================================================
# Diagram 1: Master System Use Case Overview (True UML Use Case Diagram)
# =========================================================================
dgm0_id = make_id("DGM_UC00_Master_Overview")
overview_diagram = {
    "_type": "UMLUseCaseDiagram",
    "_id": dgm0_id,
    "_parent": {"$ref": model_id},
    "name": "UC00: Master Use Case Overview (Tổng quan Ca Sử Dụng Toàn Hệ Thống)",
    "defaultDiagram": True,
    "ownedViews": []
}

# Title banner
overview_diagram["ownedViews"].append({
    "_type": "UMLTextView",
    "_id": make_id("DGM_UC00_Title_Banner"),
    "_parent": {"$ref": dgm0_id},
    "text": "SMART-THESIS — SƠ ĐỒ CA SỬ DỤNG TỔNG QUAN TOÀN HỆ THỐNG (MASTER USE CASE OVERVIEW)\nChuẩn UML 2.5: Ranh giới hệ thống (System Boundary) | Tác nhân chính (Actors) | Ca sử dụng cốt lõi (Core Use Cases)",
    "font": "Arial;15;1",
    "left": 50,
    "top": 30,
    "width": 1350,
    "height": 45
})

# System Boundary in center
sbj_w = 780
sbj_h = 760
sbj_x = 280
sbj_y = 100
overview_diagram["ownedViews"].append(make_subject_view(subject_id, dgm0_id, "Hệ Thống Quản Lý Khóa Luận Tốt Nghiệp Smart-Thesis", sbj_x, sbj_y, sbj_w, sbj_h))

# Left-side Actors: Student & Lecturer
left_actors = [
    ("ACT_STUDENT", 60, 200),
    ("ACT_LECTURER", 60, 520)
]
# Right-side Actors: Dean, Enterprise, Admin
right_actors = [
    ("ACT_DEAN", 1100, 180),
    ("ACT_ENTERPRISE", 1100, 420),
    ("ACT_ADMIN", 1100, 660)
]

actor_views_dgm0 = {}
for act_code, ax, ay in left_actors + right_actors:
    aelem = actor_elements[act_code]
    aview = {
        "_type": "UMLActorView",
        "_id": make_id(f"VIEW_DGM0_{act_code}"),
        "_parent": {"$ref": dgm0_id},
        "model": {"$ref": aelem["_id"]},
        "font": "Arial;13;0",
        "left": ax,
        "top": ay,
        "width": 140,
        "height": 75
    }
    overview_diagram["ownedViews"].append(aview)
    actor_views_dgm0[act_code] = aview

# Core Use Cases inside Boundary (2 columns)
core_ucs_left = [
    ("UC-ID-01", ["ACT_STUDENT", "ACT_LECTURER"]),
    ("UC-TOP-01", ["ACT_STUDENT", "ACT_LECTURER"]),
    ("UC-TOP-03", ["ACT_LECTURER"]),
    ("UC-REG-01", ["ACT_STUDENT"]),
    ("UC-REG-03", ["ACT_LECTURER"]),
    ("UC-SUB-02", ["ACT_STUDENT"]),
    ("UC-SUB-04", ["ACT_LECTURER"]),
    ("UC-SUB-05", ["ACT_STUDENT"]),
    ("UC-DEF-06", ["ACT_STUDENT", "ACT_LECTURER"]),
    ("UC-GRD-01", ["ACT_LECTURER"])
]

core_ucs_right = [
    ("UC-ACA-01", ["ACT_ADMIN"]),
    ("UC-TOP-05", ["ACT_DEAN"]),
    ("UC-DEF-02", ["ACT_ADMIN"]),
    ("UC-DEF-05", ["ACT_DEAN"]),
    ("UC-GRD-03", ["ACT_LECTURER", "ACT_DEAN"]),
    ("UC-GRD-05", ["ACT_DEAN"]),
    ("UC-GRD-06", ["ACT_STUDENT"]),
    ("UC-ENT-01", ["ACT_ENTERPRISE"]),
    ("UC-ENT-02", ["ACT_STUDENT"]),
    ("UC-ENT-05", ["ACT_ENTERPRISE"])
]

uc_views_dgm0 = {}

# Layout Left Column UCs
col1_x = sbj_x + 35
uc_y = sbj_y + 45
for ucid_code, acts in core_ucs_left:
    ucelem = uc_elements[ucid_code]
    uview = {
        "_type": "UMLUseCaseView",
        "_id": make_id(f"VIEW_DGM0_UC_{ucid_code}"),
        "_parent": {"$ref": dgm0_id},
        "model": {"$ref": ucelem["_id"]},
        "font": "Arial;12;0",
        "left": col1_x,
        "top": uc_y,
        "width": 320,
        "height": 45
    }
    overview_diagram["ownedViews"].append(uview)
    uc_views_dgm0[ucid_code] = uview
    uc_y += 68

# Layout Right Column UCs
col2_x = sbj_x + 400
uc_y = sbj_y + 45
for ucid_code, acts in core_ucs_right:
    ucelem = uc_elements[ucid_code]
    uview = {
        "_type": "UMLUseCaseView",
        "_id": make_id(f"VIEW_DGM0_UC_{ucid_code}"),
        "_parent": {"$ref": dgm0_id},
        "model": {"$ref": ucelem["_id"]},
        "font": "Arial;12;0",
        "left": col2_x,
        "top": uc_y,
        "width": 340,
        "height": 45
    }
    overview_diagram["ownedViews"].append(uview)
    uc_views_dgm0[ucid_code] = uview
    uc_y += 68

# Add Association Lines connecting Actors to Use Cases in UC00
for ucid_code, acts in core_ucs_left + core_ucs_right:
    uview = uc_views_dgm0[ucid_code]
    for act_code in acts:
        if act_code in actor_views_dgm0:
            aview = actor_views_dgm0[act_code]
            if (act_code, ucid_code) in assoc_lookup:
                assoc_model = assoc_lookup[(act_code, ucid_code)]
                aview_line = make_uc_association_view(assoc_model, aview, uview, dgm0_id)
                overview_diagram["ownedViews"].append(aview_line)

diagrams.append(overview_diagram)

# =========================================================================
# Diagrams 2 to 6: Role-Specific Use Case Diagrams with Full Associations
# =========================================================================
roles_map = [
    ("Student", "ACT_STUDENT", "UC-A01: Phân Hệ Sinh Viên (Student Use Cases - 23 Ca Sử Dụng)", "Phân Hệ Sinh Viên — Smart-Thesis Student Portal"),
    ("Lecturer", "ACT_LECTURER", "UC-A02: Phân Hệ Giảng Viên (Lecturer Use Cases - 13 Ca Sử Dụng)", "Phân Hệ Giảng Viên — Academic Supervision Portal"),
    ("Dean", "ACT_DEAN", "UC-A03: Phân Hệ Trưởng Khoa & Hội Đồng (Dean & Council - 17 Ca Sử Dụng)", "Phân Hệ Thẩm Quyền Học Thuật & Hội Đồng Chấm"),
    ("Admin", "ACT_ADMIN", "UC-A04: Phân Hệ Quản Trị & Giáo Vụ (Admin & Operations - 25 Ca Sử Dụng)", "Phân Hệ Quản Trị Hệ Thống & Vận Hành Học Vụ"),
    ("Enterprise", "ACT_ENTERPRISE", "UC-A05: Phân Hệ Doanh Nghiệp (Enterprise Portal - 5 Ca Sử Dụng)", "Cổng Hợp Tác Doanh Nghiệp & Thực Tập")
]

for role_key, role_actor_code, dgm_name, sbj_title in roles_map:
    dgm_id = make_id("DGM_" + role_key)
    dgm = {
        "_type": "UMLUseCaseDiagram",
        "_id": dgm_id,
        "_parent": {"$ref": model_id},
        "name": dgm_name,
        "defaultDiagram": False,
        "ownedViews": []
    }
    
    # Title
    dgm["ownedViews"].append({
        "_type": "UMLTextView",
        "_id": make_id(f"TITLE_{dgm_id}"),
        "_parent": {"$ref": dgm_id},
        "text": f"SMART-THESIS — {dgm_name.upper()}\nChuẩn UML 2.5: Đường liên kết trực tiếp giữa Tác nhân và Ca sử dụng",
        "font": "Arial;14;1",
        "left": 50,
        "top": 30,
        "width": 1100,
        "height": 45
    })
    
    # Actor view on left
    actor_elem = actor_elements[role_actor_code]
    actor_view = {
        "_type": "UMLActorView",
        "_id": make_id(f"VIEW_ACT_{role_key}_{dgm_id}"),
        "_parent": {"$ref": dgm_id},
        "model": {"$ref": actor_elem["_id"]},
        "font": "Arial;13;0",
        "left": 60,
        "top": 280,
        "width": 140,
        "height": 80
    }
    dgm["ownedViews"].append(actor_view)
    
    # Find all UCs belonging to this actor
    role_ucs = []
    for mod in modules_data:
        for ucid, ucname, act_list in mod["ucs"]:
            if role_actor_code in act_list:
                role_ucs.append((ucid, ucname))
                
    # System boundary box sizing
    n_ucs = len(role_ucs)
    cols_n = 2 if n_ucs > 10 else 1
    rows_per_col = (n_ucs + cols_n - 1) // cols_n
    
    sbj_x = 280
    sbj_y = 100
    sbj_w = 380 if cols_n == 1 else 780
    sbj_h = max(350, rows_per_col * 68 + 60)
    
    dgm["ownedViews"].append(make_subject_view(subject_id, dgm_id, sbj_title, sbj_x, sbj_y, sbj_w, sbj_h))
    
    # Layout UCs in columns inside boundary
    col_w = 340
    gap_x = 40
    uc_views_map = {}
    
    curr_c = 0
    curr_r = 0
    for ucid, ucname in role_ucs:
        ux = sbj_x + 30 + curr_c * (col_w + gap_x)
        uy = sbj_y + 45 + curr_r * 68
        
        ucelem = uc_elements[ucid]
        uview = {
            "_type": "UMLUseCaseView",
            "_id": make_id(f"VIEW_UC_{role_key}_{ucid}"),
            "_parent": {"$ref": dgm_id},
            "model": {"$ref": ucelem["_id"]},
            "font": "Arial;12;0",
            "left": ux,
            "top": uy,
            "width": col_w,
            "height": 45
        }
        dgm["ownedViews"].append(uview)
        uc_views_map[ucid] = uview
        
        curr_r += 1
        if curr_r >= rows_per_col:
            curr_r = 0
            curr_c += 1
            
    # Connect Actor to EVERY Use Case with UMLAssociationView
    for ucid, ucname in role_ucs:
        uview = uc_views_map[ucid]
        if (role_actor_code, ucid) in assoc_lookup:
            assoc_model = assoc_lookup[(role_actor_code, ucid)]
            aview_line = make_uc_association_view(assoc_model, actor_view, uview, dgm_id)
            dgm["ownedViews"].append(aview_line)
            
    diagrams.append(dgm)

# Add all diagrams to root model
root_model["ownedElements"].extend(diagrams)
staruml_project["ownedElements"].append(root_model)

# Save files
os.makedirs("docs/architecture/uml/current", exist_ok=True)
out_path_1 = "docs/architecture/uml/current/SmartThesis_Final_UseCases.mdj"
with open(out_path_1, "w", encoding="utf-8") as f:
    json.dump(staruml_project, f, ensure_ascii=False, indent=2)

out_path_2 = "docs/architecture/uml/current/UseCases.mdj"
with open(out_path_2, "w", encoding="utf-8") as f:
    json.dump(staruml_project, f, ensure_ascii=False, indent=2)

# Merge into SmartThesis_Current.mdj (Master model containing Use Case AND ERD)
current_master_path = "docs/architecture/uml/current/SmartThesis_Current.mdj"
if os.path.exists(current_master_path):
    with open(current_master_path, "r", encoding="utf-8") as f:
        master_data = json.load(f)
    
    new_owned = [e for e in master_data.get("ownedElements", []) if e.get("_type") != "UMLModel"]
    root_model["_parent"] = {"$ref": master_data["_id"]}
    new_owned.insert(0, root_model)
    master_data["ownedElements"] = new_owned
    master_data["name"] = "Smart-Thesis Master Architecture, Use Case & ERD Model (FINAL)"
    
    with open(current_master_path, "w", encoding="utf-8") as f:
        json.dump(master_data, f, ensure_ascii=False, indent=2)
    print(f"Updated Master Model {current_master_path} with Use Case Model ({os.path.getsize(current_master_path):,} bytes)!")

print("Generated true UML Use Case models with System Boundaries and Association Lines successfully!")
