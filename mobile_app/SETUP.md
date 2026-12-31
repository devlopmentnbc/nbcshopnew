# NBC Shop mobile app setup

## What is implemented

- Product details, image gallery, size/variant selection, stock-aware quantity and subtotal.
- My Account, email/password sign-in, registration with email plus a required mobile number, and logout.
- Native Android/iOS Google sign-in with server-side ID-token verification.
- Authenticated order list, order-number lookup, courier status/history, refresh and pagination.
- Laravel endpoints under `/api/mobile`, using the existing users, products and orders.

Registration currently requires **both email and phone**, with a password. It does not implement phone-only signup or SMS OTP. Confirm that interpretation with the supervisor before release. Phone numbers are collected but not verified. No separate customer database is created.

## Preview the screens

The mobile screens reuse the website's original NBC logo and its green/cream palette. Shared headers provide website search and shop/category/new-arrival links. Customer care, address, showroom, social and information links come from the website footer. These browsing links open the browser; the mobile account session is separate from the website's browser session. Native account and tracking remain inside the app.

Set `--dart-define=WEBSITE_URL=https://your-shop-host` to choose the browser destination. Otherwise the app uses the API host when configured, or `https://testshop.nbccloud.lk` (the host already used in the website footer). Website links require that host and its corresponding pages to be available. No new promotional claims or payment functionality are implied by the branding.

From `mobile_app`:

```powershell
flutter pub get
flutter run
```

Without API configuration, the Product tab shows clearly labelled sample data. Account and Tracking screens can be opened, but authentication will report that the shop connection is not configured. They never simulate a successful login or fabricate orders.

## Start the Laravel API locally

From the repository root, use the existing **local development** database and configuration:

```powershell
composer install
php artisan migrate
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

The new migration adds Sanctum's personal access token table. Review your database connection before running migrations. This implementation has not run migrations on your existing database.

Use an existing active product's slug from the website. In a second terminal, from `mobile_app`:

```powershell
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/mobile --dart-define=PRODUCT_SLUG=your-product-slug
```

`10.0.2.2` reaches the host computer from the standard Android emulator. For a physical device, use your computer's LAN IP on the same network and allow the development port through your firewall. Local HTTP is enabled only in the Android debug manifest. Use HTTPS for production and for iOS without weakening its transport security. Set Laravel's `APP_URL` to an address reachable from the device so product image URLs work too. After changing `.env`, clear cached configuration if needed with `php artisan config:clear`.

## Google configuration

1. Use the company's Google Cloud project. Register an Android OAuth client for the app's package ID (currently `com.example.nbcshop_mobile`) and the correct signing certificate SHA-1. Agree on the final package ID before release.
2. Create/use a **Web application** OAuth client ID for the backend audience. Set `GOOGLE_CLIENT_ID` in Laravel's private `.env` to that ID. The existing website also uses this setting, so coordinate changes with its owner.
3. Pass the same Web client ID as `GOOGLE_SERVER_CLIENT_ID`:

```powershell
flutter run --dart-define=API_BASE_URL=https://your-development-host/api/mobile --dart-define=PRODUCT_SLUG=your-product-slug --dart-define=GOOGLE_SERVER_CLIENT_ID=your-web-client-id.apps.googleusercontent.com
```

4. For iOS, configure an iOS OAuth client for the app's bundle ID, add its reversed client ID as a URL scheme in `ios/Runner/Info.plist`, and pass `GOOGLE_IOS_CLIENT_ID`. Follow the plugin's platform setup below. iOS builds require macOS/Xcode.
5. Test sign-in and cancellation on the configured device. No client secret belongs in Flutter. Credentials are not included in this repository.

Google sign-in in this implementation targets the native mobile apps. The Flutter web preview uses email/password login; it does not implement Google's separate web button flow.

If an email already belongs to a password-only account, Google sign-in asks the customer to use their password. It deliberately does not automatically link accounts by matching email addresses. Existing accounts already linked to a Google ID continue to work. An authenticated account-linking flow is separate future work.

References:
- https://pub.dev/packages/google_sign_in
- https://pub.dev/packages/google_sign_in_android
- https://pub.dev/packages/google_sign_in_ios
- https://developers.google.com/identity/sign-in/web/backend-auth
- https://laravel.com/php/docs/12.x/sanctum

## Tracking

The mobile API reads the existing `citypak_status`, `citypak_tracking_number`, and `citypak_tracking_history` stored on each order. Existing courier/backend integration must populate them. This is order and delivery-status tracking, not a live driver map. No new courier subscription is created by the app.

Only orders with `user_id` linked to the signed-in customer are returned. Guest orders are not exposed merely because an email or order number matches. Guest-order claiming needs a separate verified ownership flow. History is displayed as supplied by the backend; the app does not invent milestones or delivery estimates.

## API routes

| Method | Route | Authentication |
| --- | --- | --- |
| GET | `/api/mobile/products/{slug}` | Public |
| POST | `/api/mobile/register` | Public, rate limited |
| POST | `/api/mobile/login` | Public, rate limited |
| POST | `/api/mobile/auth/google` | Public, rate limited |
| GET | `/api/mobile/me` | Bearer token |
| POST | `/api/mobile/logout` | Bearer token |
| GET | `/api/mobile/orders?page=1` | Bearer token |
| GET | `/api/mobile/orders/{order-number}/tracking` | Bearer token, owner only |

Tokens expire after 30 days and are stored with Flutter secure storage. Logout revokes the current token. API requests use JSON. The app displays validation, network, timeout and expired-session errors.

## Checks

```powershell
# Repository root (isolated in-memory test database)
php artisan test --filter=MobileApiTest

# mobile_app
flutter analyze --no-pub
flutter test --no-pub
```

Before release, test against a configured development backend and real devices: registration, duplicate email, incorrect password, Google login/cancellation, restarting the app, logout, stock variants, empty order history and customer isolation. Google credentials, production deployment, SMS OTP, cart/checkout integration and live courier configuration are outside this initial implementation.
