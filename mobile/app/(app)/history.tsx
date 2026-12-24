import { useQuery } from '@tanstack/react-query';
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
import Animated, { FadeInUp } from 'react-native-reanimated';
import { examsApi } from '../../src/lib/api';

type HistoryItem = {
  attempt_id: string;
  exam: string;
  subject: string;
  mode: 'exam' | 'practice';
  submitted_at: string;
  percentage: string | null;
  status: string;
};

export default function HistoryScreen() {
  const router = useRouter();
  const { data, isLoading, refetch, isRefetching } = useQuery({
    queryKey: ['exam-history'],
    queryFn: examsApi.history,
  });

  if (isLoading) {
    return (
      <View style={styles.center}>
        <ActivityIndicator color="#14b8a6" size="large" />
      </View>
    );
  }

  const items = (data ?? []) as HistoryItem[];

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <Text style={styles.title}>History</Text>
        <Text style={styles.subtitle}>
          {items.length} completed exam{items.length !== 1 ? 's' : ''}
        </Text>
      </View>

      <FlatList
        data={items}
        keyExtractor={(item) => item.attempt_id}
        contentContainerStyle={{ padding: 16, paddingTop: 8 }}
        refreshControl={
          <RefreshControl refreshing={isRefetching} onRefresh={refetch} tintColor="#14b8a6" />
        }
        ListEmptyComponent={
          <View style={styles.empty}>
            <Ionicons name="time-outline" size={56} color="#475569" />
            <Text style={styles.emptyTitle}>No exams completed yet</Text>
            <Text style={styles.emptyHint}>
              Your submitted exams will appear here so you can review them anytime.
            </Text>
          </View>
        }
        renderItem={({ item, index }) => {
          const pct = item.percentage ? Number(item.percentage) : null;
          const passed = pct !== null && pct >= 50;
          return (
            <Animated.View entering={FadeInUp.delay(index * 40).duration(300)}>
              <TouchableOpacity
                onPress={() =>
                  router.push(`/exam/${item.attempt_id}/result?attemptId=${item.attempt_id}`)
                }
                style={styles.card}
                activeOpacity={0.8}
              >
                <View
                  style={[
                    styles.modeBadge,
                    {
                      backgroundColor:
                        item.mode === 'practice'
                          ? 'rgba(96,165,250,0.2)'
                          : 'rgba(20,184,166,0.2)',
                    },
                  ]}
                >
                  <Ionicons
                    name={item.mode === 'practice' ? 'refresh' : 'document-text'}
                    size={16}
                    color={item.mode === 'practice' ? '#60a5fa' : '#5eead4'}
                  />
                </View>

                <View style={{ flex: 1, marginLeft: 12 }}>
                  <Text style={styles.examName} numberOfLines={1}>
                    {item.exam}
                  </Text>
                  <Text style={styles.examSubject} numberOfLines={1}>
                    {item.subject} · {new Date(item.submitted_at).toLocaleDateString()}
                  </Text>
                </View>

                {pct !== null ? (
                  <View
                    style={[
                      styles.scorePill,
                      {
                        backgroundColor: passed
                          ? 'rgba(16,185,129,0.2)'
                          : 'rgba(239,68,68,0.2)',
                      },
                    ]}
                  >
                    <Text
                      style={[
                        styles.scoreText,
                        { color: passed ? '#34d399' : '#f87171' },
                      ]}
                    >
                      {pct.toFixed(0)}%
                    </Text>
                  </View>
                ) : (
                  <Ionicons name="hourglass-outline" size={20} color="#fbbf24" />
                )}

                <Ionicons
                  name="chevron-forward"
                  size={18}
                  color="#64748b"
                  style={{ marginLeft: 8 }}
                />
              </TouchableOpacity>
            </Animated.View>
          );
        }}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: '#0a0f1a' },
  center: { flex: 1, justifyContent: 'center', alignItems: 'center', backgroundColor: '#0a0f1a' },
  header: { padding: 20, paddingBottom: 8 },
  title: { fontSize: 28, fontWeight: '700', color: '#ffffff', letterSpacing: -0.5 },
  subtitle: { fontSize: 13, color: '#5eead4', marginTop: 4, fontWeight: '500' },
  card: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: 'rgba(15,23,42,0.7)',
    borderRadius: 14,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: 'rgba(255,255,255,0.06)',
  },
  modeBadge: {
    width: 40,
    height: 40,
    borderRadius: 10,
    alignItems: 'center',
    justifyContent: 'center',
  },
  examName: { fontSize: 15, fontWeight: '600', color: '#ffffff' },
  examSubject: { fontSize: 12, color: '#94a3b8', marginTop: 2 },
  scorePill: {
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 8,
  },
  scoreText: { fontSize: 15, fontWeight: '700' },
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
