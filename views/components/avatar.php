<?php
/**
 * Komponen avatar pengguna.
 *
 * Urutan prioritas tampilan:
 * 1. Foto profil internal NGUMPULCILEGON (local_avatar)
 * 2. Foto profil Google (avatar)
 * 3. Maskot Badi sebagai default
 *
 * Properti:
 * - $user (array) data pengguna: name, avatar, local_avatar
 * - $size (string) xs|sm|md|lg|xl|2xl
 * - $class (string) kelas tambahan
 */
use App\Services\AvatarService;

$user = is_array($user ?? null) ? $user : [];
$size = $size ?? 'md';
$class = isset($class) ? (string) $class : '';

$name = trim((string) ($user['name'] ?? 'Pengguna'));

if ($name === '') {
    $name = 'Pengguna';
}

$resolved = AvatarService::resolve($user);
$avatarUrl = (string) $resolved['url'];
$isBadi = $avatarUrl === '';
$isGoogle = $resolved['source'] === 'google';

$classes = ['avatar', 'avatar-' . $size];

if ($isBadi) {
    $classes[] = 'avatar-badi';
}

if ($class !== '') {
    $classes[] = $class;
}
?>
<span class="<?= e(implode(' ', $classes)) ?>" data-user-avatar aria-hidden="<?= $isBadi ? 'true' : 'false' ?>">
    <?php if ($isBadi): ?>
        <img src="<?= e(asset('images/badi-welcome.png')) ?>"
             alt=""
             class="avatar-badi-img"
             loading="lazy"
             decoding="async">
    <?php else: ?>
        <img src="<?= e($avatarUrl) ?>"
             alt="Foto profil <?= e($name) ?>"
             loading="lazy"
             <?= $isGoogle ? 'referrerpolicy="no-referrer"' : '' ?>>
    <?php endif; ?>
</span>
