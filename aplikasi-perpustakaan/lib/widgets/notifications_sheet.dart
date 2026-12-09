import 'package:flutter/material.dart';

import '../models/models.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';
import 'app_ui.dart';

enum _Filter { semua, pinjaman, jatuhTempo, denda, reservasi, info }

class NotificationsSheet extends StatefulWidget {
  const NotificationsSheet({
    super.key,
    required this.notifications,
    required this.readIds,
    required this.onMarkRead,
    required this.onMarkAllRead,
    required this.onOpen,
  });

  final List<AppNotification> notifications;
  final Set<String> readIds;
  final ValueChanged<String> onMarkRead;
  final VoidCallback onMarkAllRead;
  final ValueChanged<AppNotification> onOpen;

  @override
  State<NotificationsSheet> createState() => _NotificationsSheetState();
}

class _NotificationsSheetState extends State<NotificationsSheet> {
  _Filter _filter = _Filter.semua;
  late Set<String> _readIds = Set<String>.from(widget.readIds);

  bool _matches(AppNotification notification) {
    switch (_filter) {
      case _Filter.semua:
        return true;
      case _Filter.pinjaman:
        return notification.type == AppNotificationType.loan ||
            notification.type == AppNotificationType.overdue ||
            notification.type == AppNotificationType.dueSoon;
      case _Filter.jatuhTempo:
        return notification.type == AppNotificationType.overdue ||
            notification.type == AppNotificationType.dueSoon;
      case _Filter.denda:
        return notification.type == AppNotificationType.fine;
      case _Filter.reservasi:
        return notification.type == AppNotificationType.reservation;
      case _Filter.info:
        return notification.type == AppNotificationType.info;
    }
  }

  void _markRead(String id) {
    if (_readIds.add(id)) setState(() {});
    widget.onMarkRead(id);
  }

  void _markAllRead() {
    setState(() {
      _readIds = widget.notifications.map((AppNotification n) => n.id).toSet();
    });
    widget.onMarkAllRead();
  }

  void _open(AppNotification notification) {
    _markRead(notification.id);
    Navigator.of(context).pop();
    widget.onOpen(notification);
  }

  @override
  Widget build(BuildContext context) {
    final List<AppNotification> items = widget.notifications
        .where(_matches)
        .toList();
    final int unread = widget.notifications
        .where((AppNotification n) => !_readIds.contains(n.id))
        .length;

    return Container(
      height: MediaQuery.sizeOf(context).height * 0.8,
      decoration: const BoxDecoration(
        color: AppColors.background,
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      child: Column(
        children: <Widget>[
          Container(
            width: 42,
            height: 4,
            margin: const EdgeInsets.only(top: 10, bottom: 6),
            decoration: BoxDecoration(
              color: AppColors.line,
              borderRadius: BorderRadius.circular(2),
            ),
          ),
          Padding(
            padding: const EdgeInsets.fromLTRB(20, 6, 12, 10),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Notifikasi',
                        style: TextStyle(
                          fontSize: 19,
                          fontWeight: FontWeight.w900,
                          color: AppColors.ink,
                        ),
                      ),
                      SizedBox(height: 2),
                      Text(
                        'Pengingat jatuh tempo, denda, dan reservasi.',
                        style: TextStyle(fontSize: 12, color: AppColors.muted),
                      ),
                    ],
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  tooltip: 'Tutup',
                  icon: const Icon(Icons.close_rounded, color: AppColors.muted),
                ),
              ],
            ),
          ),
          if (unread > 0)
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
              child: Row(
                children: <Widget>[
                  Expanded(
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 9,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.primary.withValues(alpha: 0.07),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(
                        children: <Widget>[
                          const Icon(
                            Icons.mark_email_unread_outlined,
                            size: 16,
                            color: AppColors.primary,
                          ),
                          const SizedBox(width: 7),
                          Text(
                            '$unread notifikasi belum dibaca',
                            style: const TextStyle(
                              fontSize: 11.5,
                              fontWeight: FontWeight.w700,
                              color: AppColors.primaryDark,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  TextButton(
                    onPressed: _markAllRead,
                    child: const Text('Tandai dibaca'),
                  ),
                ],
              ),
            ),
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16),
            child: SizedBox(
              height: 36,
              child: ListView(
                scrollDirection: Axis.horizontal,
                children: <Widget>[
                  _chip('Semua', _Filter.semua),
                  _chip('Pinjaman', _Filter.pinjaman),
                  _chip('Jatuh tempo', _Filter.jatuhTempo),
                  _chip('Denda', _Filter.denda),
                  _chip('Reservasi', _Filter.reservasi),
                  _chip('Info', _Filter.info),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Expanded(
            child: items.isEmpty
                ? const EmptyState(
                    icon: Icons.notifications_none_rounded,
                    title: 'Tidak ada notifikasi',
                    message: 'Pengingat penting dari perpustakaan akan tampil di sini.',
                  )
                : ListView(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 24),
                    children: items.map(_notificationCard).toList(),
                  ),
          ),
        ],
      ),
    );
  }

  Widget _chip(String label, _Filter filter) {
    final bool selected = _filter == filter;
    return Padding(
      padding: const EdgeInsets.only(right: 7),
      child: ChoiceChip(
        label: Text(label),
        selected: selected,
        onSelected: (_) => setState(() => _filter = filter),
        showCheckmark: false,
        labelStyle: TextStyle(
          fontSize: 11.5,
          fontWeight: FontWeight.w700,
          color: selected ? Colors.white : AppColors.muted,
        ),
        selectedColor: AppColors.primary,
        backgroundColor: Colors.white,
        side: BorderSide(color: selected ? AppColors.primary : AppColors.line),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
      ),
    );
  }

  Widget _notificationCard(AppNotification notification) {
    final bool read = _readIds.contains(notification.id);
    final (IconData icon, Color color) = _style(notification);
    return Padding(
      padding: const EdgeInsets.only(bottom: 9),
      child: InkWell(
        onTap: () => _open(notification),
        borderRadius: BorderRadius.circular(17),
        child: Container(
          padding: const EdgeInsets.all(13),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(17),
            border: Border.all(
              color: read ? AppColors.line : color.withValues(alpha: 0.3),
            ),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Icon(icon, color: color, size: 19),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Row(
                      children: <Widget>[
                        Expanded(
                          child: Text(
                            notification.title,
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: read
                                  ? FontWeight.w700
                                  : FontWeight.w900,
                              color: AppColors.ink,
                            ),
                          ),
                        ),
                        if (!read)
                          Container(
                            width: 7,
                            height: 7,
                            decoration: BoxDecoration(
                              color: color,
                              shape: BoxShape.circle,
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 3),
                    Text(
                      notification.message,
                      style: const TextStyle(
                        fontSize: 11.5,
                        height: 1.45,
                        color: AppColors.muted,
                      ),
                    ),
                    if (notification.waktu != null) ...<Widget>[
                      const SizedBox(height: 5),
                      Text(
                        formatTanggal(notification.waktu),
                        style: const TextStyle(
                          fontSize: 10,
                          color: AppColors.muted,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              const Padding(
                padding: EdgeInsets.only(left: 4, top: 8),
                child: Icon(
                  Icons.chevron_right_rounded,
                  size: 18,
                  color: AppColors.muted,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  (IconData, Color) _style(AppNotification notification) {
    if (notification.id.startsWith('fine-paid-')) {
      return (Icons.check_circle_outline_rounded, AppColors.success);
    }
    if (notification.id.startsWith('loan-rejected-')) {
      return (Icons.cancel_outlined, AppColors.danger);
    }
    if (notification.id.startsWith('loan-approved-')) {
      return (Icons.check_circle_outline_rounded, AppColors.success);
    }
    return switch (notification.type) {
      AppNotificationType.overdue => (
        Icons.warning_amber_rounded,
        AppColors.danger,
      ),
      AppNotificationType.dueSoon => (Icons.schedule_rounded, AppColors.accent),
      AppNotificationType.loan => (
        Icons.menu_book_rounded,
        AppColors.primary,
      ),
      AppNotificationType.fine => (Icons.payments_outlined, AppColors.danger),
      AppNotificationType.reservation => (
        Icons.bookmark_added_rounded,
        AppColors.success,
      ),
      AppNotificationType.info => (
        Icons.info_outline_rounded,
        AppColors.primary,
      ),
    };
  }
}
