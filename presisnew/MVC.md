# Struktur MVC PreSis

## Struktur

- `app/Controllers`: menerima request, memanggil model, dan memilih view.
- `app/Models`: mengelola query dan aturan data.
- `app/Views`: template HTML.
- `app/Core`: database, controller dasar, dan router.
- `bootstrap.php`: inisialisasi session, fungsi umum, dan dependensi MVC.
- `public/index.php`: front controller untuk route MVC.

## Route MVC

- `/login`
- `/register`
- `/logout`
- `/kelola-akun`

Route lama `.php` tetap dipertahankan sebagai compatibility wrapper agar tautan dan navigasi lama tidak rusak.
