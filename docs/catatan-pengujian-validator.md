# Pengujian PayloadValidator

Panduan menjalankan dan memperluas contoh uji pada `src/PayloadValidator.php`.
Aturan validasinya sendiri dibahas di [catatan-validasi-payload.md](catatan-validasi-payload.md).

## Menjalankan contoh bawaan

```bash
php src/PayloadValidator.php
```

Blok CLI di akhir file hanya aktif bila dijalankan langsung. Isinya tiga contoh:

| Contoh | Payload | Hasil yang diharapkan | Pesan error |
| --- | --- | --- | --- |
| `#0` | `{command: "hunt", sender: "62812", args: ["daora"]}` | `VALID` | - |
| `#1` | `{command: "", sender: "62812"}` | `INVALID` | `Field 'command' harus string tidak kosong.` |
| `#2` | `{sender: "62812"}` | `INVALID` | `Field 'command' wajib ada.` |

Keluaran yang diharapkan: `Contoh #0: VALID`, lalu dua baris `INVALID -> ...`.
Daftar ini dibaca dari kode; jalankan sendiri untuk memastikan pada versi PHP Anda.

## Kasus uji tambahan

Diambil langsung dari aturan `validate()`:

| Payload | Hasil | Alasan |
| --- | --- | --- |
| `"bukan objek"` (hasil `json_decode` string) | `INVALID` | `Payload harus berupa objek JSON.` |
| `{command: "hunt", sender: "   "}` | `INVALID` | `sender` kosong setelah `trim()`. |
| `{command: "hunt", sender: "62812", args: "daora"}` | `INVALID` | `Field 'args' harus array bila diisi.` |
| `{command: "hunt", sender: "62812", args: null}` | `VALID` | `isset()` memperlakukan `null` seperti tidak dikirim. |
| `command` sepanjang 41 karakter | `INVALID` | `Field 'command' maksimal 40 karakter.` |

## Contoh uji dengan assert

```php
<?php
require __DIR__ . '/../src/PayloadValidator.php';

$v = new PayloadValidator();

assert($v->validate(['command' => 'hunt', 'sender' => '62812']) === true);

assert($v->validate(['command' => '', 'sender' => '62812']) === false);
print_r($v->errors()); // error milik panggilan terakhir saja

assert($v->validate(['command' => 'hunt', 'sender' => '62812', 'args' => null]) === true);
```

`validate()` mereset `$errors` di setiap panggilan, jadi satu instance aman
dipakai berulang.

## Checklist

- [ ] Dijalankan dari root repo agar path `src/PayloadValidator.php` benar.
- [ ] Contoh `#0` sampai `#2` menghasilkan `VALID`, `INVALID`, `INVALID`.
- [ ] Instance yang sama dipakai dua kali untuk memastikan error tidak menumpuk.
- [ ] `args: null` diperlakukan seperti field yang tidak dikirim.
- [ ] Payload non-array dan `command` lebih dari 40 karakter ditolak.
- [ ] Semua pesan error dibaca lewat `errors()`, bukan diasumsikan satu per satu.
