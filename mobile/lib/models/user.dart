class UserModel {
  const UserModel({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    required this.roleLabel,
    required this.isAdmin,
    this.avatar,
    this.provider,
    this.enrolledCourseIds = const <String>[],
  });

  final int id;
  final String name;
  final String email;
  final String role;
  final String roleLabel;
  final bool isAdmin;
  final String? avatar;
  final String? provider;
  final List<String> enrolledCourseIds;

  String get initials {
    final parts = name.trim().split(RegExp(r'\s+')).where((e) => e.isNotEmpty).toList();
    if (parts.isEmpty) {
      return 'AL';
    }
    if (parts.length == 1) {
      return parts.first.substring(0, 1).toUpperCase();
    }
    return '${parts.first[0]}${parts[1][0]}'.toUpperCase();
  }

  factory UserModel.fromJson(Map<String, dynamic> json) {
    final rawIds = json['enrolled_course_ids'] as List<dynamic>? ?? const <dynamic>[];
    return UserModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name'] as String? ?? 'Learner',
      email: json['email'] as String? ?? '',
      role: json['role'] as String? ?? 'student',
      roleLabel: json['role_label'] as String? ?? 'Student',
      isAdmin: json['is_admin'] as bool? ?? false,
      avatar: json['avatar'] as String?,
      provider: json['provider'] as String?,
      enrolledCourseIds: rawIds.map((e) => e.toString()).toList(),
    );
  }
}
