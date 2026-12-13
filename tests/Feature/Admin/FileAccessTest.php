<?php

it('berkas tidak dapat dibuka lewat tautan langsung tanpa masuk ke sistem (AC-AD-38.2)', function () {
    foreach (['/api/v1/document-reviews/1/file', '/api/v1/device-issues/1/photo', '/api/v1/payroll/slips/1/download', '/api/v1/schools/1/cooperations/1/mous/1'] as $url) {
        $this->getJson($url)->assertUnauthorized();
    }
    foreach (['/admin/verifikasi-dokumen/1/berkas', '/admin/laporan-kendala/1/foto', '/admin/sekolah-mitra/1/kerja-sama/1/mou/1'] as $url) {
        $this->get($url)->assertRedirect('/login');
    }
});
