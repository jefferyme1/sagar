# Legal Pack Stubs — Commercial Pilot

**Templates only — not legal advice.** Engage qualified counsel for UK wholesale / GDP deployments.

## 1. Software Licence Agreement (stub outline)

- **Licence grant**: non-exclusive, non-transferable, single-tenant use.
- **Restrictions**: no reverse engineering, no multi-tenant resale, no removal of copyright notices.
- **Ownership**: vendor retains IP; customer owns business data entered.
- **Warranty disclaimer**: software provided "as is"; not MHRA-approved; does not guarantee GDP compliance.
- **Limitation of liability**: cap at fees paid in preceding 12 months (adjust per counsel).
- **Term / termination**: on breach, non-payment, or end of pilot; data export per `CUSTOMER_EXPORT_OFFBOARDING.md`.

## 2. Data Processing Agreement (stub outline)

- **Roles**: customer = Controller; vendor = Processor (if vendor hosts) or customer self-hosts (Processor N/A).
- **Subject matter**: GDP operational and QMS records stored in portal.
- **Sub-processors**: list hosting, backup, email providers.
- **Security**: encryption in transit (TLS), access control, backup/restore, breach notification timeline.
- **Deletion**: return or delete personal data on termination.

## 3. Service Level Agreement (stub outline)

- Reference `SUPPORT_SEVERITY_MODEL.md` for severity definitions.
- Business hours support window (e.g. Mon–Fri 09:00–17:30 UK).
- Exclusions: customer network, third-party plugins, unsupported PHP/MySQL versions.

## 4. Acceptable Use Policy (stub outline)

- Authorized users only; strong passwords; MFA for privileged roles.
- No unlawful products data; no malware uploads.
- Customer responsible for accuracy of regulatory records.

## 5. Pilot / validation addendum (stub outline)

- **Pilot scope**: modules listed in `MODULE_REGISTRY.md` Commercial Pilot section.
- **Validation**: customer-owned IQ/OQ/PQ; vendor provides templates under `docs/validation/`.
- **Go-live criteria**: staging UAT sign-off, backup/restore proof, System Health pass.

---

*Replace bracketed terms with customer legal name, WDA number, and contracted entity before execution.*
