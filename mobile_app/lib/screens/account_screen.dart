import 'package:flutter/material.dart';

import '../services/account_session.dart';
import '../widgets/page_body.dart';
import '../widgets/nbc_app_bar.dart';
import 'auth_screen.dart';

class AccountScreen extends StatefulWidget {
  const AccountScreen({
    super.key,
    required this.session,
    required this.onOrders,
  });
  final AccountSession session;
  final VoidCallback onOrders;
  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  bool _busy = false;
  String? _error;

  Future<void> _logout() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.session.logout();
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: widget.session,
    builder: (context, _) {
      final user = widget.session.user;
      return Scaffold(
        appBar: const NbcAppBar(title: 'My account'),
        body: widget.session.restoring
            ? const Center(child: CircularProgressIndicator())
            : PageBody(
                children: [
                  CircleAvatar(
                    radius: 40,
                    backgroundColor: Theme.of(context)
                        .colorScheme
                        .primaryContainer,
                    child: const Icon(Icons.person_outline, size: 40),
                  ),
                  const SizedBox(height: 24),
                  Text(
                    user == null
                        ? 'Your NBC Shop account'
                        : 'Hello, ${user['first_name'] ?? user['name']}',
                    style: Theme.of(context).textTheme.headlineSmall,
                    textAlign: TextAlign.center,
                  ),
                  const SizedBox(height: 12),
                  if (user == null) ...[
                    const Text(
                      'Sign in to view your details and follow your deliveries.',
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 24),
                    FilledButton(
                      onPressed: () => Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => AuthScreen(session: widget.session),
                        ),
                      ),
                      child: const Text('Sign in'),
                    ),
                    OutlinedButton(
                      onPressed: () => Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => AuthScreen(
                            session: widget.session,
                            register: true,
                          ),
                        ),
                      ),
                      child: const Text('Create account'),
                    ),
                  ] else ...[
                    Card(
                      child: Column(
                        children: [
                          ListTile(
                            leading: const Icon(Icons.person_outline),
                            title: const Text('Name'),
                            subtitle: Text('${user['name']}'),
                          ),
                          ListTile(
                            leading: const Icon(Icons.email_outlined),
                            title: const Text('Email'),
                            subtitle: Text(
                              '${user['email'] ?? 'Not provided'}',
                            ),
                          ),
                          ListTile(
                            leading: const Icon(Icons.phone_outlined),
                            title: const Text('Mobile number'),
                            subtitle: Text(
                              '${user['phone'] ?? 'Not provided'}',
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 16),
                    Card(
                      child: ListTile(
                        leading: const Icon(Icons.local_shipping_outlined),
                        title: const Text('My orders & tracking'),
                        trailing: const Icon(Icons.chevron_right),
                        onTap: widget.onOrders,
                      ),
                    ),
                    const SizedBox(height: 24),
                    if (_error != null) InlineError(_error!),
                    OutlinedButton(
                      onPressed: _busy ? null : _logout,
                      child: Text(_busy ? 'Signing out...' : 'Sign out'),
                    ),
                  ],
                ],
              ),
      );
    },
  );
}
