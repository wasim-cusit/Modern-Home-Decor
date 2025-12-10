/**
 * Calculator Helper Functions
 * This file provides common functions for all calculator pages to add calculations to quotation
 */

/**
 * Add calculation to quotation session (not database)
 * This should be called when "Add to Quotation" button is clicked
 */
function addCalculationToQuotationSession(calculationData) {
    // Check if client is selected
    if (!window.currentClientId || !window.currentCompanyId) {
        alert('Please select a client and company first. Go to New Calculation page to select.');
        return false;
    }

    // Prepare data for session
    const dataToSend = {
        add_to_quotation: true,
        calculation_data: JSON.stringify(calculationData)
    };

    // Send to new_calculation.php to add to session
    return fetch('new_calculation.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams(dataToSend)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success message
            showCalculatorToast('Added to quotation!', 'success');
            
            // If we're in the new_calculation.php page, update the UI
            if (typeof updateQuotationUI === 'function') {
                updateQuotationUI(data);
            } else {
                // Otherwise, show a message and option to go to quotation
                if (confirm('Calculation added to quotation! Go to quotation page?')) {
                    window.location.href = 'index.php?page=quotation';
                }
            }
            return true;
        } else {
            showCalculatorToast(data.message || 'Error adding to quotation', 'error');
            return false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showCalculatorToast('Error adding to quotation: ' + error.message, 'error');
        return false;
    });
}

/**
 * Show toast notification
 */
function showCalculatorToast(message, type = 'success') {
    // Remove existing toasts
    const existingToasts = document.querySelectorAll('.calculator-toast');
    existingToasts.forEach(toast => toast.remove());

    // Create toast element
    const toast = document.createElement('div');
    toast.className = `calculator-toast calculator-toast-${type}`;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 15px 20px;
        background: ${type === 'success' ? '#28a745' : '#dc3545'};
        color: white;
        border-radius: 5px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        z-index: 10000;
        animation: slideIn 0.3s ease;
    `;
    toast.textContent = message;
    
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

/**
 * Get calculation data from calculator form
 * This extracts all the calculation data from the displayed results
 */
function getCalculationDataFromResults() {
    // This function should be overridden by each calculator
    // to extract their specific calculation data
    return null;
}

/**
 * Format calculation data for quotation
 */
function formatCalculationForQuotation(windowType, dimensions, costs, materials, hardware) {
    return {
        window_type: windowType,
        description: `${windowType} - ${dimensions.width}ft × ${dimensions.height}ft (Qty: ${dimensions.quantity})`,
        amount: costs.total,
        area: dimensions.totalArea,
        rate: costs.total / (dimensions.totalArea || 1),
        quantity: dimensions.quantity,
        width: dimensions.width,
        height: dimensions.height,
        client_id: window.currentClientId,
        company_id: window.currentCompanyId,
        material_cost: costs.material,
        hardware_cost: costs.hardware,
        glass_cost: costs.glass,
        total_cost: costs.total,
        calculation_html: '', // Can be populated with HTML if needed
        materials: materials || {},
        hardware: hardware || {}
    };
}

// Add CSS for toast animations
if (!document.getElementById('calculator-toast-styles')) {
    const style = document.createElement('style');
    style.id = 'calculator-toast-styles';
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
}
