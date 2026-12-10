class ApiConfig {
  // Default untuk HP Android melalui Tailscale
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'https://randy.tailc62207.ts.net/morrow_api',
  );

  // Endpoint API
  static const String validateTable = '$baseUrl/validate_table.php';

  static const String verifySession = '$baseUrl/verify_session.php';

  static const String createOrder = '$baseUrl/create_order.php';

  static const String getOrders = '$baseUrl/get_orders.php';

  static const String updateOrderStatus = '$baseUrl/update_order_status.php';
}
