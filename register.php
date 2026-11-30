<?php
session_start();
if (isset($_SESSION['user_id'])) {
   header('Location: index.php');
   exit;
}

require_once './db.php';


$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   // 1. Tangkap semua form input
   $name = trim($_POST['name'] ?? '');
   $email = trim($_POST['email'] ?? '');
   $password = $_POST['password'] ?? '';
   $confirmPassword = $_POST['confirm_password'] ?? '';

   // 2. Validasi semua form input
   if ($name === '' || $password === '') {
      $error = 'name dan password wajib diisi.';
   } elseif (strlen($password) < 8) {
      $error = 'Password minimal 8 karakter.';
   } elseif ($password !== $confirmPassword) {
      $error = 'Konfirmasi password tidak cocok.';
   } else {

      // 3. Cari user berdasarkan email
      $stmt = $pdo->prepare(
         'SELECT id FROM user WHERE email = :email LIMIT 1'
      );
      $stmt->execute(['email' => $email]);

      $user = $stmt->fetch();

      // 4. Jika user ada
      if ($user) {
         $error = 'Username sudah digunakan.';
      } else {
         $passwordHash = password_hash($password, PASSWORD_DEFAULT);

         $stmt = $pdo->prepare(
            'INSERT INTO user (name, email, password)
                 VALUES (:name, :email, :password)'
         );

         $stmt->execute([
            'name' => $name,
            'email' => $email,
            'password' => $passwordHash,
         ]);

         header('Location: login.php');
         exit;
      }
   }
}



?>


<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Document</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-B/GM4XqrwHnWXNOWMbloTmrYXZg10cakYGmpfsR/bbzQ6JAJI4ihuyADKLnBgrCe" crossorigin="anonymous">
   <script type="module" src="https://cdn.jsdelivr.net/npm/bootstrap@6.0.0-alpha.1/dist/js/bootstrap.bundle.min.js" integrity="sha384-1a/pXj49ZQ1aHEmrJ+gMw1otqoVsYwlEnlD8mIfY2TV03r20Y0CN7uqx1tQogjPL" crossorigin="anonymous"></script>
</head>

<body>
   <!-- Ganti bagian form register dengan markup ini -->
   <main class="min-vh-100 d-flex justify-content-center align-items-center bg-light p-3">
      <div class="card shadow-sm border-0 w-100" style="max-width: 400px;">
         <div class="card-body p-4">
            <h1 class="h3 text-center mb-4">Buat Akun</h1>

            <?php if ($error !== ''): ?>
               <div class="alert alert-danger">
                  <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
               </div>
            <?php endif; ?>

            <form method="post" action="register.php">
               <div class="mb-3">
                  <label for="name" class="form-label">name</label>
                  <input
                     type="text"
                     class="form-control"
                     id="name"
                     name="name"
                     value="<?= htmlspecialchars($name ?? '', ENT_QUOTES, 'UTF-8') ?>">
               </div>

               <div class="mb-3">
                  <label for="email" class="form-label">Email</label>
                  <input
                     type="text"
                     class="form-control"
                     id="email"
                     name="email"
                     value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>">
               </div>

               <div class="mb-3">
                  <label for="password" class="form-label">Password</label>
                  <input
                     type="password"
                     class="form-control"
                     id="password"
                     name="password"
                     minlength="8">
               </div>

               <div class="mb-3">
                  <label for="confirm_password" class="form-label">
                     Konfirmasi Password
                  </label>
                  <input
                     type="password"
                     class="form-control"
                     id="confirm_password"
                     name="confirm_password"
                     minlength="8">
               </div>

               <button type="submit" class="btn-solid theme-accent w-100">
                  Daftar
               </button>
            </form>

            <p class="text-center mt-3 mb-0">
               Sudah punya akun? <a href="login.php">Login</a>
            </p>
         </div>
      </div>
   </main>
</body>

</html>