<div class="usr-ganti">
    @include('cms::backend.users.foto', ['besar' => true])
    <div class="tnt-aksi">
        <label class="tnt-tombol mb-0">Pilih foto<input type="file" name="photo" class="upload sr-only" accept="image/jpeg,image/png,image/webp" data-foto></label>
        <button type="button" class="tnt-tombol" data-hapus-foto @if(!($user?->photo && media_exists($user->photo))) hidden @endif>Hapus foto</button>
        <input type="hidden" name="hapus_foto" value="0">
    </div>
</div>
<div class="tnt-dua">
    <div class="tnt-kolom"><label for="usr-nama">Nama</label><input class="tnt-isian" id="usr-nama" name="name" type="text" maxlength="100" value="{{ old('name', $user?->name) }}" autocomplete="off" required></div>
    <div class="tnt-kolom"><label for="usr-email">Email</label><input class="tnt-isian" id="usr-email" name="email" type="email" maxlength="100" value="{{ old('email', $user?->email) }}" autocomplete="off" required></div>
    <div class="tnt-kolom"><label for="usr-username">Username</label><input class="tnt-isian" id="usr-username" name="username" type="text" minlength="5" maxlength="50" value="{{ old('username', $user?->username) }}" autocapitalize="none" autocomplete="off" spellcheck="false" required><p class="tnt-redup">Dipakai untuk masuk. Minimal 5 karakter, tanpa spasi.</p></div>
</div>
