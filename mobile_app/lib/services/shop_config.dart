// Support both developers' existing launch commands.
class ShopConfig {
  static const _shop = String.fromEnvironment('SHOP_URL');
  static const _api = String.fromEnvironment('API_BASE_URL');
  static final Uri base = Uri.parse(
    _shop.isNotEmpty
        ? _shop
        : _api.isNotEmpty
        ? Uri.parse(_api).origin
        : 'https://testshop.nbccloud.lk',
  );
  static final String api = _api.isNotEmpty
      ? _api
      : base.resolve('/api/mobile').toString();
}
