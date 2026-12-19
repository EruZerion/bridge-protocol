# Catatan: Strategi Retry dan Backoff

Bridge Protocol mengirim request ke WhatsApp dan Discord. Jaringan gangguan atau rate limit platform bisa membuat request gagal, jadi kami perlu pola retry yang aman dan tidak menyebabkan eksekusi ganda.

## Kapan retry dilakukan

| Kondisi | Status HTTP | Tindakan | Alasan |
|---|---|---|---|
| Jaringan timeout / ECONNRESET | - | Retry | Gangguan sementara, tidak ada respons dari server |
| Terlalu banyak request | 429 | Retry setelah `Retry-After` | Rate limit platform, wajib menunggu |
| Gangguan server platform | 502, 503, 504 | Retry dengan backoff | Masalah sisi platform, biasanya pulih sendiri |
| Kredensial salah | 401, 403 | Tidak retry | Kesalahan konfigurasi, retry tidak akan menyembuh |
| Request tidak valid | 400, 422 | Tidak retry | Payload salah, perlu diperbaiki developer |

## Pola backoff

Gunakan exponential backoff dengan jitter agar banyak klien tidak retry secara bersamaan (thundering herd):

```js
function delay(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

async function executeWithRetry(fn, { maxAttempts = 4, baseMs = 1000 } = {}) {
  let attempt = 0;
  for (;;) {
    try {
      return await fn();
    } catch (err) {
      attempt += 1;
      if (attempt >= maxAttempts || !isRetryable(err)) throw err;
      const jitter = Math.floor(Math.random() * 300);
      const ms = Math.min(baseMs * 2 ** (attempt - 1) + jitter, 30000);
      await delay(ms);
    }
  }
}
```

## Idempotency key

Sertakan `Idempotency-Key` pada setiap request mutatif (`POST /api/v1/bridge/execute`). Jika server sudah memproses kunci tersebut, respons dikembalikan tanpa eksekusi ulang — lihat [idempotency.md](idempotency.md).

## Checklist implementasi

- [ ] Deteksi error jaringan (timeout, ECONNRESET) sebagai retryable
- [ ] Hormati header `Retry-After` saat menerima 429
- [ ] Batasi maksimal percobaan (contoh 4 kali)
- [ ] Gunakan backoff eksponensial + jitter, batasi maksimal 30 detik
- [ ] Jangan retry pada 400/401/403/422
- [ ] Sertakan `Idempotency-Key` unik per tugas eksekusi
- [ ] Catat setiap percobaan ke log untuk audit

---
*Catatan teknis ini adalah bagian dari spesifikasi Bridge Protocol; implementasi kode menyusul.*
