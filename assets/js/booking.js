/**
 * Shagalinku Hotel — Customer Booking Calculator, Validation & Live Availability
 * Exact calendar-month arithmetic matching PHP backend.
 */
(function () {
  'use strict';

  const DURATION_MAP = {
    '1_day': { label: '1 Day', days: 1, type: 'days' },
    '2_days': { label: '2 Days', days: 2, type: 'days' },
    '3_days': { label: '3 Days', days: 3, type: 'days' },
    '5_days': { label: '5 Days', days: 5, type: 'days' },
    '7_days': { label: '7 Days', days: 7, type: 'days' },
    '2_weeks': { label: '2 Weeks (14 Days)', days: 14, type: 'weeks' },
    '1_month': { label: '1 Calendar Month', days: 1, type: 'month' }
  };

  function formatNaira(amount) {
    return '₦' + Number(amount).toLocaleString('en-NG', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    });
  }

  function calculateStay(checkInStr, durationKey) {
    if (!checkInStr || !DURATION_MAP[durationKey]) return null;
    const parts = checkInStr.split('-').map(Number);
    if (parts.length !== 3 || parts.some(isNaN)) return null;

    const year = parts[0];
    const month = parts[1]; // 1..12
    const day = parts[2];

    const checkInUtc = Date.UTC(year, month - 1, day);
    let checkOutUtc;

    const opt = DURATION_MAP[durationKey];
    if (opt.type === 'month') {
      let targetMonth = month + 1;
      let targetYear = year;
      if (targetMonth > 12) {
        targetMonth = 1;
        targetYear += 1;
      }
      const daysInTargetMonth = new Date(Date.UTC(targetYear, targetMonth, 0)).getUTCDate();
      const targetDay = Math.min(day, daysInTargetMonth);
      checkOutUtc = Date.UTC(targetYear, targetMonth - 1, targetDay);
    } else {
      checkOutUtc = checkInUtc + opt.days * 86400000;
    }

    const billableDays = Math.round((checkOutUtc - checkInUtc) / 86400000);
    const outDate = new Date(checkOutUtc);
    const outStr = [
      outDate.getUTCFullYear(),
      String(outDate.getUTCMonth() + 1).padStart(2, '0'),
      String(outDate.getUTCDate()).padStart(2, '0')
    ].join('-');

    return {
      checkIn: checkInStr,
      checkOut: outStr,
      billableDays: billableDays,
      durationLabel: opt.label
    };
  }

  function initBookingPage() {
    const form = document.getElementById('booking-form');
    if (!form) return;

    const roomSelect = document.getElementById('room_id');
    const checkInInput = document.getElementById('check_in');
    const durationSelect = document.getElementById('duration_option');
    const receiptInput = document.getElementById('receipt');
    const fileLabel = document.getElementById('receipt-file-name');
    const availBanner = document.getElementById('availability-feedback');
    const submitBtn = document.getElementById('booking-submit-btn');

    const sumRoom = document.getElementById('summary-room');
    const sumCheckIn = document.getElementById('summary-check-in');
    const sumCheckOut = document.getElementById('summary-check-out');
    const sumDuration = document.getElementById('summary-duration');
    const sumDays = document.getElementById('summary-days');
    const sumRate = document.getElementById('summary-rate');
    const sumTotal = document.getElementById('summary-total');
    const transferExact = document.getElementById('transfer-exact-amount');

    let availabilityToken = 0;

    function getSelectedRoomRate() {
      const opt = roomSelect.options[roomSelect.selectedIndex];
      if (!opt) return 30000;
      return parseFloat(opt.getAttribute('data-price') || '30000') || 30000;
    }

    function getSelectedRoomName() {
      const opt = roomSelect.options[roomSelect.selectedIndex];
      return opt ? (opt.getAttribute('data-name') || opt.textContent.trim()) : '—';
    }

    function updateSummaryAndAvailability() {
      const rate = getSelectedRoomRate();
      const roomName = getSelectedRoomName();
      const checkIn = checkInInput.value;
      const durationKey = durationSelect.value;

      if (sumRoom) sumRoom.textContent = roomName;
      if (sumRate) sumRate.textContent = formatNaira(rate);

      const calc = calculateStay(checkIn, durationKey);
      if (!calc) {
        if (sumCheckIn) sumCheckIn.textContent = 'Select date';
        if (sumCheckOut) sumCheckOut.textContent = '—';
        if (sumDuration) sumDuration.textContent = DURATION_MAP[durationKey] ? DURATION_MAP[durationKey].label : '—';
        if (sumDays) sumDays.textContent = '—';
        if (sumTotal) sumTotal.textContent = formatNaira(0);
        if (transferExact) transferExact.textContent = formatNaira(0);
        return;
      }

      const total = calc.billableDays * rate;
      if (sumCheckIn) sumCheckIn.textContent = calc.checkIn;
      if (sumCheckOut) sumCheckOut.textContent = calc.checkOut;
      if (sumDuration) sumDuration.textContent = calc.durationLabel;
      if (sumDays) sumDays.textContent = calc.billableDays + (calc.billableDays === 1 ? ' day' : ' days');
      if (sumTotal) sumTotal.textContent = formatNaira(total);
      if (transferExact) transferExact.textContent = formatNaira(total);

      const checkOutPreview = document.getElementById('check_out_preview');
      if (checkOutPreview) checkOutPreview.value = calc.checkOut;

      checkLiveAvailability(roomSelect.value, checkIn, durationKey);
    }

    function checkLiveAvailability(roomId, checkIn, durationKey) {
      if (!availBanner || !roomId || !checkIn || !durationKey) return;
      const endpoint = form.getAttribute('data-availability-url') || 'api/check-availability.php';
      const token = ++availabilityToken;

      availBanner.className = 'alert alert--info';
      availBanner.textContent = 'Checking room availability for your selected dates...';
      availBanner.hidden = false;

      const params = new URLSearchParams({
        room_id: roomId,
        check_in: checkIn,
        duration_option: durationKey
      });

      fetch(endpoint + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          if (token !== availabilityToken) return;
          if (data.available) {
            availBanner.className = 'alert alert--success';
            availBanner.textContent = 'Room is available from ' + data.check_in + ' to ' + data.check_out + ' (' + data.billable_days + ' billable days).';
            if (submitBtn && !submitBtn.hasAttribute('data-bank-missing')) {
              submitBtn.disabled = false;
            }
          } else {
            availBanner.className = 'alert alert--error';
            availBanner.textContent = data.message || 'This room is not available for the selected dates. Please choose different dates or another room.';
            if (submitBtn) submitBtn.disabled = true;
          }
        })
        .catch(function () {
          if (token !== availabilityToken) return;
          availBanner.hidden = true;
        });
    }

    roomSelect.addEventListener('change', updateSummaryAndAvailability);
    checkInInput.addEventListener('change', updateSummaryAndAvailability);
    durationSelect.addEventListener('change', updateSummaryAndAvailability);

    if (receiptInput) {
      receiptInput.addEventListener('change', function () {
        const file = receiptInput.files && receiptInput.files[0];
        const errEl = document.getElementById('error-receipt');
        if (!file) {
          if (fileLabel) fileLabel.textContent = 'Accepted: JPG, JPEG, PNG, PDF (max 5MB)';
          return;
        }
        const ext = file.name.split('.').pop().toLowerCase();
        const allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        if (allowed.indexOf(ext) === -1) {
          if (errEl) errEl.textContent = 'Invalid format. Please upload JPG, JPEG, PNG, or PDF.';
          receiptInput.value = '';
          return;
        }
        if (file.size > 5 * 1024 * 1024) {
          if (errEl) errEl.textContent = 'File exceeds 5MB limit.';
          receiptInput.value = '';
          return;
        }
        if (errEl) errEl.textContent = '';
        if (fileLabel) fileLabel.textContent = 'Selected file: ' + file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
      });
    }

    form.addEventListener('submit', function (e) {
      let valid = true;
      const requiredFields = ['customer_name', 'email', 'phone', 'state', 'address', 'room_id', 'check_in', 'duration_option'];
      requiredFields.forEach(function (id) {
        const input = document.getElementById(id);
        const errEl = document.getElementById('error-' + id);
        if (!input) return;
        const val = input.value.trim();
        let msg = '';
        if (!val) {
          msg = 'This field is required.';
        } else if (id === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
          msg = 'Please enter a valid email address.';
        }
        if (msg) {
          valid = false;
          input.classList.add('is-invalid');
          if (errEl) errEl.textContent = msg;
        } else {
          input.classList.remove('is-invalid');
          if (errEl) errEl.textContent = '';
        }
      });

      if (receiptInput && (!receiptInput.files || receiptInput.files.length === 0)) {
        valid = false;
        const errEl = document.getElementById('error-receipt');
        if (errEl) errEl.textContent = 'Please upload your payment receipt before submitting.';
      }

      if (!valid) {
        e.preventDefault();
        if (window.ShagalinkuToast) {
          window.ShagalinkuToast('Please review the highlighted booking fields.', 'error');
        }
      } else if (submitBtn) {
        submitBtn.classList.add('is-loading');
      }
    });

    updateSummaryAndAvailability();
  }

  document.addEventListener('DOMContentLoaded', initBookingPage);
})();
