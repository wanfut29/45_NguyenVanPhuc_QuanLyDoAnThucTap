# Quota precedence review

The previously reported T1 > T2 > T3 strategy was not implemented at audited HEAD 9d96095. Runtime used explicit per-lecturer private configuration. A new pure resolver implements conditional precedence, not unconditional override priority.

1. Admit the exact version and purpose with validity/conflict checks.
2. Require known employment class and an exact reviewed rank token. FULL_TIME and PART_TIME are distinct; VISITING and unknown ranks are not inferred from names or DB defaults.
3. Determine the applicable per-track policy bound. No council-count cap is extrapolated from supervision counts.
4. An individual override must bind lecturer, track, policy ID/version, approval scope, approved authority, reference and effective dates. Exceedance additionally needs an explicit maximum and permission; otherwise quota is null, with conflict/unauthorized explanation.
5. Without a valid override, use the applicable rank/employment bound. Display any disagreement with the legacy DB value; never update it.
6. Only if no rank bound applies, an explicitly versioned fallback limit plus identity/track/version/date-verified legacy provenance may admit a DB value. Missing bounds or raw `max_students_quota=5` yield UNKNOWN_QUOTA.

Every resolution returns policy ID/version/status/source, quota scope, tier, conflicts, bound, purpose and explanation. An observed draft is not a mandatory institutional rule merely because its numbers are in a table. Current reconciled records cannot pass operational admission.

## Scope comparability
The draft limit is per Academic Council, while current read models are scoped by faculty/round. These contexts are not proven equivalent by their names. ResolveWorkloadPolicy requires explicit reviewed faculty/round -> council scope evidence. Without it, counts remain visible but ratio/overload comparison is NOT_VERIFIABLE. A verified narrower quota may show a known excess while another component remains unknown; unknown components never become zero. Weighted score stays null when any required quota is unavailable.

## Deliberate limitations
- No approved actual employment/visiting-lecturer source was supplied.
- No council workload cap or technical weight approval was discovered.
- Domain evidence flags do not validate signatures or a Rector identity. Agent B's authenticated provisioning must supply the evidence.
- No existing Academic Core quota/eligibility mutation or schema is changed.
- Unversioned legacy WorkloadPolicy callers retain technical calculations for compatibility, but outputs explicitly label UNVERSIONED_ADVISORY_CONFIGURATION / institutional_assurance NOT_VERIFIABLE. This is not production approval. Agent B must wire the versioned resolver before regulatory RC1 can close.
