import { useState, useRef, useEffect } from 'react';
import { View, Text, TouchableOpacity, Modal, ScrollView, StyleSheet } from 'react-native';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { Ionicons } from '@expo/vector-icons';
import { useRouter } from 'expo-router';
import { formatDistanceToNow } from 'date-fns';
import { notificationsApi, type InAppNotification } from '../lib/notifications';
import { haptics } from '../lib/haptics';

type Props = {
  onNavigate?: () => void;
};

export function NotificationBell({ onNavigate }: Props) {
  const [open, setOpen] = useState(false);
  const qc = useQueryClient();
  const router = useRouter();

  const { data } = useQuery({
    queryKey: ['notifications'],
    queryFn: () => notificationsApi.list(20),
    refetchInterval: 30_000,
  });

  const markRead = useMutation({
    mutationFn: notificationsApi.markRead,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['notifications'] }),
  });

  const markAll = useMutation({
    mutationFn: notificationsApi.markAllRead,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['notifications'] }),
  });

  const unread = data?.meta.unread_count ?? 0;

  const handleTap = (n: InAppNotification) => {
    haptics.light();
    if (!n.read_at) markRead.mutate(n.id);

    // Deep link based on notification type
    const d = n.data;
    if (d.session_id && d.exam_subject_id) {
      router.push(`/exam/${d.exam_subject_id}?mode=exam`);
    } else if (d.attempt_id) {
      router.push(`/exam/${d.attempt_id}/result?attemptId=${d.attempt_id}`);
    }
    // Otherwise just mark read
    setOpen(false);
    onNavigate?.();
  };

  return (
    <>
      <TouchableOpacity
        onPress={() => { haptics.selection(); setOpen(true); }}
        style={styles.bellBtn}
        hitSlop={10}
      >
        <Ionicons name="notifications-outline" size={22} color="#94a3b8" />
        {unread > 0 && (
          <View style={styles.badge}>
            <Text style={styles.badgeText}>{unread > 99 ? '99+' : unread}</Text>
          </View>
        )}
      </TouchableOpacity>

      <Modal visible={open} animationType="slide" transparent onRequestClose={() => setOpen(false)}>
        <View style={styles.backdrop}>
          <View style={styles.sheet}>
            <View style={styles.header}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}>
                <Ionicons name="notifications" size={20} color="#5eead4" />
                <Text style={styles.headerTitle}>Notifications</Text>
                {unread > 0 && (
                  <View style={styles.headerBadge}>
                    <Text style={styles.headerBadgeText}>{unread}</Text>
                  </View>
                )}
              </View>
              <View style={{ flexDirection: 'row', gap: 12 }}>
                {unread > 0 && (
                  <TouchableOpacity onPress={() => { haptics.light(); markAll.mutate(); }} hitSlop={10}>
                    <Text style={styles.markAllText}>Mark all read</Text>
                  </TouchableOpacity>
                )}
                <TouchableOpacity onPress={() => setOpen(false)} hitSlop={10}>
                  <Ionicons name="close" size={22} color="#94a3b8" />
                </TouchableOpacity>
              </View>
            </View>

            <ScrollView contentContainerStyle={{ padding: 12 }}>
              {(!data || data.data.length === 0) ? (
                <View style={styles.empty}>
                  <Ionicons name="notifications-off-outline" size={48} color="#475569" />
                  <Text style={styles.emptyText}>No notifications yet</Text>
                  <Text style={styles.emptyHint}>
                    You'll see alerts here for scheduled sessions, essay grades, and more.
                  </Text>
                </View>
              ) : (
                data.data.map((n) => (
                  <NotificationRow
                    key={n.id}
                    notification={n}
                    onTap={() => handleTap(n)}
                  />
                ))
              )}
            </ScrollView>
          </View>
        </View>
      </Modal>
    </>
  );
}

function NotificationRow({
  notification: n,
  onTap,
}: {
  notification: InAppNotification;
  onTap: () => void;
}) {
  const icon = iconForType(n.data.type);
  return (
    <TouchableOpacity
      onPress={onTap}
      style={[styles.row, !n.read_at && styles.rowUnread]}
      activeOpacity={0.7}
    >
      <View style={[styles.iconWrap, { backgroundColor: icon.bg }]}>
        <Ionicons name={icon.name as any} size={18} color={icon.fg} />
      </View>
      <View style={{ flex: 1 }}>
        <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
          {!n.read_at && <View style={styles.unreadDot} />}
          <Text style={styles.rowTitle} numberOfLines={1}>{n.data.title}</Text>
        </View>
        <Text style={styles.rowBody} numberOfLines={2}>{n.data.body}</Text>
        <Text style={styles.rowTime}>
          {formatDistanceToNow(new Date(n.created_at), { addSuffix: true })}
        </Text>
      </View>
    </TouchableOpacity>
  );
}

function iconForType(type: string): { name: string; bg: string; fg: string } {
  switch (type) {
    case 'session.scheduled':
      return { name: 'calendar', bg: 'rgba(96,165,250,0.15)', fg: '#60a5fa' };
    case 'exam.published':
      return { name: 'ribbon', bg: 'rgba(20,184,166,0.15)', fg: '#5eead4' };
    case 'essay.graded':
      return { name: 'checkmark-done', bg: 'rgba(16,185,129,0.15)', fg: '#34d399' };
    case 'announcement':
      return { name: 'megaphone', bg: 'rgba(251,191,36,0.15)', fg: '#fbbf24' };
    default:
      return { name: 'notifications', bg: 'rgba(100,116,139,0.15)', fg: '#94a3b8' };
  }
}

const styles = StyleSheet.create({
  bellBtn: { padding: 6, position: 'relative' },
  badge: {
    position: 'absolute',
    top: 0,
    right: 0,
    minWidth: 16,
    height: 16,
    paddingHorizontal: 4,
    borderRadius: 8,
    backgroundColor: '#fbbf24',
    alignItems: 'center',
    justifyContent: 'center',
    shadowColor: '#fbbf24',
    shadowOpacity: 0.6,
    shadowRadius: 6,
  },
  badgeText: { fontSize: 9, fontWeight: '700', color: '#0a0f1a' },
  backdrop: { flex: 1, backgroundColor: 'rgba(0,0,0,0.7)', justifyContent: 'flex-end' },
  sheet: {
    backgroundColor: '#0f172a',
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    height: '85%',
    borderTopWidth: 1,
    borderColor: 'rgba(45,212,191,0.3)',
  },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 16,
    borderBottomWidth: 1,
    borderBottomColor: 'rgba(255,255,255,0.06)',
  },
  headerTitle: { fontSize: 18, fontWeight: '600', color: '#ffffff' },
  headerBadge: {
    paddingHorizontal: 6,
    paddingVertical: 1,
    borderRadius: 10,
    backgroundColor: '#fbbf24',
    marginLeft: 4,
  },
  headerBadgeText: { fontSize: 10, fontWeight: '700', color: '#0a0f1a' },
  markAllText: { fontSize: 13, fontWeight: '600', color: '#5eead4' },
  row: {
    flexDirection: 'row',
    gap: 12,
    padding: 12,
    marginBottom: 8,
    borderRadius: 12,
    backgroundColor: 'rgba(255,255,255,0.03)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.06)',
  },
  rowUnread: {
    backgroundColor: 'rgba(20,184,166,0.08)',
    borderColor: 'rgba(20,184,166,0.25)',
  },
  iconWrap: {
    width: 40,
    height: 40,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  unreadDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: '#14b8a6',
    shadowColor: '#14b8a6',
    shadowOpacity: 0.8,
    shadowRadius: 4,
  },
  rowTitle: { fontSize: 14, fontWeight: '600', color: '#ffffff', flex: 1 },
  rowBody: { fontSize: 12, color: '#94a3b8', marginTop: 3, lineHeight: 16 },
  rowTime: { fontSize: 10, color: '#64748b', marginTop: 4 },
  empty: { alignItems: 'center', paddingVertical: 60 },
  emptyText: { fontSize: 15, fontWeight: '600', color: '#ffffff', marginTop: 12 },
  emptyHint: {
    fontSize: 13,
    color: '#64748b',
    marginTop: 6,
    textAlign: 'center',
    maxWidth: 260,
  },
});
