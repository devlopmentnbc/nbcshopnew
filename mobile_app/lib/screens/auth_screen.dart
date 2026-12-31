import 'package:flutter/material.dart';

import '../services/account_session.dart';
import '../widgets/page_body.dart';
import '../widgets/nbc_app_bar.dart';
import '../widgets/nbc_logo.dart';

class AuthScreen extends StatefulWidget {
  const AuthScreen({super.key, required this.session, this.register = false});
  final AccountSession session;
  final bool register;
  @override
  State<AuthScreen> createState() => _AuthScreenState();
}

class _AuthScreenState extends State<AuthScreen> {
  final _form = GlobalKey<FormState>();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirmation = TextEditingController();
  final _first = TextEditingController();
  final _last = TextEditingController();
  final _phone = TextEditingController();
  bool _busy = false;
  bool _hidden = true;
  String? _error;

  @override
  void dispose() {
    for (final controller in [
      _email,
      _password,
      _confirmation,
      _first,
      _last,
      _phone,
    ]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _submit({bool google = false}) async {
    if (!google && !_form.currentState!.validate()) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      if (google) {
        await widget.session.googleLogin();
      } else {
        await widget.session.authenticate(
          widget.register ? 'register' : 'login',
          {
            'email': _email.text.trim(),
            'password': _password.text,
            if (widget.register) ...{
              'first_name': _first.text.trim(),
              'last_name': _last.text.trim(),
              'phone': _phone.text.trim(),
              'password_confirmation': _confirmation.text,
            },
          },
        );
      }
      if (mounted) Navigator.of(context).pop();
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Widget _field(
    TextEditingController controller,
    String label, {
    TextInputType? type,
    bool password = false,
    String? Function(String?)? validator,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 16),
    child: TextFormField(
      controller: controller,
      enabled: !_busy,
      keyboardType: type,
      obscureText: password && _hidden,
      autocorrect: !password,
      enableSuggestions: !password,
      decoration: InputDecoration(
        labelText: label,
        border: const OutlineInputBorder(),
        suffixIcon: password
            ? IconButton(
                tooltip: _hidden ? 'Show password' : 'Hide password',
                onPressed: () => setState(() => _hidden = !_hidden),
                icon: Icon(
                  _hidden
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                ),
              )
            : null,
      ),
      validator:
          validator ??
          (value) =>
              value == null || value.trim().isEmpty ? 'Enter $label' : null,
    ),
  );

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: NbcAppBar(
      title: widget.register ? 'Create account' : 'Sign in',
      shopActions: false,
    ),
    body: PageBody(
      children: [
        const Center(child: NbcLogo(width: 150, height: 86)),
        const SizedBox(height: 16),
        Text(
          widget.register ? 'Welcome to NBC Shop' : 'Welcome back',
          style: Theme.of(context).textTheme.headlineMedium,
        ),
        const SizedBox(height: 8),
        Text(
          widget.register
              ? 'Create your account with your email and mobile number.'
              : 'Sign in to view your account and track your orders.',
        ),
        const SizedBox(height: 28),
        Form(
          key: _form,
          child: Column(
            children: [
              if (widget.register) ...[
                _field(_first, 'First name'),
                _field(_last, 'Last name'),
                _field(
                  _phone,
                  'Mobile number',
                  type: TextInputType.phone,
                  validator: (value) =>
                      RegExp(r'^\+?[0-9][0-9 ()-]{8,24}$')
                          .hasMatch(value?.trim() ?? '')
                      ? null
                      : 'Enter a valid mobile number, e.g. +94771234567',
                ),
              ],
              _field(
                _email,
                'Email',
                type: TextInputType.emailAddress,
                validator: (value) =>
                    RegExp(r'^[^\s@]+@[^\s@]+\.[^\s@]+$')
                        .hasMatch(value?.trim() ?? '')
                    ? null
                    : 'Enter a valid email address',
              ),
              _field(
                _password,
                'Password',
                password: true,
                validator: (value) =>
                    (value?.length ?? 0) < (widget.register ? 8 : 1)
                    ? (widget.register
                          ? 'Use at least 8 characters'
                          : 'Enter your password')
                    : null,
              ),
              if (widget.register)
                _field(
                  _confirmation,
                  'Confirm password',
                  password: true,
                  validator: (value) =>
                      value != _password.text ? 'Passwords do not match' : null,
                ),
            ],
          ),
        ),
        if (_error != null) InlineError(_error!),
        FilledButton(
          onPressed: _busy ? null : () => _submit(),
          child: Text(
            _busy
                ? 'Please wait...'
                : widget.register
                ? 'Create account'
                : 'Sign in',
          ),
        ),
        const SizedBox(height: 12),
        OutlinedButton.icon(
          onPressed: _busy ? null : () => _submit(google: true),
          icon: const Icon(Icons.account_circle_outlined),
          label: const Text('Continue with Google'),
        ),
        const SizedBox(height: 12),
        TextButton(
          onPressed: _busy
              ? null
              : () => Navigator.of(context).pushReplacement(
                  MaterialPageRoute<void>(
                    builder: (_) => AuthScreen(
                      session: widget.session,
                      register: !widget.register,
                    ),
                  ),
                ),
          child: Text(
            widget.register
                ? 'Already have an account? Sign in'
                : 'New to NBC Shop? Create account',
          ),
        ),
      ],
    ),
  );
}
