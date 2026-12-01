<?php

require_once "./db.php";

function saveCoverUpload(array $file): ?string
{
   // 1. file nya ada ga ?
   if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
      return null; // Tidak ada file baru
   }

   // 2. proses upload gagal ga ?
   if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
      throw new RuntimeException('Upload cover gagal.');
   }

   // 3. pengecekan size data
   if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
      throw new RuntimeException('Ukuran cover maksimal 2 MB.');
   }

   // 4. create mimeType
   $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);

   // 5. ext file yang boleh
   $allowedTypes = [
      'image/jpeg' => 'jpg',
      'image/png'  => 'png',
      'image/webp' => 'webp',
   ];

   // validasi cek ext file
   if (!isset($allowedTypes[$mimeType]) || getimagesize($file['tmp_name']) === false) {
      throw new RuntimeException('File harus berupa gambar JPG, PNG, atau WebP.');
   }

   // file di simpan
   $uploadDir = __DIR__ . '/uploads/covers';

   // 6. pengecekan folder gagal dibuat
   if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
      throw new RuntimeException('Folder upload tidak dapat dibuat.');
   }

   // 7. generate file name baru 
   $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType];

   // 8. jika gagal munculkan error
   if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $fileName)) {
      throw new RuntimeException('Cover gagal disimpan.');
   }

   return 'uploads/covers/' . $fileName;
}

function deleteCoverFile(?string $coverUrl): void
{
   // Hanya hapus file di folder cover aplikasi
   if (!$coverUrl || strpos($coverUrl, 'uploads/covers/') !== 0) {
      return;
   }

   // 1. lokasi file
   $coversDir = realpath(__DIR__ . '/uploads/covers');
   // 2. nama file yang mau di hapus
   $filePath = realpath(__DIR__ . '/' . $coverUrl);

   // Pastikan file berada di dalam folder uploads/covers
   if (
      $coversDir &&
      $filePath &&
      strpos($filePath, $coversDir . DIRECTORY_SEPARATOR) === 0 && //cek lokasi file
      is_file($filePath)
   ) {
      unlink($filePath);
   }
}
