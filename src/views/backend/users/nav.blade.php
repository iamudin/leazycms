<nav class="usr-nav" aria-label="Kelola pengguna">
    <a wire:navigate href="{{ route('user') }}" class="{{ $kini === 'user' ? 'kini' : '' }}">Pengguna</a>
    <a wire:navigate href="{{ route('role') }}" class="{{ $kini === 'role' ? 'kini' : '' }}">Role dan hak akses</a>
</nav>
