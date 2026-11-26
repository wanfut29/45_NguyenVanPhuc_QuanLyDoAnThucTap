# PDF_VISUAL_QA — REPORT-R3.6 (Chapter 2/3/4 Restructure & Refreshed 9-Screenshot Runtime Verification)

Artifact: `docs/report/latex_studio/main.pdf`, SHA-256 `dd9b82bc3d59a620722e2d5fb889c9104cd7f7d6df0798e6400c46c82d32e94e`, `11,340,675` bytes, `264` A4 pages (`61` figures in `main.lof`: `52` technical Noto Sans Vector + `9` refreshed Playwright runtime UI screenshots).

### Visual QA Scope (9 Playwright Runtime Captures + 120 DPI `pdftoppm.exe` Compiled PDF Inspection)
- **Live Twin Runtime Screenshots (`docs/report/latex_studio/images/r24/*.png`)**: Inspected all 9 freshly captured screenshots via `read_file`:
  - `login.png` (1440x960 uncropped card with icons, Google OAuth & `CỔNG DOANH NGHIỆP`),
  - `registration.png` (`sv2301366`, active thesis registration workflow),
  - `progress.png` (`sv2200961`, 10/15 approved weekly logs + GVHD remarks + `QĐ 369`/`TP3`),
  - `defense.png` (`dean3` on `admin/defense.php`, clean approved `Hội trường A2 - CTUT` schedule without leftover E2E `SV Race` rows),
  - `enterprise.png` (`dn001` on `enterprise/dashboard.php`, Enterprise Hub with Trust Index 5.0/5.0, active B2B topic & intern),
  - `reporting.png` (`dean3` on `dean/dashboard.php`, real Executive Bento DDSS workspace replacing old mis-captured table),
  - `eprofile.png` (`sv2200961` read-only Electronic Academic Profile),
  - `certificate_qr.png` (`sv2200961` bilingual CTUT certificate with 480x480 offline `SimpleQR`),
  - `verify_proof.png` (`verify-academic-credential.php?token=1b6159...` after `#btn-verify-local-merkle` click showing `[PASS] Xác minh WebCrypto độc lập thành công`).
- **Compiled PDF 120 DPI Inspection**:
  - **TOC, LOF & Front Matter (prior batch + `qa_r24-013.png`)**: Verified `Hình 3.1`–`3.9` and `Hình A.1`–`A.10` in List of Figures (`p. xi`) with crisp wrapping and page numbers.
  - **Chapter 2 & Chapter 4 (verified in prior pass)**: Zero margin overflows or layout regressions (`Overfull \hbox > 10pt = 0` across edited files).
  - **Chapter 3 Screenshots (`qa_r24-081.png`..`085.png`, `091.png`)**: Verified all 9 screenshots (`Hình 3.1`–`3.9`, printed pp. `60–64`, `70`) cleanly centered, crisp Vietnamese captions matching live UI, zero text clipping.
- **Log Audit (`main.log`)**: Stack-tracked `Overfull \hbox > 10pt` in edited files = `0`; `0` LaTeX errors; `0` undefined references/citations.

---

## Historical prior QA records

# PDF_VISUAL_QA — REPORT-R3.5 (Theoretical Foundation Rewrite & Typography/Overflow Verification)

Artifact: `docs/report/latex_studio/main.pdf`, SHA-256 `fc5f4f052456b3f77e7b1938a6e1ffee71f2e766bb5d94f99fd2624636f95e37`, `9,782,442` bytes, `261` A4 pages (`59` embedded figures preserved, `43/43` BibLaTeX citekeys resolved).

## QA Scope & Checks (REPORT-R3.5)

- **Compiled PDF 120 DPI Visual Inspection**:
  - **Front Matter & Intro**: Physical pp. `1–2` (Main & Inner Cover showing `ĐỒ ÁN 3` + official CTUT thesis title), `3` (Council approval page `i` showing `ĐỒ ÁN 3`), `6` (`TÓM TẮT`), `9` (TOC tail `vii`), `25` (`LỜI MỞ ĐẦU` p. `4`).
  - **Rewritten Chapter 1**: Physical pp. `27–32` (`1.1`, `1.1.1`, `1.1.2`, `Bảng 1.1`, `1.1.3`, `Bảng 1.2`, `1.2`, `1.2.1`), `37` (`1.2.3` Blockchain & 4 cryptographic boundary rules), `39` (`1.2.4` RFC 8032 / RFC 3161 / Merkle eq. 1.4). Clean justification, crisp formulas, `0` Overfull `\hbox > 10pt`.
  - **Synchronized Chapters 2–4 & Bibliography**: Physical pp. `75–77` (Ch.2.3 after `\allowbreak{}` fix on `DATA_R_MANIFEST.json`, `VerifyFinalizedFactProof::exportBundle()`, `schema_canon_v3.sql` in `Bảng 2.9`), `85–87` (Ch.3 `Bảng 3.1` with `33/39` `run_all.php` + `Bảng 3.2` `tab:gas` column width fix eliminating prior 257pt table overflow), `92` (Ch.4 `Bảng 4.1` `tab:recommendations`), `96–97` (`TÀI LIỆU THAM KHẢO` `[1]–[23]`).
- **Compiler & Reference Gate**: Clean-aux compile completed with `0` fatal errors, `0` undefined references/citations, `0` rerun prompts, `0` missing characters.
- **Scope Integrity**: `src/`, `database/`, `docs/diagrams/`, `docs/architecture/uml/current/*.mdj`, and `docs/report/latex_studio/images/` untouched.

## Historical REPORT-R3.4 record

# PDF_VISUAL_QA — REPORT-R3.4 (Vietnamese Diagram Naming Standardization & Arch/WF Noto Sans Vector Upgrade)

Artifact: `docs/report/latex_studio/main.pdf`, SHA-256 `8463b9142323ba43e6559a0e372e22c5c4448c077a73c75c2b0342dd9b213391`, `9,763,803` bytes, `253` A4 pages (`59` figures in `main.lof`: `1` Architecture + `21` Use Case + `7` Workflow + `14` Class + `10` ERD = `53` technical pure Vietnamese Noto Sans Vector diagrams, plus `6` UI screenshots).

## QA Scope & Checks (REPORT-R3.4)

- **Standalone PNG Visual Inspection**: Inspected `ARCH_CURRENT`, `WF01`, `WF05`, `WF07`, `CL00_Domain`, `CL08_Enterprise_B2B`, `UC-00`, `UC-A04`, `UC-M11`, `ERD-00`, and `DB06` -> monochrome Noto Sans Vector typography renders crisp Vietnamese diacritics, zero overlaps, zero wire crossings (`WF01..WF07`, `ARCH_CURRENT`), updated schema summary (`57 bảng cơ sở, 545 cột, 100 khóa ngoại`), and zero watermarks.
- **Compiled PDF 120 DPI Visual Inspection (`20` pages)**: Inspected List of Figures `10–13` (printed `viii–xi`), Chapter 2 (`43` `UC-00`, `47` `UC-A04`, `54` `UC-M11`, `56` `UC-M13`, `60` `ARCH_CURRENT`, `62` `CL00`, `66` `ERD-00`), and Appendix A (`200` `WF01`, `203` `WF04`, `206` `WF07`, `207` A.3 intro, `208` `CL01`, `220` `CL13`, `222` `ERD-01`, `224` `DB01`, `229` `DB06`) -> pure Vietnamese captions and section titles match internal diagram titles with clean A4 centering and margins.
- **Automated Gate Results**: `validate_erd_layout.py` (PASS, 12/12 = `0`), `verify_erd_suite.py --check-latex` (`WinAnsi=0, Raster=0, MultiPage=0, Watermarks=0, Warnings: 0 | Errors: 0`), `verify_class_suite.py --check-latex` (`Warnings: 0 | Errors: 0`), `verify_usecase_suite.py --check-latex` (`Warnings: 0 | Errors: 0`), and `build_arch_workflow_suite.py --verify` (`WinAnsi=0, Raster=0, MultiPage=0, Watermarks=0, Errors: 0`).
- **Scope Integrity**: `src/` and `database/` untouched.

## Historical REPORT-R3.3 record

# PDF_VISUAL_QA — REPORT-R3.3 (Full 10-Diagram ERD Standardization `ERD-00..DB07` + Compiled Report QA)

Artifact: `docs/report/latex_studio/main.pdf`, SHA-256 `c156e5285aac21199dd038aead00d09239a3d2d11a83576d9be4a2132a476a41`, `8,449,495` bytes, `253` A4 pages (`59` figures in `main.lof`: `53` technical + `6` UI).

### Visual QA Scope (ERD Suite `ERD-00`, `ERD-01`, `ERD-02`, `DB01–DB07`)
1. **Standalone Diagram & Render-Fix Gate (`10/10` Vector PDF & PNG):**
   - Verified pre-fix defect on `ERD-00` / `ERD-02` where `tools/render_staruml_erd.py` applied `transform:scale(...)` before `--print-to-pdf`, producing shrunk top-left diagrams and blank second PDF pages.
   - After separating 1:1 `--print-to-pdf --no-pdf-header-footer` from capped PNG screenshots and embedding `@font-face` `Noto Sans`, `pdfinfo.exe` & `pdffonts.exe` confirmed **`10/10` single-page vector PDFs (`Pages: 1`)** using `NotoSans-Regular` (`Custom` encoding, `WinAnsi=0`, `Raster=0`, `watermarks=0`).
   - Visually inspected `pdftoppm` previews of `ERD-00`, `ERD-01`, `ERD-02`, and `DB01` plus `docs/diagrams/erd/png/DB02–DB07.png`: full edge-to-edge canvas fit, centered table labels (`dominant-baseline="central"`), expanded global title banners completely clear of nodes/edges (`min_non_text_y >= 228`), crisp Vietnamese diacritics, zero clipping.
2. **Compiled Report `main.pdf` Inspection (120 DPI `pdftoppm`):**
   - **Abstract (`TÓM TẮT`, physical pp. `6–7` / printed pp. `iv–v`):** Verified updated `53` technical vector diagrams and `10` synchronized ERD views; clean justification and zero margin overflow.
   - **List of Figures (`DANH MỤC HÌNH`, physical pp. `12–13` / printed pp. `x–xi`):** Verified `Hình A.27–A.35` (`ERD-01`, `ERD-02`, `DB01–DB07`) alongside `Hình 2.18` (`ERD-00`) with exact Vietnamese captions and page numbers; `DB00 Physical Overview` completely eliminated.
   - **Chapter 2 §2.2 (`Chuong2_main.tex`, physical pp. `62–66`, `71–72` / printed pp. `43–47`, `52–53`):** Verified updated 3-level + 7-subsystem prose, `Hình 2.18` (`ERD-00`, full landscape canvas fit on printed p. `47`), and updated `Bảng 2.9` (`tab:tools`) on p. `53`. Note: pre-existing long inline `\texttt{}` strings on untouched lines (e.g. `document_templates.created_by` on p. `44`, `models/gemini-embedding-2` on p. `52`, Sepolia query URL on p. `51`) remain pre-existing non-ERD layout items outside this change scope.
   - **Chapter 4 §4.1 (`Chuong4_main.tex`, physical pp. `85–86` / printed pp. `66–67`):** Verified updated conclusion item 2 (`10` synchronized StarUML & Noto Sans vector ERDs); clean typography.
   - **Appendix A.4 (`Diagram_catalog.tex`, physical pp. `221–230` / printed pp. `202–211`):** Inspected A.4 header page (`p. 202`, referencing `Hình 2.18` + `A.27–A.35`) and compiled landscape pages for `ERD-01` (`p. 203`), `ERD-02` (`p. 204`), `DB01` (`p. 205`), `DB02` (`p. 206`), `DB03` (`p. 207`), `DB04` (`p. 208`), `DB05` (`p. 209`), `DB06` (`p. 210`), `DB07` (`p. 211`). Zero shrink defects, zero page splits, zero clipping. (`ERD-02`'s 545 columns remain intentionally dense at A4 landscape scale while crisp under vector zoom, complemented by readable zoom-in `DB01–DB07` diagrams and Appendix A.5 Dictionary.)

| Physical pages | Printed pages | Content / Diagrams inspected | Final |
| --- | --- | --- | --- |
| `6–7` | `iv–v` | Abstract (`TÓM TẮT`: `53` technical diagrams, `10` synchronized ERDs) | **PASS** |
| `12–13` | `x–xi` | List of Figures tail (`Hình A.14–A.35`) | **PASS** |
| `62, 64–66, 72` | `43, 45–47, 53` | Chapter 2 ERD prose, `Bảng 2.7`, `ERD-00` (`Hình 2.18`), `Bảng 2.9` (`tab:tools`) | **PASS** |
| `85–86` | `66–67` | Chapter 4 Conclusion (`§4.1` item 2 synchronized ERD statement) | **PASS** |
| `221–230` | `202–211` | Appendix A.4 header (`p. 202`) + all 9 compiled ERDs (`ERD-01`, `ERD-02`, `DB01–DB07`, `Hình A.27–A.35`) | **PASS** |

---

## Historical REPORT-R3.2 record

# PDF_VISUAL_QA — REPORT-R3.2 (Full 12-Module Class Diagram Suite `CL00–CL13` + Compiled Report QA)

Artifact: `docs/report/latex_studio/main.pdf`, SHA-256 `5f939dab32edc66a2b5f9dfe0aab1dbc13cf4f1ae3536a0b0814846996e29544`, `7,671,268` bytes, `249` A4 pages (`57` figures in `main.lof`: `51` technical + `6` UI).

### Visual QA Scope (Class Diagrams `CL00–CL13`)
1. **Standalone Vector Diagram Gate (`14/14` PNG/PDF):** All `14` standalone Class diagrams (`CL00–CL13`) were visually inspected at high resolution (`docs/diagrams/class/png/*.png`). Pass 1 caught horizontal/vertical lines crossing top-left `Tầng Miền` / `Tầng Hạ tầng` labels and tight `RegistrationBridge` dual arrowheads on `CL00`; Pass 2 implemented below-row intra-layer hops, automatic edge-free X-placement for every layer header (`edge_through_layer_title=0`), and wider `12 px` dual-port spacing on `CL00`, then re-verified visually across the updated PNGs (`CL00`, `CL01`, `CL02`, `CL06`, `CL07`, `CL09`, `CL12`, `CL13`) as **100% PASS**.
2. **Compiled Report `main.pdf` Inspection (140 DPI `pdftoppm`):** Inspected rendered pages from the compiled 249-page PDF:
   - **List of Figures (`DANH MỤC HÌNH`, physical pages `10–12`):** `Hình 2.17` (`CL00` at p. 43) and `Hình A.14–A.26` (`CL01–CL13` at pp. 187–199) render cleanly with accurate page numbers and zero WinAnsi defects.
   - **Chapter 2 Section 2.2 (physical pages `60–61` / printed pp. `42–43`):** Inspected `CL00` (`Hình 2.17`) plus surrounding 12-module prose; caught and wrapped the long `database/migrations/20261119_01_relational_integrity_and_fk_completion.up.sql` path on p. 43, recompiled, and re-verified pages `60–61` cleanly (**0 margin overflow**).
   - **Appendix A.3 (physical pages `204–217` / printed pp. `186–199`):** Inspected section header (`A.3`), `CL01` (`Hình A.14`), fixed-font `CL08` (`Hình A.21`), and all 5 newly added module diagrams `CL09–CL13` (`Hình A.22–A.26`).

| Physical pages | Printed pages | Content / Diagrams inspected | Final |
| --- | --- | --- | --- |
| `10–12` | `viii–x` | List of Figures (`Hình 2.1–2.17`, `3.1–3.6`, `A.1–A.34`) | **PASS** |
| `60–61` | `42–43` | 12 Bounded Contexts & Legacy B2B narrative + `CL00_Domain` (`Hình 2.17`) + wrapped migration path | **PASS** |
| `204–205` | `186–187` | Appendix A.3 header (`409` decls, `127` elements, `14` diagrams) + `CL01_Identity` (`Hình A.14`) | **PASS** |
| `212–217` | `194–199` | `CL08_Enterprise_B2B` (fixed vector Noto Sans) & all 5 new module diagrams `CL09–CL13` (`Hình A.21–A.26`) | **PASS** |

---

## Historical REPORT-R3.1 record

Artifact: `docs/report/latex_studio/main.pdf`, SHA-256 `9ee3ae37a782873d40ef9f902e9930d599a2df393e36704f206ed1f0c3d21827`, `6,357,233` bytes, `244` A4 pages.

### Visual QA Scope & Two-Pass Verification
1. **Standalone Vector Diagram Gate (`21/21` + `UC-TEST-VN-FONT`):** All `21` standalone Use Case PDFs (`UC-00`, `UC-A01..A06`, `UC-M01..M14`) and the Vietnamese diacritic font-test PDF (`UC-TEST-VN-FONT.pdf`) were visually inspected directly via image/PDF rendering. Verified 100% TrueType Noto Sans vector output (`WinAnsi=False`, `RasterImg=False`), complete Vietnamese diacritics, zero overlaps, zero edge-through-node or edge-through-title collisions, and consistent monochrome academic styling.
2. **Compiled Report `main.pdf` Inspection (140 DPI `pdftoppm`):** Inspected rendered pages directly from the compiled report:
   - **List of Figures (`DANH MỤC HÌNH`, physical pages `10–11`):** All `21` Use Case captions (`Hình 2.1–2.15` and `Hình A.1–A.6`) plus `Hình 2.16`, `3.1–3.6`, `A.7–A.30` render cleanly with accurate page numbers and proper Vietnamese typography.
   - **Chapter 2 Section 2.2 (physical pages `38–58`):** Inspected Actor & RBAC tables (`Bảng 2.1–2.4`), **all 15 embedded Chapter 2 Use Case diagrams (`Hình 2.1–2.15`)**, UML 2.5.1 relation table (`Bảng 2.5`), and 12 key UC summary table (`Bảng 2.6`).
   - **Appendix A.1 (physical pages `88–98`, `192–193`):** Inspected **all 6 embedded supplementary Use Case diagrams (`Hình A.1–A.6`)**, 87-UC master catalog (`Bảng A.1`), sample 14-attribute specification (`Bảng A.2`), 5 non-UC technical/dev classification table (`Bảng A.89`), and 67→87 old-to-new migration table (`Bảng A.90`).
3. **Pass 1 Findings Caught & Resolved on Pass 2:**
   - Pass 1 visual inspection of compiled `main.pdf` caught literal `_{}` artifacts caused by brace-escaping order in `tex_esc()` (`sync_usecase_docs_and_latex.py`), 5 stale FA-85 relation parentheticals (`<<include>>`/`<<extend>>`) and legacy `"Thư ký"` aliases inside spec prose, and an `11.57pt` overfull on `Bảng A.1`.
   - All defects were fixed in `tools/generate_canonical_usecase_model.py` and `tools/sync_usecase_docs_and_latex.py`, the 4-pass TeX Live 2026 build was re-executed (`244` pages), and all 10 affected pages (`11, 38, 44, 52, 57, 58, 88, 93, 98, 192`) were re-rasterized and visually re-verified as **100% PASS** (zero literal braces, zero Vietnamese glyph loss, zero margin overflow, zero clipping).

| Physical pages | Printed pages | Content / Diagrams inspected | Final |
| --- | --- | --- | --- |
| `10–11` | `viii–ix` | List of Figures (`Hình 2.1–2.16`, `3.1–3.6`, `A.1–A.15`) | **PASS** |
| `38–41` | `20–23` | Section 2.2 Actors, RBAC boundary table (`Bảng 2.2`), 14-domain summary & OMG UML 2.5.1 framing | **PASS** |
| `42–55` | `24–37` | All 15 Chapter 2 Use Case diagrams (`Hình 2.1–2.15`: `UC-00`, `UC-A01..A05`, `UC-M03..M05`, `UC-M08..M13`) | **PASS** |
| `56–58` | `38–40` | 14 UML 2.5.1 relations table (`Bảng 2.5`), 12 key UC summary table (`Bảng 2.6`) | **PASS** |
| `88–92` | `70–74` | All 6 Appendix A.1 supplementary Use Case diagrams (`Hình A.1–A.6`: `UC-A06`, `UC-M01..M02`, `UC-M06..M07`, `UC-M14`) | **PASS** |
| `93–98` | `75–80` | 87-UC catalog (`Bảng A.1`) and sample 14-attribute specification (`Bảng A.2`: `UC-ID-01`) | **PASS** |
| `192–193` | `174–175` | 5 non-UC FN classification (`Bảng A.89`) and 67→87 old-to-new mapping (`Bảng A.90`) | **PASS** |

Final disposition: **21/21 Use Case diagrams verified both standalone and inside compiled `main.pdf`; 0 unresolved visual, typographic, geometric, or LaTeX escaping defects.**

---

## Historical REPORT-R2.4 record

Artifact: docs/report/latex_studio/main.pdf, SHA-256 D91A3287073074758B6F8A34FA6498784E3D5B9A4CC2621EC26C6CF180F887E2, 4,395,563 bytes, 174 A4 pages.

All 174 physical pages of this exact PDF were rasterized at 100 dpi and inspected in 44 contact sheets. Pixel-hash comparison against the previously inspected render identified exactly nine changed pages: page 42 and pages 97--103 and 113. Those pages were also rendered at 150 dpi and inspected separately. Text, tables, captions, page numbers, diagrams, and page boundaries were checked for clipping, overlap, unreadable scaling, and unintended blank pages.

| Physical pages | Content | Result |
| --- | --- | --- |
| 1--13 | Covers, signatures, declaration, acknowledgements, abstract, contents, glossary, figure list, table list | PASS |
| 14--20 | Introduction and Chapter 1 | PASS |
| 21--48 | Chapter 2, 19 use-case views, architecture, analysis tables | PASS; architecture bounding box corrected and rechecked |
| 49--58 | Chapter 3 results and discussion | PASS |
| 59--60 | Chapter 4 conclusions and recommendations | PASS |
| 61--62 | 17 references | PASS |
| 63--96 | Appendix: 43 full use-case specifications, traceability matrix, 24 compact use cases | PASS; table numbering A.1--A.45 |
| 97--122 | Seven workflows, nine class/component diagrams, eight ERD views | PASS |
| 123--174 | Data dictionary for 53 physical tables | PASS; table numbering A.46--A.98 |

Final disposition: 174/174 pages reviewed, 50/50 included figures present, no visual clipping or overlap, no unresolved visual defect. Some overview diagrams intentionally summarize dense structures; detailed views and the field dictionary provide readable detail.

## Historical REPORT-R2.3 record


Artifact: `docs/report/latex_studio/main.pdf`, SHA-256 `FDF3A866B5D4E414A229D699E9B950B561CEFBD9A4E776AD004B25A5989022B6`, 4,418,182 bytes, 104 A4 pages.

All 104 pages of this exact PDF were rasterized at 55 dpi into seven 4-by-4 contact sheets and inspected. Diagram/table detail had already been inspected at 120 dpi for the same vector assets; R2.3 did not alter those exports. Text extraction was separately scanned for forbidden front-matter/claim strings.

| Physical page(s) | Printed page(s) | Content / diagram IDs | Reviewed | Issue found | Fix / disposition | Final |
| --- | --- | --- | --- | --- | --- | --- |
| 1--6 | covers; i--iv | Covers, approval, declaration, acknowledgement, abstract | Yes | R2.1 retained fake council names, instructions and conflicting project/adviser titles | Removed fake names/instructions; used blank administrative signature/date fields; omitted unverified adviser degree | PASS |
| 7--10 | v--viii | Contents, figure list, table list | Yes | Previous chapter headings did not match template | Rebuilt TOC with exact mandatory chapter/section hierarchy | PASS |
| 11--13 | 1--3 | Lời mở đầu; Chapter 1 | Yes | Research/audit emphasis displaced graduation-project narrative | Rewritten around problem, related work and Smart-Thesis solution model | PASS |
| 14--38 | 4--28 | Chapter 2; UC00, UC-A01--A05, UC-M01--M13; ARCH_CURRENT and two research-state architectures | Yes | None in final | Use cases/design placed under 2.2; data/tools/evidence boundaries under 2.3 | PASS |
| 39--43 | 29--33 | Chapter transitions, Chapter 3 and Chapter 4 | Yes | None in final | Current product/results separated from limitations/proposed work | PASS |
| 44 | 34 | Tài liệu tham khảo | Yes | None; URLs and citations legible | Reference metadata/claim audit completed | PASS |
| 45--77 | 35--67 | Appendix registry and 43 Level-A use-case specifications | Yes | 26 `Infinite glue shrinkage` warnings across longtable page splits; no visual clipping/overlap | Reviewed as benign pagination warnings; retained in build record | PASS |
| 78--85 | 68--75 | Workflow introduction and WF01--WF07 | Yes | None | All figures have caption, label and report reference | PASS |
| 86--95 | 76--85 | Class introduction and CL00--CL08 | Yes | None | CL08 remains an explicit readable legacy-active implementation map | PASS |
| 96--104 | 86--94 | ERD introduction and DB00--DB07 | Yes | None | DB00 is overview; DB01--DB07 provide readable physical detail | PASS |

Final checks: **104/104 pages reviewed; 46/46 included figure labels referenced; 0 unresolved visual issues; 0 forbidden extracted-text matches**. The five labels in the unused historical root file `latex_studio/PhuLuc_main.tex` are outside the `main.tex` include tree and do not create PDF figures or compiled orphan labels.

## REPORT-R2.5 visual QA

Artifact: docs/report/latex_studio/main.pdf, SHA-256 AD18F0F38C3A5F42B3D89004FFF427021325476786487F0F6E03BECE5E267A2B, 4,010,806 bytes, 180 pages.

The table of contents/list pages and every page changed by actor normalization were rendered and inspected at 120–150 dpi: physical pages 9–11, 22–24, 32, 34–35, 40–43, 45, 70, 83, 88–89, 99, 101 and 107–108. The permission table repeats its header correctly; actor diagrams contain distinct Secretary/Admin/IT Administrator/Dean nodes; the grading diagram distinguishes council Secretary from runtime secretary; both workflows are readable. No clipping, overlap or missing Vietnamese glyph was found in this changed-page set.

PlantUML direct PDF export showed missing Vietnamese glyph marks. The same diagrams were regenerated at scale 1.5 and embedded as PNG; PDF/SVG/PNG exports remain available beside their sources.
