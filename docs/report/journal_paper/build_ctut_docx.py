#!/usr/bin/env python3
"""
Builds BAI_BAO_TAP_CHI_KHCN_CT.docx by cloning the official CTUT Journal template
and populating it with the verified manuscript content, preserving A4 geometry,
Times New Roman typography, 2-column body layout, 1-column wide tables/abstract,
and booktabs-style academic tables.
"""

import zipfile
import xml.etree.ElementTree as ET
from xml.sax.saxutils import escape

TEMPLATE_PATH = "/mnt/d/Downloads/Quy định trình bày Bài báo tạp chí Khoa học và Công nghệ Cần Thơ.docx"
OUTPUT_PATH = "docs/report/journal_paper/BAI_BAO_TAP_CHI_KHCN_CT.docx"

W_NS = "http://schemas.openxmlformats.org/wordprocessingml/2006/main"

def rpr(sz=24, bold=False, italic=False, color=None, vert_align=None):
    parts = ['<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman"/>']
    if bold:
        parts.append("<w:b/><w:bCs/>")
    if italic:
        parts.append("<w:i/><w:iCs/>")
    if color:
        parts.append(f'<w:color w:val="{color}"/>')
    if vert_align:
        parts.append(f'<w:vertAlign w:val="{vert_align}"/>')
    parts.append(f'<w:sz w:val="{sz}"/><w:szCs w:val="{sz}"/>')
    return f"<w:rPr>{''.join(parts)}</w:rPr>"

def run(text, sz=24, bold=False, italic=False, color=None, vert_align=None):
    return f'<w:r>{rpr(sz=sz, bold=bold, italic=italic, color=color, vert_align=vert_align)}<w:t xml:space="preserve">{escape(text)}</w:t></w:r>'

def para(runs_xml, jc="both", before=60, after=60, line=240, first_line=0, sz=24, bold=False, italic=False, sect_pr=None):
    ppr = [
        f'<w:spacing w:before="{before}" w:after="{after}" w:line="{line}" w:lineRule="auto"/>',
    ]
    if first_line:
        ppr.append(f'<w:ind w:firstLine="{first_line}"/>')
    if jc:
        ppr.append(f'<w:jc w:val="{jc}"/>')
    ppr.append(rpr(sz=sz, bold=bold, italic=italic))
    if sect_pr:
        ppr.append(sect_pr)
    return f"<w:p><w:pPr>{''.join(ppr)}</w:pPr>{runs_xml}</w:p>"

def body_p(text):
    return para(run(text, sz=24), jc="both", before=60, after=60, line=240, first_line=284, sz=24)

def h1(text):
    return para(run(text, sz=24, bold=True), jc="left", before=120, after=60, line=240, first_line=0, sz=24, bold=True)

def h2(text):
    return para(run(text, sz=24, bold=True), jc="left", before=100, after=40, line=240, first_line=0, sz=24, bold=True)

def h3(text):
    return para(run(text, sz=24, italic=True), jc="left", before=80, after=40, line=240, first_line=0, sz=24, italic=True)

def eq_p(eq_text, num):
    return para(
        run(f"{eq_text}        ({num})", sz=24, italic=False),
        jc="center", before=60, after=60, line=240, first_line=0, sz=24
    )

def fig_box(title_text, hint_text):
    tbl = (
        '<w:tbl>'
        '<w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:jc w:val="center"/>'
        '<w:tblBorders>'
        '<w:top w:val="dashed" w:sz="6" w:space="0" w:color="64748B"/>'
        '<w:left w:val="dashed" w:sz="6" w:space="0" w:color="64748B"/>'
        '<w:bottom w:val="dashed" w:sz="6" w:space="0" w:color="64748B"/>'
        '<w:right w:val="dashed" w:sz="6" w:space="0" w:color="64748B"/>'
        '</w:tblBorders></w:tblPr>'
        '<w:tblGrid><w:gridCol w:w="9200"/></w:tblGrid>'
        '<w:tr><w:tc><w:tcPr><w:tcW w:w="5000" w:type="pct"/>'
        '<w:tcMar><w:top w:w="140" w:type="dxa"/><w:bottom w:w="140" w:type="dxa"/><w:left w:w="160" w:type="dxa"/><w:right w:w="160" w:type="dxa"/></w:tcMar>'
        '<w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr>'
        + para(run(hint_text, sz=22, italic=True, color="334155"), jc="center", before=40, after=40, sz=22)
        + '</w:tc></w:tr></w:tbl>'
    )
    cap = para(run(title_text, sz=24, bold=True), jc="center", before=60, after=100, first_line=0, sz=24, bold=True)
    return tbl + cap

def academic_table(title, headers, rows, note, col_widths):
    cap = para(run(title, sz=24, bold=True), jc="center", before=100, after=40, first_line=0, sz=24, bold=True)
    grid = "".join([f'<w:gridCol w:w="{w}"/>' for w in col_widths])
    
    def make_row(cells, is_header=False, is_last=False):
        tr_cells = []
        for idx, c in enumerate(cells):
            borders = []
            if is_header:
                borders.append('<w:top w:val="single" w:sz="8" w:space="0" w:color="000000"/>')
                borders.append('<w:bottom w:val="single" w:sz="6" w:space="0" w:color="000000"/>')
            elif is_last:
                borders.append('<w:bottom w:val="single" w:sz="8" w:space="0" w:color="000000"/>')
            jc = "center" if (is_header or idx != 1) else "left"
            if len(cells) == 6 and idx == 0:
                jc = "left"
            tr_cells.append(
                f'<w:tc><w:tcPr><w:tcW w:w="{col_widths[idx]}" w:type="dxa"/>'
                f'<w:tcBorders>{"".join(borders)}</w:tcBorders>'
                '<w:tcMar><w:top w:w="50" w:type="dxa"/><w:bottom w:w="50" w:type="dxa"/><w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tcMar>'
                '<w:vAlign w:val="center"/></w:tcPr>'
                + para(run(c, sz=20 if len(cells)>=6 else 22, bold=is_header), jc=jc, before=20, after=20, line=240, first_line=0, sz=20)
                + '</w:tc>'
            )
        return f'<w:tr>{"".join(tr_cells)}</w:tr>'

    trs = [make_row(headers, is_header=True)]
    for i, r in enumerate(rows):
        trs.append(make_row(r, is_header=False, is_last=(i == len(rows) - 1)))

    tbl = (
        '<w:tbl>'
        '<w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:jc w:val="center"/>'
        '<w:tblBorders><w:top w:val="nil"/><w:left w:val="nil"/><w:bottom w:val="nil"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/></w:tblBorders>'
        '</w:tblPr>'
        f'<w:tblGrid>{grid}</w:tblGrid>'
        + "".join(trs)
        + '</w:tbl>'
    )
    note_p = para(run("Ghi chú: ", sz=22, bold=True, italic=True) + run(note, sz=22, italic=True), jc="both", before=40, after=100, first_line=0, sz=22)
    return cap + tbl + note_p

SECT_1COL_FIRST = '<w:sectPr><w:headerReference w:type="even" r:id="rId7"/><w:headerReference w:type="default" r:id="rId8"/><w:footerReference w:type="even" r:id="rId9"/><w:footerReference w:type="default" r:id="rId10"/><w:type w:val="continuous"/><w:pgSz w:w="11907" w:h="16840" w:code="9"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1701" w:left="1134" w:header="720" w:footer="720" w:gutter="0"/><w:cols w:space="340"/></w:sectPr>'
SECT_1COL_CONT = '<w:sectPr><w:type w:val="continuous"/><w:pgSz w:w="11907" w:h="16840" w:code="9"/><w:pgMar w:top="2268" w:right="1304" w:bottom="1418" w:left="1304" w:header="720" w:footer="720" w:gutter="0"/><w:cols w:space="340"/></w:sectPr>'
SECT_2COL_CONT = '<w:sectPr><w:type w:val="continuous"/><w:pgSz w:w="11907" w:h="16840" w:code="9"/><w:pgMar w:top="2268" w:right="1304" w:bottom="1418" w:left="1304" w:header="720" w:footer="720" w:gutter="0"/><w:cols w:num="2" w:space="340"/></w:sectPr>'

def build_body_xml():
    elems = []
    # Title (15pt = 30 half-points, bold, uppercase, centered)
    elems.append(para(run("ỨNG DỤNG CÂY MERKLE VÀ HỢP ĐỒNG THÔNG MINH TRONG XÁC THỰC HỒ SƠ KHÓA LUẬN VÀ THỰC TẬP", sz=30, bold=True), jc="center", before=120, after=80, line=240, sz=30, bold=True))
    
    # Authors
    elems.append(para(
        run("[Họ tên Tác giả 1]", sz=24, bold=True) + run("1*", sz=24, bold=True, vert_align="superscript") +
        run(", [Họ tên Tác giả 2]", sz=24, bold=True) + run("1", sz=24, bold=True, vert_align="superscript") +
        run(" và [Họ tên Tác giả 3]", sz=24, bold=True) + run("2", sz=24, bold=True, vert_align="superscript"),
        jc="center", before=60, after=40, sz=24
    ))
    elems.append(para(run("1", sz=22, vert_align="superscript") + run(" Sinh viên Khoa Công nghệ Thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ", sz=22), jc="center", before=20, after=20, sz=22))
    elems.append(para(run("2", sz=22, vert_align="superscript") + run(" Giảng viên Khoa Công nghệ Thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ", sz=22), jc="center", before=20, after=20, sz=22))
    elems.append(para(run("* Tác giả liên hệ: [Email tác giả chịu trách nhiệm bài viết]", sz=22, italic=True), jc="center", before=20, after=100, sz=22))

    # Info & Abstract 2-column layout table (matching Element 14)
    vi_abstract = (
        "Quản lý hồ sơ khóa luận và thực tập tại trường đại học thường gặp rủi ro làm giả chứng nhận, chỉnh sửa điểm và phụ thuộc "
        "máy chủ nội bộ khi kiểm chứng. Tuy nhiên, lưu trực tiếp dữ liệu lên chuỗi khối gây tốn kém chi phí và vi phạm quy định bảo vệ "
        "dữ liệu cá nhân. Nghiên cứu này đề xuất mô hình xác thực đa tầng kết hợp xử lý ngoài chuỗi và neo mật mã trên chuỗi. "
        "Hồ sơ sau phê duyệt được chuẩn hóa dữ liệu, ký số bất đối xứng, băm mật mã và gom vào cây Merkle nhị phân, chỉ neo mã băm "
        "gốc lên hợp đồng thông minh mà không lưu thông tin định danh cá nhân. Thực nghiệm cho thấy gom lô giúp giảm 99,0% chi phí "
        "gas mô hình hóa tại kích thước lô 100 hồ sơ, bằng chứng bao hàm đạt 224 byte và thời gian xác minh dưới 0,01 mili giây. "
        "Hệ thống đã vận hành thử nghiệm thành công trên Ethereum Sepolia, khẳng định tính khả thi cho chuyển đổi số giáo dục đại học."
    )
    info_cell = (
        para(run("Thông tin chung", sz=22, bold=True), jc="left", before=40, after=40, sz=22) +
        para(run("Ngày nhận bài:", sz=20), jc="left", before=20, after=20, sz=20) +
        para(run("Ngày nhận bài sửa:", sz=20), jc="left", before=20, after=20, sz=20) +
        para(run("Ngày duyệt đăng:", sz=20), jc="left", before=20, after=60, sz=20) +
        para(run("Từ khóa: ", sz=22, bold=True) + run("Bảo vệ dữ liệu cá nhân, cây Merkle, hợp đồng thông minh, khóa luận tốt nghiệp, xác thực số.", sz=22, italic=True), jc="both", before=40, after=40, sz=22)
    )
    abs_cell = (
        para(run("TÓM TẮT", sz=22, bold=True), jc="center", before=40, after=60, sz=22) +
        para(run(vi_abstract, sz=22, italic=True), jc="both", before=40, after=40, line=240, first_line=284, sz=22)
    )
    abs_tbl = (
        '<w:tbl>'
        '<w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:jc w:val="center"/>'
        '<w:tblBorders><w:top w:val="single" w:sz="8" w:space="0" w:color="000000"/><w:left w:val="nil"/><w:bottom w:val="single" w:sz="8" w:space="0" w:color="000000"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/></w:tblBorders>'
        '</w:tblPr>'
        '<w:tblGrid><w:gridCol w:w="2700"/><w:gridCol w:w="6600"/></w:tblGrid>'
        '<w:tr>'
        f'<w:tc><w:tcPr><w:tcW w:w="2700" w:type="dxa"/><w:tcMar><w:top w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:left w:w="60" w:type="dxa"/><w:right w:w="120" w:type="dxa"/></w:tcMar></w:tcPr>{info_cell}</w:tc>'
        f'<w:tc><w:tcPr><w:tcW w:w="6600" w:type="dxa"/><w:tcMar><w:top w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:left w:w="120" w:type="dxa"/><w:right w:w="60" w:type="dxa"/></w:tcMar></w:tcPr>{abs_cell}</w:tc>'
        '</w:tr></w:tbl>'
    )
    elems.append(abs_tbl)
    # Switch from 1-col first section to 2-col body
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_1COL_FIRST))

    # 1. ĐẶT VẤN ĐỀ (2-column)
    elems.append(h1("1. ĐẶT VẤN ĐỀ"))
    elems.append(body_p("Trong tiến trình chuyển đổi số giáo dục đại học, quy trình quản lý khóa luận tốt nghiệp và thực tập đóng vai trò cốt lõi để đánh giá năng lực chuẩn đầu ra của sinh viên. Tuy vậy, tại nhiều cơ sở đào tạo, việc xác nhận giấy giới thiệu thực tập, biên bản chấm điểm hội đồng và chứng nhận hoàn thành khóa luận vẫn phụ thuộc vào hồ sơ giấy hoặc cơ sở dữ liệu tập trung nội bộ. Mô hình tập trung này tồn tại hai hạn chế lớn: bên thứ ba như doanh nghiệp tuyển dụng không thể tự kiểm chứng tính xác thực nếu máy chủ của nhà trường ngừng hoạt động, và nguy cơ chỉnh sửa điểm số hoặc làm giả chứng nhận sau khi hội đồng kết thúc khó được phát hiện kịp thời [1], [2]."))
    elems.append(body_p("Công nghệ chuỗi khối (Blockchain) nổi lên như một giải pháp tiềm năng nhờ tính bất biến, phi tập trung và khả năng kiểm chứng công khai không qua trung gian [1]. Nhiều hệ thống học thuật như EduCTX [2], khung xác thực văn bằng tại Việt Nam [3], kiến trúc truy vết văn bằng cho Ủy ban Giáo dục Đại học [4] hay Cerberus [5] và BlockMEDC [6] đã được đề xuất để quản lý tín chỉ và bằng cấp số. Một số nghiên cứu khác kết hợp chuỗi khối với hệ thống tệp liên hành tinh (IPFS) nhằm phân tán lưu trữ minh chứng học tập [7]."))
    elems.append(body_p("Tuy nhiên, việc đưa trực tiếp hồ sơ khóa luận và thực tập lên chuỗi khối công khai gặp phải hai rào cản nghiêm trọng. Thứ nhất là bài toán bảo vệ quyền riêng tư: dữ liệu trên chuỗi khối không thể bị xóa bỏ, trong khi hồ sơ sinh viên chứa nhiều thông tin định danh cá nhân (Personally Identifiable Information - PII) chịu sự điều chỉnh của các quy định pháp lý như Nghị định số 13/2023/NĐ-CP về bảo vệ dữ liệu cá nhân [8], [9]. Thứ hai là gánh nặng kinh tế: phí giao dịch trên mạng tương thích máy ảo Ethereum (EVM) biến động mạnh theo mức độ tắc nghẽn mạng và giá gas, khiến việc ghi nhận từng hồ sơ đơn lẻ trở nên thiếu khả thi về mặt chi phí cho các trường đại học [10]."))
    elems.append(body_p("Để khắc phục khoảng trống nêu trên, nghiên cứu này đề xuất và đánh giá mô hình xác thực hồ sơ khóa luận và thực tập theo kiến trúc lai ngoài chuỗi và trên chuỗi (Hybrid Off-chain/On-chain) trong hệ thống Smart-Thesis. Đóng góp chính của bài báo gồm: (1) Thiết kế quy trình xác thực hậu kiểm bảo đảm không lưu PII trên chuỗi khối thông qua chuẩn hóa dữ liệu định danh mù và cây Merkle nhị phân; (2) Hiện thực hợp đồng thông minh tối giản chỉ lưu mã băm gốc 32 byte cho mỗi lô hồ sơ; và (3) Đánh giá định lượng khả năng mở rộng chi phí gas, độ trễ xác minh và kiểm chứng triển khai thực tế trên mạng thử nghiệm Ethereum Sepolia."))

    # 2. CƠ SỞ LÝ THUYẾT VÀ PHƯƠNG PHÁP NGHIÊN CỨU
    elems.append(h1("2. CƠ SỞ LÝ THUYẾT VÀ PHƯƠNG PHÁP NGHIÊN CỨU"))
    elems.append(h2("2.1. Cơ sở lý thuyết về chuỗi khối và cây Merkle"))
    elems.append(body_p("Chuỗi khối là một sổ cái phân tán lưu trữ các giao dịch theo chuỗi khối liên kết mật mã, bảo đảm tính toàn vẹn dữ liệu và khả năng chống chối bỏ thông qua cơ chế đồng thuận [11]. Để giải quyết bài toán gom nhiều bản ghi thành một cam kết mật mã duy nhất, Ralph Merkle đã đề xuất cấu trúc cây băm nhị phân (cây Merkle) [12]. Mỗi nút lá là giá trị băm của một tài liệu gốc, còn mỗi nút cha được tính bằng cách băm ghép nối hai nút con trực tiếp theo công thức (1):"))
    elems.append(eq_p("H_parent = SHA-256(H_left || H_right)", 1))
    elems.append(body_p("Cấu trúc cây Merkle cho phép bên kiểm chứng xác nhận một hồ sơ x_i thuộc về lô N hồ sơ thông qua bằng chứng bao hàm (inclusion proof) chỉ gồm ceil(log2 N) mã băm anh em dọc đường đi từ lá lên gốc, với độ phức tạp kiểm chứng là O(log2 N) và dung lượng bằng chứng 32 × ceil(log2 N) byte đối với hàm băm SHA-256 [12], [15]."))

    elems.append(h2("2.2. Kiến trúc xác thực đa tầng bảo tồn quyền riêng tư"))
    elems.append(body_p("Mô hình xác thực trong hệ thống Smart-Thesis được xây dựng theo kiến trúc bốn lớp nhằm tách biệt hoàn toàn thẩm quyền quyết định học vụ nội bộ với tầng neo bằng chứng công khai (Hình 1). Chuỗi khối chỉ đóng vai trò điểm neo tin cậy sau khi kết quả học thuật đã được chốt chính thức, tuyệt đối không thay thế cơ sở dữ liệu nghiệp vụ của nhà trường."))
    # Switch to 1-col for Figure 1 cleanly
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_2COL_CONT))
    elems.append(fig_box("Hình 1. Kiến trúc xác thực hồ sơ học thuật đa tầng theo nguyên tắc không lưu dữ liệu cá nhân trên chuỗi khối", "[Chèn file ảnh TIFF >= 500 dpi từ: docs/report/journal_paper/figures/Hinh_1_Kien_truc_xac_thuc_da_tang.svg]"))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_1COL_CONT))

    elems.append(h3("2.2.1. Lớp chuẩn hóa dữ liệu và làm mù định danh"))
    elems.append(body_p("Trước khi tính toán mã băm, dữ liệu hồ sơ khóa luận hoặc thực tập đã phê duyệt được trích xuất thành cấu trúc JSON xác định và chuẩn hóa theo chuẩn RFC 8785 (JSON Canonicalization Scheme) nhằm loại bỏ sai lệch do thứ tự khóa hoặc khoảng trắng giữa các nền tảng phần mềm [13]. Để tuân thủ nguyên tắc không lộ lọt thông tin định danh cá nhân [8], [9], mã sinh viên được làm mù một chiều bằng muối mật mã của nhà trường trước khi đưa vào tải trọng chuẩn hóa theo công thức (2):"))
    elems.append(eq_p("studentIdentifierHash = SHA-256(student_id || institutional_salt)", 2))

    elems.append(h3("2.2.2. Lớp ký số hội đồng, đóng dấu thời gian và gom lô Merkle"))
    elems.append(body_p("Tải trọng đã chuẩn hóa được ký số bất đối xứng bằng thuật toán Ed25519 của đơn vị phát hành và có thể kết hợp giao thức đóng dấu thời gian tin cậy RFC 3161 (Time-Stamp Protocol) để ghi nhận bằng chứng tồn tại tại thời điểm phát hành [14]. Tiếp đó, dịch vụ gom lô MerkleBatchService tập hợp danh sách N hồ sơ theo thứ tự xác định, băm từng hồ sơ thành lá 64 ký tự thập lục phân (32 byte), nhân đôi nút cuối cùng nếu số lượng nút ở một tầng là số lẻ, và tính ra mã băm gốc 32 byte (merkleRoot) cùng các bằng chứng bao hàm tương ứng cho từng sinh viên (Hình 2)."))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_2COL_CONT))
    elems.append(fig_box("Hình 2. Quy trình chuẩn hóa dữ liệu, dựng cây Merkle nhị phân và sinh bằng chứng bao hàm cho từng hồ sơ", "[Chèn file ảnh TIFF >= 500 dpi từ: docs/report/journal_paper/figures/Hinh_2_Quy_trinh_gom_lo_Merkle.svg]"))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_1COL_CONT))

    elems.append(h3("2.2.3. Hợp đồng thông minh AcademicAnchor và cổng xác minh công khai"))
    elems.append(body_p("Hợp đồng thông minh AcademicAnchor viết bằng ngôn ngữ Solidity (^0.8.20) chỉ tiếp nhận ba tham số tối giản trong hàm anchorRoot(bytes32 root, uint256 batchId, uint256 recordCount) dưới quyền kiểm soát onlyOwner. Hợp đồng kiểm tra chống ghi đè xung đột (AnchorConflict) và chống neo lặp lại (AlreadyAnchored), sau đó lưu siêu dữ liệu vào ánh xạ trạng thái và phát sự kiện RootAnchored mà không lưu bất kỳ nút lá hay thông tin cá nhân nào. Khi doanh nghiệp hoặc bên thứ ba quét mã QR trên giấy chứng nhận hoặc hồ sơ học thuật điện tử, hàm verifyProof thực hiện lại ceil(log2 N) phép băm SHA-256 đối chiếu trực tiếp với gốc đã neo trên chuỗi khối mà không phụ thuộc máy chủ nội bộ của trường."))

    elems.append(h2("2.3. Thiết kế kịch bản thực nghiệm và tiêu chí đánh giá"))
    elems.append(body_p("Nghiên cứu triển khai hai kịch bản thực nghiệm tách biệt để bảo đảm tính minh bạch giữa mô hình hóa hiệu năng và đo đạc mạng thử nghiệm công khai. Kịch bản 1 (EXP-TRUST-001 & EXP-TRUST-002) đánh giá mở rộng theo kích thước lô N thuộc {1, 10, 25, 50, 100, 250} trên bộ sinh chứng chỉ chuẩn hóa PHP 8.5 kết hợp mô hình ước tính chi phí gas EVM xác định (45.437 gas cho một giao dịch ghi nhận một mã gốc 32 byte, sự kiện LOG3 và chi phí thực thi cơ bản), đồng thời đối chuẩn bốn mô hình lòng tin gồm: PKI tập trung kết hợp RFC 3161 TSA (TRUST-A), chứng chỉ ký số Ed25519 không neo chuỗi (TRUST-B), neo chuỗi khối đơn lẻ N=1 (TRUST-C), và neo chuỗi khối gom lô cây Merkle N=100 (TRUST-D)."))
    elems.append(body_p("Kịch bản 2 (TR04 Real Testnet Execution) biên dịch hợp đồng AcademicAnchor.sol bằng solc-js 0.8.30 (tối ưu hóa tắt, mục tiêu EVM Shanghai), kiểm thử xác thực 15/15 ca trên EVM cục bộ Ganache 7.9.2 và triển khai thực tế lên mạng thử nghiệm Ethereum Sepolia (Chain ID 11155111) với lô dữ liệu tổng hợp 2026100704 gồm 3 bản ghi đã chốt kết quả nhằm đo chi phí gas thực tế và kiểm chứng đọc lại trạng thái trên chuỗi."))

    # 3. KẾT QUẢ NGHIÊN CỨU VÀ THẢO LUẬN
    elems.append(h1("3. KẾT QUẢ NGHIÊN CỨU VÀ THẢO LUẬN"))
    elems.append(h2("3.1. Kết quả đánh giá hiệu năng và chi phí gom lô cây Merkle"))
    elems.append(body_p("Kết quả chạy thực nghiệm kịch bản EXP-TRUST-001 qua các kích thước lô từ 1 đến 250 hồ sơ được trình bày trong Bảng 1."))

    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_2COL_CONT))
    elems.append(academic_table(
        "Bảng 1. Kết quả đo lường hiệu năng dựng cây, kích thước bằng chứng và chi phí gas mô hình hóa theo kích thước lô",
        ["Kích thước lô (N)", "Độ sâu cây", "Thời gian dựng cây (ms)", "Tổng gas mô hình (gas)", "Gas phân bổ / hồ sơ (gas)", "Kích thước bằng chứng (byte)", "Thời gian xác minh (ms)"],
        [
            ["1", "0", "0,360", "45.437", "45.437,00", "0", "0,0027"],
            ["10", "4", "0,230", "45.437", "4.543,70", "128", "0,0032"],
            ["25", "5", "0,569", "45.437", "1.817,48", "160", "0,0036"],
            ["50", "6", "1,167", "45.437", "908,74", "192", "0,0041"],
            ["100", "7", "2,453", "45.437", "454,37", "224", "0,0048"],
            ["250", "8", "6,258", "45.437", "181,75", "256", "0,0057"]
        ],
        "Tỷ lệ xác minh thành công các bằng chứng bao hàm đạt 100% ở tất cả các mức N; tổng gas mô hình giữ ở mức hằng số 45.437 gas cho mỗi lần gọi neo gốc trên chuỗi.",
        [1100, 1000, 1400, 1400, 1500, 1400, 1400]
    ))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_1COL_CONT))

    elems.append(body_p("Dữ liệu từ Bảng 1 cho thấy chi phí gas phân bổ trên mỗi hồ sơ giảm theo hàm nghịch đảo 1/N, từ 45.437,00 gas tại N=1 xuống còn 454,37 gas tại N=100 (giảm 99,0%) và 181,75 gas tại N=250 (giảm 99,6%). Trong khi đó, kích thước bằng chứng chỉ tăng theo quy luật logarit từ 128 byte (N=10) lên 224 byte (N=100) và 256 byte (N=250), dễ dàng tích hợp vào mã QR tiêu chuẩn. Thời gian dựng cây tăng tuyến tính nhưng chỉ mất 2,453 ms cho 100 hồ sơ và 6,258 ms cho 250 hồ sơ, còn độ trễ kiểm chứng bằng chứng duy trì dưới 0,01 ms (Hình 3)."))

    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_2COL_CONT))
    elems.append(fig_box("Hình 3. Biểu đồ tương quan giữa kích thước lô N với chi phí gas phân bổ trên mô hình và kích thước bằng chứng Merkle", "[Chèn file ảnh TIFF >= 500 dpi từ: docs/report/journal_paper/figures/Hinh_3_Bieu_do_chi_phi_gas_va_bang_chung.svg]"))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_1COL_CONT))

    elems.append(h2("3.2. Kết quả đối chuẩn kiến trúc lòng tin và triển khai trên Ethereum Sepolia"))
    elems.append(body_p("Bảng 2 tổng hợp kết quả so sánh giữa bốn phương án kiến trúc lòng tin trong kịch bản EXP-TRUST-002."))

    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_2COL_CONT))
    elems.append(academic_table(
        "Bảng 2. Đối chuẩn bốn kiến trúc xác thực hồ sơ học thuật",
        ["Mã mô hình", "Kiến trúc xác thực", "Độ trễ phát hành (ms)", "Độ trễ xác minh (ms)", "Dung lượng bổ sung (byte)", "Gas mô hình / hồ sơ", "Phụ thuộc hạ tầng"],
        [
            ["TRUST-A", "PKI tập trung + RFC 3161 TSA", "120,02", "80,0442", "768", "0", "Máy chủ TSA & CA tập trung"],
            ["TRUST-B", "Chứng chỉ ký số Ed25519", "0,0158", "0,0379", "64", "0", "Khóa công khai đơn vị phát hành"],
            ["TRUST-C", "Neo chuỗi khối đơn lẻ (N = 1)", "0,36", "0,0027", "96", "45.437,00", "Nút mạng Ethereum"],
            ["TRUST-D", "Neo chuỗi khối gom lô Merkle (N = 100)", "0,025", "0,0048", "288", "454,37", "Tra cứu gốc trên Ethereum"]
        ],
        "Độ trễ của TRUST-A phản ánh ước lượng khứ hồi HTTP tới dịch vụ TSA bên ngoài; TRUST-D tính trên chi phí phân bổ cho một hồ sơ trong lô N=100.",
        [1000, 2200, 1100, 1100, 1100, 1100, 1600]
    ))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_1COL_CONT))
    elems.append(body_p("Tiếp theo, quá trình triển khai hợp đồng biên dịch đầy đủ AcademicAnchor.sol trên EVM cục bộ Ganache và mạng thử nghiệm Ethereum Sepolia ghi nhận các thông số thực tế như trình bày tại Bảng 3."))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_2COL_CONT))
    elems.append(academic_table(
        "Bảng 3. Thông số thực nghiệm hợp đồng AcademicAnchor trên Ganache cục bộ và Ethereum Sepolia",
        ["Môi trường / Giao dịch", "Khối xác nhận", "Gas tiêu thụ thực tế (gas)", "Giá gas hiệu dụng (wei)", "Phí giao dịch thực trả (ETH)", "Kết quả kiểm chứng"],
        [
            ["Ganache 7.9.2 (neo 1 lô thử nghiệm)", "Cục bộ", "138.291", "-", "-", "Đạt 15/15 ca kiểm thử"],
            ["Sepolia: Triển khai hợp đồng (Deployment)", "11863859", "4.699.280", "1.000.017", "0,00000469935988776", "Thành công (status = 1)"],
            ["Sepolia: Neo lô 2026100704 (3 bản ghi)", "11863866", "572.127", "1.000.017", "0,000000572136726159", "Khớp mã gốc 100%, 0 PII"]
        ],
        "Hợp đồng được triển khai tại địa chỉ 0xCE95aF32C0fc091aC637eB55b82839aA17733981 trên mạng Ethereum Sepolia (Chain ID 11155111) với lô dữ liệu tổng hợp gồm 3 bản ghi.",
        [2100, 1000, 1300, 1200, 1800, 1800]
    ))
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_1COL_CONT))

    elems.append(h2("3.3. Thảo luận và giới hạn của nghiên cứu"))
    elems.append(body_p("Qua đối chiếu Bảng 1 và Bảng 2, mô hình gom lô cây Merkle (TRUST-D) khắc phục được nhược điểm độ trễ mạng phụ thuộc máy chủ TSA của TRUST-A (giảm độ trễ xác minh từ 80,0442 ms xuống 0,0048 ms) và giải quyết triệt để chi phí cao của phương án neo từng hồ sơ đơn lẻ (TRUST-C). Trong trường hợp máy chủ cổng thông tin nhà trường tạm ngưng hoạt động, doanh nghiệp tuyển dụng vẫn có thể tự tính toán lại hàm băm đường dẫn Merkle để đối chiếu với gốc lưu trên chuỗi khối, khắc phục tình trạng phụ thuộc điểm lỗi đơn của cơ sở dữ liệu tập trung và tiếp nối hướng tiếp cận phi tập trung như Cerberus [5] hay BlockMEDC [6] nhưng tối ưu chi phí nhờ gom lô Merkle."))
    elems.append(body_p("Một điểm cần phân tích trung thực là sự khác biệt giữa mức gas mô hình hóa (45.437 gas), gas chạy hợp đồng biên dịch trên Ganache (138.291 gas) và giao dịch thực tế đầu tiên trên Sepolia (572.127 gas). Sự chênh lệch này xuất phát từ việc trình biên dịch solc 0.8.30 được cấu hình tắt bộ tối ưu hóa, hợp đồng AcademicAnchor thực hiện ghi đồng thời nhiều khe lưu trữ (batchRoots và cấu trúc Anchor) cùng chi phí cấp phát khe nhớ mới lần đầu. Tuy nhiên, do hàm anchorRoot chỉ nhận tham số đầu vào có kích thước cố định, chi phí giao dịch thực tế giữ ở độ phức tạp O(1) theo số lượng hồ sơ N trong lô, qua đó duy trì lợi thế kinh tế khi gom nhiều hồ sơ cùng đợt xét tốt nghiệp và giảm thiểu tác động từ biến động phí mạng Ethereum [10]."))
    elems.append(body_p("Nghiên cứu hiện tại còn một số giới hạn cần ghi nhận rõ: (1) Giao dịch trên mạng Sepolia mới kiểm chứng trên lô dữ liệu tổng hợp có kích thước N=3, chưa thực hiện giao dịch trả phí công khai trên mạng chính Ethereum Mainnet; (2) Nghiên cứu mới đánh giá khía cạnh chi phí kỹ thuật và thời gian mật mã, chưa thực hiện khảo sát định lượng mức độ hài lòng của cán bộ đào tạo và doanh nghiệp trong quy trình thực tế; và (3) Quy trình thu hồi hoặc thay thế chứng chỉ khi có sai sót học vụ mới được mô hình hóa ở mức trạng thái hợp đồng, cần cơ chế quản trị khóa chặt chẽ khi đưa vào vận hành chính thức."))

    # 4. KẾT LUẬN VÀ KIẾN NGHỊ (NO citations!)
    elems.append(h1("4. KẾT LUẬN VÀ KIẾN NGHỊ"))
    elems.append(body_p("Bài báo đã đề xuất và chứng minh tính khả thi của mô hình xác thực hồ sơ khóa luận và thực tập dựa trên kiến trúc lai ngoài chuỗi và trên chuỗi, kết hợp chuẩn hóa dữ liệu RFC 8785, ký số bất đối xứng, cây Merkle nhị phân và hợp đồng thông minh EVM. Giải pháp bảo đảm nguyên tắc không đưa thông tin định danh cá nhân lên chuỗi khối, đồng thời giữ chi phí giao dịch ở mức hằng số cho mỗi đợt gom lô và cho phép bên thứ ba xác minh độc lập qua mã QR với bằng chứng kích thước nhỏ gọn."))
    elems.append(body_p("Trong thời gian tới, nhóm nghiên cứu kiến nghị ba hướng phát triển tiếp theo: (1) Bật tối ưu hóa trình biên dịch và triển khai trên các mạng Ethereum Layer 2 nhằm hạ thấp hơn nữa chi phí giao dịch thực tế; (2) Mở rộng định dạng tải trọng theo chuẩn W3C Verifiable Credentials để liên thông chứng chỉ học thuật giữa các trường đại học; và (3) Tiến hành đánh giá thí điểm trên dữ liệu thực tế của một kỳ bảo vệ khóa luận tốt nghiệp tại Trường Đại học Kỹ thuật - Công nghệ Cần Thơ nhằm thu thập thêm số liệu vận hành thực tiễn."))

    # Lời cảm ơn & TLTK
    elems.append(h1("LỜI CẢM ƠN"))
    elems.append(body_p("Nghiên cứu này được thực hiện tại Khoa Công nghệ Thông tin, Trường Đại học Kỹ thuật - Công nghệ Cần Thơ. Các tác giả xin chân thành cảm ơn Khoa và Nhà trường đã tạo điều kiện về hạ tầng thử nghiệm. Nhóm tác giả cam kết không có bất kỳ xung đột lợi ích nào liên quan đến kết quả công bố trong bài báo này."))

    elems.append(h1("TÀI LIỆU THAM KHẢO"))
    refs = [
        "[1] Alammary A, Alhazmi S, Almasri M, et al. Blockchain-Based Applications in Education: A Systematic Review. Appl. Sci. 2019; 9(12): 2400.",
        "[2] Turkanovic M, Holbl M, Kosic K, et al. EduCTX: A Blockchain-Based Higher Education Credit Platform. IEEE Access. 2018; 6: 5112-5127.",
        "[3] Nguyen BM, Dao T, Do B. Towards a blockchain-based certificate authentication system in Vietnam. PeerJ Comput. Sci. 2020; 6: e266.",
        "[4] Ayub Khan A, Laghari AA, Shaikh AA, et al. Educational Blockchain: A Secure Degree Attestation and Verification Traceability Architecture for Higher Education Commission. Appl. Sci. 2021; 11(22): 10917.",
        "[5] Tariq A, Binte Haq H, Ali ST. Cerberus: A Blockchain-Based Accreditation and Degree Verification System. IEEE Trans. Comput. Soc. Syst. 2023; 10(4): 1503-1514.",
        "[6] Fartitchou M, Lamaakal I, Makkaoui KE, et al. BlockMEDC: Blockchain Smart Contracts System for Securing Moroccan Higher Education Digital Certificates. IEEE Access. 2025; 13: 39152-39175.",
        "[7] Rahman T, Mouno SI, Raatul AM, et al. Verifi-Chain: A Credentials Verifier Using Blockchain and IPFS. Inventive Communication and Computational Technologies (Lecture Notes in Networks and Systems). Singapore: Springer; 2023. 361-371.",
        "[8] Zyskind G, Nathan O, Pentland A. Decentralizing Privacy: Using Blockchain to Protect Personal Data. 2015 IEEE Security and Privacy Workshops (SPW), May 21-22, San Jose, CA. IEEE; 2015. 180-184.",
        "[9] Chính phủ nước Cộng hòa xã hội chủ nghĩa Việt Nam. Nghị định số 13/2023/NĐ-CP ngày 17 tháng 4 năm 2023 về bảo vệ dữ liệu cá nhân. Hà Nội; 2023.",
        "[10] Pierro GA, Rocha H. The Influence Factors on Ethereum Transaction Fees. 2019 IEEE/ACM 2nd International Workshop on Emerging Trends in Software Engineering for Blockchain (WETSEB), May 27, Montreal, QC. IEEE; 2019. 24-31.",
        "[11] Guo H, Yu X. A survey on blockchain technology and its security. Blockchain Res. Appl. 2022; 3(2): 100067.",
        "[12] Merkle RC. A Digital Signature Based on a Conventional Encryption Function. Advances in Cryptology — CRYPTO ’87 (Lecture Notes in Computer Science). Berlin: Springer; 1988. 369-378.",
        "[13] Rundgren A, Jordan B, Erdtman S. JSON Canonicalization Scheme (JCS). RFC 8785. RFC Editor; 2020.",
        "[14] Adams C, Cain P, Pinkas D, et al. Internet X.509 Public Key Infrastructure Time-Stamp Protocol (TSP). RFC 3161. RFC Editor; 2001.",
        "[15] Laurie B, Messeri E, Stradling R. Certificate Transparency Version 2.0. RFC 9162. RFC Editor; 2021."
    ]
    for r in refs:
        elems.append(para(run(r, sz=22), jc="both", before=30, after=30, line=240, first_line=0, sz=22))

    # Switch back to 1-column for English Title / Keywords / ABSTRACT table (matching Element 54 & 55)
    elems.append(para("", jc="both", before=0, after=0, sect_pr=SECT_2COL_CONT))

    en_abstract = (
        "Managing graduation thesis and internship records in higher education institutions often faces risks of certificate forgery, "
        "post-defense score tampering, and complete dependence on internal university servers during third-party verification. "
        "However, storing academic information directly on public blockchains incurs prohibitive transaction fees and violates personal data protection regulations. "
        "This study proposes a privacy-preserving multi-tier verification model based on a hybrid off-chain and on-chain architecture. "
        "Approved academic records are normalized using the JSON Canonicalization Scheme, signed with Ed25519 digital signatures, hashed via SHA-256, and aggregated into a binary Merkle tree. "
        "Only the 32-byte Merkle root is anchored onto an Ethereum Virtual Machine smart contract, storing zero personally identifiable information on-chain. "
        "Experimental results indicate that Merkle batching reduces modeled amortized gas cost by 99.0% at a batch size of 100 records, "
        "yields a compact 224-byte inclusion proof, and achieves sub-millisecond verification latency under 0.01 ms, while demonstrating practical feasibility through successful deployment and root read-back on the Ethereum Sepolia testnet."
    )
    en_left = (
        para(run("Title:", sz=22, bold=True, italic=True), jc="left", before=40, after=20, sz=22) +
        para(run("Applying Merkle trees and smart contracts for authenticating graduation thesis and internship records", sz=22, italic=True), jc="both", before=20, after=60, sz=22) +
        para(run("Keywords:", sz=22, bold=True, italic=True), jc="left", before=40, after=20, sz=22) +
        para(run("Digital verification, graduation thesis, Merkle tree, personal data protection, smart contracts.", sz=22, italic=True), jc="both", before=20, after=40, sz=22)
    )
    en_right = (
        para(run("ABSTRACT", sz=22, bold=True), jc="center", before=40, after=60, sz=22) +
        para(run(en_abstract, sz=22, italic=True), jc="both", before=40, after=40, line=240, first_line=284, sz=22)
    )
    en_tbl = (
        '<w:tbl>'
        '<w:tblPr><w:tblW w:w="5000" w:type="pct"/><w:jc w:val="center"/>'
        '<w:tblBorders><w:top w:val="single" w:sz="8" w:space="0" w:color="000000"/><w:left w:val="nil"/><w:bottom w:val="single" w:sz="8" w:space="0" w:color="000000"/><w:right w:val="nil"/><w:insideH w:val="nil"/><w:insideV w:val="nil"/></w:tblBorders>'
        '</w:tblPr>'
        '<w:tblGrid><w:gridCol w:w="2900"/><w:gridCol w:w="6400"/></w:tblGrid>'
        '<w:tr>'
        f'<w:tc><w:tcPr><w:tcW w:w="2900" w:type="dxa"/><w:tcMar><w:top w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:left w:w="60" w:type="dxa"/><w:right w:w="120" w:type="dxa"/></w:tcMar></w:tcPr>{en_left}</w:tc>'
        f'<w:tc><w:tcPr><w:tcW w:w="6400" w:type="dxa"/><w:tcMar><w:top w:w="80" w:type="dxa"/><w:bottom w:w="80" w:type="dxa"/><w:left w:w="120" w:type="dxa"/><w:right w:w="60" w:type="dxa"/></w:tcMar></w:tcPr>{en_right}</w:tc>'
        '</w:tr></w:tbl>'
    )
    elems.append(en_tbl)
    elems.append(SECT_1COL_CONT)
    return "".join(elems)

def main():
    with zipfile.ZipFile(TEMPLATE_PATH, "r") as zin:
        orig_doc = zin.read("word/document.xml").decode("utf-8")
        body_start = orig_doc.index("<w:body>") + len("<w:body>")
        body_end = orig_doc.rindex("</w:body>")
        new_doc = orig_doc[:body_start] + build_body_xml() + orig_doc[body_end:]
        
        # Validate well-formed XML before writing!
        ET.fromstring(new_doc.encode("utf-8"))

        with zipfile.ZipFile(OUTPUT_PATH, "w", zipfile.ZIP_DEFLATED) as zout:
            for item in zin.infolist():
                if item.filename == "word/document.xml":
                    zout.writestr(item, new_doc.encode("utf-8"))
                else:
                    zout.writestr(item, zin.read(item.filename))
    print("Successfully built and XML-validated:", OUTPUT_PATH)

if __name__ == "__main__":
    main()
