---
type: "query"
date: "2026-11-28T20:55:10.664061+00:00"
question: "TASK 2026-11-29: /simplify Data Induk Admin"
contributor: "graphify"
outcome: "useful"
source_nodes: ["Schools", "Tutors", "NameNormalizer", "SchoolDuplicates", "StudentEnrollments", "AdminMenu"]
---

# Q: TASK 2026-11-29: /simplify Data Induk Admin

## Answer

Aturan hapus dipusatkan di Schools::canDelete/Tutors::canDelete, helper NameNormalizer::squish/blankToNull menggantikan salinan privat, tanggal/km lewat App\Support\Format, eager load dirapikan (N+1 formulir perbaikan hilang), kode mati dibuang. Refactor besar dan yang butuh file bersama dicatat, belum dikerjakan. Detail: docs/graphify/log/2026-11-29-simplify-data-induk.md

## Outcome

- Signal: useful

## Source Nodes

- Schools
- Tutors
- NameNormalizer
- SchoolDuplicates
- StudentEnrollments
- AdminMenu