<?php
// ======================
// FUNGSI BACA DATA
// ======================
function readData() {
  $file = "inventory.json";

  

  $data = file_get_contents($file);
  return json_decode($data, true);
}

// ======================
// FUNGSI SIMPAN DATA
// ======================
function saveData($data) {
  file_put_contents(
    "inventory.json",
    json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
  );
}

$data = readData();
$errors = [];
$editData = null;

// ======================
// MODE EDIT
// ======================
if (isset($_GET["edit"])) {
  $id = $_GET["edit"];

  foreach ($data as $item) {
    if ($item["id"] == $id) {
      $editData = $item;
      break;
    }
  }
}

// ======================
// TAMBAH / UPDATE DATA
// ======================
if (isset($_POST["tambah"]) || isset($_POST["update"])) {

  $nama = trim($_POST["nama"]);
  $foto = trim($_POST["foto"]);
  $kategori = $_POST["kategori"];

  // Validasi nama
  if ($nama == "") {
    $errors[] = "Nama Perangkat Wajib Diisi.";
  }

  // Validasi foto
  if ($foto == "") {
    $errors[] = "URL foto Wajib Diisi.";
  } elseif (!filter_var($foto, FILTER_VALIDATE_URL)) {
    $errors[] = "Format URL tidak valid.";
  } else {
    $allowedExtensions = ["jpg"];
    $ext = strtolower(pathinfo(parse_url($foto, PHP_URL_PATH), PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExtensions)) {
      $errors[] = "URL harus berupa file gambar .jpg";
    }
  }

  if (empty($errors)) {

    // Jika UPDATE
    if (isset($_POST["update"])) {
      foreach ($data as $key => $item) {
        if ($item["id"] == $_POST["id"]) {
          $data[$key]["nama"] = $nama;
          $data[$key]["foto"] = $foto;
          $data[$key]["kategori"] = $kategori;
          break;
        }
      }
    } 
    // Jika TAMBAH
    else {
      $data[] = [
        "id" => time(),
        "nama" => $nama,
        "foto" => $foto,
        "kategori" => $kategori
      ];
    }

    saveData($data);
    header("location: index.php");
    exit;
  }
}

// ======================
// HAPUS DATA
// ======================
if (isset($_GET["hapus"])) {
  $id = $_GET["hapus"];

  $data = array_filter($data, function($item) use ($id) {
    return $item["id"] != $id;
  });

  saveData(array_values($data));
  header("location: index.php");
  exit;
}
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lab Inventory Manager</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container py-5">
<h1 class="mb-4 text-center">Lab Inventory Manager</h1>

<div class="card mb-4">
<div class="card-body">

<?php if (!empty($errors)) : ?>
<div class="alert alert-danger">
<ul class="mb-0">
<?php foreach ($errors as $error) : ?>
<li><?= $error ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>

<form method="POST">

<?php if ($editData) : ?>
<input type="hidden" name="id" value="<?= $editData["id"] ?>">
<?php endif; ?>

<div class="mb-3">
<input type="text" name="nama" class="form-control"
placeholder="Nama Perangkat"
value="<?= $editData["nama"] ?? "" ?>">
</div>

<div class="mb-3">
<input type="text" name="foto" class="form-control"
placeholder="Link Gambar.jpg"
value="<?= $editData["foto"] ?? "" ?>">
</div>

<div class="mb-3">
<select name="kategori" class="form-select">
<option value="PC" <?= ($editData["kategori"] ?? "") == "PC" ? "selected" : "" ?>>PC</option>
<option value="Komputer" <?= ($editData["kategori"] ?? "") == "Komputer" ? "selected" : "" ?>>Komputer</option>
<option value="Laptop" <?= ($editData["kategori"] ?? "") == "Laptop" ? "selected" : "" ?>>Laptop</option>
<option value="networking" <?= ($editData["kategori"] ?? "") == "networking" ? "selected" : "" ?>>Networking</option>
</select>
</div>

<?php if ($editData) : ?>
<button type="submit" name="update" class="btn btn-warning">Update</button>
<a href="index.php" class="btn btn-secondary">Batal</a>
<?php else : ?>
<button type="submit" name="tambah" class="btn btn-success">Tambah</button>
<?php endif; ?>

</form>

</div>
</div>

<div class="text-center mb-4">
<button class="btn btn-primary filter-btn" data-filter="semua">Semua</button>
<button class="btn btn-primary filter-btn" data-filter="PC">PC</button>
<button class="btn btn-primary filter-btn" data-filter="Komputer">Komputer</button>
<button class="btn btn-primary filter-btn" data-filter="Laptop">Laptop</button>
<button class="btn btn-primary filter-btn" data-filter="networking">Networking</button>
</div>

<div class="row">
<?php foreach ($data as $item) : ?>
<div class="col-md-4 mb-4 card-item" data-kategori="<?= $item['kategori'] ?>">
<div class="card h-100 shadow">
<img src="<?= $item["foto"] ?>" style="height:200px;object-fit:cover;">
<div class="card-body text-center">
<h5><?= $item["nama"] ?></h5>
<p><?= $item["kategori"] ?></p>

<a href="?edit=<?= $item['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
<a href="?hapus=<?= $item['id'] ?>" class="btn btn-sm btn-danger"
onclick="return confirm('Yakin ingin menghapus?')">Hapus</a>

</div>
</div>
</div>
<?php endforeach; ?>
</div>
</div>

<script>
document.querySelectorAll(".filter-btn").forEach(button => {
  button.addEventListener("click", function () {
    let kategori = this.dataset.filter;

    document.querySelectorAll(".card-item").forEach(card => {
      if (kategori === "semua" || 
          card.dataset.kategori.toLowerCase() === kategori.toLowerCase()) {
        card.style.display = "block";
      } else {
        card.style.display = "none";
      }
    });
  });
});
</script>

</body>
</html>