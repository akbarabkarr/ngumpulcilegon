<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\PlaceCategory;
use Throwable;

/**
 * Manajemen kategori tempat Cilegon Places oleh admin.
 */
final class AdminPlaceCategoryController extends AdminController
{
    public function index(Request $request): Response
    {
        return $this->adminPage('admin.place-categories', 'place_categories', [
            'title' => 'Kategori Tempat',
            'categories' => PlaceCategory::allWithCounts(),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request, null);

        if (isset($data['errors'])) {
            $this->setErrors($data['errors']);
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/tempat/kategori', 302);
        }

        $slug = $this->uniqueSlug($data['name']);

        try {
            $id = PlaceCategory::create([
                'name' => $data['name'],
                'slug' => $slug,
                'icon' => $data['icon'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'sort_order' => $data['sort_order'],
                'status' => $data['status'],
            ]);
        } catch (Throwable) {
            $this->toast('error', 'Kategori tempat gagal ditambahkan. Periksa kembali data.');

            return redirect('/admin/tempat/kategori', 302);
        }

        $this->audit($request, 'place_category.create', 'place_category', $id, 'Menambah kategori tempat "' . $data['name'] . '".');
        $this->toast('success', 'Kategori tempat "' . $data['name'] . '" berhasil ditambahkan.');

        return redirect('/admin/tempat/kategori', 302);
    }

    public function update(Request $request, string $id): Response
    {
        $categoryId = $this->idFromParam($id);
        $category = $categoryId > 0 ? PlaceCategory::find($categoryId) : null;

        if ($category === null) {
            $this->toast('error', 'Kategori tempat tidak ditemukan.');

            return redirect('/admin/tempat/kategori', 302);
        }

        $data = $this->validated($request, $categoryId);

        if (isset($data['errors'])) {
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/tempat/kategori', 302);
        }

        PlaceCategory::update($categoryId, [
            'name' => $data['name'],
            'icon' => $data['icon'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'sort_order' => $data['sort_order'],
            'status' => $data['status'],
        ]);

        $this->audit($request, 'place_category.update', 'place_category', $categoryId, 'Memperbarui kategori tempat "' . (string) $category['name'] . '" menjadi "' . $data['name'] . '".');
        $this->toast('success', 'Kategori tempat berhasil diperbarui.');

        return redirect('/admin/tempat/kategori', 302);
    }

    public function destroy(Request $request, string $id): Response
    {
        $categoryId = $this->idFromParam($id);
        $category = $categoryId > 0 ? PlaceCategory::find($categoryId) : null;

        if ($category === null) {
            $this->toast('error', 'Kategori tempat tidak ditemukan.');

            return redirect('/admin/tempat/kategori', 302);
        }

        $used = PlaceCategory::placeCount($categoryId);

        if ($used > 0) {
            $this->toast('error', 'Kategori tidak dapat dihapus karena masih dipakai oleh ' . $used . ' tempat. Nonaktifkan kategori ini sebagai gantinya.');

            return redirect('/admin/tempat/kategori', 302);
        }

        try {
            PlaceCategory::delete($categoryId);
        } catch (Throwable) {
            $this->toast('error', 'Kategori tempat gagal dihapus.');

            return redirect('/admin/tempat/kategori', 302);
        }

        $this->audit($request, 'place_category.delete', 'place_category', $categoryId, 'Menghapus kategori tempat "' . (string) $category['name'] . '".');
        $this->toast('success', 'Kategori tempat berhasil dihapus.');

        return redirect('/admin/tempat/kategori', 302);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')) ?? '');
        $icon = strtolower(trim((string) $request->input('icon', 'map-pin')));
        $description = trim((string) $request->input('description', ''));
        $sortRaw = trim((string) $request->input('sort_order', '0'));
        $status = trim((string) $request->input('status', 'active'));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama kategori wajib diisi.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama kategori harus 2 sampai 100 karakter.';
        } elseif (PlaceCategory::nameExists($name, $ignoreId ?? 0)) {
            $errors['name'] = 'Nama kategori sudah digunakan.';
        }

        if ($icon === '') {
            $icon = 'map-pin';
        }

        if (!preg_match('/^[a-z0-9-]{2,40}$/', $icon)) {
            $errors['icon'] = 'Nama ikon hanya boleh huruf kecil, angka, dan tanda hubung.';
        }

        if (mb_strlen($description) > 255) {
            $errors['description'] = 'Deskripsi maksimal 255 karakter.';
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors['status'] = 'Status kategori tidak valid.';
        }

        $sortOrder = ctype_digit($sortRaw) ? (int) $sortRaw : (str_starts_with($sortRaw, '-') ? 0 : (int) $sortRaw);
        $sortOrder = max(0, min(999, $sortOrder));

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return [
            'name' => $name,
            'icon' => $icon,
            'description' => $description,
            'sort_order' => $sortOrder,
            'status' => $status,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower($name);
        $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
        $base = trim($base, '-');
        $base = $base !== '' ? $base : 'kategori-tempat';
        $base = substr($base, 0, 85);
        $slug = $base;
        $suffix = 2;

        while (PlaceCategory::slugExists($slug)) {
            $slug = substr($base, 0, 80) . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
