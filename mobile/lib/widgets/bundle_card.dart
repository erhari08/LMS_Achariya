import 'package:flutter/material.dart';

import '../core/theme/app_theme.dart';
import '../models/bundle.dart';

class BundleCard extends StatelessWidget {
  const BundleCard({
    super.key,
    required this.bundle,
    required this.onBuyBundle,
  });

  final CourseBundleModel bundle;
  final VoidCallback onBuyBundle;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 300,
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [AppTheme.brand950, AppTheme.brand800],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              if (bundle.badge != null && bundle.badge!.isNotEmpty)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: AppTheme.accent500,
                    borderRadius: BorderRadius.circular(999),
                  ),
                  child: Text(
                    bundle.badge!,
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.slate900,
                    ),
                  ),
                ),
              const Spacer(),
              Text(
                '${bundle.courseIds.length} Courses',
                style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFFFDE68A),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            bundle.title,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              fontSize: 16,
              height: 1.25,
            ),
          ),
          const SizedBox(height: 6),
          if (bundle.subtitle != null)
            Text(
              bundle.subtitle!,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: Colors.white.withAlpha(204),
                fontSize: 12,
              ),
            ),
          const Spacer(),
          Row(
            children: [
              Text(
                '\$${bundle.bundlePrice.toStringAsFixed(0)}',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 20,
                  fontWeight: FontWeight.w900,
                ),
              ),
              if (bundle.originalPrice > bundle.bundlePrice) ...[
                const SizedBox(width: 8),
                Text(
                  '\$${bundle.originalPrice.toStringAsFixed(0)}',
                  style: TextStyle(
                    color: Colors.white.withAlpha(166),
                    fontSize: 13,
                    decoration: TextDecoration.lineThrough,
                  ),
                ),
              ],
              const Spacer(),
              ElevatedButton(
                onPressed: bundle.isFullyEnrolled ? null : onBuyBundle,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppTheme.accent500,
                  foregroundColor: AppTheme.slate900,
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                ),
                child: Text(
                  bundle.isFullyEnrolled ? 'Owned' : 'Get Bundle',
                  style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}
