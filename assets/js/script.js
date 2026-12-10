// WARKOP PALUGADA POS & ADMIN JAVASCRIPT SYSTEM

let cart = [];
function htmlText(value) {
    return String(value).replaceAll('&','&amp;').replaceAll('<','&lt;').replaceAll('>','&gt;').replaceAll('"','&quot;');
}

function formatRupiahJS(number) {
    return 'Rp ' + new Intl.NumberFormat('id-ID').format(number);
}

// Add Item to Cart
function addToCart(id, name, price, stock) {
    if (!hasIngredients(id,1)) return;
    if (stock <= 0) {
        alert('Stok menu "' + name + '" sedang habis!');
        return;
    }

    const existingIndex = cart.findIndex(item => item.id === id);

    if (existingIndex > -1) {
        if (cart[existingIndex].qty >= stock) {
            alert('Jumlah melebihi stok yang tersedia (' + stock + ')');
            return;
        }
        cart[existingIndex].qty += 1;
    } else {
        cart.push({
            id: id,
            name: name,
            price: price,
            qty: 1,
            stock: stock,
            note: ''
        });
    }

    renderCart();
}

// Update Cart Quantity
function updateCartQty(id, change) {
    if (change>0 && !hasIngredients(id,change)) return;
    const itemIndex = cart.findIndex(item => item.id === id);
    if (itemIndex > -1) {
        const newQty = cart[itemIndex].qty + change;
        if (newQty <= 0) {
            cart.splice(itemIndex, 1);
        } else if (newQty > cart[itemIndex].stock) {
            alert('Jumlah melebihi stok yang tersedia (' + cart[itemIndex].stock + ')');
            return;
        } else {
            cart[itemIndex].qty = newQty;
        }
    }
    renderCart();
}

// Update Cart Item Note
function updateCartNote(id, noteText) {
    const item = cart.find(i => i.id === id);
    if (item) {
        item.note = noteText;
    }
}

// Remove Item from Cart
function removeFromCart(id) {
    cart = cart.filter(item => item.id !== id);
    renderCart();
}

// Clear Entire Cart
function clearCart() {
    cart = [];
    renderCart();
}

// Render POS Cart View
function renderCart() {
    const cartContainer = document.getElementById('cart-items-container');
    const totalElement = document.getElementById('cart-total-amount');
    const subtotalElement = document.getElementById('cart-subtotal-amount');
    const checkoutBtn = document.getElementById('btn-checkout');
    const itemCountBadge = document.getElementById('cart-count');

    if (!cartContainer) return;

    if (cart.length === 0) {
        cartContainer.innerHTML = `
            <div class="text-center text-muted py-5">
                <i class="fa-solid fa-basket-shopping fa-3x mb-3 opacity-25"></i>
                <p class="mb-0">Keranjang masih kosong</p>
                <small class="text-secondary">Pilih menu di sebelah kiri</small>
            </div>`;
        if (totalElement) totalElement.innerText = 'Rp 0';
        if (subtotalElement) subtotalElement.innerText = 'Rp 0';
        if (checkoutBtn) checkoutBtn.disabled = true;
        if (itemCountBadge) itemCountBadge.innerText = '0';
        return;
    }

    let total = 0;
    let itemCount = 0;
    let html = '';

    cart.forEach(item => {
        const subtotal = item.price * item.qty;
        total += subtotal;
        itemCount += item.qty;

        html += `
        <div class="cart-item-row">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <h6 class="fw-bold text-white mb-0">${htmlText(item.name)}</h6>
                    <small class="text-orange fw-bold">${formatRupiahJS(item.price)}</small>
                </div>
                <button class="btn btn-sm btn-link text-danger p-0 ms-2" onclick="removeFromCart(${item.id})">
                    <i class="fa-solid fa-trash-can"></i>
                </button>
            </div>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <input type="text" class="form-control form-control-sm form-control-custom me-2" 
                       placeholder="Catatan (e.g. Pedas/Manis)..." 
                       value="${htmlText(item.note)}" 
                       onchange="updateCartNote(${item.id}, this.value)" style="font-size: 0.78rem;">
                <div class="d-flex align-items-center gap-1">
                    <button class="btn btn-sm btn-outline-secondary px-2 py-0" onclick="updateCartQty(${item.id}, -1)">-</button>
                    <span class="fw-bold text-white px-2">${item.qty}</span>
                    <button class="btn btn-sm btn-outline-secondary px-2 py-0" onclick="updateCartQty(${item.id}, 1)">+</button>
                </div>
            </div>
            <div class="text-end mt-1">
                <small class="text-muted">Subtotal: <strong class="text-white">${formatRupiahJS(subtotal)}</strong></small>
            </div>
        </div>`;
    });

    cartContainer.innerHTML = html;
    if (totalElement) totalElement.innerText = formatRupiahJS(total);
    if (subtotalElement) subtotalElement.innerText = formatRupiahJS(total);
    if (checkoutBtn) checkoutBtn.disabled = false;
    if (itemCountBadge) itemCountBadge.innerText = itemCount;
}

// Calculate Cash Return Change
function calculateChange() {
    const total = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
    const cashInput = parseFloat(document.getElementById('input-bayar-cash')?.value || 0);
    const changeElement = document.getElementById('val-kembalian');
    const submitBtn = document.getElementById('btn-submit-order');

    const kembalian = cashInput - total;

    if (changeElement) {
        if (kembalian >= 0) {
            changeElement.innerText = formatRupiahJS(kembalian);
            changeElement.className = 'fw-bold text-success';
            if (submitBtn) submitBtn.disabled = false;
        } else {
            changeElement.innerText = 'Uang Kurang ' + formatRupiahJS(Math.abs(kembalian));
            changeElement.className = 'fw-bold text-danger';
            if (submitBtn) submitBtn.disabled = true;
        }
    }
}

// Open Payment Modal
function openPaymentModal() {
    if (cart.length === 0) return;
    const total = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);

    const modalTotalElement = document.getElementById('modal-grand-total');
    if (modalTotalElement) modalTotalElement.innerText = formatRupiahJS(total);

    const cashInput = document.getElementById('input-bayar-cash');
    if (cashInput) {
        cashInput.value = total;
    }
    calculateChange();

    const checkoutModal = new bootstrap.Modal(document.getElementById('modalCheckout'));
    checkoutModal.show();
}

// Toggle Payment Method UI inside Modal
function togglePaymentMethod(method) {
    const cashSection = document.getElementById('section-cash-payment');
    const qrisSection = document.getElementById('section-qris-payment');
    const submitBtn = document.getElementById('btn-submit-order');

    if (method === 'Cash') {
        cashSection.style.display = 'block';
        qrisSection.style.display = 'none';
        calculateChange();
    } else {
        cashSection.style.display = 'none';
        qrisSection.style.display = 'block';
        if (submitBtn) submitBtn.disabled = false;
    }
}

// Filter Menu Cards by Category & Search
function filterMenu() {
    const category = document.getElementById('filter-kategori')?.value || 'all';
    const search = document.getElementById('search-menu-input')?.value.toLowerCase() || '';

    const menuCards = document.querySelectorAll('.pos-menu-col');

    menuCards.forEach(col => {
        const itemCat = col.getAttribute('data-kategori');
        const itemName = col.getAttribute('data-nama').toLowerCase();

        const matchCat = (category === 'all' || itemCat === category);
        const matchSearch = itemName.includes(search);

        if (matchCat && matchSearch) {
            col.style.display = 'block';
        } else {
            col.style.display = 'none';
        }
    });
}

// Thermal Receipt Print Command
function printThermalReceipt() {
    window.print();
}

document.addEventListener('DOMContentLoaded', () => {
    renderCart();

    // Sidebar Toggle Functionality
    const sidebarCollapse = document.getElementById('sidebarCollapse');
    const sidebar = document.getElementById('sidebar');
    if (sidebarCollapse && sidebar) {
        sidebarCollapse.addEventListener('click', () => {
            sidebar.classList.toggle('toggled');
        });
    }

    // Auto-dismiss alerts after 4 seconds
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert-custom');
        alerts.forEach(alert => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 4000);
});

document.addEventListener('DOMContentLoaded', () => {
    const theme = document.querySelector('#themeButton');
    theme?.addEventListener('click', () => {
        const next = document.documentElement.dataset.bsTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.bsTheme = next;
        localStorage.setItem('palugada-theme', next);
    });
    const alerts = document.querySelector('.alerts');
    async function refreshStock() {
        try {
            const response = await fetch('stock_alerts.php', {cache:'no-store'});
            const entries = await response.json();
            document.querySelector('#stockCount').textContent = entries.length;
            const rows = entries.map(entry => {
                const li = document.createElement('li');
                li.textContent = entry.nama_bahan+' · '+Number(entry.stok)+' '+entry.satuan;
                return li;
            });
            document.querySelector('#stockRows').replaceChildren(...(rows.length ? rows : ['Semua stok aman.']));
        } catch { document.querySelector('#stockRows').textContent = 'Status stok belum tersedia.'; }
    }
    if (alerts) {
        refreshStock();
        alerts.addEventListener('toggle', () => { if (alerts.open) refreshStock(); });
        setInterval(() => { if (!document.hidden) refreshStock(); }, 20000);
    }
    const sidebar=document.querySelector('#sidebar');
    if(sidebar){
        const shade=document.createElement('button');
        shade.className='drawer-shade';shade.hidden=true;shade.ariaLabel='Tutup navigasi';
        sidebar.after(shade);
        const media=matchMedia('(max-width:800px)');
        const sync=()=>{shade.hidden=!(media.matches && sidebar.classList.contains('toggled'));};
        document.querySelector('#sidebarCollapse').addEventListener('click',sync);
        shade.onclick=()=>{sidebar.classList.remove('toggled');sync();};
        media.addEventListener('change',sync);
        document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!shade.hidden)shade.click();});
    }
    let category='';
    const cards=[...document.querySelectorAll('.menu-entry')];
    function filterCards(){
        const query=document.querySelector('#catalogSearch').value.trim().toLocaleLowerCase();
        cards.forEach(card=>card.hidden=(category && card.dataset.cat!==category)||!card.dataset.name.toLocaleLowerCase().includes(query));
        document.querySelector('#catalogEmpty').hidden=cards.some(c=>!c.hidden);
    }
    document.querySelector('#catalogSearch')?.addEventListener('input',filterCards);
    document.querySelector('#catTabs')?.addEventListener('click',e=>{
        if(!e.target.matches('button'))return;
        category=e.target.dataset.cat;
        e.currentTarget.querySelectorAll('button').forEach(b=>b.classList.toggle('selected',b===e.target));
        filterCards();
    });
    document.querySelector('#layoutSwitch')?.addEventListener('click',e=>{
        cards.forEach(c=>c.classList.toggle('as-list'));
        e.target.textContent=cards[0]?.classList.contains('as-list')?'Tampilan grid':'Tampilan daftar';
    });
    document.querySelectorAll('input[name="foto_url"]').forEach(url=>{
        const file=url.form.elements.foto, preview=url.parentElement.querySelector('.photo-preview');
        let objectUrl;
        function update(){
            if(objectUrl)URL.revokeObjectURL(objectUrl);
            objectUrl=file.files.length?URL.createObjectURL(file.files[0]):'';
            const src=objectUrl||(/^https?:\/\//i.test(url.value)?url.value:'');
            preview.hidden=!src;
            if(src)preview.src=src;
        }
        preview.onerror=()=>{if(!preview.src.endsWith('/assets/images/logo.png'))preview.src='assets/images/logo.png';};
        file.addEventListener('change',update);url.addEventListener('input',update);
        const zone=file.parentElement;
        zone.addEventListener('dragover',e=>e.preventDefault());
        zone.addEventListener('drop',e=>{e.preventDefault();if(e.dataTransfer.files.length){file.files=e.dataTransfer.files;update();}});
    });
    document.querySelectorAll('.margin-price').forEach(input => {
        input.oninput=()=>{
            const price=Number(input.value);
            input.closest('.hpp').querySelector('.margin-result').textContent=price>0
                ? ((price-Number(input.dataset.hpp))/price*100).toLocaleString('id-ID',{maximumFractionDigits:1})+'%' : '—';
        };
    });
    const isInventory=document.body.matches('.page-bahan');
    const cardPage=isInventory || document.body.matches('.page-kategori');
    const tablePage=document.body.matches('.page-user,.page-stok_masuk,.page-stok_keluar,.page-laporan');
    if(!cardPage && !tablePage) return;
    if(cardPage){
        const cards=[...document.querySelectorAll('.inventory-card,.category-card')];
        if(!cards.length)return;
        const wrapper=document.createElement('div');wrapper.className='card-custom table-responsive';
        const table=document.createElement('table');table.className='table table-custom';
        const header=table.createTHead().insertRow();
        const headings=isInventory?['Bahan','Stok','Harga beli','Aksi']:['Kategori','Menu','Deskripsi','Aksi'];
        headings.forEach(label=>{const cell=document.createElement('th');cell.textContent=label;header.append(cell);});
        const body=table.createTBody();wrapper.append(table);
        cards[0].parentElement.parentElement.before(wrapper);
        cards.forEach(card=>{
            const row=body.insertRow();
            row.insertCell().textContent=card.querySelector('h5').textContent;
            row.insertCell().append(card.querySelector('.badge'));
            row.insertCell().textContent=card.querySelector(isInventory?'div.text-orange':'p').textContent.trim().replace(/^Harga Beli: /,'');
            row.insertCell().append(card.lastElementChild);
            card.parentElement.remove();
        });
    }
    const table=document.querySelector('main .table-responsive > table');
    if(!table)return;
    const rows=[...table.tBodies[0].rows];
    const toolbar=document.createElement('div');toolbar.className='tools-row';
    const input=document.createElement('input');
    input.type='search';input.className='form-control';input.placeholder='Cari pada daftar…';input.ariaLabel='Cari pada daftar';
    const select=document.createElement('select');select.className='form-select w-auto';select.ariaLabel='Filter daftar';
    table.parentElement.before(toolbar);toolbar.append(input,select);
    function group(row){
        if(row.cells.length===1)return '';
        if(isInventory)return parseFloat(row.cells[1].textContent.replaceAll(',',''))<=5?'Stok menipis':'Stok aman';
        if(cardPage)return parseInt(row.cells[1].textContent)>0?'Berisi menu':'Kosong';
        if(document.body.matches('.page-user'))return row.cells[4].textContent.trim();
        if(document.body.matches('.page-laporan'))return row.querySelector('.badge')?.textContent.trim() || '';
        return row.cells[2]?.textContent.trim()||'';
    }
    select.add(new Option('Semua',''));
    [...new Set(rows.map(group).filter(Boolean))].sort().forEach(value=>select.add(new Option(value,value)));
    function applyFilter(){rows.forEach(row=>row.hidden=(!row.textContent.toLocaleLowerCase().includes(input.value.trim().toLocaleLowerCase()) || (select.value && select.value!==group(row))));}
    input.oninput=applyFilter;select.onchange=applyFilter;
});
