<?php app_header('QR absensi', 'sekolah'); ?>
<section class="page-heading"><div><span class="section-kicker">PRESENSI HARIAN</span><h1>QR absensi</h1><p>Tampilkan QR yang digunakan siswa untuk mencatat kehadiran hari ini.</p></div><span class="page-icon violet">▦</span></section>
<section class="app-section">
    <div class="app-section-heading"><div><span class="section-kicker">PRESENSI HARIAN</span><h2>QR absensi hari ini</h2><p>Satu QR harian dikaitkan otomatis dengan jadwal aktif pertama hari ini.</p></div></div>
    <?php if ($dailyAttendanceCode !== null): ?>
    <div class="qr-grid"><article class="qr-card">
        <div class="qr-code-image" id="daily-attendance-qr" data-qr-value="<?= h($dailyAttendanceCode) ?>" aria-label="QR absensi aktif"></div>
        <div class="qr-student-info"><span><?= h($dateLabel) ?></span><strong>QR absensi aktif</strong></div>
        <span class="qr-number">Kode <?= h($dailyAttendanceCode) ?></span>
        <span class="qr-number" role="status">Siswa dapat menggunakan QR ini satu kali selama jam presensi hari ini.</span>
    </article></div>
    <?php else: ?>
    <div class="empty-state"><span aria-hidden="true">▦</span><strong>Belum ada jadwal aktif untuk hari ini.</strong><p>Tambahkan jadwal aktif terlebih dahulu agar QR dapat dibuat.</p></div>
    <?php endif; ?>
</section>
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<script>
const target=document.getElementById('daily-attendance-qr');
if(target&&typeof window.qrcode==='function'){
 const qr=window.qrcode(0,'L'); qr.addData(String(target.dataset.qrValue),'Numeric'); qr.make();
 target.innerHTML=qr.createSvgTag({cellSize:1,margin:4,scalable:true});
}
</script>
<?php app_footer(); ?>
