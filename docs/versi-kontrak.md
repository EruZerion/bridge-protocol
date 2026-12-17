# Versi Kontrak

Kontrak bridge memakai versi semantik pada path: `/api/v1/bridge/execute`.

| Perubahan | Versi |
| --- | --- |
| Tambah field opsional di response | `v1` (kompatibel) |
| Tambah header/field wajib | `v2` (breaking) |
| Ubah arti field lama | `v2` |

## Kebijakan

- `v1` tetap dilayani minimal 3 bulan setelah `v2` dirilis.
- Client mengirim header `Accept-Version: 1` bila butuh perilaku lama.
- Perubahan breaking wajib dicatat di `CHANGELOG` dan diumumkan di issue.

## Checklist rilis kontrak

- [ ] Dokumen request/response diperbarui
- [ ] Contoh di `README` diperbarui
- [ ] Client lama diuji terhadap server baru
- [ ] Catatan migrasi ditulis
