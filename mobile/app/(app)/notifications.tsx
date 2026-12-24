import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  View,
  Text,
  FlatList,
  TouchableOpacity,
  ActivityIndicator,
  RefreshControl,
  StyleSheet,
} from 'react-native';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { notificationsApi, type InAppNotification } from '../../src/lib/notifications';
import { haptics } from '../../src/lib/haptics';
import React from 'react';
import { formatDistanceToNow } from 'date-fns';

export default function NotificationsScreen() {
  const router = useRouter();
  const qc = useQueryClient();

  const { data, isLoading, refetch, isRefetching } = useQuery({
    queryKey: ['notifications'],
    queryFn: () => notificationsApi.list(50),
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

  const handleTap = (n: InAppNotification) => {
    haptics.light();
    if (!n.read_at) markRead.mutate(n.id);

    const d = n.data;
    if (d.session_id && d.exam_subject_id) {
      router.push(`/exam/${d.exam_subject_id}?mode=exam`);
    } else if (d.attempt_id) {
      router.push(`/exam/${d.attempt_id}/result?attemptId=${d.attempt_id}`);
    }
  };

  if (isLoading) {
    return (
      <View style={styles.center}>
        <ActivityIndicator color="#14b8a6" size="large" />
      </View>
    );
  }

  const unread = data?.meta.unread_count ?? 0;
  const items = data?.data ?? [];

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <View>
          <Text style={styles.title}>Notifications</Text>
          <Text style={styles.subtitle}>
            {unread > 0 ? `${unread} unread` : 'All caught up'}
          </Text>
        </View>
        {unread > 0 && (
          <TouchableOpacity
            onPress={() => { haptics.light(); markAll.mutate(); }}
            style={styles.markAllBtn}
          >
            <Ionicons name="checkmark-done" size={14} color="#5eead4" />
            <Text style={styles.markAllText}>Mark all read</Text>
          </TouchableOpacity>
        )}
      </View>

      <FlatList
        data={items}
        keyExtractor={(item) => item.id}
        contentContainerStyle={{ padding: 16, paddingTop: 8 }}
        refreshControl={
          <RefreshControl
            refreshing={isRefetching}
            onRefresh={() => { void refetch(); }}
            tintColor="#14b8a6"
          />
        }
        ListEmptyComponent={
          <View style={styles.empty}>
            <Ionicons name="notifications-off-outline" size={56} color="#475569" />
            <Text style={styles.emptyTitle}>No notifications yet</Text>
            <Text style={styles.emptyHint}>
              Alerts for scheduled sessions, essay grades, and results will appear here.
            </Text>
          </View>
        }
        renderItem={({ item }) => (
          <TouchableOpacity
            onPress={() => handleTap(item)}
            style={[styles.row, !item.read_at && styles.rowUnread]}
            activeOpacity={0.7}
          >
            <View style={[styles.iconWrap, { backgroundColor: iconForType(item.data.type).bg }]}>
              <Ionicons
                name={iconForType(item.data.type).name as any}
                size={20}
                color={iconForType(item.data.type).fg}
              />
            </View>
            <View style={{ flex: 1 }}>
              <View style={{ flexDirection: 'row', alignItems: 'center', gap: 6 }}>
                {!item.read_at && <View style={styles.unreadDot} />}
                <Text style={styles.rowTitle} numberOfLines={1}>
                  {item.data.title}
                </Text>
              </View>
              <Text style={styles.rowBody} numberOfLines={3}>
                {item.data.body}
              </Text>
              <Text style={styles.rowTime}>
                {formatDistanceToNow(new Date(item.created_at), { addSuffix: true })}
              </Text>
            </View>
          </TouchableOpacity>
        )}
      />
    </View>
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
  container: { flex: 1, backgroundColor: '#0a0f1a' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#0a0f1a' },
  header: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    padding: 20,
    paddingBottom: 8,
  },
  title: { fontSize: 28, fontWeight: '700', color: '#ffffff', letterSpacing: -0.5 },
  subtitle: { fontSize: 13, color: '#5eead4', marginTop: 4, fontWeight: '500' },
  markAllBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 20,
    backgroundColor: 'rgba(20,184,166,0.15)',
    borderWidth: 1,
    borderColor: 'rgba(20,184,166,0.3)',
  },
  markAllText: { fontSize: 12, fontWeight: '600', color: '#5eead4' },
  row: {
    flexDirection: 'row',
    gap: 12,
    padding: 14,
    marginBottom: 8,
    borderRadius: 14,
    backgroundColor: 'rgba(255,255,255,0.03)',
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.06)',
  },
  rowUnread: {
    backgroundColor: 'rgba(20,184,166,0.08)',
    borderColor: 'rgba(20,184,166,0.25)',
  },
  iconWrap: {
    width: 44,
    height: 44,
    borderRadius: 12,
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
  rowTitle: { fontSize: 15, fontWeight: '600', color: '#ffffff', flex: 1 },
  rowBody: { fontSize: 13, color: '#94a3b8', marginTop: 4, lineHeight: 18 },
  rowTime: { fontSize: 11, color: '#64748b', marginTop: 6 },
  empty: { alignItems: 'center', paddingVertical: 80 },
  emptyTitle: { fontSize: 16, fontWeight: '600', color: '#ffffff', marginTop: 16 },
  emptyHint: {
    fontSize: 13,
    color: '#64748b',
    marginTop: 6,
    textAlign: 'center',
    maxWidth: 280,
  },
});
