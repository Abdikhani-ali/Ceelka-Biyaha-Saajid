// assets/js/main.js

document.addEventListener('DOMContentLoaded', function() {
    // Sidebar Toggle
    const toggleBtn = document.getElementById('sidebarCollapse');
    const sidebar = document.getElementById('sidebar');
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('active');
        });
    }

    // Dynamic Invoice Billing Calculation
    const currentReadingInput = document.getElementById('current_reading');
    const prevReadingInput = document.getElementById('previous_reading');
    const unitPriceInput = document.getElementById('unit_price');
    const prevBalanceInput = document.getElementById('previous_balance');
    
    const consumptionInput = document.getElementById('consumption');
    const currentBillInput = document.getElementById('current_amount');
    const totalAmountInput = document.getElementById('total_amount');

    function calculateInvoice() {
        if (!currentReadingInput || !prevReadingInput) return;

        const currentReading = parseFloat(currentReadingInput.value) || 0;
        const prevReading = parseFloat(prevReadingInput.value) || 0;
        const unitPrice = parseFloat(unitPriceInput.value) || 0;
        const prevBalance = parseFloat(prevBalanceInput.value) || 0;

        if (currentReading < prevReading) {
            currentReadingInput.classList.add('is-invalid');
            if (consumptionInput) consumptionInput.value = 'Invalid';
            if (currentBillInput) currentBillInput.value = 'Invalid';
            if (totalAmountInput) totalAmountInput.value = 'Invalid';
            return;
        } else {
            currentReadingInput.classList.remove('is-invalid');
        }

        const consumption = currentReading - prevReading;
        const currentBill = consumption * unitPrice;
        const totalDue = currentBill + prevBalance;

        if (consumptionInput) consumptionInput.value = consumption.toFixed(2);
        if (currentBillInput) currentBillInput.value = currentBill.toFixed(2);
        if (totalAmountInput) totalAmountInput.value = totalDue.toFixed(2);
    }

    if (currentReadingInput) {
        currentReadingInput.addEventListener('input', calculateInvoice);
    }

    // Dynamic Payment Balance Logic
    const paymentAmountInput = document.getElementById('amount_paid');
    const totalAmountDueInput = document.getElementById('total_amount_due');
    const remainingBalanceInput = document.getElementById('remaining_balance');
    const paymentStatusBadge = document.getElementById('payment_status_badge');

    function calculatePayment() {
        if (!paymentAmountInput || !totalAmountDueInput) return;

        const totalDue = parseFloat(totalAmountDueInput.value) || 0;
        const amountPaid = parseFloat(paymentAmountInput.value) || 0;

        const remaining = totalDue - amountPaid;
        if (remainingBalanceInput) {
            remainingBalanceInput.value = remaining.toFixed(2);
        }

        if (paymentStatusBadge) {
            if (amountPaid >= totalDue) {
                paymentStatusBadge.className = 'badge bg-success';
                paymentStatusBadge.textContent = 'Paid';
            } else if (amountPaid > 0) {
                paymentStatusBadge.className = 'badge bg-warning';
                paymentStatusBadge.textContent = 'Partial';
            } else {
                paymentStatusBadge.className = 'badge bg-danger';
                paymentStatusBadge.textContent = 'Pending';
            }
        }
    }

    if (paymentAmountInput) {
        paymentAmountInput.addEventListener('input', calculatePayment);
    }
});

// PDF Generation using html2pdf.js
function downloadPDF(elementId, filename) {
    const element = document.getElementById(elementId);
    if (!element) {
        alert('Element not found for PDF export.');
        return;
    }
    
    // Configure PDF options
    const opt = {
        margin:       [10, 10, 10, 10],
        filename:     filename + '.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };

    // Use html2pdf (loaded via CDN in footer)
    if (typeof html2pdf !== 'undefined') {
        html2pdf().set(opt).from(element).save();
    } else {
        // Fallback to simple browser printing if script isn't loaded
        alert('PDF utility is loading or offline. Triggering print dialog instead.');
        window.print();
    }
}

// Print specific element
function printElement(elementId) {
    const printContent = document.getElementById(elementId);
    if (!printContent) return;
    
    const originalContent = document.body.innerHTML;
    
    // Temporarily replace page content for clean print
    document.body.innerHTML = `
        <div style="padding: 20px;">
            ${printContent.innerHTML}
        </div>
    `;
    
    window.print();
    
    // Restore original content
    document.body.innerHTML = originalContent;
    // Reload is required to restore event listeners after overwriting innerHTML
    window.location.reload();
}
