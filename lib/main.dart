import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import 'config/api_config.dart';

final FlutterLocalNotificationsPlugin localNotifications =
    FlutterLocalNotificationsPlugin();

const AndroidNotificationChannel notificationChannel =
    AndroidNotificationChannel(
      'morrow_coffee_channel',
      'MORROW COFFEE Notifications',
      description: 'Notifikasi pesanan MORROW COFFEE',
      importance: Importance.max,
    );

Future<void> initializeLocalNotifications() async {
  const AndroidInitializationSettings androidSettings =
      AndroidInitializationSettings('@mipmap/ic_launcher');

  const InitializationSettings settings = InitializationSettings(
    android: androidSettings,
  );

  await localNotifications.initialize(settings: settings);

  await localNotifications
      .resolvePlatformSpecificImplementation<
        AndroidFlutterLocalNotificationsPlugin
      >()
      ?.createNotificationChannel(notificationChannel);
}

Future<void> showLocalNotification(RemoteMessage message) async {
  final title = message.notification?.title ?? 'MORROW COFFEE';
  final body = message.notification?.body ?? 'Ada informasi terbaru.';

  await localNotifications.show(
    id: message.hashCode,
    title: title,
    body: body,
    notificationDetails: NotificationDetails(
      android: AndroidNotificationDetails(
        notificationChannel.id,
        notificationChannel.name,
        channelDescription: notificationChannel.description,
        importance: Importance.max,
        priority: Priority.high,
        icon: '@mipmap/ic_launcher',
      ),
    ),
  );
}

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  await Firebase.initializeApp();
  await initializeLocalNotifications();
}

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  await Firebase.initializeApp();

  await initializeLocalNotifications();

  FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);

  runApp(const MorrowCoffeeApp());

  unawaited(_initializeFirebaseMessaging());
}

Future<void> _initializeFirebaseMessaging() async {
  try {
    final messaging = FirebaseMessaging.instance;

    final settings = await messaging
        .requestPermission(alert: true, badge: true, sound: true)
        .timeout(const Duration(seconds: 15));

    debugPrint('FCM Permission: ${settings.authorizationStatus}');

    final token = await messaging.getToken().timeout(
      const Duration(seconds: 15),
    );

    // Jangan mencetak token lengkap ke terminal.
    debugPrint('FCM TOKEN EMULATOR: $token');

    FirebaseMessaging.onMessage.listen((RemoteMessage message) async {
      debugPrint('FCM Message: ${message.notification?.title}');
      debugPrint('FCM Body: ${message.notification?.body}');

      await showLocalNotification(message);
    });
  } catch (e) {
    debugPrint('FCM Initialization Error: $e');
  }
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

      routes: {
        '/': (context) => const QRScannerScreen(),

        '/home': (context) {
          final routeTableNumber =
              ModalRoute.of(context)!.settings.arguments as String? ??
              tableNumber;

          return HomeMenuScreen(tableNumber: routeTableNumber, initialPage: 0);
        },

        '/orders': (context) {
          final tableNumber =
              ModalRoute.of(context)!.settings.arguments as String?;

          return HomeMenuScreen(tableNumber: tableNumber, initialPage: 1);
        },

        '/cart': (context) {
          final tableNumber =
              ModalRoute.of(context)!.settings.arguments as String?;

          return HomeMenuScreen(tableNumber: tableNumber, initialPage: 2);
        },

        '/checkout': (context) {
          final tableNumber =
              ModalRoute.of(context)!.settings.arguments as String?;

          return HomeMenuScreen(tableNumber: tableNumber, startCheckout: true);
        },

        '/payment-va': (context) {
          final args =
              ModalRoute.of(context)!.settings.arguments
                  as Map<String, dynamic>;

          return VirtualAccountPage(
            bank: args['bank'] as String,
            virtualAccount: args['virtualAccount'] as String,
            totalHarga: args['totalHarga'] as int,
            onPaymentConfirmed: args['onPaymentConfirmed'] as VoidCallback,
          );
        },

        '/payment-ewallet': (context) {
          final args =
              ModalRoute.of(context)!.settings.arguments
                  as Map<String, dynamic>;

          return EWalletPaymentPage(
            metode: args['metode'] as String,
            totalHarga: args['totalHarga'] as int,
            onPaymentConfirmed: args['onPaymentConfirmed'] as VoidCallback,
          );
        },

        '/payment-qris': (context) {
          final args =
              ModalRoute.of(context)!.settings.arguments
                  as Map<String, dynamic>;

          return QRISPaymentPage(
            totalHarga: args['totalHarga'] as int,
            onPaymentConfirmed: args['onPaymentConfirmed'] as VoidCallback,
          );
        },

        '/product-detail': (context) {
          final product =
              ModalRoute.of(context)!.settings.arguments as CoffeeProduct;

          return ProductDetailPage(product: product);
        },
      },

      // Android scan QR terlebih dahulu.
      // Web tetap menggunakan parameter URL ?table=01 sampai ?table=06.
      initialRoute: kIsWeb ? '/home' : '/',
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

  Future<bool> _createTableSession(int tableNumber) async {
    try {
      // Ambil FCM Token perangkat.
      final fcmToken = await FirebaseMessaging.instance.getToken();

      final response = await http
          .post(
            Uri.parse(ApiConfig.validateTable),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'table_number': tableNumber,
              'fcm_token': fcmToken,
            }),
          )
          .timeout(const Duration(seconds: 15));

      final data = jsonDecode(response.body);

      if (response.statusCode == 200 && data['success'] == true) {
        final prefs = await SharedPreferences.getInstance();

        await prefs.setString('session_token', data['session_token']);

        await prefs.setString('session_id', data['session_id'].toString());

        await prefs.setString(
          'table_number',
          tableNumber.toString().padLeft(2, '0'),
        );

        return true;
      }

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(data['message'] ?? 'Gagal membuat sesi meja.'),
          ),
        );
      }

      return false;
    } catch (e) {
      debugPrint('Create table session error: $e');

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Tidak dapat terhubung ke server.')),
        );
      }

      return false;
    }
  }

  static const bool _emulatorSim = bool.fromEnvironment('EMULATOR_QR_SIM');

  Timer? _scanTimer;

  @override
  void initState() {
    super.initState();

    if (_emulatorSim) {
      _scanTimer = Timer(const Duration(seconds: 5), () async {
        if (!mounted || _hasScanned) return;

        _hasScanned = true;

        final success = await _createTableSession(3);

        if (!mounted) return;

        if (success) {
          Navigator.of(context).pushReplacementNamed('/home', arguments: '03');
        } else {
          _hasScanned = false;
        }
      });
    }
  }

  @override
  void dispose() {
    _scanTimer?.cancel();
    super.dispose();
  }

  Future<void> _onDetect(BarcodeCapture capture) async {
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

      final success = await _createTableSession(number);

      if (!mounted) return;

      if (success) {
        final tableNumber = number.toString().padLeft(2, '0');

        Navigator.of(context)
            .pushReplacementNamed('/home', arguments: tableNumber);
      } else {
        _hasScanned = false;
      }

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

class MorrowAppState {
  final Map<CoffeeProduct, int> cartItems = {};

  final List<Map<String, dynamic>> orderHistory = [];
}

final MorrowAppState appState = MorrowAppState();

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
  final int initialPage;
  final bool startCheckout;

  const HomeMenuScreen({
    super.key,
    this.tableNumber,
    this.initialPage = 0,
    this.startCheckout = false,
  });

  @override
  State<HomeMenuScreen> createState() => _HomeMenuScreenState();
}

class _HomeMenuScreenState extends State<HomeMenuScreen> {
  String selectedCategory = 'All';
  String searchQuery = '';

  late int selectedNavigation;

  @override
  void initState() {
    super.initState();
    selectedNavigation = widget.initialPage;
    isCheckoutPage = widget.startCheckout;

    if (widget.initialPage == 1) {
      _loadOrders();
    }
  }

  bool get _qrLocked => kIsWeb && widget.tableNumber == null;

  void _showQrRequired() {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        const SnackBar(
          content: Text('Silakan scan QR terlebih dahulu.'),
          duration: Duration(seconds: 2),
          behavior: SnackBarBehavior.floating,
        ),
      );
  }

  bool isCheckoutPage = false;
  String selectedPaymentMethod = 'Transfer Bank - BCA';

  Map<CoffeeProduct, int> get cartItems => appState.cartItems;

  List<Map<String, dynamic>> get orderHistory => appState.orderHistory;

  List<Map<String, dynamic>> _apiOrders = [];
  bool _isLoadingOrders = false;
  String? _ordersError;

  Future<void> _loadOrders() async {
    if (_qrLocked) return;

    setState(() {
      _isLoadingOrders = true;
      _ordersError = null;
    });

    try {
      final prefs = await SharedPreferences.getInstance();
      final sessionToken = prefs.getString('session_token');

      if (sessionToken == null || sessionToken.isEmpty) {
        throw Exception('Sesi meja tidak ditemukan. Silakan scan QR kembali.');
      }

      final response = await http
          .post(
            Uri.parse(ApiConfig.getOrders),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({'session_token': sessionToken}),
          )
          .timeout(const Duration(seconds: 20));

      final data = jsonDecode(response.body);

      if (response.statusCode != 200 || data['success'] != true) {
        throw Exception(data['message'] ?? 'Gagal mengambil riwayat pesanan.');
      }

      final List<dynamic> orders = data['orders'] ?? [];

      if (!mounted) return;

      setState(() {
        _apiOrders = orders
            .map((order) => Map<String, dynamic>.from(order))
            .toList();
        _isLoadingOrders = false;
      });
    } catch (e) {
      if (!mounted) return;

      setState(() {
        _ordersError = e.toString();
        _isLoadingOrders = false;
      });
    }
  }

  int get cartCount {
    return cartItems.values.fold(0, (total, quantity) => total + quantity);
  }

  Future<bool> _saveCurrentOrder() async {
    if (cartItems.isEmpty) return false;

    try {
      final prefs = await SharedPreferences.getInstance();
      final sessionToken = prefs.getString('session_token');

      if (sessionToken == null || sessionToken.isEmpty) {
        throw Exception('Sesi meja tidak ditemukan. Silakan scan QR kembali.');
      }

      final orderItems = cartItems.entries.map((entry) {
        return {
          'name': entry.key.name,
          'quantity': entry.value,
          'price': entry.key.priceValue,
        };
      }).toList();

      final response = await http
          .post(
            Uri.parse(ApiConfig.createOrder),
            headers: {'Content-Type': 'application/json'},
            body: jsonEncode({
              'session_token': sessionToken,
              'payment_method': selectedPaymentMethod,
              'items': orderItems,
            }),
          )
          .timeout(const Duration(seconds: 20));

      final data = jsonDecode(response.body);

      if (response.statusCode != 200 || data['success'] != true) {
        throw Exception(data['message'] ?? 'Pesanan gagal disimpan.');
      }

      final total = cartItems.entries.fold<double>(
        0,
        (sum, entry) => sum + (entry.key.priceValue * entry.value),
      );

      orderHistory.add({
        'items': orderItems,
        'total': total,
        'paymentMethod': selectedPaymentMethod,
        'status': 'Menunggu Konfirmasi',
      });

      return true;
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Gagal menyimpan pesanan: $e'),
            duration: const Duration(seconds: 4),
          ),
        );
      }

      return false;
    }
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
      drawer: Drawer(
        backgroundColor: cream,
        child: ListView(
          padding: EdgeInsets.zero,
          children: [
            DrawerHeader(
              decoration: const BoxDecoration(color: darkBrown),
              child: const Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisAlignment: MainAxisAlignment.end,
                children: [
                  Icon(Icons.coffee, color: cream, size: 35),
                  SizedBox(height: 10),
                  Text(
                    'MORROW COFFEE',
                    style: TextStyle(
                      color: cream,
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  Text(
                    'Coffee Ordering Application',
                    style: TextStyle(color: Colors.white70, fontSize: 12),
                  ),
                ],
              ),
            ),
            ExpansionTile(
              leading: const Icon(Icons.info_outline, color: darkBrown),
              title: const Text('About App'),
              iconColor: darkBrown,
              collapsedIconColor: darkBrown,
              children: const [
                Padding(
                  padding: EdgeInsets.fromLTRB(16, 0, 16, 16),
                  child: Text(
                    'MORROW COFFEE merupakan coffee shop yang menghadirkan perpaduan cita rasa kopi berkualitas, suasana yang nyaman, dan pilihan menu yang beragam. Kami berkomitmen memberikan pengalaman menikmati kopi yang berkesan melalui setiap sajian yang dihadirkan.',
                    textAlign: TextAlign.start,
                    style: TextStyle(
                      color: darkBrown,
                      height: 1.5,
                      fontSize: 13,
                    ),
                  ),
                ),
              ],
            ),

            ExpansionTile(
              leading: const Icon(Icons.location_on_outlined, color: darkBrown),
              title: const Text('Location'),
              iconColor: darkBrown,
              collapsedIconColor: darkBrown,
              children: const [
                Padding(
                  padding: EdgeInsets.fromLTRB(16, 0, 16, 16),
                  child: Text(
                    'Jl. Mandiangin No. 15, Banjarmasin',
                    style: TextStyle(
                      color: darkBrown,
                      height: 1.5,
                      fontSize: 13,
                    ),
                  ),
                ),
              ],
            ),
            ExpansionTile(
              leading: const Icon(Icons.access_time, color: darkBrown),
              title: const Text('Operating Hours'),
              iconColor: darkBrown,
              collapsedIconColor: darkBrown,
              children: const [
                Padding(
                  padding: EdgeInsets.fromLTRB(16, 0, 16, 16),
                  child: Text(
                    'Every Day\n09.00 – 00.00 WITA',
                    style: TextStyle(
                      color: darkBrown,
                      height: 1.5,
                      fontSize: 13,
                    ),
                  ),
                ),
              ],
            ),
            ExpansionTile(
              leading: const Icon(Icons.camera_alt_outlined, color: darkBrown),
              title: const Text('Instagram'),
              iconColor: darkBrown,
              collapsedIconColor: darkBrown,
              children: const [
                Padding(
                  padding: EdgeInsets.fromLTRB(16, 0, 16, 16),
                  child: Text(
                    '@morrowcoffee.official',
                    style: TextStyle(
                      color: darkBrown,
                      fontSize: 13,
                      height: 1.5,
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: isCheckoutPage
                  ? _buildCheckoutPage()
                  : selectedNavigation == 1
                  ? _buildOrdersPage()
                  : selectedNavigation == 2
                  ? _buildCartPage()
                  : Center(
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 1180),
                        child: CustomScrollView(
                          slivers: [
                            SliverToBoxAdapter(
                              child: Padding(
                                padding: const EdgeInsets.fromLTRB(
                                  14,
                                  14,
                                  14,
                                  0,
                                ),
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
                                      if (_qrLocked) {
                                        _showQrRequired();
                                        return;
                                      }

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
                                            duration: const Duration(
                                              seconds: 1,
                                            ),
                                            behavior: SnackBarBehavior.floating,
                                          ),
                                        );
                                    },

                                    onTap: () {
                                      if (_qrLocked) {
                                        _showQrRequired();
                                        return;
                                      }

                                      Navigator.pushNamed(
                                        context,
                                        '/product-detail',
                                        arguments: product,
                                      );
                                    },
                                  );
                                }, childCount: filteredProducts.length),
                                gridDelegate:
                                    const SliverGridDelegateWithMaxCrossAxisExtent(
                                      maxCrossAxisExtent: 200,
                                      crossAxisSpacing: 12,
                                      mainAxisSpacing: 12,
                                      childAspectRatio: 0.88,
                                    ),
                              ),
                            ),
                          ],
                        ),
                      ),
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
      children: [
        Builder(
          builder: (context) => IconButton(
            onPressed: () {
              Scaffold.of(context).openDrawer();
            },
            icon: const Icon(Icons.menu, color: darkBrown, size: 23),
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 32, minHeight: 32),
          ),
        ),
        const SizedBox(width: 5),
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
            Navigator.of(context).pushReplacement(
              MaterialPageRoute<void>(
                builder: (context) => const QRScannerScreen(),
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
              readOnly: _qrLocked,
              onTap: () {
                if (_qrLocked) {
                  _showQrRequired();
                }
              },
              onChanged: (value) {
                if (_qrLocked) {
                  _showQrRequired();
                  return;
                }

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
              if (_qrLocked) {
                _showQrRequired();
                return;
              }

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
    if (_qrLocked) {
      return const Center(
        child: Text(
          'Silakan scan barcode terlebih dahulu untuk membuka keranjang.',
          textAlign: TextAlign.center,
          style: TextStyle(color: mutedBrown, fontSize: 14),
        ),
      );
    }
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
              Navigator.pushNamed(
                context,
                '/checkout',
                arguments: widget.tableNumber,
              );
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

  Widget _buildOrdersPage() {
    if (_qrLocked) {
      return const Center(
        child: Text(
          'Silakan scan barcode terlebih dahulu untuk melihat pesanan.',
          textAlign: TextAlign.center,
          style: TextStyle(color: mutedBrown, fontSize: 14),
        ),
      );
    }

    if (_isLoadingOrders) {
      return const Center(child: CircularProgressIndicator(color: darkBrown));
    }

    if (_ordersError != null) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                'Gagal memuat riwayat pesanan.\n$_ordersError',
                textAlign: TextAlign.center,
                style: const TextStyle(color: mutedBrown),
              ),
              const SizedBox(height: 12),
              ElevatedButton(
                onPressed: _loadOrders,
                child: const Text('Coba Lagi'),
              ),
            ],
          ),
        ),
      );
    }

    if (_apiOrders.isEmpty) {
      return Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text(
              'Belum ada riwayat pesanan.',
              style: TextStyle(color: mutedBrown, fontSize: 14),
            ),
            const SizedBox(height: 12),
            TextButton(onPressed: _loadOrders, child: const Text('Muat Ulang')),
          ],
        ),
      );
    }

    String formatRupiah(dynamic value) {
      final amount = (value as num?)?.toInt() ?? 0;
      return amount.toString().replaceAllMapped(
        RegExp(r'\B(?=(\d{3})+(?!\d))'),
        (match) => '.',
      );
    }

    String statusLabel(String? status) {
      switch (status?.toLowerCase()) {
        case 'pending':
          return 'Menunggu Konfirmasi';
        case 'confirmed':
          return 'Dikonfirmasi';
        case 'preparing':
          return 'Sedang Disiapkan';
        case 'ready':
          return 'Siap Disajikan';
        case 'completed':
          return 'Selesai';
        case 'cancelled':
          return 'Dibatalkan';
        default:
          return status ?? 'Tidak diketahui';
      }
    }

    return RefreshIndicator(
      onRefresh: _loadOrders,
      color: darkBrown,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Riwayat Pesanan',
                style: TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.bold,
                  color: darkBrown,
                ),
              ),
              IconButton(
                onPressed: _loadOrders,
                icon: const Icon(Icons.refresh, color: darkBrown),
                tooltip: 'Muat ulang',
              ),
            ],
          ),
          const SizedBox(height: 16),

          ..._apiOrders.map((order) {
            final items = order['items'] as List<dynamic>? ?? [];

            final total = formatRupiah(order['total_amount']);
            final orderNumber = order['order_number'] ?? '-';
            final tableName = order['table_name'] ?? '-';
            final status = statusLabel(order['status']?.toString());

            return Card(
              color: cardWhite,
              margin: const EdgeInsets.only(bottom: 14),
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Pesanan MORROW COFFEE',
                      style: TextStyle(
                        fontWeight: FontWeight.bold,
                        fontSize: 16,
                        color: darkBrown,
                      ),
                    ),
                    const SizedBox(height: 8),

                    Text(
                      'No. Pesanan: $orderNumber',
                      style: const TextStyle(color: mutedBrown, fontSize: 12),
                    ),
                    Text(
                      'Meja: $tableName',
                      style: const TextStyle(color: mutedBrown, fontSize: 12),
                    ),

                    const Divider(height: 20),

                    ...items.map((itemData) {
                      final item = Map<String, dynamic>.from(itemData);
                      final name = item['product_name'] ?? '-';
                      final quantity = (item['quantity'] as num?)?.toInt() ?? 0;
                      final subtotal =
                          item['subtotal'] ??
                          ((item['unit_price'] as num? ?? 0) * quantity);

                      return Padding(
                        padding: const EdgeInsets.only(bottom: 8),
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Expanded(child: Text('$name x $quantity')),
                            Text('Rp${formatRupiah(subtotal)}'),
                          ],
                        ),
                      );
                    }),

                    const Divider(height: 20),

                    Text(
                      'Total: Rp$total',
                      style: const TextStyle(
                        fontWeight: FontWeight.bold,
                        color: darkBrown,
                      ),
                    ),

                    const SizedBox(height: 10),

                    Text(
                      'Status: $status',
                      style: const TextStyle(
                        color: Color(0xFFC77A36),
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ],
                ),
              ),
            );
          }),
        ],
      ),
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
                Navigator.pop(context);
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
            ],
          ),
        ),

        const SizedBox(height: 24),

        SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: () {
              if (selectedPaymentMethod.isEmpty) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text(
                      'Silakan pilih metode pembayaran terlebih dahulu.',
                    ),
                    behavior: SnackBarBehavior.floating,
                  ),
                );
                return;
              }

              final totalHarga = cartItems.entries.fold<int>(
                0,
                (total, entry) => total + (entry.key.priceValue * entry.value),
              );

              if (selectedPaymentMethod.startsWith('Transfer Bank - ')) {
                final bank = selectedPaymentMethod.replaceFirst(
                  'Transfer Bank - ',
                  '',
                );

                final nomorVA = switch (bank) {
                  'BCA' => '8801202610000001',
                  'Mandiri' => '8901202610000002',
                  'BNI' => '8801202610000003',
                  'BRI' => '8801202610000004',
                  _ => '0000000000000000',
                };

                Navigator.of(context).pushNamed(
                  '/payment-va',
                  arguments: {
                    'bank': bank,
                    'virtualAccount': nomorVA,
                    'totalHarga': totalHarga,

                    'onPaymentConfirmed': () async {
                      final navigator = Navigator.of(context);
                      final messenger = ScaffoldMessenger.of(context);

                      final success = await _saveCurrentOrder();

                      if (!mounted) return;

                      if (!success) {
                        navigator.pop();
                        return;
                      }

                      navigator.pop();

                      setState(() {
                        cartItems.clear();
                        isCheckoutPage = false;
                        selectedNavigation = 0;
                      });

                      messenger
                        ..hideCurrentSnackBar()
                        ..showSnackBar(
                          const SnackBar(
                            content: Text(
                              'Pesanan berhasil disimpan, menunggu konfirmasi oleh kasir.',
                            ),
                            duration: Duration(seconds: 4),
                            behavior: SnackBarBehavior.floating,
                          ),
                        );
                    },
                  },
                );
              } else if ([
                'GoPay',
                'OVO',
                'DANA',
                'ShopeePay',
              ].contains(selectedPaymentMethod)) {
                Navigator.of(context).pushNamed(
                  '/payment-ewallet',
                  arguments: {
                    'metode': selectedPaymentMethod,
                    'totalHarga': totalHarga,

                    'onPaymentConfirmed': () async {
                      final navigator = Navigator.of(context);
                      final messenger = ScaffoldMessenger.of(context);

                      final success = await _saveCurrentOrder();

                      if (!mounted) return;

                      if (!success) {
                        navigator.pop();
                        return;
                      }

                      navigator.pop();

                      setState(() {
                        cartItems.clear();
                        isCheckoutPage = false;
                        selectedNavigation = 0;
                      });

                      messenger
                        ..hideCurrentSnackBar()
                        ..showSnackBar(
                          const SnackBar(
                            content: Text(
                              'Pesanan berhasil disimpan, menunggu konfirmasi oleh kasir.',
                            ),
                            duration: Duration(seconds: 4),
                            behavior: SnackBarBehavior.floating,
                          ),
                        );
                    },
                  },
                );
              } else if (selectedPaymentMethod == 'QRIS') {
                Navigator.of(context).pushNamed(
                  '/payment-qris',
                  arguments: {
                    'totalHarga': totalHarga,

                    'onPaymentConfirmed': () async {
                      final navigator = Navigator.of(context);
                      final messenger = ScaffoldMessenger.of(context);

                      final success = await _saveCurrentOrder();

                      if (!mounted) return;

                      if (!success) {
                        navigator.pop();
                        return;
                      }

                      navigator.pop();

                      setState(() {
                        cartItems.clear();
                        isCheckoutPage = false;
                        selectedNavigation = 0;
                      });

                      messenger
                        ..hideCurrentSnackBar()
                        ..showSnackBar(
                          const SnackBar(
                            content: Text(
                              'Pesanan berhasil disimpan, menunggu konfirmasi oleh kasir.',
                            ),
                            duration: Duration(seconds: 4),
                            behavior: SnackBarBehavior.floating,
                          ),
                        );
                    },
                  },
                );
              } else {
                ScaffoldMessenger.of(context)
                  ..hideCurrentSnackBar()
                  ..showSnackBar(
                    SnackBar(
                      content: Text('Metode dipilih: $selectedPaymentMethod'),
                      behavior: SnackBarBehavior.floating,
                    ),
                  );
              }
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
                final routeName = switch (index) {
                  0 => '/home',
                  1 => '/orders',
                  2 => '/cart',
                  _ => '/home',
                };

                Navigator.pushReplacementNamed(
                  context,
                  routeName,
                  arguments: widget.tableNumber,
                );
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
  final VoidCallback onTap;

  const ProductCard({
    super.key,
    required this.product,
    required this.onAdd,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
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
      ),
    );
  }
}

class VirtualAccountPage extends StatefulWidget {
  final String bank;
  final String virtualAccount;
  final int totalHarga;
  final VoidCallback onPaymentConfirmed;

  const VirtualAccountPage({
    super.key,
    required this.bank,
    required this.virtualAccount,
    required this.totalHarga,
    required this.onPaymentConfirmed,
  });

  String get totalFormatted => totalHarga.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (match) => '.',
  );

  @override
  State<VirtualAccountPage> createState() => _VirtualAccountPageState();
}

class _VirtualAccountPageState extends State<VirtualAccountPage> {
  static const int totalDetik = 600;
  static const int detikUji = 10;

  late int sisaDetik;
  Timer? timer;

  @override
  void initState() {
    super.initState();
    sisaDetik = totalDetik;
    timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) {
        t.cancel();
        return;
      }

      setState(() {
        sisaDetik--;
      });

      if (sisaDetik <= totalDetik - detikUji) {
        t.cancel();
        widget.onPaymentConfirmed();
      }
    });
  }

  @override
  void dispose() {
    timer?.cancel();
    super.dispose();
  }

  String get waktuTersisa {
    final menit = sisaDetik ~/ 60;
    final detik = sisaDetik % 60;
    return '${menit.toString().padLeft(2, '0')}:'
        '${detik.toString().padLeft(2, '0')}';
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
          'Detail Pembayaran',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const Icon(Icons.account_balance, color: darkBrown, size: 48),
          const SizedBox(height: 12),
          Text(
            'Transfer Bank ${widget.bank}',
            textAlign: TextAlign.center,
            style: const TextStyle(
              color: darkBrown,
              fontSize: 22,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 8),
          const Text(
            'Gunakan nomor berikut untuk melanjutkan pesanan.',
            textAlign: TextAlign.center,
            style: TextStyle(color: mutedBrown, fontSize: 13),
          ),
          const SizedBox(height: 28),
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: cardWhite,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: borderColor),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'NOMOR VIRTUAL ACCOUNT',
                  style: TextStyle(
                    color: mutedBrown,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: SelectableText(
                        widget.virtualAccount,
                        style: const TextStyle(
                          color: darkBrown,
                          fontSize: 20,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    IconButton(
                      tooltip: 'Salin nomor',
                      onPressed: () async {
                        await Clipboard.setData(
                          ClipboardData(text: widget.virtualAccount),
                        );
                        if (!context.mounted) return;
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(
                            content: Text('Nomor berhasil disalin'),
                          ),
                        );
                      },
                      icon: const Icon(Icons.copy, color: darkBrown),
                    ),
                  ],
                ),
                const Divider(height: 28),
                const Text(
                  'TOTAL PEMBAYARAN',
                  style: TextStyle(
                    color: mutedBrown,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Rp ${widget.totalFormatted}',
                  style: const TextStyle(
                    color: darkBrown,
                    fontSize: 25,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 24),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: darkBrown,
              borderRadius: BorderRadius.circular(14),
            ),
            child: Column(
              children: [
                const Icon(Icons.timer_outlined, color: Colors.white, size: 28),
                const SizedBox(height: 8),
                Text(
                  waktuTersisa,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 30,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Selesaikan pembayaran sebelum waktu habis',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Colors.white70, fontSize: 12),
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          const Text(
            'Simpan nomor pembayaran untuk referensi pesanan Anda.',
            textAlign: TextAlign.center,
            style: TextStyle(color: mutedBrown, fontSize: 12),
          ),
        ],
      ),
    );
  }
}

class EWalletPaymentPage extends StatefulWidget {
  final String metode;
  final int totalHarga;
  final VoidCallback onPaymentConfirmed;

  const EWalletPaymentPage({
    super.key,
    required this.metode,
    required this.totalHarga,
    required this.onPaymentConfirmed,
  });

  @override
  State<EWalletPaymentPage> createState() => _EWalletPaymentPageState();
}

class _EWalletPaymentPageState extends State<EWalletPaymentPage> {
  static const int totalDetik = 600;
  static const int waktuTampil = 10;

  late final String nomorReferensi;
  Timer? timer;
  int sisaDetik = totalDetik;

  String get totalFormatted => widget.totalHarga.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (match) => '.',
  );

  String get nomorPesanan => 'MC${DateTime.now().year}0001';

  String get logoAsset {
    switch (widget.metode) {
      case 'GoPay':
        return 'assets/payment/gopay.png';
      case 'OVO':
        return 'assets/payment/ovo.png';
      case 'DANA':
        return 'assets/payment/dana.png';
      case 'ShopeePay':
        return 'assets/payment/shopeepay.png';
      default:
        return 'assets/payment/gopay.png';
    }
  }

  String get waktuTersisa {
    final menit = sisaDetik ~/ 60;
    final detik = sisaDetik % 60;
    return '${menit.toString().padLeft(2, '0')}:'
        '${detik.toString().padLeft(2, '0')}';
  }

  @override
  void initState() {
    super.initState();

    nomorReferensi = switch (widget.metode) {
      'GoPay' => 'GP202610260001',
      'OVO' => 'OV202610260002',
      'DANA' => 'DN202610260003',
      'ShopeePay' => 'SP202610260004',
      _ => 'EW202610260000',
    };

    timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) {
        t.cancel();
        return;
      }

      setState(() {
        sisaDetik--;
      });

      if (sisaDetik <= totalDetik - waktuTampil) {
        t.cancel();
        widget.onPaymentConfirmed();
      }
    });
  }

  @override
  void dispose() {
    timer?.cancel();
    super.dispose();
  }

  Future<void> salinTeks(String teks, String pesan) async {
    await Clipboard.setData(ClipboardData(text: teks));

    if (!mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(pesan), behavior: SnackBarBehavior.floating),
    );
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
          'Detail Pembayaran',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const Text(
            'MORROW COFFEE',
            textAlign: TextAlign.center,
            style: TextStyle(
              color: mutedBrown,
              fontSize: 12,
              letterSpacing: 2,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 20),

          // Kartu metode pembayaran
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: cardWhite,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: borderColor),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'METODE PEMBAYARAN',
                  style: TextStyle(
                    color: mutedBrown,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Container(
                      width: 62,
                      height: 62,
                      padding: const EdgeInsets.all(8),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(14),
                        border: Border.all(color: borderColor),
                      ),
                      child: Image.asset(
                        logoAsset,
                        fit: BoxFit.contain,
                        errorBuilder: (_, _, _) => const Icon(
                          Icons.account_balance_wallet,
                          color: darkBrown,
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Text(
                        widget.metode,
                        style: const TextStyle(
                          color: darkBrown,
                          fontSize: 19,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    const Icon(Icons.check_circle, color: Color(0xFF43845A)),
                  ],
                ),
                const Divider(height: 32),
                const Text(
                  'TOTAL PEMBAYARAN',
                  style: TextStyle(
                    color: mutedBrown,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Rp $totalFormatted',
                  style: const TextStyle(
                    color: darkBrown,
                    fontSize: 27,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 16),

          // Nomor referensi pembayaran
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              color: cardWhite,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: borderColor),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'NOMOR REFERENSI PEMBAYARAN',
                  style: TextStyle(
                    color: mutedBrown,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: SelectableText(
                        nomorReferensi,
                        style: const TextStyle(
                          color: darkBrown,
                          fontSize: 18,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                    ),
                    IconButton(
                      tooltip: 'Salin nomor referensi',
                      onPressed: () => salinTeks(
                        nomorReferensi,
                        'Nomor referensi berhasil disalin.',
                      ),
                      icon: const Icon(Icons.copy, color: darkBrown),
                    ),
                  ],
                ),
                const Divider(height: 24),
                const Text(
                  'NOMOR PESANAN',
                  style: TextStyle(
                    color: mutedBrown,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        nomorPesanan,
                        style: const TextStyle(
                          color: darkBrown,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ),
                    IconButton(
                      tooltip: 'Salin nomor pesanan',
                      onPressed: () => salinTeks(
                        nomorPesanan,
                        'Nomor pesanan berhasil disalin.',
                      ),
                      icon: const Icon(Icons.copy, color: darkBrown),
                    ),
                  ],
                ),
              ],
            ),
          ),

          const SizedBox(height: 20),

          // Timer pembayaran
          Container(
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: darkBrown,
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              children: [
                const Icon(Icons.timer_outlined, color: cream, size: 30),
                const SizedBox(height: 10),
                Text(
                  waktuTersisa,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 34,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Batas waktu pembayaran',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Colors.white70, fontSize: 12),
                ),
              ],
            ),
          ),

          const SizedBox(height: 16),

          const Text(
            'Pastikan metode dan total pembayaran sesuai dengan pesanan Anda.',
            textAlign: TextAlign.center,
            style: TextStyle(color: mutedBrown, fontSize: 12),
          ),
        ],
      ),
    );
  }
}

class QRISPaymentPage extends StatefulWidget {
  final int totalHarga;
  final VoidCallback onPaymentConfirmed;

  const QRISPaymentPage({
    super.key,
    required this.totalHarga,
    required this.onPaymentConfirmed,
  });

  @override
  State<QRISPaymentPage> createState() => _QRISPaymentPageState();
}

class _QRISPaymentPageState extends State<QRISPaymentPage> {
  static const int totalDetik = 600;
  static const int waktuTampil = 10;

  int sisaDetik = totalDetik;
  Timer? timer;

  String get totalFormatted => widget.totalHarga.toString().replaceAllMapped(
    RegExp(r'\B(?=(\d{3})+(?!\d))'),
    (match) => '.',
  );

  String get waktuTersisa {
    final menit = sisaDetik ~/ 60;
    final detik = sisaDetik % 60;

    return '${menit.toString().padLeft(2, '0')}:'
        '${detik.toString().padLeft(2, '0')}';
  }

  @override
  void initState() {
    super.initState();

    timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) {
        t.cancel();
        return;
      }

      setState(() {
        sisaDetik--;
      });

      if (sisaDetik <= totalDetik - waktuTampil) {
        t.cancel();
        widget.onPaymentConfirmed();
      }
    });
  }

  @override
  void dispose() {
    timer?.cancel();
    super.dispose();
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
          'Pembayaran QRIS',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.all(20),
        children: [
          const Text(
            'MORROW COFFEE',
            textAlign: TextAlign.center,
            style: TextStyle(
              color: mutedBrown,
              fontSize: 12,
              letterSpacing: 2,
              fontWeight: FontWeight.w600,
            ),
          ),
          const SizedBox(height: 20),
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: cardWhite,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(color: borderColor),
            ),
            child: Column(
              children: [
                const Text(
                  'SCAN QRIS',
                  style: TextStyle(
                    color: darkBrown,
                    fontSize: 18,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 8),
                const Text(
                  'Pindai kode berikut untuk melihat tampilan pembayaran.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: mutedBrown, fontSize: 12),
                ),
                const SizedBox(height: 20),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(16),
                    border: Border.all(color: borderColor),
                  ),
                  child: Image.asset(
                    'assets/payment/qris_static.png',
                    width: 220,
                    height: 220,
                    fit: BoxFit.contain,
                    errorBuilder: (context, error, stackTrace) {
                      return const SizedBox(
                        width: 220,
                        height: 220,
                        child: Center(
                          child: Text(
                            'Gambar QR tidak ditemukan.',
                            textAlign: TextAlign.center,
                          ),
                        ),
                      );
                    },
                  ),
                ),
                const SizedBox(height: 20),
                const Text(
                  'TOTAL PEMBAYARAN',
                  style: TextStyle(
                    color: mutedBrown,
                    fontSize: 11,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Rp $totalFormatted',
                  style: const TextStyle(
                    color: darkBrown,
                    fontSize: 27,
                    fontWeight: FontWeight.bold,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 20),
          Container(
            padding: const EdgeInsets.all(22),
            decoration: BoxDecoration(
              color: darkBrown,
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              children: [
                const Icon(Icons.timer_outlined, color: cream, size: 30),
                const SizedBox(height: 10),
                Text(
                  waktuTersisa,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 34,
                    fontWeight: FontWeight.bold,
                  ),
                ),
                const SizedBox(height: 6),
                const Text(
                  'Batas waktu pembayaran',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Colors.white70, fontSize: 12),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class ProductDetailPage extends StatelessWidget {
  final CoffeeProduct product;

  const ProductDetailPage({super.key, required this.product});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: cream,
      appBar: AppBar(
        title: const Text('Detail Produk'),
        backgroundColor: cream,
        foregroundColor: darkBrown,
      ),
      body: Padding(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Image.asset(
              product.imageUrl,
              width: double.infinity,
              height: 250,
              fit: BoxFit.cover,
            ),
            const SizedBox(height: 20),
            Text(
              product.name,
              style: const TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.bold,
                color: darkBrown,
              ),
            ),
            const SizedBox(height: 10),
            Text(
              product.price,
              style: const TextStyle(fontSize: 20, color: mutedBrown),
            ),
            const SizedBox(height: 10),
            Text('Kategori: ${product.category}'),
          ],
        ),
      ),
    );
  }
}

class AboutAppPage extends StatelessWidget {
  const AboutAppPage({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: cream,
      appBar: AppBar(
        title: const Text(
          'About App',
          style: TextStyle(color: darkBrown, fontWeight: FontWeight.bold),
        ),
        backgroundColor: cream,
        foregroundColor: darkBrown,
        elevation: 0,
      ),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Container(
                width: 100,
                height: 100,
                decoration: BoxDecoration(
                  color: darkBrown,
                  borderRadius: BorderRadius.circular(25),
                ),
                child: const Icon(Icons.coffee, color: cream, size: 55),
              ),
              const SizedBox(height: 20),
              const Text(
                'MORROW COFFEE',
                style: TextStyle(
                  fontSize: 25,
                  fontWeight: FontWeight.bold,
                  color: darkBrown,
                ),
              ),
              const SizedBox(height: 10),
              const Text(
                'Coffee Ordering Application',
                style: TextStyle(fontSize: 14, color: mutedBrown),
              ),
              const SizedBox(height: 20),
              const Text(
                'MORROW COFFEE hadir sebagai solusi pemesanan '
                'kopi digital yang praktis dan nyaman. Nikmati '
                'kemudahan menjelajahi berbagai pilihan menu '
                'serta melakukan pemesanan dalam satu aplikasi.',
                textAlign: TextAlign.center,
                style: TextStyle(fontSize: 14, color: darkBrown, height: 1.5),
              ),
              const SizedBox(height: 25),
              const Text(
                'Version 1.0.0',
                style: TextStyle(fontSize: 12, color: mutedBrown),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
