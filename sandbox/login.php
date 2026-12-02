<?php

require_once __DIR__ . "/db.php";

$message = '';
$messageType = 'danger';

// Jangan proses login saat halaman baru dibuka (GET).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   // Jangan trim email pada lab ini: spasi setelah -- penting untuk komentar MySQL.
   $email = $_POST['email'] ?? '';
   $password = $_POST['password'] ?? '';

   try {
      // DEMO RENTAN SQLi: input sengaja digabung langsung ke query.
      // Gunakan hanya di sandbox lokal untuk mempelajari bypass.
      // Satu baris agar komentar MySQL -- mencakup kondisi password dan LIMIT.

      $stmt = $pdo->prepare(
         'SELECT id, name
         FROM lab_user
         WHERE email = :email
           AND password = :password
         LIMIT 1'
      );

      $stmt->execute([
         'email' => $email,
         'password' => $password,
      ]);

      $user = $stmt->fetch();


      // Pemeriksaan password sudah ada di WHERE query.
      // Jangan tambah perbandingan password kedua di PHP: itu menghalangi demo bypass.
      if ($user) {
         $message = 'Login berhasil.';
         $messageType = 'success';
      } else {
         $message = 'Email atau password salah.';
      }
   } catch (PDOException $e) {
      error_log('Login sandbox gagal: ' . $e->getMessage());
      $message = 'Terjadi kesalahan saat memproses login.';
   }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
   <meta charset="UTF-8">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Document</title>
   <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

</head>

<body>
   <!-- Ganti bagian form login dengan markup ini -->
   <main class="min-vh-100 d-flex justify-content-center align-items-center bg-light p-3">
      <div class="card shadow-sm border-0 w-100" style="max-width: 400px;">
         <div class="card-body p-4">
            <h1 class="h3 text-center mb-4">Login</h1>

            <?php if ($message !== ''): ?>
               <div class="alert alert-<?= $messageType ?>" role="alert">
                  <?= $message ?>
               </div>
            <?php endif; ?>

            <form method="post" action="login.php">
               <div class="mb-3">
                  <label for="email" class="form-label">Email</label>
                  <input
                     type="text"
                     class="form-control"
                     id="email"
                     name="email">
               </div>

               <div class="mb-3">
                  <label for="password" class="form-label">Password</label>
                  <input
                     type="password"
                     class="form-control"
                     id="password"
                     name="password">
               </div>

               <button type="submit" class="btn-solid theme-accent w-100">Login</button>
            </form>

            <p class="text-center mt-3 mb-0">
               Belum punya akun? <a href="register.php">Register</a>
            </p>
         </div>
      </div>
   </main>
</body>

</html>