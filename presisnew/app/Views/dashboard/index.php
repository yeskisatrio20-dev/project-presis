<?php app_header('Ringkasan', 'dashboard'); ?>
<section class="app-welcome">
    <div>
        <span class="section-kicker">RINGKASAN SEKOLAH</span>
        <h1>Halo, <?= h($user['nama']) ?> <span class="welcome-wave" aria-hidden="true">✦</span></h1>
        <p><?= h($greeting[$user['role']]) ?></p>
    </div>
    <div class="today-chip"><span>●</span><?= h($todayLabel) ?></div>
</section>
<section class="stats-grid" aria-label="Statistik ringkasan">
    <?php foreach ($stats as $index => $stat): ?>
        <article class="stat-card stat-card-<?= $index % 4 ?>">
            <span><?= h($stat[0]) ?></span><strong><?= h($stat[1]) ?></strong><small><?= h($stat[2]) ?></small>
            <i aria-hidden="true"><?= ['✦', '▦', '✓', '⌖'][$index % 4] ?></i>
        </article>
    <?php endforeach; ?>
</section>
<?php foreach ($notificationErrors as $error): ?><div class="alert" role="alert"><?= h($error) ?></div><?php endforeach; ?>
<?php if (isset($_GET['notifikasi']) && $_GET['notifikasi'] === 'dibaca'): ?><div class="success-box" role="status">Notifikasi berhasil ditandai dibaca.</div><?php endif; ?>
<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">INFORMASI TERBARU</span><h2>Notifikasi</h2></div><span class="count-pill"><?= count($notifications) ?> notifikasi</span></div>
    <?php if (!$notifications): ?><div class="empty-state"><span>✦</span><strong>Belum ada notifikasi</strong><p>Informasi terbaru akan tampil di sini.</p></div>
    <?php else: ?>
        <div class="notifications-list">
            <?php foreach ($notifications as $notification): ?>
                <article class="notification-card <?= $notification['status_baca'] ? 'is-read' : 'is-unread' ?>">
                    <div><strong><?= h($notification['judul']) ?></strong><small><?= h(date('d M Y H:i', strtotime($notification['tgl_buat']))) ?></small><p><?= h($notification['pesan']) ?></p></div>
                    <?php if ($user['role'] === 'siswa' && !$notification['status_baca']): ?>
                        <form method="post" action="dashboard.php">
                            <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                            <input type="hidden" name="action" value="mark_notification_read">
                            <input type="hidden" name="notification_id" value="<?= h($notification['id_notifikasi']) ?>">
                            <button class="text-button" type="submit">Tandai dibaca</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<?php app_footer(); ?>
