# SQL Injection dengan PHP dan PDO MySQL

## Tujuan

Setelah membaca materi ini, kamu bisa menjelaskan SQL injection (SQLi), mengenali pola query yang rentan, dan menulis query PHP yang aman menggunakan PDO MySQL.

## Apa itu SQL injection?

SQL injection adalah celah keamanan yang muncul ketika input pengguna digabungkan langsung ke dalam teks perintah SQL. Database kemudian dapat menafsirkan sebagian input itu sebagai sintaks SQL, bukan sebagai data biasa.

Misalnya, aplikasi membuat query pencarian dengan menyisipkan kata kunci langsung ke dalam string SQL. Input tertentu bisa mengubah arti kondisi `WHERE` dan membuat database menjalankan query yang berbeda dari maksud aplikasi.

## Contoh query yang rentan

```php
$title = $_GET['title'] ?? '';

$sql = "SELECT id, title FROM mybook
        WHERE title = '$title'";

$books = $pdo->query($sql)->fetchAll();
```

Jika input berisi tanda kutip atau potongan sintaks SQL, struktur query dapat berubah. Untuk mempelajari konsep ini, cukup pahami bahwa aplikasi telah mencampur **kode SQL** dan **data pengguna** dalam satu string. Jangan menggunakan pola di atas pada aplikasi.

## Latihan lokal: memahami bypass login

Latihan ini hanya untuk database lokal khusus latihan dengan data fiktif. Jangan jalankan pada website, server, atau database milik orang lain. Contoh berikut sengaja menyimpan password biasa agar query rentannya mudah dipahami; pola penyimpanan ini **tidak aman** dan hanya untuk lab.

Buat tabel latihan dan satu akun:

```sql
CREATE TABLE lab_user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL
);

INSERT INTO lab_user (email, password, name)
VALUES ('murid@example.test', 'rahasia-lab', 'Murid Lab');
```

Kode login di bawah ini rentan karena input digabungkan langsung ke SQL:

```php
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

$sql = "SELECT id, name FROM lab_user
        WHERE email = '$email'
          AND password = '$password'
        LIMIT 1";

$user = $pdo->query($sql)->fetch();
```

Coba login biasa dengan `murid@example.test` dan `rahasia-lab`. Lalu, di lab lokal saja, masukkan teks berikut sebagai email dan isi password dengan nilai yang salah:

```text
' OR '1'='1' -- 
```

Pada MySQL, `-- ` memulai komentar SQL (perlu spasi sesudah dua tanda minus). Akibatnya, bagian password di query diabaikan. Kondisi `'1'='1'` selalu benar, sehingga query dapat mengembalikan baris pengguna walaupun password salah. Hasilnya, kode demo menganggap pengguna ditemukan dan bisa salah mengizinkan login.

**Pertanyaan latihan:** bagian mana dari input yang mengubah query menjadi sintaks SQL? Mengapa `htmlspecialchars()` bukan perbaikan untuk query ini?

### Perbaiki login

Parameter PDO membuat teks payload diperlakukan sebagai nilai email biasa. Untuk pola yang digunakan proyek ini, cari akun berdasarkan email dengan prepared statement, lalu verifikasi hash password di PHP:

```php
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $pdo->prepare(
    'SELECT id, name, email, password
     FROM user
     WHERE email = :email
     LIMIT 1'
);
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    // Kredensial benar; lanjutkan proses login.
} else {
    // Kredensial salah; jangan membuat sesi login.
}
```

Pada kode aman ini, payload tadi hanya menjadi teks pencarian email dan tidak dapat mengubah struktur SQL. Tabel latihan juga memakai kolom dan password demo sendiri; kode perbaikan mengikuti tabel `user` proyek yang menyimpan hash password.

## Gunakan prepared statement

Prepared statement memisahkan template SQL dari nilai yang akan dikirim. Placeholder menandai posisi data; PDO mengirim nilai secara terpisah sehingga nilai itu tidak menjadi bagian dari sintaks SQL.

```php
$email = trim($_POST['email'] ?? '');

$stmt = $pdo->prepare(
    'SELECT id, name, email, password
     FROM user
     WHERE email = :email
     LIMIT 1'
);

$stmt->execute(['email' => $email]);
$user = $stmt->fetch();
```

Untuk login, simpan hash password saat registrasi dan verifikasi dengan `password_verify()`. Jangan mencari password dengan menyusun kondisi SQL dari input password:

```php
$password = $_POST['password'] ?? '';

if ($user && password_verify($password, $user['password'])) {
    // Kredensial benar; lanjutkan proses login.
}
```

### Placeholder bernama dan posisi

Placeholder bernama membuat nilai yang dikirim lebih mudah dibaca:

```php
$stmt = $pdo->prepare(
    'SELECT id FROM user WHERE email = :email AND status = :status'
);
$stmt->execute([
    'email' => $email,
    'status' => 'active',
]);
```

Kamu juga bisa memakai placeholder posisi (`?`):

```php
$stmt = $pdo->prepare('SELECT id FROM user WHERE email = ? AND status = ?');
$stmt->execute([$email, 'active']);
```

Gunakan satu gaya placeholder secara konsisten dalam satu query.

## Parameter untuk INSERT, UPDATE, dan DELETE

Prepared statement tidak hanya untuk `SELECT`. Gunakan juga saat menulis, mengubah, atau menghapus data.

```php
// INSERT
$stmt = $pdo->prepare(
    'INSERT INTO mybook (title, author, category_id)
     VALUES (:title, :author, :category_id)'
);
$stmt->execute([
    'title' => $title,
    'author' => $author,
    'category_id' => $categoryId,
]);

// UPDATE
$stmt = $pdo->prepare(
    'UPDATE mybook SET title = :title WHERE id = :id'
);
$stmt->execute(['title' => $title, 'id' => $id]);

// DELETE
$stmt = $pdo->prepare('DELETE FROM mybook WHERE id = :id');
$stmt->execute(['id' => $id]);
```

## Pencarian dengan LIKE

Nilai untuk `LIKE` juga harus dikirim sebagai parameter. Tambahkan karakter wildcard ke nilai parameter, bukan dengan menggabungkan input ke dalam SQL:

```php
$keyword = trim($_GET['q'] ?? '');
$pattern = '%' . $keyword . '%';

$stmt = $pdo->prepare(
    'SELECT id, title, author
     FROM mybook
     WHERE title LIKE :title_keyword OR author LIKE :author_keyword'
);
$stmt->execute([
    'title_keyword' => $pattern,
    'author_keyword' => $pattern,
]);
$books = $stmt->fetchAll();
```

> Prepared statement mencegah input mengubah struktur SQL. Karakter `%` dan `_` tetap memiliki arti wildcard untuk `LIKE`; jika pencarian harus memperlakukan karakter tersebut secara literal, tangani escaping wildcard sesuai kebutuhan fitur.

## Placeholder tidak bisa menggantikan nama tabel atau kolom

Placeholder hanya untuk **nilai data**. Placeholder tidak dapat dipakai untuk nama tabel, nama kolom, kata kunci SQL, atau arah pengurutan.

Contoh yang keliru:

```php
// Tidak akan memilih kolom berdasarkan nilai parameter.
$stmt = $pdo->prepare('SELECT id, title FROM mybook ORDER BY :column');
$stmt->execute(['column' => $sortColumn]);
```

Jika pengguna memilih cara pengurutan, cocokkan pilihan itu dengan daftar yang ditentukan aplikasi. Masukkan hanya nilai tetap dari daftar tersebut ke SQL:

```php
$allowedSorts = [
    'title' => 'title',
    'author' => 'author',
    'newest' => 'id',
];

$sortKey = $_GET['sort'] ?? 'newest';
$sortColumn = $allowedSorts[$sortKey] ?? 'id';
$direction = ($_GET['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

// $sortColumn hanya berasal dari daftar tetap di atas.
$sql = "SELECT id, title, author FROM mybook ORDER BY $sortColumn $direction";
$books = $pdo->query($sql)->fetchAll();
```

Interpolasi di contoh ini aman karena bagian dinamis dibatasi pada pilihan tetap yang dibuat aplikasi. Jangan memasukkan nama kolom atau arah urut mentah dari request.

## Validasi input dan tipe data

Prepared statement mencegah SQL injection pada nilai, tetapi validasi tetap diperlukan agar data sesuai aturan aplikasi. Misalnya, jika `id` harus berupa bilangan bulat positif, validasi sebelum menggunakannya:

```php
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    http_response_code(400);
    exit('ID tidak valid.');
}
```

Untuk `LIMIT` atau `OFFSET`, validasi sebagai bilangan bulat. Jangan menempelkan input mentah ke query.

## Menampilkan data dengan `htmlspecialchars()`

Data yang aman disimpan di database tetap perlu ditangani dengan benar saat ditampilkan di halaman HTML. Jika teks dari pengguna dicetak sebagai markup, browser bisa menafsirkannya sebagai HTML atau JavaScript. Ini dapat menyebabkan cross-site scripting (XSS).

Gunakan `htmlspecialchars()` saat memasukkan nilai ke dalam konteks HTML, seperti teks elemen atau atribut HTML yang diberi tanda kutip:

```php
<?= htmlspecialchars($book['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
```

Contoh untuk nilai atribut dan teks dalam elemen:

```php
<input
    type="text"
    name="title"
    value="<?= htmlspecialchars($book['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

<p><?= htmlspecialchars($book['author'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
```

### Latihan lokal: XSS dari parameter URL

Di file latihan lokal, misalnya `lab-xss.php`, coba tampilkan parameter `name` tanpa escaping:

```php
<?php $name = $_GET['name'] ?? ''; ?>
<!doctype html>
<html lang="id">
<meta charset="UTF-8">
<body>
    <p>Halo, <?= $name ?></p>
</body>
</html>
```

Buka file itu melalui server lokal dengan parameter uji berikut. Script akan berjalan di halaman lokal karena nilai parameter dimasukkan mentah ke HTML:

```text
http://localhost/lab-xss.php?name=%3Cscript%3Ealert%28%27ANDA%20DI%20HACK%20%21%21%21%27%29%3C%2Fscript%3E
```

Ini demonstrasi **reflected XSS**, bukan berarti server benar-benar diretas. Jangan kirim tautan uji ini kepada orang lain atau gunakan di situs publik.

Perbaiki output dengan melakukan escaping:

```php
<p>Halo, <?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
```

Setelah diperbaiki, browser menampilkan teks parameter sebagai teks biasa dan tidak menjalankan `alert()`. Terapkan escaping setiap kali data dari request atau database ditampilkan ke HTML.

`ENT_QUOTES` mengubah tanda kutip tunggal dan ganda menjadi entitas HTML. `ENT_SUBSTITUTE` mengganti urutan karakter yang tidak valid, dan `'UTF-8'` menyatakan encoding dokumen. Pastikan halaman juga memakai `<meta charset="UTF-8">`.

Escaping dilakukan saat **output**, sesuai konteks tempat nilai ditampilkan. Jangan mengandalkan `htmlspecialchars()` untuk melindungi query SQL: untuk SQL tetap gunakan prepared statement. Sebaliknya, prepared statement juga tidak meng-escape teks untuk HTML. Keduanya menangani konteks yang berbeda.

`htmlspecialchars()` ditujukan untuk teks HTML dan atribut HTML yang dikutip. Untuk memasukkan data ke JavaScript, CSS, atau URL, gunakan cara encoding yang sesuai dengan konteks tersebut; jangan menempelkan input mentah ke dalam kode.

## Pengaturan PDO MySQL

Di proyek ini, `db.php` sudah mengatur opsi PDO berikut:

```php
PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
PDO::ATTR_EMULATE_PREPARES   => false,
```

`PDO::ATTR_EMULATE_PREPARES => false` meminta PDO MySQL menggunakan prepared statement native. Tetap gunakan `prepare()` dan parameter binding untuk setiap nilai yang berasal dari pengguna.

Jangan tampilkan pesan exception database atau detail query kepada pengguna. Catat detail teknis di log server, lalu tampilkan pesan umum.

## Kebiasaan yang perlu diingat

- Jangan menyusun query dengan menggabungkan nilai dari `$_GET`, `$_POST`, cookie, atau input pengguna lainnya.
- Gunakan `prepare()` lalu `execute()` untuk nilai dinamis di query.
- `query()` boleh dipakai untuk SQL statis yang tidak berisi input dinamis, misalnya mengambil daftar kategori tanpa filter pengguna.
- Placeholder mewakili nilai, bukan nama tabel, nama kolom, atau `ASC`/`DESC`. Untuk bagian itu, gunakan allowlist.
- Validasi tipe, rentang, dan format input sesuai kebutuhan fitur. Validasi melengkapi prepared statement, bukan menggantikannya.
- Saat menampilkan data di HTML, escape output dengan `htmlspecialchars()` sesuai konteks.
- Berikan akun database hanya hak akses yang diperlukan aplikasi.
- Tangani error di server dan jangan membocorkan detail database kepada pengguna.

## Hubungannya dengan kode proyek

Pola yang dipakai di `login.php`, `register.php`, dan pencarian serta penghapusan di `index.php` sudah menggunakan `prepare()` dan mengirim nilai melalui `execute()`. Contoh sederhananya:

```php
$stmt = $pdo->prepare('DELETE FROM mybook WHERE id = :id');
$stmt->execute(['id' => $id]);
```

Pertahankan pola yang sama setiap kali menambahkan query yang menerima data dinamis.

## Ringkasan

SQL injection terjadi saat input pengguna dapat mengubah sintaks query. Pisahkan SQL dan data dengan prepared statement PDO, validasi input untuk aturan aplikasi, gunakan allowlist ketika bagian query yang berubah adalah nama kolom atau arah pengurutan, dan escape data saat menampilkannya sebagai HTML.
