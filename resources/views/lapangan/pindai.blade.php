<x-layouts.lapangan title="Pindai QR" active="pindai">
    <div class="flex flex-col gap-4" data-scanner data-lookup="{{ route($p.'.pindai.cari') }}" data-profile="{{ url('/p') }}">
        <section class="rounded-card border border-line bg-white p-4">
            <div data-camera-box hidden class="mb-3 overflow-hidden rounded-card bg-black">
                <video data-video playsinline muted class="aspect-square w-full object-cover"></video>
            </div>
            <p data-camera-note class="text-muted">Arahkan kamera ke label QR pada perangkat.</p>
            <button type="button" data-camera-start class="btn btn-primary mt-3 min-h-12 w-full justify-center" hidden><x-icon name="photo_camera" class="size-5" />Buka kamera</button>
        </section>

        <form method="POST" action="{{ route($p.'.pindai.cari') }}" class="flex flex-col gap-3 rounded-card border border-line bg-white p-4" novalidate>
            @csrf
            <label class="flex flex-col gap-1.5"><span class="font-medium">Atau ketik kode aset</span>
                <input name="code" value="{{ old('code') }}" required maxlength="300" autocomplete="off" autocapitalize="characters" placeholder="mis. EDK-000001" class="field min-h-12 text-base" data-code>
                @error('code')<span class="text-caption text-danger">{{ $message }}</span>@enderror
            </label>
            <button type="submit" class="btn btn-primary min-h-12 justify-center">Buka profil perangkat</button>
        </form>
    </div>
    <script>
        (function () {
            var root = document.querySelector('[data-scanner]');
            if (!root) return;
            var start = root.querySelector('[data-camera-start]'), note = root.querySelector('[data-camera-note]');
            var box = root.querySelector('[data-camera-box]'), video = root.querySelector('[data-video]');
            var form = root.querySelector('form'), input = root.querySelector('[data-code]');
            var supported = 'BarcodeDetector' in window && navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.isSecureContext;
            if (!supported) {
                note.textContent = 'Kamera tidak tersedia di peramban atau sambungan ini. Ketik kode aset yang tertera pada label.';
                return;
            }
            start.hidden = false;
            var stream = null, stopped = false;
            start.addEventListener('click', async function () {
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                } catch (e) {
                    note.textContent = 'Izin kamera ditolak. Izinkan kamera di pengaturan peramban, atau ketik kode aset.';
                    return;
                }
                video.srcObject = stream; box.hidden = false; start.hidden = true; await video.play();
                var detector = new BarcodeDetector({ formats: ['qr_code'] });
                (async function loop() {
                    if (stopped) return;
                    try {
                        var codes = await detector.detect(video);
                        if (codes.length) {
                            stopped = true; stream.getTracks().forEach(function (t) { t.stop(); });
                            input.value = codes[0].rawValue; form.submit(); return;
                        }
                    } catch (e) { /* lanjut mencoba */ }
                    setTimeout(loop, 250);
                })();
            });
        })();
    </script>
</x-layouts.lapangan>
