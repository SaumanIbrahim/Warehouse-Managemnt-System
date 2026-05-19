<?php require_once "includes/header.php"; ?>
<h2>Create Order</h2>
<form method="POST" action="orders_save.php">
  <label>Customer Name</label>
  <input type="text" name="customer" required>

  <div id="order-products">
    <div class="product-row">
      <select name="product_id[]" required>
        <?php
        $products = $mysqli->query("SELECT id, name FROM products ORDER BY name ASC");
        while($row = $products->fetch_assoc()){
          echo "<option value='{$row['id']}'>{$row['name']}</option>";
        }
        ?>
      </select>
      <input type="number" name="quantity[]" min="1" value="1" required>
    </div>
  </div>

  <button type="button" onclick="addProductRow()">+ Add Another Product</button>
  <br><br>

  <button type="button" onclick="startScanner()">📷 Scan Barcode</button>
  <input type="text" id="barcodeInput" placeholder="Scanned Barcode">

  <div id="reader" style="width:300px; margin-top:10px;"></div>

  <br><br>
  <button type="submit">Save Order</button>
</form>

<script src="https://unpkg.com/html5-qrcode"></script>
<script>
function addProductRow() {
  const div = document.createElement("div");
  div.classList.add("product-row");
  div.innerHTML = document.getElementById("order-products").children[0].innerHTML;
  document.getElementById("order-products").appendChild(div);
}

function startScanner() {
  const html5QrCode = new Html5Qrcode("reader");
  html5QrCode.start(
    { facingMode: "environment" },
    { fps: 10, qrbox: 250 },
    (decodedText) => {
      document.getElementById("barcodeInput").value = decodedText;
      html5QrCode.stop();
    },
    (errorMessage) => {
      console.log("Scan error:", errorMessage);
    }
  );
}
</script>
<?php require_once "includes/footer.php"; ?>
