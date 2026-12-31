# Skema Respons dan Status Platform

Catatan ini menjelaskan bentuk respons JSON standar dari endpoint bridge dan status per-platform untuk pengelolaan retry.

## Skema Respons Standar

```json
{
  "status": "ok|failed|unknown",
  "platform": "wa|discord",
  "message": "string",
  "details": {
    "sent": "timestamp|boolean",
    "delivered": "timestamp|boolean",
    "error": "string|null"
  }
}
```

### Field Deskripsi

| Field | Tipe | Deskripsi |
|-------|------|-----------|
| `status` | string | **`ok`**: aksi sukses<br>**`failed`**: aksi gagal (tidak diketahui status)<br>**`unknown`**: status tidak diketahui (timeout) |
| `platform` | string | Platform target: `wa` (WhatsApp) atau `discord` |
| `message` | string | Pesan human-readable |
| `details.sent` | boolean/timestamp | Waktu respons dikirim ke klien |
| `details.delivered` | boolean/timestamp | Konfirmasi diterima target platform |
| `details.error` | string|null | Kode/penjelasan error jika ada |

## Status per Platform

| Status | WhatsApp (Baileys) | Discord (Node.js) | Aksi |
|--------|-------------------|-------------------|------|
| `ok` | ✅ Pesan terkirim | ✅ Pesan terkirim | Lanjut |
| `failed` | ❌ Gagal terkirim (rate limit / blocked) | ❌ Gagal terkirim (not found channel) | Jangan retry buta |
| `unknown` | ⏳ Timeout (>30 detik) | ⏳ Timeout (>30 detik) | Cek manual / cek idempotency key |

## Contoh Implementasi

```php
// Validasi dan klasifikasi respons dari PayloadValidator
$validator = new PayloadValidator();
$payload = json_decode($response, true);
$valid = $validator->validate($payload);

if (!$valid) {
  // Response tidak valid - beri status unknown
  echo json_encode([
    'status' => 'unknown',
    'platform' => 'wa',
    'message' => 'Respons tidak valid',
    'details' => ['error' => implode(' ', $validator->errors())]
  ]);
  return;
}

// Klasifikasi berdasarkan status internal
$internalStatus = match($payload['status'] ?? null) {
  'delivered' => 'ok',
  'timeout' => 'unknown',
  default => 'failed'
};

echo json_encode([
  'status' => $internalStatus,
  'platform' => $payload['platform'] ?? 'wa',
  'message' => $payload['message'] ?? 'Tidak ada pesan',
  'details' => [
    'sent' => $payload['sent'] ?? true,
    'delivered' => $payload['delivered'] ?? false,
    'error' => $payload['error'] ?? null
  ]
]);
```

## Checklist sebelum Commit

- [ ] Skema respons mencakup `status`, `platform`, `message`, `details`
- [ ] Tabel status per-platform terlengkap dan konsisten
- [ ] Contoh kode mengikuti gaya `PayloadValidator.php`
- [ ] Catatan disimpan di `docs/catatan-response-schema.md`
