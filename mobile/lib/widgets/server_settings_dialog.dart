import 'package:flutter/material.dart';

import '../state/app_scope.dart';

Future<void> showServerSettingsDialog(BuildContext context) async {
  final state = AppScope.of(context);
  final controller = TextEditingController(text: state.apiBaseUrl);

  final updated = await showDialog<String>(
    context: context,
    builder: (dialogContext) {
      return AlertDialog(
        title: const Text('API Server URL'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Android emulator uses http://10.0.2.2:8000/api/v1. '
              'For a physical device on Wi-Fi, enter your PC LAN IP.',
              style: TextStyle(fontSize: 12),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: controller,
              keyboardType: TextInputType.url,
              decoration: const InputDecoration(
                labelText: 'Base API URL',
                hintText: 'http://10.0.2.2:8000/api/v1',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(),
            child: const Text('Cancel'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(dialogContext).pop(controller.text.trim()),
            child: const Text('Save'),
          ),
        ],
      );
    },
  );

  if (updated != null && updated.isNotEmpty) {
    await state.updateServerBaseUrl(updated);
    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('API endpoint updated to ${state.apiBaseUrl}')),
      );
    }
  }
}
