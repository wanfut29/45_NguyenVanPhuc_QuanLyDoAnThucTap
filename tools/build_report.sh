#!/usr/bin/env bash
# Fast incremental & release LaTeX builder for Smart-Thesis report (WSL2 + Windows TeX Live 2026)
# Usage:
#   ./tools/build_report.sh                     # --fast: incremental rsync + precompiled .fmt + smart 1-pass (~7-8s full 345p)
#   ./tools/build_report.sh --only ch3          # build ONLY Chapter 3 (~2.7s, keeps full numbering via .aux) -> main_preview.pdf
#   ./tools/build_report.sh --only ch2,ch3      # build multiple chapters -> main_preview.pdf
#   ./tools/build_report.sh --draft             # syntax/ref check without writing PDF (-draftmode)
#   ./tools/build_report.sh --only ch3 --draft  # ultra-fast syntax check for 1 chapter (~1.8s)
#   ./tools/build_report.sh --release           # clean 4-pass build + export KTPM2311006_NguyenVanPhuc_BaoCao_MoRong_DoAnTinChi.pdf
#   ./tools/build_report.sh --watch [--only ch3]# auto-rebuild on .tex/.bib save
#   ./tools/build_report.sh --clean             # wipe warm NTFS cache

set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SRC_DIR="$REPO_ROOT/docs/report/latex_studio"
EXPORT_PDF="$REPO_ROOT/docs/report/KTPM2311006_NguyenVanPhuc_BaoCao_MoRong_DoAnTinChi.pdf"

# Auto-detect native Linux TeX Live (if installed) or Windows TeX Live 2026 via WSL interop
if command -v pdflatex >/dev/null 2>&1 && command -v biber >/dev/null 2>&1; then
    ENGINE_MODE="native-linux"
    PDFLATEX="pdflatex"
    BIBER="biber"
    CACHE_DIR="$REPO_ROOT/.latex_build_cache"
else
    ENGINE_MODE="wsl-texlive-win"
    TEXBIN="/mnt/c/texlive/2026/bin/windows"
    PDFLATEX="$TEXBIN/pdflatex.exe"
    BIBER="$TEXBIN/biber.exe"
    if [ ! -x "$PDFLATEX" ]; then
        echo "ERROR: Neither native pdflatex nor $PDFLATEX found." >&2
        exit 1
    fi
    WIN_TEMP_RAW="$(cd /mnt/c && /mnt/c/Windows/System32/cmd.exe /c "echo %TEMP%" 2>/dev/null | tr -d '\r\n')"
    WIN_TEMP_UNIX="$(wslpath -u "$WIN_TEMP_RAW")"
    CACHE_DIR="$WIN_TEMP_UNIX/smart_thesis_latex_cache"
fi

MODE="fast"
ONLY_RAW=""
DRAFT=0
USE_FMT=1
WATCH=0
CLEAN=0

usage() {
    cat <<'EOF'
Smart-Thesis Fast LaTeX Report Builder
Usage: ./tools/build_report.sh [OPTIONS]

Modes:
  --fast             Incremental sync + precompiled .fmt + smart 1-pass (auto-runs biber/pass2 only when needed)
  --only TARGETS     Compile selected chapter(s) using \includeonly -> docs/report/latex_studio/main_preview.pdf
                     Aliases: ch0, loimodau, ch1, ch2, ch3, ch4, phuluc (comma-separated, e.g. ch2,ch3)
  --release          Clean 4-pass build (pdflatex -> biber -> pdflatex -> pdflatex) + export final PDF
  --draft            Pass -draftmode to pdflatex (skip PDF stream writing; syntax/ref verification only)
  --watch            Watch .tex/.bib changes and rebuild automatically (combine with --fast or --only)
  --no-fmt           Disable precompiled preamble .fmt cache
  --clean            Delete persistent NTFS build cache and exit
  -h, --help         Show this help
EOF
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --fast)    MODE="fast"; shift ;;
        --release) MODE="release"; shift ;;
        --only)    MODE="only"; ONLY_RAW="${2:-}"; shift 2 ;;
        --draft)   DRAFT=1; shift ;;
        --no-fmt)  USE_FMT=0; shift ;;
        --watch)   WATCH=1; shift ;;
        --clean)   CLEAN=1; shift ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Unknown option: $1" >&2; usage; exit 2 ;;
    esac
done

if [ "$CLEAN" -eq 1 ]; then
    rm -rf "$CACHE_DIR"
    echo "Cleaned cache: $CACHE_DIR"
    exit 0
fi

map_target() {
    case "$1" in
        ch0|front)          echo "Chapter_0/Chapter0_main" ;;
        loimodau|intro)     echo "LoiMoDau/LoiMoDau_main" ;;
        ch1|chuong1)        echo "Chapter_1/Chuong1_main" ;;
        ch2|chuong2)        echo "Chapter_2/Chuong2_main" ;;
        ch3|chuong3)        echo "Chapter_3/Chuong3_main" ;;
        ch4|chuong4)        echo "Chapter_4/Chuong4_main" ;;
        phuluc|appendix)    echo "Appendix/PhuLuc_main" ;;
        *)                  echo "${1%.tex}" ;;
    esac
}

resolve_includeonly() {
    local IFS=','
    local out=()
    for item in $ONLY_RAW; do
        item="$(echo "$item" | xargs)"
        [ -n "$item" ] && out+=("$(map_target "$item")")
    done
    local joined
    joined="$(IFS=','; echo "${out[*]}")"
    echo "$joined"
}

sync_sources() {
    mkdir -p "$CACHE_DIR"
    rsync -a --delete \
        --exclude='main.pdf' \
        --exclude='main_preview.pdf' \
        --exclude='main.log' \
        --exclude='main.blg' \
        --exclude='main.aux' \
        --exclude='main.aux.full_bak' \
        --exclude='main.bcf.full_bak' \
        --exclude='**/*.aux' \
        --exclude='*.bbl' \
        --exclude='*.bcf' \
        --exclude='*.blg' \
        --exclude='*.fdb_latexmk' \
        --exclude='*.fls' \
        --exclude='*.fmt' \
        --exclude='*.sha256' \
        --exclude='*.lof' \
        --exclude='*.log' \
        --exclude='*.lot' \
        --exclude='*.out' \
        --exclude='*.run.xml' \
        --exclude='*.synctex.gz' \
        --exclude='*.toc' \
        --exclude='build_includeonly.tex' \
        --exclude='st_preamble.*' \
        "$SRC_DIR/" "$CACHE_DIR/"
}

ensure_preamble_fmt() {
    [ "$USE_FMT" -eq 1 ] || return 1
    local hash_file="$CACHE_DIR/st_preamble.fmt.sha256"
    local cur_hash
    cur_hash="$(
        {
            awk '/\\csname endofdump\\endcsname/{exit} {print}' "$CACHE_DIR/main.tex"
            cat "$CACHE_DIR/Chapter_0/8_DanhMucKyHieu.tex"
        } | sha256sum | awk '{print $1}'
    )"
    if [ -f "$CACHE_DIR/st_preamble.fmt" ] && [ -f "$hash_file" ] && [ "$(cat "$hash_file")" = "$cur_hash" ]; then
        return 0
    fi
    echo "[fmt] Building precompiled preamble cache (one-time per preamble edit)..."
    rm -f "$CACHE_DIR/st_preamble.fmt" "$hash_file"
    if (cd "$CACHE_DIR" && "$PDFLATEX" -ini -interaction=nonstopmode -jobname="st_preamble" "&pdflatex" mylatexformat.ltx main.tex > st_preamble.log 2>&1) && [ -f "$CACHE_DIR/st_preamble.fmt" ]; then
        echo "$cur_hash" > "$hash_file"
        return 0
    else
        echo "[fmt] Precompiled format unavailable for current preamble; falling back to standard pdflatex."
        rm -f "$CACHE_DIR/st_preamble.fmt" "$hash_file"
        return 1
    fi
}

run_pdflatex_pass() {
    local extra_flags=("$@")
    (
        cd "$CACHE_DIR"
        "$PDFLATEX" "${extra_flags[@]}" -interaction=nonstopmode -halt-on-error main.tex > pass.stdout.log 2>&1 || {
            echo "ERROR: pdflatex failed. Last 40 lines of main.log:" >&2
            tail -n 40 main.log 2>/dev/null || tail -n 40 pass.stdout.log
            exit 1
        }
    )
}

run_biber_pass() {
    (
        cd "$CACHE_DIR"
        "$BIBER" main > pass.biber.log 2>&1 || {
            echo "ERROR: biber failed:" >&2
            cat pass.biber.log >&2
            exit 1
        }
    )
    sha256sum "$CACHE_DIR/ref.bib" | awk '{print $1}' > "$CACHE_DIR/ref.bib.sha256"
}

audit_log() {
    local log_file="$1"
    local blg_file="$2"
    local errs undefs missing overfull pages_line biber_issues
    errs="$(grep -ac '^!' "$log_file" 2>/dev/null || true)"
    undefs="$(grep -acE 'Reference .* undefined|Citation .* undefined|There were undefined references' "$log_file" 2>/dev/null || true)"
    missing="$(grep -ac 'Missing character' "$log_file" 2>/dev/null || true)"
    overfull="$(grep -ac 'Overfull \\hbox' "$log_file" 2>/dev/null || true)"
    pages_line="$(grep -a 'Output written on' "$log_file" 2>/dev/null | tail -n 1 || echo '(draftmode: no PDF written)')"
    biber_issues="N/A"
    if [ -f "$blg_file" ]; then
        biber_issues="$(grep -acE 'WARN|ERROR' "$blg_file" 2>/dev/null || true)"
    fi
    echo "------------------------------------------------------------"
    echo "Output : $pages_line"
    echo "Audit  : ERRORS=$errs | UNDEF_REFS=$undefs | MISSING_CHARS=$missing | BIBER_WARN_ERR=$biber_issues | OVERFULL=$overfull"
}

bootstrap_warm_cache() {
    echo "[init] Cold cache detected — warming full .aux/.bbl once..."
    rm -f "$CACHE_DIR/build_includeonly.tex"
    local fmt_flag=()
    ensure_preamble_fmt && fmt_flag=("-fmt=st_preamble")
    run_pdflatex_pass "${fmt_flag[@]}" -draftmode
    run_biber_pass
    run_pdflatex_pass "${fmt_flag[@]}" -draftmode
}

run_build_once() {
    local t_start t_sync t_end
    t_start="$(date +%s.%N)"

    if [ "$MODE" = "release" ]; then
        echo "[release] Clean 4-pass build ($ENGINE_MODE)..."
        rm -rf "$CACHE_DIR"
        sync_sources
        rm -f "$CACHE_DIR/build_includeonly.tex"
        t_sync="$(date +%s.%N)"
        run_pdflatex_pass
        run_biber_pass
        run_pdflatex_pass
        run_pdflatex_pass
        cp -f "$CACHE_DIR/main.pdf" "$SRC_DIR/main.pdf"
        cp -f "$CACHE_DIR/main.log" "$SRC_DIR/main.log"
        cp -f "$CACHE_DIR/main.blg" "$SRC_DIR/main.blg"
        cp -f "$SRC_DIR/main.pdf" "$EXPORT_PDF"
        audit_log "$SRC_DIR/main.log" "$SRC_DIR/main.blg"
        echo "Export : $EXPORT_PDF"
        sha256sum "$SRC_DIR/main.pdf" "$EXPORT_PDF"

    elif [ "$MODE" = "only" ]; then
        local targets
        targets="$(resolve_includeonly)"
        if [ -z "$targets" ]; then
            echo "ERROR: --only requires at least one target (e.g. --only ch3)" >&2
            exit 2
        fi
        sync_sources
        t_sync="$(date +%s.%N)"
        if [ ! -f "$CACHE_DIR/main.aux" ] || [ ! -f "$CACHE_DIR/main.bbl" ]; then
            bootstrap_warm_cache
        fi
        # Preserve full main.aux/main.bcf so --only never forces biber/4-pass on next --fast run
        cp -f "$CACHE_DIR/main.aux" "$CACHE_DIR/main.aux.full_bak"
        [ -f "$CACHE_DIR/main.bcf" ] && cp -f "$CACHE_DIR/main.bcf" "$CACHE_DIR/main.bcf.full_bak"

        printf '\\includeonly{%s}\n' "$targets" > "$CACHE_DIR/build_includeonly.tex"
        local fmt_flag=() fmt_label="" draft_flag=() draft_label=""
        if ensure_preamble_fmt; then
            fmt_flag=("-fmt=st_preamble")
            fmt_label=" (precompiled .fmt)"
        fi
        if [ "$DRAFT" -eq 1 ]; then
            draft_flag=("-draftmode")
            draft_label=" (draftmode)"
        fi
        echo "[only] Compiling [$targets]${draft_label}${fmt_label}..."
        local rc=0
        run_pdflatex_pass "${fmt_flag[@]}" "${draft_flag[@]}" || rc=$?

        # Restore full-document aux/bcf so subsequent --fast stays 1-pass
        mv -f "$CACHE_DIR/main.aux.full_bak" "$CACHE_DIR/main.aux"
        [ -f "$CACHE_DIR/main.bcf.full_bak" ] && mv -f "$CACHE_DIR/main.bcf.full_bak" "$CACHE_DIR/main.bcf"
        rm -f "$CACHE_DIR/build_includeonly.tex"
        [ "$rc" -eq 0 ] || exit "$rc"

        cp -f "$CACHE_DIR/main.log" "$SRC_DIR/main.log"
        if [ "$DRAFT" -eq 0 ]; then
            cp -f "$CACHE_DIR/main.pdf" "$SRC_DIR/main_preview.pdf"
            echo "Preview: $SRC_DIR/main_preview.pdf (full main.pdf preserved)"
        fi
        audit_log "$SRC_DIR/main.log" "$CACHE_DIR/main.blg"

    else
        # --fast mode: warm incremental sync + precompiled .fmt + smart 1-pass (auto-converges if refs/bib changed)
        sync_sources
        rm -f "$CACHE_DIR/build_includeonly.tex"
        t_sync="$(date +%s.%N)"
        local fmt_flag=() fmt_label=""
        if ensure_preamble_fmt; then
            fmt_flag=("-fmt=st_preamble")
            fmt_label=", fmt-cache"
        fi
        if [ "$DRAFT" -eq 1 ]; then
            echo "[fast-draft] Running 1-pass -draftmode ($ENGINE_MODE${fmt_label})..."
            run_pdflatex_pass "${fmt_flag[@]}" -draftmode
            cp -f "$CACHE_DIR/main.log" "$SRC_DIR/main.log"
            audit_log "$SRC_DIR/main.log" "$CACHE_DIR/main.blg"
        else
            local bib_changed=0
            local cur_bib_hash
            cur_bib_hash="$(sha256sum "$CACHE_DIR/ref.bib" | awk '{print $1}')"
            if [ ! -f "$CACHE_DIR/ref.bib.sha256" ] || [ "$(cat "$CACHE_DIR/ref.bib.sha256")" != "$cur_bib_hash" ] || [ ! -f "$CACHE_DIR/main.bbl" ]; then
                bib_changed=1
            fi

            local passes=1
            if [ ! -f "$CACHE_DIR/main.aux" ]; then
                echo "[fast] Cold cache — running initial pass + biber + convergence..."
                run_pdflatex_pass "${fmt_flag[@]}" -draftmode
                run_biber_pass
                run_pdflatex_pass "${fmt_flag[@]}" -draftmode
                run_pdflatex_pass "${fmt_flag[@]}"
                passes=4
            else
                echo "[fast] Smart incremental build ($ENGINE_MODE${fmt_label})..."
                run_pdflatex_pass "${fmt_flag[@]}"
                if [ "$bib_changed" -eq 1 ] || grep -aqE 'Please \(re\)run Biber|Citation .* undefined' "$CACHE_DIR/main.log"; then
                    echo "[fast] Bibliography changed — running biber + convergence pass..."
                    run_biber_pass
                    run_pdflatex_pass "${fmt_flag[@]}"
                    passes=$((passes + 1))
                fi
                if grep -aqE 'Rerun to get (cross-references|outlines|citations) right|Label\(s\) may have changed|Please rerun LaTeX' "$CACHE_DIR/main.log"; then
                    echo "[fast] Cross-references shifted — running 1 convergence pass..."
                    run_pdflatex_pass "${fmt_flag[@]}"
                    passes=$((passes + 1))
                fi
            fi

            cp -f "$CACHE_DIR/main.pdf" "$SRC_DIR/main.pdf"
            cp -f "$CACHE_DIR/main.log" "$SRC_DIR/main.log"
            [ -f "$CACHE_DIR/main.blg" ] && cp -f "$CACHE_DIR/main.blg" "$SRC_DIR/main.blg"
            echo "Passes : $passes"
            audit_log "$SRC_DIR/main.log" "$SRC_DIR/main.blg"
        fi
    fi

    t_end="$(date +%s.%N)"
    python3 -c "print(f'Timing : sync={${t_sync}-${t_start}:.2f}s | build={${t_end}-${t_sync}:.2f}s | total={${t_end}-${t_start}:.2f}s')"
}

if [ "$WATCH" -eq 1 ]; then
    echo "[watch] Watching $SRC_DIR (.tex/.bib) — Ctrl+C to stop..."
    run_build_once || true
    LAST_STATE="$(find "$SRC_DIR" \( -name '*.tex' -o -name '*.bib' \) -printf '%p %T@\n' | sort | sha256sum)"
    while true; do
        sleep 1
        CUR_STATE="$(find "$SRC_DIR" \( -name '*.tex' -o -name '*.bib' \) -printf '%p %T@\n' | sort | sha256sum)"
        if [ "$CUR_STATE" != "$LAST_STATE" ]; then
            LAST_STATE="$CUR_STATE"
            echo ""
            echo "[watch] Change detected at $(date '+%H:%M:%S') — rebuilding..."
            run_build_once || true
        fi
    done
else
    run_build_once
fi
