<?php
require_once 'Database.php';
require_once 'ProdukBase.php';
require_once 'MencatatAktivitas.php';

class Menu extends ProdukBase {
    use MencatatAktivitas;

    private $idMenu;
    private $kategori;

    public function __construct($idMenu = null, $namaMenu = "", $harga = 0, $kategori = "") {
        parent::__construct($namaMenu, $harga);
        $this->idMenu = $idMenu;
        $this->kategori = $kategori;
    }

    public function getAllMenu() {
        $conn = Database::connect();
        $sql = "SELECT m.id_menu, m.nama_menu, m.harga, k.nama_kategori 
                FROM menu m 
                JOIN kategori k ON m.id_kategori = k.id_kategori
                ORDER BY k.id_kategori ASC, m.nama_menu ASC";
        
        $result = $conn->query($sql);
        $listMenu = [];

        while ($row = $result->fetch_assoc()) {
            $listMenu[] = new Menu(
                $row['id_menu'],
                $row['nama_menu'],
                $row['harga'],
                $row['nama_kategori']
            );
        }
        $this->catatAktivitas("Memuat daftar katalog menu (" . count($listMenu) . " item tersedia)");
        return $listMenu;
    }

    public function getMenuById($id) {
        $conn = Database::connect();
        $stmt = $conn->prepare("SELECT m.id_menu, m.nama_menu, m.harga, k.nama_kategori 
                                FROM menu m JOIN kategori k ON m.id_kategori = k.id_kategori 
                                WHERE m.id_menu = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();

        if ($res) {
            $this->catatAktivitas("Memilih menu: " . $res['nama_menu']);
            return new Menu($res['id_menu'], $res['nama_menu'], $res['harga'], $res['nama_kategori']);
        }
        return null;
    }

    public function tambahMenu($namaMenu, $harga, $idKategori) {
        $conn = Database::connect();
        $stmt = $conn->prepare("INSERT INTO menu (nama_menu, harga, id_kategori) VALUES (?, ?, ?)");
        $stmt->bind_param("sii", $namaMenu, $harga, $idKategori);
        $berhasil = $stmt->execute();

        if ($berhasil) {
            $this->catatAktivitas("Menambahkan menu baru: " . $namaMenu . " (" . $this->formatRupiah($harga) . ")");
        }
        return $berhasil;
    }

    public function getIdMenu() { return $this->idMenu; }
    public function getKategori() { return $this->kategori; }
}