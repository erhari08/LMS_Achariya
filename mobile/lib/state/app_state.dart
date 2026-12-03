import 'package:flutter/foundation.dart';

import '../core/config/app_config.dart';
import '../core/network/api_client.dart';
import '../core/storage/token_store.dart';
import '../models/bundle.dart';
import '../models/course.dart';
import '../models/user.dart';
import '../services/auth_service.dart';
import '../services/catalog_service.dart';
import '../services/checkout_service.dart';
import '../services/workspace_service.dart';

class AppState extends ChangeNotifier {
  AppState({
    TokenStore? tokenStore,
    ApiClient? apiClient,
  }) : _tokenStore = tokenStore ?? SecureTokenStore() {
    _apiClient = apiClient ??
        ApiClient(
          baseUrl: AppConfig.defaultApiBaseUrl,
          onUnauthorized: _handleUnauthorized,
        );
    authService = AuthService(_apiClient);
    catalogService = CatalogService(_apiClient);
    workspaceService = WorkspaceService(_apiClient);
    checkoutService = CheckoutService(_apiClient);
  }

  final TokenStore _tokenStore;
  late final ApiClient _apiClient;

  late final AuthService authService;
  late final CatalogService catalogService;
  late final WorkspaceService workspaceService;
  late final CheckoutService checkoutService;

  bool _initialized = false;
  bool _isRestoringSession = false;
  UserModel? _currentUser;

  final List<CourseModel> _cartCourses = <CourseModel>[];
  CourseBundleModel? _cartBundle;

  bool get isInitialized => _initialized;
  bool get isRestoringSession => _isRestoringSession;
  bool get isAuthenticated => _currentUser != null;
  UserModel? get currentUser => _currentUser;
  String? get bearerToken => _apiClient.token;
  String get apiBaseUrl => _apiClient.baseUrl;

  List<CourseModel> get cartCourses => List<CourseModel>.unmodifiable(_cartCourses);
  CourseBundleModel? get cartBundle => _cartBundle;
  int get cartItemCount => _cartBundle != null ? _cartBundle!.courseIds.length : _cartCourses.length;
  bool get hasCartItems => _cartBundle != null || _cartCourses.isNotEmpty;

  bool isCourseEnrolled(String courseId) {
    return _currentUser?.enrolledCourseIds.contains(courseId) ?? false;
  }

  bool isCourseInCart(String courseId) {
    return _cartCourses.any((course) => course.id == courseId);
  }

  Future<void> initialize() async {
    if (_initialized) {
      return;
    }

    _isRestoringSession = true;
    notifyListeners();

    try {
      final savedUrl = await _tokenStore.readBaseUrl();
      if (savedUrl != null && savedUrl.trim().isNotEmpty) {
        _apiClient.updateBaseUrl(savedUrl);
      }

      final token = await _tokenStore.readToken();
      if (token != null && token.isNotEmpty) {
        _apiClient.setToken(token);
        try {
          _currentUser = await authService.me();
        } catch (_) {
          _apiClient.setToken(null);
          await _tokenStore.deleteToken();
          _currentUser = null;
        }
      }
    } finally {
      _initialized = true;
      _isRestoringSession = false;
      notifyListeners();
    }
  }

  Future<void> updateServerBaseUrl(String baseUrl) async {
    final normalized = baseUrl.trim();
    if (normalized.isEmpty) {
      return;
    }
    _apiClient.updateBaseUrl(normalized);
    await _tokenStore.writeBaseUrl(_apiClient.baseUrl);
    notifyListeners();
  }

  Future<void> login({
    required String email,
    required String password,
  }) async {
    final result = await authService.login(email: email, password: password);
    await _persistSession(result.token, result.user);
  }

  Future<void> register({
    required String name,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    final result = await authService.register(
      name: name,
      email: email,
      password: password,
      passwordConfirmation: passwordConfirmation,
    );
    await _persistSession(result.token, result.user);
  }

  Future<void> refreshUser() async {
    if (_apiClient.token == null || _apiClient.token!.isEmpty) {
      return;
    }
    _currentUser = await authService.me();
    notifyListeners();
  }

  Future<void> logout() async {
    try {
      if (_apiClient.token != null && _apiClient.token!.isNotEmpty) {
        await authService.logout();
      }
    } catch (_) {
      // Ignore network/token errors during local sign-out cleanup.
    } finally {
      await _clearSession();
    }
  }

  void addCourseToCart(CourseModel course) {
    _cartBundle = null;
    if (!isCourseInCart(course.id)) {
      _cartCourses.add(course);
      notifyListeners();
    }
  }

  void removeCourseFromCart(String courseId) {
    _cartCourses.removeWhere((course) => course.id == courseId);
    notifyListeners();
  }

  void selectBundleForCheckout(CourseBundleModel bundle) {
    _cartCourses.clear();
    _cartBundle = bundle;
    notifyListeners();
  }

  void clearCart() {
    _cartCourses.clear();
    _cartBundle = null;
    notifyListeners();
  }

  Future<void> _persistSession(String token, UserModel user) async {
    _apiClient.setToken(token);
    await _tokenStore.writeToken(token);
    _currentUser = user;
    notifyListeners();
  }

  Future<void> _clearSession() async {
    _apiClient.setToken(null);
    await _tokenStore.deleteToken();
    _currentUser = null;
    notifyListeners();
  }

  void _handleUnauthorized() {
    if (_currentUser != null || _apiClient.token != null) {
      _apiClient.setToken(null);
      _tokenStore.deleteToken();
      _currentUser = null;
      notifyListeners();
    }
  }
}
