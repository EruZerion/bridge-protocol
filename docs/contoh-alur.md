# Contoh Alur Eksekusi

```text
1. WA  : .dc-hunt daora
2. WA  : POST /api/v1/bridge/execute  {command, sender, args}
3. DC  : validasi x-bridge-token, jalankan FakeContext
4. DC  : balas {status: ok, hasil: ...}
5. WA  : kirim hasil ke pengirim
```
Gagal di langkah 3-4 -> status `failed`; timeout -> `unknown` (jangan retry buta).
