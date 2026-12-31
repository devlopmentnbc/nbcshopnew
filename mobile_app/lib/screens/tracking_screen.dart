import 'package:flutter/material.dart';

import '../services/account_session.dart';
import '../widgets/page_body.dart';
import '../widgets/nbc_app_bar.dart';
import 'auth_screen.dart';

class TrackingScreen extends StatefulWidget {
  const TrackingScreen({super.key, required this.session});
  final AccountSession session;
  @override
  State<TrackingScreen> createState() => _TrackingScreenState();
}

class _TrackingScreenState extends State<TrackingScreen> {
  final _number = TextEditingController();
  final List<Map<String, dynamic>> _orders = [];
  Map<String, dynamic>? _tracking;
  String? _error;
  bool _busy = false;
  int? _nextPage;
  Object? _userId;
  int _generation = 0;

  @override
  void initState() {
    super.initState();
    widget.session.addListener(_sessionChanged);
    _userId = widget.session.user?['id'];
    if (_userId != null) _loadOrders();
  }

  void _sessionChanged() {
    final id = widget.session.user?['id'];
    if (_userId == id) return;
    _userId = id;
    _generation++;
    setState(() {
      _orders.clear();
      _tracking = null;
      _error = null;
      _number.clear();
      _nextPage = null;
      _busy = false;
    });
    if (id != null) _loadOrders();
  }

  Future<void> _loadOrders({int page = 1}) async {
    final generation = _generation;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final data = await widget.session.api.request('orders?page=$page');
      if (!mounted || generation != _generation) return;
      setState(() {
        if (page == 1) _orders.clear();
        _orders.addAll((data['orders'] as List).cast<Map<String, dynamic>>());
        _nextPage = data['next_page'] as int?;
      });
    } catch (error) {
      if (mounted && generation == _generation) {
        setState(() => _error = error.toString());
      }
    } finally {
      if (mounted && generation == _generation) setState(() => _busy = false);
    }
  }

  Future<void> _track(String number) async {
    if (number.trim().isEmpty) {
      setState(() => _error = 'Enter your order number.');
      return;
    }
    FocusScope.of(context).unfocus();
    final generation = _generation;
    setState(() {
      _busy = true;
      _error = null;
      _tracking = null;
    });
    try {
      final data = await widget.session.api.request(
        'orders/${Uri.encodeComponent(number.trim())}/tracking',
      );
      if (mounted && generation == _generation) {
        setState(() => _tracking = data['order'] as Map<String, dynamic>);
      }
    } catch (error) {
      if (mounted && generation == _generation) {
        setState(() => _error = error.toString());
      }
    } finally {
      if (mounted && generation == _generation) setState(() => _busy = false);
    }
  }

  @override
  void dispose() {
    widget.session.removeListener(_sessionChanged);
    _number.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: widget.session,
    builder: (context, _) => Scaffold(
      appBar: const NbcAppBar(title: 'Order tracking'),
      body: PageBody(
        children: [
          Icon(
            Icons.local_shipping_outlined,
            size: 56,
            color: Theme.of(context).colorScheme.primary,
          ),
          const SizedBox(height: 16),
          Text(
            'Follow your delivery',
            style: Theme.of(context).textTheme.headlineSmall,
          ),
          const SizedBox(height: 8),
          const Text(
            'View your order status and the latest available courier updates.',
          ),
          const SizedBox(height: 24),
          if (widget.session.user == null) ...[
            const Text('Sign in to securely access your orders.'),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => AuthScreen(session: widget.session),
                ),
              ),
              child: const Text('Sign in to track orders'),
            ),
          ] else ...[
            TextField(
              controller: _number,
              enabled: !_busy,
              decoration: const InputDecoration(
                labelText: 'Order number',
                hintText: 'Enter the number from your order confirmation',
                border: OutlineInputBorder(),
              ),
              onSubmitted: _busy ? null : _track,
            ),
            const SizedBox(height: 12),
            FilledButton(
              onPressed: _busy ? null : () => _track(_number.text),
              child: const Text('Track order'),
            ),
            if (_busy)
              const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: CircularProgressIndicator()),
              ),
            if (_error != null) InlineError(_error!),
            if (_tracking != null) ...[
              const SizedBox(height: 24),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Order ${_tracking!['order_number']}',
                        style: Theme.of(context).textTheme.titleLarge,
                      ),
                      const SizedBox(height: 12),
                      Text('Order status: ${_tracking!['status']}'),
                      if (_tracking!['citypak_tracking_number'] != null)
                        SelectableText(
                          'Citypak tracking: ${_tracking!['citypak_tracking_number']}',
                        ),
                      if (_tracking!['citypak_status'] != null)
                        Text('Courier status: ${_tracking!['citypak_status']}'),
                      const SizedBox(height: 16),
                      if ((_tracking!['history'] as List).isEmpty)
                        const Text(
                          'No courier updates yet. Check again after your order has been dispatched.',
                        ),
                      for (final event
                          in (_tracking!['history'] as List).reversed)
                        ListTile(
                          contentPadding: EdgeInsets.zero,
                          leading: const Icon(Icons.radio_button_checked),
                          title: Text(
                            '${event['status'] ?? 'Delivery update'}',
                          ),
                          subtitle: Text(
                            [
                              if (event['action_datetime'] != null)
                                '${event['action_datetime']}',
                              if (event['reason'] != null) '${event['reason']}',
                            ].join('\n'),
                          ),
                        ),
                      TextButton.icon(
                        onPressed: _busy
                            ? null
                            : () => _track('${_tracking!['order_number']}'),
                        icon: const Icon(Icons.refresh),
                        label: const Text('Refresh tracking'),
                      ),
                    ],
                  ),
                ),
              ),
            ],
            const SizedBox(height: 24),
            Text('My orders', style: Theme.of(context).textTheme.titleLarge),
            TextButton.icon(
              onPressed: _busy ? null : () => _loadOrders(),
              icon: const Icon(Icons.refresh),
              label: const Text('Refresh orders'),
            ),
            if (_orders.isEmpty && !_busy && _error == null)
              const Text('No orders linked to your account yet.'),
            for (final order in _orders)
              Card(
                child: ListTile(
                  title: Text('${order['order_number']}'),
                  subtitle: Text(
                    '${order['status']}  |  LKR ${order['total_lkr']}',
                  ),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: _busy
                      ? null
                      : () {
                          _number.text = '${order['order_number']}';
                          _track(_number.text);
                        },
                ),
              ),
            if (_nextPage != null)
              OutlinedButton(
                onPressed: _busy ? null : () => _loadOrders(page: _nextPage!),
                child: const Text('Load more orders'),
              ),
          ],
        ],
      ),
    ),
  );
}
