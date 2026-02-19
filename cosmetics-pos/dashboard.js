// Update date and time
function updateDateTime() {
    const now = new Date();
    const dateElement = document.getElementById('current-date');
    const timeElement = document.getElementById('current-time');
    
    if (dateElement) {
        dateElement.textContent = now.toLocaleDateString('en-US', {
            month: 'short', day: 'numeric', year: 'numeric'
        });
    }
    if (timeElement) {
        timeElement.textContent = now.toLocaleTimeString('en-US', {
            hour: '2-digit', minute: '2-digit', hour12: false
        });
    }
}
updateDateTime();
setInterval(updateDateTime, 1000);

// Search form with debounce
const searchInput = document.querySelector('.search-input');
if (searchInput) {
    let timeout;
    searchInput.addEventListener('input', function() {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
            const urlParams = new URLSearchParams(window.location.search);
            const category = urlParams.get('category') || 'all';
            window.location.href = `?search=${encodeURIComponent(this.value)}&category=${category}`;
        }, 800);
    });
}

// Add to cart with AJAX
document.querySelectorAll('.product-card').forEach(card => {
    card.addEventListener('click', function(e) {
        e.preventDefault();
        const productId = this.dataset.id;
        
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('add_to_cart', '1');
        formData.append('ajax', '1');
        
        fetch('dashboard.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartUI(data.cart, data.totals);
                
                this.classList.add('selected');
                const existingBadge = this.querySelector('.cart-badge');
                if (existingBadge) {
                    existingBadge.remove();
                }
                const badge = document.createElement('div');
                badge.className = 'cart-badge';
                badge.style.cssText = 'margin-top: 8px; color: #667eea; font-size: 12px;';
                badge.textContent = `${data.quantity} in cart`;
                this.appendChild(badge);
            } else if (data.error) {
                showMessage(data.error, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    });
});

// Update quantity with AJAX
function updateQuantity(productId, change) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('change', change);
    formData.append('update_quantity', '1');
    formData.append('ajax', '1');
    
    fetch('dashboard.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartUI(data.cart, data.totals);
        }
    });
}

// Update cart UI
function updateCartUI(cart, totals) {
    const cartItems = document.querySelector('.cart-items');
    const checkoutBtn = document.getElementById('checkout-btn');
    const cartHeader = document.querySelector('.cart-header');
    
    // Update cart header with Add Discount button
    if (cart.length > 0) {
        cartHeader.innerHTML = `
            <h2>Current Sale</h2>
            <button class="btn btn-warning btn-small" onclick="openOverallDiscountModal()">
                <i class="fas fa-tag"></i> Add Discount
            </button>
        `;
    } else {
        cartHeader.innerHTML = `<h2>Current Sale</h2>`;
    }
    
    if (cart.length === 0) {
        cartItems.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-shopping-cart" style="font-size: 32px; margin-bottom: 12px;"></i>
                <p>No products added yet</p>
                <p style="font-size: 12px;">Click on products to add them</p>
            </div>
        `;
        checkoutBtn.disabled = true;
    } else {
        let html = '';
        cart.forEach((item, index) => {
            const itemSubtotal = item.price * item.quantity;
            const itemFinal = itemSubtotal - item.discount_amount;
            
            html += `
                <div class="cart-item">
                    <div class="cart-item-row">
                        <div class="cart-item-info">
                            <div class="cart-item-name">${escapeHtml(item.name)}</div>
                            <div class="cart-item-brand">${escapeHtml(item.brand)}</div>
                        </div>
                        <div class="cart-item-quantity">
                            <button type="button" class="quantity-btn" onclick="updateQuantity(${item.id}, -1)">-</button>
                            <span>${item.quantity}</span>
                            <button type="button" class="quantity-btn" onclick="updateQuantity(${item.id}, 1)">+</button>
                        </div>
                        <div class="cart-item-price">Rs.${itemFinal.toFixed(2)}</div>
                    </div>
            `;
            
            if (item.discount_amount > 0) {
                html += `
                    <div class="item-discount-info">
                        <i class="fas fa-tag"></i> 
                        ${item.discount_percent}% (Rs.${item.discount_amount.toFixed(2)})
                    </div>
                `;
            }
            
            html += `
                    <button class="discount-btn" onclick="openItemDiscountModal(${index}, ${item.id}, '${escapeHtml(item.name).replace(/'/g, "\\'")}', ${itemSubtotal}, ${item.discount_percent}, ${item.discount_amount})">
                        <i class="fas fa-tag"></i> Apply Discount
                    </button>
                </div>
            `;
        });
        
        cartItems.innerHTML = html;
        checkoutBtn.disabled = false;
    }
    
    // Update summary
    document.querySelector('.cart-summary').innerHTML = `
        <div class="summary-row">
            <span>Subtotal:</span>
            <span>Rs.${totals.subtotal.toFixed(2)}</span>
        </div>
        ${totals.item_discount > 0 ? `
        <div class="summary-row summary-discount">
            <span>Item Discounts:</span>
            <span>-Rs.${totals.item_discount.toFixed(2)}</span>
        </div>
        ` : ''}
        ${totals.overall_discount > 0 ? `
        <div class="summary-row summary-discount">
            <span>Overall Discount:</span>
            <span>-Rs.${totals.overall_discount.toFixed(2)}</span>
        </div>
        ` : ''}
        <div class="summary-row">
            <span>Tax (8%):</span>
            <span>Rs.${totals.tax.toFixed(2)}</span>
        </div>
        <div class="summary-row total" id="total">
            <span>Total:</span>
            <span>Rs.${totals.total.toFixed(2)}</span>
        </div>
        <div class="cart-actions">
            <form method="POST" style="flex: 1;">
                <button type="submit" name="clear_cart" class="btn btn-danger" style="width: 100%;"
                        onclick="return confirm('Clear all items from cart?')">
                    <i class="fas fa-trash"></i> Clear
                </button>
            </form>
            <button class="btn btn-success" style="flex: 1;" id="checkout-btn" ${cart.length === 0 ? 'disabled' : ''}>
                <i class="fas fa-cash-register"></i> Checkout
            </button>
        </div>
    `;
    
    // Reattach checkout event
    const newCheckoutBtn = document.getElementById('checkout-btn');
    if (newCheckoutBtn) {
        newCheckoutBtn.addEventListener('click', function() {
            if (!this.disabled) {
                document.getElementById('payment-modal').style.display = 'flex';
                const cashInput = document.getElementById('cash-received');
                if (cashInput) cashInput.value = '';
                updateChange();
            }
        });
    }
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showMessage(message, type) {
    const existingMsg = document.querySelector('.message');
    if (existingMsg) existingMsg.remove();
    
    const msg = document.createElement('div');
    msg.className = `message ${type}`;
    msg.textContent = message;
    
    const productsSection = document.querySelector('.products-section');
    const searchBar = productsSection.querySelector('.search-bar');
    searchBar.after(msg);
    
    setTimeout(() => msg.remove(), 3000);
}

// Item discount modal
let currentItemIndex = -1;
let currentItemId = -1;

function openItemDiscountModal(index, productId, itemName, itemSubtotal, currentDiscountPercent = 0, currentDiscountAmount = 0) {
    currentItemIndex = index;
    currentItemId = productId;
    
    document.getElementById('discount-product-id').value = productId;
    document.getElementById('discount-item-info').innerHTML = 
        `<strong>${itemName}</strong><br>Amount: Rs.${itemSubtotal.toFixed(2)}`;
    
    // Hide error message
    document.getElementById('item-discount-error').style.display = 'none';
    
    // Set current discount values
    const discountValueInput = document.querySelector('#item-discount-form input[name="discount_value"]');
    const percentRadio = document.querySelector('#item-discount-form input[value="percent"]');
    const amountRadio = document.querySelector('#item-discount-form input[value="amount"]');
    
    if (currentDiscountPercent > 0) {
        percentRadio.checked = true;
        discountValueInput.value = currentDiscountPercent;
    } else if (currentDiscountAmount > 0) {
        amountRadio.checked = true;
        discountValueInput.value = currentDiscountAmount;
    } else {
        percentRadio.checked = true;
        discountValueInput.value = '';
    }
    
    document.getElementById('item-discount-modal').style.display = 'flex';
}

function closeItemDiscountModal() {
    document.getElementById('item-discount-modal').style.display = 'none';
    document.getElementById('item-discount-error').style.display = 'none';
}

// Overall discount modal
function openOverallDiscountModal() {
    const modal = document.getElementById('overall-discount-modal');
    const discountValueInput = document.querySelector('#overall-discount-form input[name="overall_discount_value"]');
    const percentRadio = document.querySelector('#overall-discount-form input[value="percent"]');
    const amountRadio = document.querySelector('#overall-discount-form input[value="amount"]');
    
    // Hide error message
    document.getElementById('overall-discount-error').style.display = 'none';
    
    // Reset or set current values
    percentRadio.checked = true;
    discountValueInput.value = '';
    
    modal.style.display = 'flex';
}

function closeOverallDiscountModal() {
    document.getElementById('overall-discount-modal').style.display = 'none';
    document.getElementById('overall-discount-error').style.display = 'none';
}

// Payment modal
const checkoutBtn = document.getElementById('checkout-btn');
const paymentModal = document.getElementById('payment-modal');
const cancelPaymentBtn = document.getElementById('cancel-payment');
const paymentOptions = document.querySelectorAll('.payment-option');
const cashSection = document.getElementById('cash-section');
const cashReceivedInput = document.getElementById('cash-received');
const changeDisplay = document.getElementById('change-display');
const changeAmount = document.getElementById('change-amount');
const completePaymentBtn = document.getElementById('complete-payment');

if (checkoutBtn) {
    checkoutBtn.addEventListener('click', function() {
        if (!this.disabled) {
            paymentModal.style.display = 'flex';
            if (cashReceivedInput) cashReceivedInput.value = '';
            updateChange();
        }
    });
}

if (cancelPaymentBtn) {
    cancelPaymentBtn.addEventListener('click', function() {
        paymentModal.style.display = 'none';
    });
}

// Payment method selection
paymentOptions.forEach(option => {
    option.addEventListener('click', function() {
        paymentOptions.forEach(opt => {
            opt.classList.remove('selected');
            opt.querySelector('input[type="radio"]').checked = false;
        });
        
        this.classList.add('selected');
        const radio = this.querySelector('input[type="radio"]');
        radio.checked = true;
        
        if (radio.value === 'cash') {
            cashSection.style.display = 'block';
            cashReceivedInput.required = true;
            cashReceivedInput.value = '';
            updateChange();
        } else {
            cashSection.style.display = 'none';
            cashReceivedInput.required = false;
            changeDisplay.style.display = 'none';
            completePaymentBtn.disabled = false;
        }
    });
});

// Calculate change
function updateChange() {
    const totalElement = document.getElementById('total');
    if (!totalElement) return;
    
    const totalMatch = totalElement.textContent.match(/[\d,]+\.\d{2}/);
    if (!totalMatch) return;
    
    const total = parseFloat(totalMatch[0].replace(/,/g, '')) || 0;
    const cashReceived = parseFloat(cashReceivedInput.value) || 0;
    
    if (cashReceived >= total && total > 0) {
        const change = cashReceived - total;
        changeAmount.textContent = change.toFixed(2);
        changeDisplay.style.display = 'block';
        completePaymentBtn.disabled = false;
    } else if (cashReceived > 0 && cashReceived < total) {
        changeAmount.textContent = '0.00';
        changeDisplay.style.display = 'block';
        completePaymentBtn.disabled = true;
    } else {
        changeAmount.textContent = '0.00';
        changeDisplay.style.display = 'block';
        completePaymentBtn.disabled = true;
    }
}

if (cashReceivedInput) {
    cashReceivedInput.addEventListener('input', updateChange);
    cashReceivedInput.addEventListener('change', updateChange);
    cashReceivedInput.addEventListener('keyup', updateChange);
}

// Close modals when clicking outside
window.addEventListener('click', function(event) {
    if (event.target === paymentModal) {
        paymentModal.style.display = 'none';
    }
    if (event.target === document.getElementById('item-discount-modal')) {
        closeItemDiscountModal();
    }
    if (event.target === document.getElementById('overall-discount-modal')) {
        closeOverallDiscountModal();
    }
});

// Validate cash payment
document.getElementById('payment-form')?.addEventListener('submit', function(e) {
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
    if (!paymentMethod) return;
    
    if (paymentMethod.value === 'cash') {
        const totalElement = document.getElementById('total');
        if (!totalElement) return;
        
        const totalMatch = totalElement.textContent.match(/[\d,]+\.\d{2}/);
        if (!totalMatch) return;
        
        const total = parseFloat(totalMatch[0].replace(/,/g, '')) || 0;
        const cashReceived = parseFloat(document.getElementById('cash-received').value) || 0;
        
        if (cashReceived < total) {
            e.preventDefault();
            alert('Insufficient cash received!');
        }
    }
});

// Handle item discount form submission
document.getElementById('item-discount-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    console.log('Item discount form submitted');
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('apply_item_discount', '1');
    
    console.log('Form data:', Object.fromEntries(formData));
    
    fetch('dashboard.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            updateCartUI(data.cart, data.totals);
            closeItemDiscountModal();
        } else if (data.error) {
            const errorDiv = document.getElementById('item-discount-error');
            errorDiv.textContent = data.error;
            errorDiv.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
});

// Handle overall discount form submission
document.getElementById('overall-discount-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    console.log('Overall discount form submitted');
    
    const formData = new FormData(this);
    formData.append('ajax', '1');
    formData.append('apply_overall_discount', '1');
    
    console.log('Form data:', Object.fromEntries(formData));
    
    fetch('dashboard.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            updateCartUI(data.cart, data.totals);
            closeOverallDiscountModal();
        } else if (data.error) {
            const errorDiv = document.getElementById('overall-discount-error');
            errorDiv.textContent = data.error;
            errorDiv.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
});
