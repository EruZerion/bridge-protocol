# Catatan: Autentikasi Shared Secret Header

> Jembatan antara bot WhatsApp dan Discord memanggil endpoint satu sama lain
> melalui jaringan publik. Setiap permintaan harus dibuktikan bahwa pemanggil
> adalah pihak yang terdaftar, bukan pihak ketiga yang menebak URL. Dokumen ini
> merangkum autentikasi lewat header rahasia bersama (shared secret).

## 1. Skema Autentikasi

Permintaan ke `POST /api/v1/bridge/execute` harus menyertakan header:

```
X-Bridge-Secret: <shared_secret>
```

| Elemen | Detail |
|---|---|
| Nama header | `X-Bridge-Secret` |
| Nilai | Shared secret yang dicocokkan di kedua platform (WhatsApp bot ↔ Discord gateway) |
| Lokasi | Semua endpoint tersedia, bukan hanya execute |
| Transport | Wajib HTTPS (header dienkripsi TLS); jangan kirim lewat HTTP |

Server membandingkan nilai header dengan secret yang tersimpan. Cocok = lanjutkan;
tidak cocok = tanggap `401 Unauthorized` segera, sebelum validasi body.

## 2. Pertahanan Against Timing Attack

**Jangan** pakai `==` langsung untuk membandingkan secret, karena perbandingan
string standar berhenti pada karakter pertama yang beda → waktu respons bocor
informasi karakter pertama → brute force per karakter.

Gunakan **constant-time comparison** yang selalu membandingkan seluruh string,
karena waktu responsnya sama beda saja apakah cocok atau tidak.

```php
// Aman: waktu eksekusi tidak bergantung pada posisi karakter yang berbeda
if (!hash_equals($expectedSecret, $providedSecret)) {
    return response()->json(['error' => 'unauthorized'], 401);
}
```

`hash_equals()` tersedia di PHP ≥ 5.6. Untuk bahasa lain, cari fungsi
"constant-time compare" (mis. `hmac.compare_digest` Python, `subtle.timingSafeEqual` Node).

## 3. Tabel Alur Keamanan

| Langkah | Aksi | Performa | Risiko jika dilewatkan |
|---|---|---|---|
| 1 | Terima permintaan dengan header `X-Bridge-Secret` | Pertama kali | Tidak ada identitas pemanggil |
| 2 | Bandingkan lewat `hash_equals()` constant-time | <1 ms | Timing attack membocorkan secret |
| 3 | Jika tidak cocok → tanggap `401` segera | <1 ms | Penyerang mencoba body lain |
| 4 | Jika cocok → lanjutkan validasi body & idempotency key | <5 ms | Request palsu diproses |

Catatan: idempotency key (lihat `idempotency.md`) dicek **setelah** autentikasi
lulus, tidak sebelum, agar penyerba tidak bisa mendeteksi valid key lewat
perbedaan waktu respons.

## 4. Contoh Penanganan di Server (PHP/Laravel)

```php
// config/bridge.php
return [
    'shared_secret' => env('BRIDGE_SHARED_SECRET'),
];

// Middleware autentikasi jembatan
public function handle($request, Closure $next)
{
    $provided = $request->header('X-Bridge-Secret');
    $expected = config('bridge.shared_secret');

    if (! $provided || ! hash_equals((string) $expected, (string) $provided)) {
        return response()->json(['error' => 'unauthorized'], 401);
    }

    return $next($request);
}
```

Nilai secret diambil dari environment variable (`BRIDGE_SHARED_SECRET`), **jangan**
hardcode di file config atau commit ke git. Lihat `.env.example` untuk placeholder.

## 5. Catatan Implementasi Lain (WhatsApp ↔ Discord)

| Platform | Dipercaya sebagai | Header yang dipakai |
|---|---|---|
| WhatsApp bot | Penerima pesan awal | `X-Bridge-Secret` + `X-Source: wa` |
| Discord gateway | Pemroses / penanggapi | `X-Bridge-Secret` + `X-Source: discord` |

Header `X-Source` opsional dan hanya untuk logging, **bukan** untuk autentikasi.
Semua platform harus mengirim `X-Bridge-Secret` yang sama.

## 6. Checklist Review Autentikasi

- [x] Header `X-Bridge-Secret` dipakai pada semua endpoint jembatan
- [x] Perbandingan secret lewat fungsi constant-time (`hash_equals`)
- [x] Tanggap `401 Unauthorized` segera bila tidak cocok
- [x] Secret dibaca dari environment variable, tidak committed
- [x] Transport wajib HTTPS
- [x] `X-Source` hanya untuk logging, bukan autentikasi
- [ ] Rate limit tambahan untuk endpoint autentikasi gagal (menyusul)
- [ ] Rotasi secret periode (menyusul)

## Referensi

- [`idempotency.md`](idempotency.md) — dicek setelah autentikasi lulus
- [`kode-error.md`](kode-error.md) — 401 dan artinya
