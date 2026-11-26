# TD01 schema table coverage plan

Final full2 matrix: 53/53 tables; A=31, B=3, C=19. Every C row has a concrete justification. All A/B tables are nonempty. Derived Tier B rows use production offline paths.

| Table | Tier | Rows | Rule / justification |
|---|---|---:|---|
| ai_feedbacks | A | 1 | RULE-AI_FEEDBACKS-001 |
| ai_suggestions | C | 0 | Gemini relevance requires external inference; no mock or pseudo score is permitted. |
| announcements | A | 1 | RULE-ANNOUNCEMENTS-001 |
| audit_logs | B | 1 | RULE-AUDIT_LOGS-001 |
| background_jobs | C | 0 | Production async handler can dispatch external inference/mail; no offline completed-job oracle is provided. |
| cancel_requests | A | 1 | RULE-CANCEL_REQUESTS-001 |
| code_fingerprints | C | 0 | CodePlagiarismScanner compare reads fingerprints but has no canonical offline persistence path for submission_id fingerprints. |
| copyright_ledger | C | 0 | CopyrightService.notarize incorporates PHP time() into signature; no clock injection exists, so offline signing is not reproducible. |
| council_assignments | C | 0 | Scheduling requires approved final-submission/administrative eligibility and Dean approval; no finalized defense-ready dossier is emitted by this dataset. See Submission and Defense application gates. |
| council_members | A | 3 | RULE-COUNCIL_MEMBERS-001 |
| councils | A | 1 | RULE-COUNCILS-001 |
| defense_council_members | C | 0 | Scheduling requires approved final-submission/administrative eligibility and Dean approval; no finalized defense-ready dossier is emitted by this dataset. See Submission and Defense application gates. |
| defense_councils | A | 1 | RULE-DEFENSE_COUNCILS-001 |
| defense_schedules | C | 0 | Scheduling requires approved final-submission/administrative eligibility and Dean approval; no finalized defense-ready dossier is emitted by this dataset. See Submission and Defense application gates. |
| defenses | C | 0 | Scheduling requires approved final-submission/administrative eligibility and Dean approval; no finalized defense-ready dossier is emitted by this dataset. See Submission and Defense application gates. |
| document_signatures | C | 0 | Signature workflow requires actual signer image/artifact and chained hashes; no canonical reproducible offline signed-artifact path is supplied. |
| document_templates | A | 1 | RULE-DOCUMENT_TEMPLATES-001 |
| documents | A | 1 | RULE-DOCUMENTS-001 |
| enterprise_evaluations | C | 0 | Final enterprise evaluation requires authenticated account-to-enterprise identity; authoritative relationship is not representable in current schema. |
| enterprise_internships | A | 1 | RULE-ENTERPRISE_INTERNSHIPS-001 |
| enterprise_reviews | A | 1 | RULE-ENTERPRISE_REVIEWS-001 |
| enterprise_topics | A | 40 | RULE-ENTERPRISE_TOPICS-001 |
| enterprise_weekly_reports | A | 1 | RULE-ENTERPRISE_WEEKLY_REPORTS-001 |
| enterprises | A | 40 | RULE-ENTERPRISES-001 |
| exception_requests | A | 1 | RULE-EXCEPTION_REQUESTS-001 |
| exit_interviews | A | 1 | RULE-EXIT_INTERVIEWS-001 |
| grade_appeals | A | 1 | RULE-GRADE_APPEALS-001 |
| grades | B | 1680 | RULE-GRADES-001 |
| internship_placements | C | 0 | Accepted/signed placement workflow requires enterprise account ownership and actual production signature; no authoritative account mapping exists. |
| introduction_letters | C | 0 | Issuance requires production QR token/PDF workflow; no frozen offline issuance API is present. |
| jobs | C | 0 | Production queue payload/handler execution is not frozen offline; pending jobs must not trigger external workers. |
| mail_queue | C | 0 | Sending pipeline requires email transport; no synthetic sent-message evidence is fabricated. |
| notifications | A | 1 | RULE-NOTIFICATIONS-001 |
| password_resets | C | 0 | Production recovery token issuance and email dispatch are not an offline fixture pipeline; no fabricated token. |
| plagiarism_scans | C | 0 | Similarity/report requires actual analysis; generation must not invoke providers or invent a plagiarism score. |
| preferences | A | 1 | RULE-PREFERENCES-001 |
| registration_rounds | A | 6 | RULE-REGISTRATION_ROUNDS-001 |
| registrations | A | 1800 | RULE-REGISTRATIONS-001 |
| research_achievements | C | 0 | Approval points require finalized supported achievement evidence/type relationship; dataset supplies no verified research achievement. |
| reviews | A | 1 | RULE-REVIEWS-001 |
| security_vault_logs | C | 0 | Must derive from an actual redaction/audit hash pipeline; no real student content or fabricated hash is used. |
| skills | A | 4 | RULE-SKILLS-001 |
| submissions | A | 1 | RULE-SUBMISSIONS-001 |
| system_settings | A | 1 | RULE-SYSTEM_SETTINGS-001 |
| thesis_milestones | A | 1 | RULE-THESIS_MILESTONES-001 |
| topic_applications | A | 1 | RULE-TOPIC_APPLICATIONS-001 |
| topic_change_requests | A | 1 | RULE-TOPIC_CHANGE_REQUESTS-001 |
| topic_transfer_requests | A | 1 | RULE-TOPIC_TRANSFER_REQUESTS-001 |
| topics | A | 2340 | RULE-TOPICS-001 |
| tsa_records | C | 0 | Production TSAProof requires external timestamp authority; no TSA token/proof is fabricated. |
| user_skills | A | 3000 | RULE-USER_SKILLS-001 |
| users | B | 3134 | RULE-USERS-001 |
| weekly_reports | A | 22627 | RULE-WEEKLY_REPORTS-001 |
