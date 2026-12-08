<?php
require_once 'Authorization.php';
require_once 'Menu.php';
require_once 'Transaksi.php';

Authorization::cekLogin();

if (!isset($_SESSION['log_menu'])) {
    $_SESSION['log_menu'] = [];
}
if (!isset($_SESSION['log_transaksi'])) {
    $_SESSION['log_transaksi'] = [];
}

$menuObj = new Menu();
$trxObj = new Transaksi();
$pesanError = "";
$pesanSukses = "";

if (isset($_GET['error']) && $_GET['error'] === 'akses_ditolak') {
    $pesanError = "Akses ditolak! Fitur tersebut hanya dapat dilakukan oleh Admin.";
}

if (isset($_POST['proses_transaksi'])) {
    $idMenu = (int) $_POST['id_menu'];
    $jumlah = (int) $_POST['jumlah'];
    $bayar  = (int) $_POST['bayar'];
    $idUser = (int) $_SESSION['id_user'];

    $menuDipilih = $menuObj->getMenuById($idMenu);
    if ($menuDipilih) {
        $berhasil = $trxObj->prosesBayar($idMenu, $menuDipilih->getHarga(), $jumlah, $bayar, $idUser);
        $_SESSION['log_menu'] = array_merge($_SESSION['log_menu'], $menuObj->tampilkanRiwayatAktivitas());
        $_SESSION['log_transaksi'] = array_merge($_SESSION['log_transaksi'], $trxObj->tampilkanRiwayatAktivitas());

        if ($berhasil) {
            header("Location: index.php?sukses=trx");
            exit;
        } else {
            $pesanError = "Uang pembayaran kurang dari total tagihan!";
        }
    }
}

if (isset($_POST['tambah_menu'])) {
    Authorization::cekRole('admin');
    $namaMenu = trim($_POST['nama_menu']);
    $hargaMenu = (int) $_POST['harga_menu'];
    $idKategori = (int) $_POST['id_kategori'];

    if ($menuObj->tambahMenu($namaMenu, $hargaMenu, $idKategori)) {
        $_SESSION['log_menu'] = array_merge($_SESSION['log_menu'], $menuObj->tampilkanRiwayatAktivitas());
        header("Location: index.php?sukses=menu");
        exit;
    }
}

if (isset($_GET['hapus'])) {
    Authorization::cekRole('admin');
    $idHapus = (int) $_GET['hapus'];
    $trxObj->hapusTransaksi($idHapus);
    $_SESSION['log_transaksi'] = array_merge($_SESSION['log_transaksi'], $trxObj->tampilkanRiwayatAktivitas());
    header("Location: index.php?sukses=hapus");
    exit;
}

if (isset($_GET['sukses'])) {
    if ($_GET['sukses'] === 'trx') $pesanSukses = "Transaksi berhasil disimpan!";
    if ($_GET['sukses'] === 'menu') $pesanSukses = "Menu baru berhasil ditambahkan!";
    if ($_GET['sukses'] === 'hapus') $pesanSukses = "Riwayat transaksi berhasil dihapus!";
}

$daftarMenu = $menuObj->getAllMenu();
$riwayatTrx = $trxObj->getRiwayatTransaksi();
$totalOmzet = $trxObj->getTotalPendapatan();

$logObjekMenu = array_slice(array_merge($_SESSION['log_menu'], $menuObj->tampilkanRiwayatAktivitas()), -6);
$logObjekTrx  = array_slice(array_merge($_SESSION['log_transaksi'], $trxObj->tampilkanRiwayatAktivitas()), -6);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir MoodieBites — POS</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav class="navbar">
    <div class="brand">MoodieBites POS</div>
    <div class="user-area">
        <span>Halo, <strong><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></strong></span>
        <span class="role-pill"><?= $_SESSION['role'] ?></span>
        <a href="logout.php" class="btn-logout">Keluar</a>
    </div>
</nav>

<div class="container">

    <?php if ($pesanError != ""): ?>
        <div class="alert alert-error"><?= $pesanError ?></div>
    <?php endif; ?>

    <?php if ($pesanSukses != ""): ?>
        <div class="alert alert-success"><?= $pesanSukses ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <span>Total Transaksi</span>
            <h2><?= count($riwayatTrx) ?> Nota</h2>
        </div>
        <div class="stat-card">
            <span>Varian Menu Aktif</span>
            <h2><?= count($daftarMenu) ?> Menu</h2>
        </div>
        <?php if (Authorization::isAdmin()): ?>
        <div class="stat-card">
            <span>Total Pendapatan (Khusus Admin)</span>
            <h2><?= $trxObj->formatRupiah($totalOmzet) ?></h2>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title">Input Transaksi Kasir</div>
        <form method="POST">
            <div class="form-grid">
                <div>
                    <label>Pilih Menu MoodieBites</label>
                    <select name="id_menu" id="pilih_menu" onchange="hitungTotal()" required>
                        <?php foreach ($daftarMenu as $m): ?>
                            <option value="<?= $m->getIdMenu() ?>" data-harga="<?= $m->getHarga() ?>">
                                [<?= $m->getKategori() ?>] <?= $m->getNamaMenu() ?> - <?= $m->formatRupiah($m->getHarga()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Jumlah (Qty)</label>
                    <input type="number" name="jumlah" id="jumlah_beli" value="1" min="1" oninput="hitungTotal()" required>
                </div>
                <div>
                    <label>Uang Bayar (Rp)</label>
                    <input type="number" name="bayar" placeholder="Contoh: 50000" min="1000" required>
                </div>
                <div>
                    <button type="submit" name="proses_transaksi" class="btn-primary">Proses Bayar</button>
                </div>
            </div>
            <div class="total-banner" id="tampil_total">Total Tagihan: Rp 18.000</div>
        </form>
    </div>

    <?php if (Authorization::isAdmin()): ?>
    <div class="card">
        <div class="card-title">Kelola Menu Baru (Akses Admin)</div>
        <form method="POST">
            <div class="form-grid-admin">
                <div>
                    <label>Nama Menu Baru</label>
                    <input type="text" name="nama_menu" placeholder="Contoh: Red Velvet Lava" required>
                </div>
                <div>
                    <label>Kategori</label>
                    <select name="id_kategori" required>
                        <option value="1">Snacks & Bites</option>
                        <option value="2">Beverages</option>
                        <option value="3">Dessert</option>
                    </select>
                </div>
                <div>
                    <label>Harga (Rp)</label>
                    <input type="number" name="harga_menu" placeholder="Contoh: 20000" min="1000" required>
                </div>
                <div>
                    <button type="submit" name="tambah_menu" class="btn-secondary">Tambah Menu</button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title">Riwayat Penjualan MoodieBites</div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode Nota</th>
                        <th>Menu</th>
                        <th>Kategori</th>
                        <th>Qty</th>
                        <th>Total</th>
                        <th>Bayar</th>
                        <th>Kembalian</th>
                        <th>Dilayani Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($riwayatTrx)): ?>
                        <tr>
                            <td colspan="9" style="text-align: center; color: #8c7b72;">Belum ada transaksi tercatat.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($riwayatTrx as $t): ?>
                        <tr>
                            <td><strong><?= $t->getKodeTrx() ?></strong></td>
                            <td><?= htmlspecialchars($t->getNamaMenu()) ?></td>
                            <td><span class="badge"><?= $t->getKategori() ?></span></td>
                            <td><?= $t->getJumlah() ?>x</td>
                            <td><?= $t->formatRupiah($t->getTotalHarga()) ?></td>
                            <td><?= $t->formatRupiah($t->getBayar()) ?></td>
                            <td><?= $t->formatRupiah($t->getKembalian()) ?></td>
                            <td><?= htmlspecialchars($t->getNamaKasir()) ?></td>
                            <td>
                                <?php if (Authorization::isAdmin()): ?>
                                    <a href="index.php?hapus=<?= $t->getIdTransaksi() ?>" class="btn-hapus" onclick="return confirm('Hapus riwayat transaksi ini?')">Hapus</a>
                                <?php else: ?>
                                    <span class="locked-text">Hanya Admin</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Log Aktivitas Objek</div>
        <div class="log-grid">
            <div class="log-box">
                <h4>Riwayat Objek Menu </h4>
                <ul class="log-list">
                    <?php foreach (array_reverse($logObjekMenu) as $log): ?>
                        <li><?= htmlspecialchars($log) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="log-box">
                <h4>Riwayat Objek Transaksi </h4>
                <ul class="log-list">
                    <?php foreach (array_reverse($logObjekTrx) as $log): ?>
                        <li><?= htmlspecialchars($log) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

</div>

<script>
function hitungTotal() {
    const select = document.getElementById('pilih_menu');
    const harga = select.options[select.selectedIndex].getAttribute('data-harga');
    const qty = document.getElementById('jumlah_beli').value || 0;
    const total = harga * qty;
    document.getElementById('tampil_total').innerText = 'Total Tagihan: Rp ' + total.toLocaleString('id-ID');
}
window.onload = hitungTotal;
</script>

</body>
</html>