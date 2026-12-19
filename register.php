<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$redirect = safe_redirect_target($_POST['redirect'] ?? $_GET['redirect'] ?? '');
if (current_user()) {
    redirect_to($redirect ?: 'musteri_paneli.php');
}

$errors = [];
$form   = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = post_text('full_name');
    $form['email']     = strtolower(post_text('email'));
    $form['phone']     = post_text('phone');
    $password          = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!csrf_valid()) {
        $errors[] = 'Oturum doğrulaması geçersiz. Lütfen yeniden deneyin.';
    }
    if (mb_strlen($form['full_name']) < 3 || mb_strlen($form['full_name']) > 100) {
        $errors[] = 'Adınızı ve soyadınızı yazın.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || strlen($form['email']) > 120) {
        $errors[] = 'Geçerli bir e-posta adresi yazın.';
    }
    if (!preg_match('/^\+?[0-9 ()]{10,20}$/', $form['phone'])) {
        $errors[] = 'Telefon numaranızı alan koduyla yazın (ör. 0532 000 00 00).';
    }
    if (strlen($password) < 6 || strlen($password) > 72) {
        $errors[] = 'Şifreniz 6 ile 72 karakter arasında olmalı.';
    } elseif ($password !== ($_POST['password2'] ?? null)) {
        $errors[] = 'Şifreler birbiriyle aynı değil.';
    }

    if (!$errors) {
        try {
            $st = db()->prepare('INSERT INTO users (full_name, email, phone, password_hash) VALUES (:n, :e, :p, :h)');
            $st->execute([
                'n' => $form['full_name'],
                'e' => $form['email'],
                'p' => $form['phone'],
                'h' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            login_user((int) db()->lastInsertId());
            redirect_to($redirect ?: 'musteri_paneli.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $errors[] = 'Bu e-posta adresiyle bir hesap zaten var. Giriş yapmayı deneyin.';
        }
    }
}

$page_title  = 'Üye ol | Fare\'nin Evi';
$active_page = 'register';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
  <div class="auth__form storybook-corner">
    <div>
      <h1>Fare'nin Evi'ne katılın</h1>
      <p>Kartınıza 2 hoş geldin damgası bizden.</p>
    </div>
    <?php if ($errors): ?>
      <div class="notice notice--error" role="alert"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" action="register.php">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
      <label class="field"><span>Ad soyad</span><input name="full_name" value="<?= e($form['full_name']) ?>" maxlength="100" autocomplete="name" required></label>
      <label class="field"><span>E-posta</span><input type="email" name="email" value="<?= e($form['email']) ?>" maxlength="120" autocomplete="email" required></label>
      <label class="field"><span>Telefon</span><input type="tel" name="phone" value="<?= e($form['phone']) ?>" maxlength="20" autocomplete="tel" required></label>
      <label class="field"><span>Şifre (en az 6 karakter)</span><input type="password" name="password" minlength="6" maxlength="72" autocomplete="new-password" required></label>
      <label class="field"><span>Şifre tekrar</span><input type="password" name="password2" minlength="6" maxlength="72" autocomplete="new-password" required></label>
      <button class="btn" type="submit">Üye ol</button>
    </form>
    <p>Zaten üye misiniz? <a href="login.php<?= $redirect ? '?redirect=' . e(rawurlencode($redirect)) : '' ?>">Giriş yapın</a></p>
  </div>
  <div class="auth__art" aria-hidden="true">
    <?php ob_start(); ?>
    <svg viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice">
      <rect width="600" height="800" fill="#3B6548"/>
      <path d="M0 0h600v420H0z" fill="#33573F"/>
      <rect x="70" y="250" width="460" height="14" fill="#8A5C37"/><rect x="70" y="430" width="460" height="14" fill="#8A5C37"/>
      <g><rect x="96" y="170" width="60" height="80" rx="5" fill="#C66B49"/><rect x="106" y="196" width="40" height="24" fill="#F7F3EC"/><rect x="170" y="184" width="60" height="66" rx="5" fill="#D89A4E"/><rect x="180" y="206" width="40" height="20" fill="#F7F3EC"/><rect x="244" y="170" width="60" height="80" rx="5" fill="#241B18"/><rect x="254" y="196" width="40" height="24" fill="#F7F3EC"/></g>
      <g fill="#F1E9DD"><path d="M340 208h60v24a18 18 0 0 1-18 18h-24a18 18 0 0 1-18-18z"/><path d="M420 208h60v24a18 18 0 0 1-18 18h-24a18 18 0 0 1-18-18z"/></g>
      <path d="M110 390h74l-10 40h-54z" fill="#C66B49"/><path d="M147 392c-56-8-72-56-64-86 40 10 64 40 64 86zM147 392c4-64 30-94 72-102 8 46-20 88-72 102zM147 392c-16-44-8-90 8-116 26 30 22 78-8 116z" fill="#8CB795"/>
      <path d="M270 350h70v62a18 18 0 0 1-18 18h-34a18 18 0 0 1-18-18z" fill="#E9E0D2"/><path d="M274 376h62v36a14 14 0 0 1-14 14h-34a14 14 0 0 1-14-14z" fill="#5A3B2B"/>
      <path d="M380 360h110l-40 50h-30z" fill="#FBF8F3"/><path d="M372 360h126" stroke="#C66B49" stroke-width="8" stroke-linecap="round"/><path d="M408 412h54v18h-54z" fill="#D8CDBD"/>
      <rect y="640" width="600" height="160" fill="#8A5C37"/><rect y="626" width="600" height="18" fill="#C49463"/>
      <g transform="rotate(-6 300 560)"><rect x="180" y="490" width="240" height="138" rx="12" fill="#241B18"/><g fill="none" stroke="#D89A4E" stroke-width="3"><circle cx="230" cy="536" r="20" fill="#D89A4E" fill-opacity=".35"/><circle cx="300" cy="536" r="20" fill="#D89A4E" fill-opacity=".35"/><circle cx="370" cy="536" r="20" stroke-dasharray="5 5"/><circle cx="230" cy="590" r="20" stroke-dasharray="5 5"/><circle cx="300" cy="590" r="20" stroke-dasharray="5 5"/><circle cx="370" cy="590" r="20" stroke-dasharray="5 5"/></g></g>
    </svg>
    <?php $auth_svg = (string) ob_get_clean(); ?>
    <div class="auth__frame"><?= cafe_media('rezervasyon-hero', $auth_svg) ?? cafe_media('giris-animasyon', $auth_svg) ?? $auth_svg ?></div>
  </div>
</div>
<p class="wrap storybook-footnote">Fare'nin Notu: Bu kapıdan bir kez geçen, her zaman evinde sayılır.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
