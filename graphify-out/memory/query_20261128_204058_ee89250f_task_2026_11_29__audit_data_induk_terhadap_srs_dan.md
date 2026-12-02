---
type: "query"
date: "2026-11-28T20:40:58.724784+00:00"
question: "TASK 2026-11-29: Audit Data Induk terhadap SRS dan perbaikan 4 celah"
contributor: "graphify"
outcome: "useful"
source_nodes: ["SchoolDuplicates", "Schools", "EnrollmentForms", "SchoolClasses", "ProgramAssignments", "TutorRules"]
---

# Q: TASK 2026-11-29: Audit Data Induk terhadap SRS dan perbaikan 4 celah

## Answer

Validasi sekolah ganda kini di server dengan rumus SRS (identik atau beda <=2 huruf pada kabupaten/kota sama), sekolah nonaktif ditolak pada kelas/formulir/penetapan baru (SCHOOL_INACTIVE), koordinat tentor wajib. Test ditulis belum dijalankan. Detail: docs/graphify/log/2026-11-29-data-induk-audit-srs.md

## Outcome

- Signal: useful

## Source Nodes

- SchoolDuplicates
- Schools
- EnrollmentForms
- SchoolClasses
- ProgramAssignments
- TutorRules