<?php
// ===============================
// BAGIAN 1: FUNCTION BACA DATA
// ===============================
function readData()
{
  $file = "inventory.json"; 
  // ini nama file tempat kita nyimpen semua data properti
  // anggap aja ini "database sederhana"

  if (!file_exists($file)) {
    // kalau file belum ada (misalnya pertama kali buka web)
    // kita buat dulu file nya biar ga error nanti

    file_put_contents($file, json_encode([]));
    // isi awalnya array kosong []
    // jadi file nya ga kosong total (biar aman)
  }

  $data = file_get_contents($file);
  // ambil isi file JSON (masih bentuk teks panjang kayak string)

  return json_decode($data, true);
  // ubah dari JSON jadi array PHP
  // true = biar hasilnya array, bukan object
  // jadi nanti gampang dipakai kayak $data[0], dll
}

// ===============================
// BAGIAN 2: FUNCTION SIMPAN DATA
// ===============================
function saveData($data)
{
  file_put_contents(
    "inventory.json",
    json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
  );
  // json_encode = ubah array jadi format JSON
  // JSON_PRETTY_PRINT = biar formatnya rapi (ga berantakan)
  // JSON_UNESCAPED_SLASHES = biar link ga jadi aneh ada "\/"
}

// ===============================
// BAGIAN 3: VALIDASI & INPUT DATA
// ===============================
$errors = []; 
// ini buat nampung pesan error
// kalau ada kesalahan input, kita masukin ke sini

if (isset($_POST["tambah"])) {
  // ngecek apakah tombol "Tambah Properti" ditekan

  $namaproperti = $_POST["namaproperti"];
  $foto = $_POST["foto"];
  $jenis = $_POST["jenis"];
  $status = $_POST["status"];
  // ambil semua data dari form input user

  // -------------------------------
  // VALIDASI NAMA PROPERTI
  // -------------------------------
  if ($namaproperti == "") {
    // kalau user ga isi nama
    $errors[] = "nama properti wajib diisi.";
    // masukin pesan error ke array
  }

  // -------------------------------
  // VALIDASI FOTO (URL)
  // -------------------------------
  if ($foto == "") {
    // kalau kosong
    $errors[] = "URL foto wajib diisi.";
  } 
  elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
    // kalau isi tapi bukan URL valid
    // filter_var ini kayak "pengecek otomatis"
    $errors[] = "Format URL tidak valid.";
  } 
  else {
    // kalau URL valid, lanjut cek ekstensi file

    $allowedExtensions = ["jpg", "jpeg", "png"];
    // ini daftar format gambar yang boleh

    $ext = strtolower(
      pathinfo(
        parse_url($foto, PHP_URL_PATH), 
        // ambil bagian path dari URL
        // contoh: https://abc.com/gambar.jpg → ambil "/gambar.jpg"

        PATHINFO_EXTENSION 
        // ambil ekstensi file → "jpg"
      )
    );

    if (!in_array($ext, $allowedExtensions)) {
      // kalau ekstensi tidak ada di daftar yang diizinkan
      $errors[] = "URL harus berupa file gambar (jpg, webp, png)";
      // kasih tau user kalau salah format
    }
  }

  // -------------------------------
  // SIMPAN DATA (JIKA TIDAK ADA ERROR)
  // -------------------------------
  if (empty($errors)) {
    // kalau ga ada error sama sekali (array kosong)

    $data = readData(); 
    // ambil data lama dari file JSON

    $data[] = [
      "id" => time(),   
      // bikin id unik pakai waktu sekarang (biar beda tiap data)

      "namaproperti" => $namaproperti,
      "foto" => $foto,
      "jenis" => $jenis,
      "status" => $status
    ];
    // tambahin data baru ke list

    saveData($data); 
    // simpan semua data (lama + baru)

    header("Location: index.php"); 
    // reload halaman supaya data langsung tampil

    exit; 
    // hentikan script biar ga lanjut ke bawah
  }
}

// ===============================
// BAGIAN 4: HAPUS DATA
// ===============================
if (isset($_GET["hapus"])) {
  // cek apakah ada parameter "hapus" di URL

  $id = $_GET["hapus"]; 
  // ambil id yang mau dihapus

  $data = readData(); 
  // ambil semua data dari file

  $data = array_filter($data, function ($item) use ($id) {
    // array_filter = nyaring data
    // kita buang item yang id nya sama dengan yang diklik

    return $item["id"] != $id;
    // kalau id beda → tetap disimpan
    // kalau sama → dibuang
  });

  saveData(array_values($data)); 
  // simpan ulang data
  // array_values = reset index array biar rapi lagi

  header("Location: index.php"); 
  // reload halaman biar langsung update

  exit;
}

// ambil data untuk ditampilkan ke halaman
$data = readData();
// ini nanti dipakai di bagian HTML untuk ditampilkan
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8"> <!-- biar teks normal -->
  <meta name="viewport" content="width=device-width, initial-scale=1"> <!-- biar responsif -->
  <title>Mini Inventory Properti</title>

  <!-- Import Bootstrap biar tampilannya bagus -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
  <div class="container py-5"> <!-- container utama (biar ada jarak) -->
    <h1 class="mb-4 text-center">Mini Inventory Properti</h1>

    <!-- Card form input -->
    <div class="card mb-4">
      <div class="card-body">

        <!-- Tampilkan error kalau ada -->
        <?php if (!empty($errors)) : ?>
          <!-- kalau error tidak kosong -->
          <div class="alert alert-danger">
            <ul class="mb-0">
              <?php foreach ($errors as $error) : ?>
                <!-- loop semua error -->
                <li><?= $error ?></li> <!-- tampilkan satu per satu -->
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <!-- Form input -->
        <form action="" method="POST">
          <!-- action kosong = kirim ke halaman ini lagi -->

          <!-- Input nama properti -->
          <div class="mb-3">
            <input
              type="text" 
              name="namaproperti"
              class="form-control"
              placeholder="Nama Properti" />
              <!-- tempat user ngetik nama properti -->
          </div>

          <!-- Input URL foto -->
          <div class="mb-3">
            <input
              type="text"
              name="foto"
              class="form-control"
              placeholder="URL harus berupa file gambar (jpg, webp, png)" />
              <!-- user isi link gambar di sini -->
          </div>

          <!-- Dropdown jenis & status -->
          <div class="row mb-3">

            <!-- Jenis properti -->
            <div class="col-md-6">
              <select name="jenis" class="form-select">
                <!-- dropdown pilihan -->
                <option value="Rumah">Rumah</option>
                <option value="Ruko">Ruko</option>
                <option value="Tanah">Tanah</option>
              </select>
            </div>

            <!-- Status properti -->
            <div class="col-md-6">
              <select name="status" class="form-select">
                <option value="Tersedia">Tersedia</option>
                <option value="Terjual">Terjual</option>
              </select>
            </div>

          </div>

          <!-- Tombol submit -->
          <button
            type="submit"
            name="tambah"
            class="btn btn-md bg-success text-white w-100">
            Tambahkan Properti
          </button>
          <!-- kalau diklik → masuk ke $_POST["tambah"] -->

        </form>
      </div>
    </div>

    <!-- Tombol filter -->
    <div class="mb-4 text-center">
      <!-- ini tombol buat nyaring data -->

      <!-- FILTER JENIS -->
      <div class="mb-2">
        <!-- data-jenis = nyimpen info jenis -->
        <button class="btn btn-outline-primary filter-jenis" data-jenis="Semua">Semua</button>
        <button class="btn btn-outline-primary filter-jenis" data-jenis="Rumah">Rumah</button>
        <button class="btn btn-outline-primary filter-jenis" data-jenis="Ruko">Ruko</button>
        <button class="btn btn-outline-primary filter-jenis" data-jenis="Tanah">Tanah</button>
      </div>

      <!-- FILTER STATUS -->
      <div>
        <button class="btn btn-outline-success filter-status" data-status="Semua">Semua</button>
        <button class="btn btn-outline-success filter-status" data-status="Tersedia">Tersedia</button>
        <button class="btn btn-outline-success filter-status" data-status="Terjual">Terjual</button>
      </div>
    </div>

    <!-- Tampilan data -->
    <div class="row">
      <?php foreach ($data as $item) : ?>
        <!-- looping semua data -->

        <div class="col-md-4 mb-4 card-item" 
            data-jenis="<?= $item['jenis'] ?>" 
            data-status="<?= $item['status'] ?>">
            <!-- data-jenis & status dipakai buat filter JS -->

          <div class="card h-100 shadow-md">

            <!-- Gambar -->
            <img
              src="<?= $item["foto"] ?>"
              style="height: 200px; object-fit: cover;" />
              <!-- ambil gambar dari URL -->

            <div class="card-body text-center">
              <h5 class="card-title"><?= $item["namaproperti"] ?></h5>

              <p class="text-body-secondary">Jenis: <?= $item["jenis"] ?></p>
              <p class="text-body-secondary">Status: <?= $item["status"] ?></p>

              <!-- Tombol hapus -->
              <a href="?hapus=<?= $item['id'] ?>"
                class="btn btn-sm btn-danger"
                onclick="return confirm('Yakin ingin menghapus?')">
                Hapus
              </a>
              <!-- klik → kirim id lewat URL -->
            </div>
          </div>

        </div>
      <?php endforeach; ?>
    </div>

  </div>

  <!-- Script Bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    let selectedJenis = "Semua";
    // nyimpen pilihan jenis yang dipilih user

    let selectedStatus = "Semua";
    // nyimpen pilihan status

    // klik tombol jenis
    document.querySelectorAll(".filter-jenis").forEach(btn => {
      btn.addEventListener("click", function () {

        selectedJenis = this.dataset.jenis;
        // ambil nilai dari data-jenis tombol

        document.querySelectorAll(".filter-jenis").forEach(b => b.classList.remove("active"));
        // hapus efek aktif dari semua tombol

        this.classList.add("active");
        // kasih efek aktif ke tombol yang diklik

        applyFilter();
        // jalankan filter
      });
    });

    // klik tombol status
    document.querySelectorAll(".filter-status").forEach(btn => {
      btn.addEventListener("click", function () {

        selectedStatus = this.dataset.status;

        document.querySelectorAll(".filter-status").forEach(b => b.classList.remove("active"));
        this.classList.add("active");

        applyFilter();
      });
    });

    function applyFilter() {
      // fungsi utama filter

      document.querySelectorAll(".card-item").forEach(card => {

        let jenis = card.dataset.jenis;
        let status = card.dataset.status;
        // ambil data dari tiap card

        let matchJenis = (selectedJenis === "Semua" || jenis === selectedJenis);
        // cek apakah sesuai filter jenis

        let matchStatus = (selectedStatus === "Semua" || status === selectedStatus);
        // cek apakah sesuai filter status

        if (matchJenis && matchStatus) {
          card.style.display = "block";
          // kalau cocok → tampilkan
        } else {
          card.style.display = "none";
          // kalau tidak cocok → sembunyikan
        }

      });
    }
  </script>
</body>
</html>