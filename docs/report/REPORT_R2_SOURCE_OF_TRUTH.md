# REPORT_R2_SOURCE_OF_TRUTH — REPORT-R3.0

| Field | Value |
| --- | --- |
| Branch / commit | `final` / `10a92ee58d1cd55d5318456cb91d4fa12d54383b` |
| Audit timestamp | `2026-11-19T09:04:39+00:00` |
| Working tree rule | Pre-existing dirty files are preserved; nothing was staged, committed, pushed, reset, stashed, or cleaned. |
| Canonical schema source | `database/schema_canon_v3.sql` (`SHA256: B65CC65032D0098B3FDDB80802EA25997B3A9868CE109273BD170016BC38FD24`, 57 base tables, 545 columns, 100 physical FK constraints / 98 unique entity relationships, 100% `utf8mb4_unicode_ci`) |
| Archival baseline snapshot | `docs/system/database/schema_dump_current.sql` (`SHA256: 5A52410370CA51F65E90CEEE1FD225B180905E1CDE333EA9CD4F625A01DE2B6A`, 53 base tables, 491 columns) |
| Build target | `docs/report/latex_studio/main.tex` -> `docs/report/latex_studio/main.pdf` |
| Current-system vs research separation | Active PHP routes and the canonical 57-table MySQL schema (`database/schema_canon_v3.sql`) are distinguished from AI/trust evaluation protocols. Ethereum Sepolia (`0xEBb9A6CED24f1C14B07D39c6C0e6402677D188Da`) and Portable Proof V1 (`SmartThesis-Portable-Proof-V1`) are verified; DATA-R human relevance labels remain `0/0/0/0`. |
