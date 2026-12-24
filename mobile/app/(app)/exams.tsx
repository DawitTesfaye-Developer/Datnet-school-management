import { useState, useMemo } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import {
  View, Text, FlatList, TouchableOpacity, RefreshControl, ActivityIndicator,
  StyleSheet, Alert, TextInput, ScrollView,
} from 'react-native';
import { useRouter } from 'expo-router';
import { Ionicons } from '@expo/vector-icons';
import { LinearGradient } from 'expo-linear-gradient';
import Animated, { FadeIn, FadeInUp } from 'react-native-reanimated';
import { useAuth } from '../../src/lib/auth';
import { examsApi, type OnlineExam } from '../../src/lib/api';
import { haptics } from '../../src/lib/haptics';
import { SubjectIcon, subjectColor } from '../../src/components/SubjectIcon';
import { NotificationBell } from '../../src/components/NotificationBell';
import React from 'react';

type Filter = 'all' | 'not_started' | 'in_progress' | 'completed' | 'bookmarked';

export default function ExamsScreen() {
  const { user } = useAuth();
  const router = useRouter();
  const qc = useQueryClient();
  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState<Filter>('all');

  const { data, isLoading, refetch, isRefetching, error } = useQuery({
    queryKey: ['online-exams'],
    queryFn: examsApi.list,
    refetchInterval: 60000, // auto-refresh every minute for new sessions
    refetchOnWindowFocus: true,
  });

  const bookmarkMutation = useMutation({
    mutationFn: examsApi.toggleBookmark,
    onSuccess: () => qc.invalidateQueries({ queryKey: ['online-exams'] }),
  });

  const filtered = useMemo(() => {
    if (!data) return [];
    return data.filter((e) => {
      // Search
      if (search.trim()) {
        const q = search.toLowerCase();
        if (!e.exam_name.toLowerCase().includes(q) && !e.subject.toLowerCase().includes(q)) {
          return false;
        }
      }
      // Filter
      if (filter === 'all') return true;
      if (filter === 'bookmarked') return e.is_bookmarked;
      if (filter === 'completed') return e.attempt_status === 'submitted' || e.attempt_status === 'graded';
      return e.attempt_status === filter;
    });
  }, [data, search, filter]);

  const openExam = (item: OnlineExam, mode: 'exam' | 'practice') => {
    haptics.light();
    if (mode === 'practice') { router.push(`/exam/${item.id}?mode=practice`); return; }
    if (item.attempt_status === 'submitted' || item.attempt_status === 'graded') {
      if (item.attempt_id) router.push(`/exam/${item.id}/result?attemptId=${item.attempt_id}`);
      return;
    }
    router.push(`/exam/${item.id}?mode=exam`);
  };

  const chooseMode = (item: OnlineExam) => {
    if (item.attempt_status === 'submitted' || item.attempt_status === 'graded') {
      openExam(item, 'exam'); return;
    }
    Alert.alert(item.exam_name, 'Choose how to take this exam:', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Practice (instant feedback)', onPress: () => openExam(item, 'practice') },
      { text: 'Exam (graded)', onPress: () => openExam(item, 'exam') },
    ]);
  };

  if (isLoading) {
    return (
      <View style={styles.center}>
        <ActivityIndicator color="#14b8a6" size="large" />
        <Text style={styles.loadingText}>Loading exams…</Text>
      </View>
    );
  }

  return (
    <View style={styles.container}>
      {/* Gradient header */}
      <LinearGradient
        colors={['#0f172a', '#0a0f1a']}
        style={styles.header}
      >
        <View style={{ flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' }}>
          <View style={{ flex: 1 }}>
            <Text style={styles.greeting}>
              Hello, {user?.name?.split(' ')[0] ?? 'Student'} 👋
            </Text>
            <Text style={styles.title}>Available Exams</Text>
          </View>
          <NotificationBell />
        </View>
        <Text style={styles.subtitle}>
          {data?.length ?? 0} exam{(data?.length ?? 0) !== 1 ? 's' : ''} · Grade 12
        </Text>
      </LinearGradient>

      {/* Search bar */}
      <View style={styles.searchRow}>
        <View style={styles.searchBox}>
          <Ionicons name="search" size={18} color="#64748b" />
          <TextInput
            value={search}
            onChangeText={setSearch}
            placeholder="Search exams or subjects..."
            placeholderTextColor="#64748b"
            style={styles.searchInput}
          />
          {search.length > 0 && (
            <TouchableOpacity onPress={() => setSearch('')} hitSlop={10}>
              <Ionicons name="close-circle" size={18} color="#64748b" />
            </TouchableOpacity>
          )}
        </View>
      </View>

      {/* Filter pills */}
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.filterRow}
      >
        {([
          ['all', 'All', 'apps'],
          ['not_started', 'New', 'sparkles'],
          ['in_progress', 'In progress', 'play-circle'],
          ['completed', 'Done', 'checkmark-circle'],
          ['bookmarked', 'Saved', 'bookmark'],
        ] as [Filter, string, any][]).map(([f, label, icon]) => {
          const active = filter === f;
          return (
            <TouchableOpacity
              key={f}
              onPress={() => { haptics.light(); setFilter(f); }}
              style={[styles.filterPill, active && styles.filterPillActive]}
            >
              <Ionicons name={icon} size={14} color={active ? '#fff' : '#94a3b8'} />
              <Text style={[styles.filterText, active && styles.filterTextActive]}>
                {label}
              </Text>
            </TouchableOpacity>
          );
        })}
      </ScrollView>

      {error ? (
        <View style={styles.errorBox}>
          <Text style={styles.errorText}>{String((error as Error).message)}</Text>
        </View>
      ) : null}

      <FlatList
        data={filtered}
        keyExtractor={(item) => item.id}
        contentContainerStyle={{ padding: 16, paddingTop: 8 }}
        refreshControl={<RefreshControl refreshing={isRefetching} onRefresh={() => { void refetch(); }} tintColor="#14b8a6" />}
        ListEmptyComponent={
          <Animated.View entering={FadeIn} style={styles.empty}>
            <Ionicons name="document-text-outline" size={48} color="#475569" />
            <Text style={styles.emptyText}>
              {search ? 'No exams match your search' : 'No exams yet'}
            </Text>
            <Text style={styles.emptyHint}>
              {search ? 'Try a different keyword' : 'Check back when your school publishes new exams.'}
            </Text>
          </Animated.View>
        }
        renderItem={({ item, index }) => (
          <Animated.View entering={FadeInUp.delay(index * 50).duration(300)}>
            <ExamCard
              item={item}
              onPress={() => chooseMode(item)}
              onBookmark={() => { haptics.selection(); bookmarkMutation.mutate(item.id); }}
            />
          </Animated.View>
        )}
      />
    </View>
  );
}

function ExamCard({
  item, onPress, onBookmark,
}: {
  item: OnlineExam;
  onPress: () => void;
  onBookmark: () => void;
}) {
  const done = item.attempt_status === 'submitted' || item.attempt_status === 'graded';
  const inProgress = item.attempt_status === 'in_progress';
  const { fg: subjectFg } = subjectColor(item.subject);

  return (
    <TouchableOpacity onPress={onPress} style={styles.card} activeOpacity={0.8}>
      {/* Left colored strip */}
      <View style={[styles.cardStrip, { backgroundColor: subjectFg }]} />

      <View style={styles.cardBody}>
        <View style={styles.cardTop}>
          <SubjectIcon subject={item.subject} size={44} />
          <View style={{ flex: 1, marginLeft: 12 }}>
            <Text style={styles.examName} numberOfLines={1}>{item.exam_name}</Text>
            <Text style={styles.examSubject} numberOfLines={1}>
              {item.subject} · {item.grade_level}
            </Text>
          </View>
          <TouchableOpacity onPress={onBookmark} hitSlop={10} style={styles.bookmarkBtn}>
            <Ionicons
              name={item.is_bookmarked ? 'bookmark' : 'bookmark-outline'}
              size={22}
              color={item.is_bookmarked ? '#fbbf24' : '#64748b'}
            />
          </TouchableOpacity>
        </View>

        <View style={styles.metaRow}>
          <MetaChip icon="help-circle-outline" label={`${item.question_count} Qs`} />
          {item.duration_minutes && <MetaChip icon="time-outline" label={`${item.duration_minutes} min`} />}
          <MetaChip icon="ribbon-outline" label={`${item.max_score} marks`} />
        </View>

        {item.session && <SessionBadge session={item.session} />}

        {done && item.percentage && (
          <View style={styles.resultRow}>
            <Text style={styles.resultLabel}>Your score</Text>
            <View style={[styles.scorePill, {
              backgroundColor: Number(item.percentage) >= 50
                ? 'rgba(16,185,129,0.2)' : 'rgba(239,68,68,0.2)',
            }]}>
              <Text style={[styles.scoreText, {
                color: Number(item.percentage) >= 50 ? '#34d399' : '#f87171',
              }]}>
                {Number(item.percentage).toFixed(0)}%
              </Text>
            </View>
          </View>
        )}

        {item.practice_attempts > 0 && (
          <View style={styles.practiceInfo}>
            <Ionicons name="refresh-circle-outline" size={14} color="#60a5fa" />
            <Text style={styles.practiceText}>
              Practiced {item.practice_attempts}× 
            </Text>
          </View>
        )}

        <View style={styles.cardFooter}>
          <StatusPill status={item.attempt_status} />
          <Text style={styles.cardCTA}>
            {done ? 'View result' : inProgress ? 'Resume' : 'Start'} →
          </Text>
        </View>
      </View>
    </TouchableOpacity>
  );
}

function SessionBadge({ session }: { session: NonNullable<OnlineExam['session']> }) {
  const state = session.state;
  const config = {
    scheduled: { bg: 'rgba(96,165,250,0.15)', fg: '#60a5fa', icon: 'calendar-outline', label: 'Scheduled' },
    live: { bg: 'rgba(16,185,129,0.2)', fg: '#34d399', icon: 'radio-button-on', label: 'LIVE NOW' },
    ended: { bg: 'rgba(100,116,139,0.15)', fg: '#94a3b8', icon: 'time-outline', label: 'Ended' },
    cancelled: { bg: 'rgba(239,68,68,0.15)', fg: '#f87171', icon: 'close-circle', label: 'Cancelled' },
  }[state];

  const now = Date.now();
  const startsAt = new Date(session.starts_at).getTime();
  const endsAt = new Date(session.ends_at).getTime();

  let timeHint = '';
  let urgent = false;
  if (state === 'scheduled') {
    const mins = Math.round((startsAt - now) / 60000);
    timeHint = mins > 60 ? `in ${Math.round(mins / 60)}h` : `in ${Math.max(1, mins)}m`;
    urgent = mins <= 15;
  } else if (state === 'live') {
    const mins = Math.round((endsAt - now) / 60000);
    timeHint = mins > 60 ? `${Math.round(mins / 60)}h left` : `${Math.max(1, mins)}m left`;
  }

  return (
    <View style={[styles.sessionBadge, { backgroundColor: config.bg }]}>
      <Ionicons name={config.icon as any} size={11} color={config.fg} />
      <Text style={[styles.sessionBadgeText, { color: config.fg }]}>
        {config.label}{timeHint ? ` · ${timeHint}` : ''}{urgent ? ' · starts soon' : ''}
      </Text>
    </View>
  );
}

function StatusPill({ status }: { status: string }) {
  const config = ({
    not_started: { bg: 'rgba(100,116,139,0.2)', fg: '#94a3b8', label: 'NEW' },
    in_progress: { bg: 'rgba(251,191,36,0.2)', fg: '#fbbf24', label: 'IN PROGRESS' },
    submitted:   { bg: 'rgba(59,130,246,0.2)', fg: '#60a5fa', label: 'SUBMITTED' },
    graded:      { bg: 'rgba(20,184,166,0.25)', fg: '#5eead4', label: 'GRADED' },
  } as Record<string, { bg: string; fg: string; label: string }>)[status] ?? {
    bg: 'rgba(100,116,139,0.2)', fg: '#94a3b8', label: status.toUpperCase(),
  };
  return (
    <View style={[styles.pill, { backgroundColor: config.bg }]}>
      <Text style={[styles.pillText, { color: config.fg }]}>{config.label}</Text>
    </View>
  );
}

function MetaChip({ icon, label }: { icon: any; label: string }) {
  return (
    <View style={styles.metaChip}>
      <Ionicons name={icon} size={13} color="#94a3b8" />
      <Text style={styles.metaChipText}>{label}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#0a0f1a' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#0a0f1a' },
  loadingText: { color: '#94a3b8', marginTop: 12 },
  header: { paddingTop: 40, paddingHorizontal: 20, paddingBottom: 16 },
  greeting: { fontSize: 13, color: '#94a3b8' },
  title: { fontSize: 30, fontWeight: '700', color: '#ffffff', marginTop: 4, letterSpacing: -0.7 },
  subtitle: { fontSize: 13, color: '#5eead4', marginTop: 6, fontWeight: '500' },

  searchRow: { paddingHorizontal: 16, paddingBottom: 12 },
  searchBox: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: 'rgba(255,255,255,0.05)',
    borderRadius: 12, paddingHorizontal: 12, paddingVertical: 10,
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)',
  },
  searchInput: { flex: 1, color: '#ffffff', fontSize: 14, padding: 0 },

  filterRow: { paddingHorizontal: 16, gap: 8, paddingBottom: 12 },
  filterPill: {
    flexDirection: 'row', alignItems: 'center', gap: 6,
    paddingHorizontal: 12, paddingVertical: 7, borderRadius: 20,
    backgroundColor: 'rgba(255,255,255,0.06)',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.08)',
  },
  filterPillActive: { backgroundColor: '#14b8a6', borderColor: '#14b8a6' },
  filterText: { fontSize: 12, fontWeight: '600', color: '#94a3b8' },
  filterTextActive: { color: '#ffffff' },

  card: {
    flexDirection: 'row', backgroundColor: 'rgba(15,23,42,0.7)',
    borderRadius: 16, marginBottom: 12, overflow: 'hidden',
    borderWidth: 1, borderColor: 'rgba(255,255,255,0.06)',
  },
  cardStrip: { width: 4 },
  cardBody: { flex: 1, padding: 16 },
  cardTop: { flexDirection: 'row', alignItems: 'flex-start', marginBottom: 12 },
  examName: { fontSize: 16, fontWeight: '600', color: '#ffffff' },
  examSubject: { fontSize: 12, color: '#94a3b8', marginTop: 3 },
  bookmarkBtn: { padding: 4 },
  metaRow: { flexDirection: 'row', gap: 8, flexWrap: 'wrap' },
  metaChip: {
    flexDirection: 'row', alignItems: 'center', gap: 4,
    backgroundColor: 'rgba(255,255,255,0.05)',
    paddingHorizontal: 8, paddingVertical: 4, borderRadius: 6,
  },
  metaChipText: { fontSize: 11, color: '#cbd5e1' },
  resultRow: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    marginTop: 12, paddingTop: 12,
    borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,0.06)',
  },
  resultLabel: { fontSize: 12, color: '#94a3b8' },
  scorePill: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 8 },
  scoreText: { fontSize: 16, fontWeight: '700' },
  practiceInfo: { flexDirection: 'row', alignItems: 'center', gap: 4, marginTop: 8 },
  practiceText: { fontSize: 11, color: '#60a5fa', fontWeight: '500' },
  cardFooter: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    marginTop: 12,
  },
  pill: { borderRadius: 20, paddingHorizontal: 8, paddingVertical: 3 },
  pillText: { fontSize: 9, fontWeight: '700', letterSpacing: 0.5 },
  cardCTA: { fontSize: 12, fontWeight: '600', color: '#14b8a6' },
  sessionBadge: { flexDirection: 'row', alignItems: 'center', gap: 4, alignSelf: 'flex-start', paddingHorizontal: 8, paddingVertical: 3, borderRadius: 6, marginBottom: 8 },
  sessionBadgeText: { fontSize: 10, fontWeight: '700', letterSpacing: 0.4 },

  empty: { alignItems: 'center', padding: 60 },
  emptyText: { color: '#ffffff', fontSize: 15, fontWeight: '600', marginTop: 12 },
  emptyHint: { color: '#64748b', fontSize: 13, marginTop: 6, textAlign: 'center' },
  errorBox: {
    margin: 16, padding: 12, borderRadius: 8,
    backgroundColor: 'rgba(239,68,68,0.15)',
    borderWidth: 1, borderColor: 'rgba(239,68,68,0.3)',
  },
  errorText: { color: '#fca5a5', fontSize: 13 },
});
