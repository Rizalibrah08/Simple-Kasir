<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Produk</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">

    <!-- Navbar/Dashboard Menu -->
    <div class="max-w-6xl mx-auto mb-6">
        <nav class="bg-white rounded-lg shadow-md p-4 flex gap-4">
            <a href="{{ route('products.index') }}" class="px-4 py-2 rounded-md font-semibold {{ request()->routeIs('products.*') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">Master Produk</a>
            <a href="{{ route('kasir.index') }}" class="px-4 py-2 rounded-md font-semibold {{ request()->routeIs('kasir.index') ? 'bg-blue-600 text-white' : 'text-gray-600 hover:bg-gray-100' }}">Sistem Kasir</a>
        </nav>
    </div>

    <div class="max-w-6xl mx-auto bg-white rounded-lg shadow-md p-6">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">Daftar Produk</h1>
            <a href="{{ route('products.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded shadow hover:bg-blue-700">Tambah Produk</a>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
                {{ session('success') }}
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full bg-white border border-gray-200">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="py-2 px-4 border-b text-left text-sm font-semibold text-gray-600">ID</th>
                        <th class="py-2 px-4 border-b text-left text-sm font-semibold text-gray-600">Nama Produk</th>
                        <th class="py-2 px-4 border-b text-left text-sm font-semibold text-gray-600">Barcode</th>
                        <th class="py-2 px-4 border-b text-left text-sm font-semibold text-gray-600">Harga</th>
                        <th class="py-2 px-4 border-b text-left text-sm font-semibold text-gray-600">Stok</th>
                        <th class="py-2 px-4 border-b text-center text-sm font-semibold text-gray-600">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr class="hover:bg-gray-50">
                            <td class="py-2 px-4 border-b text-sm text-gray-700">{{ $product->id }}</td>
                            <td class="py-2 px-4 border-b text-sm text-gray-700">{{ $product->name }}</td>
                            <td class="py-2 px-4 border-b text-sm text-gray-700">{{ $product->barcode }}</td>
                            <td class="py-2 px-4 border-b text-sm text-gray-700">Rp {{ number_format($product->price, 0, ',', '.') }}</td>
                            <td class="py-2 px-4 border-b text-sm text-gray-700">{{ $product->stock }}</td>
                            <td class="py-2 px-4 border-b text-center">
                                <a href="{{ route('products.edit', $product->id) }}" class="text-indigo-600 hover:text-indigo-900 mr-2">Edit</a>
                                <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline-block">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:text-red-900" onclick="return confirm('Apakah Anda yakin ingin menghapus produk ini?')">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 px-4 text-center text-gray-500">Belum ada data produk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
