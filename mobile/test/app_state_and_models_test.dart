import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:acharya_lms_mobile/core/network/api_client.dart';
import 'package:acharya_lms_mobile/core/storage/token_store.dart';
import 'package:acharya_lms_mobile/models/bundle.dart';
import 'package:acharya_lms_mobile/models/course.dart';
import 'package:acharya_lms_mobile/models/order.dart';
import 'package:acharya_lms_mobile/state/app_state.dart';

void main() {
  group('API v1 model deserialization', () {
    test('parses CourseModel and CoursePlayerData from API v1 payloads', () {
      final course = CourseModel.fromJson(<String, dynamic>{
        'id': 'fullstack-laravel-ai',
        'db_id': 1,
        'title': 'Full-Stack Web & AI',
        'subtitle': 'Master Laravel and Flutter',
        'category': 'web-ai',
        'category_label': 'Web & AI Engineering',
        'level': 'Intermediate',
        'instructor': 'Aarav Mehta',
        'instructor_role': 'Principal Engineer',
        'rating': 4.9,
        'reviews': 100,
        'students': '64.2k',
        'duration': '38h',
        'lessons_count': 10,
        'units_count': 1,
        'price': 19,
        'original_price': 89,
        'accent': '#818CF8',
        'illustration': 'code',
        'outcomes': <String>['Build APIs'],
        'curriculum': <Map<String, dynamic>>[],
        'is_published': true,
        'is_enrolled': false,
      });

      expect(course.id, 'fullstack-laravel-ai');
      expect(course.price, 19.0);
      expect(course.discountPercent, 79);

      final playerData = CoursePlayerData.fromJson(<String, dynamic>{
        'course': <String, dynamic>{
          'id': 'fullstack-laravel-ai',
          'title': 'Full-Stack Web & AI',
          'category_label': 'Web & AI Engineering',
          'instructor': 'Aarav Mehta',
          'outcomes': <String>['Build APIs'],
        },
        'is_enrolled': true,
        'is_admin': false,
        'units': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 1,
            'title': 'Unit 1',
            'lessons': <Map<String, dynamic>>[
              <String, dynamic>{
                'id': 10,
                'title': 'Intro Lesson',
                'duration': '08m',
                'is_free_preview': true,
                'can_watch': true,
                'is_completed': false,
                'has_video': true,
              },
            ],
          },
        ],
        'active_lesson': <String, dynamic>{
          'id': 10,
          'title': 'Intro Lesson',
          'duration': '08m',
          'is_free_preview': true,
          'is_completed': false,
        },
        'progress': <String, dynamic>{
          'completed_count': 0,
          'total_lessons': 1,
          'progress_percent': 0,
          'completed_lesson_ids': <int>[],
        },
        'playback': <String, dynamic>{
          'mode': 'hls',
          'stream_url': 'http://10.0.2.2:8000/api/v1/streams/lessons/intro/index.m3u8',
          'requires_auth_header': true,
        },
      });

      expect(playerData.playback.hasStream, isTrue);
      expect(playerData.playback.requiresAuthHeader, isTrue);
      expect(playerData.units.first.lessons.first.id, 10);
    });

    test('parses CourseBundleModel and OrderModel', () {
      final bundle = CourseBundleModel.fromJson(<String, dynamic>{
        'id': 2,
        'slug': 'ai-bundle',
        'title': 'AI Career Bundle',
        'course_ids': <String>['fullstack-laravel-ai', 'genai-llm-systems'],
        'bundle_price': 39,
        'original_price': 55,
        'is_fully_enrolled': false,
        'courses': <Map<String, dynamic>>[],
      });

      final order = OrderModel.fromJson(<String, dynamic>{
        'id': 9,
        'order_number': 'ORD-20261203-ABC123',
        'payment_method': 'upi',
        'payment_method_label': 'UPI / Instant QR',
        'payment_status': 'paid',
        'subtotal': 39,
        'discount_amount': 10,
        'total_amount': 29,
        'currency': 'USD',
        'course_ids': <String>['fullstack-laravel-ai'],
      });

      expect(bundle.courseIds.length, 2);
      expect(order.totalAmount, 29.0);
      expect(order.paymentMethodLabel, 'UPI / Instant QR');
    });
  });

  group('AppState session and cart', () {
    test('login persists token and logout clears token', () async {
      final store = MemoryTokenStore();
      final mockHttp = MockClient((http.Request request) async {
        if (request.url.path.endsWith('/auth/login')) {
          return http.Response(
            jsonEncode(<String, dynamic>{
              'token': 'sanctum-test-token',
              'token_type': 'Bearer',
              'user': <String, dynamic>{
                'id': 5,
                'name': 'Demo Student',
                'email': 'student@edupulse.test',
                'role': 'student',
                'role_label': 'Student',
                'is_admin': false,
                'enrolled_course_ids': <String>['visual-physics-jee'],
              },
            }),
            200,
          );
        }
        if (request.url.path.endsWith('/auth/logout')) {
          return http.Response(
            jsonEncode(<String, dynamic>{'message': 'Signed out successfully.'}),
            200,
          );
        }
        return http.Response('{}', 404);
      });

      final client = ApiClient(baseUrl: 'http://127.0.0.1:8000/api/v1', httpClient: mockHttp);
      final appState = AppState(tokenStore: store, apiClient: client);

      await appState.login(email: 'student@edupulse.test', password: 'password');

      expect(appState.isAuthenticated, isTrue);
      expect(appState.bearerToken, 'sanctum-test-token');
      expect(await store.readToken(), 'sanctum-test-token');
      expect(appState.isCourseEnrolled('visual-physics-jee'), isTrue);

      await appState.logout();

      expect(appState.isAuthenticated, isFalse);
      expect(appState.bearerToken, isNull);
      expect(await store.readToken(), isNull);
    });
  });
}
