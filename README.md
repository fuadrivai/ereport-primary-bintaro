
# Aplikasi Raport Kurikulum 2013

### Demo Aplikasi
- Alamat: http://infosa-media.net/nilai
- Level Administrator, username: admin, password: super90

### Petunjuk Install
1. Download aplikasi
2. Buat database, import dari folder `__db`
3. Jika nama database berubah, ubah settingan di `application/config/database.php`
4. Jika nama folder berubah, atau folder nilai tidak berada di bawah folder `www/htdocs`, ubah settingan `base_url`, di `application/config/config.php`
5. Akses aplikasi dengan alamat `http://localhost/nilai` atau jika dihosting `http://nama-domain.sch.id/nilai`

### Stakeholder Survey
- Terapkan secara manual file `database (pilih salahsatu file sql)/stakeholder_survey.sql` ke database target setelah backup. Aplikasi tidak menjalankan migrasi otomatis.
- Untuk database yang sudah memiliki tabel Stakeholder Survey, terapkan juga `database (pilih salahsatu file sql)/stakeholder_survey_ranked_checkbox.sql` satu kali agar pertanyaan checkbox dapat menyimpan pengaturan ranking.
- Untuk database yang sudah memiliki tabel Stakeholder Survey, terapkan `database (pilih salahsatu file sql)/stakeholder_survey_radio_comment.sql` satu kali sebelum deployment agar jawaban RADIO dapat menyimpan alasan essay.
- Data contoh pertanyaan MIDTERM MHIS 2026 ada di `database (pilih salahsatu file sql)/stakeholder_survey_midterm_2026_questions.sql`; atur `@survey_id` ke ID survey MIDTERM pada database tujuan dan jalankan satu kali setelah memastikan survey tersebut belum memiliki response atau pertanyaan seed sebelumnya.
- Form survey menggunakan sesi akun siswa yang sudah login dan hanya menerima ID siswa yang terikat ke sesi tersebut. Project ini belum memiliki akun atau relasi login orang tua tersendiri; `parent_id` menyimpan ID akun `m_admin` yang terautentikasi.
- Jawaban yang belum selesai disimpan sementara di `sessionStorage` tab browser yang sama, terpisah per akun, siswa, dan survey. Draft bukan submission dan dihapus setelah konfirmasi berhasil; perubahan pertanyaan dapat membuat jawaban terkait tidak dipulihkan.
- Endpoint pemeriksaan aplikasi mobile: `stakeholder_survey/mobile_status?nis=<NIS>`. NIS hanya dicocokkan dengan sesi aktif, bukan dipakai untuk membuat sesi atau membuktikan autentikasi.
