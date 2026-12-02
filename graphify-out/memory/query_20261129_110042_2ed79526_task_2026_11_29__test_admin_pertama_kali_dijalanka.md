---
type: "query"
date: "2026-11-29T11:00:42.521575+00:00"
question: "TASK 2026-11-29: Test Admin pertama kali dijalankan, 11 kegagalan diperbaiki"
contributor: "graphify"
outcome: "useful"
source_nodes: ["StudentEnrollments", "StudentMatcher", "Tutors", "ProgramAssignments", "ProgramController"]
---

# Q: TASK 2026-11-29: Test Admin pertama kali dijalankan, 11 kegagalan diperbaiki

## Answer

Nama indeks migration >64 karakter membuat migrate:fresh gagal berulang; setelah diperbaiki 300 lulus 11 gagal. Diperbaiki 5 bug (activeOn siswa keluar, reason_code tutor, scoped binding cakupan program, pakai siswa yang ada) dan 5 test. Detail: docs/graphify/log/2026-11-29-test-admin-perbaikan.md

## Outcome

- Signal: useful

## Source Nodes

- StudentEnrollments
- StudentMatcher
- Tutors
- ProgramAssignments
- ProgramController