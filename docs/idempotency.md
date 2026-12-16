# Idempotency Key

Kunci = hash(command + sender + args + timestamp menit). Server menyimpan kunci terakhir agar request dobel tidak dieksekusi dua kali.
