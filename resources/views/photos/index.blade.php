@php
    // Daftar album tanpa "Umum" (karena "Umum" selalu ditampilkan manual di dropdown)
    $albumOptions = $albums->reject(fn ($a) => $a === 'Umum');

    // Tampilkan folder album hanya di Semua Kenangan (tanpa pencarian)
    $showFolders = empty($selectedAlbum) && ! request('search') && $albumFolders->isNotEmpty();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Drive Kenangan</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        /* ========== Variabel & Dasar ========== */
        :root {
            --bg-app: #f4f7fb;
            --bg-surface: #ffffff;
            --border-subtle: #e6ebf2;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --accent: #2563eb;
            --accent-soft: #eff6ff;
        }

        html {
            -webkit-text-size-adjust: 100%;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-app);
            color: var(--text-main);
            padding-left: env(safe-area-inset-left);
            padding-right: env(safe-area-inset-right);
            padding-bottom: env(safe-area-inset-bottom);
            overflow-x: hidden;
        }

        .min-w-0 {
            min-width: 0;
        }

        /* ========== Header, Sidebar, Brand ========== */
        .mobile-header {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border-subtle);
            padding: calc(10px + env(safe-area-inset-top)) 14px 10px;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .sidebar {
            min-height: 100vh;
            background: var(--bg-surface);
            border-right: 1px solid var(--border-subtle);
            position: sticky;
            top: 0;
        }

        .brand-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            font-weight: 700;
            font-size: 1.05rem;
            color: var(--text-main);
            text-decoration: none;
        }

        .brand-icon {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #fff;
            font-size: 1.05rem;
            box-shadow: 0 6px 14px rgba(37, 99, 235, 0.22);
        }

        .album-link {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 3px;
            padding: 9px 14px;
            border-radius: 10px;
            color: var(--text-muted);
            font-weight: 500;
            font-size: 0.92rem;
            text-decoration: none;
            transition: all 0.18s ease;
        }

        .album-link:hover {
            background-color: #f1f5f9;
            color: var(--text-main);
        }

        .album-link.active {
            background-color: var(--accent-soft);
            color: var(--accent);
            font-weight: 600;
        }

        /* ========== Pencarian ========== */
        .top-bar {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            padding: 10px 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        }

        .search-input-group {
            min-width: 0;
            padding: 3px 8px 3px 14px;
            border: 1px solid transparent;
            border-radius: 999px;
            background: #f1f5f9;
            transition: all 0.2s ease;
        }

        .search-input-group:focus-within {
            background: #fff;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.1);
        }

        .search-input-group input {
            min-width: 0;
            border: none;
            background: transparent;
            box-shadow: none !important;
            font-size: 0.95rem;
        }

        /* ========== Kartu Foto ========== */
        /* Tanpa overflow: hidden agar dropdown tidak terpotong */
        .photo-card {
            position: relative;
            display: flex;
            flex-direction: column;
            height: 100%;
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            background: var(--bg-surface);
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .photo-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
        }

        /* Saat menu terbuka: kartu di atas kartu lain, efek hover dimatikan */
        .photo-card:has(.dropdown-menu.show) {
            z-index: 10;
            transform: none;
        }

        .thumb-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 4 / 3;
            overflow: hidden;
            border-radius: 15px 15px 0 0;
            background: #0f172a;
            cursor: pointer;
        }

        .photo-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.35s ease;
        }

        .photo-card:hover .photo-thumb {
            transform: scale(1.04);
        }

        .video-pill {
            position: absolute;
            top: 8px;
            left: 8px;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 8px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.78);
            backdrop-filter: blur(6px);
            color: #fff;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .thumb-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: flex-end;
            padding: 10px 12px;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.5), transparent 55%);
            color: #fff;
            font-size: 0.8rem;
            font-weight: 500;
            opacity: 0;
            transition: opacity 0.22s ease;
        }

        .thumb-wrapper:hover .thumb-overlay {
            opacity: 1;
        }

        .photo-title {
            font-size: 0.95rem;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .album-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            max-width: 100%;
            padding: 4px 10px;
            border-radius: 999px;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 0.74rem;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.15s ease;
        }

        .album-badge span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .album-badge:hover {
            background: #dbeafe;
            color: #1d4ed8;
        }

        /* ========== Dropdown ========== */
        .dropdown-menu {
            z-index: 1050;
            min-width: 200px;
        }

        .dropdown-menu .dropdown-item {
            padding-top: 10px;
            padding-bottom: 10px;
        }

        /* ========== Modal ========== */
        .modal-content {
            border: none;
            border-radius: 20px;
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.16);
        }

        .modal-header {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-subtle);
        }

        .modal-body {
            max-height: 75vh;
            padding: 18px;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 12px 18px;
            border-top: 1px solid var(--border-subtle);
        }

        .media-preview-box {
            width: 100%;
            max-height: 220px;
            object-fit: cover;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            background: #0f172a;
        }

        /* ========== Folder Album ========== */
        .folder-card {
            display: block;
            overflow: hidden;
            border: 1px solid var(--border-subtle);
            border-radius: 16px;
            background: var(--bg-surface);
            color: inherit;
            text-decoration: none;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }

        .folder-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 24px rgba(15, 23, 42, 0.08);
            color: inherit;
        }

        .folder-cover {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
            display: grid;
            place-items: center;
            overflow: hidden;
            background: var(--accent-soft);
            color: var(--accent);
            font-size: 2.2rem;
        }

        .folder-cover img,
        .folder-cover video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .folder-name {
            font-size: 0.95rem;
            font-weight: 600;
            line-height: 1.3;
        }

        /* ========== Tampilan Kosong ========== */
        .empty-state {
            padding: 44px 20px;
            border: 1px dashed #cbd5e1;
            border-radius: 20px;
            background: var(--bg-surface);
        }

        /* ========== Perangkat Sentuh ========== */
        /* Hover sering "menempel" di HP, jadi dimatikan */
        @media (hover: none) {
            .photo-card:hover {
                transform: none;
                box-shadow: none;
            }

            .photo-card:hover .photo-thumb {
                transform: none;
            }

            .folder-card:hover {
                transform: none;
                box-shadow: none;
            }
        }

        /* ========== Responsif ========== */
        @media (max-width: 767.98px) {
            .top-bar {
                padding: 8px 10px;
                border-radius: 14px;
            }

            .search-input-group {
                padding: 2px 6px 2px 12px;
            }

            .search-btn {
                padding-left: 14px !important;
                padding-right: 14px !important;
            }

            .photo-card {
                border-radius: 14px;
            }

            .thumb-wrapper {
                border-radius: 13px 13px 0 0;
            }

            .card-body-compact {
                padding: 10px 12px !important;
            }

            .photo-title {
                font-size: 0.86rem;
            }

            .album-badge {
                padding: 3px 8px;
                font-size: 0.7rem;
            }

            .modal-dialog {
                margin: 0.65rem;
            }
        }

        @media (max-width: 360px) {
            .photo-grid-col {
                flex: 0 0 100%;
                max-width: 100%;
            }
        }
    </style>
</head>
<body>

    {{-- ========== Header Mobile ========== --}}
    <header class="mobile-header d-md-none d-flex align-items-center justify-content-between gap-2">
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button class="btn btn-light border-0 rounded-3 p-2 flex-shrink-0"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#mobileSidebar"
                    aria-label="Buka menu album">
                <i class="bi bi-list fs-5"></i>
            </button>
            <a href="{{ route('photos.index') }}" class="brand-logo text-truncate">
                <span class="brand-icon"><i class="bi bi-images"></i></span>
                <span class="text-truncate">Drive Kenangan</span>
            </a>
        </div>

        <button class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold flex-shrink-0 shadow-sm"
                data-bs-toggle="modal"
                data-bs-target="#uploadModal"
                onclick="setUploadAlbum('')">
            <i class="bi bi-plus-lg"></i> <span class="d-none d-sm-inline">Upload</span>
        </button>
    </header>

    {{-- ========== Drawer Album (Mobile) ========== --}}
    <div class="offcanvas offcanvas-start d-md-none" tabindex="-1" id="mobileSidebar" style="max-width: 280px;">
        <div class="offcanvas-header border-bottom">
            <a href="{{ route('photos.index') }}" class="brand-logo">
                <span class="brand-icon"><i class="bi bi-images"></i></span>
                <span>Drive Kenangan</span>
            </a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>

        <div class="offcanvas-body p-3 d-flex flex-column justify-content-between">
            <div>
                <button class="btn btn-primary w-100 rounded-pill py-2 px-3 mb-4 fw-semibold shadow-sm"
                        data-bs-dismiss="offcanvas"
                        data-bs-toggle="modal"
                        data-bs-target="#uploadModal"
                        onclick="setUploadAlbum('')">
                    <i class="bi bi-plus-lg me-1"></i> Upload Foto / Video
                </button>

                <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.06em;">
                    Folder Album
                </div>

                <nav>
                    <a href="{{ route('photos.index') }}"
                       class="album-link {{ empty($selectedAlbum) ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2-fill"></i>
                        <span>Semua Kenangan</span>
                    </a>

                    @foreach($albums as $album)
                        <a href="{{ route('photos.index', ['album' => $album]) }}"
                           class="album-link {{ $selectedAlbum == $album ? 'active' : '' }}">
                            <i class="bi bi-folder2-open"></i>
                            <span class="text-truncate">{{ $album }}</span>
                        </a>
                    @endforeach
                </nav>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="mt-4 pt-3 border-top">
                @csrf
                <button type="submit" class="btn btn-outline-danger w-100 rounded-pill py-2 fw-medium">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </button>
            </form>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">

            {{-- ========== Sidebar Desktop ========== --}}
            <aside class="col-lg-2 col-md-3 d-none d-md-flex flex-column justify-content-between sidebar p-3 p-lg-4">
                <div>
                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <a href="{{ route('photos.index') }}" class="brand-logo">
                            <span class="brand-icon"><i class="bi bi-images"></i></span>
                            <span>Drive Kenangan</span>
                        </a>
                    </div>

                    <button class="btn btn-primary w-100 rounded-pill py-2 px-3 mb-4 fw-semibold shadow-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#uploadModal"
                            onclick="setUploadAlbum('')">
                        <i class="bi bi-plus-lg me-1"></i> Upload Media
                    </button>

                    <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.72rem; letter-spacing: 0.06em;">
                        Folder Album
                    </div>

                    <nav class="mb-3">
                        <a href="{{ route('photos.index') }}"
                           class="album-link {{ empty($selectedAlbum) ? 'active' : '' }}">
                            <i class="bi bi-grid-1x2-fill"></i>
                            <span>Semua Kenangan</span>
                        </a>

                        @foreach($albums as $album)
                            <a href="{{ route('photos.index', ['album' => $album]) }}"
                               class="album-link {{ $selectedAlbum == $album ? 'active' : '' }}">
                                <i class="bi bi-folder2-open"></i>
                                <span class="text-truncate">{{ $album }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                <form action="{{ route('logout') }}" method="POST" class="mt-4 pt-3 border-top">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger w-100 rounded-pill py-2 fw-medium">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </button>
                </form>
            </aside>

            {{-- ========== Konten Utama ========== --}}
            <main class="col-lg-10 col-md-9 col-12 p-3 p-lg-4">

                {{-- Pencarian --}}
                <div class="top-bar mb-3 mb-md-4">
                    <form action="{{ route('photos.index') }}" method="GET" class="d-flex gap-2 align-items-center">
                        @if(!empty($selectedAlbum))
                            <input type="hidden" name="album" value="{{ $selectedAlbum }}">
                        @endif

                        <div class="search-input-group d-flex align-items-center flex-grow-1">
                            <i class="bi bi-search text-muted me-2 flex-shrink-0"></i>
                            <input type="text"
                                   id="searchInput"
                                   name="search"
                                   class="form-control"
                                   placeholder="{{ !empty($selectedAlbum) ? 'Cari di ' . $selectedAlbum . '...' : 'Telusuri foto atau video...' }}"
                                   value="{{ request('search') }}">

                            @if(request('search'))
                                <a href="{{ route('photos.index', !empty($selectedAlbum) ? ['album' => $selectedAlbum] : []) }}"
                                   class="btn btn-sm text-muted border-0 flex-shrink-0 p-1"
                                   title="Hapus pencarian">
                                    <i class="bi bi-x-circle-fill"></i>
                                </a>
                            @endif
                        </div>

                        <button class="btn btn-dark rounded-pill px-4 py-2 fw-medium flex-shrink-0 search-btn" type="submit">
                            Cari
                        </button>
                    </form>
                </div>

                {{-- Judul halaman & tombol tambah cepat --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mb-md-4">
                    <div class="min-w-0">
                        @if(!empty($selectedAlbum))
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                                    <i class="bi bi-folder2-open me-1"></i> Album
                                </span>
                                <h4 class="fw-bold mb-0 fs-5 text-break">{{ $selectedAlbum }}</h4>
                            </div>
                        @else
                            <h4 class="fw-bold mb-0 fs-5">Semua Kenangan</h4>
                            <small class="text-muted">
                                {{ $albumFolders->count() }} album &middot; {{ $photos->count() }} foto & video tanpa album
                            </small>
                        @endif
                    </div>

                    @if(!empty($selectedAlbum))
                        <button class="btn btn-primary btn-sm rounded-pill px-3 px-md-4 py-2 fw-medium shadow-sm"
                                data-bs-toggle="modal"
                                data-bs-target="#uploadModal"
                                onclick="setUploadAlbum('{{ $selectedAlbum }}')">
                            <i class="bi bi-plus-circle me-1"></i> Tambah ke {{ $selectedAlbum }}
                        </button>
                    @endif
                </div>

                {{-- Notifikasi --}}
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3 mb-md-4" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3 mb-md-4" role="alert">
                        <div class="fw-semibold mb-1">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>Terjadi kesalahan:
                        </div>
                        <ul class="mb-0 small">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                {{-- Folder album (hanya di Semua Kenangan) --}}
                @if($showFolders)
                    <div class="fw-bold mb-2">Album</div>
                    <div class="row g-2 g-sm-3 g-md-4 mb-4">
                        @foreach($albumFolders as $folder)
                            @php $cover = $folder->cover; @endphp
                            <div class="col-6 col-md-4 col-xl-3">
                                <a href="{{ route('photos.index', ['album' => $folder->album]) }}" class="folder-card">
                                    <div class="folder-cover">
                                        @if($cover && $cover->media_type === 'video')
                                            <video src="{{ asset('storage/' . $cover->file_path) }}#t=0.5"
                                                   preload="metadata"
                                                   muted
                                                   playsinline></video>
                                        @elseif($cover)
                                            <img src="{{ asset('storage/' . $cover->file_path) }}"
                                                 loading="lazy"
                                                 alt="{{ $folder->album }}">
                                        @else
                                            <i class="bi bi-folder2-open"></i>
                                        @endif
                                    </div>
                                    <div class="p-3 card-body-compact">
                                        <div class="folder-name text-truncate">
                                            <i class="bi bi-folder2 text-primary me-1"></i>{{ $folder->album }}
                                        </div>
                                        <small class="text-muted">{{ $folder->total }} item</small>
                                    </div>
                                </a>
                            </div>
                        @endforeach
                    </div>

                    @if($photos->isNotEmpty())
                        <div class="fw-bold mb-2">Foto & Video</div>
                    @endif
                @endif

                {{-- Grid foto & video --}}
                <div class="row g-2 g-sm-3 g-md-4">
                    @forelse($photos as $photo)
                        @php
                            $isVideo  = ($photo->media_type === 'video');
                            $mediaUrl = asset('storage/' . $photo->file_path);
                        @endphp

                        {{-- Kartu --}}
                        <div class="col-6 col-md-4 col-xl-3 photo-grid-col">
                            <div class="photo-card">
                                <div class="thumb-wrapper"
                                     data-bs-toggle="modal"
                                     data-bs-target="#previewModal{{ $photo->id }}">
                                    @if($isVideo)
                                        <span class="video-pill">
                                            <i class="bi bi-play-fill"></i> Video
                                        </span>
                                        <video src="{{ $mediaUrl }}#t=0.5"
                                               class="photo-thumb"
                                               preload="metadata"
                                               muted
                                               playsinline></video>
                                    @else
                                        <img src="{{ $mediaUrl }}"
                                             class="photo-thumb"
                                             loading="lazy"
                                             alt="{{ $photo->title }}">
                                    @endif

                                    <div class="thumb-overlay d-none d-sm-flex">
                                        <span>
                                            <i class="bi {{ $isVideo ? 'bi-play-circle' : 'bi-eye' }} me-1"></i>
                                            {{ $isVideo ? 'Putar video' : 'Lihat detail' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="p-3 card-body-compact d-flex flex-column justify-content-between flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start gap-1">
                                        <div class="min-w-0 flex-grow-1">
                                            <h6 class="fw-semibold mb-1 mb-sm-2 text-truncate photo-title" title="{{ $photo->title }}">
                                                {{ $photo->title }}
                                            </h6>

                                            @if(!empty($photo->album))
                                                <a href="{{ route('photos.index', ['album' => $photo->album]) }}" class="album-badge">
                                                    <i class="bi bi-folder2 flex-shrink-0"></i>
                                                    <span>{{ $photo->album }}</span>
                                                </a>
                                            @endif
                                        </div>

                                        {{-- Menu titik tiga --}}
                                        <div class="dropdown flex-shrink-0">
                                            <button class="btn btn-sm btn-light rounded-circle px-2 py-1"
                                                    type="button"
                                                    data-bs-toggle="dropdown"
                                                    data-bs-popper-config='{"strategy":"fixed"}'
                                                    aria-expanded="false"
                                                    title="Opsi"
                                                    style="min-width: 34px; min-height: 34px;">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>

                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                                <li>
                                                    <button class="dropdown-item"
                                                            type="button"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#editModal{{ $photo->id }}">
                                                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Info / Ganti Media
                                                    </button>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item"
                                                       href="{{ $mediaUrl }}"
                                                       download="{{ $photo->title }}">
                                                        <i class="bi bi-download me-2 text-success"></i>Download
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <form action="{{ route('photos.destroy', $photo->id) }}"
                                                          method="POST"
                                                          onsubmit="return confirm('Hapus kenangan ini secara permanen?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="dropdown-item text-danger">
                                                            <i class="bi bi-trash3 me-2"></i>Hapus
                                                        </button>
                                                    </form>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Modal Preview --}}
                        <div class="modal fade preview-media-modal" id="previewModal{{ $photo->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                                            <h5 class="modal-title fw-bold mb-0 fs-6 text-break">{{ $photo->title }}</h5>

                                            @if(!empty($photo->album))
                                                <span class="album-badge">
                                                    <i class="bi bi-folder2"></i>
                                                    <span>{{ $photo->album }}</span>
                                                </span>
                                            @endif
                                        </div>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body text-center">
                                        @if($isVideo)
                                            <video src="{{ $mediaUrl }}"
                                                   class="w-100 rounded-4 shadow-sm mb-3 bg-dark"
                                                   style="max-height: 62vh;"
                                                   controls
                                                   playsinline></video>
                                        @else
                                            <img src="{{ $mediaUrl }}"
                                                 class="img-fluid rounded-4 shadow-sm mb-3"
                                                 style="max-height: 60vh; object-fit: contain;"
                                                 alt="{{ $photo->title }}">
                                        @endif

                                        @if($photo->description)
                                            <p class="text-muted text-start mb-0 bg-light p-3 rounded-3 small">
                                                {{ $photo->description }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="modal-footer flex-column align-items-stretch gap-3">
                                        {{-- Tambahkan ke album --}}
                                        <form action="{{ route('photos.album', $photo->id) }}"
                                              method="POST"
                                              class="d-flex gap-2">
                                            @csrf
                                            @method('PATCH')

                                            <select name="album" class="form-select form-select-sm rounded-pill" required>
                                                <option value="" disabled {{ empty($photo->album) ? 'selected' : '' }}>Pilih album...</option>
                                                @foreach($albumOptions as $album)
                                                    <option value="{{ $album }}" {{ $photo->album == $album ? 'selected' : '' }}>
                                                        {{ $album }}
                                                    </option>
                                                @endforeach
                                            </select>

                                            <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 flex-shrink-0">
                                                <i class="bi bi-folder-plus me-1"></i> Tambahkan
                                            </button>
                                        </form>

                                        {{-- Waktu, download, hapus --}}
                                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <small class="text-muted">
                                                {{ $photo->created_at?->diffForHumans() ?? '' }}
                                            </small>

                                            <div class="d-flex gap-2">
                                                <a href="{{ $mediaUrl }}"
                                                   download="{{ $photo->title }}"
                                                   class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                                    <i class="bi bi-download me-1"></i> Download
                                                </a>

                                                <form action="{{ route('photos.destroy', $photo->id) }}"
                                                      method="POST"
                                                      onsubmit="return confirm('Hapus kenangan ini secara permanen?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                                                        <i class="bi bi-trash3 me-1"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Modal Edit --}}
                        <div class="modal fade" id="editModal{{ $photo->id }}" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                                <form action="{{ route('photos.update', $photo->id) }}"
                                      method="POST"
                                      enctype="multipart/form-data"
                                      class="modal-content">
                                    @csrf
                                    @method('PUT')

                                    <div class="modal-header">
                                        <h5 class="modal-title fw-bold fs-6">
                                            <i class="bi bi-pencil-square me-2 text-primary"></i>Edit Kenangan
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <div class="mb-3 text-center">
                                            @if($isVideo)
                                                <video id="editVideoPreview{{ $photo->id }}"
                                                       src="{{ $mediaUrl }}"
                                                       class="media-preview-box"
                                                       controls
                                                       playsinline></video>
                                                <img id="editImagePreview{{ $photo->id }}"
                                                     src=""
                                                     class="media-preview-box d-none"
                                                     alt="Preview">
                                            @else
                                                <img id="editImagePreview{{ $photo->id }}"
                                                     src="{{ $mediaUrl }}"
                                                     class="media-preview-box"
                                                     alt="{{ $photo->title }}">
                                                <video id="editVideoPreview{{ $photo->id }}"
                                                       src=""
                                                       class="media-preview-box d-none"
                                                       controls
                                                       playsinline></video>
                                            @endif
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-medium">Judul</label>
                                            <input type="text" name="title" class="form-control rounded-3" value="{{ $photo->title }}" required>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-medium">Pilih Album yang Sudah Ada</label>
                                            <select name="album_select" class="form-select rounded-3">
                                                <option value="" {{ empty($photo->album) ? 'selected' : '' }}>Tanpa album (hanya di Semua Kenangan)</option>
                                                <option value="Umum" {{ $photo->album == 'Umum' ? 'selected' : '' }}>Umum</option>
                                                @foreach($albumOptions as $album)
                                                    <option value="{{ $album }}" {{ $photo->album == $album ? 'selected' : '' }}>
                                                        {{ $album }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-medium">
                                                Atau Buat Album Baru <span class="text-muted fw-normal small">(opsional)</span>
                                            </label>
                                            <input type="text" name="album_new" class="form-control rounded-3" placeholder="Kosongkan jika memakai album di atas">
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label fw-medium">Catatan / Cerita</label>
                                            <textarea name="description" class="form-control rounded-3" rows="2">{{ $photo->description }}</textarea>
                                        </div>

                                        <div class="mb-0">
                                            <label class="form-label fw-medium">
                                                Ganti File Foto / Video <span class="text-muted fw-normal small">(opsional)</span>
                                            </label>
                                            <input type="file"
                                                   name="media"
                                                   class="form-control rounded-3"
                                                   accept="image/*,video/*"
                                                   onchange="previewMedia(this, 'editImagePreview{{ $photo->id }}', 'editVideoPreview{{ $photo->id }}', false)">
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-medium">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                    @empty
                        @unless($showFolders)
                            <div class="col-12">
                                <div class="empty-state text-center">
                                    <div class="mb-3 text-primary" style="font-size: 2.3rem;">
                                        <i class="bi bi-cloud-arrow-up"></i>
                                    </div>
                                    <h5 class="fw-bold">Belum ada foto atau video di sini</h5>
                                    <p class="text-muted mb-4 small">Simpan foto dan video terbaikmu ke dalam album agar rapi.</p>
                                    <button class="btn btn-primary rounded-pill px-4 fw-medium"
                                            data-bs-toggle="modal"
                                            data-bs-target="#uploadModal"
                                            onclick="setUploadAlbum('')">
                                        <i class="bi bi-plus-lg me-1"></i> Upload Pertama
                                    </button>
                                </div>
                            </div>
                        @endunless
                    @endforelse
                </div>
            </main>
        </div>
    </div>

    {{-- ========== Modal Upload ========== --}}
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form action="{{ route('photos.store') }}"
                  method="POST"
                  enctype="multipart/form-data"
                  class="modal-content">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title fw-bold fs-6">
                        <i class="bi bi-cloud-upload me-2 text-primary"></i>Upload Foto / Video
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium">
                            Judul <span class="text-muted fw-normal small">(opsional)</span>
                        </label>
                        <input type="text" name="title" class="form-control rounded-3" placeholder="Kosongkan untuk memakai nama file">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium">Pilih Album yang Sudah Ada</label>
                        <select name="album_select" id="uploadAlbumSelect" class="form-select rounded-3">
                            <option value="" selected>Tanpa album</option>
                            @foreach($albumOptions as $album)
                                <option value="{{ $album }}">{{ $album }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium">
                            Atau Buat Album Baru <span class="text-muted fw-normal small">(opsional)</span>
                        </label>
                        <input type="text" name="album_new" class="form-control rounded-3" placeholder="Kosongkan jika memakai album di atas, misal: Pantai">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium">Catatan / Cerita</label>
                        <textarea name="description" class="form-control rounded-3" rows="2" placeholder="Cerita singkat di balik momen ini..."></textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-medium">Pilih File Foto atau Video</label>
                        <input type="file"
                               name="media"
                               id="uploadMediaInput"
                               class="form-control rounded-3 mb-2"
                               accept="image/*,video/*"
                               onchange="previewMedia(this, 'uploadImagePreview', 'uploadVideoPreview', true)"
                               required>
                        <img id="uploadImagePreview"
                             src=""
                             class="media-preview-box d-none"
                             alt="Preview Foto">
                        <video id="uploadVideoPreview"
                               src=""
                               class="media-preview-box d-none"
                               controls
                               playsinline></video>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-medium">Upload</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        /** Pilih album default di form upload ('' = tanpa album). */
        function setUploadAlbum(albumName) {
            const select = document.getElementById('uploadAlbumSelect');
            if (!select) return;

            const exists = Array.from(select.options).some(opt => opt.value === albumName);
            select.value = exists ? albumName : '';
        }

        /** Sembunyikan elemen preview dan kosongkan sumbernya. */
        function resetPreview(el) {
            if (!el) return;
            if (el.tagName === 'VIDEO') el.pause();
            el.classList.add('d-none');
            el.removeAttribute('src');
        }

        /** Tampilkan preview foto atau video dari file yang dipilih. */
        function previewMedia(input, imgId, videoId, hideWhenEmpty) {
            const imgEl = document.getElementById(imgId);
            const vidEl = document.getElementById(videoId);
            const file = input.files && input.files[0];

            if (!file) {
                if (hideWhenEmpty) {
                    resetPreview(imgEl);
                    resetPreview(vidEl);
                }
                return;
            }

            const url = URL.createObjectURL(file);
            const isVideo = file.type.startsWith('video/');
            const showEl = isVideo ? vidEl : imgEl;
            const hideEl = isVideo ? imgEl : vidEl;

            resetPreview(hideEl);
            if (showEl) {
                showEl.src = url;
                showEl.classList.remove('d-none');
            }
        }

        // Hentikan video saat modal preview ditutup
        document.querySelectorAll('.preview-media-modal').forEach(modalEl => {
            modalEl.addEventListener('hidden.bs.modal', () => {
                const vid = modalEl.querySelector('video');
                if (vid) {
                    vid.pause();
                    vid.currentTime = 0;
                }
            });
        });

        // Reset form upload saat modal ditutup
        const uploadModalEl = document.getElementById('uploadModal');
        if (uploadModalEl) {
            uploadModalEl.addEventListener('hidden.bs.modal', () => {
                const input = document.getElementById('uploadMediaInput');
                if (input) input.value = '';

                setUploadAlbum('');
                resetPreview(document.getElementById('uploadImagePreview'));
                resetPreview(document.getElementById('uploadVideoPreview'));
            });
        }
    </script>
</body>
</html>