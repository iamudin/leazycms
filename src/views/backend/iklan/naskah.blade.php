@php $surat = $email ? '<a href="mailto:' . e($email) . '">' . e($email) . '</a>' : '[Isi alamat email Anda]'; @endphp
@switch($kunci)
@case('tentang')
<p><strong>{{ $nama }}</strong> adalah website yang beralamat di {{ $domain }}. {{ $tentang ?: '[Isi penjelasan singkat: siapa Anda dan apa isi website ini]' }}</p>
<h3>Apa yang kami sajikan</h3>
<p>[Isi jenis tulisan, layanan, atau informasi yang bisa ditemukan pengunjung di website ini]</p>
<h3>Tujuan kami</h3>
<p>Kami berusaha menyajikan informasi yang jelas, bermanfaat, dan mudah dipahami. Setiap tulisan kami periksa sebelum diterbitkan, dan kami perbaiki bila ditemukan kekeliruan.</p>
<h3>Hubungi kami</h3>
<p>Punya pertanyaan, saran, atau koreksi? Kirimkan ke {!! $surat !!}.</p>
@break
@case('kontak')
<p>Anda bisa menghubungi {{ $nama }} untuk pertanyaan, saran, kerja sama, atau koreksi atas isi website ini.</p>
<ul>
@unless($email)<li><strong>Email:</strong> [Isi alamat email Anda]</li>
@endunless
@foreach($kontak as $label => $nilai)
<li><strong>{{ $label }}:</strong> {!! $label === 'Email' ? $surat : e($nilai) !!}</li>
@endforeach
</ul>
<p>Pesan yang masuk kami baca dan kami balas secepatnya pada hari kerja. Untuk koreksi tulisan, sertakan alamat halamannya supaya lebih cepat kami periksa.</p>
@break
@case('privasi')
<p>Terakhir diperbarui: {{ $tanggal }}</p>
<p>Halaman ini menjelaskan data apa saja yang dikumpulkan saat Anda membuka {{ $domain }}, untuk apa data itu dipakai, dan pilihan yang Anda miliki. Website ini dikelola oleh {{ $nama }}.</p>
<h3>Data yang dikumpulkan</h3>
<ul>
<li><strong>Data kunjungan.</strong> Alamat IP, jenis browser dan perangkat, halaman yang dibuka, waktu kunjungan, serta alamat asal kunjungan. Data ini dipakai untuk statistik dan menjaga keamanan website.</li>
<li><strong>Data yang Anda kirim sendiri.</strong> Misalnya nama, email, dan isi pesan saat Anda menulis komentar atau mengisi formulir. Data ini hanya dipakai untuk menanggapi kiriman Anda.</li>
</ul>
<h3>Cookie</h3>
<p>Cookie adalah berkas kecil yang disimpan browser. Website ini memakai cookie agar halaman dan formulir berjalan dengan benar. Anda bisa menolak atau menghapus cookie lewat pengaturan browser, tetapi sebagian fitur mungkin tidak berfungsi.</p>
<h3>Iklan Google AdSense</h3>
<ul>
<li>Pihak ketiga, termasuk Google, menggunakan cookie untuk menayangkan iklan berdasarkan kunjungan Anda sebelumnya ke website ini atau website lain.</li>
<li>Cookie iklan memungkinkan Google dan mitranya menayangkan iklan kepada Anda berdasarkan kunjungan ke website ini dan website lain di internet.</li>
<li>Anda bisa mematikan iklan yang dipersonalisasi di <a href="https://adssettings.google.com" target="_blank" rel="noopener">Setelan Iklan Google</a>. Untuk pihak ketiga lainnya, kunjungi <a href="https://www.aboutads.info" target="_blank" rel="noopener">www.aboutads.info</a>.</li>
<li>Penjelasan lengkap tersedia di halaman <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">cara Google menggunakan informasi dari website mitranya</a>.</li>
</ul>
<h3>Berbagi data</h3>
<p>Kami tidak menjual data pribadi Anda. Data hanya dibagikan kepada penyedia layanan yang membantu menjalankan website ini, atau bila diwajibkan oleh hukum.</p>
<h3>Tautan ke website lain</h3>
<p>Website ini dapat memuat tautan ke website lain. Kebijakan privasi di website tersebut berada di luar kendali kami.</p>
<h3>Hak Anda</h3>
<p>Anda bisa meminta melihat, memperbaiki, atau menghapus data pribadi yang pernah Anda kirimkan, sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi. Kirim permintaan ke {!! $surat !!}.</p>
<h3>Perubahan kebijakan</h3>
<p>Kebijakan ini dapat diperbarui sewaktu-waktu. Perubahan berlaku sejak diterbitkan di halaman ini.</p>
@break
@case('disclaimer')
<p>Seluruh informasi di {{ $domain }} disajikan oleh {{ $nama }} dengan niat baik dan untuk tujuan informasi umum.</p>
<h3>Ketepatan informasi</h3>
<p>Kami berusaha menjaga informasi tetap benar dan terbaru, tetapi tidak menjamin seluruhnya lengkap, tepat, atau bebas dari kekeliruan. Keputusan yang Anda ambil berdasarkan isi website ini menjadi tanggung jawab Anda sendiri.</p>
<h3>Bukan nasihat profesional</h3>
<p>Isi website ini bukan pengganti nasihat ahli, misalnya di bidang hukum, kesehatan, atau keuangan. Hubungi ahlinya untuk keadaan khusus Anda.</p>
<h3>Tautan dan iklan</h3>
<p>Website ini dapat memuat tautan dan iklan dari pihak ketiga, termasuk Google AdSense. Kami tidak bertanggung jawab atas isi, produk, atau layanan yang ditawarkan di sana, dan penayangannya bukan berarti kami merekomendasikannya.</p>
<h3>Hak cipta</h3>
<p>Bila Anda menemukan isi yang melanggar hak Anda atau perlu dikoreksi, hubungi {!! $surat !!}. Laporan akan kami periksa dan tindak lanjuti.</p>
@break
@case('syarat')
<p>Terakhir diperbarui: {{ $tanggal }}</p>
<p>Dengan membuka {{ $domain }}, Anda dianggap menyetujui ketentuan berikut. Website ini dikelola oleh {{ $nama }}.</p>
<h3>Penggunaan website</h3>
<ul>
<li>Gunakan website ini untuk tujuan yang sah dan tidak merugikan pihak lain.</li>
<li>Jangan mencoba mengganggu, merusak, atau masuk tanpa izin ke bagian mana pun dari website ini.</li>
</ul>
<h3>Isi website</h3>
<p>Tulisan, gambar, dan materi lain di website ini milik {{ $nama }} atau pemiliknya masing-masing. Anda boleh mengutip sebagian dengan mencantumkan sumber dan tautan ke halaman aslinya. Penggunaan ulang secara utuh memerlukan izin.</p>
<h3>Komentar dan kiriman pengunjung</h3>
<p>Anda bertanggung jawab atas isi yang Anda kirimkan. Kami dapat menghapus kiriman yang melanggar hukum, menyinggung, menyesatkan, atau berisi promosi yang mengganggu.</p>
<h3>Tanggung jawab</h3>
<p>Website ini disediakan apa adanya. Kami tidak bertanggung jawab atas kerugian yang timbul dari penggunaan isi website ini atau dari website lain yang ditautkan.</p>
<h3>Perubahan dan hukum yang berlaku</h3>
<p>Ketentuan ini dapat diperbarui sewaktu-waktu dan tunduk pada hukum Republik Indonesia. Pertanyaan dapat dikirim ke {!! $surat !!}.</p>
@break
@endswitch
