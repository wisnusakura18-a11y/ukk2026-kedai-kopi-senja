const cart = [];
const cartPanel = document.querySelector('.cart-panel');
const cartItemsContainer = document.getElementById('cartItemsContainer');
const submitOrderButton = document.getElementById('btnSubmitOrder');
const rupiahFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function formatRupiah(amount) {
    return rupiahFormatter.format(amount);
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[character]);
}

function renderCart() {
    if (cart.length === 0) {
        cartItemsContainer.innerHTML = '<p class="cart-empty">Keranjang masih kosong</p>';
        updateSummary(0);
        return;
    }

    let subtotal = 0;
    cartItemsContainer.innerHTML = cart.map((item, index) => {
        const itemTotal = item.price * item.qty;
        subtotal += itemTotal;

        return `
            <div class="cart-item">
                <div class="item-details">
                    <span class="item-name">${escapeHtml(item.name.toUpperCase())}</span>
                    <span class="item-qty">${item.qty} × ${formatRupiah(item.price)}</span>
                    ${item.note ? `<span class="item-note">Catatan: ${escapeHtml(item.note)}</span>` : ''}
                </div>
                <button type="button" class="item-total" data-remove-item="${index}" title="Kurangi jumlah">
                    ${formatRupiah(itemTotal)}
                </button>
            </div>
        `;
    }).join('');

    updateSummary(subtotal);
}

function updateSummary(subtotal) {
    const serviceFee = Math.round(subtotal * 0.05);
    const tax = Math.round(subtotal * 0.10);

    document.getElementById('subtotalDisplay').textContent = formatRupiah(subtotal);
    document.getElementById('serviceDisplay').textContent = formatRupiah(serviceFee);
    document.getElementById('taxDisplay').textContent = formatRupiah(tax);
    document.getElementById('totalDisplay').textContent = formatRupiah(subtotal + serviceFee + tax);
}

function addToCart(id, name, price) {
    const existingItem = cart.find((item) => item.id === id);

    if (existingItem) {
        existingItem.qty += 1;
    } else {
        const note = prompt(`Catatan untuk ${name} (kosongkan jika tidak ada):`, '');
        cart.push({ id, name, price, qty: 1, note: note || '' });
    }

    renderCart();
}

function decreaseQuantity(index) {
    if (cart[index].qty > 1) {
        cart[index].qty -= 1;
    } else {
        cart.splice(index, 1);
    }

    renderCart();
}

function filterMenus() {
    const keyword = document.getElementById('searchInput').value.toLowerCase();
    const selectedCategory = document.querySelector('input[name="category"]:checked').value;

    document.querySelectorAll('.menu-card').forEach((card) => {
        const matchesName = card.dataset.name.includes(keyword);
        const matchesCategory = selectedCategory === 'semua' || card.dataset.category === selectedCategory;

        card.style.display = matchesName && matchesCategory ? '' : 'none';
    });
}

document.querySelectorAll('[data-add-to-cart]').forEach((button) => {
    button.addEventListener('click', () => {
        addToCart(
            Number(button.dataset.menuId),
            button.dataset.menuName,
            Number(button.dataset.menuPrice),
        );
    });
});

cartItemsContainer.addEventListener('click', (event) => {
    const button = event.target.closest('[data-remove-item]');

    if (button) {
        decreaseQuantity(Number(button.dataset.removeItem));
    }
});

document.getElementById('searchInput').addEventListener('input', filterMenus);
document.querySelectorAll('input[name="category"]').forEach((radio) => {
    radio.addEventListener('change', filterMenus);
});

submitOrderButton.addEventListener('click', async () => {
    const customerName = document.getElementById('customer_name').value.trim();
    const tableNumber = document.querySelector('input[name="table_number"]:checked')?.value;
    const paymentMethod = document.querySelector('input[name="payment_method"]:checked')?.value;
    const orderCode = document.getElementById('orderCodeDisplay').textContent;

    if (!customerName) {
        alert('Nama pelanggan wajib diisi!');
        return;
    }

    if (cart.length === 0) {
        alert('Keranjang pesanan masih kosong!');
        return;
    }

    submitOrderButton.disabled = true;

    try {
        const response = await fetch(cartPanel.dataset.orderUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({
                order_code: orderCode,
                table_number: tableNumber,
                customer_name: customerName,
                payment_method: paymentMethod,
                items: cart,
            }),
        });
        const data = await response.json();

        if (!response.ok || !data.success) {
            alert(data.message || 'Pesanan tidak dapat dibuat.');
            return;
        }

        alert(data.message);
        window.location.reload();
    } catch {
        alert('Terjadi kesalahan sistem.');
    } finally {
        submitOrderButton.disabled = false;
    }
});
