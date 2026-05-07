<?php
class Database {
    private static ?Database $instance = null;
    private PDO $pdo;

    private string $host   = 'localhost';
    private string $dbname = 'toko_bb244';
    private string $user   = 'root';
    private string $pass   = '';

    private function __construct() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8";
            $this->pdo = new PDO($dsn, $this->user, $this->pass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            die("Koneksi database gagal: " . $e->getMessage());
        }
    }


    public static function getInstance(): Database {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection(): PDO {
        return $this->pdo;
    }
}


class Product {
    protected int    $id;
    protected string $nama;
    protected string $jenis;
    protected int    $stok;
    protected float  $harga;
    protected string $spesifikasi;

    const BATAS_STOK_MENIPIS = 5;

    public function __construct(
        int    $id,
        string $nama,
        string $jenis,
        int    $stok,
        float  $harga,
        string $spesifikasi = ''
    ) {
        $this->id          = $id;
        $this->nama        = $nama;
        $this->jenis       = $jenis;
        $this->stok        = $stok;
        $this->harga       = $harga;
        $this->spesifikasi = $spesifikasi;
    }

    public function getId(): int          { return $this->id; }
    public function getNama(): string     { return $this->nama; }
    public function getJenis(): string    { return $this->jenis; }
    public function getStok(): int        { return $this->stok; }
    public function getHarga(): float     { return $this->harga; }
    public function getSpesifikasi(): string { return $this->spesifikasi; }


    public function isStokMenipis(): bool {
        return $this->stok < self::BATAS_STOK_MENIPIS;
    }

    public function getHargaFormatted(): string {
        return 'Rp ' . number_format($this->harga, 0, ',', '.');
    }
}


class Laptop extends Product {
    public function __construct(
        int    $id,
        string $nama,
        int    $stok,
        float  $harga,
        string $spesifikasi = ''
    ) {
        parent::__construct($id, $nama, 'Laptop', $stok, $harga, $spesifikasi);
    }

    public function getKategoriLabel(): string {
        return 'Laptop';
    }
}

class Smartphone extends Product {
    public function __construct(
        int    $id,
        string $nama,
        int    $stok,
        float  $harga,
        string $spesifikasi = ''
    ) {
        parent::__construct($id, $nama, 'Smartphone', $stok, $harga, $spesifikasi);
    }

    public function getKategoriLabel(): string {
        return 'Smartphone';
    }
}



class ProductRepository {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll(): array {
        $stmt = $this->db->query("SELECT * FROM products ORDER BY jenis, nama");
        $rows = $stmt->fetchAll();
        return array_map([$this, 'mapToObject'], $rows);
    }

    public function getById(int $id): ?Product {
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->mapToObject($row) : null;
    }


    public function tambahProduk(
        string $nama,
        string $jenis,
        int    $stok,
        float  $harga,
        string $spesifikasi = ''
    ): array {

        if ($stok < 0) {
            return ['success' => false, 'message' => 'Stok tidak boleh bernilai negatif/minus!'];
        }
        if ($harga < 0) {
            return ['success' => false, 'message' => 'Harga tidak boleh bernilai negatif/minus!'];
        }
        if (empty(trim($nama))) {
            return ['success' => false, 'message' => 'Nama produk tidak boleh kosong!'];
        }
        if (!in_array($jenis, ['Laptop', 'Smartphone'])) {
            return ['success' => false, 'message' => 'Jenis produk tidak valid!'];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO products (nama, jenis, stok, harga, spesifikasi) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([$nama, $jenis, $stok, $harga, $spesifikasi]);
        return ['success' => true, 'message' => 'Produk berhasil ditambahkan!', 'id' => $this->db->lastInsertId()];
    }

    public function updateStok(int $id, int $stokBaru): array {
        if ($stokBaru < 0) {
            return ['success' => false, 'message' => 'Stok tidak boleh bernilai negatif/minus!'];
        }
        $stmt = $this->db->prepare("UPDATE products SET stok = ? WHERE id = ?");
        $stmt->execute([$stokBaru, $id]);
        return ['success' => true, 'message' => 'Stok berhasil diperbarui!'];
    }


    public function hapusProduk(int $id): array {
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return ['success' => true, 'message' => 'Produk berhasil dihapus!'];
    }

    private function mapToObject(array $row): Product {
        if ($row['jenis'] === 'Laptop') {
            return new Laptop(
                (int)$row['id'],
                $row['nama'],
                (int)$row['stok'],
                (float)$row['harga'],
                $row['spesifikasi'] ?? ''
            );
        } else {
            return new Smartphone(
                (int)$row['id'],
                $row['nama'],
                (int)$row['stok'],
                (float)$row['harga'],
                $row['spesifikasi'] ?? ''
            );
        }
    }
}



class TransactionRepository {
    private PDO $db;
    private ProductRepository $productRepo;

    public function __construct() {
        $this->db          = Database::getInstance()->getConnection();
        $this->productRepo = new ProductRepository();
    }


    public function prosesTransaksi(int $productId, int $jumlah, string $keterangan = ''): array {
        if ($jumlah <= 0) {
            return ['success' => false, 'message' => 'Jumlah transaksi harus lebih dari 0!'];
        }


        $product = $this->productRepo->getById($productId);
        if (!$product) {
            return ['success' => false, 'message' => 'Produk tidak ditemukan!'];
        }


        if ($product->getStok() < $jumlah) {
            return [
                'success' => false,
                'message' => "Stok tidak mencukupi! Stok tersedia: {$product->getStok()}"
            ];
        }

    
        try {
            $this->db->beginTransaction();

            $stmtUpdate = $this->db->prepare(
                "UPDATE products SET stok = stok - ? WHERE id = ?"
            );
            $stmtUpdate->execute([$jumlah, $productId]);

            $stmtInsert = $this->db->prepare(
                "INSERT INTO transactions (product_id, jumlah, keterangan) VALUES (?, ?, ?)"
            );
            $stmtInsert->execute([$productId, $jumlah, $keterangan]);

            $this->db->commit();

            $stokBaru = $product->getStok() - $jumlah;
            $pesan    = "Transaksi berhasil! Stok {$product->getNama()} berkurang {$jumlah}. Sisa stok: {$stokBaru}";


            if ($stokBaru < Product::BATAS_STOK_MENIPIS) {
                $pesan .= " STOK MENIPIS!";
            }

            return ['success' => true, 'message' => $pesan];

        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'message' => 'Transaksi gagal: ' . $e->getMessage()];
        }
    }


    public function getRiwayat(int $limit = 50): array {
        $stmt = $this->db->prepare(
            "SELECT t.*, p.nama AS nama_produk, p.jenis
             FROM transactions t
             JOIN products p ON t.product_id = p.id
             ORDER BY t.tanggal DESC
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }


    public function getRekapPerProduk(): array {
        $stmt = $this->db->query(
            "SELECT p.id, p.nama, p.jenis, p.stok,
                    COALESCE(SUM(t.jumlah), 0) AS total_terjual,
                    COUNT(t.id) AS jumlah_transaksi
             FROM products p
             LEFT JOIN transactions t ON p.id = t.product_id
             GROUP BY p.id
             ORDER BY total_terjual DESC"
        );
        return $stmt->fetchAll();
    }
}
