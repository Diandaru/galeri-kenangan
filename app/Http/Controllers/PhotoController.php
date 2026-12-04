<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PhotoController extends Controller
{
    private const IMAGE_MIMES = ['jpeg', 'png', 'jpg', 'webp', 'gif'];
    private const VIDEO_MIMES = ['mp4', 'mov', 'webm', 'avi', 'mkv'];

    public function index(Request $request)
    {
        $query = Photo::latest();

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('album')) {
            // Halaman album: hanya isi album tersebut
            $query->where('album', $request->album);
        } elseif (! $request->filled('search')) {
            // Semua Kenangan: hanya foto/video yang tidak berada di album.
            // (Saat mencari tanpa memilih album, pencarian tetap mencakup semuanya.)
            $query->where(function ($q) {
                $q->whereNull('album')->orWhere('album', '');
            });
        }

        $photos = $query->get();
        $albums = Photo::whereNotNull('album')
            ->where('album', '!=', '')
            ->select('album')
            ->distinct()
            ->orderBy('album')
            ->pluck('album');

        // Folder album untuk ditampilkan di Semua Kenangan:
        // nama album, jumlah isi, dan sampul (media terbaru di album itu)
        $albumFolders = Photo::select('album', DB::raw('COUNT(*) as total'), DB::raw('MAX(id) as cover_id'))
            ->whereNotNull('album')
            ->where('album', '!=', '')
            ->groupBy('album')
            ->orderBy('album')
            ->get();

        $covers = Photo::whereIn('id', $albumFolders->pluck('cover_id'))->get()->keyBy('id');
        $albumFolders->each(fn ($folder) => $folder->setRelation('cover', $covers->get($folder->cover_id)));

        $selectedAlbum = $request->album;

        return view('photos.index', compact('photos', 'albums', 'albumFolders', 'selectedAlbum'));
    }

    public function store(Request $request)
    {
        $allMimes = implode(',', array_merge(self::IMAGE_MIMES, self::VIDEO_MIMES));

        $request->validate([
            'title'        => 'nullable|string|max:255',
            'album_select' => 'nullable|string|max:100',
            'album_new'    => 'nullable|string|max:100',
            'description'  => 'nullable|string',
            'media'        => "required|file|mimes:{$allMimes}|max:102400", // Maks 100MB
        ]);

        $file = $request->file('media');

        // Judul opsional: jika kosong, pakai nama file tanpa ekstensi
        $title = trim((string) $request->title);
        if ($title === '') {
            $title = Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 255, '');
        }
        $mediaType = $this->detectMediaType($file->getClientOriginalExtension());

        // Kosong = tanpa album (hanya tampil di "Semua Kenangan").
        // Masuk ke album hanya jika user memilih album / membuat album baru.
        $albumName = $this->resolveAlbum($request->album_new, $request->album_select);
        $path = $file->store('kenangan', 'public');

        Photo::create([
            'title'       => $title,
            'album'       => $albumName,
            'description' => $request->description,
            'file_path'   => $path,
            'media_type'  => $mediaType,
        ]);

        $label = $mediaType === 'video' ? 'Video' : 'Foto';
        $message = $albumName === ''
            ? "{$label} berhasil ditambahkan ke Semua Kenangan!"
            : "{$label} berhasil ditambahkan ke album \"{$albumName}\"!";

        // Masuk album -> buka album itu; tanpa album -> buka Semua Kenangan
        return redirect()
            ->route('photos.index', ['album' => $albumName !== '' ? $albumName : null])
            ->with('success', $message);
    }

    public function update(Request $request, Photo $photo)
    {
        $allMimes = implode(',', array_merge(self::IMAGE_MIMES, self::VIDEO_MIMES));

        $request->validate([
            'title'        => 'required|string|max:255',
            'album_select' => 'nullable|string|max:100',
            'album_new'    => 'nullable|string|max:100',
            'description'  => 'nullable|string',
            'media'        => "nullable|file|mimes:{$allMimes}|max:102400",
        ]);

        $albumName = $this->resolveAlbum($request->album_new, $request->album_select);

        $data = [
            'title'       => $request->title,
            'album'       => $albumName,
            'description' => $request->description,
        ];

        if ($request->hasFile('media')) {
            $file = $request->file('media');
            Storage::disk('public')->delete($photo->file_path);
            $data['file_path'] = $file->store('kenangan', 'public');
            $data['media_type'] = $this->detectMediaType($file->getClientOriginalExtension());
        }

        $photo->update($data);

        return redirect()->route('photos.index', ['album' => $albumName !== '' ? $albumName : null])
            ->with('success', 'Detail kenangan diperbarui!');
    }

    /**
     * Menambahkan / memindahkan satu kenangan ke album yang sudah ada.
     */
    public function moveToAlbum(Request $request, Photo $photo)
    {
        $existingAlbums = Photo::whereNotNull('album')
            ->where('album', '!=', '')
            ->distinct()
            ->pluck('album')
            ->all();

        $validated = $request->validate([
            'album' => ['required', 'string', Rule::in($existingAlbums)],
        ]);

        $photo->update(['album' => $validated['album']]);

        return redirect()->back()
            ->with('success', "Kenangan dipindahkan ke album \"{$validated['album']}\"!");
    }

    public function destroy(Photo $photo)
    {
        $currentAlbum = $photo->album;
        Storage::disk('public')->delete($photo->file_path);
        $photo->delete();

        $hasAlbum = !empty($currentAlbum) && $currentAlbum !== 'Umum';

        return redirect()->route('photos.index', ['album' => $hasAlbum ? $currentAlbum : null])
            ->with('success', 'Kenangan berhasil dihapus!');
    }

    private function detectMediaType(string $extension): string
    {
        return in_array(strtolower($extension), self::VIDEO_MIMES, true) ? 'video' : 'image';
    }

    /**
     * Mengembalikan nama album, atau string kosong jika tidak ada album dipilih.
     * "Umum" hanya dipakai kalau user memilihnya sendiri.
     */
    private function resolveAlbum(?string $newAlbum, ?string $selectedAlbum): string
    {
        $raw = trim((string) $newAlbum) !== '' ? $newAlbum : $selectedAlbum;
        $clean = trim((string) $raw);

        if ($clean === '') {
            return '';
        }

        return Str::title(mb_strtolower($clean));
    }
}