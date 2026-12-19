<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$redirect = safe_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? '');

if ($user = current_user()) {
    redirect_to($redirect ?: ($user['role'] === 'admin' ? 'admin/index.php' : 'musteri_paneli.php'));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(post_text('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $error = 'Oturum doğrulaması geçersiz. Lütfen yeniden deneyin.';
    } else {
        $st = db()->prepare('SELECT id, password_hash, role FROM users WHERE email = :email');
        $st->execute(['email' => $email]);
        $row = $st->fetch();
        if ($row && password_verify($password, $row['password_hash'])) {
            login_user((int) $row['id']);
            redirect_to($redirect ?: ($row['role'] === 'admin' ? 'admin/index.php' : 'musteri_paneli.php'));
        }
        $error = 'E-posta ya da şifre hatalı.';
    }
}

$page_title  = 'Giriş yap | Fare\'nin Evi';
$active_page = 'login';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="auth__form storybook-corner">
    <h1>Tekrar hoş geldiniz</h1>
    <p>Ocak yanıyor, köşeniz sizi bekliyor; içeri buyurun.</p>
    <?php if (strpos($redirect, 'rezervasyon.php') === 0): ?><p class="notice">Seçtiğiniz masayı aklımızda tuttuk. Giriş yapınca masanızı ayırtabilirsiniz.</p><?php endif; ?>
    <?php if ($error): ?><p class="notice notice--error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="login.php">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
      <label class="field"><span>E-posta</span><input type="email" name="email" id="email" value="<?= e($email) ?>" autocomplete="email" required></label>
      <label class="field"><span>Şifre</span><input type="password" name="password" id="password" autocomplete="current-password" required></label>
      <button class="btn" type="submit">Giriş yap</button>
    </form>
    <p>Hesabınız yok mu? <a href="register.php<?= $redirect ? '?redirect=' . e(rawurlencode($redirect)) : '' ?>">Üye olun</a></p>

    <div class="demo">
      <p>Demo hesapla deneyin; bilgiler tek tıkla dolar.</p>
      <div>
        <button type="button" class="btn btn--ghost btn--small" data-demo="zeynep@fareninevi.com">Zeynep (müşteri)</button>
        <button type="button" class="btn btn--ghost btn--small" data-demo="kaan@fareninevi.com">Kaan (müşteri)</button>
        <button type="button" class="btn btn--ghost btn--small" data-demo="admin@fareninevi.com">Yönetici</button>
      </div>
    </div>
  </div>
  <div class="auth__art" aria-hidden="true">
    <?php ob_start(); ?>
    <svg viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice">
      <rect width="600" height="800" fill="#453630"/>
      <path d="M110 640V330a190 190 0 0 1 380 0v310z" fill="#241B18"/>
      <path d="M126 624V330a174 174 0 0 1 348 0v294z" fill="#E7AE7A"/>
      <circle cx="356" cy="320" r="44" fill="#FFF1CC"/>
      <path d="M126 500l60-50 40 28 50-74 56 66 48-38 94 60v132H126z" fill="#A85F48" opacity=".65"/>
      <path d="M300 156v468M126 350h348M126 480h348" stroke="#241B18" stroke-width="8"/>
      <rect y="640" width="600" height="160" fill="#8A5C37"/><rect y="628" width="600" height="18" fill="#C49463"/>
      <path d="M0 690h600M0 740h600" stroke="#6B4629" stroke-width="2"/>
      <ellipse cx="300" cy="634" rx="112" ry="13" fill="#F1E9DD"/><path d="M376 540c44-12 48 48-8 54" fill="none" stroke="#FBF8F3" stroke-width="14"/>
      <path d="M222 520h156c0 70-28 112-78 112s-78-42-78-112z" fill="#FBF8F3"/><ellipse cx="300" cy="520" rx="78" ry="17" fill="#fff"/><ellipse cx="300" cy="522" rx="69" ry="13" fill="#9A5F3A"/>
      <path d="M300 532c-18-6-24-14-13-16 6-1 10 2 13 5 3-3 7-6 13-5 11 2 5 10-13 16z" fill="#F7E8D2"/>
      <g class="steam" fill="none" stroke="#F7F3EC" stroke-width="7" stroke-linecap="round" opacity=".6"><path d="M268 490c-16-24 16-32 0-60"/><path d="M302 482c-16-24 16-32 0-60"/><path d="M336 490c-16-24 16-32 0-60"/></g>
    </svg>
    <?php $auth_svg = (string) ob_get_clean(); ?>
    <div class="auth__frame"><?= cafe_media('rezervasyon-hero', $auth_svg) ?? cafe_media('giris-animasyon', $auth_svg) ?? $auth_svg ?></div>
  </div>
</div>
<p class="wrap storybook-footnote">Fare'nin Notu: Bu kapıdan bir kez geçen, her zaman evinde sayılır.</p>
<script>
jQuery('[data-demo]').on('click', function () {
  jQuery('#email').val(jQuery(this).data('demo'));
  jQuery('#password').val('123456').closest('form').find('button[type=submit]').trigger('focus');
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
