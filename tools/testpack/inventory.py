"""Read-only metadata/count inventory restricted to the labeled synthetic testpack DB."""
import csv, json, re
from collections import defaultdict
from runtime import ROOT, EVID, ART, DB, CONFIG, guard, mysql
from inventory_safety import authorize_inventory_database

def csvout(path, rows, fields=None):
    path.parent.mkdir(parents=True, exist_ok=True)
    with path.open("w", newline="", encoding="utf-8") as output:
        writer = csv.DictWriter(output, fieldnames=fields or list(rows[0]))
        writer.writeheader()
        writer.writerows(rows)

def sandbox_inventory(database):
    fks = defaultdict(list)
    for line in (EVID / "runtime-fks.tsv").read_text().splitlines():
        table, name, column, parent, parent_column, ordinal = line.split(chr(9))
        fks[(table, name, parent)].append((column, parent_column))
    statements = []
    quote = chr(96)
    for (table, name, parent), columns in sorted(fks.items()):
        ids = [table, name, parent] + [v for pair in columns for v in pair]
        if not all(re.fullmatch(r"[A-Za-z0-9_]+", v) for v in ids):
            raise RuntimeError("INVALID_SNAPSHOT_IDENTIFIER")
        join = " AND ".join("c."+quote+c+quote+"=p."+quote+pc+quote for c,pc in columns)
        nonnull = " AND ".join("c."+quote+c+quote+" IS NOT NULL" for c,_ in columns)
        statements.append("SELECT '"+table+":"+name+"' label, COUNT(*) n FROM "+quote+table+quote+
            " c LEFT JOIN "+quote+parent+quote+" p ON "+join+" WHERE "+nonnull+" AND p."+
            quote+columns[0][1]+quote+" IS NULL")
    values = mysql(" UNION ALL ".join(statements), database) if statements else ""
    (EVID / "sandbox-fk-orphans.tsv").write_text(values)
    raw = mysql("SELECT CONCAT('SANDBOX-',LPAD(ROW_NUMBER() OVER(ORDER BY id),4,'0')),"+
        "role,account_status,is_active,IF(google_id IS NULL OR google_id='','PASSWORD','PASSWORD_OR_GOOGLE') FROM users", database)
    accounts = []
    for line in raw.splitlines():
        reference, role, status, active, mechanism = line.split(chr(9))
        accounts.append({"opaque_account_ref":reference,"role_code":role,"account_status":status,
            "is_active":active,"organization_scope":"NOT_PROVEN_FROM_SOURCE_MAPPING",
            "authentication":mechanism,"permission_source":"Role::PERMISSIONS_MAP; route-level guards",
            "origin":"TESTPACK_SANDBOX_DATABASE"})
    csvout(ART/"accounts/sandbox_account_inventory.csv", accounts, fields=["opaque_account_ref","role_code","account_status","is_active","organization_scope","authentication","permission_source","origin"])
    return len(accounts)

def main():
    # Verify exact database identity and isolated Docker ownership before touching outputs.
    database = authorize_inventory_database(CONFIG, DB, guard)
    metadata = json.loads((EVID/"schema-metadata.json").read_text())
    snapshot_counts = json.loads((EVID/"runtime-counts.json").read_text())
    old_columns = defaultdict(set)
    for line in (EVID/"runtime-columns.tsv").read_text().splitlines():
        values = line.split(chr(9)); old_columns[values[0]].add(values[1])
    domains = {
        "Identity and Authorization":["users","password_resets"],
        "Organization and Academic Period":["registration_rounds","topic_offerings","system_settings"],
        "Students and Lecturers":["skills","user_skills","research_achievements","preferences","ai_feedbacks","ai_suggestions"],
        "Topics and Registrations":["topics","registrations","topic_change_requests","topic_transfer_requests","topic_applications","cancel_requests","exception_requests"],
        "Submission and Progress":["submissions","weekly_reports","thesis_milestones","code_fingerprints","plagiarism_scans"],
        "Council and Assessment":["councils","council_members","council_assignments","defense_councils","defense_council_members","defenses","defense_schedules","grades","grade_appeals","academic_assessment_records","reviews"],
        "Internship and Enterprise":["enterprises","enterprise_memberships","enterprise_topics","enterprise_internships","enterprise_weekly_reports","enterprise_evaluations","enterprise_reviews","exit_interviews","internship_placements"],
        "Documents and Credentials":["documents","document_templates","document_signatures","introduction_letters","academic_credentials","copyright_ledger"],
        "Trust and Blockchain":["tsa_records","security_vault_logs"],
        "Audit and Notifications":["audit_logs","announcements","notifications","mail_queue","background_jobs","jobs"]}
    source = {}
    for php_file in (ROOT/"src/modules").rglob("*.php"):
        text = php_file.read_text(errors="replace")
        for table in snapshot_counts:
            if re.search(r"(?i)\b(?:FROM|JOIN|INTO|UPDATE)\s+"+re.escape(table)+r"\b", text):
                source.setdefault(table,set()).add(str(php_file.relative_to(ROOT)))
    inventory=[]; dictionary=[]; gaps=[]
    for table in sorted(item["TABLE_NAME"] for item in metadata["tables"]):
        columns=[c for c in metadata["columns"] if c["TABLE_NAME"]==table]
        pk=[c["COLUMN_NAME"] for c in metadata["indexes"] if c["TABLE_NAME"]==table and c["INDEX_NAME"]=="PRIMARY"]
        fks=[f for f in metadata["fks"] if f["TABLE_NAME"]==table]
        missing=sorted({c["COLUMN_NAME"] for c in columns}-old_columns[table])
        if missing:gaps.append({"table":table,"snapshot_table_missing":table not in snapshot_counts,"canonical_columns_missing":missing})
        inventory.append({"table":table,"group":next((g for g,ts in domains.items() if table in ts),"Audit and Notifications"),
            "source_snapshot_rows":snapshot_counts.get(table,"NOT_CAPTURED"),"primary_key":json.dumps(pk),
            "foreign_keys":json.dumps(sorted({f["CONSTRAINT_NAME"] for f in fks})),
            "business_status_fields":json.dumps([c["COLUMN_NAME"] for c in columns if c["DATA_TYPE"]=="enum" or "status" in c["COLUMN_NAME"]]),
            "related_modules":json.dumps(sorted(source.get(table,set()))[:6]),
            "data_provenance":"UNKNOWN_ORIGIN for source snapshot; sandbox fixture queries are separate",
            "test_suitability":"STRUCTURE_ONLY; no operational row export"})
        for c in columns:dictionary.append({"table":table,"column":c["COLUMN_NAME"],"type":c["COLUMN_TYPE"],
            "nullable":c["IS_NULLABLE"],"default":str(c["COLUMN_DEFAULT"]),"source":"schema metadata snapshot; origin not promoted"})
    csvout(ART/"data/table_data_inventory.csv",inventory)
    csvout(ART/"data/data_dictionary.csv",dictionary)
    (ART/"data/schema_reconciliation.json").write_text(json.dumps(gaps,indent=2)+"\n")
    sandbox_accounts=sandbox_inventory(database)
    report={"source_snapshot_tables":len(snapshot_counts),"sandbox_accounts":sandbox_accounts,
        "inventory_database_class":"ISOLATED_TESTPACK_FIXTURE","canonical_tables":len(metadata["tables"]),
        "canonical_fks":len({(f["TABLE_NAME"],f["CONSTRAINT_NAME"]) for f in metadata["fks"]}),
        "sandbox_fk_orphan_total":sum(int(line.split(chr(9))[1]) for line in (EVID/"sandbox-fk-orphans.tsv").read_text().splitlines()),
        "schema_gaps":gaps,"real_personal_data_exported":False,"real_credentials_exported":False,
        "operational_writes":0,"source_batch_origin":"UNKNOWN; no classification by plausibility",
        "eprofile_storage":"Derived query over existing Core/Profile/Credential records; no invented e_profiles table"}
    (EVID/"inventory-summary.json").write_text(json.dumps(report,indent=2)+"\n")
    print("SANDBOX_INVENTORY",sandbox_accounts,"accounts;",len(snapshot_counts),"source snapshot tables")
