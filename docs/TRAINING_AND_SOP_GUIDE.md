# Training Matrix & SOP Module Guide

## Overview

This portal has two interconnected quality modules:

1. **SOP Master** — Central controlled library of Standard Operating Procedures with version control and approval workflow.
2. **Training Matrix & Records** — Tracks who needs what training/SOP acknowledgement, with evidence records and compliance status.

---

## 1. SOP Master Module

### Purpose
Manages the full lifecycle of SOPs from draft through to superseded/obsolete, with e-signature approval gates and version control.

### Database Table
- `sops` — Main SOP master records

### Key Concepts
- **SOP Number** — Unique identifier (e.g. `SOP-001`)
- **Version** — Semantic versioning (e.g. `1.0`, `2.1`)
- **Content Hash** — SHA-256 hash of SOP file + metadata. Changes to the file or metadata invalidate previous signoffs.
- **Status Flow** — `draft` → `under_review` → `approved` → `effective` → `superseded`/`obsolete`
- **Site Scope** — Each SOP is tied to a site via `site_id` and `applicable_site`
- **Full E-Sign** — Some critical SOPs require a Signature Profile + e-signature to complete signoff

### Permissions
| Action | Permission Key |
|--------|---------------|
| View SOPs | `sops` → `view` |
| Create SOP | `sops` → `create` |
| Edit SOP | `sops` → `edit` |
| Void SOP | `sops` → `void` |
| Export CSV | `sops` → `export` |

### How to Use

#### 1.1 Create a New SOP
1. Go to **SOPs** → **New SOP**
2. Fill in:
   - **SOP Number** — Auto-generated (e.g. `SOP-001`)
   - **Title** — Full SOP title
   - **Version** — Start at `1.0`
   - **Effective Date** — Date the SOP becomes active
   - **Review Date** — Next scheduled review (usually +1 year)
   - **Author** — Person responsible
   - **Site** — Which site this applies to
   - **Applicable Site** — Woodhall / Grovehill / Both
   - **Applicable Roles** — Comma-separated roles (warehouse, qa, rp, etc.)
   - **SOP File** — Upload PDF/DOC/DOCX (max 20MB)
   - **Requires Full E-Sign** — Check if this SOP needs cryptographic e-signature
3. Status must start as `Draft` or `Under Review`
4. Click **Create**

#### 1.2 Advance SOP Status
1. Open the SOP → **View**
2. Click **Advance Status** dropdown
3. Select next status:
   - `Draft` → `Under Review` (no e-sign required)
   - `Under Review` → `Approved` (requires e-signature)
   - `Approved` → `Effective` (requires e-signature)
   - `Effective` → `Superseded` (requires selecting the superseding SOP)
4. If e-sign is required:
   - Select your **Signature Profile**
   - Enter your **Signature Phrase**
   - Enter your **Account Password**
5. Click **Advance**

#### 1.3 Issue a New Version
When an SOP needs updating:
1. Open the SOP → **View**
2. Enter new version number (e.g. `2.0`) in **Issue New Version**
3. Add a **Change Note**
4. Click **Issue New Version**
5. The old version is automatically marked `Superseded`
6. A new draft version is created
7. **Re-sign tasks** are automatically queued for everyone who completed the previous version

#### 1.4 Historic SOP Import
For bulk importing old SOPs:
1. Go to **SOPs** → **Historic Import**
2. Download the CSV template
3. Fill in: `sop_number`, `title`, `version`, `effective_date`, `review_date`, `author`, `status`, `supersedes_version`, `change_history`, `site_id`, `applicable_site`, `applicable_roles`
4. Upload CSV or paste content
5. Run **Dry Run** first to validate
6. If OK, run live import

---

## 2. Training Matrix Module

### Purpose
Tracks training requirements for staff based on their role and site assignment. The matrix is the "plan" — it shows who should have what training.

### Database Tables
- `training_matrix` — Staff training requirements (the matrix)
- `training_requirements` — Catalog of available training/SOP requirements
- `training_role_site_rules` — Rules that auto-generate matrix rows
- `training_records` — Evidence of completed training
- `sop_signoffs` — SOP read-and-sign acknowledgements

### Key Concepts

#### 2.1 Training Requirements Catalog
The catalog defines **what** training/SOPs exist in the system.

| Field | Description |
|-------|-------------|
| Code | Unique code (e.g. `TRAIN-001`, `SOP-COLD`) |
| Title | Full title |
| Type | `SOP`, `Training`, or `Certificate` |
| SOP | Link to an existing SOP (for SOP-type requirements) |
| Default Due Days | Days until due from creation (default: 30) |
| Refresher Days | Days until refresher training due (default: 365) |

#### 2.2 Role × Site Rules
Rules automatically assign requirements to staff based on:
- **Role** — `admin`, `rp`, `manager`, `staff`
- **Site** — Specific site or blank (all assigned sites)
- **Requirement** — Which catalog item to assign

#### 2.3 Training Matrix
The matrix is the actual list of requirements assigned to specific staff members.

| Field | Description |
|-------|-------------|
| Staff | User assigned |
| Role Snapshot | Role at time of assignment |
| Site | Site scope |
| Requirement Type | `sop` or `training` |
| SOP | Linked SOP (for SOP-type) |
| Training Title | Auto-generated from rule or manual |
| Due Date | When training should be completed |
| Completed Date | When it was actually completed |
| Refresher Due | Next refresher date |
| Status | `required`, `scheduled`, `completed`, `overdue`, `not_applicable`, `void` |

#### 2.4 SOP Read & Sign
For SOP-type matrix requirements, a signoff record is automatically created. This is the staff member's acknowledgement that they have read and understood the SOP.

| Field | Description |
|-------|-------------|
| Staff | User signing |
| SOP | Which SOP |
| Matrix | Linked matrix requirement |
| Due Date | When signoff is due |
| Read Date | When they read it |
| E-Signature | Acknowledge or full e-sign |
| Status | `pending`, `completed`, `overdue`, `void` |

#### 2.5 Training Records
Evidence of completed training (certificates, attendance records, etc.).

| Field | Description |
|-------|-------------|
| Staff | Who was trained |
| Matrix | Linked matrix requirement |
| Site | Where training occurred |
| Training Title | Title of training |
| Training Date | When it happened |
| Trainer Name | Who delivered it |
| Training Type | `internal` or `external` |
| Certificate File | Uploaded certificate/evidence |
| Next Review Date | When refresher is due |
| Status | `pending`, `completed`, `void` |

### Status Workflows

#### Matrix Status
```
required → scheduled → completed
    ↓         ↓
  overdue ←──┘
    ↓
not_applicable / void
```

#### Record Status
```
pending → completed
```

#### Signoff Status
```
pending ↔ completed
    ↓
  void
```

### Permissions
| Action | Permission Key |
|--------|---------------|
| View Matrix | `training_matrix` → `view` |
| Create Matrix | `training_matrix` → `create` |
| Edit Matrix | `training_matrix` → `edit` |
| Void Matrix | `training_matrix` → `void` |
| View Records | `training_records` → `view` |
| Create Records | `training_records` → `create` |
| Edit Records | `training_records` → `edit` |
| Void Records | `training_records` → `void` |
| View Signoffs | `sop_signoffs` → `view` |
| Create Signoffs | `sop_signoffs` → `create` |
| Edit Signoffs | `sop_signoffs` → `edit` |
| Void Signoffs | `sop_signoffs` → `void` |

---

## 3. How to Use — Step by Step

### Step 1: Set Up Training Requirements Catalog
1. Go to **Training** → **Requirements**
2. Click **New Requirement**
3. Create catalog items:
   - **SOP-type** — Links to an existing SOP. When assigned, automatically creates SOP Read & Sign tasks.
   - **Training-type** — Generic training requirement.
   - **Certificate-type** — For certification tracking.

### Step 2: Create Role × Site Rules
1. Go to **Training** → **Role × Site Rules**
2. Click **New Rule**
3. Define:
   - **Role** — e.g. `warehouse`, `qa`, `rp`
   - **Site** — Specific site or blank for all
   - **Requirement** — Select from catalog
4. Click **Create**
5. Repeat for all role/site combinations

### Step 3: Apply Rules to Generate Matrix
1. Go to **Training** → **Training Matrix**
2. Click **Apply Rules**
3. The system expands all active rules into individual matrix rows for matching staff
4. Existing rows are skipped (no duplicates)

### Step 4: Manage Training Matrix
- **View** all staff training requirements
- **Create Record** — Generate a training record from a matrix requirement
- **Advance Status** — Move requirements through the workflow
- **Void** — Soft-void with mandatory reason (no hard delete)

### Step 5: SOP Signoffs
- For SOP-type matrix requirements, signoff tasks are auto-created
- Staff complete signoffs via **SOP Read & Sign**
- Two modes:
  - **Acknowledge** — "I have read and understood" + name stamp + password
  - **Full E-Sign** — Signature Profile + phrase + password (for critical SOPs)
- **Hash Mismatch Warning** — If the SOP content hash has changed since signoff, the row is highlighted in yellow

### Step 6: Training Records (Evidence)
- Staff or managers create training records as evidence
- Can be pre-filled from a matrix requirement
- Upload certificates, set review dates
- Records can be linked back to matrix requirements

---

## 4. Integration Between SOP and Training

### Automatic Linking
When a Training Requirement is of type `SOP`:
1. It links to a specific SOP in the master library
2. When a matrix row is created for this requirement, a `sop_signoffs` record is auto-created
3. The signoff is bound to the SOP's `content_hash` at creation time
4. If the SOP is later updated (new version issued), the hash changes
5. Previous signoffs show a **hash mismatch** warning
6. New signoff tasks are queued for re-signing

### SOP Version Changes Trigger Training Actions
When **Issue New Version** is used on an SOP:
1. Old SOP → `Superseded`
2. New SOP → `Draft` (then needs approval/effective flow)
3. All staff who completed the old version get **pending signoff tasks** for the new version

---

## 5. Common Workflows

### Workflow A: New Staff Onboarding
1. HR creates user account with role and site assignments
2. Manager goes to **Training Matrix** → **Apply Rules**
3. Matrix rows are auto-created for the new staff member
4. Staff complete training and SOP signoffs
5. Manager creates Training Records as evidence

### Workflow B: New SOP Release
1. QA creates new SOP in `Draft`
2. SOP goes through `Under Review` → `Approved` (with e-sign) → `Effective`
3. Manager adds SOP to Training Requirements catalog
4. Manager creates Role × Site Rules for the new requirement
5. Manager clicks **Apply Rules** to assign to all matching staff
6. Staff receive SOP signoff tasks
7. Staff complete signoffs (acknowledge or e-sign)
8. Matrix requirement auto-marks as `completed`

### Workflow C: SOP Update
1. QA opens existing SOP → **Issue New Version**
2. Old version → `Superseded`
3. New version → `Draft`
4. New version goes through approval flow
5. All previous signers get re-sign tasks
6. Matrix shows hash mismatch until re-signed

### Workflow D: External Training
1. Staff completes external training course
2. Manager creates **Training Record** (not from matrix, or linked to matrix)
3. Uploads certificate
4. Sets next review date
5. Record status = `completed`

---

## 6. GDPR / Compliance Notes

- **No hard deletes** — All records use soft-void with mandatory reason
- **Audit trail** — All status changes are logged via `AuditService`
- **Content hash** — SOP signoffs are cryptographically bound to the exact SOP version
- **E-signature** — Required for critical SOPs, uses stored signature profiles
- **Site scoping** — All data is filtered by site access permissions
- **Status workflow enforcement** — Cannot skip status steps (e.g. cannot go from `Draft` directly to `Effective`)

---

## 7. Troubleshooting

### Issue: Matrix rows not auto-creating
- Check that Role × Site Rules are `Active`
- Check that Training Requirements are `Active`
- Check that users have the correct `role` in the `users` table
- Check that users have active site assignments in `user_site_assignments`

### Issue: Cannot mark matrix as completed
- For SOP-type requirements: ensure SOP Read & Sign is completed first
- Ensure staff and training title are filled in

### Issue: SOP signoff shows hash mismatch
- The SOP file or metadata has changed since the signoff was created
- Staff need to re-read and re-sign the updated SOP

### Issue: Cannot advance SOP status
- Check the status transition rules (forward path only)
- Draft → Under Review → Approved → Effective
- Cannot skip steps

---

## 8. URL Routes

| Route | Action | Description |
|-------|--------|-------------|
| `/sops` | `SopController::indexAction` | SOP list |
| `/sop/create` | `SopController::addAction` | New SOP |
| `/sop/{id}/edit` | `SopController::editAction` | Edit SOP |
| `/sop/{id}` | `SopController::viewAction` | View SOP |
| `/sop/import` | `SopController::importAction` | Historic import |
| `/training-matrix` | `TrainingController::matrixAction` | Matrix list |
| `/training-matrix/create` | `TrainingController::matrixAddAction` | New matrix row |
| `/training-matrix/{id}/edit` | `TrainingController::matrixEditAction` | Edit matrix row |
| `/training-records` | `TrainingController::recordsAction` | Records list |
| `/training-record/create` | `TrainingController::recordAddAction` | New record |
| `/training-record/{id}/edit` | `TrainingController::recordEditAction` | Edit record |
| `/sop-signoffs` | `TrainingController::signoffsAction` | Signoff list |
| `/sop-signoff/create` | `TrainingController::signoffAddAction` | New signoff |
| `/sop-signoff/{id}/edit` | `TrainingController::signoffEditAction` | Edit signoff |
| `/training-requirements` | `TrainingController::requirementsAction` | Requirements catalog |
| `/training-requirement/create` | `TrainingController::requirementAddAction` | New requirement |
| `/training-role-rules` | `TrainingController::rulesAction` | Role × Site rules |
| `/training-role-rule/create` | `TrainingController::ruleAddAction` | New rule |

---

*Document generated: 2026-08-12*
