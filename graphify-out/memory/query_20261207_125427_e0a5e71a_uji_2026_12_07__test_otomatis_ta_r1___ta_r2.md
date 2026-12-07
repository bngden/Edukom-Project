---
type: "query"
date: "2026-12-07T12:54:27.365610+00:00"
question: "UJI 2026-12-07: test otomatis TA-R1 + TA-R2"
contributor: "graphify"
outcome: "corrected"
correction: "Jangan campur @php sebaris dengan blok @php"
source_nodes: ["StudentImport", "SchoolController", "peserta-kelas.blade.php"]
---

# Q: UJI 2026-12-07: test otomatis TA-R1 + TA-R2

## Answer

319/9 gagal lalu 272/0 setelah perbaikan: view peserta-kelas @php sebaris, baris judul CSV terbaca ulang, docblock deactivate tak tertutup, test NPSN. Detail: docs/graphify/log/2026-12-07-uji-ta-r1-ta-r2.md

## Outcome

- Signal: corrected
- Correction: Jangan campur @php sebaris dengan blok @php

## Source Nodes

- StudentImport
- SchoolController
- peserta-kelas.blade.php