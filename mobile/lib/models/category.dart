class CategoryModel {
  const CategoryModel({
    required this.id,
    required this.label,
    required this.count,
    required this.icon,
  });

  final String id;
  final String label;
  final int count;
  final String icon;

  factory CategoryModel.fromJson(Map<String, dynamic> json) {
    return CategoryModel(
      id: json['id'] as String? ?? 'all',
      label: json['label'] as String? ?? 'All Courses',
      count: (json['count'] as num?)?.toInt() ?? 0,
      icon: json['icon'] as String? ?? 'sparkles',
    );
  }
}
