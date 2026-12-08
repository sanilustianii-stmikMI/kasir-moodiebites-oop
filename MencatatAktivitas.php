<?php

trait MencatatAktivitas {
    private $riwayatAktivitas = [];

    public function catatAktivitas($keterangan) {
        date_default_timezone_set('Asia/Jakarta');
        $waktu = date("H:i:s");
        $this->riwayatAktivitas[] = "[" . $waktu . "] " . $keterangan;
    }

    public function tampilkanRiwayatAktivitas() {
        return $this->riwayatAktivitas;
    }
}