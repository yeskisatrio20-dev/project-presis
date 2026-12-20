<?php app_header('Jadwal sekolah', 'jadwal'); ?>
<section class="page-heading">
    <div><span class="section-kicker">WAKTU KEGIATAN</span><h1>Jadwal sekolah</h1><p>Lihat jam presensi yang berlaku untuk seluruh kelas.</p></div>
    <span class="page-icon blue">▦</span>
</section>
<?php foreach ($errors as $error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endforeach; ?>
<?php if ($success): ?><div class="success-box" role="status"><?= h($success) ?></div><?php endif; ?>
<?php if ($user['role'] === 'admin'): ?>
<section class="form-panel app-section">
    <div class="app-section-heading"><div><span class="section-kicker">PANEL TATA USAHA</span><h2>Tambah jadwal</h2></div></div>
    <form class="inline-form" method="post" action="jadwal.php">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save">
        <label>Hari<select name="hari" required><?php foreach ($days as $day): ?><option value="<?= h($day) ?>"><?= h($day) ?></option><?php endforeach; ?></select></label>
        <label>Jam mulai<input type="time" name="jam_mulai" required></label>
        <label>Jam selesai<input type="time" name="jam_selesai" required></label>
        <button class="button-primary" type="submit">Tambah jadwal</button>
    </form>
</section>
<?php endif; ?>
<section class="table-panel">
    <?php if (!$schedules): ?><div class="empty-state"><span>▦</span><strong>Belum ada jadwal</strong><p>Jadwal sekolah belum tersedia.</p></div>
    <?php else: ?>
    <div class="table-scroll"><table>
        <thead><tr><th>Hari</th><th>Jam mulai</th><th>Jam selesai</th><th>Status</th><?php if ($user['role'] === 'admin'): ?><th>Aksi tata usaha</th><?php endif; ?></tr></thead>
        <tbody><?php foreach ($schedules as $schedule): ?><tr class="<?= $schedule['status_aktif'] ? '' : 'row-inactive' ?>">
            <td><strong><?= h(ucfirst($schedule['hari'])) ?></strong></td>
            <td><?= h(substr($schedule['jam_mulai'], 0, 5)) ?></td>
            <td><?= h(substr($schedule['jam_selesai'], 0, 5)) ?></td>
            <td><span class="status-badge <?= $schedule['status_aktif'] ? 'status-on' : 'status-off' ?>"><?= $schedule['status_aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
            <?php if ($user['role'] === 'admin'): ?><td>
                <details class="row-edit"><summary>Ubah</summary><form class="inline-form compact-form" method="post" action="jadwal.php">
                    <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id_jadwal" value="<?= h($schedule['id_jadwal']) ?>">
                    <label>Hari<select name="hari"><?php foreach ($days as $day): ?><option value="<?= h($day) ?>" <?= strtolower($day) === strtolower($schedule['hari']) ? 'selected' : '' ?>><?= h($day) ?></option><?php endforeach; ?></select></label>
                    <label>Mulai<input type="time" name="jam_mulai" value="<?= h(substr($schedule['jam_mulai'], 0, 5)) ?>" required></label>
                    <label>Selesai<input type="time" name="jam_selesai" value="<?= h(substr($schedule['jam_selesai'], 0, 5)) ?>" required></label>
                    <button class="button-primary" type="submit">Simpan</button>
                </form></details>
                <form class="inline-action" method="post" action="jadwal.php"><input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id_jadwal" value="<?= h($schedule['id_jadwal']) ?>"><button class="text-button" type="submit"><?= $schedule['status_aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
            </td><?php endif; ?>
        </tr><?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<?php app_footer(); ?>
