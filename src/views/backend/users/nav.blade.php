<nav class="usr-nav" aria-label="Kelola pengguna">
    <a wire:navigate href="{{ route('user') }}" class="{{ $kini === 'user' ? 'kini' : '' }}" data-toggle="tooltip" data-trigger="hover" data-placement="bottom" title="Akun yang bisa masuk ke panel"><i class="fa fa-users" style="color:#2563eb" aria-hidden="true"></i>Pengguna</a>
    <a wire:navigate href="{{ route('role') }}" class="{{ $kini === 'role' ? 'kini' : '' }}" data-toggle="tooltip" data-trigger="hover" data-placement="bottom" title="Apa saja yang boleh dibuka tiap role"><i class="fa fa-key" style="color:#b45309" aria-hidden="true"></i>Role dan hak akses</a>
</nav>
