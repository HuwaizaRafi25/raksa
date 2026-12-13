# Penggunaan AI

## Di dalam produk

Tidak ada halaman web yang menampilkan teks buatan AI.

**Tanya RAKSA** (jendela di pojok kanan bawah, Ctrl K, dan halaman Cek kabar) menyusun jawaban dari laporan resmi yang tersimpan. Model bahasa bersifat opsional dan hanya menerjemahkan pertanyaan menjadi isian: gunung, jenis kejadian, tempat, rentang waktu. Isian di luar daftar dibuang. Dengan begitu model tidak bisa mengarang angka atau mengubah status gunung. Tanpa model, aturan bahasa tetap melayani.

Model yang disarankan: **Gemma 4 E2B atau E4B** (Google, open-weight, [Apache 2.0](https://huggingface.co/google/gemma-4-E2B)) yang dijalankan sendiri dengan Ollama atau llama.cpp (keduanya MIT), sehingga pertanyaan warga tidak keluar dari server RAKSA. Mutunya untuk bahasa Indonesia sehari-hari belum kami ukur. Unduhan E2B sekitar 7 GB; di mesin lambat naikkan `LLM_TIMEOUT`, dan bila tetap terlambat RAKSA kembali ke aturan bahasa. Model ini tidak dibagikan bersama kode dan belum dinyalakan saat pengujian.

Titik API `/explain` (untuk aplikasi Android) dapat memakai model bahasa open-weight bila `LLM_API_URL` diisi; bila tidak, memakai aturan tetap. Hasilnya diberi label bukan status resmi PVMBG.

## Dalam pengembangan

- Claude Code (Anthropic) dipakai untuk mengaudit, menulis, dan menguji sebagian kode, tampilan, simulasi, serta dokumen ini.
- Gambar maskot dan ilustrasi berawal dari gambar buatan tim, lalu disempurnakan dan disesuaikan untuk berbagai konteks edukasi dengan bantuan AI (nama alat: diisi tim).

Tim bertanggung jawab memeriksa seluruh hasil sebelum dipakai.
