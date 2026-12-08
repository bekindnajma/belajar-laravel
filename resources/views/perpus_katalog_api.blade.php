<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katalog Buku E-Perpustakaan (Konsumen RESTful API)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 40px; }
        .card { max-width: 900px; margin: auto; background: white; padding: 28px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .header-row { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 12px; }
        h2 { margin: 0; color: #2c3e50; }
        .badge-status { background: #27ae60; color: white; padding: 6px 14px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-status.gagal { background: #e74c3c; }
        .alert { display: none; padding: 10px 14px; border-radius: 5px; font-size: 13px; margin-top: 15px; }
        .alert-sukses { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .form-row { display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
        .form-row input { flex: 1; padding: 9px; border: 1px solid #ccc; border-radius: 5px; min-width: 120px; }
        .btn-simpan { background: #3498db; color: white; border: none; padding: 9px 18px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px; }
        th { background: #2c3e50; color: white; text-align: left; padding: 10px; }
        td { padding: 10px; border-bottom: 1px solid #eee; }
        .stok-habis { color: #e74c3c; font-weight: bold; }
        .btn-hapus { background: #e74c3c; color: white; border: none; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header-row">
            <h2>Katalog Buku E-Perpustakaan</h2>
            <span class="badge-status" id="indikatorApi">API STATUS: -</span>
        </div>

        <div id="kotakPesan" class="alert"></div>

        <!-- Form tambah buku: dikirim ke POST /api/buku -->
        <form id="formBuku" class="form-row">
            <input type="text" id="kode_buku" placeholder="Kode Buku (BK-001)" required>
            <input type="text" id="judul_buku" placeholder="Judul Buku" required>
            <input type="text" id="penulis" placeholder="Penulis" required>
            <input type="number" id="stok" min="0" step="1" placeholder="Stok" required>
            <button type="submit" class="btn-simpan">+ Simpan ke API</button>
        </form>

        <!-- Tabel diisi dari response JSON GET /api/buku -->
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Penulis</th>
                    <th>Stok</th>
                    <th>Aksi API</th>
                </tr>
            </thead>
            <tbody id="tabelBodyBuku">
                <tr><td colspan="5">Memuat data dari endpoint /api/buku...</td></tr>
            </tbody>
        </table>
    </div>

    <script>
        const API_URL = '/api/buku';

        function setIndikator(status) {
            const el = document.getElementById('indikatorApi');
            el.textContent = 'API STATUS: ' + status;
            el.classList.toggle('gagal', status >= 400 || status === 'ERROR');
        }

        function tampilkanPesan(teks, sukses = true) {
            const box = document.getElementById('kotakPesan');
            box.style.display = 'block';
            box.className = 'alert ' + (sukses ? 'alert-sukses' : 'alert-error');
            box.textContent = (sukses ? '\u2713 ' : '\u2717 ') + teks;
        }

        // textContent (bukan innerHTML) -> data buku tidak dieksekusi sebagai HTML (anti Stored XSS)
        function buatSel(teks, kelas) {
            const td = document.createElement('td');
            td.textContent = teks;
            if (kelas) td.className = kelas;
            return td;
        }

        function barisPesan(teks) {
            const tr = document.createElement('tr');
            const td = buatSel(teks);
            td.colSpan = 5;
            tr.appendChild(td);
            return tr;
        }

        // GET /api/buku
        async function muatBuku() {
            const tbody = document.getElementById('tabelBodyBuku');
            try {
                const res = await fetch(API_URL, { headers: { 'Accept': 'application/json' } });
                setIndikator(res.status);
                const json = await res.json();
                tbody.replaceChildren();

                if (!json.data || json.data.length === 0) {
                    tbody.appendChild(barisPesan('Belum ada buku di dalam katalog.'));
                    return;
                }

                json.data.forEach(buku => {
                    const tr = document.createElement('tr');
                    tr.appendChild(buatSel(buku.kode_buku));
                    tr.appendChild(buatSel(buku.judul_buku));
                    tr.appendChild(buatSel(buku.penulis));
                    tr.appendChild(buatSel(buku.stok, buku.stok === 0 ? 'stok-habis' : ''));

                    const tdAksi = document.createElement('td');
                    const btn = document.createElement('button');
                    btn.className = 'btn-hapus';
                    btn.textContent = 'Hapus (DELETE)';
                    btn.addEventListener('click', () => hapusBuku(buku.id));
                    tdAksi.appendChild(btn);
                    tr.appendChild(tdAksi);

                    tbody.appendChild(tr);
                });
            } catch (err) {
                setIndikator('ERROR');
                tbody.replaceChildren();
                tbody.appendChild(barisPesan('Gagal memuat data dari API: ' + err.message));
            }
        }

        // POST /api/buku
        document.getElementById('formBuku').addEventListener('submit', async function (e) {
            e.preventDefault();
            const payload = {
                kode_buku: document.getElementById('kode_buku').value,
                judul_buku: document.getElementById('judul_buku').value,
                penulis: document.getElementById('penulis').value,
                stok: document.getElementById('stok').value
            };

            try {
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
                setIndikator(res.status);
                const json = await res.json();

                if (res.status === 201) {
                    tampilkanPesan(json.pesan, true);
                    this.reset();
                    muatBuku();
                } else {
                    let detail = '';
                    if (json.errors) detail = ' ' + Object.values(json.errors).flat().join(' ');
                    tampilkanPesan((json.pesan || 'Terjadi kesalahan.') + detail, false);
                }
            } catch (err) {
                setIndikator('ERROR');
                tampilkanPesan('Gagal menghubungi API: ' + err.message, false);
            }
        });

        // DELETE /api/buku/{id}
        async function hapusBuku(id) {
            if (!confirm('Yakin ingin menghapus buku ini dari katalog?')) return;
            try {
                const res = await fetch(API_URL + '/' + id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json' }
                });
                setIndikator(res.status);
                const json = await res.json();
                tampilkanPesan(json.pesan, res.ok);
                muatBuku();
            } catch (err) {
                setIndikator('ERROR');
                tampilkanPesan('Gagal menghubungi API: ' + err.message, false);
            }
        }

        muatBuku();
    </script>
</body>
</html>
