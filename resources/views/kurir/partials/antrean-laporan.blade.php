{{-- Antrean luring laporan kendala (KR-04): isian + foto terkompresi disimpan di IndexedDB lalu dikirim saat sambungan kembali. --}}
<script>
    (function () {
        if (window.__issueQueue) return;
        var SEND = @json($sendUrl), CSRF = @json($csrf), DB = 'edukom-kurir', STORE = 'laporan';
        function open() {
            return new Promise(function (ok, no) {
                var r = indexedDB.open(DB, 1);
                r.onupgradeneeded = function () { r.result.createObjectStore(STORE, { keyPath: 'client_token' }); };
                r.onsuccess = function () { ok(r.result); }; r.onerror = function () { no(r.error); };
            });
        }
        function tx(mode, fn) {
            return open().then(function (db) { return new Promise(function (ok, no) { var t = db.transaction(STORE, mode), s = t.objectStore(STORE), q = fn(s); t.oncomplete = function () { ok(q && q.result); }; t.onerror = function () { no(t.error); }; }); });
        }
        var Q = {
            add: function (item) { return tx('readwrite', function (s) { return s.put(item); }); },
            all: function () { return tx('readonly', function (s) { return s.getAll(); }); },
            del: function (k) { return tx('readwrite', function (s) { return s.delete(k); }); },
            send: async function (item) {
                var fd = new FormData();
                ['device_id', 'category_id', 'description', 'client_token', 'client_created_at', 'assignment_unit_id'].forEach(function (k) { if (item[k]) fd.append(k, item[k]); });
                fd.append('photo', item.photo, 'foto.jpg');
                var res = await fetch(SEND, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd, credentials: 'same-origin' });
                var j = await res.json().catch(function () { return {}; });
                return { ok: res.ok, status: res.status, json: j };
            },
            flush: async function () {
                var items = await Q.all(), sent = 0;
                for (var i = 0; i < items.length; i++) {
                    try {
                        var r = await Q.send(items[i]);
                        if (r.ok || (r.status >= 400 && r.status < 500 && r.status !== 419 && r.status !== 401)) { await Q.del(items[i].client_token); sent++; }
                        else if (r.status === 419 || r.status === 401) break;
                    } catch (e) { break; }
                }
                Q.render(); return sent;
            },
            render: async function () {
                var box = document.querySelector('[data-pending-box]'); if (!box) return;
                var items = await Q.all(); box.hidden = items.length === 0;
                box.querySelector('[data-pending-count]').textContent = items.length;
                var ul = box.querySelector('[data-pending-items]'); ul.innerHTML = '';
                items.forEach(function (it) { var li = document.createElement('li'); li.className = 'rounded-control bg-white px-3 py-2 text-[14px]'; li.textContent = (it.label || 'Perangkat') + ' · ' + (it.description || '').slice(0, 60); ul.appendChild(li); });
            }
        };
        window.__issueQueue = Q;
        window.addEventListener('online', function () { Q.flush(); });
        document.addEventListener('DOMContentLoaded', function () { Q.render(); if (navigator.onLine) Q.flush(); var b = document.querySelector('[data-flush]'); if (b) b.addEventListener('click', function () { Q.flush(); }); });
    })();
</script>
