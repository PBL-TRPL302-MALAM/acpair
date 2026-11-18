<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin AcPair - Verifikasi Teknisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ route('admin.teknisi.index') }}">
                AcPair Admin
            </a>
            <span class="navbar-text text-white-50 small">
                Panel Verifikasi Teknisi
            </span>
        </div>
    </nav>

    <main class="container py-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h1 class="h4 mb-1">Verifikasi Pendaftaran Teknisi</h1>
                <p class="text-muted mb-0 small">Setujui atau tolak akun teknisi sebelum dapat login ke aplikasi.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Teknisi</div>
                        <div class="fs-4 fw-bold">{{ $ringkasan['total'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Menunggu</div>
                        <div class="fs-4 fw-bold text-warning">{{ $ringkasan['menunggu'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Disetujui</div>
                        <div class="fs-4 fw-bold text-success">{{ $ringkasan['disetujui'] }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Ditolak</div>
                        <div class="fs-4 fw-bold text-danger">{{ $ringkasan['ditolak'] }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h2 class="h6 mb-0 fw-semibold">Daftar Teknisi</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>No. Telepon</th>
                            <th>Domisili Kota</th>
                            <th>Kompetensi</th>
                            <th>Ketersediaan</th>
                            <th>Rating</th>
                            <th>Status Verifikasi</th>
                            <th>Terdaftar</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($teknisiList as $teknisi)
                            <tr>
                                <td class="text-muted">#{{ $teknisi->id }}</td>
                                <td class="fw-medium">{{ $teknisi->nama }}</td>
                                <td>{{ $teknisi->no_telepon }}</td>
                                <td>{{ $teknisi->domisili_kota ?? '-' }}</td>
                                <td>{{ $teknisi->kompetensi ?? '-' }}</td>
                                <td>
                                    @if ($teknisi->status_ketersediaan === 'online')
                                        <span class="badge text-bg-success">Online</span>
                                    @else
                                        <span class="badge text-bg-secondary">Offline</span>
                                    @endif
                                </td>
                                <td>{{ number_format((float) $teknisi->rating_rata, 1) }}</td>
                                <td>
                                    @if ($teknisi->status_verifikasi === 'disetujui')
                                        <span class="badge text-bg-success">Disetujui</span>
                                    @elseif ($teknisi->status_verifikasi === 'ditolak')
                                        <span class="badge text-bg-danger">Ditolak</span>
                                    @else
                                        <span class="badge text-bg-warning">Menunggu</span>
                                    @endif
                                </td>
                                <td class="text-muted small">{{ $teknisi->created_at }}</td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <form method="POST" action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}">
                                            @csrf
                                            <input type="hidden" name="status_verifikasi" value="disetujui">
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-success"
                                                @disabled($teknisi->status_verifikasi === 'disetujui')
                                            >
                                                Setujui
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.teknisi.verifikasi', $teknisi->id) }}">
                                            @csrf
                                            <input type="hidden" name="status_verifikasi" value="ditolak">
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                @disabled($teknisi->status_verifikasi === 'ditolak')
                                            >
                                                Tolak
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted py-4">
                                    Belum ada data teknisi yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
