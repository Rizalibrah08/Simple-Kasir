<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir - Point of Sales</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="bg-gray-100 p-8">

    <!-- Navbar/Dashboard Menu -->
    <div class="max-w-6xl mx-auto mb-6">
        <nav class="bg-white rounded-lg shadow-md p-4 flex gap-4">
            <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-md font-semibold {{ request()->routeIs('products.*') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">Master Produk</a>
            <a href="{{ route('kasir.index') }}" class="px-4 py-2 rounded-md font-semibold {{ request()->routeIs('kasir.index') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">Sistem Kasir</a>
        </nav>
    </div>

    <div class="max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- Kolom Kiri: Produk -->
        <div class="md:col-span-2 bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-800">Pilih Produk</h2>
                <a href="{{ route('products.index') }}" class="text-blue-600 font-semibold hover:underline">Kelola Data Produk &rarr;</a>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                @foreach($products as $product)
                <div class="border rounded p-4 text-center hover:shadow-lg transition cursor-pointer {{ $product->stock <= 0 ? 'opacity-50 bg-gray-50' : 'bg-blue-50 border-blue-200 hover:bg-blue-100' }}" 
                     onclick="addToCart({{ $product->id }}, '{{ $product->name }}', {{ $product->price }}, {{ $product->stock }})">
                    <h3 class="font-bold text-lg text-gray-800">{{ $product->name }}</h3>
                    <p class="text-gray-600 text-sm font-semibold mt-1">Rp {{ number_format($product->price, 0, ',', '.') }}</p>
                    <p class="text-xs mt-2 {{ $product->stock > 5 ? 'text-green-600' : 'text-red-500 font-bold' }}">
                        Sisa Stok: <span id="stock-{{ $product->id }}">{{ $product->stock }}</span>
                    </p>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Kolom Kanan: Keranjang & Pembayaran -->
        <div class="bg-white rounded-lg shadow-md p-6 flex flex-col">
            <h2 class="text-xl font-bold text-gray-800 mb-4 border-b pb-2">Keranjang Belanja</h2>
            
            <div id="cart-items" class="space-y-4 mb-6 flex-grow overflow-y-auto min-h-[250px]">
                <!-- Cart items will be injected here by JS -->
                <p class="text-gray-400 text-sm text-center pt-10" id="empty-cart-msg">Keranjang masih kosong.<br>Pilih produk di sebelah kiri.</p>
            </div>

            <div class="border-t pt-4">
                <div class="flex justify-between font-bold text-xl mb-4 text-gray-800">
                    <span>Total:</span>
                    <span id="total-price" class="text-blue-600">Rp 0</span>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Uang Bayar (Rp)</label>
                    <input type="number" id="pay_amount" class="w-full px-4 py-3 border-2 border-gray-300 rounded text-lg font-bold focus:ring-blue-500 focus:border-blue-500 focus:outline-none" placeholder="0">
                </div>

                <button onclick="processCheckout()" id="btn-checkout" class="w-full bg-green-600 text-white font-bold py-3 text-lg rounded shadow hover:bg-green-700 disabled:opacity-50 transition">
                    Proses Pembayaran
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Struk -->
    <div id="receiptModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center">
        <div class="bg-white p-8 rounded-lg shadow-xl w-96 text-center">
            <div class="text-green-500 mb-4">
                <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
            </div>
            <h2 class="text-2xl font-bold text-gray-800 mb-2">Transaksi Berhasil!</h2>
            <p class="text-gray-600 mb-6" id="receiptMessage"></p>
            <button onclick="window.location.reload()" class="w-full bg-blue-600 text-white font-bold py-2 rounded hover:bg-blue-700">Tutup & Transaksi Baru</button>
        </div>
    </div>

    <script>
        let cart = [];
        let total = 0;

        function addToCart(id, name, price, stock) {
            if (stock <= 0) {
                alert('Maaf, stok habis!');
                return;
            }

            const existingItem = cart.find(item => item.product_id === id);
            
            if (existingItem) {
                if (existingItem.quantity >= stock) {
                    alert('Tidak bisa melebihi sisa stok yang tersedia!');
                    return;
                }
                existingItem.quantity += 1;
                existingItem.subtotal = existingItem.quantity * price;
            } else {
                cart.push({
                    product_id: id,
                    name: name,
                    price: price,
                    quantity: 1,
                    subtotal: price
                });
            }

            renderCart();
        }

        function removeFromCart(id) {
            cart = cart.filter(item => item.product_id !== id);
            renderCart();
        }

        function renderCart() {
            const container = document.getElementById('cart-items');
            const emptyMsg = document.getElementById('empty-cart-msg');
            
            container.innerHTML = '';
            total = 0;

            if (cart.length === 0) {
                emptyMsg.style.display = 'block';
                container.appendChild(emptyMsg);
                document.getElementById('total-price').innerText = 'Rp 0';
                return;
            }

            cart.forEach(item => {
                total += item.subtotal;
                
                const div = document.createElement('div');
                div.className = 'flex justify-between items-center border-b pb-3 pt-2';
                div.innerHTML = `
                    <div class="flex-grow">
                        <p class="font-bold text-gray-800">${item.name}</p>
                        <p class="text-sm text-gray-500">${item.quantity} x Rp ${item.price.toLocaleString('id-ID')}</p>
                    </div>
                    <div class="flex items-center gap-4">
                        <p class="font-bold text-gray-800">Rp ${item.subtotal.toLocaleString('id-ID')}</p>
                        <button onclick="removeFromCart(${item.product_id})" class="text-white bg-red-500 hover:bg-red-600 rounded px-2 py-1 text-xs font-bold transition">X</button>
                    </div>
                `;
                container.appendChild(div);
            });

            document.getElementById('total-price').innerText = 'Rp ' + total.toLocaleString('id-ID');
        }

        async function processCheckout() {
            if (cart.length === 0) {
                alert('Keranjang belanja masih kosong! Silakan pilih produk terlebih dahulu.');
                return;
            }

            const payAmountInput = document.getElementById('pay_amount').value;
            const payAmount = parseInt(payAmountInput);
            
            if (!payAmountInput || payAmount < total) {
                alert('Jumlah uang bayar tidak valid atau kurang dari total belanja!');
                return;
            }

            const btn = document.getElementById('btn-checkout');
            btn.disabled = true;
            btn.innerText = 'Memproses...';

            try {
                const response = await fetch('{{ route('checkout') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        products: cart.map(c => ({ product_id: c.product_id, quantity: c.quantity })),
                        pay_amount: payAmount
                    })
                });

                const result = await response.json();

                if (response.ok && result.success) {
                    // Show Receipt Modal
                    const msg = `
                        <div class="text-left bg-gray-50 p-4 rounded mb-4">
                            <p class="flex justify-between"><span>No. Invoice:</span> <strong>${result.data.invoice_number}</strong></p>
                            <p class="flex justify-between mt-2"><span>Total Belanja:</span> <strong>Rp ${total.toLocaleString('id-ID')}</strong></p>
                            <p class="flex justify-between mt-1"><span>Tunai:</span> <strong>Rp ${payAmount.toLocaleString('id-ID')}</strong></p>
                            <div class="border-t my-2"></div>
                            <p class="flex justify-between text-lg text-green-600 font-bold"><span>Kembalian:</span> <span>Rp ${result.data.change_amount.toLocaleString('id-ID')}</span></p>
                        </div>
                    `;
                    document.getElementById('receiptMessage').innerHTML = msg;
                    document.getElementById('receiptModal').classList.remove('hidden');
                } else {
                    alert('Gagal: ' + (result.message || 'Terjadi kesalahan pada sistem backend.'));
                    btn.disabled = false;
                    btn.innerText = 'Proses Pembayaran';
                }
            } catch (error) {
                alert('Error Koneksi: ' + error.message);
                btn.disabled = false;
                btn.innerText = 'Proses Pembayaran';
            }
        }
    </script>
</body>
</html>
