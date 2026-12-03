<?php
/**
 * pos.php
 * ----------------------------------------------------------------------------
 * Main Point of Sale (POS) interface wrapped with PHP session protection.
 * Unauthenticated visitors are redirected to `login.php`.
 * Preserves the exact UI, Tailwind layout, Chart.js dashboard, and 80mm receipt
 * styling from `POS.html`, wired to the MySQL backend endpoints in `api/`.
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MiniPOS - Advanced</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        .view-section { animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #c7c7c7; border-radius: 3px; }

        /* PRINT STYLES (Thermal Receipt Look) */
        @media print {
            body * { visibility: hidden; }
            #receipt-modal, #receipt-modal * { visibility: visible; }
            #receipt-modal {
                position: absolute;
                left: 0; top: 0;
                width: 80mm; /* Standard Thermal Width */
                padding: 0;
                margin: 0;
                box-shadow: none;
                border: none;
            }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 flex flex-col h-screen overflow-hidden">

    <!-- === HEADER === -->
    <header class="bg-white border-b border-gray-200 shadow-sm z-20 flex-shrink-0">
        <div class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="bg-indigo-600 text-white p-2 rounded-lg font-bold">POS</div>
                <h1 class="text-xl font-bold text-gray-900">Mini POS System </h1>
            </div>
            <nav class="flex items-center space-x-6">
                <button onclick="app.navigate('dashboard')" class="nav-link text-indigo-600 font-bold">Dashboard</button>
                <button onclick="app.navigate('terminal')" class="nav-link text-gray-500 hover:text-indigo-600">POS Terminal</button>
                <button onclick="app.navigate('inventory')" class="nav-link text-gray-500 hover:text-indigo-600">Inventory</button>
                <a href="logout.php" class="text-red-600 hover:text-red-700 font-medium">Logout</a>
            </nav>
        </div>
    </header>

    <!-- === MAIN CONTENT === -->
    <main class="flex-1 overflow-y-auto p-4 md:p-8" id="main-container">

        <!-- DASHBOARD VIEW -->
        <div id="view-dashboard" class="view-section max-w-7xl mx-auto space-y-6">
            <div class="bg-white p-6 rounded shadow border border-gray-200">
                <h2 class="text-2xl font-bold">Business Overview</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                    <div class="h-64"><canvas id="chart-traffic"></canvas></div>
                    <div class="h-64"><canvas id="chart-category"></canvas></div>
                </div>
            </div>
        </div>

        <!-- POS TERMINAL VIEW -->
        <div id="view-terminal" class="view-section hidden max-w-7xl mx-auto h-full pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 h-full">
                
                <!-- LEFT: Products -->
                <div class="lg:col-span-2 flex flex-col h-full bg-white rounded shadow border border-gray-200 overflow-hidden">
                    <!-- Search & Filter Bar -->
                    <div class="p-4 border-b border-gray-100 bg-gray-50 flex flex-col sm:flex-row gap-3 justify-between">
                        <div class="flex gap-2">
                            <button onclick="app.filterProducts('all')" class="px-3 py-1 bg-indigo-600 text-white rounded text-sm">All</button>
                            <button onclick="app.filterProducts('beverages')" class="px-3 py-1 bg-white border text-gray-700 rounded text-sm hover:bg-gray-100">Beverages</button>
                            <button onclick="app.filterProducts('snacks')" class="px-3 py-1 bg-white border text-gray-700 rounded text-sm hover:bg-gray-100">Snacks</button>
                        </div>
                        <div class="relative">
                            <input type="text" id="search-input" placeholder="Search ID or Name..." 
                                   class="pl-8 pr-4 py-1 border rounded text-sm w-full focus:ring-2 focus:ring-indigo-500"
                                   onkeyup="app.handleSearch(this.value)">
                            <span class="absolute left-2.5 top-1.5 text-gray-400">🔍</span>
                        </div>
                    </div>
                    
                    <!-- Grid -->
                    <div class="p-4 overflow-y-auto flex-1 bg-gray-100">
                        <div id="product-list" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                            <!-- Items injected here -->
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Cart -->
                <div class="lg:col-span-1 bg-white rounded shadow border border-gray-200 flex flex-col h-full">
                    <div class="p-4 border-b border-gray-200 bg-indigo-50 font-bold text-gray-800 flex justify-between">
                        <span>Current Order</span>
                        <span class="text-xs bg-white px-2 py-1 rounded border">#<span id="order-id">1001</span></span>
                    </div>
                    
                    <div id="cart-container" class="flex-1 overflow-y-auto p-4 space-y-2">
                        <div class="text-center text-gray-400 mt-10">Cart is Empty</div>
                    </div>

                    <div class="p-4 bg-gray-50 border-t border-gray-200">
                        <div class="flex justify-between text-xl font-bold mb-4">
                            <span>Total:</span>
                            <span id="cart-total">Rs. 0.00</span>
                        </div>
                        <button onclick="app.checkout()" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-3 rounded shadow transition-colors">
                            PRINT BILL & CHECKOUT
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- INVENTORY VIEW -->
        <div id="view-inventory" class="view-section hidden max-w-7xl mx-auto space-y-6">
            
            <!-- Add New Item Form -->
            <div class="bg-white p-6 rounded shadow border border-gray-200">
                <h3 class="font-bold text-lg mb-4 text-indigo-700">Add New Product</h3>
                <form onsubmit="app.addNewProduct(event)" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold mb-1">Name</label>
                        <input type="text" name="name" required class="w-full border p-2 rounded text-sm">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold mb-1">Category</label>
                        <select name="category" class="w-full border p-2 rounded text-sm">
                            <option value="beverages">Beverages</option>
                            <option value="snacks">Snacks</option>
                            <option value="desserts">Desserts</option>
                        </select>
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold mb-1">Price (Rs.)</label>
                        <input type="number" step="0.01" name="price" required class="w-full border p-2 rounded text-sm">
                    </div>
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold mb-1">Stock Qty</label>
                        <input type="number" name="stock" required class="w-full border p-2 rounded text-sm">
                    </div>
                    <div class="md:col-span-1">
                         <button type="submit" class="w-full bg-indigo-600 text-white font-bold py-2 rounded hover:bg-indigo-700">
                             + Add to DB
                         </button>
                    </div>
                </form>
            </div>

            <!-- Inventory Table -->
            <div class="bg-white rounded shadow border border-gray-200 overflow-hidden">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-xs uppercase font-medium text-gray-500">
                        <tr>
                            <th class="px-6 py-3">ID</th>
                            <th class="px-6 py-3">Image</th>
                            <th class="px-6 py-3">Item Name</th>
                            <th class="px-6 py-3">Category</th>
                            <th class="px-6 py-3 text-right">Price</th>
                            <th class="px-6 py-3 text-right">Stock</th>
                        </tr>
                    </thead>
                    <tbody id="inventory-list" class="divide-y divide-gray-100"></tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- === RECEIPT MODAL (Hidden until checkout) === -->
    <div id="receipt-modal-bg" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center no-print">
        <div id="receipt-modal" class="bg-white p-6 w-80 text-center shadow-2xl relative">
            
            <!-- Receipt Header -->
            <div class="border-b-2 border-dashed border-gray-300 pb-4 mb-4">
                <h2 class="font-bold text-xl uppercase tracking-widest">SKY Store</h2>
                <p class="text-xs text-gray-500">123 UOK, Kelaniya.</p>
                <p class="text-xs text-gray-500 mt-1">Tel: +94 0000000</p>
                <div class="text-left mt-4 text-xs">
                    <p>Date: <span id="receipt-date"></span></p>
                    <p>Bill No: <span id="receipt-id"></span></p>
                </div>
            </div>

            <!-- Receipt Items -->
            <div id="receipt-items" class="text-left text-sm space-y-2 mb-4 font-mono">
                <!-- Items injected here -->
            </div>

            <!-- Receipt Totals -->
            <div class="border-t-2 border-dashed border-gray-300 pt-4 mb-6">
                <div class="flex justify-between font-bold text-lg">
                    <span>TOTAL</span>
                    <span id="receipt-total">Rs. 0.00</span>
                </div>
                <p class="text-xs mt-2">Thank you. Come again!</p>
            </div>

            <!-- Actions (Hidden on Print) -->
            <div class="no-print space-y-2">
                <button onclick="window.print()" class="w-full bg-stone-800 text-white py-2 rounded font-bold">🖨️ Print Receipt</button>
                <button onclick="app.closeReceipt()" class="w-full bg-gray-200 text-gray-800 py-2 rounded">Close & New Order</button>
            </div>
        </div>
    </div>

    <!-- === JAVASCRIPT LOGIC === -->
    <script>
        const app = {
            state: {
                currentView: 'dashboard',
                products: [],
                cart: [],
                orderCount: 1001,
                isDemoMode: false
            },

            init: function() {
                this.fetchProducts();
                this.renderCharts();
            },

            // --- API: FETCH DATA (With Error Handling) ---
            fetchProducts: async function() {
                try {
                    const res = await fetch('api/get_products.php');
                    
                    if (!res.ok) throw new Error("Backend response not ok");
                    
                    const data = await res.json();
                    if (!Array.isArray(data)) throw new Error("Invalid product list format");

                    this.state.products = data;
                    this.state.isDemoMode = false;

                } catch(e) { 
                    console.warn("Backend API not reachable. Switching to DEMO MODE.", e);
                    this.state.isDemoMode = true;
                    // Fallback Demo Data if MySQL is offline
                    this.state.products = [
                        { id: 101, name: 'Cream Soda 1.5L', category: 'beverages', price: 400.00, stock: 200, image_url: 'screenshots/cream-soda-1-5l.png' },
                        { id: 102, name: 'Coca cola 1.5L', category: 'beverages', price: 350.00, stock: 450, image_url: 'screenshots/coca-cola-1-5l.png' },
                        { id: 201, name: 'Mari Biscuit 80g ', category: 'snacks', price: 80.00, stock: 200, image_url: 'screenshots/tikiri-marie-80g.png' },
                        { id: 202, name: 'Cream Cracker 85g', category: 'snacks', price: 90.00, stock: 150, image_url: 'screenshots/cream-cracker-85g.png' },
                        { id: 203, name: 'Wafers Biscuit 85g', category: 'snacks', price: 120.00, stock: 150, image_url: 'screenshots/pink-wafers-85g.png' },
                        { id: 301, name: 'Chocolate Cake 500g', category: 'desserts', price: 450.00, stock: 100, image_url: 'screenshots/chocolate-cake-500g.png' }
                    ];
                }
                
                // Render both POS grid and Inventory table
                this.filterProducts('all');
                this.renderInventory();
            },

            // --- API: ADD PRODUCT ---
            addNewProduct: async function(e) {
                e.preventDefault();
                const form = e.target;
                const data = {
                    name: form.name.value,
                    category: form.category.value,
                    price: parseFloat(form.price.value),
                    stock: parseInt(form.stock.value),
                    image: '' 
                };

                // Demo Mode Handler
                if(this.state.isDemoMode) {
                    alert("Demo Mode: Backend not connected. Product not saved to DB.");
                    data.id = Math.floor(Math.random() * 1000) + 1000;
                    this.state.products.push(data);
                    this.filterProducts('all');
                    this.renderInventory();
                    form.reset();
                    return;
                }

                try {
                    const res = await fetch('api/add_product.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(data)
                    });
                    const result = await res.json();
                    if(result.id) {
                        alert("Product Added!");
                        form.reset();
                        this.fetchProducts(); // Refresh list from MySQL
                    } else {
                        alert(result.message || "Error adding product");
                    }
                } catch(err) { console.error(err); alert("Failed to connect to API"); }
            },

            // --- NAVIGATION ---
            navigate: function(viewId) {
                document.querySelectorAll('.view-section').forEach(el => el.classList.add('hidden'));
                document.getElementById(`view-${viewId}`).classList.remove('hidden');
                
                // Active Nav styling
                document.querySelectorAll('.nav-link').forEach(btn => btn.classList.remove('text-indigo-600', 'font-bold'));
            },

            // --- POS LOGIC ---
            handleSearch: function(query) {
                const q = query.toLowerCase();
                const container = document.getElementById('product-list');
                container.innerHTML = '';

                // Filter by Name OR ID
                const items = this.state.products.filter(p => 
                    p.name.toLowerCase().includes(q) || 
                    p.id.toString() === q
                );

                this.renderGridItems(items, container);
            },

            filterProducts: function(cat) {
                const container = document.getElementById('product-list');
                container.innerHTML = '';
                const items = cat === 'all' ? this.state.products : this.state.products.filter(p => (p.cat || p.category) === cat);
                this.renderGridItems(items, container);
            },

            renderGridItems: function(items, container) {
                items.forEach(p => {
                    const el = document.createElement('div');
                    el.className = 'bg-white rounded-lg shadow-sm hover:shadow-md cursor-pointer overflow-hidden border border-gray-200 group transition-all';
                    el.onclick = () => this.addToCart(p.id);
                    
                    // Fallback image if null
                    const imgUrl = p.image_url ? p.image_url : 'https://placehold.co/150?text=No+Img';
                    
                    el.innerHTML = `
                        <div class="h-32 w-full bg-gray-200 overflow-hidden relative">
                            <img src="${imgUrl}" class="w-full h-full object-cover group-hover:scale-105 transition-transform" alt="${p.name}">
                            <span class="absolute top-1 left-1 bg-black/50 text-white text-xs px-1 rounded">ID: ${p.id}</span>
                        </div>
                        <div class="p-3 text-center">
                            <div class="font-bold text-gray-800 text-sm truncate">${p.name}</div>
                            <div class="text-indigo-600 font-bold mt-1">Rs. ${parseFloat(p.price).toFixed(2)}</div>
                            <div class="text-xs text-gray-400 mt-1">${p.stock} left</div>
                        </div>
                    `;
                    container.appendChild(el);
                });
            },

            addToCart: function(id) {
                const product = this.state.products.find(p => p.id == id);
                if(product.stock <= 0) { alert("Out of Stock!"); return; }

                const existing = this.state.cart.find(item => item.id == id);
                
                // Check local cart stock limit
                if(existing && existing.qty >= product.stock) {
                    alert("No more stock available!");
                    return;
                }

                if(existing) { existing.qty++; } 
                else { this.state.cart.push({ ...product, qty: 1 }); }
                
                this.updateCartUI();
            },

            updateCartUI: function() {
                const container = document.getElementById('cart-container');
                if(this.state.cart.length === 0) {
                    container.innerHTML = '<div class="text-center text-gray-400 mt-10">Cart is Empty</div>';
                    document.getElementById('cart-total').innerText = 'Rs. 0.00';
                    return;
                }

                container.innerHTML = '';
                let total = 0;
                this.state.cart.forEach((item, index) => {
                    total += item.price * item.qty;
                    const thumbUrl = item.image_url ? item.image_url : 'https://placehold.co/80?text=Item';
                    container.innerHTML += `
                        <div class="flex justify-between items-center text-sm p-2 bg-white rounded border border-gray-100 shadow-sm">
                            <div class="flex items-center gap-2">
                                <div class="bg-gray-200 w-8 h-8 rounded overflow-hidden">
                                    <img src="${thumbUrl}" class="w-full h-full object-cover">
                                </div>
                                <div>
                                    <span class="font-bold block">${item.name}</span>
                                    <span class="text-xs text-gray-500">Rs. ${item.price} x ${item.qty}</span>
                                </div>
                            </div>
                            <div class="flex gap-3 items-center">
                                <span class="font-bold">Rs. ${(item.price * item.qty).toFixed(2)}</span>
                                <button onclick="app.removeFromCart(${index})" class="text-red-500 hover:text-red-700">×</button>
                            </div>
                        </div>
                    `;
                });
                document.getElementById('cart-total').innerText = 'Rs. ' + total.toFixed(2);
            },

            removeFromCart: function(index) {
                this.state.cart.splice(index, 1);
                this.updateCartUI();
            },

            // --- CHECKOUT & RECEIPT ---
            checkout: async function() {
                if(this.state.cart.length === 0) { alert("Cart empty"); return; }

                // Demo Mode Handler
                if(this.state.isDemoMode) {
                    this.generateReceipt();
                    return;
                }

                // 1. Send Update to Backend
                try {
                    const res = await fetch('api/checkout.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ cart: this.state.cart })
                    });
                    const result = await res.json();
                    
                    if(result.status === 'success') {
                        // 2. Show Receipt
                        this.generateReceipt();
                    } else {
                        alert("Checkout Failed: " + result.message);
                    }
                } catch(err) {
                    alert("Server Error");
                    console.error(err);
                }
            },

            generateReceipt: function() {
                const modal = document.getElementById('receipt-modal-bg');
                const list = document.getElementById('receipt-items');
                const totalEl = document.getElementById('receipt-total');
                
                list.innerHTML = '';
                let total = 0;
                
                this.state.cart.forEach(item => {
                    const itemTotal = item.price * item.qty;
                    total += itemTotal;
                    list.innerHTML += `
                        <div class="flex justify-between">
                            <span>${item.name} x${item.qty}</span>
                            <span>${itemTotal.toFixed(2)}</span>
                        </div>
                    `;
                });

                document.getElementById('receipt-date').innerText = new Date().toLocaleString();
                document.getElementById('receipt-id').innerText = this.state.orderCount;
                totalEl.innerText = 'Rs. ' + total.toFixed(2);

                modal.classList.remove('hidden');
            },

            closeReceipt: function() {
                document.getElementById('receipt-modal-bg').classList.add('hidden');
                this.state.cart = [];
                this.state.orderCount++;
                document.getElementById('order-id').innerText = this.state.orderCount;
                this.updateCartUI();
                
                if(!this.state.isDemoMode) {
                    this.fetchProducts(); // Reload to see reduced stock from DB
                }
            },

            // --- INVENTORY RENDER ---
            renderInventory: function() {
                const tbody = document.getElementById('inventory-list');
                tbody.innerHTML = '';
                this.state.products.forEach(p => {
                    const img = p.image_url ? `<img src="${p.image_url}" class="w-8 h-8 rounded object-cover">` : '—';
                    tbody.innerHTML += `
                        <tr class="hover:bg-gray-50 border-b border-gray-100">
                            <td class="px-6 py-3 font-mono text-xs text-gray-400">#${p.id}</td>
                            <td class="px-6 py-3">${img}</td>
                            <td class="px-6 py-3 font-medium">${p.name}</td>
                            <td class="px-6 py-3 capitalize text-xs bg-gray-100 rounded">${p.cat || p.category}</td>
                            <td class="px-6 py-3 text-right">Rs. ${parseFloat(p.price).toFixed(2)}</td>
                            <td class="px-6 py-3 text-right font-bold ${p.stock < 10 ? 'text-red-600' : 'text-green-600'}">${p.stock}</td>
                        </tr>
                    `;
                });
            },

            renderCharts: function() {
                // Keep existing chart logic...
                const ctx1 = document.getElementById('chart-traffic').getContext('2d');
                new Chart(ctx1, { type: 'line', data: { labels:['9am','10am','11am'], datasets:[{label:'Sales', data:[10,20,5]}] } });
                const ctx2 = document.getElementById('chart-category').getContext('2d');
                new Chart(ctx2, { type: 'doughnut', data: { labels:['A','B'], datasets:[{data:[60,40]}] } });
            }
        };

        window.onload = () => app.init();
    </script>
</body>
</html>
