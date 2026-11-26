# E-Profile actor UX matrix
Evidence: EPROFILE_MULTI_ACTOR_CLOSEOUT_02. All browser/database fixtures are SYNTHETIC, not school records.

| Actor | Actual backend authority | Projection/actions | Verification |
|---|---|---|---|
| Student | Active authenticated account; own student ID only | Own academic read model; existing owner credential route; HTML print; personal profile remains separate | HTTP foreign ID 403, malformed ID 400, own ID 200; browser own/foreign/empty |
| Lecturer | Actual registration lecturer assignment or accepted internship assignment | Allowed registration/internship IDs only; GPA/credits omitted; no grade/approval/issuance actions | Assigned HTTP/browser 200; unassigned student/account 403 |
| Secretary | Existing ProfileProjectionPolicy ACADEMIC_MANAGEMENT unrestricted read | Current management read-only page; browser print honestly labelled | HTTP/browser 200. Faculty/department restriction NOT_SUPPORTED; no new mapping inferred |
| Dean | Existing ProfileProjectionPolicy ACADEMIC_MANAGEMENT unrestricted read | Current management read-only page; no new approval action | HTTP/browser 200. Faculty/department restriction NOT_SUPPORTED |
| Admin | Existing ACADEMIC_MANAGEMENT read | Neutral schema/authority diagnostics; no academic decision control | HTTP/browser; student/lecturer cannot access admin page |
| Public verifier | Existing strict token/allowed-proof contracts, not a session role | Minimal published credential/letter/proof result; no private profile route | Unknown/unissued/invalid rejected; QR public HTTP and Trust unit regression |

Source: src/modules/Profile/Application/ProfileProjectionPolicy.php, Infrastructure/SqlProfileAccessQuery.php, Application/GetElectronicAcademicProfile.php, Presentation/AcademicCredentialBridge.php, Infrastructure/SqlAcademicCredentialRepository.php.
Staff credential status is NOT_AVAILABLE in this view, because the existing feature route supplies no credential projection. This is not BUILDING or an issuance claim. Owner credential access remains supported. No staff credential issuance or new access grant was introduced.
