Saya jelaskan fungsi setiap tabel + perannya di sistem secara nyata (production mindset) 👇

👤 1. users
👉 Fungsi:

Menyimpan data user (pengirim & penerima)

Peran di sistem:
Identitas utama semua transaksi
Digunakan untuk relasi ke wallet & transfer
Kenapa penting:
Semua alur selalu berawal dari user
Bisa dikembangkan ke KYC, verifikasi, dll
💰 2. wallets
👉 Fungsi:

Menyimpan saldo user per mata uang

Peran:
Representasi “rekening” user
Setiap user bisa punya:
1 wallet MYR
1 wallet IDR
Kenapa dipisah per currency:

👉 Supaya tidak mixing currency

Contoh:

❌ Salah: 1 kolom balance campur MYR & IDR
✅ Benar: 1 wallet = 1 currency
🔄 3. transactions
👉 Fungsi:

Sebagai parent / root transaksi

Peran:
Menjadi “container” untuk semua aktivitas finansial
Satu transaksi bisa punya:
transfer
ledger entries
Kenapa perlu:

👉 Untuk tracking global

Contoh:

audit
retry
tracing error
🌍 4. transfers
👉 Fungsi:

Detail spesifik untuk remittance (cross-border transfer)

Isi:
siapa kirim → siapa terima
dari currency → ke currency
amount & hasil konversi
rate & fee
Peran:
Business logic layer
Representasi use case kamu
Kenapa dipisah dari transactions:

👉 karena:

tidak semua transaksi adalah transfer
(bisa topup, withdraw, dll)
💱 5. fx_rates
👉 Fungsi:

Menyimpan kurs mata uang

Peran:
sumber rate saat transaksi dibuat
referensi historis
Kenapa penting:

👉 rate tidak boleh berubah setelah transaksi dibuat

Makanya:

disimpan juga di transfers (snapshot)
📒 6. ledger_entries (🔥 PALING PENTING)
👉 Fungsi:

Mencatat semua pergerakan uang (akuntansi)

Peran:
sumber kebenaran finansial (source of truth)
audit trail
Kenapa tidak cukup pakai wallet.balance?

Karena:

balance bisa berubah
tapi ledger adalah histori permanen
💡 Konsep:

Setiap transaksi harus:
👉 DEBIT = CREDIT

Contoh:

Sender Wallet     -1000 MYR
System Wallet     +1000 MYR
🔥 Insight:

Kalau recruiter lihat kamu pakai ini:
👉 langsung dianggap paham sistem keuangan

🏦 7. system_wallets
👉 Fungsi:

Menyimpan dana milik sistem (liquidity pool)

Peran:
jembatan antar currency
simulasi dana internal fintech
Kenapa perlu:

Dalam real world:

fintech tidak langsung kirim antar negara
mereka punya pool dana di tiap negara
🔐 8. idempotency_keys
👉 Fungsi:

Mencegah request diproses lebih dari sekali

Peran:
handle double click
handle retry dari client
Contoh masalah:

User klik "kirim" 2x
👉 tanpa ini = uang bisa terkirim 2x ❌

🔗 Hubungan Antar Tabel (Cara Berpikirnya)

Bayangkan 1 transfer:

User A (MYR Wallet)
   ↓
transactions (root)
   ↓
transfers (detail business)
   ↓
ledger_entries (money movement)
   ↓
wallets (update balance)
