# M8 Intelligence Data Lineage & Ingestion Pipeline

This document specifies the end-to-end data lifecycle, PII stripping, canonical text normalization, vector representation, and embedding versioning for all AI features in Smart-Thesis.

---

## 1. End-to-End Lineage Flow

```text
+-------------------------------------------------------------+
|               Authoritative Core MySQL Tables               |
|            topics, users, user_skills, registrations        |
+-------------------------------------------------------------+
                               |
                               v (Read-Only Projection)
+-------------------------------------------------------------+
|                 Intelligence Read Models                     |
|           TopicIntelligenceView, LecturerIntelligenceView   |
+-------------------------------------------------------------+
                               |
                               v
+-------------------------------------------------------------+
|                      PII Redaction Vault                    |
|       Stripping Student Names, IDs, Emails, Phone, Grades   |
+-------------------------------------------------------------+
                               |
                               v
+-------------------------------------------------------------+
|                     Text Normalization                      |
|       NFC Unicode, Lowercasing, Whitespace Collapse, Chunks |
+-------------------------------------------------------------+
                               |
                               v
+-------------------------------------------------------------+
|                     Vector Embedding Engine                 |
|       Gemini Embedding 2 (768/1536/3072) / Local E5         |
+-------------------------------------------------------------+
                               |
            +------------------+------------------+
            |                                     |
            v                                     v
+-----------------------+             +-----------------------+
|  Qdrant Vector DB     |             |  MySQL Metadata Table |
|  - point_id (UUID)    |             |  - embedding_id       |
|  - vector [float]     |             |  - content_hash       |
|  - payload (topic_id) |             |  - model_code, dim    |
+-----------------------+             |  - generated_at       |
                                      +-----------------------+
```

---

## 2. Intelligence Read Models (Data Minimization)

In adherence to GDPR Article 5(1)(c) and institutional data governance, no student personal identifiers or evaluation grades are ever exposed to the Intelligence subsystem.

### Read Model 1: `TopicIntelligenceView`
```php
final class TopicIntelligenceView
{
    public function __construct(
        public readonly int $topicId,
        public readonly string $title,
        public readonly string $description,
        public readonly string $type,
        public readonly ?string $skillRequirements,
        public readonly int $version
    ) {}
}
```

### Read Model 2: `LecturerIntelligenceView`
```php
final class LecturerIntelligenceView
{
    public function __construct(
        public readonly int $lecturerId,
        public readonly string $academicTitle,
        public readonly string $department,
        public readonly int $maxQuota,
        public readonly int $currentLoad,
        public readonly array $skillKeywords,
        public readonly array $historicalApprovedTopicTitles
    ) {}
}
```

---

## 3. Text Normalization & Structured Assembly

Before invoking embedding models, the raw input undergoes deterministic normalization:

1. **Unicode Normalization**: Convert all Vietnamese text to **Unicode Normalization Form C (NFC)** to eliminate combining diacritic discrepancies.
2. **Whitespace Collapsing**: Replace consecutive whitespace characters, linebreaks, and tabs with a single space (`[ \t\r\n]+` $\to$ `' '`).
3. **Structured Template Assembly**:
   ```text
   Title: <normalized_title>
   Abstract: <normalized_description>
   Keywords: <comma_separated_skills>
   ```
4. **Length Bounding**: Text is bounded to a maximum of 2,048 tokens to avoid silent truncation by upstream providers.

---

## 4. Embedding Content Versioning & Stale Vector Invalidation

To guarantee that vector indices remain synchronized with authoritative database updates:

1. For each topic document $D$, compute:
   $$\text{content\_hash} = \text{SHA-256}(\text{normalized\_title} \parallel \text{normalized\_description} \parallel \text{model\_code} \parallel \text{dimension})$$
2. Upon topic modification in Core, a background worker computes $\text{content\_hash}_{\text{new}}$.
3. If $\text{content\_hash}_{\text{new}} \ne \text{content\_hash}_{\text{stored}}$:
   - The stored embedding record is flagged as `STALE`.
   - A background job re-indexes the document asynchronously.
   - Vector points in Qdrant are overwritten idempotently using deterministic UUIDs derived from `(topic_id, model_code, dimension)`.
