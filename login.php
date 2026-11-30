<?php
// Jalankan session
session_start();
if (isset($_SESSION['user_id'])) {
   header('Location: index.php');
   exit;
}

require_once './db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
   // 1. Tangkap data dari form input
   $email = trim($_POST['email'] ?? '');
   $password = $_POST['password'] ?? '';

   // 2. Dia cari user di DB berdasarkan email
   $stmt = $pdo->prepare(
      'SELECT id, name, email, password
         FROM user
         WHERE email = :email
         LIMIT 1'
   );

   $stmt->execute(['email' => $email]);
   $user = $stmt->fetch();

   // 3. Jika user ada & password true
   if ($user && password_verify($password, $user['password'])) {
      session_regenerate_id(true);

      $_SESSION['user_id'] = $user['id'];
      $_SESSION['name'] = $user['name'];

      header('Location: index.php');
      exit;
   }

   // 4. kalo proses login gagal
   $error = 'Username atau password salah.';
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
   <!-- Ganti bagian form login dengan markup ini -->
   <main class="min-vh-100 d-flex justify-content-center align-items-center bg-light p-3">
      <div class="card shadow-sm border-0 w-100" style="max-width: 400px;">
         <div class="card-body p-4">
            <h1 class="h3 text-center mb-4">Login</h1>

            <?php if ($error !== ''): ?>
               <p style="color: red;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <form method="post" action="login.php">
               <div class="mb-3">
                  <label for="email" class="form-label">email</label>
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