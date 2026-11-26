---
version: "3.0"
name: Smart-Thesis Institutional Ink & Crisp Slate (Unslop v3)
description: Canonical design system for Smart-Thesis across public, auth, and all 5 role portals following heydamir/unslop methodology. Supersedes Compact Executive Bento v2.
colors:
  accent: "#1d4ed8"
  accent-hover: "#1e40af"
  accent-dark: "#60a5fa"
  accent-soft: "#eff6ff"
  surface-page: "#f8f9fb"
  surface-card: "#ffffff"
  surface-subtle: "#f1f4f9"
  text-primary: "#0f172a"
  text-secondary: "#475569"
  text-muted: "#64748b"
  border-hairline: "rgba(15, 23, 42, 0.08)"
  dark-deepest: "#0b0e14"
  dark-page: "#0f1117"
  dark-card: "#151922"
  dark-raised: "#1d2330"
  dark-text-primary: "#f1f5f9"
  dark-text-secondary: "#94a3b8"
  dark-text-muted: "#64748b"
  dark-border-hairline: "rgba(241, 245, 249, 0.08)"
  status-success: "#15803d"
  status-warning: "#b45309"
  status-critical: "#be123c"
typography:
  headline-display:
    fontFamily: Plus Jakarta Sans
    fontSize: 44px
    fontWeight: 500
    lineHeight: 1.08
    letterSpacing: -0.025em
  page-title:
    fontFamily: Plus Jakarta Sans
    fontSize: 28px
    fontWeight: 600
    lineHeight: 1.2
    letterSpacing: -0.02em
  section-title:
    fontFamily: Plus Jakarta Sans
    fontSize: 18px
    fontWeight: 600
    lineHeight: 1.35
  body:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: 400
    lineHeight: 1.6
  label-meta:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: 500
    lineHeight: 1.35
    textTransform: none
    letterSpacing: 0em
  mono-stamp:
    fontFamily: ui-monospace
    fontSize: 12px
    fontWeight: 500
    fontVariantNumeric: tabular-nums
rounded:
  tag: 6px
  control: 8px
  card: 12px
  panel: 16px
motion:
  easing: "cubic-bezier(0.22, 1, 0.36, 1)"
  fast: "140ms"
  menu: "180ms"
---

# Smart-Thesis Design System v3 — Institutional Ink & Crisp Slate

> **Supersedes `Compact Executive Bento v2`** (while retaining every real-data, Anti-Fake-Zero, print-sheet, and WCAG keyboard/focus accessibility contract in `src/assets/css/compact-ui.css` and `src/tests/test_ui_compact_and_real_data.php`).
> Grounded in Damir Sokolovsky's [`unslop`](.agents/skills/unslop/SKILL.md) methodology (CC BY 4.0).

## 1. Five-Line Direction

- **Product:** Nền tảng quản trị học vụ, khóa luận, đồ án tín chỉ, thực tập doanh nghiệp và xác thực văn bằng hậu kiểm cho Trường Đại học Kỹ thuật – Công nghệ Cần Thơ (CTUT).
- **Character:** `điềm tĩnh, chuẩn xác, học thuật` (calm, exact, institutional).
- **World:** Sổ bộ học vụ, hồ sơ lưu trữ và phòng hội đồng khoa — nền trung tính **Institutional Ink & Crisp Slate** kết hợp một màu nhấn duy nhất là Xanh học thuật CTUT (`#1d4ed8`).
- **Moments:**
  1. Trang chủ (`index.php`): bản xem trước trực tiếp chuỗi **Đồ án Học phần → Khóa luận Tốt nghiệp & Chứng thực Post-Fact** (RFC 3161 TSA + Ethereum Sepolia Merkle Root).
  2. Trong các cổng nghiệp vụ: bảng điểm hội đồng, dòng thời gian học vụ có nguồn xác thực, và sổ chứng nhận hậu kiểm. Mọi thành phần khung xung quanh (sidebar, topbar, bộ lọc, thẻ KPI) đều giữ trung tính tĩnh lặng.
- **Signature:** **Provenance Monospace Stamp** — nhãn mã học phần, mã biểu mẫu (`BM01–BM32`) và mã băm đối chiếu đặt trong kiểu chữ monospace `tabular-nums`, kết hợp chấm trạng thái 6px và đường kẻ `1px` sắc nét.

## 2. Anti-Slop Redlines (Mandatory Bans)

1. **No Decorative Blobs & Washes:** Banned all `.blur-3xl`, `.blur-[100px]`, radial purple/indigo background washes, animated background `.bg-blobs`, and gradient borders.
2. **No Gradient or Shouty Chrome:** Banned rainbow/gradient text (`bg-clip-text text-transparent`), banned `font-black` (`800–900`) headings/buttons, banned `italic` on dashboard subtitles, and banned `10px uppercase tracking-[0.25em]` on every label (use clear Vietnamese **Sentence case**).
3. **No Oversized Pill/Bubble Geometry:** Replaced `rounded-[3rem]`, `rounded-[3.5rem]`, and `rounded-full` buttons/inputs with the nested radius scale:
   - Tags / keycaps / status pills: `4px–6px` (`rounded-md`)
   - Controls / buttons / inputs / tabs / nav rows: `8px` (`rounded-lg`)
   - Cards / stat tiles / table blocks: `12px` (`rounded-xl`)
   - Major document sheets / modal panels / containers: `16px` (`rounded-2xl`)
4. **No Fake Motion or Colored Glows:** Banned `shadow-indigo-500/20`, `hover:scale-*`, `translateY(-5px)` card hops, and decorative `animate-pulse`/`animate-bounce` on static badges. Allowed transitions use `cubic-bezier(0.22, 1, 0.36, 1)` on `color, background-color, border-color, opacity, transform` only (`140ms–200ms`).
5. **Strict Self-Hosted Assets (Zero CDN):** All fonts (`Plus Jakarta Sans`, `Inter`, `Material Symbols Outlined`), CSS, and vendor scripts are loaded locally from `src/assets/`. External Google Fonts links in `index.php` or any portal are forbidden.

## 3. Changelog: Compact Executive Bento v2 & Real-Data Standards (Retained Invariants)

Applied globally via [src/assets/css/compact-ui.css](src/assets/css/compact-ui.css) under `@media screen` inside `.st-compact-scope:not(.st-no-compact)`. Official print templates and form sheets (`.st-no-compact`, `.st-print-sheet`, `@media print`) keep their formal A4 white ink-on-paper layout untouched.

- **Compact Tokens Preserved:** `--st-kpi-padding`, `--st-record-padding`, `--st-avatar-size`, `--st-topic-padding`, `--st-btn-h-desktop` (`38px`), `--st-btn-h-touch` (`44px`), `--st-cluster-gap`, `:focus-visible`, `@media (pointer: coarse), (max-width: 767.98px)`, `@media screen`, `.st-no-compact`, `.st-print-sheet`. Zero `body { overflow-x: hidden }`.
- **Anti-Fake-Zero & Provenance Invariants:** Never fabricate metrics (`+12%`, hardcoded progress percentages, `+14 days` fallback deadlines, mock SLA ratings, or default `5.0` trust scores). Unconfigured or empty populations display explicit Vietnamese empty/unconfigured states (`"Chưa cấu hình"`, `"Chưa có dữ liệu"`, `"Chưa đánh giá"`).
- **Clean Authority Boundaries:** `ACADEMIC CORE = AUTHORITATIVE`, `AI = ADVISORY ONLY`, `TRUST & BLOCKCHAIN = POST-FACT`, `PERSONAL PROFILE != ELECTRONIC ACADEMIC PROFILE`.
