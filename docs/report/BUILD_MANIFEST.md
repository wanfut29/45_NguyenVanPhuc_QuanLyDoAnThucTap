# BUILD_MANIFEST — REPORT-R4.4 (Final Polish: Static Liberation Sans Diagrams, TeX Gyre Termes + NewTXMath, Clean Academic Prose & Unified Light-Mode Screenshots)

## Current artifact (REPORT-R4.4)

This section supersedes the historical R3.6, R3.5, R3.4, R3.3, R3.2, R3.1, R3.0, R2.4, and R2.3 records retained below.

- **Compiled thesis PDF**: `docs/report/latex_studio/main.pdf` & `docs/report/KTPM2311006_NguyenVanPhuc_BaoCao_MoRong_DoAnTinChi.pdf`
  - **Pages**: `362` (A4, `0` sparse/blank pages verified via `Smalot\PdfParser`)
  - **Bytes**: `9,822,812`
  - **SHA-256**: `53dafe548ab1a5ff81f55df851ec0793b8a7f8d0e3deafcf8280c21680014968`
  - **Entries**: `225` ToC lines (`main.toc`), `100` figures (`main.lof`), `182` tables (`main.lot`), `46/46` Biber citekeys (`0` warnings/errors)
  - **Compiler & TeX logs**: Clean 4-pass Windows TeX Live 2026 (`pdflatex.exe` -> `biber.exe` -> `pdflatex.exe` -> `pdflatex.exe`), **`ERRORS=0 | UNDEF_REFS=0 | MISSING_CHARS=0 | BIBER_WARN_ERR=0 | OVERFULL=0`** (`total=29.11s`).
- **Key R4.4 Verification & Revision Scope**:
  - **Static Font Diagram Rebuild (`53` PDFs in `images/r21/`)**: Replaced variable `NotoSans-Regular.ttf` with static `LiberationSans-{Regular,Bold,Italic,BoldItalic}.ttf` across Use Case (`21`), Workflow (`7`), Class (`14`), ERD (`10`), and Architecture (`1`) generators — eliminating all doubled Vietnamese vowel glyphs (`0` hits across `362` pages). Fixed `thesis_milestones.phase_name` (`ENUM` -> `VARCHAR(100)`) and rebuilt `ERD-02_Full_Physical_Model` as a compact legible 9×7 subsystem layout (`98` obstacle-free FK routes).
  - **Typography, Layout & BibLaTeX (`main.tex`, `ref.bib`, Front Matter, Ch. 1–2)**: Switched to `tgtermes` + `newtxmath` + `[T1,T5]{fontenc}` with T5→T1 European diacritic composites (`Schütze`, `Turkanović`, `Hölbl`, `Košič`, `Heričko`, `Kamišalić`), double-braced corporate authors (`{{European Commission}}`), zero-padded `dd/mm/yyyy` `urldate`, `\Urlmuskip=0mu` clickable DOI/arXiv URLs, widened ToC/LoF/LoT page number boxes (`\cftsetpnumwidth{3.0em}`, `\cftsetrmarg{3.8em}`), silent plain/chapter headers on `LỜI MỞ ĐẦU`, fixed `$l$`/`$\pi_i$`/`$\Delta_i$` math symbols, fixed inline TikZ `Hình 2.7` & `Hình 2.22` (`DB08`), consolidated `ERD-00/DB02/DB04/DB05` into a contiguous landscape block (`0` blank portrait pages), and added consolidated Environment Table `tab:ch2-env-summary`.
  - **Academic Prose Polish & Live Light-Mode Screenshots (Ch. 3–4 & Appendices)**: Removed internal QA ticket tags, `Design System v3`, `5 gói nén`, raw operational file/DB/script clutter, and informal terminology; standardized cryptographic/academic Vietnamese terms (`ẩn danh hóa bằng HMAC-SHA-256`, `dự phòng tất định`); fixed seed chronology (`#L-00060`: `25/06/2026` -> `02/07/2026`), cleaned truncated topic titles while preserving Sepolia Batch `#105`/`#106` `snapshot_hash` integrity (`TAMPERED=0`), and recaptured crisp `1440px` Light-Mode UI screenshots including unified `h3_17_blockchain_admin_batch.png`.
  - **Codebase & Regression Verification (`st-twin-web-20261102`)**: Refactored `ProfileMerkleSnapshotService` to clean port/adapter boundary (`SUITE-22` `15/15`, `SUITE-25` `11/11`), enforced anti-fake-zero guards in `src/student/dashboard.php`, fixed CSS word-spacing in `src/index.php` & `src/enterprise/talent-hunter.php`, and passed **`php /var/www/src/tests/run_all.php`**: **`MANDATORY 39/39 PASS, OPTIONAL 16/16 PASS, TOTAL 55/55 PASS (exit 0)`**.

## Historical REPORT-R3.6 record

# BUILD_MANIFEST — REPORT-R3.6 (Chapter 2 Design Restructure, Chapter 3/4 Evidence Rewrite & Live Twin UI Screenshots)

## Current artifact (REPORT-R3.6)

This section supersedes the historical R3.5, R3.4, R3.3, R3.2, R3.1, R3.0, R2.4, and R2.3 records retained below.

- **Compiled thesis PDF**: `docs/report/latex_studio/main.pdf`
  - **Pages**: `264` (A4)
  - **Bytes**: `11,340,675`
  - **SHA-256**: `dd9b82bc3d59a620722e2d5fb889c9104cd7f7d6df0798e6400c46c82d32e94e`
  - **Figures (`main.lof`)**: `61` total (`21` Use Case + `7` Appendix A.2 Workflow + `14` Class + `10` ERD = `52` technical Noto Sans Vector diagrams, plus `9` refreshed Playwright runtime UI screenshots `images/r24/*.png`; `ARCH_CURRENT.pdf` removed from Chapter 2 per UC/Class/ERD-only design scope).
  - **Compiler & TeX logs**: 4-pass Windows TeX Live 2026 (`pdflatex.exe` -> `biber.exe` -> `pdflatex.exe` -> `biber.exe` -> `pdflatex.exe` -> `pdflatex.exe`), `0` LaTeX errors, `0` undefined references/citations, `0` `Overfull \hbox > 10pt` across all edited chapter/front-matter files.
- **Restructure & Runtime UI Refresh Scope (Strictly Preserving 4-Chapter CTUT Template)**:
  - **Chapter 2 (`Chapter_2/Chuong2_main.tex` & `UseCases/Actors_requirements.tex`)**: Kept `2.1`, restructured `2.2` into `2.2.1`–`2.2.10` (`tab:functions`, `tab:actors`, `tab:admin-role-boundary`, `tab:nfr`, `UseCase_model`, `CL00` + `CL01..CL13`, `ERD-00` + `ERD-01/02/DB01..DB07` + physical vs logical FKs, atomic outline receipt & `NEUTRAL_DRAFT_V1`, BM25/Gemini/E5/Qdrant/`AI03`, post-fact RFC 8785/Ed25519/TSA/Merkle/Sepolia/Portable Proof V1, `tab:design-traceability`), and trimmed `2.3` (`DATA-0`/`DATA-R` & `tab:tools`).
  - **Chapter 3 (`Chapter_3/Chuong3_main.tex`)**: Rewrote cleanly into `3.1`–`3.6` with 9 freshly captured runtime UI screenshots from live `st-twin-web-20261102` / `st-twin-db-20261102` (`login.png`, `registration.png`, `progress.png`, `defense.png`, `enterprise.png`, `reporting.png`, `eprofile.png`, `certificate_qr.png` with offline 480x480 `SimpleQR`, and `verify_proof.png` with WebCrypto SHA-256 `[PASS]`), AI/allocation benchmarks with `DATA-R = 0/0/0/0`, Sepolia `0xCE95...3981` + Ganache + Merkle/Tamper benchmarks `tab:gas`, 5-tier fulfillment matrix `tab:goals`, strictly separated 5-unit test reporting `tab:tests` excluding `Smart-Thesis Diagram Assistant`, contributions & limitations.
  - **Chapter 4 & Front Matter (`Chapter_4/Chuong4_main.tex`, `LoiMoDau/LoiMoDau_main.tex`, `Chapter_0/6_TomTat.tex`)**: Synthesized conclusions & 6-step roadmap `tab:recommendations`; synced outline & 52-diagram count.
  - **Evidence & Audit Reports (`reports/chapter-3-4-rewrite/`)**: `CHAPTER-3-ANALYSIS.md`, `CHAPTER-4-RESULTS.md`, `CLAIM-EVIDENCE-MATRIX.csv`, `CHAPTER-3-4-REVIEW.md`, `SOURCE-VERIFICATION.md`.
- **Validation Gates**: `validate_erd_layout.py` (`PASS`, 12/12 = `0`), `verify_erd_suite.py --check-latex` (`0` err/`0` warn), `verify_class_suite.py --check-latex` (`0` err/`0` warn), and `verify_usecase_suite.py --check-latex` (`0` err/`0` warn).

## Historical REPORT-R3.5 / prior record

# BUILD_MANIFEST — REPORT-R3.5 (NotebookLM Knowledge-Based Theoretical Foundation Rewrite & Conflict Reconciliation)

## Current artifact (REPORT-R3.5)

This section supersedes the historical R3.4, R3.3, R3.2, R3.1, R3.0, R2.4, and R2.3 records retained below.

- **Compiled thesis PDF**: `docs/report/latex_studio/main.pdf`
  - **Pages**: `261` (A4, `595.276 x 841.89 pts`)
  - **Bytes**: `9,782,442`
  - **SHA-256**: `fc5f4f052456b3f77e7b1938a6e1ffee71f2e766bb5d94f99fd2624636f95e37`
  - **Cover & Council Header Label**: Updated `ĐỒ ÁN TỐT NGHIỆP ĐẠI HỌC` $\to$ `ĐỒ ÁN 3` in `Chapter_0/1_2_TrangBia.tex` and `Chapter_0/3_XacNhanHoiDong.tex`.
  - **Bibliography (`Biber 2.22`)**: `43/43` citekeys resolved (added 14 verified entries to `docs/report/latex_studio/ref.bib`: `schleimer2003winnowing`, `brown2020gpt3`, `josefsson2017eddsa`, `grech2017blockchain`, `turban2011dss`, `aggarwal2016recommender`, `wang2024multilinguale5`, `merkle1988digital`, `alammary2019`, `nakamoto2008bitcoin`, `google2026gemini_emb`, `qdrant2026hybrid`, `google2026ortools`, `nd13_2023`).
  - **Compiler & TeX logs**: Clean-aux TeX Live 2026 build (`pdflatex.exe` + `biber.exe`), `0` fatal errors, `0` undefined references/citations, `0` `Label(s) may have changed` / rerun warnings, `0` missing characters (`1` pre-existing `No driver for 'legislation'` on `eu2016gdpr` and `1` pre-existing `pdfTeX warning` on `table.4.1`).
- **Theoretical Rewrite & Consistency Changes (`REPORT-R3.5`)**:
  - **Chapter 1 Rewrite (`docs/report/latex_studio/Chapter_1/Chuong1_main.tex`)**: Restructured across CTUT sections `1.1` (`1.1.1`–`1.1.3`) and `1.2` (`1.2.1`–`1.2.5`) covering Knowledge Groups A–E grounded in NotebookLM (`ST-01`..`ST-08`), `SOURCE-REGISTRY.csv`, `EVIDENCE-REGISTRY.jsonl`, and verified `src/` code, with strict separation of literature theory vs. implemented system (`E1/E2/E3`) vs. proposed protocols (`DATA-R = 0/0/0/0`).
  - **Conflict Resolutions & Section 15 Sync (`Chapter_0/`, `LoiMoDau/`, `Chuong2_main.tex`, `Chuong3_main.tex`, `Chuong4_main.tex`, `main.tex`)**: Synchronized cover/council title (`CONF-01`), live Sepolia receipt `0xCE95...3981` / $N=3$ / `572,127` gas alongside `tools/trust/chain-runner.php` fallback `0xEBb9...88Da` (`CONF-02`, `CONF-04`), CTUT Reg `369` vs `339` parameterization note (`CONF-05`), transparent `run_all.php` disclosure (`33/39` mandatory PASS + 6 FAIL alongside `13/13` targeted PASS, `CONF-07`), `QDRANT_E2` P50 `1.811 ms` / P95 `2.398 ms` (`CONF-08`), `LocalEmbeddingAdapter` `intfloat/multilingual-e5-small` (`CONF-09`), and `87` UC reconciliation (`CONF-11`).
  - **Traceability Deliverables (`reports/theory-rewrite/`)**: `THEORY-SOURCE-AUDIT.md`, `THEORY-OUTLINE.md`, `CLAIM-EVIDENCE-MATRIX.csv`, `THEORY-REWRITE-REPORT.md`, `THEORY-REVIEW-REPORT.md`.

## Historical REPORT-R3.4 record

# BUILD_MANIFEST — REPORT-R3.4 (Vietnamese Diagram Naming Standardization & Arch/WF Noto Sans Vector Upgrade)

## Current artifact (REPORT-R3.4)

This section supersedes the historical R3.3, R3.2, R3.1, R3.0, R2.4, and R2.3 records retained below.

- **Compiled thesis PDF**: `docs/report/latex_studio/main.pdf`
  - **Pages**: `253` (A4, `595.276 x 841.89 pts`)
  - **Bytes**: `9,763,803`
  - **SHA-256**: `8463b9142323ba43e6559a0e372e22c5c4448c077a73c75c2b0342dd9b213391`
  - **Figures (`main.lof`)**: `59` total (`1` Architecture + `21` Use Case + `7` Workflow + `14` Class + `10` ERD = `53` technical pure Vietnamese Noto Sans Vector diagrams, plus `6` UI screenshots).
  - **Diagram manifest (`docs/report/DIAGRAM_MANIFEST.md`)**: `Canonical diagram count: **55** (3 architecture + **21 use case** + 7 workflow + **14 class** + **10 ERD**).` (`61` lines; counts both `| DB` and `| ERD-` rows).
  - **Compiler & TeX logs**: 4-pass TeX Live 2026 (`pdflatex.exe` -> `biber.exe` -> `pdflatex.exe` -> `pdflatex.exe`), `0` fatal errors, `0` undefined references/citations, `0` multiply-defined labels, `0` missing characters, `0` `pdfTeX warning` on all `53` embedded technical diagrams (1 pre-existing `destination with the same identifier (name{table.4.1})` warning).
- **Standardization & Generator Changes**:
  - **Use Case Suite (`21` diagrams `UC-00..UC-M14`)**: `tools/generate_canonical_usecase_model.py` & `tools/sync_usecase_docs_and_latex.py` updated to pure academic Vietnamese titles/captions without technical role slugs or duplicate prefixes; regenerated JSON, SVG/PDF/PNG/PUML, `.mdj`, and `UseCase_*.tex`.
  - **Class Suite (`14` diagrams `CL00..CL13`)**: `tools/generate_canonical_class_model.py` updated to pure academic Vietnamese titles/captions and `CL00` tier/box names; regenerated JSON, SVG/PDF/PNG/PUML, and `.mdj`.
  - **ERD Suite (`10` diagrams `ERD-00..02`, `DB01..DB07`)**: `tools/generate_staruml_erd.py`, `tools/validate_erd_layout.py`, and in-place patched `SmartThesis_Final_ERD.mdj` & `ERD.mdj` (`ERDDiagram.name` and `UMLTextView.text` only, zero coordinate mutations); re-rendered via `tools/render_staruml_erd.py` (`WinAnsi=0, Raster=0, MultiPage=0, Watermarks=0`).
  - **Architecture & Workflow Vector Upgrade (`8` diagrams `ARCH_CURRENT`, `WF01..WF07`)**: Replaced legacy OpenPDF 3.0.5 WinAnsi English exports with monochrome **Noto Sans Vector** SVG/PDF/PNG + PUML mirrors via `tools/build_arch_workflow_suite.py` (`ARCH_CURRENT` `187,976 B` with updated `57 bảng cơ sở, 545 cột, 100 khóa ngoại`; `WF01_Academic_Setup` `206,153 B`; `WF02_Topic_Lifecycle` `208,462 B`; `WF03_Registration_Allocation` `218,765 B`; `WF04_Progress_Submission` `202,528 B`; `WF05_Defense_Scheduling` `210,113 B`; `WF06_Evaluation_Appeal` `206,512 B`; `WF07_Enterprise_Internship` `211,624 B`), plus Vietnamese `title` updates in `ARCH_INTELLIGENCE_RESEARCH.puml` & `ARCH_TRUST_RESEARCH.puml`.
  - **LaTeX Captions & Section Titles**: Updated `docs/report/latex_studio/Chapter_2/Chuong2_main.tex` (`fig:arch-current`, `fig:cl00-domain`, `fig:erd00-conceptual`) and `docs/report/latex_studio/ReportR21/Diagram_catalog.tex` (Mục A.2 `WF01..WF07`, Mục A.3 `CL01..CL13`, Mục A.4 `ERD-01, ERD-02, DB01..DB07`).
- **Validation Gates**: `validate_erd_layout.py` (12/12 = `0`), `verify_erd_suite.py --check-latex`, `verify_class_suite.py --check-latex`, `verify_usecase_suite.py --check-latex`, and `build_arch_workflow_suite.py --verify` -> `EXIT 0`.

## Historical REPORT-R3.3 record

# BUILD_MANIFEST — REPORT-R3.3 (Full 10-Diagram Multi-Level ERD Standardization `ERD-00..DB07` + Class & Use Case Suites)

## Artifact (REPORT-R3.3)

This section retains the superseded R3.3 build record; historical R3.2, R3.1, R3.0, R2.4, and R2.3 records remain below.

| Field | Verified value |
| --- | --- |
| Source baseline | `final` (zero modifications to `src/` or `database/` schema) |
| Controlled source | `docs/report/latex_studio/main.tex` |
| Single Sources of Truth | `docs/architecture/uml/current/SmartThesis_Final_ERD.mdj` (`database/schema_canon_v3.sql`: 57 tables, 545 cols, 100 FKs / 98 links), `docs/diagrams/class/model/class_model.json` (12/12 `src/modules/` + B2B Legacy, 14 diagrams, 127 elements), & `docs/diagrams/usecase/model/usecase_model.json` (87 UCs, 21 diagrams) |
| Output | `docs/report/latex_studio/main.pdf` |
| Update date | `2026-11-21` |
| Engine | TeX Live 2026 pdfTeX (`pdflatex.exe` + `biber.exe`, 4-pass clean build) |
| Safe flags | `-interaction=nonstopmode -halt-on-error` |
| Page geometry / count | A4 / `253` pages |
| File size | `8,449,495` bytes |
| SHA-256 | `c156e5285aac21199dd038aead00d09239a3d2d11a83576d9be4a2132a476a41` |
| LaTeX log audit | `0` fatal errors, `0` undefined references, `0` undefined citations, `0` multiply-defined labels, `0` missing characters |
| Figures | **59 total** in `main.lof`: `53` technical diagrams (`1` architecture + `21` UC + `7` workflows + `14` OMG UML 2.5.1 monochrome Noto Sans vector Class PDFs `CL00–CL13` + **`10` Noto Sans vector ERDs `ERD-00`, `ERD-01`, `ERD-02`, `DB01–DB07`**) and `6` interface figures (`DIAGRAM_MANIFEST.md` = `55` including `2` research-state arch views) |
| ERD standardization & fixes (`Priority 2`) | Eliminated `DB00_Physical_Overview.pdf` abstraction mismatch; separated HTML wrappers in `tools/render_staruml_erd.py` so `--print-to-pdf` uses unscaled 1:1 SVG with `--no-pdf-header-footer` (eliminating top-left CSS shrink & blank 2nd PDF pages on `ERD-00..02`); embedded `@font-face` `NotoSans-Regular`/`NotoSans-Italic` (`WinAnsi=False`, `Raster=False`, `watermarks=0`); placed `ERD-00` (`Hình 2.18`) in Chapter 2 §2.2 and `ERD-01`, `ERD-02`, `DB01–DB07` (`Hình A.27–A.35`) in Appendix A.4 with unified Vietnamese captions |
| Automated ERD QA | `python3 tools/validate_erd_layout.py` → **`OVERALL HARD-METRIC GATE: PASS`** (12/12 hard geometric metrics = `0`); `python3 tools/verify_erd_suite.py --check-latex` → **EXIT 0** (`WinAnsi=0`, `Raster=0`, `MultiPage=0`, `Watermarks=0`, `Warnings=0`, `Errors=0`) |
| Automated Class QA | `python3 tools/verify_class_suite.py --check-latex` → **EXIT 0** (`Warnings=0`, `Errors=0`) |
| Automated Use Case QA | `python3 tools/verify_usecase_suite.py --check-latex` → **EXIT 0** (`Warnings=0`, `Errors=0`) |
| Multi-format sync (ERD) | `SmartThesis_Final_ERD.mdj` == `ERD.mdj` (`a32aba1b...`) + `database/schema_canon_v3.sql` + `10` SVG + `10` PNG + `10` Vector PDF (`docs/diagrams/erd/pdf/` == `docs/report/latex_studio/images/r21/erd/`, obsolete `DB00_Physical_Overview.pdf` removed) |

---

## Historical REPORT-R3.2 record

# BUILD_MANIFEST — REPORT-R3.2 (Full 12-Module Class Diagram Suite `CL00–CL13` + Use Case Redesign)

This section supersedes the historical R3.1, R3.0, R2.4, and R2.3 records retained below.

| Field | Verified value |
| --- | --- |
| Source baseline | `final` (zero modifications to `src/` or `database/` schema) |
| Controlled source | `docs/report/latex_studio/main.tex` |
| Single Sources of Truth | `docs/diagrams/usecase/model/usecase_model.json` (87 UCs, 21 diagrams) & `docs/diagrams/class/model/class_model.json` (12/12 `src/modules/` + B2B Legacy, 14 diagrams, 127 verified elements) |
| Output | `docs/report/latex_studio/main.pdf` |
| Update date | `2026-11-20` |
| Engine | TeX Live 2026 pdfTeX (`pdflatex.exe` + `biber.exe`, 4-pass clean build) |
| Safe flags | `-interaction=nonstopmode -halt-on-error` |
| Page geometry / count | A4 / `249` pages |
| File size | `7,671,268` bytes |
| SHA-256 | `5f939dab32edc66a2b5f9dfe0aab1dbc13cf4f1ae3536a0b0814846996e29544` |
| LaTeX log audit | `0` fatal errors, `0` undefined references, `0` undefined citations, `0` multiply-defined labels, `0` missing characters, `0` `CL08` WinAnsi warnings |
| Figures | **57 total**: `51` technical diagrams (`1` architecture + `21` UC + `7` workflows + **`14` OMG UML 2.5.1 monochrome Noto Sans vector Class PDFs `CL00–CL13`** + `8` vector ERDs) and `6` interface figures |
| Use cases | **87 canonical Use Cases** (`85` business + `2` included-only `UC-DDS-01`, `UC-TRU-01`), **87/87 unique 14-attribute specifications**, **16 canonical actors**, **14 UML 2.5.1 relations**, **97/97 FN coverage** |
| Class architecture coverage | **12/12 real `src/modules/` Bounded Contexts** (`409` PHP class/interface/enum declarations) + **`8` B2B legacy classes** in `src/controllers/` & `src/services/` (`127` verified unique elements drawn across `14` vector diagrams `CL00–CL13`, zero invented `EnterpriseBridge`, fixed `CL08` WinAnsi font defect) |
| Automated Class QA | `python3 tools/verify_class_suite.py --check-latex` → **EXIT 0**: `node_overlaps=0`, `edge_through_unrelated_node=0`, `edge_through_title=0`, `edge_through_layer_title=0`, `label_node_overlaps=0`, `out_of_bounds=0`, `winansi_pdfs=0`, `raster_pdfs=0`, `footer_watermarks=0`, `Warnings=0`, `Errors=0` |
| Automated Use Case QA | `python3 tools/verify_usecase_suite.py --check-latex` → **EXIT 0**: `node_overlaps=0`, `actor_overlaps=0`, `edge_through_unrelated_node=0`, `edge_through_title=0`, `edge_through_unrelated_actor=0`, `label_node_overlaps=0`, `winansi_pdfs=0`, `raster_pdfs=0`, `Warnings=0`, `Errors=0` |
| Multi-format sync (Class) | `_style.puml` + `14` `.puml` (`docs/diagrams/class/`) + `2` StarUML models (`SmartThesis_Final_Classes.mdj`, `Classes.mdj`, `274,205` B) + `14` SVG + `14` Vector PDF + `14` PNG |
| Multi-format sync (Use Case) | `_style.puml` + `21` `.puml` + `2` StarUML models (`SmartThesis_Final_UseCases.mdj`, `UseCases.mdj`) + `21` SVG + `21` Vector PDF + `21` PNG + `UC-TEST-VN-FONT` |
| Template boundary | `ĐATN__Template_Overleaf.pdf` confirmed in NotebookLM `st08`; mandatory 4-chapter thesis hierarchy and preamble in `docs/report/latex_studio/main.tex` preserved |

---

## Historical REPORT-R3.1 record

This section supersedes the historical R3.0, R2.4, and R2.3 records retained below.

| Field | Verified value |
| --- | --- |
| Source baseline | `final` (zero modifications to `src/` or `database/` schema) |
| Controlled source | `docs/report/latex_studio/main.tex` |
| Single Source of Truth (Use Cases) | `docs/diagrams/usecase/model/usecase_model.json` (generated by `tools/generate_canonical_usecase_model.py`, rendered by `tools/build_usecase_suite.py`, synced by `tools/sync_usecase_docs_and_latex.py`, verified by `tools/verify_usecase_suite.py`) |
| Output | `docs/report/latex_studio/main.pdf` |
| Update date | `2026-11-20` |
| Engine | TeX Live 2026 pdfTeX (`pdflatex.exe` + `biber.exe`, 4-pass clean build) |
| Safe flags | `-interaction=nonstopmode -halt-on-error` |
| Page geometry / count | A4 / `244` pages |
| File size | `6,357,233` bytes |
| SHA-256 | `9ee3ae37a782873d40ef9f902e9930d599a2df393e36704f206ed1f0c3d21827` |
| LaTeX log audit | `0` fatal errors, `0` undefined references, `0` undefined citations, `0` multiply-defined labels, `0` missing characters |
| Figures | **52 total**: `46` technical diagrams (`1` architecture + `21` OMG UML 2.5.1 monochrome Noto Sans vector Use Case PDFs + `7` workflows + `9` class maps + `8` vector ERDs) and `6` interface figures |
| Use cases | **87 canonical Use Cases** (`85` business + `2` included-only `UC-DDS-01`, `UC-TRU-01`), **87/87 unique 14-attribute specifications** (`0` boilerplate), **16 canonical actors** (`0` internal pseudo-actors), **14 UML 2.5.1 relations** (`5` `<<include>>`, `8` `<<extend>>`, `1` `Generalization`), **97/97 FN coverage** (`92` mapped + `5` explicitly classified non-UC infrastructure/UI/dev FNs) |
| Automated Use Case QA | `python3 tools/verify_usecase_suite.py --check-latex` → **EXIT 0**: `node_overlaps=0`, `actor_overlaps=0`, `edge_through_unrelated_node=0`, `edge_through_title=0`, `edge_through_unrelated_actor=0`, `label_node_overlaps=0`, `winansi_pdfs=0`, `raster_pdfs=0`, `Warnings=0`, `Errors=0` |
| Multi-format sync | `21` PlantUML (`.puml` + `_style.puml`) + `2` synchronized StarUML models (`SmartThesis_Final_UseCases.mdj`, `UseCases.mdj`) + `21` Vector SVGs + `21` Vector PDFs + `21` QA PNGs + font test gate `UC-TEST-VN-FONT` |
| Audit defects | **18/18 defects (`DEF-SEM-01`..`DEF-CON-01`) RESOLVED (Verified)** in `docs/report/usecase-redesign/01-BEFORE-AUDIT-DEFECT-REGISTER.md`; NotebookLM cross-checked against `ST-01` (QĐ `339/QĐ-ĐHKTCN`) & `ST-03` |
| Template boundary | `ĐATN__Template_Overleaf.pdf` remains absent on disk; mandatory 4-chapter thesis hierarchy and preamble in `docs/report/latex_studio/main.tex` preserved |

---

## Historical REPORT-R3.0 record

This section supersedes the historical R2.4 and R2.3 records retained below.

| Field | Verified value |
| --- | --- |
| Source baseline | `final` at `10a92ee58d1cd55d5318456cb91d4fa12d54383b` |
| Controlled source | `docs/report/latex_studio/main.tex` |
| Official operator entrypoint | `D:\Documents\NGHIÊN CỨU\ĐATN__Template_LaTexStudio\main.tex` |
| Output | `docs/report/latex_studio/main.pdf` |
| Update date | `2026-11-19` |
| Engine | TeX Live 2026 pdfTeX 3.141592653-2.6-1.40.29 (`C:\texlive\2026\bin\windows\pdflatex.exe`); `biber.exe` |
| Safe flags | `-interaction=nonstopmode -halt-on-error` |
| Page geometry / count | A4 / 171 pages |
| File size | 3,658,841 bytes |
| SHA-256 | `43B3FB0D5611BD1596B053C4AFEE2CBB899B053248CC863E1EC817E83413FD78` |
| Structure | Front matter, exact introduction headings, Chapters 1--4, references, appendix (`UseCase_specs`, `UseCase_compact`, `Diagram_catalog`, `Database_dictionary`) |
| Citations | 17 cited primary or official sources; 0 missing citations |
| Figures | 50 total: 44 technical diagrams (including 8 obstacle-routed vector ERD PDFs `DB00..DB07`) and 6 interface figures |
| Use cases | 67 total: 43 full specifications and 24 compact rows |
| Endpoint inventory | 205 unique method-and-route rows (191 mapped to UCs or justified boundaries); source existence checked |
| Canonical physical schema | **57 tables, 545 columns, and 100 physical `FOREIGN KEY` constraints** (98 unique entity relationships, 0 isolated tables, 100% `utf8mb4_unicode_ci`) from `database/schema_canon_v3.sql` (`SHA-256: B65CC65032D0098B3FDDB80802EA25997B3A9868CE109273BD170016BC38FD24`) |
| StarUML ERD verification | 10 diagrams (`ERD-00`, `ERD-01`, `ERD-02`, `DB01`..`DB07`) in `docs/architecture/uml/current/SmartThesis_Final_ERD.mdj` (`ERD.mdj`); all 12 hard geometric layout metrics = `0` (`OVERALL HARD-METRIC GATE: PASS`) |
| Automated test suites | **13/13 container test suites PASS** (`MC-1 30/30`, `P1-XSS 42/42`, `UX-0 7/7`, `P0-Sec 20/20`, `P1-CSRF 36/36`, `P1-Sec 24/24`, `Sec-Int 5/5`, `TR03 12/12`, `M9.2 6/6`, `M9.1 5/5`, `TR04 9/9`, `E-Profile 38/38`, `UI01 3/3`) |
| Trust & Blockchain verification | Ganache local EVM (chain 1337, `115,898` gas per batch) + **Ethereum Sepolia testnet** (chain 11155111, contract `0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`) + **Portable Proof V1** (`SmartThesis-Portable-Proof-V1`) with client-side WebCrypto `SHA-256` verification and offline QR (`SimpleQR::getBase64`) |
| Audit findings | **25/25 findings (`R01`--`R25`) CLOSED** (`0` blocked) |

## Historical REPORT-R2.4 record

| Field | Verified value |
| --- | --- |
| Source baseline | master at 42af61bae40c1c4417ed38a943eec6ba9168e3bc |
| Controlled source | docs/report/latex_studio/main.tex |
| Official operator entrypoint | D:\Documents\NGHIÊN CỨU\ĐATN__Template_LaTexStudio\main.tex |
| Output | docs/report/latex_studio/main.pdf |
| Build date | 2026-09-15 |
| Engine | MiKTeX pdfLaTeX 25.4; biber 2.21 |
| Safe flags | installer disabled; shell escape disabled; nonstop mode; halt on error |
| Page geometry / count | A4 / 174 |
| File size | 4,395,563 bytes |
| SHA-256 | D91A3287073074758B6F8A34FA6498784E3D5B9A4CC2621EC26C6CF180F887E2 |
| Abstract | 277 space-separated Vietnamese words; 5 keywords |
| Structure | Front matter, exact introduction headings, Chapters 1--4, references, appendix |
| Citations | 17 cited primary or official sources; 0 missing citations |
| Figures | 50 total: 44 technical diagrams and 6 interface figures |
| Use cases | 67 total: 43 full specifications and 24 compact rows |
| Endpoint inventory | 181 unique method-and-route rows; source existence checked |
| Physical schema | 53 tables and 491 columns from the dated DDL snapshot |
| Official sync | 25 initial copies plus 10 final refresh copies, 33 unique targets; 0 hash mismatches; exact PDF hash match |

Final build checks: 0 fatal errors, 0 undefined references or citations, 0 duplicate labels, 0 missing figures, and 0 overfull boxes. The log retains 56 longtable split warnings for infinite glue shrinkage; inspection found no clipping or overlap on the affected pages. All 174 pages were rasterized and visually reviewed. The overview use-case diagram was regenerated with the current UC ranges, the architecture PDF was regenerated with a tight content box, and appendix tables now run continuously from A.1 through A.98.

No application, schema, provider, transaction, commit, push, or deployment action was performed. Comparison with the pre-edit SHA-256 baseline found zero changed or missing files outside report, diagram, and report-tool paths.

Administrative limitations remain: adviser degree/title, final report date, and council identities are not confirmed. ĐATN__Template_Overleaf.pdf was not available, so exact page-by-page comparison with that PDF cannot be certified; the supplied outline and the existing LaTeX class, style, preamble, margins, and cover structure were preserved.

## Historical REPORT-R2.3 record


## Artifact identity

| Field | Value |
| --- | --- |
| Application evidence source commit | `42409662acf37b8c023a7dc71207cb4c6ab0e1f2` (`master`) |
| Report artifact commit | `2e0e2857178a33345fe45a332f8497eb1e7b1645` (contains the audited TEX/PDF and the other three required handoff artifacts) |
| Official operator entrypoint | `D:\Documents\NGHIÊN CỨU\ĐATN__Template_LaTexStudio\main.tex` |
| `MAIN_TEX` | `docs/report/latex_studio/main.tex` (reviewable repository entrypoint) |
| Document class/style | Existing template `report` class and preamble/style retained |
| Include order | Front matter; Lời mở đầu; Chapters 1--4; References; Appendix |
| PDF path | `docs/report/latex_studio/main.pdf` |
| Build completion | 2026-09-13T19:23:41+07:00 |
| Engine | MiKTeX pdfLaTeX 25.4; biber 2.21 |
| Page geometry / count | A4 / 104 |
| File size | 4,418,182 bytes |
| SHA-256 | `FDF3A866B5D4E414A229D699E9B950B561CEFBD9A4E776AD004B25A5989022B6` |

The audited application/research source baseline remains the application hash above. The report artifact commit is the immutable source for the stated PDF hash; this manifest is a follow-up delivery record. Pre-existing dirty source/research edits are not silently promoted into the evidence baseline.

## Counts and provenance

| Item | Verified value |
| --- | --- |
| Business capabilities / fully traced dispositions | 20 / 20; verification gaps remain explicit |
| Use cases | 67 total; 43 Level-A; 24 compact/other |
| Active endpoints / traced | 181 / 181 method+route rows |
| Diagrams | 3 architecture + 19 use case + 7 workflow + 9 class + 8 ERD = 46 |
| Physical schema | 53/53 tables; 491/491 columns; invented current tables 0 |
| Schema provenance | MySQL 8.4.11 snapshot, 2026-09-12, SHA-256 `5A52410370CA51F65E90CEEE1FD225B180905E1CDE333EA9CD4F625A01DE2B6A` |
| Research readiness | DATA-R 0/0/0/0; Gemini HTTP 429; Qdrant local E2; Ganache local E2; Sepolia not run; journal experiment NOT_READY |
| Blockers | Adviser degree/title, report date and council identities; TSA/proof serialization representation |
| Official-workspace synchronization | 21 source/artifact files + 46 vectors; 0 hash mismatches; official PDF hash equals repository PDF |

## Evidence tested and readiness disposition

| Field | Status / evidence |
| --- | --- |
| Evidence tested | 181/181 active endpoint rows traced; 67/67 UC registry rows classified; 43/43 Level-A specifications present; 46/46 diagram labels included and referenced; 53/53 schema tables and 491/491 columns documented; RFC 8785 local conformance 11/11; Qdrant local E2 evidence; local Ganache/EVM evidence; full LaTeX log audit; 104/104-page visual QA |
| Report status | **PARTIALLY COMPLETED**: the evidence-bounded report and reproducible PDF are delivered; unresolved operator metadata and proof/timestamp representation remain explicit blockers |
| Protocol status | **DEFINED, EXECUTION INCOMPLETE**: DATA-R acquisition/gold-set protocol is documented, but DATA-R remains 0/0/0/0; Gemini live request reached the provider and returned HTTP 429; Sepolia remains `NOT_RUN`/`NOT_DEPLOYED` |
| Graduation-project report readiness | **READY WITH DECLARED BLOCKERS**: suitable for operator completion of administrative metadata and review of the documented technical blocker |
| Journal experiment readiness | **NOT_READY**: protocol existence is not an experiment result; no DATA-R cohort, completed Gemini output, Sepolia deployment, or journal-grade external validation is claimed |
| Current architecture claim | Modular monolith/current deployment only; **not** described as microservices |
| Current blockchain claim | **NONE/PROPOSED for product integration**; local trust experiments do not establish deployed product integration |

## Reproducible build sequence

Working directory: `docs/report/latex_studio`.

```powershell
pdflatex -interaction=nonstopmode -halt-on-error main.tex
biber main
pdflatex -interaction=nonstopmode -halt-on-error main.tex
pdflatex -interaction=nonstopmode -halt-on-error main.tex
```

`latexmk` was unavailable because Perl was not installed. Final transcript: `docs/report/latex_studio/build-r23-pass6.txt`; canonical bibliography is `ref.bib` with biber backend.

## Final log and content audit

| Check | Count | Result |
| --- | ---: | --- |
| Fatal/LaTeX errors | 0 | PASS |
| Undefined references | 0 | PASS |
| Missing/undefined citations | 0 | PASS |
| Missing figures | 0 | PASS |
| Duplicate destinations/labels | 0 | PASS |
| Included orphan figure labels | 0 | PASS: 46 labels / 46 referenced |
| Overfull boxes | 0 | PASS |
| Missing characters/glyphs | 0 | PASS |
| Unapproved extracted placeholders/forbidden phrases | 0 | PASS |
| `Infinite glue shrinkage` | 26 | REVIEWED: benign longtable page-split warnings; visual QA found no clipping/overlap |

Biblatex's optional probes for `numeric.dbx` and `biblatex-dm.cfg` are informational and are not missing report figures.

## Dirty-work preservation

The following tracked changes existed before REPORT-R2.3 and were not staged, reverted or included: `.env.example`; seven AI/trust research/result files; three Intelligence/Trust source files; and two test files, listed exactly in the earlier preflight/status record. Untracked files outside the explicit report artifact set were left untouched.

Core/schema/domain/application/runtime changes introduced by REPORT-R2.3: **0**. Provider calls, DATA-R generation and blockchain transactions made by REPORT-R2.3: **0**.

## REPORT-R2.5 — actor and authorization normalization

- Baseline: 42af61bae40c1c4417ed38a943eec6ba9168e3bc on master.
- Controlled entrypoint: docs/report/latex_studio/main.tex; bibliography: ref.bib; diagram sources: docs/diagrams/{usecase,workflow}.
- Build: MiKTeX pdflatex, biber, pdflatex, pdflatex; all four processes exited 0.
- Artifact: 180 pages, 4,010,806 bytes, SHA-256 AD18F0F38C3A5F42B3D89004FFF427021325476786487F0F6E03BECE5E267A2B.
- Log audit: 0 fatal errors, 0 undefined references/citations, 0 overfull boxes, 0 duplicate labels; 66 reviewed Infinite glue shrinkage warnings at longtable page splits.
- Diagram exports: 9 use-case and 2 workflow sources rendered to PDF/SVG/PNG. The report embeds PNG for these 11 diagrams because PlantUML PDF dropped Vietnamese glyph marks under the active renderer.
- Official synchronization: 17 changed report artifacts copied after selective backup; 0 hash mismatches. Backup: D:\Documents\NGHIÊN CỨU\ĐATN__Template_LaTexStudio\REPORT_R25_BACKUP_20260915_155201.
- Product RBAC, application source, schema and runtime data changed by REPORT-R2.5: 0.

## REPORT-R4.0 — Credit-Based Multi-Semester Course Projects Expansion (`ST-PHASE2-CCP-PLAN-V1`)

- Branch: `feat/credit-course-projects` (`HEAD = 0a4927aec9b7ba79c92b6cd7531f5b092bdf6c47`); frozen submission branch `final` untouched at `fa86f1c84b1f8ca580dcf7c9e5f4bc0e2bde576a`; `/home/wann/Projects/Smart-Thesis-NopBai-20261126/` untouched.
- Controlled entrypoint: `docs/report/latex_studio/main.tex`; canonical bibliography: `ref.bib` (`46` citekeys resolved); canonical schema source: `database/schema_canon_v4.sql` (`62` tables, `619` columns, `121` physical FKs).
- Build: Windows TeX Live 2026 (`pdflatex.exe` $\to$ `biber.exe` 2.22 $\to$ `pdflatex.exe` $\to$ `pdflatex.exe`, staged via native Windows NTFS `%TEMP%/st_latex_build` and cleaned up post-copy); all four passes exited `0`.
- Outputs:
  - `docs/report/latex_studio/main.pdf`: **345 pages**, `13,810,121` bytes, SHA-256 `46bc3877819de4445dbfb813ad26cebc9635e93c3f697affd8d8c8f5f8ee1900`.
  - `docs/report/KTPM2311006_NguyenVanPhuc_BaoCao_MoRong_DoAnTinChi.pdf`: **345 pages**, `13,810,121` bytes, SHA-256 `46bc3877819de4445dbfb813ad26cebc9635e93c3f697affd8d8c8f5f8ee1900`.
- Backup of prior report build: `/home/wann/.gemini/antigravity/brain/7bec00d6-c620-4c06-bd11-5be42a4c62b4/scratch/main_doan3_r36_backup.pdf`.
- Modified LaTeX sources & screenshots:
  - `Chapter_0/6_TomTat.tex`, `Chapter_0/8_DanhMucKyHieu.tex`, `LoiMoDau/LoiMoDau_main.tex`
  - `Chapter_1/Chuong1_main.tex`
  - `Chapter_2/Chuong2_main.tex` (added `CourseProjectGradingPolicy`, `fig:ch2-act-course-project`, `fig:ch2-erd-ccp` `DB08`, `tab:ch2-erd-groups`, `tab:ch2-ddss-pillars`, `tab:ch2-off-on-verify`, `tab:ch2-traceability`, `tab:ch2-workflow-states`, `tab:ch2-tools`)
  - `Chapter_3/Chuong3_main.tex` (added 6 CCP flow subsections + `images/ch3/h3_20_ccp_*.png` .. `h3_25_ccp_*.png`, updated `tab:ch3-objectives-summary`, pros/cons)
  - `Chapter_4/Chuong4_main.tex` (updated conclusions & `tab:ch4-recommendations`)
  - `Appendix/Database_dictionary.tex` (regenerated from `schema_canon_v4.sql`: `62/62` tables, `619/619` columns, `121` FKs)
  - `Appendix/PhuLuc_A6_bo_sung.tex` (added `tab:app-a6-ccp-qa` empirical & QA table, preserved `DATA-R = 0`)
- Log audit (`main.log` & `main.blg`): `0` fatal/LaTeX errors, `0` undefined references/citations, `0` missing characters, `0` Biber warnings/errors, `16` total `Overfull \hbox` warnings (all newly introduced text/table overflows resolved; 1 minor `10.87pt` internal node label in `fig:ch2-act-course-project` + 15 pre-existing boxes).
- Product code, database schema, and runtime data modified by REPORT-R4.0: **0**.

## REPORT-R4.1 — Post-QA Remediation, Context-Aware Student Header, E-Profile v4 Executive Dossier & OCI Pilot Sync (`2026-11-25`)

- Branch: `feat/credit-course-projects` (`HEAD = 0a4927aec9b7ba79c92b6cd7531f5b092bdf6c47` + QA remediation, Student Header/Workspace Switcher & E-Profile v4 updates).
- Canonical schema source: `database/schema_canon_v4.sql` (`SHA-256: 44721033cfbe6dfe889f39646f272d71501d89016f9b97d62e479eadbbfe45a6` — `62` tables, `619` columns, `121` physical FKs, `0` schema mutations).
- Build: Windows TeX Live 2026 (`pdflatex.exe` $\to$ `biber.exe` 2.22 $\to$ `pdflatex.exe` $\to$ `pdflatex.exe`, staged via native Windows NTFS `%TEMP%` and cleaned up post-copy); all four passes exited `0`.
- Outputs:
  - `docs/report/latex_studio/main.pdf`: **346 pages**, `12,810,538` bytes, SHA-256 `d62adc004bd8434f1d3a90f3088a51719211b8d8f945176b768eb55ea838e9da`.
  - `docs/report/KTPM2311006_NguyenVanPhuc_BaoCao_MoRong_DoAnTinChi.pdf`: **346 pages**, `12,810,538` bytes, SHA-256 `d62adc004bd8434f1d3a90f3088a51719211b8d8f945176b768eb55ea838e9da`.
- Refreshed runtime screenshots & updated report files:
  - `docs/report/latex_studio/images/ch3/h3_22_ccp_student_workspace.png` (`1440x2068` RGB — updated Context-Aware Student Header `62px`/`42px` + `CNTT3105` Workspace Switcher + Vietnamese status chips).
  - `docs/report/latex_studio/images/ch3/h3_24_ccp_eprofile_multisemester.png` (`1440x2466` RGB — updated `1380px` E-Profile v4 Executive Dossier, `#0f172a` North Star Trust Seal Card, 4-tab 0ms view switcher, Sepolia Batch `#105`, and `KTPM3101 -> KTPM3202` lineage + score breakdown bar).
  - `Chapter_0/6_TomTat.tex`, `LoiMoDau/LoiMoDau_main.tex`, `Chapter_2/Chuong2_main.tex`, `Chapter_3/Chuong3_main.tex`, `Chapter_4/Chuong4_main.tex`, `Appendix/UseCase_specs.tex`, `Appendix/PhuLuc_A6_bo_sung.tex`.
  - Synchronized QA Audit & Release Readiness documentation (`docs/qa/full-system-audit/00-EXECUTIVE-SUMMARY.md`, `11-BUG-REGISTER.md`, `12-IMPROVEMENT-ROADMAP.md`, `13-RELEASE-READINESS.md`, `14-REMEDIATION-AND-DEPLOY-VERIFICATION.md`).
- Log audit (`main.log` & `main.blg`): `0` fatal/LaTeX errors, `0` undefined references/citations, `0` rerun warnings, `0` missing characters, `0` Biber warnings/errors, `16` total pre-existing `Overfull \hbox` warnings (`0` newly introduced).

## REPORT-R4.2 — Academic Research Audit Remediation, BibLaTeX Normalization & Zero-Overfull Polish (`2026-11-25`)

- Branch: `feat/credit-course-projects` (`HEAD = 0a4927aec9b7ba79c92b6cd7531f5b092bdf6c47`); frozen submission branch `final` and `/home/wann/Projects/Smart-Thesis-NopBai-20261126/` untouched.
- Canonical schema source: `database/schema_canon_v4.sql` (`SHA-256: 44721033cfbe6dfe889f39646f272d71501d89016f9b97d62e479eadbbfe45a6` — `62` tables, `619` columns, `121` physical FKs, `0` schema mutations).
- Build: Windows TeX Live 2026 (`pdflatex.exe` $\to$ `biber.exe` 2.22 $\to$ `pdflatex.exe` $\to$ `pdflatex.exe` via `./tools/build_report.sh --release`); all four passes exited `0`.
- Outputs:
  - `docs/report/latex_studio/main.pdf`: **347 pages**, `13,055,149` bytes, SHA-256 `250d63a6f9394ad762fddcf88ac905a3dbb1f40ecb4b6286046a7a356f327b7c`.
  - `docs/report/KTPM2311006_NguyenVanPhuc_BaoCao_MoRong_DoAnTinChi.pdf`: **347 pages**, `13,055,149` bytes, SHA-256 `250d63a6f9394ad762fddcf88ac905a3dbb1f40ecb4b6286046a7a356f327b7c`.
- Remediated findings (`AUD-01`..`AUD-12` across `scientific-writing`, `peer-review`, `nature-reviewer`, `nature-statistics`, `nature-ref-verifier`, `citation-management`, `nature-data`, `nature-polishing`, `research-integrity`, `anti-hallucination-guard`):
  - **Grading Policy & UI Label Sync (`AUD-01`, `AUD-12`)**: Dynamic policy badge (`Phiên bản QĐ 339 (Điều 9)` vs `Phiên bản QĐ 369 (BM 2.5)`) and `Chuyên đề Thực tập` card header in `src/student/results.php`; localized `revision_required` $\to$ `Cần chỉnh sửa` in `src/modules/Profile/Presentation/ElectronicProfileView.php`; recaptured `h3_07_thesis_final_result.png` (`1440x900`), `h3_13_intern_final_result.png` (`1440x900`), and `h3_24_ccp_eprofile_multisemester.png` (`1440x2466`) without mutating signed DB snapshots; reconciled `Chuong2_main.tex` & `Chuong3_main.tex` prose.
  - **Genre, 3-Flow Consistency & W3C VC Boundary (`AUD-02`, `AUD-04`, `AUD-05`)**: Aligned `main.tex` `pdftitle`, `4_LoiCamDoan.tex`, `LoiMoDau_main.tex`, `Chuong1_main.tex` (`năm điểm nghẽn`), `Chuong2_main.tex`, `Chuong3_main.tex` (1-to-1 4-row `tab:ch3-objectives-summary`), and `Chuong4_main.tex` (`Portable Proof V1` referencing `W3C VC 2.0`).
  - **Empirical Provenance, Statistical Reporting & FAIR Availability (`AUD-03`, `AUD-06`, `AUD-07`, `AUD-08`)**: Synced Qdrant latency in `PhuLuc_A6_bo_sung.tex` (`P50 = 5,413 ms / 1,920 ms`, `P95 = 8,305 ms / 3,646 ms`) with `research/ai/results/QDRANT_E2_EVIDENCE.json`; documented $R = 7$ DDSS scaling repetitions, 100 Merkle technical replicates (`PHP 8.5.4` CLI vs `PHP 8.3.36` container), `Solidity ^0.8.20 (solc 0.8.37)`, Ganache vs Sepolia per-batch gas rationale (`115.898` vs `~572.091 gas/lô`, `~79,2%` Sepolia per-record saving at $\bar{N}\approx 4,80$), and 4-route FAIR Data & Code Availability classification.
  - **Bibliography, Technical Terminology & Zero-Overfull Typesetting (`AUD-09`, `AUD-10`, `AUD-11`, `TERM-01`)**: Normalized `ref.bib` (`46/46` cited entries, `0` uncited entries, resolved `@legislation` driver warning, added missing `year` fields for `@online` entries, upgraded `wood2014ethereum`, `zyskind2015decentralizing`, `brown2020gpt3`); standardized CS/SE technical terminology across `Chapter_0`–`Chapter_3` and `Appendix` (`Sơ đồ Use Case`, `Use Case`, `Sơ đồ Activity`, `Sơ đồ Class`, `Sơ đồ Sequence`, `Sơ đồ ERD`, `Crow's Foot`, `Domain`, `Application`, `Infrastructure`, `Presentation`, `Bridge`, `Adapter`, `Read Model`, `Hybrid Search`, `endpoint`, `HTTP header`, `cache`, `idempotent`, `Open Redirect` — `REMAINING_AWKWARD_TERMS = 0`); synced OCI `119/119` Ed25519 verification result in `PhuLuc_A6_bo_sung.tex`; compressed `6_TomTat.tex`; expanded `8_DanhMucHienThi.tex` (`CCP`, `CLI`, `HMAC`, `HSTS`, `QR`, `SLA`, `SPA`); resolved all `Overfull \hbox` warnings to **`0`**.
- Log & Regression Audit:
  - `main.log` & `main.blg`: `0` errors, `0` undefined refs/citations, `0` missing characters, `0` Biber/BibLaTeX warnings, **`0` `Overfull \hbox`**.
  - Container regression (`st-twin-web-20261102`): `run_all.php` `39/39 MANDATORY PASS`, `16/16 OPTIONAL PASS` (`exit_code = 0`); `test_eprofile_portfolio_redesign.php` (`25/25`), `test_eprofile_ui_matrix.php` (`38/38`), `test_p1_xss_output.php` (`42/42`), `test_credit_course_projects.php` (`39/39`), `test_ux0_responsive_structure.php` (`7/7`).

## REPORT-R4.3 — Full 4-Stage Research Audit Remediation, Chronological Chapter 3 & Design System v3 UI Refresh (`ĐỒ ÁN 3`, `2026-11-26`)

- Branch: `feat/credit-course-projects` (`HEAD = 0a4927aec9b7ba79c92b6cd7531f5b092bdf6c47`); `DEPLOY-STAGE-01 = DEFERRED_BY_OPERATOR` (live OCI untouched).
- Report genre & author: **`ĐỒ ÁN 3`** (`Nguyễn Văn Phúc - KTPM2311006`, Ngành Kỹ thuật phần mềm, Khoa CNTT, CTUT), modeling all 3 linked *Smart-Thesis* workflows (Credit Course Projects, Graduation Thesis, Enterprise Internship).
- Canonical schema source: `database/schema_canon_v4.sql` (`SHA-256: 44721033cfbe6dfe889f39646f272d71501d89016f9b97d62e479eadbbfe45a6` — `62` tables, `619` columns, `121` physical FKs, `20` `CHECK` constraints, `0` schema mutations).
- Frozen file invariant: `src/student/final-submission.php` `MD5: 7bf5cd11d5dd8cf8033f0cf5e1c705b5` (`0` mutations).
- Build: Windows TeX Live 2026 (`./tools/build_report.sh --release`, clean 4-pass `pdflatex.exe` + `biber.exe`), `ERRORS=0 | UNDEF_REFS=0 | MISSING_CHARS=0 | BIBER_WARN_ERR=0 | OVERFULL=0`.
- Outputs:
  - `docs/report/latex_studio/main.pdf`: **369 pages**, **`14,773,184` bytes**, SHA-256 `82d0d4395543ab2017065de8c6bb65a2008741284c77bd8555df161f533eccaa`.
  - `docs/report/KTPM2311006_NguyenVanPhuc_BaoCao_MoRong_DoAnTinChi.pdf`: **369 pages**, **`14,773,184` bytes**, SHA-256 `82d0d4395543ab2017065de8c6bb65a2008741284c77bd8555df161f533eccaa`.
- Stage 1–4 & UI Remediation Scope:
  - **Stage 1 (`Chuong1_main.tex`, `Chuong2_main.tex`, `Diagram_catalog.tex`)**: Fixed Eq. (1.1) BM25 saturation `s/(s+2)`, `HYBRID_REAL` min--max normalization vs `SEMANTIC_REAL` fallback behavior, `AI Talent Hunter` MySQL JSON + `e5_sidecar` in-memory cosine architecture (`AITalentHunterService`), RFC 6962 compensating guard + `ProfileMerkleSnapshotService` (`EP-MERKLE-SNAPSHOT-V1`), Qd369 `CT1`/`CT2` formulas + Điều 14, all 8 stale PHP/table identifiers, `467` PHP declarations / `17` `*Bridge` classes, and `\textasciicircum{}0.8.20` glyph fix.
  - **Stage 2 (`UseCase_diagrams_supp.tex`, `UseCase_specs.tex`, `UseCase_model.tex`, `Database_dictionary.tex`, `PhuLuc_A6_bo_sung.tex`)**: Embedded all **21/21** Use Case vector PDFs (`7` Ch.2 + `14` A.1), reconciled `87/87` Use Cases and `312/312` verified `src/*.php` paths with `SCHEMA-CANON-V4`, Credit Course Projects, `src/verify-letter.php`, and removed all 7 nonexistent column/table claims + stale `POLICY_PENDING` blocker claims; added virtual column/`UQ` vs `UQ(k)`/`20 CHECK` notes in `Database_dictionary.tex`; aligned `PhuLuc_A6_bo_sung.tex` (`truncated` `search_limit = 1`, `QDRANT_E2_EVIDENCE.json` `4,978 / 6,973 ms` & `1,561 / 2,353 ms`, Fig. A6.2 caption synced without `P1--P4`, 4 evidence tiers labeled in `tab:app-a6-gas`, `1.062` app / `1.124` total PHP files); eliminated all 39 overfull boxes.
  - **Stage 3 (`Chuong3_main.tex`, `Chuong4_main.tex`, `images/ch3/`, `images/a6/`)**: Reordered §3.1.1 chronologically (`index.php`/`login.php` -> `CCP` -> `Enterprise Internship` -> `Graduation Thesis`), added `h3_00_public_portal_v3.png` & `h3_09b_verify_letter_public.png`, fixed `AI Talent Hunter` architecture across Ch.3–4 + verified Top-2 (`Quách Tuệ Tài 81,58%`, `Phan Hải Yến 81,34%`), clarified 3 public verification portals (`verify-academic-credential.php`, `verify-e-profile.php`, `verify-letter.php`), updated `Chuong4_main.tex` to `Đề tài Đồ án 3` + `1.062/1.062` app PHP lint + `154/154` signed academic documents, fixed 3 non-frozen UI rendering defects (`src/dean/dashboard.php` `#ddssCourseProjectRiskCard` round sync, `src/includes/footer.php` CTUT institutional footer, `src/enterprise/topics.php` `whitespace-nowrap` columns), cleaned leftover QA test rows in `st_cert_ccp_dev` (`rounds = 3`, `topic_3_title` typo fixed), and refreshed/verified `29/29` UI PNGs at `1440px` desktop scale (`100` figures total in included `.tex` sources).
  - **Stage 4 (`Chapter_0/*`, `LoiMoDau_main.tex`, `main.tex`, `ref.bib`)**: Unified `ĐỒ ÁN 3` genre across front matter and `LoiMoDau_main.tex`, removed duplicate acronym phrasing (`API`, `ERD`, `JSON`, `DDSS`) and unused `acro` / `8_DanhMucKyHieu.tex`, added DOIs for `baidoo2023education`, `salah2019blockchain`, `adams2001internet`, added `urldate` on `google2026gemini_emb`, `qdrant2026hybrid`, `google2026ortools`, and localized BibLaTeX strings (`46/46` two-way citation parity).
- Verification Gates:
  - Release LaTeX/Biber audit (`docs/report/latex_studio/main.log`): `0` errors, `0` warnings, `0` undefined refs/citations, `0` missing glyphs, `0` `Overfull \hbox`; `21/21` UC PDFs, `29/29` UI PNGs, `46/46` BibTeX parity.
  - Container & regression checks (`st-twin-web-20261102`, `ACTIVE_DB=st_cert_ccp_dev`, `rounds=3`, `signed_docs=154`): `php -l` clean on edited PHP files; `test_academic_document_templates.php` (`37/37 PASS`, exit `0`); `test_ux0_responsive_structure.php` (`7/7 PASS`, exit `0`).
