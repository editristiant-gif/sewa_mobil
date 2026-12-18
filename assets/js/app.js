/**
 * PT Mandiri Reksa Transindo Interactivity Script
 */

document.addEventListener('DOMContentLoaded', () => {
  // 1. Theme Toggle (Dark / Light)
  const themeToggle = document.getElementById('themeToggle');
  if (themeToggle) {
    themeToggle.addEventListener('click', () => {
      const current = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
      const next = current === 'dark' ? 'light' : 'dark';
      document.documentElement.setAttribute('data-theme', next);
      localStorage.setItem('mrt_theme', next);
    });
  }

  // 2. Mobile Navigation Drawer
  const mobileToggle = document.getElementById('mobileToggle');
  const navLinks = document.getElementById('navLinks');
  if (mobileToggle && navLinks) {
    mobileToggle.addEventListener('click', () => {
      navLinks.classList.toggle('open');
    });
  }

  // 3. User Dropdown Menu
  const userMenuBtn = document.getElementById('userMenuBtn');
  const userDropdown = document.getElementById('userDropdown');
  if (userMenuBtn && userDropdown) {
    userMenuBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userDropdown.classList.toggle('open');
    });
    document.addEventListener('click', () => {
      userDropdown.classList.remove('open');
    });
  }

  // 4. Booking Price Calculator (Halaman Detail Mobil)
  const bookingForm = document.getElementById('bookingForm');
  if (bookingForm) {
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');
    const driverCheck = document.getElementById('with_driver');
    const deliverySelect = document.getElementById('delivery_option');
    const insuranceCheck = document.getElementById('insurance_option');

    const pricePerDay = Number(bookingForm.dataset.pricePerDay || 0);
    const driverFeePerDay = Number(bookingForm.dataset.driverFee || 0);
    const deliveryFee = Number(bookingForm.dataset.deliveryFee || 0);
    const insuranceFeePerDay = Number(bookingForm.dataset.insuranceFee || 0);

    const fmtRp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

    const recalculate = () => {
      let days = 1;
      if (startInput.value && endInput.value) {
        const s = new Date(startInput.value);
        const e = new Date(endInput.value);
        const diff = Math.round((e - s) / (1000 * 60 * 60 * 24));
        days = diff > 0 ? diff : 0;
      }

      if (startInput.value) {
        const minEnd = new Date(startInput.value);
        minEnd.setDate(minEnd.getDate() + 1);
        endInput.min = minEnd.toISOString().split('T')[0];
      }

      const validDays = Math.max(days, 1);
      const carSubtotal = validDays * pricePerDay;
      const driverSubtotal = driverCheck && driverCheck.checked ? validDays * driverFeePerDay : 0;
      const delivSubtotal = deliverySelect && deliverySelect.value === 'delivery' ? deliveryFee : 0;
      const insSubtotal = insuranceCheck && insuranceCheck.checked ? validDays * insuranceFeePerDay : 0;
      const total = carSubtotal + driverSubtotal + delivSubtotal + insSubtotal;

      document.getElementById('sumDays').textContent = days > 0 ? `${days} hari` : 'Tanggal tidak valid';
      document.getElementById('sumCar').textContent = fmtRp(carSubtotal);
      document.getElementById('sumDriver').textContent = fmtRp(driverSubtotal);
      document.getElementById('sumDelivery').textContent = fmtRp(delivSubtotal);
      document.getElementById('sumInsurance').textContent = fmtRp(insSubtotal);
      document.getElementById('sumTotal').textContent = days > 0 ? fmtRp(total) : '-';
    };

    [startInput, endInput, driverCheck, deliverySelect, insuranceCheck].forEach((el) => {
      if (el) el.addEventListener('change', recalculate);
    });
    recalculate();
  }
});

// Helper tombol demo login
function fillDemoLogin(email, password) {
  const emailEl = document.getElementById('email');
  const passEl = document.getElementById('password');
  if (emailEl && passEl) {
    emailEl.value = email;
    passEl.value = password;
  }
}
