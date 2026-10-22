import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

void main() {
  runApp(const MorrowCoffeeApp());
}

const Color cream = Color(0xFFF6EFE5);
const Color darkBrown = Color(0xFF24150F);
const Color mutedBrown = Color(0xFF7D6F68);
const Color cardWhite = Color(0xFFFFFFFF);
const Color borderColor = Color(0xFFE8DED3);

class MorrowCoffeeApp extends StatelessWidget {
  const MorrowCoffeeApp({super.key});

  @override
  Widget build(BuildContext context) {
    final uri = Uri.base;
    final rawTable = uri.queryParameters['table'];

    final tableNumber =
        rawTable != null &&
            RegExp(r'^\d{1,2}$').hasMatch(rawTable) &&
            int.parse(rawTable) >= 1 &&
            int.parse(rawTable) <= 6
        ? int.parse(rawTable).toString().padLeft(2, '0')
        : null;

    return MaterialApp(
      title: 'MORROW COFFEE',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        scaffoldBackgroundColor: cream,
        colorScheme: ColorScheme.fromSeed(seedColor: darkBrown, surface: cream),
        fontFamily: 'Arial',
      ),

      // Android scan QR terlebih dahulu.
      // Web tetap menggunakan parameter URL ?table=01 sampai ?table=06.
      home: kIsWeb
          ? HomeMenuScreen(tableNumber: tableNumber)
          : const QRScannerScreen(),
    );
  }
}

class QRScannerScreen extends StatefulWidget {
  const QRScannerScreen({super.key});

  @override
  State<QRScannerScreen> createState() => _QRScannerScreenState();
}

class _QRScannerScreenState extends State<QRScannerScreen> {
  bool _hasScanned = false;

  static const bool _emulatorSim = bool.fromEnvironment('EMULATOR_QR_SIM');

  Timer? _scanTimer;

  @override
  void initState() {
    super.initState();

    if (_emulatorSim) {
      _scanTimer = Timer(const Duration(seconds: 5), () {
        if (!mounted || _hasScanned) return;

        _hasScanned = true;

        Navigator.of(context).pushReplacement(
          MaterialPageRoute<void>(
            builder: (_) => const HomeMenuScreen(tableNumber: '03'),
          ),
        );
      });
    }
  }

  @override
  void dispose() {
    _scanTimer?.cancel();
    super.dispose();
  }

  void _onDetect(BarcodeCapture capture) {
    if (_hasScanned) return;

    for (final barcode in capture.barcodes) {
      final value = barcode.rawValue;

      if (value == null || value.isEmpty) continue;

      final uri = Uri.tryParse(value);
      final rawTable = uri?.queryParameters['table'];

      if (rawTable == null || !RegExp(r'^\d{1,2}$').hasMatch(rawTable)) {
        continue;
      }

      final number = int.parse(rawTable);

      if (number < 1 || number > 6) continue;

      _hasScanned = true;
      final tableNumber = number.toString().padLeft(2, '0');

      Navigator.of(context).pushReplacement(
        MaterialPageRoute<void>(
          builder: (_) => HomeMenuScreen(tableNumber: tableNumber),
        ),
      );

      return;
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: cream,
      appBar: AppBar(
        backgroundColor: cream,
        foregroundColor: darkBrown,
        elevation: 0,
        title: const Text(
          'MORROW COFFEE',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        centerTitle: true,
      ),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            children: [
              const SizedBox(height: 20),
              const Text(
                'Scan QR Meja',
                style: TextStyle(
                  color: darkBrown,
                  fontSize: 24,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 8),
              const Text(
                'Arahkan kamera ke QR Code meja 01–06 '
                'untuk membuka menu MORROW COFFEE.',
                textAlign: TextAlign.center,
                style: TextStyle(color: mutedBrown, fontSize: 14),
              ),
              const SizedBox(height: 30),

              Expanded(
                child: _emulatorSim
                    ? Center(
                        child: Image.asset(
                          'assets/qr_codes_lokal/morrow_table_03.png',
                          fit: BoxFit.contain,
                        ),
                      )
                    : ClipRRect(
                        borderRadius: BorderRadius.circular(20),
                        child: MobileScanner(onDetect: _onDetect),
                      ),
              ),

              const SizedBox(height: 20),
              const Text(
                'Posisikan QR Code di dalam area kamera.',
                textAlign: TextAlign.center,
                style: TextStyle(color: mutedBrown, fontSize: 12),
              ),
              const SizedBox(height: 20),
            ],
          ),
        ),
      ),
    );
  }
}

class CoffeeProduct {
  final String name;
  final String price;
  final String imageUrl;
  final String category;
  int get priceValue {
    return int.parse(price.replaceAll(RegExp(r'[^0-9]'), ''));
  }

  const CoffeeProduct({
    required this.name,
    required this.price,
    required this.imageUrl,
    required this.category,
  });
}

const List<CoffeeProduct> products = [
  CoffeeProduct(
    name: 'Americano',
    price: 'Rp 20.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Americano.jpg',
  ),
  CoffeeProduct(
    name: 'Expreso',
    price: 'Rp 15.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Expreso.jpg',
  ),
  CoffeeProduct(
    name: 'Vanila Latte',
    price: 'Rp 28.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Vanila Latte.jpg',
  ),
  CoffeeProduct(
    name: 'Cappuccino',
    price: 'Rp 28.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Cappucino.jpg',
  ),
  CoffeeProduct(
    name: 'Caramel Macchiato',
    price: 'Rp 28.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Caramel Macchiato.jpg',
  ),
  CoffeeProduct(
    name: 'Kopi Susu Gula Aren',
    price: 'Rp 28.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Kopi Susu Gula Aren.jpg',
  ),
  CoffeeProduct(
    name: 'Flat White',
    price: 'Rp 28.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Flat White.jpg',
  ),
  CoffeeProduct(
    name: 'Hazelnut Latte',
    price: 'Rp 28.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Hazelnut.jpg',
  ),
  CoffeeProduct(
    name: 'Affogato',
    price: 'Rp 30.000',
    category: 'Coffee',
    imageUrl: 'assets/images/Affogato.jpg',
  ),

  CoffeeProduct(
    name: 'Matcha Latte',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Matcha Latte.jpg',
  ),
  CoffeeProduct(
    name: 'Red Velvet Latte',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Red Velvet Latte.jpg',
  ),
  CoffeeProduct(
    name: 'Taro Latte',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Taro Latte.jpg',
  ),
  CoffeeProduct(
    name: 'Thai Tea',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Thai Tea.jpg',
  ),
  CoffeeProduct(
    name: 'Classic Chocolate',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Classic Chocolate.jpg',
  ),
  CoffeeProduct(
    name: 'Lychee Tea',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Lychee Tea.jpg',
  ),
  CoffeeProduct(
    name: 'Peach Tea',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Peach Tea.jpg',
  ),
  CoffeeProduct(
    name: 'Lemon Squash',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Lemon Squash.jpg',
  ),
  CoffeeProduct(
    name: 'Virgin Mojito',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Virgin Mojito.jpg',
  ),
  CoffeeProduct(
    name: 'Charcoal Latte',
    price: 'Rp 33.000',
    category: 'Non-coffee',
    imageUrl: 'assets/images/Charcoal Latte.jpg',
  ),
  CoffeeProduct(
    name: 'Butter Croissant',
    price: 'Rp 26.000',
    category: 'Bites',
    imageUrl: 'assets/images/Butter Croissant.jpg',
  ),
  CoffeeProduct(
    name: 'Cinnamon Roll',
    price: 'Rp 28.000',
    category: 'Bites',
    imageUrl: 'assets/images/Cinnamon Roll.jpg',
  ),
];

class HomeMenuScreen extends StatefulWidget {
  final String? tableNumber;

  const HomeMenuScreen({super.key, this.tableNumber});

  @override
  State<HomeMenuScreen> createState() => _HomeMenuScreenState();
}

class _HomeMenuScreenState extends State<HomeMenuScreen> {
  String selectedCategory = 'All';
  String searchQuery = '';

  int selectedNavigation = 0;

  bool isCheckoutPage = false;
  String selectedPaymentMethod = 'Transfer Bank - BCA';

  final Map<CoffeeProduct, int> cartItems = {};

  int get cartCount {
    return cartItems.values.fold(0, (total, quantity) => total + quantity);
  }

  final TextEditingController searchController = TextEditingController();

  final List<String> categories = ['All', 'Coffee', 'Non-coffee', 'Bites'];

  @override
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  List<CoffeeProduct> get filteredProducts {
    return products.where((product) {
      final matchesCategory =
          selectedCategory == 'All' || product.category == selectedCategory;

      final matchesSearch = product.name.toLowerCase().contains(
        searchQuery.toLowerCase(),
      );

      return matchesCategory && matchesSearch;
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: isCheckoutPage
                  ? _buildCheckoutPage()
                  : selectedNavigation == 2
                  ? _buildCartPage()
                  : CustomScrollView(
                      slivers: [
                        SliverToBoxAdapter(
                          child: Padding(
                            padding: const EdgeInsets.fromLTRB(14, 14, 14, 0),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                _buildHeader(),
                                const SizedBox(height: 15),
                                _buildSearchBar(),
                                const SizedBox(height: 10),
                                _buildCategories(),
                                const SizedBox(height: 12),
                                _buildSectionTitle(),
                                const SizedBox(height: 9),
                              ],
                            ),
                          ),
                        ),
                        SliverPadding(
                          padding: const EdgeInsets.fromLTRB(14, 0, 14, 18),
                          sliver: SliverGrid(
                            delegate: SliverChildBuilderDelegate((
                              context,
                              index,
                            ) {
                              final product = filteredProducts[index];

                              return ProductCard(
                                product: product,
                                onAdd: () {
                                  setState(() {
                                    cartItems.update(
                                      product,
                                      (quantity) => quantity + 1,
                                      ifAbsent: () => 1,
                                    );
                                  });

                                  ScaffoldMessenger.of(context)
                                    ..hideCurrentSnackBar()
                                    ..showSnackBar(
                                      SnackBar(
                                        content: Text(
                                          '${product.name} ditambahkan',
                                        ),
                                        duration: const Duration(seconds: 1),
                                        behavior: SnackBarBehavior.floating,
                                      ),
                                    );
                                },
                              );
                            }, childCount: filteredProducts.length),
                            gridDelegate:
                                const SliverGridDelegateWithFixedCrossAxisCount(
                                  crossAxisCount: 2,
                                  crossAxisSpacing: 10,
                                  mainAxisSpacing: 12,
                                  childAspectRatio: 0.70,
                                ),
                          ),
                        ),
                      ],
                    ),
            ),
            _buildBottomNavigation(),
          ],
        ),
      ),
    );
  }

  Widget _buildHeader() {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        const Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Good morning',
                style: TextStyle(
                  color: mutedBrown,
                  fontSize: 10,
                  fontWeight: FontWeight.w400,
                ),
              ),
              SizedBox(height: 2),
              Text(
                'What can we make you?',
                style: TextStyle(
                  color: darkBrown,
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.5,
                ),
              ),
            ],
          ),
        ),
        InkWell(
          onTap: () {
            ScaffoldMessenger.of(context).showSnackBar(
              const SnackBar(
                content: Text(
                  'Pemindaian QR meja akan kita tambahkan berikutnya.',
                ),
              ),
            );
          },
          borderRadius: BorderRadius.circular(30),
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 7),
            decoration: BoxDecoration(
              color: darkBrown,
              borderRadius: BorderRadius.circular(30),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(Icons.location_on_outlined, size: 12, color: cream),
                SizedBox(width: 4),
                Text(
                  widget.tableNumber == null
                      ? 'Scan Table QR'
                      : 'Table ${widget.tableNumber}',
                  style: TextStyle(
                    color: cream,
                    fontSize: 10,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildSearchBar() {
    return Container(
      height: 42,
      padding: const EdgeInsets.symmetric(horizontal: 11),
      decoration: BoxDecoration(
        color: cardWhite,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: borderColor),
      ),
      child: Row(
        children: [
          const Icon(Icons.search, color: mutedBrown, size: 19),
          const SizedBox(width: 7),
          Expanded(
            child: TextField(
              controller: searchController,
              onChanged: (value) {
                setState(() {
                  searchQuery = value;
                });
              },
              style: const TextStyle(color: darkBrown, fontSize: 11),
              decoration: const InputDecoration(
                hintText: 'Search coffee, pastries...',
                hintStyle: TextStyle(color: mutedBrown, fontSize: 11),
                border: InputBorder.none,
                isDense: true,
                contentPadding: EdgeInsets.zero,
              ),
            ),
          ),
          IconButton(
            onPressed: () {
              showModalBottomSheet<void>(
                context: context,
                backgroundColor: cream,
                builder: (context) {
                  return const Padding(
                    padding: EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Filter menu',
                          style: TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                            color: darkBrown,
                          ),
                        ),
                        SizedBox(height: 12),
                        Text(
                          'Pilihan filter tambahan akan '
                          'dikembangkan berikutnya.',
                          style: TextStyle(color: mutedBrown),
                        ),
                        SizedBox(height: 20),
                      ],
                    ),
                  );
                },
              );
            },
            icon: const Icon(Icons.tune, size: 17, color: mutedBrown),
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 25, minHeight: 30),
          ),
        ],
      ),
    );
  }

  Widget _buildCategories() {
    return SizedBox(
      height: 30,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: categories.length,
        separatorBuilder: (_, _) => const SizedBox(width: 7),
        itemBuilder: (context, index) {
          final category = categories[index];
          final isSelected = selectedCategory == category;

          return InkWell(
            onTap: () {
              setState(() {
                selectedCategory = category;
              });
            },
            borderRadius: BorderRadius.circular(30),
            child: Container(
              alignment: Alignment.center,
              padding: const EdgeInsets.symmetric(horizontal: 13),
              decoration: BoxDecoration(
                color: isSelected ? darkBrown : cardWhite,
                borderRadius: BorderRadius.circular(30),
                border: Border.all(color: isSelected ? darkBrown : borderColor),
              ),
              child: Text(
                category,
                style: TextStyle(
                  color: isSelected ? cream : mutedBrown,
                  fontSize: 10,
                  fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
                ),
              ),
            ),
          );
        },
      ),
    );
  }

  Widget _buildSectionTitle() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        const Text(
          'Morrow favorites',
          style: TextStyle(
            color: darkBrown,
            fontSize: 14,
            fontWeight: FontWeight.w700,
            letterSpacing: -0.3,
          ),
        ),
        Text(
          '${filteredProducts.length} items',
          style: const TextStyle(color: mutedBrown, fontSize: 9),
        ),
      ],
    );
  }

  Widget _buildCartPage() {
    if (cartItems.isEmpty) {
      return const Center(
        child: Text(
          'Keranjang masih kosong',
          style: TextStyle(color: mutedBrown, fontSize: 16),
        ),
      );
    }

    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        const Text(
          'Keranjang Belanja',
          style: TextStyle(
            color: darkBrown,
            fontSize: 22,
            fontWeight: FontWeight.bold,
          ),
        ),
        const SizedBox(height: 16),
        ...cartItems.entries.map((entry) {
          final product = entry.key;
          final quantity = entry.value;

          return Card(
            color: cardWhite,
            child: ListTile(
              title: Text(product.name),
              subtitle: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text('Harga: ${product.price}'),
                  const SizedBox(height: 4),
                  Text(
                    'Subtotal: Rp ${(product.priceValue * quantity).toString().replaceAllMapped(RegExp(r'\B(?=(\d{3})+(?!\d))'), (match) => '.')}',
                    style: const TextStyle(
                      fontWeight: FontWeight.bold,
                      color: darkBrown,
                    ),
                  ),
                ],
              ),
              trailing: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  IconButton(
                    onPressed: () {
                      setState(() {
                        if (quantity > 1) {
                          cartItems[product] = quantity - 1;
                        } else {
                          cartItems.remove(product);
                        }
                      });
                    },
                    icon: const Icon(Icons.remove_circle_outline),
                  ),
                  Text('$quantity'),
                  IconButton(
                    onPressed: () {
                      setState(() {
                        cartItems[product] = quantity + 1;
                      });
                    },
                    icon: const Icon(Icons.add_circle_outline),
                  ),
                ],
              ),
            ),
          );
        }),
        const SizedBox(height: 20),
        Builder(
          builder: (context) {
            final totalHarga = cartItems.entries.fold<int>(
              0,
              (total, entry) => total + (entry.key.priceValue * entry.value),
            );

            final totalFormatted = totalHarga.toString().replaceAllMapped(
              RegExp(r'\B(?=(\d{3})+(?!\d))'),
              (match) => '.',
            );

            return Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                color: cardWhite,
                borderRadius: BorderRadius.circular(12),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  const Text(
                    'Total Harga',
                    style: TextStyle(
                      color: darkBrown,
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  Text(
                    'Rp $totalFormatted',
                    style: const TextStyle(
                      color: darkBrown,
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                ],
              ),
            );
          },
        ),

        const SizedBox(height: 20),
        SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: () {
              setState(() {
                isCheckoutPage = true;
              });
            },

            style: ElevatedButton.styleFrom(
              backgroundColor: darkBrown,
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 16),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
            child: const Text(
              'Checkout',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildCheckoutPage() {
    final totalHarga = cartItems.entries.fold<int>(
      0,
      (total, entry) => total + (entry.key.priceValue * entry.value),
    );

    final totalFormatted = totalHarga.toString().replaceAllMapped(
      RegExp(r'\B(?=(\d{3})+(?!\d))'),
      (match) => '.',
    );

    Widget sectionTitle(String title, String subtitle) {
      return Padding(
        padding: const EdgeInsets.only(top: 22, bottom: 10),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              title,
              style: const TextStyle(
                color: darkBrown,
                fontSize: 16,
                fontWeight: FontWeight.bold,
              ),
            ),
            const SizedBox(height: 3),
            Text(
              subtitle,
              style: const TextStyle(color: mutedBrown, fontSize: 12),
            ),
          ],
        ),
      );
    }

    Widget paymentOption(String method, IconData icon) {
      final isSelected = selectedPaymentMethod == method;

      return Container(
        margin: const EdgeInsets.only(bottom: 8),
        decoration: BoxDecoration(
          color: isSelected ? const Color(0xFFF3E7D8) : cardWhite,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(
            color: isSelected ? darkBrown : const Color(0xFFE9DFD4),
            width: isSelected ? 1.5 : 1,
          ),
        ),
        child: RadioListTile<String>(
          value: method,
          title: Text(
            method,
            style: TextStyle(
              color: darkBrown,
              fontSize: 14,
              fontWeight: isSelected ? FontWeight.w600 : FontWeight.normal,
            ),
          ),
          secondary: Icon(icon, color: darkBrown, size: 22),
          contentPadding: const EdgeInsets.symmetric(horizontal: 12),
          visualDensity: const VisualDensity(vertical: -2),
          activeColor: darkBrown,
        ),
      );
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
      children: [
        Row(
          children: [
            IconButton(
              onPressed: () {
                setState(() {
                  isCheckoutPage = false;
                });
              },
              icon: const Icon(
                Icons.arrow_back_ios_new,
                color: darkBrown,
                size: 20,
              ),
            ),
            const SizedBox(width: 4),
            const Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Checkout',
                    style: TextStyle(
                      color: darkBrown,
                      fontSize: 24,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  SizedBox(height: 3),
                  Text(
                    'Selesaikan pesanan favoritmu',
                    style: TextStyle(color: mutedBrown, fontSize: 12),
                  ),
                ],
              ),
            ),
            const Icon(Icons.coffee_outlined, color: darkBrown, size: 28),
          ],
        ),

        const SizedBox(height: 22),

        Container(
          padding: const EdgeInsets.all(20),
          decoration: BoxDecoration(
            color: darkBrown,
            borderRadius: BorderRadius.circular(18),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'TOTAL PEMBAYARAN',
                style: TextStyle(
                  color: Color(0xFFE9D8C5),
                  fontSize: 11,
                  letterSpacing: 1.2,
                  fontWeight: FontWeight.w600,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                'Rp $totalFormatted',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 28,
                  fontWeight: FontWeight.bold,
                ),
              ),
              const SizedBox(height: 12),
              Container(height: 1, color: Colors.white24),
              const SizedBox(height: 12),
              Row(
                children: [
                  const Icon(
                    Icons.receipt_long_outlined,
                    color: Color(0xFFE9D8C5),
                    size: 18,
                  ),
                  const SizedBox(width: 8),
                  Text(
                    '$cartCount item dalam pesanan',
                    style: const TextStyle(color: Colors.white70, fontSize: 12),
                  ),
                ],
              ),
            ],
          ),
        ),

        sectionTitle(
          'Metode Pembayaran',
          'Pilih cara pembayaran yang kamu inginkan',
        ),

        RadioGroup<String>(
          groupValue: selectedPaymentMethod,
          onChanged: (value) {
            if (value != null) {
              setState(() {
                selectedPaymentMethod = value;
              });
            }
          },
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              sectionTitle('Transfer Bank', 'Pilih bank yang ingin digunakan'),
              paymentOption('Transfer Bank - BCA', Icons.account_balance),
              paymentOption('Transfer Bank - Mandiri', Icons.account_balance),
              paymentOption('Transfer Bank - BNI', Icons.account_balance),
              paymentOption('Transfer Bank - BRI', Icons.account_balance),

              sectionTitle('QRIS', 'Simulasi pembayaran menggunakan QR'),
              paymentOption('QRIS', Icons.qr_code_2),

              sectionTitle('E-Wallet', 'Pilih dompet digital'),
              paymentOption('GoPay', Icons.account_balance_wallet_outlined),
              paymentOption('OVO', Icons.account_balance_wallet_outlined),
              paymentOption('DANA', Icons.account_balance_wallet_outlined),
              paymentOption('ShopeePay', Icons.account_balance_wallet_outlined),

              sectionTitle(
                'Pembayaran di Kasir',
                'Bayar langsung kepada kasir',
              ),
              paymentOption('Tunai di Kasir', Icons.payments_outlined),
            ],
          ),
        ),

        const SizedBox(height: 24),

        SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: () {
              ScaffoldMessenger.of(context)
                ..hideCurrentSnackBar()
                ..showSnackBar(
                  SnackBar(
                    content: Text('Metode dipilih: $selectedPaymentMethod'),
                    behavior: SnackBarBehavior.floating,
                  ),
                );
            },
            style: ElevatedButton.styleFrom(
              backgroundColor: darkBrown,
              foregroundColor: Colors.white,
              elevation: 0,
              padding: const EdgeInsets.symmetric(vertical: 17),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(14),
              ),
            ),
            child: const Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                Text(
                  'Buat Pesanan',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.bold),
                ),
                SizedBox(width: 10),
                Icon(Icons.arrow_forward, size: 19),
              ],
            ),
          ),
        ),

        const SizedBox(height: 12),

        const Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.lock_outline, size: 14, color: mutedBrown),
            SizedBox(width: 6),
          ],
        ),
      ],
    );
  }

  Widget _buildBottomNavigation() {
    final items = [
      const _NavigationItem(icon: Icons.home_outlined, label: 'Home'),
      const _NavigationItem(icon: Icons.receipt_long_outlined, label: 'Orders'),
      const _NavigationItem(icon: Icons.shopping_bag_outlined, label: 'Cart'),
      const _NavigationItem(icon: Icons.person_outline, label: 'Profile'),
    ];

    return Container(
      decoration: const BoxDecoration(
        color: cardWhite,
        border: Border(top: BorderSide(color: borderColor)),
      ),
      padding: const EdgeInsets.only(top: 8, bottom: 5),
      child: Row(
        children: List.generate(items.length, (index) {
          final item = items[index];
          final isSelected = selectedNavigation == index;

          return Expanded(
            child: InkWell(
              onTap: () {
                if (index == 2) {
                  setState(() {
                    selectedNavigation = 2;
                  });
                } else if (index == 0) {
                  setState(() {
                    selectedNavigation = 0;
                  });
                } else {
                  ScaffoldMessenger.of(context)
                    ..hideCurrentSnackBar()
                    ..showSnackBar(
                      SnackBar(
                        content: Text(
                          '${item.label} akan kita kembangkan berikutnya.',
                        ),
                        duration: const Duration(seconds: 1),
                      ),
                    );
                }
              },

              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Stack(
                    clipBehavior: Clip.none,
                    children: [
                      Icon(
                        item.icon,
                        size: 19,
                        color: isSelected ? darkBrown : mutedBrown,
                      ),
                      if (index == 2 && cartCount > 0)
                        Positioned(
                          top: -5,
                          right: -9,
                          child: Container(
                            padding: const EdgeInsets.all(3),
                            decoration: const BoxDecoration(
                              color: Color(0xFFC77A36),
                              shape: BoxShape.circle,
                            ),
                            child: Text(
                              '$cartCount',
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 8,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: 4),
                  Text(
                    item.label,
                    style: TextStyle(
                      color: isSelected ? darkBrown : mutedBrown,
                      fontSize: 9,
                      fontWeight: isSelected
                          ? FontWeight.w600
                          : FontWeight.w400,
                    ),
                  ),
                ],
              ),
            ),
          );
        }),
      ),
    );
  }
}

class _NavigationItem {
  final IconData icon;
  final String label;

  const _NavigationItem({required this.icon, required this.label});
}

class ProductCard extends StatelessWidget {
  final CoffeeProduct product;
  final VoidCallback onAdd;

  const ProductCard({super.key, required this.product, required this.onAdd});

  @override
  Widget build(BuildContext context) {
    return Container(
      clipBehavior: Clip.antiAlias,
      decoration: BoxDecoration(
        color: cardWhite,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: borderColor),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            flex: 6,
            child: SizedBox(
              width: double.infinity,
              child: Image.asset(
                product.imageUrl,
                fit: BoxFit.cover,
                errorBuilder: (context, error, stackTrace) {
                  return Container(
                    color: const Color(0xFFE8DED3),
                    child: const Center(
                      child: Icon(Icons.coffee, size: 35, color: mutedBrown),
                    ),
                  );
                },
              ),
            ),
          ),
          Expanded(
            flex: 4,
            child: Padding(
              padding: const EdgeInsets.fromLTRB(8, 6, 6, 6),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    product.name,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: darkBrown,
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const Spacer(),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          product.price,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: Color(0xFF80513A),
                            fontSize: 9,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      const SizedBox(width: 3),
                      Material(
                        color: darkBrown,
                        shape: const CircleBorder(),
                        child: InkWell(
                          customBorder: const CircleBorder(),
                          onTap: onAdd,
                          child: const SizedBox(
                            width: 24,
                            height: 24,
                            child: Icon(
                              Icons.add,
                              size: 15,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
