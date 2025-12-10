// add_quotation.js
export function handleAddToQuotation(fetchDataCallback, windowType) {
    const addBtn = document.getElementById('addToQuotationBtn');
    if (!addBtn || typeof fetchDataCallback !== 'function') return;

    addBtn.addEventListener('click', () => {
        const data = fetchDataCallback(); // From calculator-specific logic
        const { client_id, company_id, fullData, totalCost, area } = data;

        if (!client_id) {
            alert('Please select a client first');
            return;
        }

        // Save each calculation directly to the database
        let savePromises = [];
        fullData.forEach((calc, index) => {
            const saveFormData = new FormData();
            saveFormData.append('action', 'save_calculation');
            saveFormData.append('client_id', client_id);
            saveFormData.append('company_id', company_id);
            saveFormData.append('window_type', windowType);
            saveFormData.append('height', calc.height);
            saveFormData.append('width', calc.width);
            saveFormData.append('quantity', calc.quantity);
            saveFormData.append('total_area', calc.totalArea);
            saveFormData.append('material_cost', calc.materialCost);
            saveFormData.append('hardware_cost', calc.hardwareCost);
            saveFormData.append('glass_cost', calc.glassCost);
            saveFormData.append('total_cost', calc.totalCost);
            
            // Add all the detailed fields
            Object.keys(calc).forEach(key => {
                if (key !== 'height' && key !== 'width' && key !== 'quantity' && 
                    key !== 'totalArea' && key !== 'materialCost' && key !== 'hardwareCost' && 
                    key !== 'glassCost' && key !== 'totalCost' && key !== 'setId') {
                    saveFormData.append(key, calc[key]);
                }
            });
            
            savePromises.push(
                fetch('save_window_calculation.php', {
                    method: 'POST',
                    body: saveFormData
                }).then(response => response.json())
            );
        });
        
        // Execute all save operations
        Promise.all(savePromises)
          .then(results => {
            const successCount = results.filter(r => r.success).length;
            if (successCount === results.length) {
              alert(`All ${successCount} calculations saved successfully!`);
              // Show quotation numbers if available
              const quotationNumbers = results.map(r => r.quotation_number).filter(n => n);
              if (quotationNumbers.length > 0) {
                alert(`Quotation Numbers: ${quotationNumbers.join(', ')}`);
              }
              // Reload page to show updated data
              setTimeout(() => {
                window.location.reload();
              }, 1500);
            } else {
              alert(`Saved ${successCount} out of ${results.length} calculations`);
            }
          })
          .catch(error => {
            console.error('Save error:', error);
            alert('Error saving calculations: ' + error.message);
          });
    });
}
