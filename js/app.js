document.addEventListener("DOMContentLoaded", () => {
  initConfirmDialogs();
  initAutoSubmit();
  initPrintButton();
  initCharts();
});

// 1. Popup konfirmasi (misal: tombol hapus data)
function initConfirmDialogs() {
  document.querySelectorAll("[data-confirm]").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      if (!window.confirm(btn.dataset.confirm)) {
        e.preventDefault();
      }
    });
  });
}

// 2. Submit otomatis pas ganti pilihan (misal: dropdown filter)
function initAutoSubmit() {
  document.querySelectorAll("[data-submit-on-change]").forEach((input) => {
    input.addEventListener("change", () => {
      if (input.form) input.form.submit();
    });
  });
}

// 3. Tombol cetak halaman
function initPrintButton() {
  const printBtn = document.querySelector("[data-print-page]");
  if (printBtn) {
    printBtn.addEventListener("click", () => window.print());
  }
}

// 4. Template pie chart biar nggak nulis konfigurasi berulang
function makePieChart(canvas, labels, values, colors) {
  return new Chart(canvas, {
    type: "pie",
    data: {
      labels: labels,
      datasets: [
        {
          data: values,
          backgroundColor: colors,
          borderColor: "#fff",
          borderWidth: 3,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
    },
  });
}

// 5. Render semua chart dashboard
function initCharts() {
  if (typeof Chart === "undefined") return;

  // Chart Transaksi
  const txCanvas = document.getElementById("pieTransaksi");
  if (txCanvas) {
    makePieChart(
      txCanvas,
      ["Barang Masuk", "Barang Keluar"],
      [Number(txCanvas.dataset.masuk) || 0, Number(txCanvas.dataset.keluar) || 0],
      ["#10b981", "#0ea5e9"]
    );
  }

  // Chart Stok
  const stockCanvas = document.getElementById("pieStok");
  if (stockCanvas) {
    makePieChart(
      stockCanvas,
      ["Stok Aman", "Stok Kritis"],
      [Number(stockCanvas.dataset.aman) || 0, Number(stockCanvas.dataset.kritis) || 0],
      ["#10b981", "#f43f5e"]
    );
  }
}