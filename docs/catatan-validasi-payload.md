# Validasi Payload

`src/PayloadValidator.php` adalah satu-satunya implementasi kode di repo ini. Kelas ini
memeriksa payload JSON dari bot WhatsApp sebelum diteruskan ke jembatan Discord.

## Aturan yang diperiksa

| Field | Wajib | Aturan | Pesan error |
| --- | --- | --- | --- |
| seluruh payload | ya | harus objek JSON (hasil `json_decode`) | `Payload harus berupa objek JSON.` |
| `command` | ya | string tidak kosong, maksimal 40 karakter | `Field 'command' wajib ada.` / `... harus string tidak kosong.` / `... maksimal 40 karakter.` |
| `sender` | ya | string tidak kosong | `Field 'sender' wajib ada.` / `... harus string tidak kosong.` |
| `args` | tidak | bila diisi (nilai bukan `null`) harus array | `Field 'args' harus array bila diisi.` |

Catatan perilaku:

- Semua error **dikumpulkan**, bukan berhenti di error pertama, dan bisa dibaca lewat
  `errors(): array`.
- `validate()` mengembalikan `true` hanya bila tidak ada error, dan mereset daftar error
  di setiap pemanggilan.
- Pemeriksaan `args` memakai `isset()`, jadi `"args": null` diperlakukan seperti field
  yang tidak dikirim.
- String kosong dianggap kosong setelah `trim()`, jadi `" "` juga ditolak.

## Contoh pemakaian

```php
$validator = new PayloadValidator();
$payload = json_decode('{"command":"hunt","sender":"62812","args":["daora"]}', true);

if (!$validator->validate($payload)) {
    foreach ($validator->errors() as $error) {
        error_log($error);
    }
    // balas 400 ke pengirim
}
```

## Contoh payload

Tiga contoh di blok CLI `PayloadValidator.php`, beserta hasil menurut logika
`validate()`:

| # | Payload | Hasil |
| --- | --- | --- |
| 0 | `{"command":"hunt","sender":"62812","args":["daora"]}` | VALID |
| 1 | `{"command":"","sender":"62812"}` | INVALID — `command` kosong |
| 2 | `{"sender":"62812"}` | INVALID — `command` tidak ada |

Demo bisa dijalankan dengan PHP CLI:

```bash
php src/PayloadValidator.php
```

## Checklist

- [ ] `command` dan `sender` selalu dikirim sebagai string tidak kosong.
- [ ] `command` tidak lebih dari 40 karakter.
- [ ] `args`, bila dikirim, berupa array (bukan string atau objek).
- [ ] Tangani `json_decode` yang menghasilkan `null` (JSON rusak) sebelum memvalidasi.
- [ ] Periksa `errors()` saat `validate()` mengembalikan `false`, dan balas 400.
