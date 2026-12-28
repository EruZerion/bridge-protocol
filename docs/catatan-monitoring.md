# Catatan Monitoring Bridge Protocol

Catatan ini menjelaskan cara memantau dan mencatat aktivitas jembatan pesan antara WhatsApp dan Discord, dan bagaimana menginterpretasi log hasil validasi payload dari `src/PayloadValidator.php`.

## Tabel Bidang Log Disarankan

| Kolom | Tipe | Contoh | Keterangan |
|-------|------|--------|------------|
| timestamp | string | `2026-12-28T12:00:00+07:00` | Waktu terjadinya peristiwa |
| platform | string | `whatsapp` | Sumber pesan masuk |
| command | string | `hunt` | Perintah yang diproses |
| sender | string | `6281234567890` | Pengirim pesan |
| status | string | `VALID` / `INVALID` | Hasil validasi payload |
| errors | array | `["Field 'command' wajib ada."]` | Daftar kegagalan validasi |

## Contoh Kode Logging Sederhana

```php
$validator = new PayloadValidator();
$isValid   = $validator->validate($payload);

if ($isValid) {
    error_log(json_encode([
        'timestamp' => date('c'),
        'platform'  => 'whatsapp',
        'command'   => $payload['command'],
        'sender'    => $payload['sender'],
        'status'    => 'VALID',
        'errors'    => [],
    ]));
} else {
    error_log(json_encode([
        'timestamp' => date('c'),
        'platform'  => 'whatsapp',
        'command'   => $payload['command'] ?? null,
        'sender'    => $payload['sender'] ?? null,
        'status'    => 'INVALID',
        'errors'    => $validator->errors(),
    ]));
}
```

### Catatan

- `PayloadValidator` memeriksa wajibnya field `command` dan `sender`, serta validasi tipe `args` dan panjang maksimal `command` 40 karakter.
- Log harus mencakup semua field di atas untuk memudahkan pelacakan error antar platform.
- Hindari mencatat data sensitif (token, nomor telepon penuh) tanpa masking.

## Checklist Monitoring

- [ ] Setiap permintaan ke endpoint bridge dicatat dengan status VALID atau INVALID.
- [ ] Kesalahan validasi disertakan dalam log sebagai array errors.
- [ ] Timestamp menggunakan format ISO 8601 (`date('c')`).
- [ ] Payload yang invalid tidak diproses lebih lanjut sebelum error ditangani.
- [ ] Log disimpan di lokasi terpusat dan dapat ditelusuri per platform.
