<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

require_once(__DIR__ . '/../quotation_handler.php');
require_once(__DIR__ . '/../db.php');

// Debug output
echo "<!-- Session: " . print_r($_SESSION, true) . " -->";
echo "<!-- GET: " . print_r($_GET, true) . " -->";

// Check if required parameters are passed via GET
$required_params = ['company_id', 'product_type', 'sub_type', 'client_id'];
foreach ($required_params as $param) {
  if (!isset($_GET[$param])) {
    die('<div class="alert alert-danger">Missing required parameter: ' . $param . '</div>');
  }
}

$company_id = (int)$_GET['company_id'];
$product_type = $_GET['product_type'];
$sub_type = $_GET['sub_type'] ?? '';
$client_id = isset($_GET['client_id']) ? (int)$_GET['client_id'] : 0;

// Set client ID in JavaScript scope
echo "<script>window.currentClientId = $client_id; window.currentCompanyId = $company_id;</script>";

// If no client is selected, redirect to quotations page for client selection
if ($client_id == 0) {
    echo '<div class="alert alert-warning mb-4">
        <h5><i class="fas fa-exclamation-triangle me-2"></i>Client Selection Required</h5>
        <p>Please select a client before using the calculator.</p>
        <div class="d-flex gap-2">
            <a href="index.php?page=quotation" class="btn btn-primary">
                <i class="fas fa-user me-1"></i>Select Client
            </a>
            <a href="index.php?page=new_calculation" class="btn btn-outline-primary">
                <i class="fas fa-calculator me-1"></i>New Calculation
            </a>
        </div>
    </div>';
    
    // Don't show the calculator interface if no client is selected
    echo '<script>document.addEventListener("DOMContentLoaded", function() {
        // Hide the calculator form
        const calculatorForm = document.querySelector(".calculator-form");
        if (calculatorForm) {
            calculatorForm.style.display = "none";
        }
    });</script>';
}

// Database connection
try {
  // Only verify client if one is selected
  if ($client_id > 0) {
    // Verify client belongs to selected company
    $stmt = $conn->prepare("SELECT id, name FROM clients WHERE id = ? AND company_id = ?");
    if (!$stmt) {
      throw new Exception("Prepare failed: " . $conn->error);
    }

    $stmt->bind_param("ii", $client_id, $company_id);
    if (!$stmt->execute()) {
      throw new Exception("Execute failed: " . $stmt->error);
    }

    $result = $stmt->get_result();
    $client = $result->fetch_assoc();
    $stmt->close();

    if (!$client) {
      throw new Exception("Client not found or doesn't belong to selected company");
    }
  } else {
    $client = ['name' => 'No client selected'];
  }

  // Fetch all prices
  $prices = ['materials' => [], 'hardware' => [], 'additional' => []];

  // Fetch material prices
  $stmt = $conn->prepare("SELECT name, price_per_foot FROM materials WHERE company_id = ?");
  if ($stmt) {
    $stmt->bind_param("i", $company_id);
    if ($stmt->execute()) {
      $result = $stmt->get_result();
      while ($row = $result->fetch_assoc()) {
        $prices['materials'][$row['name']] = $row['price_per_foot'];
        $prices['additional'][$row['name']] = $row['price_per_foot'];
      }
    }
    $stmt->close();
  }

  // Fetch hardware prices
  $stmt = $conn->prepare("SELECT name, price FROM hardware WHERE company_id = ?");
  if ($stmt) {
    $stmt->bind_param("i", $company_id);
    if ($stmt->execute()) {
      $result = $stmt->get_result();
      while ($row = $result->fetch_assoc()) {
        $prices['hardware'][$row['name']] = $row['price'];
      }
    }
    $stmt->close();
  }

  // Default glass price
  $glass_price_per_sqft = 200;
  $conn->close();
} catch (Exception $e) {
  die('<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Top Hung Window Calculator</title>
  <link rel="icon" type="image/x-icon" href="./logo/mod.jpg">
  <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
  <style>
    body {
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      min-height: 100vh;
      padding: 30px 0;
    }
    .calculator-container {
      background: white;
      /* You can increase or decrease the max-width below to control the form width */
      max-width: 1600px;
      margin: 20px auto;
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      overflow: hidden;
      transition: all 0.3s ease;
    }
    .calculator-container:hover {
      box-shadow: 0 15px 35px rgba(0,0,0,0.15);
      transform: translateY(-5px);
    }
    .calculator-header {
      background: linear-gradient(to right, #4b6cb7, #182848);
      color: white;
      padding: 20px;
      margin-bottom: 20px;
    }
    .form-control, .form-select {
      border-radius: 8px;
      padding: 8px 12px;
      border: 1px solid #ddd;
      font-size: 0.98rem;
      transition: all 0.3s;
    }
    .form-control:focus, .form-select:focus {
      border-color: #4b6cb7;
      box-shadow: 0 0 0 0.25rem rgba(75, 108, 183, 0.25);
    }
    .btn-calculate {
      background: linear-gradient(to right, #4b6cb7, #182848);
      border: none;
      padding: 8px 18px;
      font-weight: 600;
      font-size: 1rem;
      letter-spacing: 1px;
      color: #fff !important;
      border-radius: 8px;
      transition: all 0.3s;
      min-width: 120px;
      width: 100%;
    }
    .btn-calculate.pulse {
      animation: pulse 2s infinite;
    }
    .btn-calculate:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
      background: linear-gradient(to right, #182848, #4b6cb7);
      color: #fff !important;
    }
    .results-container {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 20px;
      margin-top: 20px;
      border-left: 5px solid #4b6cb7;
      width: 100%;
      overflow-x: auto;
    }
    .results-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 20px;
    }
    .result-card {
      background: white;
      border-radius: 8px;
      padding: 15px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .result-section {
      margin-bottom: 15px;
    }
    .section-title {
      color: #4b6cb7;
      border-bottom: 1px solid #4b6cb7;
      padding-bottom: 5px;
      margin-bottom: 10px;
      font-size: 16px;
    }
    .result-item {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
      font-size: 14px;
    }
    .result-label {
      font-weight: 600;
      color: #555;
    }
    .result-value {
      text-align: right;
    }
    .price-value {
      color: #28a745;
      font-weight: bold;
    }
    .result-total {
      background: #f0f7ff;
      padding: 10px;
      border-radius: 6px;
      margin-top: 15px;
    }
    .total-item {
      font-weight: bold;
    }
    .grand-total {
      font-size: 18px;
      color: #182848;
    }
    .sketch-container {
      margin-top: 30px;
      padding: 20px;
      background: #f8f9fa;
      border-radius: 10px;
      animation: fadeInUp 0.6s ease-out;
      position: relative;
      text-align: center;
    }
    .door-image, .window-image {
      max-width: 100%;
      height: auto;
      border: 1px solid #ddd;
      border-radius: 8px;
    }
    .dimension-label {
      position: absolute;
      font-weight: bold;
      color: #182848;
      background: rgba(255,255,255,0.8);
      padding: 2px 5px;
      border-radius: 3px;
    }
    .width-label {
      top: -12px;
      left: 50%;
      transform: translateX(-50%);
    }
    .height-label {
      right: 50px;
      top: 50%;
      transform: translateY(-50%) rotate(-90deg);
      transform-origin: right center;
    }
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeInUp {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .pulse {
      animation: pulse 2s infinite;
    }
    @keyframes pulse {
      0% { transform: scale(1); }
      50% { transform: scale(1.05); }
      100% { transform: scale(1); }
    }
    .no-length {
      color: #999;
    }
    .input-group-unit {
      width: 90px;
    }
    .quotation-buttons {
      margin-top: 20px;
      display: flex;
      gap: 10px;
      justify-content: center;
    }
    
    /* Multi-input styles */
    .calculation-input-set {
      border: 1px solid #e9ecef;
      border-radius: 10px;
      padding: 20px;
      background: #f8f9fa;
      transition: all 0.3s ease;
      position: relative;
    }
    
    .calculation-input-set:hover {
      border-color: #4b6cb7;
      box-shadow: 0 2px 8px rgba(75, 108, 183, 0.1);
    }
    
    .calculation-input-set:first-child {
      background: white;
      border-color: #4b6cb7;
    }
    
    .add-calculation, .remove-calculation {
      font-weight: 600;
      border-radius: 6px;
      transition: all 0.3s ease;
    }
    
    .add-calculation:hover {
      transform: translateY(-1px);
      box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    }
    
    .remove-calculation:hover {
      transform: translateY(-1px);
      box-shadow: 0 3px 10px rgba(220, 53, 69, 0.2);
    }
    
    .add-calculation:active, .remove-calculation:active, .btn-calculate:active {
      transform: translateY(0);
      box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    
    .calculation-counter {
      position: absolute;
      top: -10px;
      right: -10px;
      background: #4b6cb7;
      color: white;
      border-radius: 50%;
      width: 24px;
      height: 24px;
      display: flex;
          align-items: center;
      justify-content: center;
      font-size: 12px;
      font-weight: bold;
      }
    
    @media (max-width: 992px) {
      .results-grid {
          grid-template-columns: 1fr;
      }
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12">
        <div class="calculator-container animate__animated animate__fadeIn">
          <div class="calculator-header text-center">
            <h2 class="animate__animated animate__fadeInDown">Top Hung Window Calculator</h2>
            <p class="mb-0 animate__animated animate__fadeInUp animate__delay-1s">Calculate materials and costs for Top Hung Windows</p>
          </div>
          <div class="p-4">
            <form id="windowCalcForm" autocomplete="off">
              <div id="calculationInputs">
                <!-- First calculation input set -->
                <div class="calculation-input-set mb-4" data-set-id="1">
                  <div class="calculation-counter">1</div>
              <div class="row g-3 align-items-end">
                    <div class="col-md-3 mb-3">
                      <label class="form-label"><i class="fa-solid fa-arrows-left-right me-1"></i>Width</label>
                  <div class="input-group">
                        <input type="number" class="form-control width-input" placeholder="Enter width" step="0.01" min="0.01">
                        <select class="form-select input-group-unit width-unit">
                          
                      <option value="feet">feet</option>
                      <option value="mm">mm</option>
                      <option value="cm">cm</option>
                      <option value="inches">inches</option>
                    </select>
                  </div>
                </div>
                    <div class="col-md-3 mb-3">
                      <label class="form-label"><i class="fa-solid fa-arrows-up-down me-1"></i>Height</label>
                  <div class="input-group">
                        <input type="number" class="form-control height-input" placeholder="Enter height" step="0.01" min="0.01">
                        <select class="form-select input-group-unit height-unit">
                      <option value="feet">feet</option>
                      <option value="mm">mm</option>
                      <option value="cm">cm</option>
                      <option value="inches">inches</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-2 mb-3">
                      <label class="form-label"><i class="fa-solid fa-hashtag me-1"></i>Quantity</label>
                      <input type="number" class="form-control quantity-input" placeholder="Enter quantity" min="1" value="1">
                </div>
                    <div class="col-md-2 mb-3">
                      <button type="button" class="btn btn-danger btn-sm remove-calculation" style="display: none;">
                        <i class="fas fa-trash me-1"></i>Remove
                      </button>
                    </div>
                    <div class="col-md-2 mb-3">
                      <button type="button" class="btn btn-info btn-sm add-calculation">
                        <i class="fas fa-plus me-1"></i>Add New
                      </button>
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="row justify-content-center mt-4">
                <div class="col-md-6 d-grid">
                  <button type="button" id="calculateBtn" class="btn btn-calculate btn-lg">
                    <i class="fas fa-calculator me-2"></i>Calculate All
                  </button>
                </div>
              </div>
            </form>
            <div class="results-container mt-4" id="output" style="display: none;"></div>
            <div class="sketch-container" id="sketch" style="display: none;">
              <img src="Pages/image/tophung.png" alt="Top Hung Window diagram" class="window-image">
              <div class="dimension-label width-label" id="widthLabel"></div>
              <div class="dimension-label height-label" id="heightLabel"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    // Top Hung Window Calculator - Scoped to avoid conflicts
    (function() {
      'use strict';
      
      // Set client and company IDs from PHP
      window.currentClientId = <?php echo $client_id; ?>;
      window.currentCompanyId = <?php echo $company_id; ?>;
      
      // Database prices from PHP - using unique variable names
      const hungWindowPrices = <?php echo json_encode($prices); ?>;
      const hungWindowGlassPricePerSqft = <?php echo $glass_price_per_sqft; ?>;
      
      console.log('Top Hung Window Prices loaded:', hungWindowPrices);
      console.log('Top Hung Window Glass price per sqft:', hungWindowGlassPricePerSqft);
      
      // Initialize counters and guards (align with Full Door behavior)
      let calculationSetCounter = 2;
      let documentClickListenerBound = false;
    
    // Utility functions
    function convertToMM(value, unit) {
      switch(unit) {
        case 'mm': return value;
        case 'cm': return value * 10;
        case 'inches': return value * 25.4;
        case 'feet': return value * 304.8;
        default: return value;
      }
    }
    
    function convertToFeet(mm) {
      return mm / 304.8;
    }
    
    function formatCurrency(amount) {
      return 'Rs. ' + amount.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$&,');
    }
    
    function addCalculationSet() {
      console.log('=== ADD CALCULATION SET CALLED ===');
      
      try {
        const container = document.getElementById('calculationInputs');
        if (!container) {
          console.error('Calculation inputs container not found!');
          return;
        }
        
        const newSet = document.createElement('div');
        newSet.className = 'calculation-input-set mb-4';
        newSet.setAttribute('data-set-id', calculationSetCounter);
        
        newSet.innerHTML = `
          <div class="calculation-counter">${calculationSetCounter}</div>
          <div class="row g-3 align-items-end">
            <div class="col-md-3 mb-3">
              <label class="form-label"><i class="fa-solid fa-arrows-left-right me-1"></i>Width</label>
              <div class="input-group">
                <input type="number" class="form-control width-input" placeholder="Enter width" step="0.01" min="0.01">
                <select class="form-select input-group-unit width-unit">
                  <option value="feet">feet</option>
                  <option value="mm">mm</option>
                  <option value="cm">cm</option>
                  <option value="inches">inches</option>
                </select>
              </div>
            </div>
            <div class="col-md-3 mb-3">
              <label class="form-label"><i class="fa-solid fa-arrows-up-down me-1"></i>Height</label>
              <div class="input-group">
                <input type="number" class="form-control height-input" placeholder="Enter height" step="0.01" min="0.01">
                <select class="form-select input-group-unit height-unit">
                  <option value="feet">feet</option>
                  <option value="mm">mm</option>
                  <option value="cm">cm</option>
                  <option value="inches">inches</option>
                </select>
              </div>
            </div>
            <div class="col-md-2 mb-3">
              <label class="form-label"><i class="fa-solid fa-hashtag me-1"></i>Quantity</label>
              <input type="number" class="form-control quantity-input" placeholder="Enter quantity" min="1" value="1">
            </div>
            <div class="col-md-2 mb-3">
              <button type="button" class="btn btn-danger btn-sm remove-calculation">
                <i class="fas fa-trash me-1"></i>Remove
              </button>
            </div>
            <div class="col-md-2 mb-3">
              <button type="button" class="btn btn-info btn-sm add-calculation">
                <i class="fas fa-plus me-1"></i>Add New
              </button>
            </div>
          </div>
        `;
        
        container.appendChild(newSet);
        updateRemoveButtons();
        calculationSetCounter++;
        
        // Add visual feedback
        newSet.style.opacity = '0';
        newSet.style.transform = 'translateY(-10px)';
        setTimeout(() => {
          newSet.style.transition = 'all 0.3s ease';
          newSet.style.opacity = '1';
          newSet.style.transform = 'translateY(0)';
        }, 10);
        
        console.log('New calculation set added successfully');
      } catch (error) {
        console.error('Error adding calculation set:', error);
      }
    }

    function removeCalculationSet(setElement) {
      console.log('=== REMOVE CALCULATION SET CALLED ===');
      setElement.remove();
      updateRemoveButtons();
      updateCalculationCounters();
    }
    
    function updateRemoveButtons() {
      const sets = document.querySelectorAll('.calculation-input-set');
      sets.forEach((set, index) => {
        const removeBtn = set.querySelector('.remove-calculation');
        if (removeBtn) {
          removeBtn.style.display = index === 0 ? 'none' : 'block';
        }
      });
      updateCalculationCounters();
    }
    
    function updateCalculationCounters() {
      const sets = document.querySelectorAll('.calculation-input-set');
      sets.forEach((set, index) => {
        const counter = set.querySelector('.calculation-counter');
        if (counter) {
          counter.textContent = index + 1;
          set.setAttribute('data-set-id', index + 1);
        }
      });
      calculationSetCounter = sets.length + 1;
    }
    
    function getAllCalculationInputs() {
      const sets = document.querySelectorAll('.calculation-input-set');
      const inputs = [];
      
      console.log('Getting all calculation inputs from', sets.length, 'sets');
      
      sets.forEach((set, index) => {
        const widthInput = set.querySelector('.width-input');
        const heightInput = set.querySelector('.height-input');
        const quantityInput = set.querySelector('.quantity-input');
        const widthUnit = set.querySelector('.width-unit');
        const heightUnit = set.querySelector('.height-unit');
        
        console.log(`Set ${index + 1}:`, {
          width: widthInput?.value,
          height: heightInput?.value,
          quantity: quantityInput?.value,
          widthUnit: widthUnit?.value,
          heightUnit: heightUnit?.value
        });
        
        if (widthInput && heightInput && quantityInput && 
            widthInput.value && heightInput.value && quantityInput.value) {
          inputs.push({
            setId: index + 1,
            width: parseFloat(widthInput.value),
            height: parseFloat(heightInput.value),
            quantity: parseInt(quantityInput.value),
            widthUnit: widthUnit.value,
            heightUnit: heightUnit.value
          });
        }
      });
      
      console.log('Valid inputs found:', inputs.length);
      return inputs;
    }
    
    function showError(message) {
      const output = document.getElementById("output");
      output.innerHTML = `
        <div class="alert alert-danger" role="alert">
          <i class="fas fa-exclamation-circle me-2"></i>${message}
        </div>
      `;
      output.style.display = "block";
    }
    
    function createResultRow(label, value, amount, isTotal = false, extraClass = '') {
      const amountDisplay = amount ? `<span class="price-value ${extraClass}">${amount}</span>` : '';
      return `
        <div class="result-item ${isTotal ? 'total-item' : ''}">
          <span class="result-label">${label}</span>
          <span class="result-value">${value} ${amountDisplay}</span>
        </div>
      `;
    }

    // Main calculation function
    function calculate() {
      console.log('=== CALCULATE FUNCTION CALLED ===');
      
      const allInputs = getAllCalculationInputs();
      
      if (allInputs.length === 0) {
        return showError('Please enter at least one valid calculation');
      }
      
      console.log('Processing', allInputs.length, 'calculations');
      
      let allResults = '';
      let totalGrandTotal = 0;
      
      allInputs.forEach((input, index) => {
        console.log(`Processing calculation ${index + 1}:`, input);
        
        // Convert to MM first, then to feet for calculations
        const widthMM = convertToMM(input.width, input.widthUnit);
        const heightMM = convertToMM(input.height, input.heightUnit);
        const widthFt = convertToFeet(widthMM);
        const heightFt = convertToFeet(heightMM);
        
        console.log(`Converted dimensions: ${widthFt.toFixed(2)}ft x ${heightFt.toFixed(2)}ft`);
        
        // Top Hung Window specific calculations (original logic)
        const perimeter = (heightFt + widthFt) * 2;
        const area = heightFt * widthFt;
        const totalArea = area * input.quantity;

        // Top Hung Window material lengths
        const frameLength = perimeter * input.quantity;
        const sashLength = frameLength * 1.5; // Top Hung uses 1.5x (consistent with save calculation)
        const netSashLength = sashLength * 0.5;
        const beadingLength = sashLength;
        const interlockLength = frameLength * 0.5;

        // Material requirements (19ft lengths) - Top Hung specific
        const steel = ((frameLength + sashLength + netSashLength) * 19 / 8).toFixed(2);
        const netRubber = ((netSashLength * 19) / 80).toFixed(2);
        const net = (totalArea / 2).toFixed(2);
        const burshi = (heightFt * 7 * input.quantity).toFixed(2);

        // Calculate costs
        const calculateCost = (length, material) => length * (hungWindowPrices.materials[material] || 0);

        const frameCost = calculateCost(frameLength, 'Frame');
        const sashCost = calculateCost(sashLength, 'Sash');
        const netSashCost = calculateCost(netSashLength, 'Net Sash');
        const beadingCost = calculateCost(beadingLength, 'Beading');
        const interlockCost = calculateCost(interlockLength, 'Interlock');

        const steelCost = steel * (hungWindowPrices.additional['Steel'] || 0);
        const netCost = net * (hungWindowPrices.additional['Net'] || 0);
        const netRubberCost = netRubber * (hungWindowPrices.additional['Net Rubber'] || 0);
        const burshiCost = burshi * (hungWindowPrices.additional['Burshi'] || 0);

        // Glass calculation (Top Hung Window specific)
        const glassCost = totalArea * hungWindowGlassPricePerSqft;

        // Hardware calculations (Top Hung Window specific)
        const hardwareItems = {
          'Locks': input.quantity,
          'Dummy': input.quantity * 2,
          'Boofer': input.quantity * 2,
          'Stopper': input.quantity * 2,
          'Double Wheel': input.quantity * 2,
          'Net Wheel': input.quantity * 2
        };

        // Screws calculation based on window size (Top Hung specific)
        const windowSize = Math.min(heightFt, widthFt);
        let fittingScrew, selfScrew;
        
        if (windowSize <= 2) [fittingScrew, selfScrew] = [8, 25];
        else if (windowSize <= 3) [fittingScrew, selfScrew] = [10, 50];
        else if (windowSize <= 4) [fittingScrew, selfScrew] = [12, 75];
        else if (windowSize <= 5) [fittingScrew, selfScrew] = [16, 100];
        else [fittingScrew, selfScrew] = [20, 125];
        
        // Adjust for quantity
        fittingScrew *= input.quantity;
        selfScrew *= input.quantity;
        
        // Other hardware (Top Hung specific)
        const otherHardware = {
          'Sada Screw': 20 * input.quantity,
          'Fitting Screw': fittingScrew,
          'Self Screw': selfScrew,
          'Rawal Plug': fittingScrew,
          'Silicon White': input.quantity * 2,
          'Hole Caps': fittingScrew,
          'Water Caps': input.quantity * 2
        };

        // Calculate hardware costs
        let totalHardwareCost = 0;
        const hardwareCosts = {};

        [...Object.entries(hardwareItems), ...Object.entries(otherHardware)].forEach(([name, qty]) => {
          const cost = qty * (hungWindowPrices.hardware[name] || 0);
          hardwareCosts[name] = cost;
          totalHardwareCost += cost;
        });

        // Calculate totals (Top Hung Window specific)
        const totalMaterialCost = frameCost + sashCost + netSashCost + beadingCost + interlockCost + 
                                steelCost + netCost + netRubberCost + burshiCost;
        const grandTotal = totalMaterialCost + totalHardwareCost + glassCost;
        
        totalGrandTotal += grandTotal;
        
        // Generate result HTML for this calculation
        allResults += `
          <div class="calculation-result mb-4">
            <h5 class="mb-3"><i class="fas fa-window-maximize me-2"></i>Top Hung Window #${input.setId}</h5>
            <div class="results-grid">
              <!-- Basic Info Card -->
              <div class="result-card">
                <div class="result-section">
                  <h6 class="section-title">Window Details</h6>
                  ${createResultRow('Quantity', input.quantity, '')}
                  ${createResultRow('Height', `${input.height} ${input.heightUnit} (${heightFt.toFixed(2)} ft)`)}
                  ${createResultRow('Width', `${input.width} ${input.widthUnit} (${widthFt.toFixed(2)} ft)`)}
                  ${createResultRow('Total Area', `${totalArea.toFixed(2)} sft`)}
                </div>
              </div>
              
              <!-- Main Materials Card -->
              <div class="result-card">
                <div class="result-section">
                  <h6 class="section-title">Main Materials</h6>
                  ${createResultRow('Frame', (perimeter/19).toFixed(2) + ' lengths', formatCurrency(frameCost))}
                  ${createResultRow('Sash', (perimeter/19*1.2).toFixed(2) + ' lengths', formatCurrency(sashCost))}
                  ${createResultRow('Net Sash', (perimeter/19*0.6).toFixed(2) + ' lengths', formatCurrency(netSashCost))}
                  ${createResultRow('Beading', (perimeter/19*1.2).toFixed(2) + ' lengths', formatCurrency(beadingCost))}
                  ${createResultRow('Interlock', (perimeter/19*0.5).toFixed(2) + ' lengths', formatCurrency(interlockCost))}
                </div>
              </div>
              
              <!-- Material Requirements Card -->
              <div class="result-card">
                <div class="result-section">
                  <h6 class="section-title">Material Requirements</h6>
                  ${createResultRow('Steel', (steel / 19).toFixed(2) + ' lengths', formatCurrency(steelCost))}
                  ${createResultRow('Net', net + ' sft', formatCurrency(netCost))}
                  ${createResultRow('Net Rubber', netRubber, formatCurrency(netRubberCost))}
                  ${createResultRow('Burshi', burshi + ' ft', formatCurrency(burshiCost))}
                </div>
              </div>
              
              <!-- Hardware Card -->
              <div class="result-card">
                <div class="result-section">
                  <h6 class="section-title">Hardware Items</h6>
                  ${Object.entries(hardwareItems).map(([name, qty]) => 
                    createResultRow(name, qty + ' pcs', formatCurrency(hardwareCosts[name]))).join('')}
                  ${Object.entries(otherHardware).map(([name, qty]) => 
                    createResultRow(name, qty + (name === 'Self Screw' ? ' kg' : ' pcs'), formatCurrency(hardwareCosts[name]))).join('')}
                </div>
              </div>
              
              <!-- Glass Card -->
              <div class="result-card">
                <div class="result-section">
                  <h6 class="section-title">Glass</h6>
                  ${createResultRow('6mm Plain Glass', totalArea.toFixed(2) + ' sft', formatCurrency(glassCost))}
                </div>
              </div>
              
              <!-- Totals Card -->
              <div class="result-card">
                <div class="result-section">
                  <h6 class="section-title">Cost Summary</h6>
                  <div class="result-total">
                    ${createResultRow('Total Materials Cost', '', formatCurrency(totalMaterialCost), true)}
                    ${createResultRow('Total Hardware Cost', '', formatCurrency(totalHardwareCost), true)}
                    ${createResultRow('Glass Cost', '', formatCurrency(glassCost), true)}
                    ${createResultRow('Grand Total', '', formatCurrency(grandTotal), true, 'grand-total')}
                  </div>
                </div>
              </div>
            </div>
          </div>
        `;
      });
      
      // Create Add to Quotation button
      const addButton = document.createElement('button');
      addButton.className = 'btn btn-success btn-lg';
      addButton.innerHTML = `<i class="fas fa-plus me-2"></i>Add All to Quotation`;
      addButton.style.fontWeight = '600';
      addButton.style.padding = '12px 24px';

      let isAdding = false; // Prevent double-click

      addButton.addEventListener('click', function() {
        // Prevent double-click
        if (isAdding) {
          console.log('Already adding items, please wait...');
          return;
        }
        
        if (!window.currentClientId || !window.currentCompanyId) {
          alert('Please select a client and company first. Go to New Calculation page to select.');
          return;
        }
        
        isAdding = true;
        addButton.disabled = true;
        const originalHtml = addButton.innerHTML;
        addButton.innerHTML = `<i class="fas fa-spinner fa-spin me-2"></i>Adding...`;
        
        // Reset after 5 seconds as fallback
        const resetTimeout = setTimeout(() => {
          isAdding = false;
          addButton.disabled = false;
          addButton.innerHTML = originalHtml;
        }, 5000);
        
        // Add each calculation to quotation session (not database)
        let addPromises = [];
        allInputs.forEach((input, index) => {
          // Convert to MM first, then to feet for calculations
          const widthMM = convertToMM(input.width, input.widthUnit);
          const heightMM = convertToMM(input.height, input.heightUnit);
          const widthFt = convertToFeet(widthMM);
          const heightFt = convertToFeet(heightMM);
          
          // Top Hung Window specific calculations
          const perimeter = (heightFt + widthFt) * 2;
          const area = heightFt * widthFt;
          const totalArea = area * input.quantity;

          // Top Hung Window material lengths
          const frameLength = perimeter * input.quantity;
          const sashLength = frameLength * 1.5;
          const netSashLength = sashLength * 0.5;
          const beadingLength = sashLength;
          const interlockLength = frameLength * 0.5;

          // Material requirements (19ft lengths) - Top Hung Window specific
          const steel = ((frameLength + sashLength + netSashLength) * 19 / 8).toFixed(2);
          const netRubber = ((netSashLength * 19) / 80).toFixed(2);
          const net = (totalArea / 2).toFixed(2);
          const burshi = (heightFt * 7 * input.quantity).toFixed(2);

          // Calculate costs
          const calculateCost = (length, material) => length * (hungWindowPrices.materials[material] || 0);

          const frameCost = calculateCost(frameLength, 'Frame');
          const sashCost = calculateCost(sashLength, 'Sash');
          const netSashCost = calculateCost(netSashLength, 'Net Sash');
          const beadingCost = calculateCost(beadingLength, 'Beading');
          const interlockCost = calculateCost(interlockLength, 'Interlock');

          const steelCost = steel * (hungWindowPrices.additional['Steel'] || 0);
          const netCost = net * (hungWindowPrices.additional['Net'] || 0);
          const netRubberCost = netRubber * (hungWindowPrices.additional['Net Rubber'] || 0);
          const burshiCost = burshi * (hungWindowPrices.additional['Burshi'] || 0);

          // Glass calculation (Top Hung Window specific)
          const glassCost = totalArea * hungWindowGlassPricePerSqft;

          // Hardware calculations (Top Hung Window specific)
          const hardwareItems = {
            'Locks': input.quantity,
            'Dummy': input.quantity * 2,
            'Boofer': input.quantity * 2,
            'Stopper': input.quantity * 2,
            'Double Wheel': input.quantity * 2,
            'Net Wheel': input.quantity * 2
          };

          // Screws calculation based on window size (Top Hung Window specific)
          const windowSize = Math.min(heightFt, widthFt);
          let fittingScrew, selfScrew;
          
          if (windowSize <= 2) [fittingScrew, selfScrew] = [8, 25];
          else if (windowSize <= 3) [fittingScrew, selfScrew] = [10, 50];
          else if (windowSize <= 4) [fittingScrew, selfScrew] = [12, 75];
          else if (windowSize <= 5) [fittingScrew, selfScrew] = [16, 100];
          else [fittingScrew, selfScrew] = [20, 125];
          
          // Adjust for quantity
          fittingScrew *= input.quantity;
          selfScrew *= input.quantity;
          
          // Other hardware (Top Hung Window specific)
          const otherHardware = {
            'Sada Screw': 20 * input.quantity,
            'Fitting Screw': fittingScrew,
            'Self Screw': selfScrew,
            'Rawal Plug': fittingScrew,
            'Silicon White': input.quantity * 2,
            'Hole Caps': fittingScrew,
            'Water Caps': input.quantity * 2
          };

          // Calculate hardware costs
          let totalHardwareCost = 0;
          const hardwareCosts = {};

          [...Object.entries(hardwareItems), ...Object.entries(otherHardware)].forEach(([name, qty]) => {
            const cost = qty * (hungWindowPrices.hardware[name] || 0);
            hardwareCosts[name] = cost;
            totalHardwareCost += cost;
          });

          // Calculate totals (Top Hung Window specific)
          const totalMaterialCost = frameCost + sashCost + netSashCost + beadingCost + interlockCost + 
                                  steelCost + netCost + netRubberCost + burshiCost;
          const grandTotal = totalMaterialCost + totalHardwareCost + glassCost;
          
          // Prepare calculation data for quotation session
          // Round dimensions to 2 decimal places for consistency in duplicate detection
          const roundedWidth = Math.round(widthFt * 100) / 100;
          const roundedHeight = Math.round(heightFt * 100) / 100;
          
          const calculationData = {
            window_type: 'Top Hung',
            description: `Top Hung Window - ${roundedWidth.toFixed(2)}ft × ${roundedHeight.toFixed(2)}ft (Qty: ${input.quantity})`,
            amount: grandTotal,
            area: totalArea,
            rate: grandTotal / (totalArea || 1),
            quantity: input.quantity,
            width: roundedWidth,
            height: roundedHeight,
            client_id: window.currentClientId,
            company_id: window.currentCompanyId,
            unit: 'Sft',
            material_cost: totalMaterialCost,
            hardware_cost: totalHardwareCost,
            glass_cost: glassCost,
            total_cost: grandTotal,
            materials: {
              frame: { length: frameLength, cost: frameCost },
              sash: { length: sashLength, cost: sashCost },
              net_sash: { length: netSashLength, cost: netSashCost },
              beading: { length: beadingLength, cost: beadingCost },
              interlock: { length: interlockLength, cost: interlockCost },
              steel: { quantity: steel, cost: steelCost },
              net: { area: net, cost: netCost },
              net_rubber: { quantity: netRubber, cost: netRubberCost },
              burshi: { length: burshi, cost: burshiCost }
            },
            hardware: {
              items: {
                'Locks': input.quantity,
                'Dummy': input.quantity * 2,
                'Boofer': input.quantity * 2,
                'Stopper': input.quantity * 2,
                'Double Wheel': input.quantity * 2,
                'Net Wheel': input.quantity * 2,
                'Sada Screw': 20 * input.quantity,
                'Fitting Screw': fittingScrew,
                'Self Screw': selfScrew,
                'Rawal Plug': fittingScrew,
                'Silicon White': input.quantity * 2,
                'Hole Caps': fittingScrew,
                'Water Caps': input.quantity * 2
              },
              costs: hardwareCosts,
              total: totalHardwareCost
            },
            totals: {
              materials: totalMaterialCost,
              hardware: totalHardwareCost,
              glass: glassCost,
              grandTotal: grandTotal
            }
          };
          
          // Add to quotation session via new_calculation.php
          addPromises.push(
            fetch('new_calculation.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
              },
              body: new URLSearchParams({
                add_to_quotation: true,
                calculation_data: JSON.stringify(calculationData)
              })
            }).then(response => response.json())
          );
        });
        
        // Execute all add operations
        Promise.all(addPromises)
          .then(results => {
            // Clear reset timeout
            clearTimeout(resetTimeout);
            
            // Re-enable button
            isAdding = false;
            addButton.disabled = false;
            addButton.innerHTML = `<i class="fas fa-plus me-2"></i>Add All to Quotation`;
            
            const successCount = results.filter(r => r.success).length;
            const duplicateCount = results.filter(r => !r.success && (r.is_duplicate || (r.message && r.message.includes('already')))).length;
            const failedCount = results.length - successCount - duplicateCount;
            
            if (successCount === results.length) {
              alert(`All ${successCount} calculations added to quotation successfully!`);
              if (confirm('Calculations added to quotation! Go to quotation page to review and save?')) {
                window.location.href = 'index.php?page=quotation';
              }
            } else {
              let message = `Added ${successCount} out of ${results.length} calculations.`;
              if (duplicateCount > 0) {
                message += ` ${duplicateCount} item(s) were already in the quotation.`;
              }
              if (failedCount > 0) {
                message += ` ${failedCount} failed.`;
              }
              if (successCount > 0) {
                if (confirm(message + '\n\nGo to quotation page to review?')) {
                  window.location.href = 'index.php?page=quotation';
                }
              } else {
                alert(message);
              }
            }
          })
          .catch(error => {
            // Clear reset timeout
            clearTimeout(resetTimeout);
            
            // Re-enable button on error
            isAdding = false;
            addButton.disabled = false;
            addButton.innerHTML = `<i class="fas fa-plus me-2"></i>Add All to Quotation`;
            
            console.error('Add to quotation error:', error);
            alert('Error adding calculations to quotation: ' + error.message);
          });
      });

      // Display results
      const output = document.getElementById('output');
      output.innerHTML = allResults;
      output.style.display = "block";
      
      // Add button to output
      const buttonContainer = document.createElement('div');
      buttonContainer.className = 'quotation-buttons';
      buttonContainer.appendChild(addButton);
      output.appendChild(buttonContainer);

      // Show sketch
      document.getElementById('sketch').style.display = "block";

      // Scroll to results
      output.scrollIntoView({ behavior: 'smooth' });
    }

    // Event listener functions
    function initializeEventListeners() {
      console.log('=== INITIALIZING EVENT LISTENERS ===');
      
      // Clean up any existing listeners first
      if (window.calculatorButtonHandler) {
        document.removeEventListener('click', window.calculatorButtonHandler);
        delete window.calculatorButtonHandler;
      }
      
      // Debug: Check if elements exist
      const calculateBtn = document.getElementById('calculateBtn');
      const addButtons = document.querySelectorAll('.add-calculation');
      const removeButtons = document.querySelectorAll('.remove-calculation');
      
      console.log('Calculate button found:', calculateBtn);
      console.log('Add buttons found:', addButtons.length);
      console.log('Remove buttons found:', removeButtons.length);
      
      if (calculateBtn) {
        const newCalculateBtn = calculateBtn.cloneNode(true);
        calculateBtn.parentNode.replaceChild(newCalculateBtn, calculateBtn);
        
        newCalculateBtn.addEventListener('click', function(e) {
          console.log('=== CALCULATE BUTTON CLICKED ===');
          e.preventDefault();
          e.stopPropagation();
          
          // Add visual feedback
          this.style.transform = 'scale(0.95)';
          setTimeout(() => {
            this.style.transform = '';
          }, 150);
          
          calculate();
        });
        console.log('Calculate button event listener attached');
      } else {
        console.error('Calculate button not found!');
      }
      
      // Store handler in global scope for cleanup
      window.calculatorButtonHandler = handleButtonClicks;
      document.addEventListener('click', window.calculatorButtonHandler);
      console.log('Event delegation attached');
      
      updateRemoveButtons();
      console.log('=== EVENT LISTENERS INITIALIZED ===');
    }
    
    function handleButtonClicks(e) {
      try {
        // Only handle clicks within the current calculator container
        const calculatorContainer = document.querySelector('#calculatorDisplayArea .calculator-container, .calculator-container');
        if (!calculatorContainer || !calculatorContainer.contains(e.target)) {
          return;
        }
        
        // Prevent multiple handlers from firing
        if (e.calculatorHandled) {
          return;
        }
        e.calculatorHandled = true;
        
        console.log('Button click detected:', e.target);
        console.log('Target classes:', e.target.className);
        console.log('Closest add-calculation:', e.target.closest('.add-calculation'));
        console.log('Closest remove-calculation:', e.target.closest('.remove-calculation'));
        
        if (e.target.closest('.add-calculation')) {
          console.log('=== ADD BUTTON CLICKED ===');
          e.preventDefault();
          e.stopPropagation();
          e.stopImmediatePropagation();
          
          // Add visual feedback
          const button = e.target.closest('.add-calculation');
          button.style.transform = 'scale(0.95)';
          setTimeout(() => {
            button.style.transform = '';
          }, 150);
          
          addCalculationSet();
        }
        
        if (e.target.closest('.remove-calculation')) {
          console.log('=== REMOVE BUTTON CLICKED ===');
          e.preventDefault();
          e.stopPropagation();
          e.stopImmediatePropagation();
          
          // Add visual feedback
          const button = e.target.closest('.remove-calculation');
          button.style.transform = 'scale(0.95)';
          setTimeout(() => {
            button.style.transform = '';
          }, 150);
          
          const setElement = e.target.closest('.calculation-input-set');
          if (setElement) {
            removeCalculationSet(setElement);
          }
        }
      } catch (error) {
        console.error('Error in handleButtonClicks:', error);
      }
    }

      // Initialize with a small delay to ensure DOM is ready
      console.log('Top Hung Window Calculator script loaded, initializing...');
      
      // Initialize event listeners (match Full Door approach and avoid duplicates)
      if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeEventListeners);
      } else {
        initializeEventListeners();
      }
      setTimeout(initializeEventListeners, 100);
      
    })(); // End of IIFE
  </script>
</body>

</html>