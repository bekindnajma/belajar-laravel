<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Portal Konsumen RESTful API Mahasiswa</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; padding: 40px; }
        .card { max-width: 820px; margin: auto; background: white; padding: 28px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
        .header-row { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #eee; padding-bottom: 12px; }
        h2 { margin: 0; color: #2c3e50; }
        .badge-status { background: #27ae60; color: white; padding: 6px 14px; border-radius: 12px; font-size: 12px; font-weight: bold; }
        .badge-status.gagal { background: #e74c3c; }
        .alert { display: none; padding: 10px 14px; border-radius: 5px; font-size: 13px; margin-top: 15px; }
        .alert-sukses { background: #d4edda; color: #155724; }
        .alert-error { background: #f8d7da; color: #721c24; }
        .form-row { display: flex; gap: 10px; margin-top: 18px; }
        .form-row input { flex: 1; padding: 9px; border: 1px solid #ccc; border-radius: 5px; min-width: 0; }
        .btn-simpan { background: #3498db; color: white; border: none; padding: 9px 18px; border-radius: 5px; font-weight: bold; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px; }
        th { background: #2c3e50; color: white; text-align: left; padding: 10px; }
        td { padding: 10px; border-bottom: 1px solid #eee; }
        .btn-hapus { background: #e74c3c; color: white; border: none; padding: 6px 12px; border-radius: 4px; font-size: 12px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header-row">
            <h2>Portal Konsumen RESTful API Mahasiswa</h2>
            <span class="badge-status" id="indikatorApi">API STATUS: -</span>
        </div>

        <div id="kotakPesan" class="alert"></div>

        <!-- Form Input untuk Mengirim Request POST ke RESTful API -->
        <form id="formApiMahasiswa" class="form-row">
            <input type="text" id="nim" placeholder="NIM (Contoh: 2210114001)" required>
            <input type="text" id="nama" placeholder="Nama Mahasiswa" required>
            <input type="text" id="jurusan" placeholder="Jurusan" required>
            <input type="number" step="0.01" id="ipk" placeholder="IPK (0-4)" required>
            <button type="submit" class="btn-simpan">+ Simpan ke API</button>
        </form>

        <!-- Tabel yang diisi dari response JSON GET /api/mahasiswa -->
        <table>
            <thead>
                <tr>
                    <th>NIM</th>
                    <th>Nama Mahasiswa</th>
                    <th>Jurusan</th>
                    <th>IPK</th>
                    <th>Aksi API</th>
                </tr>
            </thead>
            <tbody id="tabelBodyApi">
                <tr><td colspan="5">Memuat data dari endpoint /api/mahasiswa...</td></tr>
            </tbody>
        </table>
    </div>

    <script>
        const API_URL = '/api/mahasiswa';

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

        // Membuat sel tabel dengan textContent (BUKAN innerHTML) agar data user
        // tidak dieksekusi sebagai HTML/JavaScript (mencegah Stored XSS).
        function buatSel(teks) {
            const td = document.createElement('td');
            td.textContent = teks;
            return td;
        }

        // 1. Mengonsumsi endpoint GET /api/mahasiswa
        async function muatDataDariApi() {
            const tbody = document.getElementById('tabelBodyApi');
            try {
                const res = await fetch(API_URL, { headers: { 'Accept': 'application/json' } });
                setIndikator(res.status);
                const json = await res.json();
                tbody.replaceChildren();

                if (!json.data || json.data.length === 0) {
                    const tr = document.createElement('tr');
                    const td = buatSel('Belum ada data di dalam API.');
                    td.colSpan = 5;
                    tr.appendChild(td);
                    tbody.appendChild(tr);
                    return;
                }

                json.data.forEach(mhs => {
                    const tr = document.createElement('tr');
                    tr.appendChild(buatSel(mhs.nim));
                    tr.appendChild(buatSel(mhs.nama));
                    tr.appendChild(buatSel(mhs.jurusan));
                    tr.appendChild(buatSel(mhs.ipk));

                    const tdAksi = document.createElement('td');
                    const btn = document.createElement('button');
                    btn.className = 'btn-hapus';
                    btn.textContent = 'Hapus (DELETE)';
                    btn.addEventListener('click', () => hapusViaApi(mhs.id));
                    tdAksi.appendChild(btn);
                    tr.appendChild(tdAksi);

                    tbody.appendChild(tr);
                });
            } catch (err) {
                setIndikator('ERROR');
                tbody.replaceChildren();
                const tr = document.createElement('tr');
                const td = buatSel('Gagal memuat data dari API: ' + err.message);
                td.colSpan = 5;
                tr.appendChild(td);
                tbody.appendChild(tr);
            }
        }

        // 2. Mengonsumsi endpoint POST /api/mahasiswa
        document.getElementById('formApiMahasiswa').addEventListener('submit', async function (e) {
            e.preventDefault();
            const payload = {
                nim: document.getElementById('nim').value,
                nama: document.getElementById('nama').value,
                jurusan: document.getElementById('jurusan').value,
                ipk: document.getElementById('ipk').value
            };

            try {
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                setIndikator(res.status);
                const json = await res.json();

                if (res.status === 201) {
                    tampilkanPesan(json.pesan, true);
                    this.reset();
                    muatDataDariApi();
                } else {
                    // Gabungkan pesan validasi per field (422) bila ada
                    let detail = '';
                    if (json.errors) {
                        detail = ' ' + Object.values(json.errors).flat().join(' ');
                    }
                    tampilkanPesan((json.pesan || 'Terjadi kesalahan.') + detail, false);
                }
            } catch (err) {
                setIndikator('ERROR');
                tampilkanPesan('Gagal menghubungi API: ' + err.message, false);
            }
        });

        // 3. Mengonsumsi endpoint DELETE /api/mahasiswa/{id}
        async function hapusViaApi(id) {
            if (!confirm('Yakin ingin menghapus data ini?')) return;
            try {
                const res = await fetch(API_URL + '/' + id, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json' }
                });
                setIndikator(res.status);
                const json = await res.json();
                tampilkanPesan(json.pesan, res.ok);
                muatDataDariApi();
            } catch (err) {
                setIndikator('ERROR');
                tampilkanPesan('Gagal menghubungi API: ' + err.message, false);
            }
        }

        // Panggil GET saat halaman pertama kali dibuka
        muatDataDariApi();
    </script>
</body>
</html>
