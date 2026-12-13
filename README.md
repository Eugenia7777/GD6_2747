## Catatan artisan serve dan composer run dev
Modul ini cukup memakai php artisan serve karena CSS dan gambar dipanggil langsung dari folder public lewat asset(), dan Bootstrap diambil dari CDN. Tidak ada file yang perlu dikompilasi, jadi Vite tidak dibutuhkan.

## Versi Tools
PHP: 8.5.12
Composer: 2.10.3
Laravel Installer: 5.32.0

### Mengapa Seeder Tidak Menambah Data Berulang?

Jumlah data pada tabel `promotors` tetap 3 baris dan tabel `konsers` tetap 5 baris meskipun perintah `php artisan migrate:fresh --seed` dijalankan berulang kali.

Hal ini karena perintah `migrate:fresh` menghapus seluruh tabel terlebih dahulu, kemudian membuat ulang tabel berdasarkan migration. Setelah itu, opsi `--seed` menjalankan `DatabaseSeeder` untuk memasukkan kembali data awal yang sudah ditentukan. Oleh karena itu, data sebelumnya tidak menumpuk karena selalu dibuat ulang dari awal dengan jumlah yang sama.

## Cara Menjalankan Proyek TiketWar

1. Nyalakan MySQL di XAMPP dan buat database `tiketwar` di phpMyAdmin.
2. Masuk ke folder proyek: `cd tiketwar`.
3. Install dependency: `composer install`.
4. Salin `.env.example` menjadi `.env`:
   ```bash
   copy .env.example .env
   ```
5. Sesuaikan konfigurasi database di `.env`, lalu jalankan:
   ```bash
   php artisan key:generate
   ```
6. Jalankan migration dan seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```
7. Jalankan server:
   ```bash
   php artisan serve
   ```

## Jawaban Latihan Debugging

1. **Koneksi ditolak:** MySQL belum berjalan atau konfigurasi database di `.env` salah. Perbaiki dengan menjalankan MySQL dan memeriksa konfigurasi database.
2. **Model belum punya `$fillable`:** Kolom belum didaftarkan pada `$fillable`. Tambahkan nama kolom yang diizinkan pada model.
3. **419 Page Expired:** Token CSRF belum disertakan. Tambahkan `@csrf` di dalam form.
4. **405 Method Not Allowed:** Method form tidak sesuai dengan route. Tambahkan `@method('PUT')` jika route menggunakan PUT.

## Jawaban Pertanyaan Seeder

Data tidak bertambah berulang kali karena `migrate:fresh` menghapus seluruh tabel dan membuatnya kembali. Setelah itu, `--seed` menjalankan DatabaseSeeder untuk memasukkan data awal kembali, sehingga jumlah data tetap sama.

## Jawaban Latihan Debugging 
1. Total dari form: menjelaskan bahaya mengambil nilai total dari input form karena pengguna bisa memanipulasinya melalui DevTools. Perbaikannya: total harus dihitung oleh server menggunakan harga konser × jumlah tiket.
2. Pengecekan stok tanpa kunci: menjelaskan risiko dua pembeli memesan tiket bersamaan karena memakai data stok lama. Perbaikannya: gunakan DB::transaction() dan lockForUpdate() untuk membaca stok terbaru sebelum mengurangi stok.

## Modul 7 – Tugas Rumah: Laporan dan Ekspor PDF
Debugging 3: Tanggal Sampai yang Hilang

Kesalahan: Filter tanggal sampai menggunakan where('created_at', '<=', $sampai).

Penyebabnya: Kolom created_at menyimpan tanggal dan jam, sedangkan nilai filter hanya berisi tanggal. Nilai tanggal seperti 2026-11-09 dianggap sebagai 2026-11-09 00:00:00. Pesanan yang dibuat pada hari tersebut pukul 14.30 menjadi lebih besar dari batas waktu tersebut, sehingga tidak ikut ditampilkan.
Perbaikan: Gunakan whereDate() agar perbandingan hanya berdasarkan tanggal dan mengabaikan jam.

->when($request->query('sampai'), function ($query, $sampai) {
    $query->whereDate('created_at', '<=', $sampai);
})

Debugging 4: PDF Berantakan
Kesalahan: View PDF masih menggunakan @extends('layouts.main'), sehingga layout halaman web ikut dimuat.

Penyebabnya: Layout web berisi navbar, footer, dan Bootstrap yang dimuat dari CDN. Dompdf tidak mengambil CSS Bootstrap dari CDN, sehingga tampilan PDF tidak mendapatkan gaya yang sesuai dan kolom tabel menjadi tidak rapi.
Perbaikan: Buat view PDF yang berdiri sendiri tanpa @extends('layouts.main'), navbar, dan footer halaman web. Gunakan struktur HTML sederhana serta tuliskan CSS langsung di dalam view laporan-pdf.blade.php, karena Dompdf tidak memuat CSS dari CDN dan hanya mendukung CSS 2.1.

## Modul 8 – API dan Autentikasi

**Debugging 1: Pesanan dari Semua Isian**
Kesalahan: Menggunakan Pesanan::create($request->all()); untuk membuat pesanan.

Berbahaya karena $request->all() mengambil seluruh data yang dikirim pengguna, termasuk data yang seharusnya ditentukan oleh server seperti konser_id, harga_satuan, total, dan status.
Pengguna dapat mengirim nilai seperti harga_satuan sebesar 1, total sebesar 1, dan status sebesar lunas. Jika kolom tersebut termasuk dalam $fillable pada model Pesanan, nilai yang dikirim pengguna dapat tersimpan ke database. Akibatnya, pengguna dapat membuat pesanan dengan harga yang tidak sesuai atau mengubah status pesanan menjadi lunas tanpa pembayaran.

Perbaikan: Gunakan $request->validate([...]) untuk memvalidasi dan mengambil hanya data yang boleh diisi pengguna, yaitu nama_pemesan, email, dan jumlah. Selanjutnya, konser_id diambil dari konser yang dipilih, harga_satuan dan total dihitung oleh server, serta status ditentukan oleh server menggunakan Pesanan::MENUNGGU_BAYAR.

**Debugging 2: Postman Menerima HTML**
Kesalahan: Request GET /api/user tidak menyertakan header Accept: application/json.

Penyebabnya: Laravel menganggap request berasal dari browser dan bukan program API. Middleware auth akan menangani pengguna yang belum login dengan mengarahkan pengguna ke halaman login.

Jika route login belum dibuat, Laravel menampilkan error Route [login] not defined. Jika route login sudah tersedia, request dapat diarahkan ke halaman login HTML dengan status 200, bukan mendapatkan respons JSON dengan status 401.

Perbaikan: Tambahkan header berikut pada request API:

Accept: application/json
Dengan header tersebut, Laravel mengetahui bahwa klien mengharapkan respons JSON. Jika pengguna belum terautentikasi, API akan membalas status 401 dengan JSON berisi pesan Unauthenticated..

**Debugging 3: Login yang selalu 419**
Kesalahannya karena Form login menggunakan method `POST`, tetapi tidak memiliki directive `@csrf`.

Berbahaya karena Laravel memeriksa token CSRF pada setiap request POST untuk memastikan request berasal dari form yang sah. Tanpa token CSRF, Laravel menolak request dan menampilkan error `419 Page Expired`.

Mematikan pemeriksaan CSRF bukan solusi yang tepat karena dapat membuat aplikasi rentan terhadap serangan Cross-Site Request Forgery (CSRF). Penyerang dapat mencoba mengirim request atas nama pengguna yang sedang login tanpa sepengetahuan pengguna tersebut.

Perbaikan: Tambahkan `@csrf` di dalam form:

```blade
<form action="{{ route('login.proses') }}" method="POST">
    @csrf
    <input type="email" name="email">
    <input type="password" name="password">
    <button type="submit">Masuk</button>
</form>
```

**Debugging 4: Login buatan sendiri**
Kesalahannya karena kode login melakukan pencarian pengguna berdasarkan email, kemudian membandingkan password dari request secara langsung dengan nilai password di database.

Berbahaya karena:
1. Password dibandingkan secara langsung, sehingga kode mengasumsikan password disimpan dalam bentuk teks biasa. Password seharusnya disimpan menggunakan hash agar tidak dapat dibaca secara langsung.
2. Pesan kesalahan berbeda antara email yang tidak terdaftar dan password yang salah. Hal ini dapat digunakan untuk mengetahui email mana yang terdaftar di aplikasi.
3. Kode tidak menggunakan `Auth::attempt()` untuk melakukan proses autentikasi sesuai mekanisme Laravel.
4. Kode tidak melakukan regenerasi session setelah login berhasil. Hal ini dapat meningkatkan risiko session fixation.
5. Kode tidak menggunakan `redirect()->intended()`, sehingga pengguna tidak diarahkan kembali ke halaman yang sebelumnya ingin dibuka setelah login.

Perbaikan: Gunakan `Auth::attempt()` untuk memeriksa email dan password yang tersimpan dalam bentuk hash. Setelah login berhasil, lakukan regenerasi session dan gunakan `redirect()->intended()`.

Contoh perbaikan:
```php
$credentials = $request->validate([
    'email' => ['required', 'email'],
    'password' => ['required'],
]);

if (! Auth::attempt($credentials)) {
    return back()
        ->withErrors(['email' => 'Email atau kata sandi salah.'])
        ->onlyInput('email');
}

$request->session()->regenerate();

return redirect()->intended(route('pesanan.index'));
```

**Debugging 5: Tombol hilang, halaman tetap terbuka**

Kesalahannya karena Route untuk halaman tambah konser dan proses penyimpanan konser belum dilindungi middleware `auth`. Penggunaan `@auth` pada view hanya menyembunyikan tombol Tambah Konser dari pengunjung yang belum login, tetapi tidak mencegah mereka mengakses route secara langsung melalui address bar.

Berbahaya karena pengunjung yang belum login tetap dapat membuka halaman `/konser/create` dan mengirimkan data konser baru melalui route POST `/konser`. Hal ini memungkinkan orang yang tidak memiliki akses admin untuk melakukan perubahan data.

Perbaikan: Route untuk mengelola konser harus dimasukkan ke dalam grup middleware `auth`, sehingga hanya admin yang sudah login dapat mengaksesnya.

```php
Route::middleware('auth')->group(function () {
    Route::get('/konser/create', [KonserController::class, 'create'])
        ->name('konser.create');

    Route::post('/konser', [KonserController::class, 'store'])
        ->name('konser.store');
});
```

Dengan demikian, `@auth` digunakan untuk mengatur tampilan tombol, sedangkan middleware `auth` digunakan untuk melindungi route dari akses yang tidak diizinkan.




### UNGUIDED MODUL 8 ###
**Soal 1:**
![Hasil postman filter kota](Screenshot/unguided-modul8_soal1.png)

**Soal 2:** 
Status 401 Unauthorized menunjukkan bahwa permintaan tidak memiliki autentikasi yang valid, misalnya ketika pengguna tidak menyertakan token atau menggunakan token yang tidak valid. Sementara itu, status 403 Forbidden menunjukkan bahwa pengguna sudah terautentikasi, tetapi token yang digunakan tidak memiliki hak akses (ability) yang dibutuhkan. Pada pengujian ini, token dengan ability konser:baca menghasilkan 403 karena tidak memiliki ability pesanan:baca.
![Hasil pengujian token konser:baca](Screenshot/unguided-modul8_soal2-403.png)
![Token pesanan:baca berhasil](Screenshot/unguided-modul8_soal2-200.png)

**Soal 3:**
Token yang tidak pernah kedaluwarsa berbahaya jika bocor karena pihak lain dapat terus menggunakannya untuk mengakses API selama token belum dicabut. Hal ini meningkatkan risiko penyalahgunaan dan akses tanpa izin. Dengan masa berlaku terbatas, risiko tersebut dapat dikurangi karena token otomatis tidak berlaku setelah waktu yang ditentukan.
![Hasil postman uji token 20 detik, token kadaluwarsa ditolak](Screenshot/unguided-modul8_soal3-401.png)

**Soal 4:**
Apabila `php artisan migrate:fresh --seed` dijalankan kembali, database akan dibuat ulang dan data admin akan diisi kembali menggunakan password yang tersimpan pada `.env`. Dengan demikian, password admin yang sebelumnya diubah melalui aplikasi akan kembali ke password dari `.env`.
![Hasil pengujian ganti kata sandi](Screenshot/unguided-modul8_soal4.png)

**Soal 5: CRUD Konser untuk Admin**
Fitur CRUD konser untuk admin telah ditambahkan pada API dengan autentikasi Sanctum. Admin yang memiliki token dapat menambahkan, mengubah, dan menghapus data konser. Setiap data yang dikirim akan divalidasi, termasuk pemeriksaan keberadaan promotor pada database.
Pengujian menunjukkan bahwa:
- Penambahan konser berhasil dengan status 201 Created.
- Penambahan konser dengan ID promotor yang tidak valid ditolak dengan status 422 Unprocessable Content.
- Perubahan data konser berhasil dengan status 200 OK.
- Penghapusan konser tanpa pesanan berhasil dengan status 204 No Content.
- Penghapusan konser yang sudah memiliki pesanan ditolak dengan status 409 Conflict.
- Permintaan POST, PUT, dan DELETE tanpa token ditolak dengan status 401 Unauthorized.
![POST berhasil](Screenshot/unguided-modul8_soal5-post-201.png)
![POST dengan promotor tidak valid](Screenshot/unguided-modul8_soal5-post-422.png)
![PUT berhasil](Screenshot/unguided-modul8_soal5-put-200.png)
![DELETE tanpa pesanan](Screenshot/unguided-modul8_soal5-delete-204.png)
![DELETE dengan pesanan](Screenshot/unguided-modul8_soal5-delete-409.png)
![POST tanpa token](Screenshot/unguided-modul8_soal5-post-401.png)
![PUT tanpa token](Screenshot/unguided-modul8_soal5-put-401.png)
![DELETE tanpa token](Screenshot/unguided-modul8_soal5-delete-401.png)

**Soal 6:**
Pengecekan status dilakukan di dalam transaksi setelah `lockForUpdate()` untuk mencegah terjadinya perubahan status pesanan secara bersamaan oleh beberapa request. Dengan mengunci data pesanan, proses lain harus menunggu hingga transaksi selesai. Status kemudian diperiksa kembali berdasarkan data terbaru sehingga pembatalan atau pembayaran tidak dilakukan lebih dari satu kali. Hal ini juga mencegah stok konser bertambah secara tidak sengaja akibat pembatalan pesanan yang sama berulang kali.
![409 Pesanan Lunas Tidak Bisa Dibatalkan](Screenshot/unguided-modul8_soal6-409-lunas.png)
![200 Pesanan Berhasil Dibatalkan](Screenshot/unguided-modul8_soal6-200-batal.png)
![Stok Konser Kembali Setelah Pembatalan](Screenshot/unguided-modul8_soal6-200-stokkembali.png)
![409 Pesanan Batal Tidak Bisa Dibayar](Screenshot/unguided-modul8_soal6-409-batal.png)


**Soal 7:**
Agregasi database lebih efisien karena proses perhitungan seperti COUNT, SUM, dan GROUP BY dilakukan langsung oleh database. Dengan demikian, aplikasi tidak perlu mengambil seluruh data pesanan ke dalam memori PHP hanya untuk melakukan perhitungan. Cara ini mengurangi penggunaan memori, mempercepat pemrosesan data, dan lebih optimal ketika jumlah pesanan semakin banyak
![200 Laporan Ringkasan Admin](Screenshot/unguided-modul8_soal7-200-laporan.png)
## Jawaban Latihan Debugging

**MODUL 9**
### Debugging 1: Kotak pencarian tidak bisa diketik

**Kesalahan:** Input memiliki atribut `value={kataKunci}`, tetapi tidak memiliki `onChange`.

**Penyebab:** React menganggap input tersebut sebagai *controlled input*. Nilainya dikendalikan oleh state `kataKunci`, sehingga pengguna tidak bisa mengubah isinya jika tidak ada fungsi `onChange` untuk memperbarui state.

**Perbaikan:** Tambahkan `onChange` agar state diperbarui setiap kali pengguna mengetik.

```jsx
<input
  type="search"
  className="cari"
  placeholder="Cari nama konser"
  value={kataKunci}
  onChange={(e) => setKataKunci(e.target.value)}
/>
```

### Debugging 2: Alamat API tidak terbaca
Kesalahan: Nama variabel tidak menggunakan awalan VITE_.
Penyebab: Vite hanya membaca variabel lingkungan yang diawali VITE_ untuk digunakan di kode React.
Perbaikan: Ubah menjadi VITE_API_URL=http://127.0.0.1:8000/api, lalu mulai ulang server Vite.

### Debugging 3: Permintaan tanpa henti
Kesalahan: Tidak ada argumen kedua berupa array dependensi pada useEffect.
Penyebab: Tanpa array dependensi, useEffect dijalankan setiap kali komponen dirender. Ketika setDaftar mengubah state, komponen dirender ulang dan efek dijalankan lagi sehingga permintaan API terus berulang.
Perbaikan: Tambahkan array kosong [] agar efek hanya dijalankan sekali setelah komponen pertama kali ditampilkan.

useEffect(() => {
  getDaftarKonser().then((data) => setDaftar(data));
}, []);


### Debugging 4: Detail selalu "tidak ditemukan"
Penyebab: Nama parameter pada route di `App.jsx` tidak sama dengan nama parameter yang dibaca menggunakan `useParams()` di `DetailKonser.jsx`. Route menggunakan `:konserId`, sedangkan komponen membaca `id`, sehingga nilai `id` menjadi `undefined` dan permintaan API tidak menggunakan ID konser yang benar.

Perbaikan: Samakan nama parameter pada route dengan yang dibaca oleh `useParams()`. Ubah route menjadi `<Route path="/konser/:id" element={<DetailKonser />} />` agar sesuai dengan `const { id } = useParams()` di `DetailKonser.jsx`.


### Debugging 5: Semua isian dianggap kosong
Penyebabnya: Baris Content-Type: 'application/json' terhapus dari fungsi request di src/services/api.js.
Walaupun data di tab Payload sudah benar, Laravel tidak mengenalinya sebagai JSON karena header Content-Type tidak dikirim. Akibatnya, Laravel menganggap semua isian kosong dan mengembalikan status 422.

Perbaikan: menambahkan kembali Content-Type: application/json pada bagian headers di fungsi request. Dengan begitu, Laravel dapat mengenali dan membaca data JSON yang dikirim dari form.
