<?php
require_once 'Database.php';
require_once 'ProdukBase.php';
require_once 'MencatatAktivitas.php';

class Transaksi extends ProdukBase {
    use MencatatAktivitas;

    private $idTransaksi;
    private $kodeTrx;
    private $kategori;
    private $jumlah;
    private $totalHarga;
    private $bayar;
    private $kembalian;
    private $namaKasir;

    public function __construct($idTrx = null, $kodeTrx = "", $namaMenu = "", $kategori = "", $harga = 0, $jumlah = 0, $total = 0, $bayar = 0, $kembalian = 0, $namaKasir = "") {
        parent::__construct($namaMenu, $harga);
        $this->idTransaksi = $idTrx;
        $this->kodeTrx = $kodeTrx;
        $this->kategori = $kategori;
        $this->jumlah = $jumlah;
        $this->totalHarga = $total;
        $this->bayar = $bayar;
        $this->kembalian = $kembalian;
        $this->namaKasir = $namaKasir;
    }

    public static function generateKode() {
        return "MB-" . date("ymd") . rand(100, 999);
    }

    public function prosesBayar($idMenu, $hargaSatuan, $jumlah, $uangBayar, $idUser) {
        $total = $hargaSatuan * $jumlah;
        if ($uangBayar < $total) {
            $this->catatAktivitas("Gagal memproses transaksi: nominal bayar kurang dari " . $this->formatRupiah($total));
            return false;
        }

        $kembalian = $uangBayar - $total;
        $kode = self::generateKode();

        $conn = Database::connect();
        $stmt = $conn->prepare("INSERT INTO transaksi (kode_trx, id_menu, jumlah, total_harga, bayar, kembalian, id_user) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siiiiii", $kode, $idMenu, $jumlah, $total, $uangBayar, $kembalian, $idUser);
        $berhasil = $stmt->execute();

        if ($berhasil) {
            $this->catatAktivitas("Transaksi berhasil dicatat (" . $kode . ") senilai " . $this->formatRupiah($total));
        }
        return $berhasil;
    }

    public function getRiwayatTransaksi() {
        $conn = Database::connect();
        $sql = "SELECT t.id_transaksi, t.kode_trx, m.nama_menu, k.nama_kategori, m.harga, 
                       t.jumlah, t.total_harga, t.bayar, t.kembalian, u.nama_lengkap
                FROM transaksi t
                JOIN menu m ON t.id_menu = m.id_menu
                JOIN kategori k ON m.id_kategori = k.id_kategori
                JOIN users u ON t.id_user = u.id_user
                ORDER BY t.id_transaksi DESC";
        
        $result = $conn->query($sql);
        $riwayat = [];

        while ($row = $result->fetch_assoc()) {
            $riwayat[] = new Transaksi(
                $row['id_transaksi'],
                $row['kode_trx'],
                $row['nama_menu'],
                $row['nama_kategori'],
                $row['harga'],
                $row['jumlah'],
                $row['total_harga'],
                $row['bayar'],
                $row['kembalian'],
                $row['nama_lengkap']
            );
        }
        $this->catatAktivitas("Menampilkan data riwayat penjualan (" . count($riwayat) . " nota)");
        return $riwayat;
    }

    public function getTotalPendapatan() {
        $conn = Database::connect();
        $res = $conn->query("SELECT SUM(total_harga) AS omzet FROM transaksi")->fetch_assoc();
        return $res['omzet'] ?? 0;
    }

    public function hapusTransaksi($id) {
        $conn = Database::connect();
        $stmt = $conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
        $stmt->bind_param("i", $id);
        $berhasil = $stmt->execute();

        if ($berhasil) {
            $this->catatAktivitas("Menghapus data transaksi ID #" . $id);
        }
        return $berhasil;
    }

    public function getIdTransaksi() { return $this->idTransaksi; }
    public function getKodeTrx() { return $this->kodeTrx; }
    public function getKategori() { return $this->kategori; }
    public function getJumlah() { return $this->jumlah; }
    public function getTotalHarga() { return $this->totalHarga; }
    public function getBayar() { return $this->bayar; }
    public function getKembalian() { return $this->kembalian; }
    public function getNamaKasir() { return $this->namaKasir; }
}