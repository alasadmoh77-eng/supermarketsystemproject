<?php
// pos.php
include 'includes/header.php';
?>

<div class="d-flex" style="height: calc(100vh - 140px); gap: 1rem; align-items: stretch;">
    
    <!-- Left: Cart Section -->
    <div class="card" style="flex: 1.2; display: flex; flex-direction: column; padding: 0; overflow: hidden;">
        <div style="padding: 1rem; border-bottom: 1px solid #eee; background: #fff;">
            <div class="d-flex gap-2">
                <input type="text" id="barcodeInput" class="form-control" placeholder="امسح الباركود أو ابحث... ( / )" autofocus>
                <button class="btn btn-primary" id="searchBtn">بحث</button>
            </div>
        </div>

        <div class="table-responsive" style="flex: 1; overflow-y: auto;">
            <table class="table" style="min-width: 0;">
                <thead style="position:sticky; top:0; background:#fff; z-index:1;">
                    <tr>
                        <th>المنتج</th>
                        <th width="80">الكمية</th>
                        <th>السعر</th>
                        <th>الإجمالي</th>
                        <th width="40"></th>
                    </tr>
                </thead>
                <tbody id="cartTable">
                    <!-- Cart Items Inserted Here -->
                </tbody>
            </table>
        </div>

        <div style="background: #f8f9fa; padding: 1rem; border-top: 2px solid #ddd;">
            <div class="d-flex justify-between mb-2">
                <span>المجموع الفرعي:</span>
                <span id="subTotal">0.00</span>
            </div>
            <div class="d-flex justify-between mb-2">
                <span>الخصم:</span>
                <input type="number" id="discountInput" class="form-control" style="width: 80px; padding: 2px;" value="0">
            </div>
            <div class="d-flex justify-between" style="font-size: 1.5rem; font-weight: bold; color: var(--primary-color);">
                <span>الإجمالي النهائي:</span>
                <span id="grandTotal">0.00</span>
            </div>
            
            <div class="grid-4" style="margin-top: 1rem; grid-template-columns: 1fr 1fr 1fr;">
                <button class="btn btn-danger" onclick="clearCart()">إلغاء (Esc)</button>
                <div style="display:flex; gap:5px; justify-content:center;">
                    <label><input type="radio" name="pay" value="cash" checked> كاش</label>
                    <label><input type="radio" name="pay" value="card"> شبكة</label>
                </div>
                <button class="btn btn-primary" onclick="checkout()">دفع (F2)</button>
            </div>
        </div>
    </div>

    <!-- Right: Quick Products (Optional Visual Grid) -->
    <div class="card" style="flex: 0.8; overflow-y: auto; display: none;">
         <!-- Can be populated with top products later -->
    </div>

</div>

<!-- Receipt Modal -->
<div id="receiptModal" class="modal-overlay" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.8); z-index:3000; align-items:center; justify-content:center;">
    <div class="card" style="width: 350px; text-align: center;">
        <div id="receiptContent"></div>
        <button class="btn btn-secondary mt-3" onclick="document.getElementById('receiptModal').style.display='none'">إغلاق</button>
        <button class="btn btn-primary mt-3" onclick="printReceipt()">طباعة</button>
    </div>
</div>

<script>
    let cart = [];
    const barcodeInput = document.getElementById('barcodeInput');
    const cartTable = document.getElementById('cartTable');
    const grandTotalEl = document.getElementById('grandTotal');
    const subTotalEl = document.getElementById('subTotal');
    const discountInput = document.getElementById('discountInput');

    // Focus on Load
    window.onload = () => barcodeInput.focus();

    // Key Events
    document.addEventListener('keydown', (e) => {
        if (e.key === '/') {
            e.preventDefault();
            barcodeInput.focus();
        } else if (e.key === 'F2') {
            e.preventDefault();
            checkout();
        } else if (e.key === 'Escape') {
            clearCart();
        }
    });

    barcodeInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            searchProduct(barcodeInput.value);
            barcodeInput.value = '';
        }
    });

    discountInput.addEventListener('input', renderCart);

    async function searchProduct(query) {
        if(!query) return;
        const res = await fetch(`api/search_product.php?q=${query}`);
        const data = await res.json();
        
        if (data.length === 1) {
            addToCart(data[0]);
        } else if (data.length > 1) {
            // Show selection modal (Simplified: just take first for now or alert)
            addToCart(data[0]); // TODO: Implement selection UI
        } else {
            showToast('المنتج غير موجود', 'error');
        }
    }

    function addToCart(product) {
        const existing = cart.find(c => c.id === product.id);
        if (existing) {
            existing.qty++;
        } else {
            cart.push({ ...product, qty: 1, price: parseFloat(product.sell_price) });
        }
        renderCart();
        showToast('تمت الإضافة');
    }

    function renderCart() {
        cartTable.innerHTML = '';
        let total = 0;
        
        cart.forEach((item, index) => {
            const itemTotal = item.qty * item.price;
            total += itemTotal;
            
            cartTable.innerHTML += `
                <tr>
                    <td>${item.name}</td>
                    <td>
                        <input type="number" min="1" value="${item.qty}" 
                        onchange="updateQty(${index}, this.value)" 
                        style="width:50px; padding:2px;">
                    </td>
                    <td>${item.price}</td>
                    <td>${itemTotal.toFixed(2)}</td>
                    <td><span onclick="removeFromCart(${index})" style="color:red; cursor:pointer;">&times;</span></td>
                </tr>
            `;
        });

        const discount = parseFloat(discountInput.value) || 0;
        const grand = Math.max(0, total - discount);

        subTotalEl.innerText = total.toFixed(2);
        grandTotalEl.innerText = grand.toFixed(2);
    }

    function updateQty(index, qty) {
        if (qty < 1) {
            removeFromCart(index);
            return;
        }
        cart[index].qty = parseInt(qty);
        renderCart();
    }

    function removeFromCart(index) {
        cart.splice(index, 1);
        renderCart();
    }

    function clearCart() {
        if(confirm('إفراغ السلة؟')) {
            cart = [];
            renderCart();
        }
    }

    async function checkout() {
        if (cart.length === 0) return alert('السلة فارغة');
        
        const paymentMethod = document.querySelector('input[name="pay"]:checked').value;
        const discount = parseFloat(discountInput.value) || 0;
        const total = parseFloat(grandTotalEl.innerText);

        const payload = {
            items: cart,
            discount: discount,
            total: total,
            paymentMethod: paymentMethod
        };

        const res = await fetch('api/checkout.php', {
            method: 'POST',
            body: JSON.stringify(payload)
        });
        
        const result = await res.json();
        
        if (result.success) {
            cart = [];
            renderCart();
            showReceipt(result.invoice_no);
        } else {
            alert('خطأ: ' + result.error);
        }
    }

    function showReceipt(invoiceNo) {
        const modal = document.getElementById('receiptModal');
        modal.style.display = 'flex';
        document.getElementById('receiptContent').innerHTML = `
            <h3>تمت العملية بنجاح!</h3>
            <p>رقم الفاتورة: <b>${invoiceNo}</b></p>
            <h1>✅</h1>
        `;
    }

    function printReceipt() {
        window.print();
    }
</script>

<?php include 'includes/footer.php'; ?>
