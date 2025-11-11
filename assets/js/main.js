// Global variables
let currentPrice = 0;
let userBalanceBDT = 0;
let userBalanceNOVA = 0;
// Transfer/Sell Modal Functions
let currentTransferStep = 1;
let transferData = {};

function openTransferModal() {
    const modal = document.getElementById('transferModal');
    modal.style.display = 'block';
    resetTransferModal();
    updateAvailableBalance();
    updateFeeCalculation();
}

function closeTransferModal() {
    const modal = document.getElementById('transferModal');
    modal.style.display = 'none';
    resetTransferModal();
}

function resetTransferModal() {
    currentTransferStep = 1;
    transferData = {};
    showStep(1);
    document.getElementById('transferForm').reset();
    document.getElementById('feePaymentForm').reset();
    document.getElementById('recipientSection').style.display = 'none';
    document.getElementById('feeWarning').style.display = 'none';
}

function showStep(step) {
    // Hide all steps
    document.querySelectorAll('.transfer-step').forEach(stepEl => {
        stepEl.classList.remove('active');
    });
    
    // Show selected step
    document.getElementById(`transferStep${step}`).classList.add('active');
    currentTransferStep = step;
}

function toggleTransferType() {
    const transferType = document.querySelector('input[name="transfer_type"]:checked').value;
    const recipientSection = document.getElementById('recipientSection');
    
    if (transferType === 'transfer') {
        recipientSection.style.display = 'block';
    } else {
        recipientSection.style.display = 'none';
        document.getElementById('recipient_uid').value = '';
        document.getElementById('recipientInfo').innerHTML = '';
    }
    
    updateFeeCalculation();
}

// Update available NOVA balance
function updateAvailableBalance() {
    fetch('api/get_user.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const availableNova = data.portfolio.wallet.balance_nova;
                document.getElementById('availableNova').textContent = 
                    parseFloat(availableNova).toFixed(6) + ' NOVA';
                
                // Update max attribute
                document.getElementById('transfer_nova_amount').max = availableNova;
            }
        })
        .catch(error => console.error('Error fetching user data:', error));
}

// Calculate and update fee breakdown
function updateFeeCalculation() {
    const novaAmount = parseFloat(document.getElementById('transfer_nova_amount').value) || 0;
    const currentPrice = currentPrice || 1500; // Fallback price
    
    if (novaAmount > 0) {
        fetch('api/calculate_transfer_fee.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `nova_amount=${novaAmount}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateFeeDisplay(data);
            }
        })
        .catch(error => {
            console.error('Error calculating fee:', error);
            // Fallback calculation
            const currentValue = novaAmount * currentPrice;
            const investment = currentValue * 0.8; // Assume 20% profit for demo
            const profit = currentValue - investment;
            const platformFee = profit > 0 ? profit * 0.1 : 0;
                
            updateFeeDisplay({
                investment_value: investment,
                current_value: currentValue,
                profit: profit,
                platform_fee: platformFee
            });
        });
    }
}

function updateFeeDisplay(data) {
    document.getElementById('investmentValue').textContent = 
        '৳ ' + data.investment_value.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('currentValue').textContent = 
        '৳ ' + data.current_value.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('profitValue').textContent = 
        '৳ ' + data.profit.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('platformFee').textContent = 
        '৳ ' + data.platform_fee.toLocaleString('en-US', {minimumFractionDigits: 2});
    
    // Show/hide fee warning
    const feeWarning = document.getElementById('feeWarning');
    if (data.platform_fee > 0) {
        feeWarning.style.display = 'block';
    } else {
        feeWarning.style.display = 'none';
    }
}

// Validate recipient UID
function validateRecipient() {
    const recipientUid = document.getElementById('recipient_uid').value;
    const recipientInfo = document.getElementById('recipientInfo');
    
    if (recipientUid.length >= 3) {
        fetch('api/validate_recipient.php?uid=' + recipientUid)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    recipientInfo.innerHTML = 
                        `<span style="color: var(--success)">✓ Valid user: ${data.user.username}</span>`;
                } else {
                    recipientInfo.innerHTML = 
                        `<span style="color: var(--error)">✗ ${data.message}</span>`;
                }
            })
            .catch(error => {
                recipientInfo.innerHTML = 
                    `<span style="color: var(--error)">Error validating user</span>`;
            });
    } else {
        recipientInfo.innerHTML = '';
    }
}

// Show fee payment step
function showFeePaymentStep() {
    const novaAmount = parseFloat(document.getElementById('transfer_nova_amount').value) || 0;
    const transferType = document.querySelector('input[name="transfer_type"]:checked').value;
    const recipientUid = document.getElementById('recipient_uid').value;
    
    if (novaAmount < 0.1) {
        alert('Minimum transfer amount is 0.1 NOVA');
        return;
    }
    
    if (transferType === 'transfer' && !recipientUid) {
        alert('Please enter recipient UID for transfer');
        return;
    }
    
    // Get platform fee from display
    const platformFeeText = document.getElementById('platformFee').textContent;
    const platformFee = parseFloat(platformFeeText.replace(/[^\d.-]/g, ''));
    
    // Update summary
    document.getElementById('summaryNovaAmount').textContent = 
        novaAmount.toFixed(6) + ' NOVA';
    document.getElementById('summaryPlatformFee').textContent = 
        '৳ ' + platformFee.toLocaleString('en-US', {minimumFractionDigits: 2});
    document.getElementById('summaryTransferType').textContent = 
        transferType === 'transfer' ? 'Transfer to User' : 'Sell to Platform';
    
    // Set hidden values
    document.getElementById('fee_nova_amount').value = novaAmount;
    document.getElementById('fee_recipient_uid').value = recipientUid;
    document.getElementById('fee_transfer_type').value = transferType;
    document.getElementById('fee_platform_fee').value = platformFee;
    document.getElementById('fee_amount').value = platformFee > 100 ? platformFee : 100;
    
    // Generate reference number
    const refNumber = 'NOVA' + Date.now().toString().slice(-8);
    document.getElementById('bKashRef').textContent = refNumber;
    document.getElementById('NagadRef').textContent = refNumber;
    document.getElementById('BinanceRef').textContent = refNumber;
    document.getElementById('BankRef').textContent = refNumber;
    
    showStep(2);
}

function backToStep1() {
    showStep(1);
}

// Handle fee payment form submission
document.getElementById('feePaymentForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    fetch('process_transfer_request.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Update confirmation details
            document.getElementById('confirmationRequestId').textContent = data.request_id;
            document.getElementById('confirmationNovaAmount').textContent = 
                data.nova_amount + ' NOVA';
            document.getElementById('confirmationPlatformFee').textContent = 
                '৳ ' + parseFloat(data.platform_fee).toLocaleString('en-US', {minimumFractionDigits: 2});
            
            showStep(3);
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Network error: ' + error.message);
    });
});

// Event listeners for transfer modal
document.addEventListener('DOMContentLoaded', function() {
    // NOVA amount input
    const novaInput = document.getElementById('transfer_nova_amount');
    if (novaInput) {
        novaInput.addEventListener('input', updateFeeCalculation);
    }
    
    // Recipient UID input
    const recipientInput = document.getElementById('recipient_uid');
    if (recipientInput) {
        recipientInput.addEventListener('input', validateRecipient);
    }
    
    // Payment method change
    const paymentMethod = document.getElementById('fee_payment_method');
    if (paymentMethod) {
        paymentMethod.addEventListener('change', function() {
            const method = this.value;
            // Hide all instructions
            document.querySelectorAll('.method-instruction').forEach(instruction => {
                instruction.style.display = 'none';
            });
            // Show selected method instruction
            if (method) {
                document.getElementById('fee_' + method + '_instruction').style.display = 'block';
            }
        });
    }
});

// Update the existing openTradeModal function to handle transfers
function openTradeModal(action) {
    if (action === 'sell' || action === 'transfer') {
        openTransferModal();
    } else {
        // Existing buy modal code
        const modal = document.getElementById('tradeModal');
        const modalTitle = document.getElementById('modalTitle');
        const tradeAction = document.getElementById('tradeAction');
        const tradeSubmit = document.getElementById('tradeSubmit');
        
        if (action === 'buy') {
            modalTitle.textContent = 'Buy NOVA';
            tradeAction.value = 'buy';
            tradeSubmit.textContent = '🛒 Buy NOVA';
            tradeSubmit.className = 'btn btn-buy glow-button';
        }
        
        modal.style.display = 'block';
        updateCurrentPriceDisplay();
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeModals();
    initializeRealTimeUpdates();
    initializeTradeCalculator();
});

// Modal functionality
function initializeModals() {
    const modal = document.getElementById('tradeModal');
    const sellRequestModal = document.getElementById('sellRequestModal');
    
    if (modal) {
        const closeBtn = modal.querySelector('.close');
        closeBtn.onclick = () => modal.style.display = 'none';
        
        window.onclick = (event) => {
            if (event.target === modal) modal.style.display = 'none';
            if (event.target === sellRequestModal) sellRequestModal.style.display = 'none';
        };
    }
    
    if (sellRequestModal) {
        const closeBtn = sellRequestModal.querySelector('.close');
        closeBtn.onclick = () => sellRequestModal.style.display = 'none';
    }
}

// Trade modal functions
function openTradeModal(action) {
    const modal = document.getElementById('tradeModal');
    const modalTitle = document.getElementById('modalTitle');
    const tradeAction = document.getElementById('tradeAction');
    const tradeSubmit = document.getElementById('tradeSubmit');
    
    if (action === 'buy') {
        modalTitle.textContent = 'Buy NOVA';
        tradeAction.value = 'buy';
        tradeSubmit.textContent = '🛒 Buy NOVA';
        tradeSubmit.className = 'btn btn-buy glow-button';
    } else {
        modalTitle.textContent = 'Sell NOVA';
        tradeAction.value = 'sell';
        tradeSubmit.textContent = '💰 Sell NOVA';
        tradeSubmit.className = 'btn btn-sell glow-button';
    }
    
    modal.style.display = 'block';
    updateCurrentPriceDisplay();
}

// Real-time price updates
function initializeRealTimeUpdates() {
    // Update every 3 seconds
    setInterval(fetchMarketData, 3000);
    fetchMarketData();
}

function fetchMarketData() {
    fetch('api/get_market.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                currentPrice = parseFloat(data.market.current_price);
                if (data.user) {
                    userBalanceBDT = parseFloat(data.user.balance_bdt);
                    userBalanceNOVA = parseFloat(data.user.balance_nova);
                }
                updateUIWithMarketData(data);
            }
        })
        .catch(error => console.error('Error fetching market data:', error));
}

function updateUIWithMarketData(data) {
    // Update price displays
    const priceDisplays = document.querySelectorAll('.price-display, .current-price .price');
    priceDisplays.forEach(display => {
        display.textContent = '৳ ' + currentPrice.toLocaleString('en-US', {minimumFractionDigits: 2});
    });
    
    // Update current price in modals
    updateCurrentPriceDisplay();
}

function updateCurrentPriceDisplay() {
    const currentPriceDisplay = document.getElementById('currentPriceDisplay');
    if (currentPriceDisplay) {
        currentPriceDisplay.textContent = '৳ ' + currentPrice.toLocaleString('en-US', {minimumFractionDigits: 2});
    }
}

// Trade calculator
function initializeTradeCalculator() {
    const amountInput = document.getElementById('amount');
    const novaAmountInput = document.getElementById('nova_amount');
    
    if (amountInput && novaAmountInput) {
        amountInput.addEventListener('input', function() {
            const amount = parseFloat(this.value) || 0;
            const novaAmount = amount / currentPrice;
            novaAmountInput.value = novaAmount.toFixed(6);
        });
        
        novaAmountInput.addEventListener('input', function() {
            const novaAmount = parseFloat(this.value) || 0;
            const amount = novaAmount * currentPrice;
            amountInput.value = amount.toFixed(2);
        });
    }
}

// Form submission handlers
document.addEventListener('DOMContentLoaded', function() {
    const tradeForm = document.getElementById('tradeForm');
    if (tradeForm) {
        tradeForm.addEventListener('submit', handleTradeSubmit);
    }
});

function handleTradeSubmit(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const action = formData.get('action');
    
    // Validate inputs
    const amount = parseFloat(formData.get('amount'));
    const novaAmount = parseFloat(formData.get('nova_amount'));
    
    if (action === 'buy' && amount > userBalanceBDT) {
        alert('Error: Insufficient BDT balance');
        return;
    }
    
    if (action === 'sell' && novaAmount > userBalanceNOVA) {
        alert('Error: Insufficient NOVA balance');
        return;
    }
    
    if (amount <= 0 || novaAmount <= 0) {
        alert('Error: Invalid amount');
        return;
    }
    
    // Submit trade
    fetch('process_transaction.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Success: ' + data.message);
            document.getElementById('tradeModal').style.display = 'none';
            event.target.reset();
            // Refresh data
            fetchMarketData();
            if (typeof updatePortfolioData === 'function') updatePortfolioData();
            if (typeof updateWalletBalances === 'function') updateWalletBalances();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        alert('Network error: ' + error.message);
    });
}

// Utility functions
function formatCurrency(amount) {
    return '৳ ' + parseFloat(amount).toLocaleString('en-US', {minimumFractionDigits: 2});
}

function formatNova(amount) {
    return parseFloat(amount).toFixed(6) + ' NOVA';
}

// Error handling
window.addEventListener('error', function(e) {
    console.error('Global error:', e.error);
});

// Export functions for global use
window.openTradeModal = openTradeModal;
window.formatCurrency = formatCurrency;
window.formatNova = formatNova;