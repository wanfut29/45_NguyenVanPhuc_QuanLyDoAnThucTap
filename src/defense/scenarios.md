# System Defense Scenarios Guide

This document is your "cheat sheet" for the live demonstration during your thesis defense report (hội đồng báo cáo).

## 1. Demo Infrastructure Check
Before starting the presentation, run this script to ensure all systems are green:
```bash
php scripts/defense_healthcheck.php
```

## 2. Role-Based Login Scenarios

### [Scenario A] Executive Oversight (The Dean)
- **Objective**: Show macro-level monitoring and high-level approvals.
- **Login**: 
  - Username: `dean`
  - Password: `123456`
- **What to show**:
  1. The **Executive Dashboard** with the "Doughnut Chart" of registration statuses.
  2. The **Audit Case Timeline** showing system-wide transparency.
  3. The **Excel Export** capability for administrative records.

### [Scenario B] AI Recommendation (The Student)
- **Objective**: Show how AI helps students find topics based on their expertise.
- **Login**:
  - Username: `B2012345` (Replace with a real MSSV from `admin/users.php`)
  - Password: `123456`
- **What to show**:
  1. **AI Recommendations** page: Explain that the system uses Gemini Vector Embeddings to match student profiles to topics semantically.
  2. **Topic Search**: Type a keyword (e.g., "Web") and show the real-time filtering.

### [Scenario C] Integrity & Plagiarism (The Lecturer/Admin)
- **Objective**: Demonstrate the "Security & Integrity" core feature.
- **Run this demo script**:
  ```bash
  php scripts/demo_integrity.php
  ```
- **What to show**:
  1. Explain that the system detected **70%+ similarity** between Two theses even if the wording was slightly changed.
  2. Mention the use of **Winnowing Algorithm** for source code and **Cosine Similarity** for text.

## 3. High Performance Showcase
If the committee asks about "Scaling" (5,000 students):
- Run the benchmark:
  ```bash
  php scripts/demo_performance.php
  ```
- Result: Show that the system matches thousands of records in **under 50ms** using Matrix Vectorization.

---
*Note: Ensure your XAMPP Apache and MySQL are running and the `.env` file contains a valid GOOGLE_API_KEY.*
