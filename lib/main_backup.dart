import 'package:flutter/material.dart';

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
      home: HomeMenuScreen(tableNumber: tableNumber),
    );
  }
}

class CoffeeProduct {
  final String name;
  final String price;
  final String imageUrl;
  final String category;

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
  int cartCount = 0;

  final TextEditingController searchController = TextEditingController();

  final List<String> categories = ['All', 'Coffee', 'Non-coffee', 'Bites'];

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
  void dispose() {
    searchController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: CustomScrollView(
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
                      delegate: SliverChildBuilderDelegate((context, index) {
                        final product = filteredProducts[index];

                        return ProductCard(
                          product: product,
                          onAdd: () {
                            setState(() {
                              cartCount++;
                            });

                            ScaffoldMessenger.of(context)
                              ..hideCurrentSnackBar()
                              ..showSnackBar(
                                SnackBar(
                                  content: Text('${product.name} ditambahkan'),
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
                setState(() {
                  selectedNavigation = index;
                });

                if (index != 0) {
                  ScaffoldMessenger.of(context).showSnackBar(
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
