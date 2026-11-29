const payment = document.getElementById("payment");
const change = document.getElementById("change");
const totalBelanja = document.getElementById("totalBelanja");

if (payment && change && totalBelanja) {
  payment.addEventListener("input", function () {
    const total = Number(totalBelanja.dataset.total);
    const bayar = Number(payment.value);

    const kembalian = bayar - total;

    change.textContent =
      "Rp. " + Math.max(0, kembalian).toLocaleString("id-ID");
  });
}